# Understanding Event Sourcing: A Practical Guide with Laravel

**A deep dive into Event Sourcing pattern with a real-world bank account implementation**

---

## Introduction: The Problem with Traditional Data Storage

Imagine you're building a banking application. A customer calls and asks: "I had $5,000 in my account last week, now I have $3,500. What happened?"

With traditional database design, you'd look at their account record:

```sql
SELECT * FROM accounts WHERE id = 123;
```

**Result:**
```
| id  | account_number | balance |
|-----|----------------|---------|
| 123 | ACC001         | 3500.00 |
```

You see they have $3,500, but... **where did the $1,500 go?** Who withdrew it? When? Why? Without additional audit tables or logs, this information is lost forever.

This is where **Event Sourcing** changes everything.

## What is Event Sourcing?

Event Sourcing is a pattern where instead of storing just the current state, we store **every event that led to that state**. Think of it like a bank statement versus just showing your current balance.

### The Traditional Approach: State-Based Storage

```
Day 1: Account opened with $5,000
Day 2: Deposited $2,000          → Current balance: $7,000
Day 3: Withdrew $1,500           → Current balance: $5,500
Day 4: Withdrew $2,000           → Current balance: $3,500

Database stores: balance = $3,500
```

**Lost information:** All the transactions, dates, descriptions, who did what.

### The Event Sourcing Approach

```
Event Store:
1. AccountOpened($5,000, "John Doe", "2024-01-01")
2. MoneyDeposited($2,000, "Salary", "2024-01-02")
3. MoneyWithdrawn($1,500, "Rent", "2024-01-03")
4. MoneyWithdrawn($2,000, "Car payment", "2024-01-04")

Current balance = Sum of all events = $3,500
```

**Preserved information:** Everything! Complete audit trail, can answer any question about history.

## Real-World Implementation: Let's Build It

I'll walk you through building an Event Sourcing system using Laravel and PostgreSQL, with a bank account as our example domain.

### Step 1: The Event Store Database

First, we need a table to store all our events:

```sql
CREATE TABLE stored_events (
    id BIGSERIAL PRIMARY KEY,
    aggregate_uuid UUID NOT NULL,
    aggregate_type VARCHAR(255) NOT NULL,
    aggregate_version BIGINT NOT NULL,
    event_type VARCHAR(255) NOT NULL,
    event_data JSONB NOT NULL,
    metadata JSONB,
    occurred_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(aggregate_uuid, aggregate_version)
);
```

**Key points:**
- `aggregate_uuid`: Groups events for the same account
- `aggregate_version`: Orders events (1, 2, 3...)
- `event_type`: What happened ("account.opened", "money.deposited")
- `event_data`: The details in JSON format
- **UNIQUE constraint**: Ensures events are in perfect order

### Step 2: Domain Events

Events are immutable records of things that happened. Always use past tense!

```php
class MoneyDeposited extends DomainEvent
{
    public function __construct(
        public readonly float $amount,
        public readonly string $description,
    ) {
        parent::__construct();
    }

    public function getEventType(): string
    {
        return "money.deposited";
    }

    public function toArray(): array
    {
        return [
            "amount" => $this->amount,
            "description" => $this->description,
        ];
    }
}
```

**Why immutable?** Once something happened, it happened. You can't change history!

We create four events for our bank account:
1. `AccountOpened` - New account created
2. `MoneyDeposited` - Money added
3. `MoneyWithdrawn` - Money removed
4. `AccountClosed` - Account closed

### Step 3: The Aggregate Root (Where Business Logic Lives)

The aggregate is responsible for:
- Enforcing business rules
- Recording events when things happen
- Rebuilding state from events

