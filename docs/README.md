# Mardi's Bites and Bliss — SDLC Technical Documentation

## Project Overview
**Mardi's Bites and Bliss** is an event grazing, booking, consumable inventory, and cash-flow management platform built for a strict **PostgreSQL 18 + Native PHP 8.5+** architecture:
- **Backend Language:** Native PHP 8.5+ (`modules/`, `api/`, `jobs/`, `shared/config/`, `shared/helpers/`) with zero full-stack frameworks and zero Composer dependencies.
- **Database Engine:** PostgreSQL 18 accessed exclusively via the native `pgsql` extension (`pg_connect`, `pg_query_params`).
- **DBA Architecture Rules:**
  - **Zero Raw Table SQL in PHP:** All reads call `SELECT * FROM fn_...()` (`26` stored functions) and all writes call `CALL sp_...()` (`17` stored procedures) with `INOUT` return parameters.
  - **Least-Privilege Roles:** `mardis_public_role` (guest catalog, booking, tracker, health check), `mardis_admin_role` (authenticated admin ops), and `replicator` (WAL streaming only) have **zero** direct table or sequence privileges.
  - **1,000,000+ Row Scale:** `transactions_ledger` is populated with `1,000,000` historical rows (`2018-01-01` to `2025-12-31`) backed by `30` custom indexes (including covering `INCLUDE` and partial indexes).
  - **High Availability (Option 2):** Multi-host `DB_HOST=PRIMARY_IP,STANDBY_IP` with `target_session_attrs=read-write` and `connect_timeout=5` for automatic failover without restarting Apache or PHP.

---

## SDLC Documentation Table of Contents

| SDLC Phase | Document | Description |
| :--- | :--- | :--- |
| **1. Requirements & Contracts** | [API_CONTRACT.md](../API_CONTRACT.md) | Complete REST/JSON & multipart endpoint contract (`FR-01`–`FR-21`, `NFR-04`, `NFR-05`) |
| **1. Requirements & Governance** | [AGENTS.md](../AGENTS.md) | Non-negotiable PostgreSQL DBA rubric rules, folder ownership, and security standards |
| **2. System Design & Code** | [01_SYSTEM_ARCHITECTURE_AND_CODE.md](./01_SYSTEM_ARCHITECTURE_AND_CODE.md) | ASCII architecture, complete backend file manifest, PHP module reference, security breakdown, and change log |
| **3. Database Reference** | [02_DATABASE_REFERENCE.md](./02_DATABASE_REFERENCE.md) | All 15 tables, 30 custom indexes, 6 triggers, 26 `fn_*` functions, 17 `sp_*` procedures, role matrix, and FR/Rubric traceability |
| **4. Frontend Integration** | [FRONTEND_HANDOFF.md](../FRONTEND_HANDOFF.md) | Frontend folder boundaries, `fetch()` / `FormData` patterns, session cookies, and smoke test commands |
| **4. Frontend Backlog Handoff** | [06_FRONTEND_INTEGRATION_HANDOFF.md](./06_FRONTEND_INTEGRATION_HANDOFF.md) | Exact specs (FR IDs, endpoints, payloads, line numbers) for the 20 remaining frontend-only UI tasks |
| **5. Testing & Benchmarks** | [03_TESTING_AND_BENCHMARKS.md](./03_TESTING_AND_BENCHMARKS.md) | Slice 1–6 QA matrix, security negative tests, 1M-row `EXPLAIN (ANALYZE, BUFFERS)` benchmarks, and HA rehearsal template |
| **5. Integration & FR Audit** | [05_SYSTEM_INTEGRATION_AND_FR_AUDIT.md](./05_SYSTEM_INTEGRATION_AND_FR_AUDIT.md) | Full-stack FR-01–FR-21 traceability matrix, 45-endpoint / 46-routine orphan scan, and P0/P1/P2 findings |
| **6. Deployment & Operations** | [04_DEPLOYMENT_AND_OPERATIONS.md](./04_DEPLOYMENT_AND_OPERATIONS.md) | Windows + XAMPP + PostgreSQL 18 setup, `.env` reference, bootstrap order, Task Scheduler, backups, and maintenance |
| **6. HA Failover Operations** | [11_ha_failover_runbook.md](../database/11_ha_failover_runbook.md) | Copy-paste Windows PowerShell runbook for two-machine streaming replication, live failover demo, and `pg_rewind` recovery |
