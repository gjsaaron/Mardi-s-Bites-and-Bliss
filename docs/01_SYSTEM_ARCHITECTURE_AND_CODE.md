# System Architecture & PHP Code Reference

## 1. Request Flow & Layered Architecture

```text
+-------------------------------------------------------------------+
|  Frontend / Client (Browser fetch(), FormData, Windows CLI Task)  |
|  - Public Showcase, Booking, Quote, Reference Tracker             |
|  - Admin Dashboard, Calendar, Bookings, Inventory, Finance, HA    |
+---------------------------------+---------------------------------+
                                  | HTTP/JSON, multipart/form-data, or CLI
                                  v
+-------------------------------------------------------------------+
|  Thin Endpoint Layer (api/**/*.php & jobs/daily_stock_check.php)  |
|  - requireHttpMethod() / PHP_SAPI === 'cli'                       |
|  - requireAdminAuth() on all Admin endpoints                      |
|  - jsonSuccess() / jsonError() standard envelope                  |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|  Domain Service Layer (modules/*/*Service.php)                    |
|  - Input validation & normalization (shared/helpers/validator.php)|
|  - File upload handling (receipts, .xlsx staging)                 |
|  - ZERO raw table SQL; passes 'public' or 'admin' role            |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|  PostgreSQL Connection Layer (shared/config/database.php)         |
|  - Native pg_connect() / pg_query_params()                        |
|  - Multi-host HA: target_session_attrs=read-write connect_timeout=5|
|  - Clean RAISE EXCEPTION extraction & HTTP 503 JSON fallback      |
+---------------------------------+---------------------------------+
                                  | SELECT * FROM fn_*() / CALL sp_*()
                                  v
+-------------------------------------------------------------------+
|  PostgreSQL 18 Engine (SECURITY DEFINER SET search_path = public) |
|  - 26 fn_* read functions, 17 sp_* write procedures, 6 triggers   |
|  - 15 tables, 30 custom indexes, 1M+ ledger rows, HA replication  |
+-------------------------------------------------------------------+
```

---

## 2. Directory & Ownership Map

| Folder / File | Owner | Purpose |
| :--- | :--- | :--- |
| `database/` | **Backend** | Ordered PostgreSQL DDL, indexes, triggers, functions, procedures, grants, seed, 1M generator, benchmarks, HA runbook |
| `shared/config/` | **Backend** | `.env` loader (`env.php`), path/URL constants (`config.php`), native PostgreSQL HA connection layer (`database.php`) |
| `shared/helpers/` | **Backend** | Standard JSON responses (`response.php`), session guard (`auth_guard.php`), validation/upload checks (`validator.php`) |
| `modules/` | **Backend** | Domain services (`auth`, `bookings`, `catalog`, `customers`, `dashboard`, `finance`, `import`, `inventory`, `notifications`, `system`) |
| `api/` | **Backend** | 41 thin JSON / CSV / binary-image / multipart HTTP endpoints |
| `jobs/` | **Backend** | CLI-only scheduled job (`daily_stock_check.php`) for Windows Task Scheduler |
| `uploads/` | **Backend** | Protected storage for `receipts/` and staged `imports/` with `.htaccess` HTTP denial |
| `index.php`, `pages/`, `shared/components/`, `assets/` | **Frontend** | UI templates, views, CSS, and client-side JS (untouched by backend) |

---

## 3. Complete Backend File-by-File Manifest

