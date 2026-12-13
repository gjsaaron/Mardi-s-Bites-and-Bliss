# System Integration, Backend Utilization & Functional Requirements Audit (FR-01–FR-21)

**Project:** Mardi's Bites and Bliss  
**Audit Scope:** Full-stack integration audit comparing Frontend (`index.php`, `pages/`, `shared/components/`, `assets/js/`), Backend PHP (`api/`, `modules/`, `jobs/`, `shared/`), PostgreSQL (`database/01_schema.sql`–`06_grants.sql`), `API_CONTRACT.md`, and SRS Functional Requirements (`FR-01`–`FR-21`). Non-Functional Requirements are excluded per scope.  
**Audit Type:** Strictly read-only inspection (no code, SQL, or `API_CONTRACT.md` files modified; no database writes executed).

---

## Executive Summary

The PostgreSQL and PHP backend is **nearly complete (20/21 FRs fully met at the DB/API layer, 1 partial)** with 45 cleanly guarded JSON/stream endpoints and 46 `SECURITY DEFINER` stored routines (`27 fn_*`, `19 sp_*`). However, **frontend integration lags significantly behind backend capabilities**, leaving **9 of 45 API endpoints (20.0%)** and **8 of 46 DB routines (17.4%)** completely orphaned, plus several active integration bugs (broken phone-based receipt emailing, blank status badges on the Dashboard weekly schedule, missing custom-quote pricing UI, hardcoded `cashflow`-only CSV export, and a no-op Settings form).

### At-a-Glance Metrics

| Dimension | Metric | Breakdown |
| :--- | :--- | :--- |
| **SRS Functional Requirements (`FR-01`–`FR-21`)** | **4 Met / 14 Partial / 3 Missing** | Backend/DB: `20 Met, 1 Partial, 0 Missing` · Frontend UI: `5 Met, 13 Partial, 3 Missing` |
| **API Endpoints (`api/**/*.php`)** | **45 total** | `36` Used by Frontend (`80.0%`) · `0` CLI-only · **`9` Orphaned (`20.0%`)** |
| **PostgreSQL Stored Functions (`fn_*`)** | **27 total** | `22` Frontend-used · `1` CLI-used · `1` Internal SQL helper · **`3` Orphaned** |
| **PostgreSQL Stored Procedures (`sp_*`)** | **19 total** | `12` Frontend-used · `2` CLI-used · **`5` Orphaned** |
| **Actionable Findings** | **26 total** | **8 P0** (Broken / Major FR Gap) · **11 P1** (Orphaned Backend / Missing UI Wiring) · **7 P2** (Cleanup / Doc Drift) |

---

## 1. Frontend ↔ Backend & `API_CONTRACT.md` Discrepancies

Every `fetch()`, `apiFetch()`, `XMLHttpRequest`, `/api/` URL, and `<form action=...>` across `index.php`, `pages/`, `shared/components/`, and `assets/js/` was audited against actual `api/` handlers, `modules/` services, `database/04_functions.sql`, `database/05_procedures.sql`, and `API_CONTRACT.md`.

### 1A. Active Integration Bugs & Payload/Response Mismatches