```php
class BankAccountAggregate extends AggregateRoot
{
    private float $balance = 0;
    private string $status = "pending";

    public function deposit(float $amount, string $description = ""): void
    {
        // Business rules first!
        if ($this->status !== "active") {
            throw new InvalidArgumentException("Cannot deposit to inactive account");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException("Deposit amount must be positive");
        }

        // If rules pass, record what happened
        $this->recordThat(new MoneyDeposited(
            amount: $amount,
            description: $description,
        ));
    }

    public function withdraw(float $amount, string $description = ""): void
    {
        if ($this->status !== "active") {
            throw new InvalidArgumentException("Cannot withdraw from inactive account");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException("Withdrawal amount must be positive");
        }

        // Here's the key business rule!
        if ($amount > $this->balance) {
            throw new InvalidArgumentException("Insufficient balance");
        }

        $this->recordThat(new MoneyWithdrawn(
            amount: $amount,
            description: $description,
        ));
    }

    // This method applies events to update internal state
    protected function apply(DomainEvent $event): void
    {
        match (true) {
            $event instanceof AccountOpened => $this->applyAccountOpened($event),
            $event instanceof MoneyDeposited => $this->applyMoneyDeposited($event),
            $event instanceof MoneyWithdrawn => $this->applyMoneyWithdrawn($event),
            $event instanceof AccountClosed => $this->applyAccountClosed($event),
        };
    }

    private function applyMoneyDeposited(MoneyDeposited $event): void
    {
        // Simply update the balance
        $this->balance += $event->amount;
    }

    private function applyMoneyWithdrawn(MoneyWithdrawn $event): void
    {
        $this->balance -= $event->amount;
    }
}
```

**Notice the pattern:**
1. Command method (`deposit()`) checks business rules
2. If valid, record an event
3. Apply method updates internal state
4. No direct database writes!

### Step 4: The Event Store Repository

This handles loading and saving aggregates:

```php
class EventStore
{
    public function load(string $aggregateUuid, string $aggregateType): Collection
    {
        return StoredEvent::where("aggregate_uuid", $aggregateUuid)
            ->where("aggregate_type", $aggregateType)
            ->orderBy("aggregate_version")
            ->get();
    }

    public function save(AggregateRoot $aggregate): void
    {
        $events = $aggregate->getRecordedEvents();

        foreach ($events as $event) {
            $this->persist($aggregate, $event);
        }

        $aggregate->clearRecordedEvents();
    }

    private function persist(AggregateRoot $aggregate, DomainEvent $event): void
    {
        $aggregate->version++;

        StoredEvent::create([
            "aggregate_type" => $aggregate->getAggregateType(),
            "aggregate_uuid" => $aggregate->getUuid(),
            "aggregate_version" => $aggregate->getVersion(),
            "event_data" => $event->toArray(),
            "event_type" => $event->getEventType(),
            "occurred_at" => $event->getOccurredAt(),
        ]);
    }
}
```

### Step 5: Projections (The Read Model)

For fast queries, we maintain a projection - a denormalized view optimized for reading:

```sql
CREATE TABLE bank_accounts (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL,
    account_number VARCHAR(255) UNIQUE NOT NULL,
    account_holder VARCHAR(255) NOT NULL,
    balance DECIMAL(15,2) NOT NULL,
    status VARCHAR(50) NOT NULL,
    version BIGINT NOT NULL
);
```

A projector builds this table from events:

```php
class BankAccountProjector
{
    public function project(StoredEvent $storedEvent): void
    {
        match ($storedEvent->event_type) {
            "account.opened" => $this->projectAccountOpened($storedEvent),
            "money.deposited" => $this->projectMoneyDeposited($storedEvent),
            "money.withdrawn" => $this->projectMoneyWithdrawn($storedEvent),
            "account.closed" => $this->projectAccountClosed($storedEvent),
        };
    }

    private function projectMoneyDeposited(StoredEvent $event): void
    {
        $account = BankAccount::where('uuid', $event->aggregate_uuid)->first();
        $eventData = $event->event_data;

        $account->update([
            'balance' => $account->balance + $eventData['amount'],
            'version' => $event->aggregate_version,
        ]);
    }
}
```

## The Complete Flow: A Real Transaction

Let's walk through what happens when a user deposits $500:

### 1. API Request Comes In

```bash
POST /api/bank-accounts/{uuid}/deposit
{
  "amount": 500.00,
  "description": "Salary deposit"
}
```

### 2. Controller Loads the Aggregate

