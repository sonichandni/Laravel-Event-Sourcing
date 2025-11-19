# Event Sourcing Pattern Explained

## Traditional vs Event Sourcing Approach

### Traditional Approach (CRUD)

```
User Request: "Deposit $500"
    ↓
Update Database: balance = balance + 500
    ↓
Current State Only: balance = $1500
    ❌ Lost Information: Who deposited? When? Why?
```

**Database:**
| id | account_number | balance |
|----|---------------|---------|
| 1  | ACC001        | 1500.00 |

### Event Sourcing Approach

```
User Request: "Deposit $500"
    ↓
Create Event: MoneyDeposited($500, "Salary")
    ↓
Store Event in Event Store (Immutable)
    ↓
Update Projection: balance = balance + 500
    ✓ Complete History Preserved
```

**Event Store (stored_events):**
| id | event_type       | event_data                    | version |
|----|-----------------|-------------------------------|---------|
| 1  | account.opened  | {amount: 1000, holder: "John"} | 1       |
| 2  | money.deposited | {amount: 500, desc: "Salary"}  | 2       |

**Projection (bank_accounts):**
| id | account_number | balance |
|----|---------------|---------|
| 1  | ACC001        | 1500.00 |

## Event Sourcing Flow

### 1. Command Flow (Write)

```
┌─────────────┐
│   User API  │
│   Request   │
└──────┬──────┘
       │
       ▼
┌─────────────────────────────────┐
│  BankAccountController          │
│  - Validates request            │
│  - Loads aggregate from repo    │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│  BankAccountRepository          │
│  - Loads events from EventStore │
│  - Reconstitutes aggregate      │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│  BankAccountAggregate           │
│  - Applies business rules       │
│  - Records new events           │
│  - Protects invariants          │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│  EventStore                     │
│  - Persists events              │
│  - Ensures ordering (version)   │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│  BankAccountProjector           │
│  - Updates read model           │
│  - Denormalizes for queries     │
└─────────────────────────────────┘
```

### 2. Query Flow (Read)

```
┌─────────────┐
│   User API  │
│   Request   │
└──────┬──────┘
       │
       ▼
┌─────────────────────────────────┐
│  BankAccountController          │
│  - Query projection directly    │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│  BankAccount Model              │
│  - Read from bank_accounts      │
│  - Fast, optimized queries      │
└─────────────────────────────────┘
```

## Core Components Explained

### 1. Domain Events

**What:** Immutable records of things that happened
**Example:** `AccountOpened`, `MoneyDeposited`

```php
class MoneyDeposited extends DomainEvent
{
    public function __construct(
        public readonly float $amount,
        public readonly string $description,
    ) {
        parent::__construct();
    }
}
```

**Characteristics:**
- Past tense naming (what happened, not what will happen)
- Immutable (cannot be changed once created)
- Contains all data needed to understand what happened
- Has timestamp (when it occurred)

### 2. Aggregate Root

**What:** Domain object that enforces business rules and produces events
**Example:** `BankAccountAggregate`

```php
class BankAccountAggregate extends AggregateRoot
{
    private float $balance = 0;

    public function deposit(float $amount): void
    {
        // Business rule
        if ($amount <= 0) {
            throw new InvalidArgumentException("Amount must be positive");
        }

        // Record event
        $this->recordThat(new MoneyDeposited($amount, ""));
    }

    protected function apply(DomainEvent $event): void
    {
        match (true) {
            $event instanceof MoneyDeposited => $this->applyMoneyDeposited($event),
            // ... other events
        };
    }

    private function applyMoneyDeposited(MoneyDeposited $event): void
    {
        // Update internal state
        $this->balance += $event->amount;
    }
}
```

**Responsibilities:**
- Enforce business rules (invariants)
- Produce domain events
- Apply events to update internal state
- Maintain consistency boundary

### 3. Event Store

**What:** Append-only log of all events
**Example:** `stored_events` table

```sql
CREATE TABLE stored_events (
    id BIGSERIAL PRIMARY KEY,
    aggregate_uuid UUID NOT NULL,
    aggregate_type VARCHAR(255) NOT NULL,
    aggregate_version BIGINT NOT NULL,
    event_type VARCHAR(255) NOT NULL,
    event_data JSONB NOT NULL,
    occurred_at TIMESTAMP NOT NULL,
    UNIQUE(aggregate_uuid, aggregate_version)
);
```

**Characteristics:**
- Append-only (never update or delete)
- Ordered by version number
- Grouped by aggregate UUID
- Contains complete history

### 4. Projections (Read Models)

**What:** Denormalized views optimized for queries
**Example:** `bank_accounts` table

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

**Characteristics:**
- Can be rebuilt from events
- Optimized for reads
- Can have multiple projections for different use cases
- Eventually consistent

### 5. Projectors

**What:** Components that build projections from events
**Example:** `BankAccountProjector`

```php
class BankAccountProjector
{
    public function project(StoredEvent $storedEvent): void
    {
        match ($storedEvent->event_type) {
            "account.opened" => $this->projectAccountOpened($storedEvent),
            "money.deposited" => $this->projectMoneyDeposited($storedEvent),
            // ... other events
        };
    }

    private function projectMoneyDeposited(StoredEvent $event): void
    {
        $account = BankAccount::where('uuid', $event->aggregate_uuid)->first();
        $account->update([
            'balance' => $account->balance + $event->event_data['amount'],
            'version' => $event->aggregate_version,
        ]);
    }
}
```

