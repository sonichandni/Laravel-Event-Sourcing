# 🎉 Welcome to Event Sourcing Demo!

> **A complete, production-ready Event Sourcing implementation in Laravel 12 with PostgreSQL**

---

## ⚡ Quick Start (5 minutes)

```bash
# 1. Setup database
psql -U postgres -c "CREATE DATABASE event_sourcing_demo;"

# 2. Configure (update .env if needed)
# DB_CONNECTION=pgsql
# DB_DATABASE=event_sourcing_demo

# 3. Run migrations
php artisan migrate

# 4. Start server
php artisan serve

# 5. Test it!
curl -X POST http://localhost:8000/api/bank-accounts \
  -H "Content-Type: application/json" \
  -d '{
    "account_holder": "John Doe",
    "account_number": "ACC001",
    "initial_balance": 1000.00
  }'
```

🎊 **Congratulations!** You just created your first event-sourced bank account!

---

## 📚 What to Read First?

### Choose Your Path:

#### 🚀 **Path 1: I want to understand Event Sourcing**
1. **[BLOG_POST.md](BLOG_POST.md)** (20 min) - Complete tutorial with examples
2. **[QUICK_REFERENCE.md](QUICK_REFERENCE.md)** (5 min) - Cheat sheet
3. Test the API with Postman

#### ⚙️ **Path 2: I want to get it running**
1. **[SETUP.md](SETUP.md)** (15 min) - Installation guide
2. **[QUICK_REFERENCE.md](QUICK_REFERENCE.md)** (5 min) - API commands
3. **[README.md](README.md)** - API documentation

#### 🎓 **Path 3: I want deep knowledge**
1. **[BLOG_POST.md](BLOG_POST.md)** (20 min) - Introduction
2. **[EVENT_SOURCING_EXPLAINED.md](EVENT_SOURCING_EXPLAINED.md)** (30 min) - Deep dive
3. **[ARCHITECTURE.md](ARCHITECTURE.md)** (25 min) - System design
4. Read the code in `app/EventSourcing/`

#### 📖 **Not Sure? Start with the index:**
👉 **[INDEX.md](INDEX.md)** - Complete documentation guide

---

## 🎁 What You Get

### ✅ Complete Event Sourcing Implementation
- **10 event sourcing components** (Events, Aggregates, Repositories, Projectors)
- **Production-ready code** with strict types and error handling
- **CQRS pattern** implemented
- **Complete audit trail** for every operation

### ✅ Working Bank Account Demo
- Open accounts with initial balance
- Deposit and withdraw money
- Close accounts
- View complete event history
- Rebuild projections from events

### ✅ 8 REST API Endpoints
```
POST   /api/bank-accounts              Create account
GET    /api/bank-accounts              List all accounts
GET    /api/bank-accounts/{uuid}       Get account details
POST   /api/bank-accounts/{uuid}/deposit   Deposit money
POST   /api/bank-accounts/{uuid}/withdraw  Withdraw money
POST   /api/bank-accounts/{uuid}/close     Close account
GET    /api/bank-accounts/{uuid}/events    View event history
POST   /api/projections/rebuild            Rebuild projections
```

### ✅ Comprehensive Documentation (9 files)
- **BLOG_POST.md** - Complete tutorial (22KB, ~20 min read)
- **QUICK_REFERENCE.md** - Cheat sheet (6.6KB, ~5 min)
- **EVENT_SOURCING_EXPLAINED.md** - Pattern deep dive (13KB, ~30 min)
- **ARCHITECTURE.md** - System design (19KB, ~25 min)
- **SETUP.md** - Installation guide (4.3KB, ~15 min)
- **README.md** - API documentation (11KB, ~25 min)
- **PROJECT_SUMMARY.md** - Overview (12KB, ~10 min)
- **INDEX.md** - Documentation guide (9.4KB)
- **postman_collection.json** - API testing

### ✅ Technologies
- **Laravel 12** - Latest version
- **PHP 8.2+** - Modern PHP
- **PostgreSQL** - Production database
- **Event Sourcing** - Complete implementation
- **CQRS** - Command Query Responsibility Segregation

---

## 🚀 See It In Action

### Test 1: Create an Account
```bash
curl -X POST http://localhost:8000/api/bank-accounts \
  -H "Content-Type: application/json" \
  -d '{
    "account_holder": "Alice Smith",
    "account_number": "ACC12345",
    "initial_balance": 5000.00
  }'
```

