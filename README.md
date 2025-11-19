# Event Sourcing Demo - Laravel Bank Account

A comprehensive demonstration of **Event Sourcing** pattern implemented in Laravel 12 with PostgreSQL.

## What is Event Sourcing?

Event Sourcing is a design pattern where state changes are stored as a sequence of events. Instead of storing just the current state of data, we store all the events that led to that state. This provides:

- **Complete audit trail** - Every change is recorded
- **Time travel** - Reconstruct state at any point in time
- **Replay capability** - Rebuild read models from events
- **Event-driven architecture** - Easy integration with other systems

## Architecture Overview

### Core Concepts

1. **Domain Events** - Immutable facts about what happened
2. **Aggregates** - Domain objects that produce events
3. **Event Store** - Persistent log of all events
4. **Projections** - Read models built from events
5. **Projectors** - Components that build projections from events

### Project Structure

```
app/
├── EventSourcing/
│   ├── Events/              # Domain events
│   │   ├── DomainEvent.php
│   │   ├── AccountOpened.php
│   │   ├── MoneyDeposited.php
│   │   ├── MoneyWithdrawn.php
│   │   └── AccountClosed.php
│   ├── Aggregates/          # Domain aggregates
│   │   ├── AggregateRoot.php
│   │   └── BankAccountAggregate.php
│   ├── Repositories/        # Aggregate repositories
│   │   ├── EventStore.php
│   │   └── BankAccountRepository.php
│   └── Projectors/          # Event projectors
│       └── BankAccountProjector.php
├── Models/                  # Read models (projections)
│   ├── StoredEvent.php
│   └── BankAccount.php
└── Http/Controllers/Api/
    └── BankAccountController.php
```

## Installation

### Prerequisites

- PHP 8.2+
- Composer
- PostgreSQL 12+

### Setup Steps

1. **Clone and Install Dependencies**
   ```bash
   cd event-sourcing-demo
   composer install
   ```

2. **Configure PostgreSQL Database**

   Update `.env` file with your PostgreSQL credentials:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=event_sourcing_demo
   DB_USERNAME=postgres
   DB_PASSWORD=your_password
   ```

3. **Create Database**
   ```bash
   psql -U postgres -c "CREATE DATABASE event_sourcing_demo;"
   ```

4. **Run Migrations**
   ```bash
   php artisan migrate
   ```

5. **Start Development Server**
   ```bash
   php artisan serve
   ```

The API will be available at `http://localhost:8000/api`

## Database Schema

### stored_events Table (Event Store)
Stores all domain events as an immutable log.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| aggregate_uuid | uuid | Unique identifier for the aggregate |
| aggregate_type | string | Type of aggregate (e.g., "bank_account") |
| aggregate_version | bigint | Version number of the aggregate |
| event_type | string | Type of event (e.g., "account.opened") |
| event_data | json | Event payload data |
| metadata | json | Additional metadata |
| occurred_at | timestamp | When the event occurred |

### bank_accounts Table (Projection/Read Model)
The current state of bank accounts, built from events.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| uuid | uuid | Matches aggregate_uuid |
| account_number | string | Account number |
| account_holder | string | Account holder name |
| balance | decimal(15,2) | Current balance |
| status | string | Account status (active/closed) |
| version | bigint | Current version |

## API Endpoints

### 1. Open a Bank Account
```http
POST /api/bank-accounts
Content-Type: application/json

{
  "account_holder": "John Doe",
  "account_number": "ACC001",
  "initial_balance": 1000.00
}
```

**Response:**
```json
{
  "message": "Account opened successfully",
  "uuid": "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f"
}
```

### 2. Get All Accounts
```http
GET /api/bank-accounts
```

**Response:**
```json
{
  "accounts": [
    {
      "id": 1,
      "uuid": "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f",
      "account_number": "ACC001",
      "account_holder": "John Doe",
      "balance": "1000.00",
      "status": "active",
      "version": 1
    }
  ]
}
```

### 3. Get Account Details
```http
GET /api/bank-accounts/{uuid}
```

### 4. Deposit Money
```http
POST /api/bank-accounts/{uuid}/deposit
Content-Type: application/json

{
  "amount": 500.00,
  "description": "Salary deposit"
}
```

### 5. Withdraw Money
```http
POST /api/bank-accounts/{uuid}/withdraw
Content-Type: application/json

{
  "amount": 200.00,
  "description": "ATM withdrawal"
}
```

### 6. Close Account
```http
POST /api/bank-accounts/{uuid}/close
```

### 7. Get Event History
```http
GET /api/bank-accounts/{uuid}/events
```

**Response:**
```json
{
  "events": [
    {
      "id": 1,
      "aggregate_uuid": "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f",
      "aggregate_type": "bank_account",
      "aggregate_version": 1,
      "event_type": "account.opened",
      "event_data": {
        "account_number": "ACC001",
        "account_holder": "John Doe",
        "initial_balance": 1000
      },
      "occurred_at": "2025-11-18T10:30:00.000000Z"
    },
    {
      "id": 2,
      "aggregate_version": 2,
      "event_type": "money.deposited",
      "event_data": {
        "amount": 500,
        "description": "Salary deposit"
      },
      "occurred_at": "2025-11-18T10:35:00.000000Z"
    }
  ],
  "total": 2
}
```

