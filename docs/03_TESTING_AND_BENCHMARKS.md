# Verification, Security QA & 1M-Row Benchmark Report

## 1. Slice-by-Slice Functional & Integration Test Matrix (Slices 1–6)

| Slice | Test Scenario | Inputs / Action | Expected Outcome | Result |
| :-: | :--- | :--- | :--- | :---: |
| **1** | Foundation & Role Connection | `getDbConnection('public')` & `'admin'` + `extractPgExceptionMessage()` | Connects cleanly; `$dbError` resets on next query | **PASS** |
| **2** | Catalog & Month Availability | `CatalogService::getCatalog()`, `getMonthAvailability(2026, 12)` | `6` packages (`24` tiers), `2` add-ons (`4` tiers), `31` days | **PASS** |
| **2** | Guest Booking & Repeat Trigger | Create 2 standard bookings + 1 quote for `09171234567` | `customers.total_bookings_count = 3`, `is_repeat_customer = true` | **PASS** |
| **2** | Reference Tracker & Receipt Upload | Track with wrong phone vs valid email; upload 1x1 PNG | Wrong contact returns `null`; valid returns items + `proof_id = 1` | **PASS** |
| **3** | Admin Auth & Capacity Trigger | Login `admin@mardisbites.com`; cap `2026-12-28` = `1`; confirm 2 bookings | Booking #1 `Confirmed`; Booking #2 blocked by `trg_enforce_daily_event_capacity` | **PASS** |
| **3** | Lifecycle, Prep Sheet & Refund | `mark_fully_paid`, `complete`, `getPrepSheet()`, `reschedule`, `cancel` (`1500` refund) | `balance_due = 0`, `7` consumables listed, `Money_Out` `Customer Refund` logged | **PASS** |
| **4** | Low-Stock Trigger & Audit Log | Create item (`50` stock, `20` threshold), deduct `35` | `resulting_stock = 15`, `Low_Stock_Restock` alert + `inventory_logs` row | **PASS** |
| **4** | 3–7 Day Readiness & CLI Job | Reduce `Bamboo Skewers` below 5-day booking need; run `php jobs/daily_stock_check.php` | `Event_Stock_Shortage` created; `fn_get_dashboard_summary()` reflects shortage | **PASS** |
| **4** | Mapped Delete Guard | Delete mapped item vs unmapped item | Blocked while mapped; succeeds (`deleted = true`) after unmapping | **PASS** |
| **5** | Manual Expense C_UD | `sp_create_expense`, `sp_update_expense`, `sp_delete_expense` | Created, updated, and deleted `Money_Out` row (`booking_id IS NULL`) | **PASS** |
| **5** | Excel Preview, Commit & Dedup | `GRAZING 2026` + `Stock` + `Expenses` `.xlsx` committed twice | Run 1 imports `1/1/1`; Run 2 skips booking (`skipped_duplicates = 1`) | **PASS** |
| **5** | CSV Export & Neutralization | `ReportService::buildCsv('sales', ...)` + `sanitizeCsvCell('=CMD()')` | Valid RFC-4180 CSV (no PHP 8.5 warnings); `=CMD()` -> `'=CMD()` | **PASS** |
| **6** | HA Multi-Host & Health Endpoints | `buildPgConnString()` multi-host + `SystemService::getNodeStatus()` & `getReplicationStatus()` | `target_session_attrs=read-write`; `node_role = PRIMARY`, `ledger_row_count = 1000000` | **PASS** |

---

## 2. Security & Negative Verification Results

| Security Check | Verification Method | Result |
| :--- | :--- | :---: |
| Direct table access denied (`mardis_public_role`) | `psql -U mardis_public_role -c "SELECT * FROM bookings;"` | **ERROR: permission denied for table bookings** |
| Direct table access denied (`mardis_admin_role`) | `psql -U mardis_admin_role -c "SELECT * FROM bookings;"` | **ERROR: permission denied for table bookings** |
| Direct table access denied (`replicator`) | `psql -U replicator -c "SELECT * FROM bookings;"` | **ERROR: permission denied for table bookings** |
| Public role blocked from Admin routines | `dbQuery('SELECT * FROM fn_get_dashboard_summary()', [], 'public', false)` & `fn_list_admin_bookings`, `fn_get_cashflow_summary`, `fn_get_replication_status`, `sp_set_daily_capacity`, `sp_adjust_inventory_stock`, `sp_create_expense` | **ERROR: permission denied** |
| Zero raw table SQL in PHP | Automated scan across all `.php` files in `modules/`, `api/`, `jobs/` | **0 violations** (`25` `fn_*` reads, `17` `sp_*` calls) |
| PHP syntax validation | `php -l` across every `.php` file in `shared/`, `modules/`, `api/`, `jobs/` | **0 syntax errors** |