**Response:**
```json
{
  "message": "Account opened successfully",
  "uuid": "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f"
}
```

### Test 2: Deposit Money
```bash
# Use the UUID from above
curl -X POST http://localhost:8000/api/bank-accounts/{uuid}/deposit \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 2000.00,
    "description": "Monthly salary"
  }'
```

### Test 3: View Complete History
```bash
curl http://localhost:8000/api/bank-accounts/{uuid}/events
```

**Response:**
```json
{
  "events": [
    {
      "id": 1,
      "event_type": "account.opened",
      "event_data": {
        "account_holder": "Alice Smith",
        "initial_balance": 5000
      },
      "occurred_at": "2025-11-18T10:00:00Z"
    },
    {
      "id": 2,
      "event_type": "money.deposited",
      "event_data": {
        "amount": 2000,
        "description": "Monthly salary"
      },
      "occurred_at": "2025-11-18T10:05:00Z"
    }
  ],
  "total": 2
}
```

### Test 4: The Magic - Rebuild from Events! 🎩✨
```bash
# Delete the projection (read model)
psql -U postgres -d event_sourcing_demo -c "DELETE FROM bank_accounts;"

# Rebuild everything from events
curl -X POST http://localhost:8000/api/projections/rebuild

# Check - the account is back!
curl http://localhost:8000/api/bank-accounts/{uuid}
```

**This is the power of Event Sourcing!** Complete data recovery from event history.

---

## 💡 What Makes This Special?

### 🎯 Complete Audit Trail
Every single change is recorded forever. Answer questions like:
- What was the balance on Nov 15th?
- Who made that withdrawal?
- Why did the balance change?

### ⏰ Time Travel
Reconstruct account state at any point in history:
```php
// Get balance at version 5
$events = StoredEvent::where('aggregate_version', '<=', 5)->get();
$aggregate->reconstituteFromEvents($events);
```

### 🔄 Rebuild Projections
Corrupted database? No problem! Rebuild from events:
```bash
POST /api/projections/rebuild
```

### 📊 Multiple Views
Create different reports from same events:
- Current balances
- Transaction history
- Monthly statements
- Analytics dashboard

### 🛡️ Business Rules Protection
Aggregate enforces rules:
- ❌ Can't withdraw more than balance
- ❌ Can't close account with money
- ❌ Can't operate on closed accounts

---

## 📖 Documentation Files

| File | Size | Read Time | Best For |
|------|------|-----------|----------|
| **[BLOG_POST.md](BLOG_POST.md)** | 22KB | 20 min | Complete tutorial |
| **[QUICK_REFERENCE.md](QUICK_REFERENCE.md)** | 6.6KB | 5 min | Quick lookup |
| **[SETUP.md](SETUP.md)** | 4.3KB | 15 min | Installation |
| **[README.md](README.md)** | 11KB | 25 min | API reference |
| **[EVENT_SOURCING_EXPLAINED.md](EVENT_SOURCING_EXPLAINED.md)** | 13KB | 30 min | Deep dive |
| **[ARCHITECTURE.md](ARCHITECTURE.md)** | 19KB | 25 min | System design |
| **[PROJECT_SUMMARY.md](PROJECT_SUMMARY.md)** | 12KB | 10 min | Overview |
| **[INDEX.md](INDEX.md)** | 9.4KB | - | Navigation |

**Total: 97.7KB of comprehensive documentation!** 📚

---

## 🎓 Learning Objectives

After completing this demo, you will understand:

✅ What Event Sourcing is and why it matters
✅ How to implement Event Sourcing in Laravel
✅ The difference between events and projections
✅ How aggregates protect business rules
✅ When to use (and not use) Event Sourcing
✅ CQRS pattern implementation
✅ Building audit trails
✅ Time travel queries
✅ Rebuilding projections

---

## 📂 Project Structure