```php
public function deposit(Request $request, string $uuid): JsonResponse
{
    // Load aggregate from repository
    $aggregate = $this->repository->load($uuid);

    // Execute the command
    $aggregate->deposit(
        amount: (float) $request->input('amount'),
        description: $request->input('description', ''),
    );

    // Save the new events
    DB::transaction(function () use ($aggregate) {
        $this->repository->save($aggregate);
        $this->projectNewEvents($aggregate);
    });

    return response()->json([
        "message" => "Money deposited successfully",
    ]);
}
```

### 3. Repository Loads Events

```php
// Repository loads all events for this account:
$events = [
    Event 1: AccountOpened($1000, "John Doe"),
    Event 2: MoneyWithdrawn($200, "Coffee"),
];

// Replays them to build current state:
$aggregate = new BankAccountAggregate($uuid);
$aggregate->reconstituteFromEvents($events);

// Now aggregate knows: balance = $800, status = "active"
```

### 4. Business Rules Are Checked

```php
// In the aggregate:
if ($amount <= 0) {
    throw new InvalidArgumentException("Amount must be positive");
}
// ✓ $500 is positive

if ($this->status !== "active") {
    throw new InvalidArgumentException("Account not active");
}
// ✓ Status is "active"

// All checks pass!
```

### 5. Event is Recorded

```php
$this->recordThat(new MoneyDeposited(
    amount: 500.00,
    description: "Salary deposit",
));

// Event is added to internal array
// Not yet saved to database!
```

### 6. Event is Persisted to Event Store

```php
// Repository saves it:
StoredEvent::create([
    "id" => 3,
    "aggregate_uuid" => "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f",
    "aggregate_type" => "bank_account",
    "aggregate_version" => 3,  // Next version!
    "event_type" => "money.deposited",
    "event_data" => {
        "amount": 500.00,
        "description": "Salary deposit"
    },
    "occurred_at" => "2025-11-18 10:30:00",
]);
```

### 7. Projection is Updated

```php
// Projector updates the read model:
$account = BankAccount::where('uuid', $uuid)->first();
$account->update([
    'balance' => 800 + 500,  // $1,300
    'version' => 3,
]);
```

### 8. Response Sent to User

```json
{
  "message": "Money deposited successfully",
  "uuid": "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f"
}
```

## The Magic: What Event Sourcing Gives You

### 1. Complete Audit Trail

Query the event history:

```bash
GET /api/bank-accounts/{uuid}/events
```

**Response:**
```json
{
  "events": [
    {
      "id": 1,
      "event_type": "account.opened",
      "event_data": {
        "account_holder": "John Doe",
        "initial_balance": 1000
      },
      "occurred_at": "2025-11-18T09:00:00Z"
    },
    {
      "id": 2,
      "event_type": "money.withdrawn",
      "event_data": {
        "amount": 200,
        "description": "Coffee"
      },
      "occurred_at": "2025-11-18T09:30:00Z"
    },
    {
      "id": 3,
      "event_type": "money.deposited",
      "event_data": {
        "amount": 500,
        "description": "Salary deposit"
      },
      "occurred_at": "2025-11-18T10:30:00Z"
    }
  ]
}
```

**Now you can answer ANY question:**
- What was the balance at 9:15 AM? → $1,000
- Who deposited money today? → Check event metadata
- Why did the balance change? → "Salary deposit"

### 2. Time Travel

Want to see the account state at version 2?

```php
$events = StoredEvent::where('aggregate_uuid', $uuid)
    ->where('aggregate_version', '<=', 2)
    ->get();

$aggregate = new BankAccountAggregate($uuid);
$aggregate->reconstituteFromEvents($events);

echo $aggregate->getBalance();  // $800 (before the deposit)
```

### 3. Rebuild Projections

This is where Event Sourcing really shines. Let's say your projection table gets corrupted:

```bash
# Oh no! Data lost
DELETE FROM bank_accounts;

# No problem! Rebuild from events
POST /api/projections/rebuild
```

The projector replays ALL events and rebuilds the entire table:

```php
public function rebuild(): JsonResponse
{
    BankAccount::truncate();  // Delete everything

    $events = StoredEvent::orderBy('id')->get();

    $events->each(function ($event) {
        $this->projector->project($event);
    });

    return response()->json([
        "message" => "Projections rebuilt successfully",
        "events_processed" => $events->count(),
    ]);
}
```