---

## 3. 1,000,000-Row Scale & Index Optimization Report

### A. Dataset Integrity (`database/08_generate_1m.sql`)
- **Customers:** `1,000` historical clients (`HIST-0000001`..`HIST-0001000`).
- **Bookings:** `2,000` historical `Completed` bookings (`MBB-HIST-00001`..`MBB-HIST-02000`) dated `2018-01-01` to `2025-12-31`.
- **Transactions Ledger:** `1,000,000` rows dated `2018-01-01` to `2025-12-31` (`VACUUM ANALYZE` executed).
- **Foreign Key Integrity Check:** `orphan_bookings = 0`, `orphan_admins = 0`.

### B. `EXPLAIN (ANALYZE, BUFFERS)` Benchmarks (`database/09_benchmark_indexes.sql`)

| Benchmark Query | Forced Seq Scan | Indexed / Index-Only Scan | Buffer Reduction & Speedup |
| :--- | :---: | :---: | :--- |
| **A. Cash Flow Summary (`2024-01-01`–`2024-12-31`)** | `324.331 ms` (`16,650` shared buffers) | `309.313 ms` (`736` shared buffers, `idx_ledger_date_type_amount` Parallel Index-Only Scan) | **22.6x fewer buffers read** (`16,650` -> `736`) |
| **B. Paginated Ledger (`2025`, `LIMIT 50`)** | `397.414 ms` (`16,740` buffers) | **`1.051 ms`** (`53` buffers, `idx_ledger_date_id_desc` Index Scan) | **~378x faster** |
| **C. Category + Date (`Ingredients >= 2025-06-01`, `LIMIT 50`)** | `268.036 ms` (`16,726` buffers) | **`2.227 ms`** (`54` buffers, `idx_ledger_category_date_desc` Index Scan) | **~120x faster** |

### C. Observed PHP Service Response Times (on 1,000,000 Rows)
- `FinanceService::getCashflowSummary('2024-01-01', '2024-12-31')`: **`91.12 ms`**
- `FinanceService::getSalesSummary('2024-01-01', '2024-12-31')`: **`149.86 ms`**
- `FinanceService::listLedger(['date_from' => '2025-01-01', 'date_to' => '2025-12-31', 'limit' => 50])`: **`386.76 ms`** (`124,911` matching rows)

---

## 4. Two-Machine HA Failover Rehearsal Log (Template)

Use this table during the two-laptop Option 2 rehearsal (see [11_ha_failover_runbook.md](../database/11_ha_failover_runbook.md)):

| Field | Recorded Value |
| :--- | :--- |
| **Rehearsal Date / Time** | `____-__-__ __:__` |
| **Primary IP & Hostname** | `___.___.___.___ (Machine 1)` |
| **Standby IP & Hostname** | `___.___.___.___ (Machine 2)` |
| **Pre-Failover `pg_stat_replication.state`** | `streaming` / `sync_state = async` |
| **Pre-Failover `/api/system/health.php` `server_addr`** | `___.___.___.___` (`PRIMARY`) |
| **Pre-Failover Write Verified on Standby?** | `[ ] Yes  [ ] No` (Ref / Tx ID: `________`) |
| **Primary `Stop-Service` Timestamp** | `__:__:__` |
| **Standby `pg_promote()` Timestamp** | `__:__:__` |
| **Post-Failover `/api/system/health.php` `server_addr`** | `___.___.___.___` (`PRIMARY`, `is_in_recovery = false`) |
| **Post-Failover Write Succeeded Without Apache Restart?** | `[ ] Yes  [ ] No` (Ref / Tx ID: `________`) |
| **Old Primary Rejoined as Standby (`pg_rewind` / `pg_basebackup`)?** | `[ ] Yes  [ ] No` |