| # | Severity | Area | Exact Location(s) | Discrepancy & Impact |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **P0** | Receipt Email & Upload Ack (`trackBooking` missing customer fields) | `database/04_functions.sql:146-267` (`fn_track_booking`), `modules/bookings/PublicBookingService.php:286-305,347-351`, `api/bookings/send_receipt_email.php:31-43` | `fn_track_booking()` and `PublicBookingService::trackBooking()` do **not** return `client_name`, `customer_email`, or `email`. Consequently: (a) clicking **Send Receipt to Email** on `pages/track.php` fails with HTTP `422` whenever the guest looked up their booking by **phone number** (even if `customers.email` is populated); (b) emailed receipts always address the client as `"Valued Guest"` instead of their real name; (c) `uploadPaymentProof()` silently skips sending the customer acknowledgement email when `contact` is a phone number. |
| 2 | **P0** | Dashboard Weekly Schedule Blank Status Badge | `database/04_functions.sql:933-951` (`fn_get_dashboard_summary`), `assets/js/owner-dashboard.js:74` | `fn_get_dashboard_summary()` builds `upcoming_events_7d` without a `status` key, while `owner-dashboard.js:74` renders `${esc(ev.status || '')}`. Every row in **This Week's Schedule** renders an empty gray status pill. |
| 3 | **P0** | Fake Settings Form (Zero Persistence) | `pages/owner/settings.php:20-80`, `assets/js/owner-operations.js:732,739-826` | Submitting `#ownerSettingsForm` calls **no API endpoint** at all—`initStandardOwnerForms()` intercepts submit and displays a false `"Settings saved successfully."` toast while silently discarding all edits. |
| 4 | **P0** | Custom Quote Pricing & Rejection Workflows Unreachable | `pages/owner/booking-details.php:57-82`, `assets/js/owner-bookings.js:276-308`, `modules/bookings/AdminBookingService.php:266-270` | Custom quotes are created with `total_price = 0` (`Pending Review`), yet `booking-details.php` has **no UI for `set_quote`** (`total_price` + `promo_notes`) and **no `reject` booking action**. Additionally: `verify_payment` blindly passes `p.amount_claimed` (`owner-bookings.js:296`) with no editable verified-amount input; `reject_payment` (`owner-bookings.js:303-306`) never prompts for `rejection_reason` despite `owner-bookings.js:185` and `customer.js:277` expecting to display it; `cancel` never prompts for optional `refund_amount`. |
| 5 | **P1** | CSV Export Hardcoded to `cashflow` Only | `pages/owner/reports.php:42-48`, `assets/js/owner-reports.js:75-83`, `api/finance/export_csv.php:14`, `database/04_functions.sql:1489-1589` | Backend supports 4 export types (`cashflow`, `bookings`, `expenses`, `sales`), but `owner-reports.js:78` hardcodes `report_type: 'cashflow'`. Switching tabs (`Monthly` / `By Package` / `Per-Event`) never changes the exported report type. |
| 6 | **P1** | `apiFetch()` Unhandled `401` Mid-Session Expiry & Opaque HTTP Status | `assets/js/main.js:37-65,105-114` | `apiFetch()` throws a plain `Error` discarding `res.status` (`401`/`403`/`409`/`422`/`500`). Only initial page load checks `/api/auth/me.php` (`main.js:106`); if an admin session expires mid-session, subsequent `401` responses show a generic error toast instead of redirecting to `pages/owner/login.php`. |
| 7 | **P1** | Hardcoded `'Signature'` Category & Add-on Fallback ID Mismatch | `shared/components/cards.php:41`, `pages/grazing-tables.php:13,37-41`, `pages/book.php:213-229` | `get_live_catalog_packages()` assigns `'category' => 'Signature'` to every live DB package, collapsing category filters on `grazing-tables.php` to a single pill. On `pages/book.php:219`, the PHP fallback renders `value="<?= e($addon['id']) ?>"` (parent `addon_id` instead of `addon_tier_id`), which would fail validation in `create.php` if the JS API call ever failed. |
| 8 | **P1** | Misleading `"Approve / Confirm"` Button Label | `pages/owner/booking-details.php:58-61`, `database/05_procedures.sql:875-882` | Button reads `"Approve / Confirm"` (`data-booking-action="approve"`), but `sp_admin_update_booking_status` action `approve` only moves `Pending Review → Awaiting Down Payment` (it does **not** confirm the booking). |
| 9 | **P1** | Dashboard N+1 Waterfall & Ignored Summary Fields | `assets/js/owner-dashboard.js:32-49,72-73,91,252-261` | Dashboard fires up to **15 parallel `/api/bookings/detail.php` calls** just to assemble Recent Payment Receipts (`owner-dashboard.js:255-261`), ignores `summary.inventory_health.shortage_events_count` and `summary.unread_notifications`, hardcodes literal `"3 days prior"` / `"2 days prior"` strings instead of computed dates (`lines 72-73`), and queries `readiness.php?days_from=0&days_to=7` instead of `3..7`. |
| 10 | **P2** | Login Form `<form action=...>` Non-JS Fallback & Pre-filled Admin Email | `pages/owner/login.php:25,28` | `<form id="ownerLoginForm" action=".../pages/owner/dashboard.php" method="post">` redirects back to login if JS fails, and line 28 hardcodes `value="admin@mardisbites.com"` in production markup. |
| 11 | **P2** | Minor Query Param / Label Inconsistencies | `assets/js/owner-operations.js:521`, `pages/owner/dashboard.php:10,20-34,195,206`, `assets/js/owner-calendar.js:122-169` | `owner-operations.js:521` links to `booking-details.php?id=...` while other pages use `?booking_id=...` (both currently parsed in `owner-bookings.js:100`). `pages/owner/dashboard.php:10,20-34` still loads dead mock data from `modules/owner/data.php` and line 195 hardcodes `"July – December"` even though JS loads Jan–Dec. `owner-calendar.js:122` omits leading weekday spacers in the Month grid. |

### 1B. `API_CONTRACT.md` Drift vs. Live `api/` Implementation

| # | Severity | Location in `API_CONTRACT.md` | Actual Codebase Behavior |
| :--- | :--- | :--- | :--- |
| 1 | **P2** | `API_CONTRACT.md:98-103` & `108-113` | **Duplicated Section G:** `## G. System & High Availability Monitoring` is pasted twice verbatim. |
| 2 | **P2** | `API_CONTRACT.md:59` (`/api/bookings/update_status.php`) | Omits the **`mark_dp_paid`** action (`AdminBookingService.php:268`, `05_procedures.sql:1016`) and the **`rejection_reason`** input parameter (`AdminBookingService.php:289`). |
| 3 | **P2** | `API_CONTRACT.md:20` (`/api/bookings/track.php`) | Omits `custom_package_label` and `custom_pax_label` which `PublicBookingService::trackBooking()` returns (`lines 295-296`). |
| 4 | **P2** | `API_CONTRACT.md:75` (`/api/inventory/mappings.php`) | Omits `current_stock` in the documented mapping object (`InventoryService.php:249` returns it). |
| 5 | **P2** | `API_CONTRACT.md:18` (`/api/bookings/create.php`) | Documents `FormData` only; `api/bookings/create.php:14` actually accepts both `multipart/form-data` and `application/json`. |

> **HTTP Method & Auth Guard Check (Passed 45/45):** All 45 `api/` endpoints enforce `requireHttpMethod(...)` matching `API_CONTRACT.md` and every admin endpoint (`36` admin endpoints + `api/auth/me.php`) enforces `requireAdminAuth()`. No broken paths or HTTP verb mismatches were found in any active `apiFetch()` call.

---

