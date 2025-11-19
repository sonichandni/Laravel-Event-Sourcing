# Event Sourcing Architecture Diagram

## System Architecture Overview

```
┌─────────────────────────────────────────────────────────────────────────┐
│                          CLIENT (Postman/cURL)                          │
└────────────────────────────────┬────────────────────────────────────────┘
                                 │ HTTP Requests
                                 ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                     Laravel Application (API)                            │
│                                                                          │
│  ┌────────────────────────────────────────────────────────────────┐    │
│  │          BankAccountController (API Layer)                      │    │
│  │  • open()      • deposit()      • withdraw()                    │    │
│  │  • show()      • index()        • close()                       │    │
│  │  • eventHistory()    • rebuild()                                │    │
│  └──────────────┬──────────────────────────────────────────────────┘    │
│                 │                                                        │
│        ┌────────┴────────┐                                              │
│        │                 │                                              │
│        ▼                 ▼                                              │
│  ┌───────────┐    ┌────────────┐                                       │
│  │  Command  │    │   Query    │                                       │
│  │   Path    │    │    Path    │                                       │
│  │  (Write)  │    │   (Read)   │                                       │
│  └─────┬─────┘    └──────┬─────┘                                       │
│        │                  │                                             │
│        ▼                  ▼                                             │
│  ┌──────────────┐   ┌──────────────┐                                   │
│  │  Repository  │   │  BankAccount │                                   │
│  │              │   │    Model     │                                   │
│  │   ┌──────┐   │   │  (Eloquent)  │                                   │
│  │   │ Load │   │   └──────┬───────┘                                   │
│  │   └───┬──┘   │          │                                           │
│  │       │      │          ▼                                           │
│  │       ▼      │   ┌─────────────────────┐                            │
│  │  ┌────────┐ │   │  bank_accounts      │                            │
│  │  │Aggregate│ │   │  (Read Model/       │                            │
│  │  │  Root   │ │   │   Projection)       │                            │
│  │  └────┬───┘ │   └─────────────────────┘                            │
│  │       │     │                                                       │
│  │       ▼     │                                                       │
│  │  ┌────────┐ │                                                       │
│  │  │Business│ │                                                       │
│  │  │ Rules  │ │                                                       │
│  │  └────┬───┘ │                                                       │
│  │       │     │                                                       │
│  │       ▼     │                                                       │
│  │  ┌────────┐ │                                                       │
│  │  │Record  │ │                                                       │
│  │  │Events  │ │                                                       │
│  │  └────┬───┘ │                                                       │
│  │       │     │                                                       │
│  │   ┌───┴───┐ │                                                       │
│  │   │ Save  │ │                                                       │
│  │   └───┬───┘ │                                                       │
│  └───────┼─────┘                                                       │
│          │                                                             │
│          ▼                                                             │
│  ┌─────────────────────────────────────────────┐                      │
│  │          EventStore                         │                      │
│  │  • save()                                   │                      │
│  │  • load()                                   │                      │
│  │  • persist()                                │                      │
│  └─────────────┬───────────────────────────────┘                      │
│                │                                                       │
│                ▼                                                       │
│  ┌─────────────────────────────────────────────┐                      │
│  │       stored_events (Event Store)           │                      │
│  │  • aggregate_uuid                           │                      │
│  │  • aggregate_type                           │                      │
│  │  • aggregate_version                        │                      │
│  │  • event_type                               │                      │
│  │  • event_data (JSON)                        │                      │
│  │  • occurred_at                              │                      │
│  └─────────────┬───────────────────────────────┘                      │
│                │                                                       │
│                ▼                                                       │
│  ┌─────────────────────────────────────────────┐                      │
│  │      BankAccountProjector                   │                      │
│  │  • projectAccountOpened()                   │                      │
│  │  • projectMoneyDeposited()                  │                      │
│  │  • projectMoneyWithdrawn()                  │                      │
│  │  • projectAccountClosed()                   │                      │
│  └─────────────┬───────────────────────────────┘                      │
│                │                                                       │
│                ▼                                                       │
│  ┌─────────────────────────────────────────────┐                      │
│  │    bank_accounts (Projection)               │                      │
│  │  • uuid, account_number                     │                      │
│  │  • account_holder, balance                  │                      │
│  │  • status, version                          │                      │
│  └─────────────────────────────────────────────┘                      │
│                                                                        │
└────────────────────────────────────────────────────────────────────────┘
```

