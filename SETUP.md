# Quick Setup Guide

## PostgreSQL Setup

### Option 1: Local PostgreSQL Installation

1. **Install PostgreSQL** (if not already installed)
   ```bash
   # Ubuntu/Debian
   sudo apt update
   sudo apt install postgresql postgresql-contrib

   # macOS
   brew install postgresql
   brew services start postgresql
   ```

2. **Create Database and User**
   ```bash
   # Switch to postgres user
   sudo -u postgres psql

   # In PostgreSQL console:
   CREATE DATABASE event_sourcing_demo;
   CREATE USER event_user WITH PASSWORD 'your_password';
   GRANT ALL PRIVILEGES ON DATABASE event_sourcing_demo TO event_user;
   \q
   ```

3. **Update .env**
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=event_sourcing_demo
   DB_USERNAME=event_user
   DB_PASSWORD=your_password
   ```

### Option 2: Docker PostgreSQL

```bash
# Run PostgreSQL in Docker
docker run --name postgres-event-sourcing \
  -e POSTGRES_PASSWORD=secret \
  -e POSTGRES_DB=event_sourcing_demo \
  -p 5432:5432 \
  -d postgres:15

# Update .env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=event_sourcing_demo
DB_USERNAME=postgres
DB_PASSWORD=secret
```

## Run Migrations

```bash
cd event-sourcing-demo
php artisan migrate
```

Expected output:
```
INFO  Preparing database.
Creating migration table ........................... DONE

INFO  Running migrations.
0001_01_01_000000_create_users_table ............... DONE
0001_01_01_000001_create_cache_table ............... DONE
0001_01_01_000002_create_jobs_table ................ DONE
2025_11_18_115818_create_stored_events_table ....... DONE
2025_11_18_115845_create_bank_accounts_table ....... DONE
```

## Start the Application

```bash
php artisan serve
```

The API will be available at: `http://localhost:8000/api`

## Test the API

### Using cURL

```bash
# 1. Open an account
curl -X POST http://localhost:8000/api/bank-accounts \
  -H "Content-Type: application/json" \
  -d '{
    "account_holder": "Jane Doe",
    "account_number": "ACC12345",
    "initial_balance": 10000.00
  }'

# Response will include UUID - save it!
# Example: "uuid": "9d4c5e7f-8b2a-4d3c-9e1f-2a3b4c5d6e7f"

# 2. Deposit money (replace UUID)
curl -X POST http://localhost:8000/api/bank-accounts/YOUR-UUID-HERE/deposit \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 5000.00,
    "description": "Monthly salary"
  }'

# 3. Check balance
curl http://localhost:8000/api/bank-accounts/YOUR-UUID-HERE

# 4. View event history
curl http://localhost:8000/api/bank-accounts/YOUR-UUID-HERE/events
```

### Using Postman

1. Import the `postman_collection.json` file
2. The collection automatically saves the account UUID after creating an account
3. Run requests in order (1-8)

## Verify Event Sourcing

### Check Events in Database

```bash
psql -U event_user -d event_sourcing_demo -c "SELECT id, event_type, aggregate_version FROM stored_events ORDER BY id;"
```

### Check Projection

```bash
psql -U event_user -d event_sourcing_demo -c "SELECT account_number, account_holder, balance, status, version FROM bank_accounts;"
```

### Rebuild Projections

```bash
# Delete projection
psql -U event_user -d event_sourcing_demo -c "DELETE FROM bank_accounts;"

# Rebuild from events via API
curl -X POST http://localhost:8000/api/projections/rebuild

# Verify data is back!
psql -U event_user -d event_sourcing_demo -c "SELECT * FROM bank_accounts;"
```

## Common Issues

### Port 8000 Already in Use
```bash
php artisan serve --port=8001
```

### PostgreSQL Authentication Failed
Edit PostgreSQL config:
```bash
sudo nano /etc/postgresql/15/main/pg_hba.conf

# Change peer to md5 for local connections
local   all             all                                     md5
host    all             all             127.0.0.1/32            md5

# Restart PostgreSQL
sudo systemctl restart postgresql
```

### Permission Denied on Database
```bash
sudo -u postgres psql
GRANT ALL PRIVILEGES ON DATABASE event_sourcing_demo TO your_user;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO your_user;
\q
```

## Next Steps

1. Explore the code in `app/EventSourcing/`
2. Try modifying an account and viewing its event history
3. Delete the `bank_accounts` table and rebuild from events
4. Add your own events (e.g., `MoneyTransferred`)
5. Create additional projections (e.g., account balance history)

Enjoy exploring Event Sourcing! 🚀
