# Deployment, Maintenance & Operations Manual

## 1. Windows + XAMPP/Apache + PHP 8.5 + PostgreSQL 18 Setup

### A. Required PHP Extensions (`C:\xampp\php\php.ini`)
Ensure the following extensions are uncommented and enabled:
```ini
extension=pgsql
extension=pdo_pgsql
extension=fileinfo
extension=zip
extension=mbstring
extension=openssl
```

### B. Apache `libpq.dll` Configuration (`C:\xampp\apache\conf\httpd.conf`)
On Windows XAMPP, Apache needs `libpq.dll` loaded before `mod_php` so `pg_connect()` works over HTTP:
```apache
LoadFile "C:/xampp/php/libpq.dll"
```
Restart Apache from the XAMPP Control Panel after editing `php.ini` or `httpd.conf`.

---

## 2. `.env` Variable Reference

Copy `.env.example` to `.env` in the repository root (`shared/config/env.php` loads it automatically):

| Variable | Default / Example | Description |
| :--- | :--- | :--- |
| `APP_ENV` | `local` | Environment label |
| `BASE_URL` | `/Mardi-s-Bites-and-Bliss` | Base URL path relative to web root |
| `DB_HOST` | `localhost` *(or `IP1,IP2` for HA)* | Single host or comma-separated Primary,Standby IPs |
| `DB_PORT` | `5432` *(or `5432,5432`)* | Matching comma-separated PostgreSQL port(s) |
| `DB_NAME` | `mardis_bites_and_bliss` | Target PostgreSQL database name |
| `DB_CONNECT_TIMEOUT` | `5` | libpq connection timeout in seconds per host |
| `DB_TARGET_SESSION_ATTRS` | `read-write` | Ensures PHP connects only to the active Primary node |
| `DB_PUBLIC_USER` / `DB_PUBLIC_PASS` | `mardis_public_role` | Least-privilege public guest role credentials |
| `DB_ADMIN_USER` / `DB_ADMIN_PASS` | `mardis_admin_role` | Least-privilege authenticated admin role credentials |
| `DB_REPLICATOR_USER` / `DB_REPLICATOR_PASS` | `replicator` | Streaming replication role (used by `pg_basebackup`, not PHP) |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME` | *(blank locally)* | Optional SMTP settings for `Mailer.php`; skipped gracefully when blank |

---

## 3. Ordered Database Bootstrap Sequence

Create the empty database `mardis_bites_and_bliss` (UTF8), then execute the SQL scripts in strict order with `ON_ERROR_STOP=1`:

```powershell
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/00_roles.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/01_schema.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/02_indexes.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/03_triggers.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/04_functions.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/05_procedures.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/07_seed_catalog.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/10_ha_replication_role.sql
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/06_grants.sql

# Optional for lightweight dev; REQUIRED for 1M-row scale & defense benchmarks:
psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/08_generate_1m.sql
```
*(Always re-run `database/06_grants.sql` after any modification to `04_functions.sql` or `05_procedures.sql`.)*

---

## 4. Windows Task Scheduler Configuration (`jobs/daily_stock_check.php`)

To run the 3–7 day event stock readiness check and email dispatch automatically each morning at `07:00 AM`:

1. Open **Task Scheduler** (`taskschd.msc`) -> **Create Task...**
2. **General:** Name `Mardis Daily Stock Readiness Check`, select **Run whether user is logged on or not**.
3. **Triggers:** New -> **Daily** at `7:00:00 AM`, Enabled.
4. **Actions:** New -> **Start a program**:
   - **Program/script:** `C:\xampp\php\php.exe`
   - **Add arguments:** `C:\xampp\htdocs\Mardi-s-Bites-and-Bliss\jobs\daily_stock_check.php`
   - **Start in:** `C:\xampp\htdocs\Mardi-s-Bites-and-Bliss`
5. Test manually via PowerShell:
   ```powershell
   C:\xampp\php\php.exe C:\xampp\htdocs\Mardi-s-Bites-and-Bliss\jobs\daily_stock_check.php
   ```

---

## 5. Routine Maintenance & HA Operations

- **Logical Backups (`pg_dump` / `pg_restore`):**
  ```powershell
  pg_dump -h localhost -U postgres -Fc -d mardis_bites_and_bliss -f "mardis_backup_$(Get-Date -Format yyyyMMdd).dump"
  pg_restore -h localhost -U postgres -d mardis_bites_and_bliss --clean --if-exists mardis_backup_YYYYMMDD.dump
  ```
- **`VACUUM ANALYZE` Cadence:** Run `VACUUM ANALYZE transactions_ledger;` after bulk historical Excel imports or monthly batch writes to keep `idx_ledger_date_type_amount` Index-Only Scans and `pg_class.reltuples` statistics accurate.
- **Upload Cleanup:** Staged `.xlsx` token files in `uploads/imports/` are auto-deleted on `excel_commit.php`; periodically prune abandoned preview `.json` files older than 24 hours. Receipt images in `uploads/receipts/` are retained for audit history and served exclusively via `/api/bookings/receipt_image.php`.
- **High Availability Failover & Recovery:** For full two-machine streaming replication setup, live failover (`Stop-Service` + `pg_promote()`), and `pg_rewind` / `pg_basebackup` rejoin procedures, follow [11_ha_failover_runbook.md](../database/11_ha_failover_runbook.md).