## Component Responsibilities

### 1. API Layer (Controllers)
**File:** `app/Http/Controllers/Api/BankAccountController.php`

**Responsibilities:**
- Receive and validate HTTP requests
- Coordinate between components
- Return HTTP responses
- Handle transactions

**Methods:**
- `open()` - Open new bank account
- `deposit()` - Deposit money
- `withdraw()` - Withdraw money
- `close()` - Close account
- `show()` - Get account details
- `index()` - List all accounts
- `eventHistory()` - Get event history
- `rebuild()` - Rebuild projections

### 2. Aggregate Root
**File:** `app/EventSourcing/Aggregates/BankAccountAggregate.php`

**Responsibilities:**
- Enforce business rules (invariants)
- Record domain events
- Apply events to update state
- Maintain consistency

**Business Rules:**
- Cannot withdraw more than balance
- Cannot deposit negative amounts
- Cannot close account with positive balance
- Cannot operate on closed accounts

**State:**
- Account number
- Account holder
- Current balance
- Account status

### 3. Domain Events
**Files:** `app/EventSourcing/Events/*.php`

**Event Types:**
1. **AccountOpened** - New account created
2. **MoneyDeposited** - Money added to account
3. **MoneyWithdrawn** - Money removed from account
4. **AccountClosed** - Account closed

**Properties:**
- Immutable
- Past tense naming
- Contains all relevant data
- Has timestamp

### 4. Event Store
**File:** `app/EventSourcing/Repositories/EventStore.php`
**Table:** `stored_events`

**Responsibilities:**
- Persist events in order
- Load events by aggregate
- Ensure version consistency
- Append-only storage

**Features:**
- Unique constraint on (aggregate_uuid, aggregate_version)
- Indexed for fast retrieval
- JSON event data storage

### 5. Repository
**File:** `app/EventSourcing/Repositories/BankAccountRepository.php`

**Responsibilities:**
- Load aggregates from event store
- Save aggregates to event store
- Reconstitute domain events from stored events
- Manage aggregate lifecycle

**Methods:**
- `load()` - Load aggregate from events
- `save()` - Save aggregate events

### 6. Projector
**File:** `app/EventSourcing/Projectors/BankAccountProjector.php`

**Responsibilities:**
- Build read models from events
- Update projections when events occur
- Handle event replay
- Transform events to projection format

**Projection Strategy:**
- One projection per event
- Can rebuild entire projection from scratch
- Updates are idempotent

### 7. Read Model (Projection)
**File:** `app/Models/BankAccount.php`
**Table:** `bank_accounts`

**Responsibilities:**
- Optimized for queries
- Denormalized view of data
- Can be rebuilt from events
- Eventually consistent

**Data:**
- Current account state
- Fast query performance
- Multiple indexes

## Data Flow Examples

### Example 1: Opening an Account

```
1. POST /api/bank-accounts
   ↓
2. BankAccountController::open()
   ↓
3. new BankAccountAggregate()
   ↓
4. aggregate->openAccount(...)
   ↓
5. Business rules checked ✓
   ↓
6. recordThat(new AccountOpened(...))
   ↓
7. apply(AccountOpened)
   ↓
8. repository->save(aggregate)
   ↓
9. EventStore->persist()
   ↓
10. StoredEvent created in DB
    ↓
11. Projector->project(event)
    ↓
12. BankAccount record created
    ↓
13. Return UUID to client
```

### Example 2: Depositing Money

```
1. POST /api/bank-accounts/{uuid}/deposit
   ↓
2. BankAccountController::deposit()
   ↓
3. repository->load(uuid)
   ↓
4. EventStore->load() returns stored events
   ↓
5. Reconstitute domain events
   ↓
6. aggregate->reconstituteFromEvents()
   ↓
7. Apply all historical events (replay)
   ↓
8. Aggregate state restored
   ↓
9. aggregate->deposit(amount)
   ↓
10. Business rules checked ✓
    ↓
11. recordThat(new MoneyDeposited(...))
    ↓
12. apply(MoneyDeposited)
    ↓
13. Balance updated in memory
    ↓
14. repository->save(aggregate)
    ↓
15. New StoredEvent persisted
    ↓
16. Projector->project(event)
    ↓
17. BankAccount balance updated
    ↓
18. Return success to client
```