| File Path | Layer / DB Role | Purpose | Key Functions / Routines Called |
| :--- | :--- | :--- | :--- |
| `.env.example` | Config / N/A | Documents local and two-machine HA environment variables | `loadEnv()` (reads `.env`) |
| `.gitignore` | Config / N/A | Ignores `.env`, vendor, logs, and uploaded files while keeping `.htaccess` | N/A |
| `AGENTS.md` | Governance / N/A | Defines non-negotiable PostgreSQL DBA rubric and security rules | N/A |
| `API_CONTRACT.md` | Contract / N/A | Documents all public, admin, finance, import, and HA endpoints | N/A |
| `FRONTEND_HANDOFF.md` | Handoff / N/A | Guides frontend integration with `fetch()`, `FormData`, and cookies | N/A |
| `README.md` | Root / N/A | Repository title placeholder | N/A |
| `database/00_roles.sql` | Database / `postgres` | Idempotently creates `mardis_public_role` and `mardis_admin_role` | `CREATE ROLE`, `GRANT CONNECT` |
| `database/01_schema.sql` | Database / `postgres` | Creates all 15 normalized tables, CHECK constraints, and generated columns | `CREATE TABLE` |
| `database/02_indexes.sql` | Database / `postgres` | Creates 30 custom B-Tree, composite, partial, expression, and `INCLUDE` indexes | `CREATE INDEX` |
| `database/03_triggers.sql` | Database / `postgres` | Creates 4 trigger functions and attaches 6 triggers across 4 tables | `trg_fn_*`, `pg_advisory_xact_lock()` |
| `database/04_functions.sql` | Database / `postgres` | Defines all 26 `SECURITY DEFINER` read/helper functions (`fn_*`) | `fn_*` |
| `database/05_procedures.sql` | Database / `postgres` | Defines all 17 `SECURITY DEFINER` write procedures (`sp_*`) | `sp_*` |
| `database/06_grants.sql` | Database / `postgres` | Revokes all table/sequence/`PUBLIC` rights and grants least-privilege `EXECUTE` | `REVOKE ALL`, `GRANT EXECUTE` |
| `database/07_seed_catalog.sql` | Database / `postgres` | Idempotently seeds 1 admin, 6 packages (24 tiers), 2 add-ons (4 tiers), 12 consumables, 178 mappings | `INSERT ... ON CONFLICT` |
| `database/08_generate_1m.sql` | Database / `postgres` | Generates 1,000 historical customers, 2,000 bookings, and 1,000,000 ledger rows | `generate_series()`, `VACUUM ANALYZE` |
| `database/09_benchmark_indexes.sql` | Database / `postgres` | Benchmarks Seq Scan vs Index/Index-Only Scan on 1M+ rows | `EXPLAIN (ANALYZE, BUFFERS)` |
| `database/10_ha_replication_role.sql` | Database / `postgres` | Creates `replicator` role with `REPLICATION` and zero table access | `CREATE ROLE`, `REVOKE ALL` |
| `database/11_ha_failover_runbook.md` | Operations / N/A | Two-machine Option 2 HA setup, live failover demo, and `pg_rewind` runbook | `pg_basebackup`, `pg_promote()` |
| `shared/config/env.php` | Shared Config / N/A | Parses `.env` into `$_ENV`, `$_SERVER`, and `getenv()` | `loadEnv()`, `env()` |
| `shared/config/config.php` | Shared Config / N/A | Defines `APP_NAME`, `ROOT_PATH`, `BASE_URL`, `UPLOADS_PATH`, `RECEIPTS_UPLOAD_PATH` | `env()` |
| `shared/config/database.php` | Shared DB / `public`, `admin` | Native `pgsql` connection pooler with HA multi-host support and error extraction | `getDbConnection()`, `dbQuery()`, `dbFetchAll()`, `dbFetchOne()`, `dbCallProcedure()` |
| `shared/helpers/response.php` | Shared Helper / N/A | Emits standard JSON envelopes, enforces HTTP methods, decodes JSON body | `jsonSuccess()`, `jsonError()`, `requireHttpMethod()`, `getJsonBody()` |
| `shared/helpers/auth_guard.php` | Shared Helper / N/A | Hardened admin session management (`HttpOnly`, `SameSite=Lax`, ID regeneration) | `startAdminSession()`, `loginAdminSession()`, `logoutAdminSession()`, `requireAdminAuth()` |
| `shared/helpers/validator.php` | Shared Helper / N/A | Validates strings, emails, dates, times, numbers, enums, pagination, and 5 MB image uploads | `normalizePhone()`, `validateReceiptUpload()`, `validatePagination()` |
| `modules/auth/AuthService.php` | Service / `admin` | Verifies admin credentials via `password_verify()` and starts session | `fn_get_admin_by_email` |
| `modules/bookings/PublicBookingService.php` | Service / `public` | Handles guest bookings, custom quotes, reference tracking, and receipt uploads | `sp_create_standard_booking`, `sp_create_custom_quote`, `fn_track_booking`, `sp_upload_payment_proof` |
| `modules/bookings/CalendarService.php` | Service / `admin` | Loads admin monthly calendar and sets daily event capacity overrides | `fn_get_admin_calendar`, `sp_set_daily_capacity` |
| `modules/bookings/AdminBookingService.php` | Service / `admin` | Manages booking list/detail, manual bookings, status lifecycle, receipts, and prep sheets | `fn_list_admin_bookings`, `fn_get_booking_detail`, `fn_get_payment_proof_path`, `sp_create_manual_booking`, `sp_admin_update_booking_status`, `fn_get_event_prep_sheet` |
| `modules/catalog/CatalogService.php` | Service / `public` | Serves active packages/add-ons and monthly availability slots | `fn_get_catalog_packages`, `fn_get_catalog_addons`, `fn_get_month_availability` |
| `modules/customers/CustomerService.php` | Service / `admin` | Serves paginated repeat-customer directory and booking history | `fn_list_customers`, `fn_get_customer_detail` |
| `modules/dashboard/DashboardService.php` | Service / `admin` | Aggregates upcoming 7-day events, inventory health, pending counts, and alerts | `fn_get_dashboard_summary` |
| `modules/finance/FinanceService.php` | Service / `admin` | Serves cash flow/sales summaries, 1M-row ledger, and manual expense C_UD | `fn_get_cashflow_summary`, `fn_get_sales_summary`, `fn_list_ledger`, `sp_create_expense`, `sp_update_expense`, `sp_delete_expense` |
| `modules/finance/ReportService.php` | Service / `admin` | Generates RFC-4180 CSV exports with formula-injection neutralization | `fn_export_report_rows` |
| `modules/import/XlsxReader.php` | Service / N/A | Native `ZipArchive` + `SimpleXMLElement` `.xlsx` parser (shared strings, serial dates) | `XlsxReader::readFile()` |
| `modules/import/ExcelImportService.php` | Service / `admin` | Parses `GRAZING 2026` & 3-tab workbooks, stages tokens, commits historical batches | `sp_import_historical_batch` |
| `modules/inventory/InventoryService.php` | Service / `admin` | Manages consumables, stock adjustments, logs, mappings, and 3–7 day readiness | `fn_list_inventory_items`, `sp_save_inventory_item`, `sp_delete_inventory_item`, `sp_adjust_inventory_stock`, `fn_list_inventory_logs`, `fn_get_consumable_mappings`, `sp_save_consumable_mappings`, `fn_check_event_stock_readiness`, `sp_run_daily_stock_readiness_check` |
| `modules/notifications/Mailer.php` | Service / N/A | Sends SMTP/mail alerts and gracefully logs/skips when SMTP env vars are blank | `Mailer::send()` |
| `modules/notifications/NotificationService.php` | Service / `admin` | Lists notifications, marks read, fetches unsent emails, marks email sent | `fn_list_notifications`, `sp_mark_notifications_read`, `fn_get_unsent_email_notifications`, `sp_mark_notification_email_sent` |
| `modules/system/SystemService.php` | Service / `public`, `admin` | Queries connected DB node identity/role and `pg_stat_replication` standbys | `fn_get_db_node_status`, `fn_get_replication_status` |
| `api/auth/login.php` | Endpoint / `admin` | `POST` admin login and session creation | `AuthService::login()` |
| `api/auth/logout.php` | Endpoint / `admin` | `POST` admin logout and session destruction | `AuthService::logout()` |
| `api/auth/me.php` | Endpoint / `admin` | `GET` current authenticated admin profile | `requireAdminAuth()` |
| `api/bookings/admin_list.php` | Endpoint / `admin` | `GET` paginated/filtered admin bookings list | `AdminBookingService::listBookings()` |
| `api/bookings/calendar.php` | Endpoint / `admin` | `GET` admin master calendar for a month | `CalendarService::getAdminCalendar()` |
| `api/bookings/create.php` | Endpoint / `public` | `POST` guest standard booking with optional receipt upload | `PublicBookingService::createStandardBooking()` |
| `api/bookings/detail.php` | Endpoint / `admin` | `GET` full booking detail + competing same-date inquiries | `AdminBookingService::getBookingDetail()` |
| `api/bookings/manual_create.php` | Endpoint / `admin` | `POST` manual walk-in or Messenger booking | `AdminBookingService::createManualBooking()` |
| `api/bookings/prep_sheet.php` | Endpoint / `admin` | `GET` printable/mobile event prep sheet with required consumables | `AdminBookingService::getPrepSheet()` |
| `api/bookings/quote.php` | Endpoint / `public` | `POST` guest custom grazing quote request | `PublicBookingService::createCustomQuote()` |
| `api/bookings/receipt_image.php` | Endpoint / `admin` | `GET` secure receipt image byte stream (`realpath` + `finfo_file`) | `AdminBookingService::getPaymentProofPath()` |
| `api/bookings/send_receipt_email.php` | Endpoint / `public` | `POST` verifies ownership & emails official digital receipt | `PublicBookingService::trackBooking()`, `Mailer::sendPaymentReceiptEmail()` |
| `api/bookings/track.php` | Endpoint / `public` | `GET` public reference tracker by code + phone/email | `PublicBookingService::trackBooking()` |
| `api/bookings/update_status.php` | Endpoint / `admin` | `POST` booking lifecycle & payment verification actions | `AdminBookingService::updateBookingStatus()` |
| `api/bookings/upload_receipt.php` | Endpoint / `public` | `POST` guest payment receipt upload via reference tracker | `PublicBookingService::uploadPaymentProof()` |
| `api/catalog/availability.php` | Endpoint / `public` | `GET` monthly slot availability for guest booking calendar | `CatalogService::getMonthAvailability()` |
| `api/catalog/admin_packages.php` | Endpoint / `admin` | `GET` all packages (active & inactive) with tiers | `CatalogService::getAdminPackages()` |
| `api/catalog/packages.php` | Endpoint / `public` | `GET` active grazing sets and add-ons with tiers | `CatalogService::getCatalog()` |
| `api/catalog/save_package.php` | Endpoint / `admin` | `POST` create or update a package and sync pax tiers | `CatalogService::savePackage()` |
| `api/catalog/set_capacity.php` | Endpoint / `admin` | `POST` daily event capacity override (`0` = blocked) | `CalendarService::setDailyCapacity()` |
| `api/catalog/toggle_package.php` | Endpoint / `admin` | `POST` toggle package active/inactive status | `CatalogService::togglePackageStatus()` |
| `api/customers/detail.php` | Endpoint / `admin` | `GET` customer profile and chronological booking history | `CustomerService::getCustomerDetail()` |
| `api/customers/list.php` | Endpoint / `admin` | `GET` paginated customer directory with repeat-only filter | `CustomerService::listCustomers()` |
| `api/dashboard/summary.php` | Endpoint / `admin` | `GET` priority admin dashboard summary | `DashboardService::getSummary()` |
| `api/finance/cashflow_summary.php` | Endpoint / `admin` | `GET` Money In, Money Out, Net Cash Flow, and Collectibles Due | `FinanceService::getCashflowSummary()` |
| `api/finance/expense_create.php` | Endpoint / `admin` | `POST` create manual `Money_Out` expense | `FinanceService::createExpense()` |
| `api/finance/expense_delete.php` | Endpoint / `admin` | `POST` delete manual `Money_Out` expense | `FinanceService::deleteExpense()` |
| `api/finance/expense_update.php` | Endpoint / `admin` | `POST` update manual `Money_Out` expense | `FinanceService::updateExpense()` |
| `api/finance/export_csv.php` | Endpoint / `admin` | `GET` stream RFC-4180 CSV report download | `ReportService::buildCsv()` |
| `api/finance/ledger.php` | Endpoint / `admin` | `GET` paginated chronological ledger across 1M+ rows | `FinanceService::listLedger()` |
| `api/finance/sales_summary.php` | Endpoint / `admin` | `GET` sales totals aggregated by package and month | `FinanceService::getSalesSummary()` |
| `api/import/excel_commit.php` | Endpoint / `admin` | `POST` commit staged `.xlsx` import token atomically | `ExcelImportService::commit()` |
| `api/import/excel_preview.php` | Endpoint / `admin` | `POST` parse & validate `.xlsx` workbook (max 10 MB) | `ExcelImportService::preview()` |
| `api/inventory/adjust.php` | Endpoint / `admin` | `POST` adjust consumable stock (`Stock_In`, `Manual_Usage`, `Spoilage_Adjustment`) | `InventoryService::adjustStock()` |
| `api/inventory/delete.php` | Endpoint / `admin` | `POST` delete unmapped consumable item | `InventoryService::deleteItem()` |
| `api/inventory/list.php` | Endpoint / `admin` | `GET` paginated consumable inventory list | `InventoryService::listItems()` |
| `api/inventory/logs.php` | Endpoint / `admin` | `GET` paginated stock audit history | `InventoryService::listLogs()` |
| `api/inventory/mappings.php` | Endpoint / `admin` | `GET` consumable mappings for a package/add-on tier | `InventoryService::getMappings()` |
| `api/inventory/mappings_save.php` | Endpoint / `admin` | `POST` replace consumable mappings for a tier | `InventoryService::saveMappings()` |
| `api/inventory/readiness.php` | Endpoint / `admin` | `GET` 3–7 day confirmed event stock readiness & deficits | `InventoryService::checkReadiness()` |
| `api/inventory/save.php` | Endpoint / `admin` | `POST` create or update a consumable inventory item | `InventoryService::saveItem()` |
| `api/notifications/list.php` | Endpoint / `admin` | `GET` paginated admin notification feed | `NotificationService::listNotifications()` |
| `api/notifications/mark_read.php` | Endpoint / `admin` | `POST` mark one or all notifications as read | `NotificationService::markRead()` |
| `api/system/health.php` | Endpoint / `public` | `GET` connected PostgreSQL node status (Primary vs Standby) | `SystemService::getNodeStatus()` |
| `api/system/replication.php` | Endpoint / `admin` | `GET` live streaming replication metrics from `pg_stat_replication` | `SystemService::getReplicationStatus()` |
| `jobs/daily_stock_check.php` | CLI Job / `admin` | Runs 3–7 day readiness check & dispatches unsent email alerts | `InventoryService::runDailyStockCheck()`, `NotificationService::getUnsentEmails()`, `Mailer::send()` |
| `uploads/imports/.htaccess` | Security / N/A | Denies HTTP access & PHP execution in staged imports directory | Apache `Require all denied` |
| `uploads/receipts/.htaccess` | Security / N/A | Denies HTTP access & PHP execution in uploaded receipts directory | Apache `Require all denied` |