## 2. Backend Utilization & Orphan Scan

### 2A. All 45 API Endpoints (`api/**/*.php`)

| # | Endpoint | Method | Role | Utilization Status | Exact Calling File(s) & Line(s) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `api/auth/login.php` | `POST` | admin | Used by Frontend | `pages/owner/login.php:72` |
| 2 | `api/auth/logout.php` | `POST` | admin | Used by Frontend | `assets/js/main.js:96` |
| 3 | `api/auth/me.php` | `GET` | admin | Used by Frontend | `assets/js/main.js:106` |
| 4 | `api/bookings/admin_list.php` | `GET` | admin | Used by Frontend | `assets/js/owner-bookings.js:38`, `owner-dashboard.js:189`, `owner-operations.js:512`, `owner-reports.js:146` |
| 5 | `api/bookings/calendar.php` | `GET` | admin | Used by Frontend | `assets/js/owner-calendar.js:82` |
| 6 | `api/bookings/create.php` | `POST` | public | Used by Frontend | `assets/js/booking.js:549` |
| 7 | `api/bookings/detail.php` | `GET` | admin | Used by Frontend | `assets/js/owner-bookings.js:113`, `owner-dashboard.js:257` |
| 8 | `api/bookings/manual_create.php` | `POST` | admin | **Unused / Orphaned** | *(None — FR-08 missing UI)* |
| 9 | `api/bookings/prep_sheet.php` | `GET` | admin | Used by Frontend | `assets/js/owner-bookings.js:226` |
| 10 | `api/bookings/quote.php` | `POST` | public | Used by Frontend | `assets/js/customer.js:182` |
| 11 | `api/bookings/receipt_image.php` | `GET` | admin | Used by Frontend | `assets/js/owner-bookings.js:170`, `owner-dashboard.js:275` |
| 12 | `api/bookings/send_receipt_email.php` | `POST` | public | Used by Frontend | `assets/js/customer.js:338` |
| 13 | `api/bookings/track.php` | `GET` | public | Used by Frontend | `assets/js/customer.js:240` |
| 14 | `api/bookings/update_status.php` | `POST` | admin | Used by Frontend | `assets/js/owner-bookings.js:246` |
| 15 | `api/bookings/upload_receipt.php` | `POST` | public | Used by Frontend | `assets/js/customer.js:420` |
| 16 | `api/catalog/admin_packages.php` | `GET` | admin | Used by Frontend | `assets/js/owner-operations.js:254` |
| 17 | `api/catalog/availability.php` | `GET` | public | Used by Frontend | `assets/js/booking.js:178` |
| 18 | `api/catalog/packages.php` | `GET` | public | Used by Frontend | `assets/js/booking.js:78`, `assets/js/owner-operations.js:255` *(also SSR via `CatalogService` in `cards.php:12,65`)* |
| 19 | `api/catalog/save_package.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:416` |
| 20 | `api/catalog/set_capacity.php` | `POST` | admin | **Unused / Orphaned** | *(None — FR-07 capacity UI missing)* |
| 21 | `api/catalog/toggle_package.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:387` |
| 22 | `api/customers/detail.php` | `GET` | admin | **Unused / Orphaned** | *(None — FR-12 customer history UI missing)* |
| 23 | `api/customers/list.php` | `GET` | admin | Used by Frontend | `assets/js/owner-operations.js:446` |
| 24 | `api/dashboard/summary.php` | `GET` | admin | Used by Frontend | `assets/js/owner-dashboard.js:32` |
| 25 | `api/finance/cashflow_summary.php` | `GET` | admin | Used by Frontend | `assets/js/owner-operations.js:494` |
| 26 | `api/finance/expense_create.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:795` |
| 27 | `api/finance/expense_delete.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:687` |
| 28 | `api/finance/expense_update.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:795` |
| 29 | `api/finance/export_csv.php` | `GET` | admin | Used by Frontend | `pages/owner/reports.php:44`, `assets/js/owner-reports.js:82` *(hardcoded to `cashflow`)* |
| 30 | `api/finance/ledger.php` | `GET` | admin | Used by Frontend | `assets/js/owner-operations.js:564` *(hardcoded to `type=Money_Out`)* |
| 31 | `api/finance/sales_summary.php` | `GET` | admin | Used by Frontend | `assets/js/owner-dashboard.js:309`, `assets/js/owner-reports.js:93` |
| 32 | `api/import/excel_commit.php` | `POST` | admin | **Unused / Orphaned** | *(None — FR-21 missing UI)* |
| 33 | `api/import/excel_preview.php` | `POST` | admin | **Unused / Orphaned** | *(None — FR-21 missing UI)* |
| 34 | `api/inventory/adjust.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:751` |
| 35 | `api/inventory/delete.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:194` |
| 36 | `api/inventory/list.php` | `GET` | admin | Used by Frontend | `assets/js/owner-dashboard.js:151`, `assets/js/owner-operations.js:66` |
| 37 | `api/inventory/logs.php` | `GET` | admin | **Unused / Orphaned** | *(None — FR-13 stock audit log UI missing)* |
| 38 | `api/inventory/mappings.php` | `GET` | admin | **Unused / Orphaned** | *(None — FR-14 recipe mapping UI missing)* |
| 39 | `api/inventory/mappings_save.php` | `POST` | admin | **Unused / Orphaned** | *(None — FR-14 recipe mapping UI missing)* |
| 40 | `api/inventory/readiness.php` | `GET` | admin | Used by Frontend | `assets/js/owner-dashboard.js:91` |
| 41 | `api/inventory/save.php` | `POST` | admin | Used by Frontend | `assets/js/owner-operations.js:772` |
| 42 | `api/notifications/list.php` | `GET` | admin | Used by Frontend | `assets/js/main.js:121` |
| 43 | `api/notifications/mark_read.php` | `POST` | admin | **Unused / Orphaned** | *(None — FR-18 mark-read UI missing)* |
| 44 | `api/system/health.php` | `GET` | public | Used by Frontend | `assets/js/owner-operations.js:711` |
| 45 | `api/system/replication.php` | `GET` | admin | Used by Frontend | `assets/js/owner-operations.js:712` |