### Example 3: Querying Account

```
1. GET /api/bank-accounts/{uuid}
   ↓
2. BankAccountController::show()
   ↓
3. BankAccount::where('uuid', $uuid)->first()
   ↓
4. Query projection directly (fast!)
   ↓
5. Return account data to client
```

### Example 4: Viewing Event History

```
1. GET /api/bank-accounts/{uuid}/events
   ↓
2. BankAccountController::eventHistory()
   ↓
3. StoredEvent::where('aggregate_uuid', $uuid)->get()
   ↓
4. Return all events for this account
   ↓
5. Client sees complete history
```

### Example 5: Rebuilding Projections

```
1. POST /api/projections/rebuild
   ↓
2. BankAccountController::rebuild()
   ↓
3. BankAccount::truncate() - Delete all projections
   ↓
4. StoredEvent::orderBy('id')->get() - Get all events
   ↓
5. Loop through each event:
   ├─ projector->project(event)
   ├─ Create/update BankAccount record
   └─ Continue...
   ↓
6. Projections fully rebuilt!
   ↓
7. Return success with count
```

## Key Architectural Patterns

### 1. CQRS (Command Query Responsibility Segregation)

**Commands (Write):**
- Go through aggregate
- Enforce business rules
- Produce events
- Write to event store

**Queries (Read):**
- Read from projections
- Optimized for performance
- No business logic
- Eventually consistent

### 2. Separation of Concerns

- **API Layer:** HTTP handling
- **Domain Layer:** Business logic
- **Persistence Layer:** Event storage
- **Projection Layer:** Read optimization

### 3. Event-Driven

- Events are the source of truth
- Loose coupling between components
- Easy to add new features
- Scalable architecture

### 4. Immutability

- Events never change
- Projections can be rebuilt
- Audit trail preserved
- Time travel possible

## Scalability Considerations

### Horizontal Scaling

```
┌──────────┐     ┌──────────┐     ┌──────────┐
│  API     │     │  API     │     │  API     │
│  Server  │     │  Server  │     │  Server  │
│    1     │     │    2     │     │    3     │
└────┬─────┘     └────┬─────┘     └────┬─────┘
     └─────────────────┼─────────────────┘
                       ▼
              ┌────────────────┐
              │   PostgreSQL   │
              │   Event Store  │
              └────────────────┘
```

### Event Processing

```
┌──────────────┐
│  Event Store │
└──────┬───────┘
       │
       ▼
┌──────────────────────────────┐
│  Event Bus (Queue)           │
└──────┬───────────────────────┘
       │
       ├──────────────┬──────────────┐
       ▼              ▼              ▼
┌────────────┐ ┌────────────┐ ┌────────────┐
│Projector 1 │ │Projector 2 │ │Projector 3 │
│(Accounts)  │ │(Analytics) │ │(Reporting) │
└────────────┘ └────────────┘ └────────────┘
```

## Performance Optimization

### 1. Snapshot Strategy
- Store aggregate state at version N
- Load snapshot + events after N
- Reduces event replay time

### 2. Projection Caching
- Cache frequently accessed projections
- Invalidate on new events
- Redis/Memcached

### 3. Event Indexing
- Index aggregate_uuid
- Index aggregate_type
- Index event_type
- Composite index on (uuid, version)

### 4. Read Replicas
- Separate read/write databases
- Projections on read replicas
- Event store on primary

## Monitoring and Observability

### Metrics to Track

1. **Event Store:**
   - Events per second
   - Event store size
   - Write latency

2. **Aggregates:**
   - Average events per aggregate
   - Reconstitution time
   - Version conflicts

3. **Projections:**
   - Projection lag
   - Rebuild time
   - Query performance

4. **Business Metrics:**
   - Accounts opened
   - Total deposits/withdrawals
   - Account balance distribution

---

This architecture provides a solid foundation for building scalable, maintainable, and auditable systems using Event Sourcing!