**Result:** All accounts are back, exactly as they were!

### 4. Multiple Views of the Same Data

From the same event stream, you can create different projections:

**Projection 1: Current Balances** (what we built)
```
| account_number | balance  | status |
|----------------|----------|--------|
| ACC001         | 1300.00  | active |
```

**Projection 2: Transaction History**
```
| account_number | date       | type     | amount  | balance_after |
|----------------|------------|----------|---------|---------------|
| ACC001         | 2025-11-18 | deposit  | 1000.00 | 1000.00       |
| ACC001         | 2025-11-18 | withdraw | 200.00  | 800.00        |
| ACC001         | 2025-11-18 | deposit  | 500.00  | 1300.00       |
```

**Projection 3: Monthly Statements**
```
| account_number | month   | deposits | withdrawals | ending_balance |
|----------------|---------|----------|-------------|----------------|
| ACC001         | 2025-11 | 1500.00  | 200.00      | 1300.00        |
```

**Projection 4: Analytics**
```
| account_number | avg_deposit | avg_withdrawal | transaction_count |
|----------------|-------------|----------------|-------------------|
| ACC001         | 750.00      | 200.00         | 3                 |
```

All from the same events! Add a new projection anytime without changing existing code.

### 5. Event-Driven Architecture

Events make it easy to trigger side effects:

```php
// Send notification when money is deposited
Event::listen(MoneyDeposited::class, function($event) {
    Mail::to($event->accountHolder)
        ->send(new DepositNotification($event->amount));
});

// Update fraud detection system
Event::listen(MoneyWithdrawn::class, function($event) {
    FraudDetection::analyze($event);
});

// Track analytics
Event::listen(DomainEvent::class, function($event) {
    Analytics::track($event->getEventType(), $event->toArray());
});
```

## Real-World Benefits: Why Companies Use Event Sourcing

### Financial Services
- **Compliance:** Complete audit trail required by law
- **Dispute Resolution:** Show exactly what happened
- **Forensics:** Debug issues by replaying events

### E-Commerce
- **Order Tracking:** Every status change is an event
- **Inventory:** Track every item movement
- **Analytics:** Understand customer behavior

### Healthcare
- **Patient Records:** Complete medical history
- **Compliance:** HIPAA audit requirements
- **Research:** Analyze treatment patterns

## The Tradeoffs: When NOT to Use Event Sourcing

Event Sourcing isn't always the answer. Avoid it when:

### ❌ Simple CRUD Applications
```
// Just storing blog posts?
class BlogPost extends Model {
    // Regular Eloquent is fine!
}
```

### ❌ No Audit Requirements
If you don't need history, it's overkill.

### ❌ Learning Projects
Adds complexity. Use for learning Event Sourcing, not for learning Laravel!

### ❌ Real-Time Analytics on Event Store
Event stores aren't optimized for complex queries. Use projections!

## Performance Considerations

### Problem: Loading Aggregates with Many Events

```php
// An account with 10,000 transactions
$events = StoredEvent::where('aggregate_uuid', $uuid)->get();
// This could be slow!
```

### Solution: Snapshots

```php
// Save state every 100 events
class Snapshot {
    public string $aggregateUuid;
    public int $version;
    public array $state;  // Balance, status, etc.
}

// Load from snapshot + recent events
$snapshot = Snapshot::where('aggregate_uuid', $uuid)
    ->latest()
    ->first();

$aggregate->applySnapshot($snapshot);

$recentEvents = StoredEvent::where('aggregate_uuid', $uuid)
    ->where('aggregate_version', '>', $snapshot->version)
    ->get();

$aggregate->reconstituteFromEvents($recentEvents);
```

Now instead of replaying 10,000 events, you replay maybe 50!

## Common Patterns

### CQRS (Command Query Responsibility Segregation)

Event Sourcing naturally leads to CQRS:

```
Commands (Write):               Queries (Read):
    ↓                              ↓
Aggregate Root              Projection
    ↓                              ↓
Business Rules              Optimized for reads
    ↓                              ↓
Event Store                 Read-only database
```