---

## 4. Detailed PHP Module Reference

### `shared/config/`
- **`env.php`**: `loadEnv(?string $envFile = null)` (thread-safe per-request `$_ENV`/`$_SERVER` loader without `putenv()`), `env(string $key, ?string $default = null)`.
- **`config.php`**: Sets `date_default_timezone_set('Asia/Manila')` and defines `APP_NAME`, `ROOT_PATH`, `SHARED_PATH`, `UPLOADS_PATH`, `RECEIPTS_UPLOAD_PATH`, and `BASE_URL`.
- **`database.php`**: `resetDbError()`, `getDbError()`, `extractPgExceptionMessage()`, `buildPgConnString(string $role)` (normalizes comma-separated `DB_HOST`/`DB_PORT` with `target_session_attrs=read-write connect_timeout=5`), `getDbConnection(string $role = 'public', bool $abortOnFailure = true)` (executes `SET TIME ZONE 'Asia/Manila';` after `pg_connect()`, returns HTTP `503` JSON on failure), `dbQuery()`, `dbFetchAll()`, `dbFetchOne()`, `dbCallProcedure()`.

### `shared/helpers/`
- **`response.php`**: `jsonSuccess()`, `jsonError()`, `requireHttpMethod()`, `getJsonBody()`.
- **`auth_guard.php`**: `startAdminSession()` (`MBB_ADMIN_SESS`, `HttpOnly`, `SameSite=Lax`), `loginAdminSession()` (`session_regenerate_id(true)`), `logoutAdminSession()`, `getAuthenticatedAdmin()`, `requireAdminAuth()`.
- **`validator.php`**: `normalizePhone()`, `validatePhone()` (canonical `09XXXXXXXXX`, rejects non-PH/invalid lengths), `validatePositiveIntRange()`, `validateRequiredString()`, `validateOptionalString()`, `validateEmail()`, `validateDate()`, `validateTime()`, `validatePositiveInt()`, `validateNonNegativeNumber()`, `validateEnum()`, `validatePagination()`, `validateReceiptUpload()` (`finfo_file()` MIME check for JPEG/PNG/WEBP, max 5 MB).