## Key Benefits

### 1. Complete Audit Trail

**Traditional:**
- Balance changed from $1000 to $1500
- Who? When? Why? ❌ Unknown

**Event Sourcing:**
```json
{
  "event_type": "money.deposited",
  "event_data": {
    "amount": 500,
    "description": "Monthly salary",
    "deposited_by": "user_123"
  },
  "occurred_at": "2025-11-18T10:30:00Z"
}
```

### 2. Time Travel

Reconstruct state at any point:

```php
// Get balance as it was at version 5
$events = StoredEvent::where('aggregate_uuid', $uuid)
    ->where('aggregate_version', '<=', 5)
    ->get();

$aggregate = new BankAccountAggregate($uuid);
$aggregate->reconstituteFromEvents($events);
$historicalBalance = $aggregate->getBalance();
```

### 3. Rebuild Projections

```php
// Delete projection
BankAccount::truncate();

// Rebuild from events
StoredEvent::orderBy('id')
    ->get()
    ->each(fn($event) => $projector->project($event));

// Projection is restored!
```

### 4. Multiple Views

Create different projections from same events:

- **Current balance view** (bank_accounts)
- **Transaction history view** (account_transactions)
- **Monthly statement view** (monthly_summaries)
- **Analytics view** (account_analytics)

All from the same event stream!

### 5. Event-Driven Architecture

Easy to add side effects:

```php
// Send notification when money is deposited
Event::listen(MoneyDeposited::class, function($event) {
    Notification::send("You received ${$event->amount}");
});

// Update analytics
Event::listen(MoneyDeposited::class, function($event) {
    Analytics::track('deposit', $event->amount);
});
```

## Real-World Example

### Scenario: User deposits $500

**Step 1: API Request**
```bash
POST /api/bank-accounts/{uuid}/deposit
{
  "amount": 500,
  "description": "Salary"
}
```

**Step 2: Load Aggregate**
```php
// Load from repository
$aggregate = $repository->load($uuid);

// Repository loads events:
// Event 1: AccountOpened($1000)
// Event 2: MoneyWithdrawn($200)
// Current balance = $800
```

**Step 3: Execute Command**
```php
// Applies business rules
$aggregate->deposit(500, "Salary");

// Records event
// Event 3: MoneyDeposited($500, "Salary")
```

**Step 4: Save to Event Store**
```php
$repository->save($aggregate);

// Persists to stored_events:
{
  "id": 3,
  "aggregate_uuid": "...",
  "aggregate_version": 3,
  "event_type": "money.deposited",
  "event_data": {"amount": 500, "description": "Salary"},
  "occurred_at": "2025-11-18 10:30:00"
}
```

**Step 5: Update Projection**
```php
$projector->project($event);

// Updates bank_accounts:
// balance: 800 → 1300
// version: 2 → 3
```

**Result:**
- ✅ Event stored permanently
- ✅ Projection updated
- ✅ Complete audit trail
- ✅ Can rebuild anytime

## Common Patterns

### Snapshot Pattern

For aggregates with many events, store periodic snapshots:

```php
class Snapshot
{
    public string $aggregateUuid;
    public int $version;
    public array $state;
}

// Load from snapshot + recent events
$snapshot = Snapshot::where('aggregate_uuid', $uuid)->latest()->first();
$aggregate->applySnapshot($snapshot);
$recentEvents = StoredEvent::where('aggregate_uuid', $uuid)
    ->where('aggregate_version', '>', $snapshot->version)
    ->get();
```

### Event Upcasting

Handle event schema changes:

```php
class MoneyDepositedV2 extends MoneyDeposited
{
    public string $currency; // New field
}

class EventUpcaster
{
    public function upcast(StoredEvent $event)
    {
        if ($event->event_type === 'money.deposited' && $event->version === 1) {
            $event->event_data['currency'] = 'USD'; // Add default
            $event->version = 2;
        }
    }
}
```

### Process Manager (Saga)

Coordinate multiple aggregates:

```php
class TransferProcessManager
{
    public function handle(MoneyWithdrawn $event)
    {
        if ($event->transferId) {
            // Deposit to target account
            $targetAccount = $this->repository->load($event->targetUuid);
            $targetAccount->deposit($event->amount);
            $this->repository->save($targetAccount);
        }
    }
}
```

## When to Use Event Sourcing

### ✅ Good Use Cases

- **Audit requirements** - Financial systems, healthcare, legal
- **Complex domains** - Many business rules and workflows
- **Temporal queries** - Need to query historical state
- **Event-driven systems** - Integration with other systems
- **Debugging** - Need complete history of what happened

### ❌ Not Recommended For

- **Simple CRUD** - Basic create/read/update/delete applications
- **Learning projects** - Adds complexity, use for learning only
- **Real-time analytics** - Event store queries can be slow
- **No audit needs** - If you don't need history

## Further Learning

1. **Practice:** Extend this demo with new features
2. **Read:** Martin Fowler's Event Sourcing article
3. **Explore:** CQRS pattern (naturally pairs with ES)
4. **Study:** Domain-Driven Design concepts
5. **Build:** Apply to your own domain problem

---

**Remember:** Event Sourcing is powerful but complex. Use it when the benefits justify the added complexity!