### Process Manager (Saga)

Coordinate multiple aggregates:

```php
class MoneyTransferSaga
{
    public function handle(MoneyWithdrawn $event)
    {
        if ($event->isTransfer) {
            // Find target account
            $targetAccount = $this->repository->load($event->targetUuid);

            // Deposit to target
            $targetAccount->deposit($event->amount, "Transfer from {$event->sourceAccount}");

            $this->repository->save($targetAccount);
        }
    }
}
```

### Event Upcasting

Handle schema changes:

```php
// V1: Simple deposit
{
    "amount": 100.00
}

// V2: Added currency
{
    "amount": 100.00,
    "currency": "USD"
}

// Upcaster adds currency to old events
class DepositUpcaster
{
    public function upcast(array $eventData, int $version): array
    {
        if ($version === 1) {
            $eventData['currency'] = 'USD';  // Default
        }
        return $eventData;
    }
}
```

## Testing Event Sourcing

Event Sourcing is actually easier to test!

```php
public function test_cannot_withdraw_more_than_balance()
{
    // Given: An account with $100
    $aggregate = new BankAccountAggregate();
    $aggregate->openAccount("ACC001", "John", 100);

    // When: Try to withdraw $200
    // Then: Should throw exception
    $this->expectException(InvalidArgumentException::class);
    $aggregate->withdraw(200);
}

public function test_deposit_increases_balance()
{
    // Given
    $aggregate = new BankAccountAggregate();
    $aggregate->openAccount("ACC001", "John", 100);

    // When
    $aggregate->deposit(50);

    // Then
    $events = $aggregate->getRecordedEvents();
    $this->assertCount(2, $events);
    $this->assertInstanceOf(MoneyDeposited::class, $events[1]);
    $this->assertEquals(50, $events[1]->amount);
}
```

## Getting Started: Try It Yourself

I've created a complete working demo you can run locally:

```bash
# Clone and setup
cd event-sourcing-demo
composer install

# Configure PostgreSQL in .env
DB_CONNECTION=pgsql
DB_DATABASE=event_sourcing_demo

# Run migrations
php artisan migrate

# Start server
php artisan serve

# Test it!
curl -X POST http://localhost:8000/api/bank-accounts \
  -H "Content-Type: application/json" \
  -d '{
    "account_holder": "Your Name",
    "account_number": "ACC001",
    "initial_balance": 1000.00
  }'
```

## Key Takeaways

1. **Event Sourcing stores events, not state** - Complete history preserved
2. **Aggregates enforce business rules** - Protection against invalid operations
3. **Projections provide fast queries** - Best of both worlds
4. **Events are immutable** - Once written, never changed
5. **Can rebuild projections** - Events are the source of truth
6. **Great for audit requirements** - Every change is tracked
7. **Enables time travel** - Reconstruct state at any point
8. **Not for everything** - Use when benefits justify complexity

## Conclusion

Event Sourcing fundamentally changes how we think about data storage. Instead of tracking *what things are*, we track *what happened*. This simple shift unlocks powerful capabilities:

- Complete audit trails
- Time travel capabilities
- Multiple views of data
- Easy event-driven architecture
- Better debugging and forensics

Is it more complex than traditional CRUD? Yes. But for domains where audit, history, and compliance matter - financial services, healthcare, legal systems - the benefits are enormous.

The demo project includes everything you need to understand and experiment with Event Sourcing. Start small, understand the patterns, and apply them where they make sense.

Happy event sourcing! 🚀

---

## Resources

- **Demo Project:** Complete Laravel implementation with PostgreSQL
- **Martin Fowler:** https://martinfowler.com/eaaDev/EventSourcing.html
- **Greg Young:** Event Store documentation and talks
- **Domain-Driven Design:** Eric Evans' book

## About This Demo

This blog post is based on a complete working Event Sourcing implementation in Laravel 12 with:
- 10 event sourcing components
- PostgreSQL database
- 8 REST API endpoints
- Complete documentation
- Postman collection for testing

Check out the README.md for full setup instructions!