---

### 2B. All 46 PostgreSQL Stored Routines (`27 fn_*` & `19 sp_*`)

| Routine Name | Kind | Defined At | PHP Service Caller(s) | Classification | Frontend / CLI Entrypoint |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `fn_get_catalog_packages` | `fn` | `04_functions.sql:6` | `CatalogService.php:18` | Used by Frontend | `booking.js:78`, `owner-operations.js:255`, SSR `cards.php:12` |
| `fn_get_catalog_addons` | `fn` | `04_functions.sql:47` | `CatalogService.php:23` | Used by Frontend | `booking.js:78`, `owner-operations.js:255`, SSR `cards.php:65` |
| `fn_get_month_availability` | `fn` | `04_functions.sql:86` | `CatalogService.php:86` | Used by Frontend | `booking.js:178` |
| `fn_track_booking` | `fn` | `04_functions.sql:146` | `PublicBookingService.php:266` | Used by Frontend | `customer.js:240,338,420` |
| `fn_get_admin_by_email` | `fn` | `04_functions.sql:275` | `AuthService.php:25` | Used by Frontend | `pages/owner/login.php:72` |
| `fn_get_admin_calendar` | `fn` | `04_functions.sql:294` | `CalendarService.php:26` | Used by Frontend | `owner-calendar.js:82` |
| `fn_list_admin_bookings` | `fn` | `04_functions.sql:370` | `AdminBookingService.php:42,54` | Used by Frontend | `owner-bookings.js:38`, `owner-dashboard.js:189`, `owner-operations.js:512`, `owner-reports.js:146` |
| `fn_get_booking_detail` | `fn` | `04_functions.sql:452` | `AdminBookingService.php:101` | Used by Frontend | `owner-bookings.js:113`, `owner-dashboard.js:257` |
| `fn_get_payment_proof_path` | `fn` | `04_functions.sql:589` | `AdminBookingService.php:147` | Used by Frontend | `owner-bookings.js:170`, `owner-dashboard.js:275` |
| `fn_get_event_prep_sheet` | `fn` | `04_functions.sql:606` | `AdminBookingService.php:382` | Used by Frontend | `owner-bookings.js:226` |
| `fn_list_customers` | `fn` | `04_functions.sql:703` | `CustomerService.php:32,44` | Used by Frontend | `owner-operations.js:446` |
| `fn_get_customer_detail` | `fn` | `04_functions.sql:751` | `CustomerService.php:76` | **Unused / Orphaned** | *(Via orphaned `api/customers/detail.php`)* |
| `fn_check_event_stock_readiness` | `fn` | `04_functions.sql:811` | `InventoryService.php:304` *(+ SQL `05_procedures.sql:1445`)* | Used by Frontend & CLI | `owner-dashboard.js:91`, `jobs/daily_stock_check.php:21` |
| `fn_get_dashboard_summary` | `fn` | `04_functions.sql:912` | `DashboardService.php:18` | Used by Frontend | `owner-dashboard.js:32` |
| `fn_list_notifications` | `fn` | `04_functions.sql:1046` | `NotificationService.php:29,42` | Used by Frontend | `main.js:121` |
| `fn_get_unsent_email_notifications` | `fn` | `04_functions.sql:1098` | `NotificationService.php:110` | Used by Cron/CLI | `jobs/daily_stock_check.php:22` |
| `fn_list_inventory_items` | `fn` | `04_functions.sql:1128` | `InventoryService.php:36,48` | Used by Frontend | `owner-dashboard.js:151`, `owner-operations.js:66` |
| `fn_list_inventory_logs` | `fn` | `04_functions.sql:1187` | `InventoryService.php:186,198` | **Unused / Orphaned** | *(Via orphaned `api/inventory/logs.php`)* |
| `fn_get_consumable_mappings` | `fn` | `04_functions.sql:1236` | `InventoryService.php:235` | **Unused / Orphaned** | *(Via orphaned `api/inventory/mappings.php`)* |
| `fn_get_cashflow_summary` | `fn` | `04_functions.sql:1280` | `FinanceService.php:27` | Used by Frontend | `owner-operations.js:494` |
| `fn_get_sales_summary` | `fn` | `04_functions.sql:1324` | `FinanceService.php:50` | Used by Frontend | `owner-dashboard.js:309`, `owner-reports.js:93` |
| `fn_list_ledger` | `fn` | `04_functions.sql:1408` | `FinanceService.php:89,101` | Used by Frontend | `owner-operations.js:564` |
| `fn_export_report_rows` | `fn` | `04_functions.sql:1489` | `ReportService.php:31,40` | Used by Frontend | `pages/owner/reports.php:44`, `owner-reports.js:82` |
| `fn_get_db_node_status` | `fn` | `04_functions.sql:1598` | `SystemService.php:23` | Used by Frontend | `owner-operations.js:711` |
| `fn_get_replication_status` | `fn` | `04_functions.sql:1640` | `SystemService.php:50` | Used by Frontend | `owner-operations.js:712` |
| `fn_admin_list_packages` | `fn` | `04_functions.sql:1672` | `CatalogService.php:117` | Used by Frontend | `owner-operations.js:254` |
| `fn_next_booking_reference_code` | `fn` | `05_procedures.sql:7` | *(Internal SQL helper)* | Internal (SQL Procedures) | Called by `05_procedures.sql:212,430,731,1766` |
| `sp_create_standard_booking` | `sp` | `05_procedures.sql:34` | `PublicBookingService.php:137` | Used by Frontend | `booking.js:549` |
| `sp_create_custom_quote` | `sp` | `05_procedures.sql:311` | `PublicBookingService.php:208` | Used by Frontend | `customer.js:182` |
| `sp_upload_payment_proof` | `sp` | `05_procedures.sql:483` | `PublicBookingService.php:328` | Used by Frontend | `customer.js:420` |
| `sp_set_daily_capacity` | `sp` | `05_procedures.sql:586` | `CalendarService.php:63` | **Unused / Orphaned** | *(Via orphaned `api/catalog/set_capacity.php`)* |
| `sp_create_manual_booking` | `sp` | `05_procedures.sql:629` | `AdminBookingService.php:226` | **Unused / Orphaned** | *(Via orphaned `api/bookings/manual_create.php`)* |
| `sp_admin_update_booking_status` | `sp` | `05_procedures.sql:837` | `AdminBookingService.php:292` | Used by Frontend | `owner-bookings.js:246` *(missing `set_quote`, `reject`, `refund_amount`, `rejection_reason` UI)* |
| `sp_save_inventory_item` | `sp` | `05_procedures.sql:1137` | `InventoryService.php:95` | Used by Frontend | `owner-operations.js:772` |
| `sp_delete_inventory_item` | `sp` | `05_procedures.sql:1221` | `InventoryService.php:121` | Used by Frontend | `owner-operations.js:194` |
| `sp_adjust_inventory_stock` | `sp` | `05_procedures.sql:1245` | `InventoryService.php:156` | Used by Frontend | `owner-operations.js:751` |
| `sp_save_consumable_mappings` | `sp` | `05_procedures.sql:1314` | `InventoryService.php:279` | **Unused / Orphaned** | *(Via orphaned `api/inventory/mappings_save.php`)* |
| `sp_mark_notifications_read` | `sp` | `05_procedures.sql:1375` | `NotificationService.php:89` | **Unused / Orphaned** | *(Via orphaned `api/notifications/mark_read.php`)* |
| `sp_mark_notification_email_sent` | `sp` | `05_procedures.sql:1408` | `NotificationService.php:123` | Used by Cron/CLI | `jobs/daily_stock_check.php:42` |
| `sp_run_daily_stock_readiness_check` | `sp` | `05_procedures.sql:1422` | `InventoryService.php:324` | Used by Cron/CLI | `jobs/daily_stock_check.php:21` |
| `sp_create_expense` | `sp` | `05_procedures.sql:1520` | `FinanceService.php:143` | Used by Frontend | `owner-operations.js:795` |
| `sp_update_expense` | `sp` | `05_procedures.sql:1561` | `FinanceService.php:175` | Used by Frontend | `owner-operations.js:795` |
| `sp_delete_expense` | `sp` | `05_procedures.sql:1619` | `FinanceService.php:200` | Used by Frontend | `owner-operations.js:687` |
| `sp_import_historical_batch` | `sp` | `05_procedures.sql:1650` | `ExcelImportService.php:106,135` | **Unused / Orphaned** | *(Via orphaned `api/import/excel_commit.php`)* |
| `sp_admin_save_package` | `sp` | `05_procedures.sql:1900` | `CatalogService.php:182` | Used by Frontend | `owner-operations.js:416` |
| `sp_admin_toggle_package_status` | `sp` | `05_procedures.sql:1989` | `CatalogService.php:216` | Used by Frontend | `owner-operations.js:387` |