### `modules/` & `jobs/`
- **`AuthService`** (`admin`): `login()`, `logout()`, `me()` -> `fn_get_admin_by_email`.
- **`CatalogService`** (`public`): `getCatalog()`, `getMonthAvailability()` -> `fn_get_catalog_packages`, `fn_get_catalog_addons`, `fn_get_month_availability`.
- **`PublicBookingService`** (`public`): `createStandardBooking()`, `createCustomQuote()`, `trackBooking()`, `uploadPaymentProof()` -> `sp_create_standard_booking`, `sp_create_custom_quote`, `fn_track_booking`, `sp_upload_payment_proof` (deletes orphaned receipt files on DB failure).
- **`CalendarService`** (`admin`): `getAdminCalendar()`, `setDailyCapacity()` -> `fn_get_admin_calendar`, `sp_set_daily_capacity`.
- **`AdminBookingService`** (`admin`): `listBookings()`, `getBookingDetail()`, `getPaymentProofPath()`, `createManualBooking()`, `updateBookingStatus()`, `getPrepSheet()` -> `fn_list_admin_bookings`, `fn_get_booking_detail`, `fn_get_payment_proof_path`, `sp_create_manual_booking`, `sp_admin_update_booking_status`, `fn_get_event_prep_sheet`.
- **`CustomerService`** (`admin`): `listCustomers()`, `getCustomerDetail()` -> `fn_list_customers`, `fn_get_customer_detail`.
- **`DashboardService`** (`admin`): `getSummary()` -> `fn_get_dashboard_summary`.
- **`InventoryService`** (`admin`): `listItems()`, `saveItem()`, `deleteItem()`, `adjustStock()`, `listLogs()`, `getMappings()`, `saveMappings()`, `checkReadiness()`, `runDailyStockCheck()` -> `fn_list_inventory_items`, `sp_save_inventory_item`, `sp_delete_inventory_item`, `sp_adjust_inventory_stock`, `fn_list_inventory_logs`, `fn_get_consumable_mappings`, `sp_save_consumable_mappings`, `fn_check_event_stock_readiness`, `sp_run_daily_stock_readiness_check`.
- **`NotificationService`** (`admin`): `listNotifications()`, `markRead()`, `getUnsentEmails()`, `markEmailSent()` -> `fn_list_notifications`, `sp_mark_notifications_read`, `fn_get_unsent_email_notifications`, `sp_mark_notification_email_sent`.
- **`Mailer`** (N/A): `send()`, `sendBookingConfirmation()`, `sendQuoteAcknowledgement()` (skips & logs cleanly when SMTP env vars are blank).
- **`FinanceService`** (`admin`): `getCashflowSummary()`, `getSalesSummary()`, `listLedger()`, `createExpense()`, `updateExpense()`, `deleteExpense()` -> `fn_get_cashflow_summary`, `fn_get_sales_summary`, `fn_list_ledger`, `sp_create_expense`, `sp_update_expense`, `sp_delete_expense`.
- **`ReportService`** (`admin`): `sanitizeCsvCell()`, `buildCsv()` -> `fn_export_report_rows`.
- **`XlsxReader`** (N/A): `readFile()`, `excelSerialToDate()` (native `ZipArchive` + `SimpleXMLElement`).
- **`ExcelImportService`** (`admin`): `preview()`, `commit()` -> `sp_import_historical_batch`.
- **`SystemService`** (`public` & `admin`): `getNodeStatus()` (`public` -> `fn_get_db_node_status`), `getReplicationStatus()` (`admin` -> `fn_get_replication_status`).
- **`jobs/daily_stock_check.php`** (CLI-only, `admin`): Executes `runDailyStockCheck(3, 7)`, dispatches unsent email alerts, marks `email_sent = TRUE`, and prints a JSON summary.