### 8. Rebuild Projections
```http
POST /api/projections/rebuild
```

This endpoint demonstrates one of the key benefits of event sourcing: you can rebuild the entire read model from the event store!

## Usage Example

Here's a complete workflow demonstrating event sourcing:

```bash
# 1. Open a new account
curl -X POST http://localhost:8000/api/bank-accounts \
  -H "Content-Type: application/json" \
  -d '{
    "account_holder": "Alice Smith",
    "account_number": "ACC12345",
    "initial_balance": 5000.00
  }'

# Save the UUID from the response
UUID="your-uuid-here"

# 2. Deposit money
curl -X POST http://localhost:8000/api/bank-accounts/$UUID/deposit \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 2000.00,
    "description": "Monthly salary"
  }'

# 3. Withdraw money
curl -X POST http://localhost:8000/api/bank-accounts/$UUID/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 500.00,
    "description": "Rent payment"
  }'

# 4. Check current balance (read model)
curl http://localhost:8000/api/bank-accounts/$UUID

# 5. View complete event history
curl http://localhost:8000/api/bank-accounts/$UUID/events

# 6. Rebuild projections (demonstrates event sourcing power)
curl -X POST http://localhost:8000/api/projections/rebuild
```

## Key Event Sourcing Concepts Demonstrated

### 1. Events are Immutable
Once an event is stored, it never changes. This provides a complete audit trail.

### 2. Aggregate Root
`BankAccountAggregate` enforces business rules and produces events:
- Cannot withdraw more than balance
- Cannot deposit/withdraw from closed accounts
- Cannot close account with positive balance

### 3. Event Store
All events are persisted in `stored_events` table with:
- Aggregate UUID for grouping
- Version number for ordering
- Event data as JSON

### 4. Projections (Read Models)
`bank_accounts` table is a projection - a denormalized view optimized for queries. It can be:
- Rebuilt from events at any time
- Modified without losing historical data
- Created in multiple formats for different use cases

### 5. Time Travel
You can reconstruct aggregate state at any point by replaying events up to that version:

```php
$aggregate = new BankAccountAggregate($uuid);
$events = StoredEvent::where('aggregate_uuid', $uuid)
    ->where('aggregate_version', '<=', 5)  // State at version 5
    ->get();
$aggregate->reconstituteFromEvents($events);
```

## Benefits Demonstrated

1. **Complete Audit Trail** - View all transactions via event history endpoint
2. **Rebuild Capability** - Use `/api/projections/rebuild` to recreate read model
3. **Business Logic Protection** - Aggregates enforce invariants
4. **Temporal Queries** - Can query state at any point in time
5. **Event-Driven** - Easy to add event subscribers for notifications, analytics, etc.

## Advanced Concepts

### Adding New Projections

Want to create a different view of the data? Just create a new projector:

```php
class AccountBalanceHistoryProjector
{
    public function project(StoredEvent $event)
    {
        // Create a new table tracking balance over time
    }
}
```

### Event Versioning

As your system evolves, you might need to change event schemas. The event store preserves the original format, and you can use upcasters to transform old events.

### CQRS (Command Query Responsibility Segregation)

This demo naturally implements CQRS:
- **Commands** - Modify state through aggregates (open, deposit, withdraw)
- **Queries** - Read from optimized projections (bank_accounts table)

## Testing

Run the built-in tests:
```bash
php artisan test
```

## Common Patterns

### 1. Event Handler Pattern
Listen to events and trigger side effects:
```php
// Send email when account is opened
Event::listen(AccountOpened::class, function($event) {
    Mail::to($event->accountHolder)->send(new WelcomeEmail());
});
```

### 2. Saga Pattern
Coordinate long-running transactions across aggregates using events.

### 3. Snapshot Pattern
For aggregates with many events, create periodic snapshots to improve load performance.

## Troubleshooting

### PostgreSQL Connection Issues
Ensure PostgreSQL is running:
```bash
sudo systemctl status postgresql
```

### Database Not Found
Create the database:
```bash
psql -U postgres -c "CREATE DATABASE event_sourcing_demo;"
```

### Permission Issues
Grant proper permissions:
```bash
psql -U postgres -c "GRANT ALL PRIVILEGES ON DATABASE event_sourcing_demo TO postgres;"
```

## Further Reading

- [Event Sourcing - Martin Fowler](https://martinfowler.com/eaaDev/EventSourcing.html)
- [CQRS Pattern](https://docs.microsoft.com/en-us/azure/architecture/patterns/cqrs)
- [Domain-Driven Design](https://domainlanguage.com/ddd/)

## License

This is a demo project for educational purposes.

## Contributing

This is a demonstration project. Feel free to fork and extend it for your own learning!

---

**Built with Laravel 12 and PHP 8.2+**