---

## 3. Functional Requirements Traceability Matrix (`FR-01`–`FR-21`)

> **Legend:** `Met` = Complete end-to-end with no blocking gaps · `Partial` = Implemented with functional gaps or missing sub-features · `Missing` = Core workflow UI absent (unusable end-to-end despite backend support).

| FR ID | SRS Requirement | Frontend Status | Backend/DB Status | Overall Status | Exact Gaps Found (Files & Lines) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **FR-01** | Package & Add-On Showcase (6 packages × 50/100/150/200 pax + Donut Wall + Audio Guestbook) | Partial | Met | **Partial** | `shared/components/cards.php:41` hardcodes all DB packages to `'Signature'` category (breaking `pages/grazing-tables.php:37-41` filters); `pages/package-details.php:80,120-130` shows only starting price instead of full 50/100/150/200 pax & Donut Wall tier tables; `pages/book.php:219` fallback uses `addon.id` instead of `addon_tier_id`. |
| **FR-02** | Public Read-Only Availability Calendar (default 3/day, 0 blocked, 3-day prep window) | Met | Met | **Met** | None. `fn_get_month_availability` (`04_functions.sql:86`), `api/catalog/availability.php`, `pages/book.php:106-143`, and `assets/js/booking.js:173-271` enforce default 3/day, blocked dates (`max_events=0`), and `+4 days` (`Asia/Manila`) lead time cleanly. |
| **FR-03** | Standard Event Booking Form (no login, all fields, optional DP proof upload) | Partial | Met | **Partial** | `pages/book.php:258-323` and `assets/js/booking.js:536-545` have **no optional DP receipt upload input** during booking creation (even though `api/bookings/create.php:15` and `sp_create_standard_booking` support `receipt_file`, `receipt_ref`, `amount_claimed`). Guests must submit first and navigate separately to `pages/track.php`. |
| **FR-04** | Custom Quote Request Form | Met | Met | **Met** | None blocking. `pages/contact.php:75-127`, `assets/js/customer.js:136-217`, `api/bookings/quote.php`, and `sp_create_custom_quote` work end-to-end with 3-day lead time and PH phone validation. *(Minor: `event_time` input is optional/omitted on `contact.php`.)* |
| **FR-05** | Reference-Code Booking Tracker, Receipt Upload & Receipt Email | Met | Partial | **Partial** | **`fn_track_booking()` (`04_functions.sql:146-267`) & `PublicBookingService::trackBooking()` (`lines 286-305`) omit `client_name` and `email`**, causing `api/bookings/send_receipt_email.php:31-43` to fail (`422`) when tracked by phone and always greet `"Valued Guest"`, and skipping upload ack email on phone lookup (`PublicBookingService.php:347-351`). *(Minor: `pages/track.php` does not display booked `items`.)* |
| **FR-06** | Admin Authentication | Met | Met | **Met** | None blocking. Session cookie hardening (`auth_guard.php`), bcrypt verification (`fn_get_admin_by_email`), server-side redirects on all 10 owner pages, and `api/auth/{login,logout,me}.php` work. *(Minor: `apiFetch` in `main.js:55` doesn't auto-redirect on mid-session `401`; `login.php:28` pre-fills admin email.)* |
| **FR-07** | Master Calendar, Admin-Only Reschedule/Cancel & Dynamic Capacity (+ Package CRUD) | Partial | Met | **Partial** | **Dynamic Daily Capacity / Block Date UI is completely missing** on `pages/owner/calendar.php` (`api/catalog/set_capacity.php` and `sp_set_daily_capacity` are orphaned). Calendar month cells (`owner-calendar.js:122`) lack leading weekday spacers. Package CRUD works on `pages/owner/packages.php` (add-ons remain read-only). |
| **FR-08** | Manual Walk-In / Messenger Booking Entry | Missing | Met | **Missing** | **No Manual Booking UI exists** on `pages/owner/bookings.php` or elsewhere; `api/bookings/manual_create.php` and `sp_create_manual_booking` are 100% orphaned. |
| **FR-09** | Booking Review, Custom Pricing & Receipt Verification | Partial | Met | **Partial** | `pages/owner/booking-details.php:57-82` & `owner-bookings.js:276-308` are **missing `set_quote` pricing UI** (custom quotes stay at `₱0.00`), **missing `reject` booking action**, missing editable `verified_amount` input on `verify_payment`, missing `rejection_reason` prompt on `reject_payment`, and never render `competing_inquiries`. Button label `"Approve / Confirm"` (`booking-details.php:60`) is inaccurate. `pages/owner/bookings.php` lacks date filters and pagination (`limit=50` hardcoded). |
| **FR-10** | Payment Balance Tracker (Total, Verified DP, Balance Due, Mark DP Paid, Mark Fully Paid) | Partial | Met | **Partial** | `booking-details.php:53-54` does not display `down_payment_verified` separately from `amount_paid_total`; `cancel` action lacks `refund_amount` prompt; `mark_fully_paid` button lacks confirmation dialog and paid-state disable; `pages/owner/payments.php` balances table hardcodes `limit=30` (`owner-operations.js:512`) with no search/pagination. |
| **FR-11** | Highlighted Customization Checklist & Printable/Mobile Event Prep Sheet | Partial | Met | **Partial** | `pages/owner/booking-details.php:110-129` buries `special_requests` inside a secondary tab instead of a pinned checklist; `owner-bookings.js:226-238` only renders consumable name + required qty inside `#bdPrepSheet`—omitting `current_stock`, package `inclusions_text`, pinned requests on the prep sheet, and any **Print Prep Sheet** button/layout. |
| **FR-12** | Auto-Linked Repeat Customer Directory | Partial | Met | **Partial** | `pages/owner/customers.php` & `owner-operations.js:440-481` lack search input, Repeat-Only toggle (`repeat_only=0` hardcoded), pagination (`limit=50`), and **Customer Detail / Booking History modal** (`api/customers/detail.php` & `fn_get_customer_detail` orphaned). `booking-details.php` doesn't show the customer's repeat badge. |
| **FR-13** | Consumable Stock Ledger (CRUD, Stock-In, Manual Usage, Spoilage, Reorder Thresholds) | Partial | Met | **Partial** | `pages/owner/inventory.php` supports CRUD, filters, and all 3 adjustment types, **but Stock Audit Log history UI is completely missing** (`api/inventory/logs.php` & `fn_list_inventory_logs` orphaned) and inventory list lacks pagination beyond `limit=100`. |
| **FR-14** | Package-to-Consumable Mapping | Missing | Met | **Missing** | **No UI exists** on `pages/owner/packages.php` or `pages/owner/inventory.php` to view or edit consumable recipes per package/add-on tier; `api/inventory/mappings.php`, `api/inventory/mappings_save.php`, `fn_get_consumable_mappings`, and `sp_save_consumable_mappings` are 100% orphaned. |
| **FR-15** | 3-to-7-Day Event Readiness Alerts | Partial | Met | **Partial** | `owner-dashboard.js:91` queries `days_from=0&days_to=7` (mixing immediate and 3–7 day windows) and ignores `summary.inventory_health.shortage_events_count`; prep checkboxes persist only in browser `localStorage`; `pages/owner/inventory.php` has no readiness/shortage view. |
| **FR-16** | Low-Stock Restock Notifications | Met | Met | **Met** | `trg_low_stock_alert` (`03_triggers.sql:135-174`), `jobs/daily_stock_check.php`, `pages/owner/dashboard.php:121-137`, `pages/owner/inventory.php`, and topbar bell cover low-stock alerts end-to-end. *(Dismissing alerts depends on FR-18 `mark_read.php`.)* |
| **FR-17** | Mobile-First Priority Admin Dashboard | Partial | Met | **Partial** | (1) `ev.status` pill is **always blank** (`04_functions.sql:935-947` omits `status`); (2) Prep/Reminder columns show static text `"3 days prior"` / `"2 days prior"` (`owner-dashboard.js:72-73`); (3) `shortage_events_count` & `unread_notifications` from `summary.php` unused; (4) N+1 `detail.php` fan-out (`owner-dashboard.js:255-261`); (5) dead PHP mock data (`dashboard.php:10,20-34`) and stale `"July – December"` subtitle (`line 195`). |
| **FR-18** | In-App & Email Admin Notifications | Partial | Met | **Partial** | Topbar bell (`sidebar.php:73-83`, `main.js:117-146`) shows unread badge + top 5 items, **but has no Mark Read / Mark All Read UI** (`api/notifications/mark_read.php` & `sp_mark_notifications_read` orphaned) and no full notification center view, so unread counts grow indefinitely. |
| **FR-19** | Expense & Revenue Ledger | Partial | Met | **Partial** | `pages/owner/payments.php` & `owner-operations.js:552-564` hardcode `type=Money_Out` (Expenses only). There is **no UI to view or filter `Money_In` (Revenues) or combined Cash Flow ledger rows** from `api/finance/ledger.php`. |
| **FR-20** | Cash Flow Summary, Searchable Reports & CSV/Excel Export | Partial | Met | **Partial** | `pages/owner/reports.php:44` & `owner-reports.js:78` hardcode CSV export to `report_type=cashflow` (blocking `bookings`, `expenses`, and `sales` exports); `reports.php` lacks search filtering and Cash Flow summary; `payments.php` Cash Flow cards hardcode current year (`owner-operations.js:494`) with no date range picker. |
| **FR-21** | Historical Excel Data Import (Preview + Commit) | Missing | Met | **Missing** | **No Excel Import UI exists** anywhere under `pages/owner/`; `api/import/excel_preview.php`, `api/import/excel_commit.php`, and `sp_import_historical_batch` are 100% orphaned. |

---

## 4. Prioritized Fix List

### P0 — Broken Functionality & Major FR Gaps (Fix First)

1. **Fix `fn_track_booking()` & `PublicBookingService::trackBooking()` missing `client_name` / `email` (FR-05):** Return `c.full_name AS client_name` and `c.email AS customer_email` from `database/04_functions.sql:146-267` and map them in `PublicBookingService.php:286-305` so phone-based tracking can email official receipts (`api/bookings/send_receipt_email.php:31-43`) and send upload acknowledgements (`PublicBookingService.php:347-351`) with the real client name.
2. **Add Custom Quote Pricing (`set_quote`), Reject Booking, Verified Amount & Rejection Reason UI on `booking-details.php` (FR-09):** Wire modals/inputs in `pages/owner/booking-details.php` and `assets/js/owner-bookings.js` for `set_quote` (`total_price`, `promo_notes`), `reject`, editable `verified_amount` on `verify_payment`, `rejection_reason` on `reject_payment`, and optional `refund_amount` on `cancel`.
3. **Wire Manual Walk-In / Messenger Booking Modal (FR-08):** Add a **+ Add Manual Booking** button and modal on `pages/owner/bookings.php` calling `POST /api/bookings/manual_create.php`.
4. **Wire Package-to-Consumable Mapping UI (FR-14):** Add a **Manage Consumables / Recipe** modal per package/add-on tier on `pages/owner/packages.php` (or `inventory.php`) wired to `GET /api/inventory/mappings.php` and `POST /api/inventory/mappings_save.php`.
5. **Wire Historical Excel Import UI (FR-21):** Add an **Import Historical Excel (.xlsx)** tab/section (e.g., on `pages/owner/reports.php` or `settings.php`) wired to `POST /api/import/excel_preview.php` (preview + validation errors) and `POST /api/import/excel_commit.php`.
6. **Fix Blank Status Badge on Dashboard Weekly Schedule (FR-17):** Include `'status', b.status` inside `upcoming_events_7d` in `fn_get_dashboard_summary()` (`database/04_functions.sql:935-947`).
7. **Wire Dynamic Daily Capacity & Block Date UI on Master Calendar (FR-07):** Add a date-capacity override modal on `pages/owner/calendar.php` (`owner-calendar.js`) calling `POST /api/catalog/set_capacity.php` (`max_events = 0` to block, or custom daily limit + note).
8. **Remove/Replace No-Op Settings Form (`ownerSettingsForm`):** Either back `pages/owner/settings.php` with a real PostgreSQL settings table + `fn_`/`sp_` endpoints or convert the static fields to read-only configuration display so users are not shown a false `"Settings saved successfully."` toast (`owner-operations.js:732`).

### P1 — Orphaned Backend Endpoints & Missing UI Wiring

1. **Wire Mark Notifications Read (FR-18):** Add click-to-mark-read and a **"Mark All Read"** button inside `#ownerNotifMenu` (`shared/components/sidebar.php:79`, `assets/js/main.js:117-146`) calling `POST /api/notifications/mark_read.php`.
2. **Wire Multi-Type CSV Export Selector & Search on Reports (FR-20):** Add a report-type selector (`cashflow`, `bookings`, `expenses`, `sales`) on `pages/owner/reports.php` synced in `assets/js/owner-reports.js:75-83`, plus keyword search and date-range controls for Cash Flow on `payments.php`.
3. **Expose Full Revenue + Expense Ledger Toggle on Payments & Expenses (FR-19):** Add a Type filter (`All` / `Money_In` / `Money_Out`) on `pages/owner/payments.php` instead of hardcoding `type: 'Money_Out'` (`owner-operations.js:554`).
4. **Wire Customer Search, Repeat-Only Filter & Customer History Modal (FR-12):** Add search input, Repeat-Only toggle, pagination, and a "View History" modal calling `GET /api/customers/detail.php` on `pages/owner/customers.php`.
5. **Wire Inventory Stock Audit Logs Modal/Drawer (FR-13):** Add a **Stock History** button per item (and global log tab) on `pages/owner/inventory.php` wired to `GET /api/inventory/logs.php`.
6. **Add Optional DP Receipt Upload to Standard Booking Step 3 (FR-03):** Add optional `receipt_file`, `receipt_ref`, and `amount_claimed` fields to Step 3 of `pages/book.php` and append them to `FormData` in `assets/js/booking.js:536-545`.
7. **Complete Printable Event Prep Sheet & Pinned Requests (FR-11):** Pin `special_requests` & `promo_notes` prominently at the top of `booking-details.php`, render package `inclusions_text` + `current_stock` comparison in `#bdPrepSheet`, and add a **Print Prep Sheet** button (`window.print()` with `@media print` CSS).
8. **Fix Package Showcase Tier Pricing & Category Metadata (FR-01):** Display full 50/100/150/200 pax & Donut Wall tier tables on `pages/package-details.php`, fix `pages/book.php:219` PHP fallback addon tier ID, and avoid hardcoding `'Signature'` for every DB package in `shared/components/cards.php:41`.
9. **Fix Dashboard N+1 Waterfall, Computed Prep Dates & Shortage KPI (FR-15 / FR-17):** Replace the 15-call `detail.php` loop in `owner-dashboard.js:255-261` with a lightweight pending/recent receipts summary, compute actual `-3d` / `-2d` dates instead of static strings, and surface `shortage_events_count` from `summary.php`.
10. **Handle Mid-Session `401` Redirects Globally in `apiFetch()` (FR-06):** Preserve `res.status` in `assets/js/main.js:37-65` and redirect owner pages to `/pages/owner/login.php` on `401` responses.
11. **Surface `competing_inquiries`, `down_payment_verified` & Repeat Badge on `booking-details.php` (FR-09 / FR-10 / FR-12):** Display `detail.competing_inquiries`, `down_payment_verified`, and `customer.is_repeat_customer` already returned by `/api/bookings/detail.php`, and rename `"Approve / Confirm"` (`booking-details.php:60`) to `"Approve (Await DP)"`.

### P2 — Minor Cleanup & Documentation Drift

1. **Deduplicate Section G in `API_CONTRACT.md`:** Remove the repeated `## G. System & High Availability Monitoring` block (`API_CONTRACT.md:106-113`).
2. **Sync `API_CONTRACT.md` with Live Payloads:** Document `mark_dp_paid` and `rejection_reason` on line 59 (`/api/bookings/update_status.php`), `custom_package_label`/`custom_pax_label` on line 20 (`/api/bookings/track.php`), `current_stock` on line 75 (`/api/inventory/mappings.php`), and JSON support on line 18 (`/api/bookings/create.php`).
3. **Remove Dead Mock Data on `pages/owner/dashboard.php`:** Delete unused `require_once MODULES_PATH . '/owner/data.php'` and lines `20-34, 206`, and fix the hardcoded `"July – December"` subtitle (`line 195`).
4. **Fix Calendar Month Grid Weekday Alignment:** Add leading weekday header row and empty spacer cells for day-of-week offset in `assets/js/owner-calendar.js:121-170`.
5. **Clean Up `pages/owner/login.php`:** Remove the pre-filled `value="admin@mardisbites.com"` (`line 28`) and point the `<form>` fallback safely or handle gracefully without misleading `action=".../dashboard.php"`.
6. **Standardize Booking Detail Query Param:** Use `?booking_id=` consistently in `assets/js/owner-operations.js:521` (currently `?id=`).
7. **Update `docs/README.md` Index:** Add a link to `05_SYSTEM_INTEGRATION_AND_FR_AUDIT.md` in the documentation index during the next docs pass.