---

## 5. Security Architecture Breakdown
- **Session Hardening:** `auth_guard.php` sets `MBB_ADMIN_SESS` with `httponly=true`, `samesite=Lax`, `secure` when HTTPS, and calls `session_regenerate_id(true)` on login.
- **Password Hashing:** `admins.password_hash` stores `PASSWORD_BCRYPT` hashes verified with `password_verify()`.
- **Upload & Streaming Security:** Receipts are validated via `finfo_file()` (`image/jpeg`, `image/png`, `image/webp`, max 5 MB), stored under randomized `bin2hex(random_bytes(16))` filenames, blocked from direct Apache HTTP access via `.htaccess`, and streamed only to authenticated admins in `receipt_image.php` after `realpath()` containment verification inside `RECEIPTS_UPLOAD_PATH` and `X-Content-Type-Options: nosniff`.
- **CSV Formula-Injection Sanitization:** `ReportService::sanitizeCsvCell()` prefixes any cell starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with a single quote (`'`) before RFC-4180 `fputcsv(..., ',', '"', '')`.
- **Database Isolation:** Every `fn_*` and `sp_*` routine is declared `SECURITY DEFINER SET search_path = public, pg_temp`, while `mardis_public_role`, `mardis_admin_role`, and `replicator` have zero direct table or sequence privileges.

