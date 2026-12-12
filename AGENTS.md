# AGENTS.md — Mardi's Bites and Bliss (Backend & DBA Engineering Rules)

## 1. Tech Stack & Runtime Environment
- **Backend Language:** Native PHP 8.5+ (modular services in `modules/`, thin JSON endpoints in `api/`, no full-stack frameworks).
- **Database Engine:** PostgreSQL via native `pgsql` extension (`pg_connect`, `pg_query_params`) in `shared/config/database.php`. NEVER use MySQL, mysqli, or raw PDO.
- **SQL Execution Command:** Always run SQL scripts via CLI with strict error halting:
  `psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f <file.sql>`
- **Base URL & Environment:** Load all DB hosts, ports, roles, passwords, SMTP settings, and `BASE_URL` from `.env` via `shared/config/env.php` (never hardcode secrets).

## 2. Strict PostgreSQL DBA Rubric Rules (NON-NEGOTIABLE)
1. **Zero Direct Table SQL in PHP (Rubrics #3, #4, #5):**
   - PHP files in `modules/`, `api/`, and `jobs/` MUST NEVER execute raw `SELECT`, `INSERT`, `UPDATE`, or `DELETE` against base tables.
   - **Reads / Search / Filter / Reports (Rubric #3):** MUST call PostgreSQL stored functions (`SELECT * FROM fn_...($1, $2)`).
   - **Creates / Updates / Deletes (Rubric #4):** MUST call PostgreSQL stored procedures (`CALL sp_...($1, $2)`).
   - **Returning Values from Procedures:** Use `INOUT` parameters in PostgreSQL 14+ procedures and pass `NULL` placeholders in `CALL sp_...($1, NULL)` so `pg_query_params()` returns the generated ID / reference code cleanly. Never convert a C_UD write into a `FUNCTION` just to return an ID.
2. **Least-Privilege Roles & Security (Rubric #5):**
   - Never connect PHP as `postgres`.
   - Maintain two login roles in `database/00_roles.sql`: `mardis_public_role` (guest showcase/booking/tracker) and `mardis_admin_role` (authenticated admin ops).
   - In `database/06_grants.sql` (always re-run after modifying `04_functions.sql` or `05_procedures.sql`):
     1. `REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC, mardis_public_role, mardis_admin_role;`
     2. `REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, mardis_public_role, mardis_admin_role;`
     3. `REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;`
     4. `REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC;`
     5. Explicitly `GRANT EXECUTE` on each `fn_*` and `sp_*` only to the exact role that needs it.
   - Every `fn_*` and `sp_*` MUST be defined with `SECURITY DEFINER SET search_path = public, pg_temp` so business rules cannot be bypassed.
3. **Database Triggers (Rubric #6 — `database/03_triggers.sql`):**
   - Auto-maintain `customers.total_bookings_count` and `is_repeat_customer` (`>= 2` non-cancelled/non-rejected bookings).
   - Auto-insert a `Low_Stock_Restock` row in `notifications` whenever `inventory_items.current_stock <= reorder_threshold` (preventing duplicate unread alerts for the same item).
   - Auto-enforce daily event capacity on `bookings` when transitioning to `Confirmed` (checking `daily_capacities.max_events`, defaulting to `3`, where `0` = blocked date) with an advisory lock (`pg_advisory_xact_lock`) for concurrency safety.
   - Auto-update `updated_at` timestamps on `bookings`, `inventory_items`, and `daily_capacities`.
4. **1,000,000+ Row Scale & Indexes (Rubrics #1 & #2):**
   - `database/08_generate_1m.sql` uses `generate_series()` to insert >= 1,000,000 realistic rows into `transactions_ledger` dated `2018-01-01` through `2025-12-31` linked to valid historical `bookings` and `admins` (keeping 2026+ live data uncluttered while full-history queries benchmark 1M+ rows).
   - All list/search/ledger functions MUST support `p_limit` and `p_offset` pagination and return total counts efficiently using indexes in `database/02_indexes.sql`.
5. **High Availability Readiness (Rubric #7):**
   - `shared/config/database.php` MUST support comma-separated `DB_HOST` and `DB_PORT` values with `target_session_attrs=read-write connect_timeout=5`.
   - Never call `die()` on DB error; return a clean HTTP `503` JSON error through `shared/helpers/response.php`. Reset `$dbError` on every query call.

## 3. Database File Order (`database/`)
0. `00_roles.sql` — Create `mardis_public_role` & `mardis_admin_role` (idempotent `DO $$ ... END $$;`).
1. `01_schema.sql` — All 15 tables, constraints, and generated `balance_due` column (`GREATEST(total_price - amount_paid_total, 0)`).
2. `02_indexes.sql` — B-Tree, composite, partial, and expression indexes.
3. `03_triggers.sql` — Trigger functions & trigger attachments.
4. `04_functions.sql` — All `fn_*` read/search/report functions.
5. `05_procedures.sql` — All `sp_*` C_UD stored procedures with input validation and `RAISE EXCEPTION`.
6. `06_grants.sql` — Strict `REVOKE` from `PUBLIC` + least-privilege `GRANT EXECUTE`.
7. `07_seed_catalog.sql` — Seeded packages, add-ons (Donut Wall + Audio Guestbook), starter consumables & mappings, default admin.
8. `08_generate_1m.sql` — `generate_series()` script for 1,000,000+ rows.

## 4. Folder Ownership & Security Standards
- **Backend Owned (Safe to create/modify):** `database/`, `modules/`, `api/`, `jobs/`, `uploads/`, `shared/config/`, `shared/helpers/`, `.env.example`, `AGENTS.md`, `API_CONTRACT.md`.
- **Frontend Owned (DO NOT modify unless explicitly instructed):** `index.php`, `pages/`, `shared/components/`, `assets/`.
- **Standard JSON Envelope (`shared/helpers/response.php`):**
  - Success: `{"success": true, "data": <any>, "message": "<string>"}`
  - Error: `{"success": false, "error": "<clean message>"}` with proper HTTP codes (`400`, `401`, `403`, `404`, `405`, `409`, `422`, `500`, `503`).
- **Uploads & Auth Security:**
  - Verify admin sessions via `shared/helpers/auth_guard.php` (`HttpOnly`, `SameSite=Lax`, regenerated session ID on login) and `password_hash()` / `password_verify()`.
  - Validate uploaded receipts using `finfo_file()` (allow only `image/jpeg`, `image/png`, `image/webp`; max 5 MB), save with randomized filenames in `uploads/receipts/`, include an `.htaccess` blocking script execution and direct browsing, and serve files strictly through `/api/bookings/receipt_image.php`.