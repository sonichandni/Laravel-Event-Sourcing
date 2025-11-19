# Event Sourcing Quick Reference Guide

## 📖 5-Minute Overview

### What is Event Sourcing?
Store **all changes as events**, not just current state.

### Traditional vs Event Sourcing

**Traditional:**
```
balance = 1500  // That's all you know
```

**Event Sourcing:**
```
Event 1: AccountOpened(1000)
Event 2: Deposited(500)
Event 3: Withdrawn(200)
Event 4: Deposited(200)
Result: balance = 1500  // Plus complete history!
```

## 🔑 Core Components

### 1. Domain Event
**What happened** (past tense, immutable)
```php
new MoneyDeposited(amount: 500, description: "Salary")
```

### 2. Aggregate Root
**Business logic** + **Event production**
```php
$account->deposit(500);  // Creates MoneyDeposited event
```

### 3. Event Store
**Append-only log** of all events
```
stored_events table with version numbers
```

### 4. Projection
**Read model** built from events
```
bank_accounts table (current state)
```

### 5. Projector
**Builds projections** from events
```php
$projector->project($event);  // Updates read model
```

## 🚀 Quick Start Commands

```bash
# Setup
cd event-sourcing-demo
composer install
php artisan migrate
php artisan serve

# Create account
curl -X POST http://localhost:8000/api/bank-accounts \
  -H "Content-Type: application/json" \
  -d '{"account_holder":"John","account_number":"ACC001","initial_balance":1000}'

# Deposit
curl -X POST http://localhost:8000/api/bank-accounts/{uuid}/deposit \
  -H "Content-Type: application/json" \
  -d '{"amount":500,"description":"Salary"}'

# View events
curl http://localhost:8000/api/bank-accounts/{uuid}/events

# Rebuild projection
curl -X POST http://localhost:8000/api/projections/rebuild
```

## 📊 API Endpoints Cheat Sheet

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/bank-accounts` | Create account |
| GET | `/api/bank-accounts` | List all |
| GET | `/api/bank-accounts/{uuid}` | Get one |
| POST | `/api/bank-accounts/{uuid}/deposit` | Add money |
| POST | `/api/bank-accounts/{uuid}/withdraw` | Remove money |
| POST | `/api/bank-accounts/{uuid}/close` | Close account |
| GET | `/api/bank-accounts/{uuid}/events` | View history |
| POST | `/api/projections/rebuild` | Rebuild from events |

## 🎯 Key Patterns

### Command Flow (Write)
```
Request → Controller → Repository → Aggregate
                                    ↓
                              Business Rules
                                    ↓
                              Record Event
                                    ↓
Repository → EventStore → Projector → Projection
```

### Query Flow (Read)
```
Request → Controller → Projection → Response
```

## 💡 When to Use

### ✅ USE When:
- Need complete audit trail
- Financial/healthcare/legal domains
- Complex business rules
- Time-travel queries needed
- Event-driven architecture
- Debugging is critical

### ❌ DON'T USE When:
- Simple CRUD operations
- No audit requirements
- Learning basic Laravel
- Performance is critical (without optimization)

## 🔧 Common Code Snippets

### Create an Event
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

### Apply an Event
```php
private function applyMoneyDeposited(MoneyDeposited $event): void
{
    $this->balance += $event->amount;
}
```

### Save Events
```php
DB::transaction(function () use ($aggregate) {
    $this->repository->save($aggregate);
    $this->projectNewEvents($aggregate);
});
```

### Rebuild Projection
```php
BankAccount::truncate();
StoredEvent::orderBy('id')
    ->get()
    ->each(fn($event) => $projector->project($event));
```

### Time Travel
```php
$events = StoredEvent::where('aggregate_uuid', $uuid)
    ->where('aggregate_version', '<=', 5)
    ->get();
$aggregate->reconstituteFromEvents($events);
```

## 📦 Database Schema Quick View

### stored_events
```sql
id, aggregate_uuid, aggregate_type, aggregate_version,
event_type, event_data (JSON), occurred_at
UNIQUE(aggregate_uuid, aggregate_version)
```

### bank_accounts
```sql
id, uuid, account_number, account_holder,
balance, status, version
```

## 🐛 Common Issues & Solutions

### Issue: Too many events, slow loading
**Solution:** Implement snapshots
```php
// Save snapshot every 100 events
// Load snapshot + recent events
```

### Issue: Event schema changed
**Solution:** Event upcasting
```php
if ($version === 1) {
    $data['new_field'] = 'default';
}
```

### Issue: Projection out of sync
**Solution:** Rebuild from events
```bash
POST /api/projections/rebuild
```

## 📚 File Structure Map

```
app/EventSourcing/
├── Events/              # What happened
├── Aggregates/          # Business logic
├── Repositories/        # Load/Save
└── Projectors/          # Build read models

app/Models/
├── StoredEvent.php      # Event store
└── BankAccount.php      # Projection

database/migrations/
├── create_stored_events_table.php
└── create_bank_accounts_table.php
```

## 🎓 Learning Path

1. **Read:** BLOG_POST.md (comprehensive explanation)
2. **Setup:** SETUP.md (get it running)
3. **Explore:** Make API calls with Postman
4. **Understand:** Read the code in app/EventSourcing/
5. **Experiment:** Add new event type
6. **Master:** EVENT_SOURCING_EXPLAINED.md

## 📊 Benefits at a Glance

| Feature | Traditional | Event Sourcing |
|---------|-------------|----------------|
| Audit Trail | ❌ or extra tables | ✅ Built-in |
| Time Travel | ❌ | ✅ |
| History | ❌ | ✅ Complete |
| Debugging | 😞 Hard | 😊 Easy |
| Complexity | Low | Higher |
| Rebuild Data | ❌ | ✅ |
| Multiple Views | Hard | ✅ Easy |

## 🔗 Quick Links

- **Full Blog:** BLOG_POST.md
- **Architecture:** ARCHITECTURE.md
- **Deep Dive:** EVENT_SOURCING_EXPLAINED.md
- **Setup Guide:** SETUP.md
- **Overview:** README.md

## 💬 One-Liners to Remember

> "Events are facts that happened in the past. Facts don't change."

> "Current state is a cache. Events are the truth."

> "If you can't rebuild it from events, it doesn't belong in a projection."

> "Aggregates protect invariants. Events record what happened."

> "Event Sourcing: Trading disk space for complete history."

---

**Need help?** Check the full documentation or try the demo endpoints!