---

## 6. Design-to-Implementation Change Log (Slices 1–6)
1. **Split Payment Tracking + Generated Balance (`01_schema.sql`):** `bookings` stores both `down_payment_verified` and `amount_paid_total`, with `balance_due NUMERIC(12,2) GENERATED ALWAYS AS (GREATEST(total_price - amount_paid_total, 0)) STORED` to support multi-stage payments cleanly.
2. **Expanded Booking Source & Status Enums (`01_schema.sql`):** Added `'Web_Standard'`, `'Web_Custom_Quote'`, and `'Manual_WalkIn_Messenger'` to `bookings_booking_source_check`, and `'Quote Sent'` to `bookings_status_check` for Slice 2–3 workflows.
3. **Notification Email Dispatch & Shortage Alerts (`01_schema.sql`, `02_indexes.sql`):** Added `'Custom_Quote'`, `'Receipt_Uploaded'`, and `'Event_Stock_Shortage'` to `notifications_notification_type_check`, plus `email_sent BOOLEAN NOT NULL DEFAULT FALSE` and partial index `idx_notifications_unsent_email` for `jobs/daily_stock_check.php`.
4. **Native `.xlsx` Reader (`modules/import/XlsxReader.php`):** Built a zero-dependency `ZipArchive` + `SimpleXMLElement` parser supporting both `Mardis.xlsx` (`GRAZING 2026`) and standard 3-tab workbooks without requiring Composer.
5. **HA Monitoring Functions (`04_functions.sql`):** Added `fn_get_db_node_status()` (using `pg_class.reltuples` for `< 5 ms` response) and `fn_get_replication_status()` (`pg_stat_replication`) for live failover verification.
6. **QA Hardening & Owner CRUD:** Added `Asia/Manila` timezone enforcement in PHP & PostgreSQL, 3-day advance prep lead time (`>= today + 4 days`), strict PH `^09[0-9]{9}$` phone normalization, thread-safe `env.php` (no `putenv()`), `unit_cost` on `inventory_items`, and admin package CRUD (`fn_admin_list_packages`, `sp_admin_save_package`, `sp_admin_toggle_package_status`).