```
event-sourcing-demo/
│
├── 📚 START HERE
│   ├── START_HERE.md (this file)
│   └── INDEX.md (documentation guide)
│
├── 📖 Documentation
│   ├── BLOG_POST.md (complete tutorial)
│   ├── QUICK_REFERENCE.md (cheat sheet)
│   ├── SETUP.md (installation)
│   ├── README.md (API docs)
│   ├── EVENT_SOURCING_EXPLAINED.md (deep dive)
│   ├── ARCHITECTURE.md (system design)
│   └── PROJECT_SUMMARY.md (overview)
│
├── 💻 Application
│   ├── app/EventSourcing/        10 files
│   │   ├── Events/               5 event classes
│   │   ├── Aggregates/           2 aggregate classes
│   │   ├── Repositories/         2 repositories
│   │   └── Projectors/           1 projector
│   ├── app/Models/               2 models
│   ├── app/Http/Controllers/     1 controller
│   ├── database/migrations/      2 migrations
│   └── routes/api.php            8 endpoints
│
└── 🧪 Testing
    └── postman_collection.json   Ready-to-import
```

---

## 🎯 Next Steps

### 1️⃣ Get It Running (15 min)
```bash
php artisan migrate
php artisan serve
# Test with Postman or cURL
```

### 2️⃣ Read Documentation (30-60 min)
Start with [BLOG_POST.md](BLOG_POST.md) or [QUICK_REFERENCE.md](QUICK_REFERENCE.md)

### 3️⃣ Explore the Code (30 min)
Check out `app/EventSourcing/` directory

### 4️⃣ Extend It (60+ min)
- Add new event (e.g., `MoneyTransferred`)
- Create new projection (e.g., transaction history)
- Implement snapshots for performance

---

## 🆘 Need Help?

### Setup Issues?
→ Check [SETUP.md](SETUP.md) troubleshooting section

### Concept Unclear?
→ Read [BLOG_POST.md](BLOG_POST.md) or [EVENT_SOURCING_EXPLAINED.md](EVENT_SOURCING_EXPLAINED.md)

### API Questions?
→ See [README.md](README.md) or [QUICK_REFERENCE.md](QUICK_REFERENCE.md)

### Want Quick Commands?
→ Check [QUICK_REFERENCE.md](QUICK_REFERENCE.md)

### Architecture Questions?
→ Review [ARCHITECTURE.md](ARCHITECTURE.md)

### Not Sure Where to Start?
→ Go to [INDEX.md](INDEX.md)

---

## 🌟 Key Concepts Summary

### Event Sourcing in 3 Sentences:
1. **Store events, not state** - Record what happened, not just current values
2. **Events are immutable** - History cannot be changed
3. **Projections from events** - Build current state by replaying history

### The Flow:
```
Command → Aggregate → Business Rules → Event → Event Store
                                        ↓
                                    Projector → Read Model
```

### The Benefits:
- ✅ Complete audit trail
- ✅ Time travel capability
- ✅ Rebuild projections
- ✅ Multiple views
- ✅ Event-driven architecture

---

## 🎁 Bonus Resources

- **Postman Collection:** Import and test all endpoints
- **Real Domain:** Actual banking business logic
- **Production Ready:** Strict types, error handling, transactions
- **Comprehensive Docs:** 9 documentation files
- **Clean Code:** SOLID principles, Laravel conventions

---

## 📞 Additional Resources

- **Martin Fowler on Event Sourcing:** https://martinfowler.com/eaaDev/EventSourcing.html
- **Greg Young - CQRS/ES:** Event Store documentation
- **Domain-Driven Design:** Eric Evans' Blue Book

---

## 🎊 Ready to Start?

### Option 1: Quick Overview (30 min)
```
1. Read QUICK_REFERENCE.md (5 min)
2. Run SETUP.md (15 min)
3. Test API (10 min)
```

### Option 2: Complete Tutorial (2 hours)
```
1. Read BLOG_POST.md (20 min)
2. Run SETUP.md (15 min)
3. Test API (20 min)
4. Read EVENT_SOURCING_EXPLAINED.md (30 min)
5. Read ARCHITECTURE.md (25 min)
6. Explore code (10 min)
```

### Option 3: Hands-On First (1 hour)
```
1. Run SETUP.md (15 min)
2. Test all API endpoints (30 min)
3. Read BLOG_POST.md (15 min)
```

---

## 🚀 Let's Go!

Choose your path and dive in. The complete Event Sourcing implementation awaits!

**Start here:** [BLOG_POST.md](BLOG_POST.md) or [SETUP.md](SETUP.md)

**Need navigation?** [INDEX.md](INDEX.md)

**Happy learning!** 🎓✨

---

*Built with ❤️ using Laravel 12, PHP 8.2+, and PostgreSQL*
