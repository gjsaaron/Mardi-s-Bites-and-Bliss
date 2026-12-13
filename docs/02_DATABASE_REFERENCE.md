# PostgreSQL Database Reference & Traceability Matrix

## 1. Entity & Table Reference (15 Tables)

| # | Table | Purpose | Primary / Foreign Keys | Key Constraints & Generated Columns |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `admins` | Admin user accounts & bcrypt hashes | PK: `id` | `email` UNIQUE; `is_active` DEFAULT TRUE |
| 2 | `packages` | Grazing package sets (Set A–C, Street Foods, Kakanin, Charcuterie) | PK: `id` | `name` UNIQUE; `is_active` DEFAULT TRUE |
| 3 | `package_tiers` | Pax tiers (`50`/`100`/`150`/`200`) & prices per package | PK: `id`; FK: `package_id -> packages(id)` | `pax_count > 0 AND <= 2000`, `price >= 0`, `UNIQUE (package_id, pax_count)` |
| 4 | `addons` | Optional add-ons (Donut Wall, Audio Guestbook) | PK: `id` | `name` UNIQUE |
| 5 | `addon_tiers` | Pax/rental tiers & prices per add-on | PK: `id`; FK: `addon_id -> addons(id)` | `price >= 0`, `UNIQUE (addon_id, pax_label)` |
| 6 | `daily_capacities` | Per-date max event slot overrides (`0` = blocked) | PK: `calendar_date` | `max_events >= 0` DEFAULT 3 |
| 7 | `customers` | Deduplicated client profiles & repeat-customer stats | PK: `id` | `phone_normalized` UNIQUE (`^09[0-9]{9}$` or `^(HIST\|IMP)-`); email format CHECK; `total_bookings_count >= 0` |
| 8 | `bookings` | Master event bookings & quote requests | PK: `id`; FK: `customer_id -> customers(id)` | `reference_code` UNIQUE; `booking_source` & `status` CHECKs; `balance_due GENERATED ALWAYS AS (GREATEST(total_price - amount_paid_total, 0)) STORED` |
| 9 | `booking_items` | Line items (Package, Addon, Custom) per booking | PK: `id`; FKs: `booking_id`, `package_tier_id`, `addon_tier_id` | `quantity > 0 AND <= 500`, `unit_price >= 0`; `chk_booking_items_type_ref`; `line_total GENERATED ALWAYS AS (quantity * unit_price) STORED` |
| 10 | `payment_proofs` | Uploaded GCash/bank receipt images & verification state | PK: `id`; FKs: `booking_id`, `verified_by_admin_id -> admins(id)` | `payment_stage IN ('Down_Payment','Full_Balance')`; `verification_status IN ('Pending','Verified','Rejected')`; `amount_claimed > 0` |
| 11 | `inventory_items` | Consumable supplies, unit costs & reorder thresholds | PK: `id` | `item_name` UNIQUE; `current_stock >= 0`; `reorder_threshold >= 0`; `unit_cost >= 0` |
| 12 | `package_consumable_mappings` | Bill-of-materials mapping tiers to consumables | PK: `id`; FKs: `package_tier_id`, `addon_tier_id`, `inventory_item_id` | `required_quantity > 0`; `chk_mapping_tier_xor` (Package XOR Addon) |
| 13 | `inventory_logs` | Immutable stock movement audit trail | PK: `id`; FKs: `inventory_item_id`, `related_booking_id`, `admin_id` | `change_type IN ('Stock_In','Manual_Usage','Spoilage_Adjustment','Event_Deduction','Initial_Import')`; `resulting_stock >= 0` |
| 14 | `transactions_ledger` | Cash-flow ledger (`1,000,000+` row scale target) | PK: `id`; FKs: `booking_id`, `recorded_by_admin_id` | `transaction_type IN ('Money_In','Money_Out')`; `amount >= 0` |
| 15 | `notifications` | Admin dashboard & email alert queue | PK: `id`; FKs: `related_booking_id`, `related_inventory_item_id` | `notification_type` CHECK (8 types); `is_read` & `email_sent` DEFAULT FALSE |

---

## 2. Custom Index Catalog (30 Custom Indexes)

*(Excludes automatic primary key and table `UNIQUE` constraint indexes; verified via `pg_indexes`.)*

| Table | Index Name | Definition / Clause | Query Pattern Optimized |
| :--- | :--- | :--- | :--- |
| `addon_tiers` | `idx_addon_tiers_addon_active` | `(addon_id) WHERE is_active = true` | Active add-on tier aggregation |
| `booking_items` | `idx_booking_items_addon_tier` | `(addon_tier_id) WHERE addon_tier_id IS NOT NULL` | Add-on consumable readiness joins |
| `booking_items` | `idx_booking_items_booking_id` | `(booking_id)` | Booking detail, tracker & prep sheet item loads |
| `booking_items` | `idx_booking_items_pkg_tier` | `(package_tier_id) WHERE package_tier_id IS NOT NULL` | Package sales & consumable readiness joins |
| `bookings` | `idx_bookings_collectibles` | `(event_date) WHERE status IN ('Confirmed','Completed') AND is_fully_paid = false` | Cash flow `collectibles_due` aggregation |
| `bookings` | `idx_bookings_confirmed_event_date` | `(event_date) WHERE status = 'Confirmed'` | Daily capacity trigger & 3–7 day readiness checks |
| `bookings` | `idx_bookings_customer_created` | `(customer_id, created_at DESC)` | Customer detail chronological booking history |
| `bookings` | `idx_bookings_event_date_created` | `(event_date, created_at DESC)` | Master calendar & date-range booking lists |
| `bookings` | `idx_bookings_lower_ref` | `(lower(reference_code))` | Case-insensitive public reference tracker lookup |
| `bookings` | `idx_bookings_status_event_date` | `(status, event_date)` | Status-filtered admin bookings & pending counts |
| `customers` | `idx_customers_lower_email` | `(lower(email)) WHERE email IS NOT NULL` | Case-insensitive customer email matching |
| `customers` | `idx_customers_lower_full_name` | `(lower(full_name))` | Customer directory & admin booking name search |
| `customers` | `idx_customers_repeat` | `(is_repeat_customer, total_bookings_count DESC)` | Repeat customer directory filter & sort |
| `inventory_items` | `idx_inventory_category_active` | `(category, is_active)` | Category-filtered consumable inventory list |
| `inventory_items` | `idx_inventory_low_stock` | `(id) WHERE is_active = true AND current_stock <= reorder_threshold` | Dashboard `low_stock_count` & low-stock alerts |
| `inventory_items` | `idx_inventory_lower_item_name` | `(lower(item_name))` | Case-insensitive item search & unique check |
| `inventory_logs` | `idx_inventory_logs_item_created` | `(inventory_item_id, created_at DESC)` | Paginated item stock audit history |
| `notifications` | `idx_notifications_unread_created` | `(is_read, created_at DESC)` | Dashboard latest 15 unread alerts & feed |
| `notifications` | `idx_notifications_unread_low_stock` | `(related_inventory_item_id) WHERE notification_type = 'Low_Stock_Restock' AND is_read = false` | Trigger duplicate low-stock alert prevention |
| `notifications` | `idx_notifications_unsent_email` | `(created_at) WHERE email_sent = false` | Daily CLI job unsent email queue |
| `package_tiers` | `idx_package_tiers_pkg_active` | `(package_id, pax_count) WHERE is_active = true` | Active package tier catalog aggregation |
| `package_consumable_mappings` | `uq_mapping_pkg_tier_item` | `UNIQUE (package_tier_id, inventory_item_id) WHERE package_tier_id IS NOT NULL` | Idempotent package-to-consumable mapping upserts |
| `package_consumable_mappings` | `uq_mapping_addon_tier_item` | `UNIQUE (addon_tier_id, inventory_item_id) WHERE addon_tier_id IS NOT NULL` | Idempotent add-on-to-consumable mapping upserts |
| `payment_proofs` | `idx_payment_proofs_booking_uploaded` | `(booking_id, uploaded_at DESC)` | Booking detail & tracker proof history |
| `payment_proofs` | `idx_payment_proofs_pending` | `(uploaded_at DESC) WHERE verification_status = 'Pending'` | Dashboard pending receipts badge count |
| `transactions_ledger` | `idx_ledger_booking_id` | `(booking_id) WHERE booking_id IS NOT NULL` | Booking-linked ledger lookup |
| `transactions_ledger` | `idx_ledger_category_date_desc` | `(category, transaction_date DESC)` | Category + date range ledger filtering (1M+ rows) |
| `transactions_ledger` | `idx_ledger_date_id_desc` | `(transaction_date DESC, id DESC)` | Paginated chronological ledger `LIMIT 50` (1M+ rows) |
| `transactions_ledger` | `idx_ledger_date_type` | `(transaction_date DESC, transaction_type)` | Date + transaction type filtering |
| `transactions_ledger` | `idx_ledger_date_type_amount` | `(transaction_date, transaction_type) INCLUDE (amount)` | Index-Only Scan for Cash Flow Summary (1M+ rows) |
| `transactions_ledger` | `idx_ledger_type_category_date` | `(transaction_type, category, transaction_date DESC)` | Type + category + date reporting |
| `transactions_ledger` | `idx_ledger_type_date_id_desc` | `(transaction_type, transaction_date DESC, id DESC)` | Money_In / Money_Out paginated ledger |

*(Note: `uq_mapping_pkg_tier_item` and `uq_mapping_addon_tier_item` are partial unique indexes, so `pg_indexes` excluding `uq_%` reports `30` non-unique custom indexes + `2` partial unique indexes = `32` total custom indexes.)*

---

## 3. Trigger Catalog (6 Triggers across 4 Tables)

| Trigger Name | Table | Timing & Event | Trigger Function | Enforced Business Rule |
| :--- | :--- | :--- | :--- | :--- |
| `trg_set_updated_at` | `bookings` | `BEFORE UPDATE` | `trg_fn_set_updated_at()` | Sets `NEW.updated_at := CURRENT_TIMESTAMP` |
| `trg_set_updated_at` | `daily_capacities` | `BEFORE UPDATE` | `trg_fn_set_updated_at()` | Sets `NEW.updated_at := CURRENT_TIMESTAMP` |
| `trg_set_updated_at` | `inventory_items` | `BEFORE UPDATE` | `trg_fn_set_updated_at()` | Sets `NEW.updated_at := CURRENT_TIMESTAMP` |
| `trg_sync_customer_repeat_stats` | `bookings` | `AFTER INSERT OR UPDATE OF status, customer_id OR DELETE` | `trg_fn_sync_customer_repeat_stats()` | Recalculates `customers.total_bookings_count` (excluding `Cancelled`/`Rejected`) & sets `is_repeat_customer = (count >= 2)` |
| `trg_enforce_daily_event_capacity` | `bookings` | `BEFORE INSERT OR UPDATE OF status, event_date` | `trg_fn_enforce_daily_event_capacity()` | When `NEW.status = 'Confirmed'`, acquires `pg_advisory_xact_lock(hashtext('booking_date:' \|\| NEW.event_date::text))`, checks `daily_capacities.max_events` (default `3`; `0` = blocked), and raises exception if full |
| `trg_low_stock_alert` | `inventory_items` | `AFTER INSERT OR UPDATE OF current_stock, reorder_threshold` | `trg_fn_low_stock_alert()` | Inserts deduplicated `Low_Stock_Restock` notification when `is_active = TRUE` and `current_stock <= reorder_threshold` |

---

## 4. Stored Functions Catalog (27 `fn_*` Functions)

All functions are defined with `SECURITY DEFINER SET search_path = public, pg_temp`.

| Function Signature | Allowed Role(s) | Return Shape | Calling PHP Service / Caller |
| :--- | :--- | :--- | :--- |
| `fn_get_catalog_packages()` | `public`, `admin` | Active packages + nested `tiers` JSONB | `CatalogService::getCatalog()` |
| `fn_get_catalog_addons()` | `public`, `admin` | Active add-ons + nested `tiers` JSONB | `CatalogService::getCatalog()` |
| `fn_get_month_availability(p_year integer, p_month integer)` | `public`, `admin` | Per-day `calendar_date`, `max_events`, `confirmed_count`, `remaining_slots`, `is_available` | `CatalogService::getMonthAvailability()` |
| `fn_track_booking(p_reference_code text, p_contact text)` | `public`, `admin` | Booking summary + `items` JSONB + `proofs` JSONB | `PublicBookingService::trackBooking()` |
| `fn_get_db_node_status()` | `public`, `admin` | `server_addr`, `server_port`, `database_name`, `is_in_recovery`, `node_role`, `server_time`, `ledger_row_count` | `SystemService::getNodeStatus()` |
| `fn_next_booking_reference_code(p_year integer)` | Internal (`postgres`) | Next unique `MBB-YYYY-NNNN` string (advisory-locked) | Called internally by `sp_*` |
| `fn_get_admin_by_email(p_email text)` | `admin` | `id`, `name`, `email`, `password_hash` | `AuthService::login()` |
| `fn_get_admin_calendar(p_year integer, p_month integer)` | `admin` | Per-day capacity, counts & `events` JSONB | `CalendarService::getAdminCalendar()` |
| `fn_list_admin_bookings(p_status text, p_date_from date, p_date_to date, p_search text, p_limit integer, p_offset integer)` | `admin` | Paginated booking rows + `total_count` | `AdminBookingService::listBookings()` |
| `fn_get_booking_detail(p_booking_id bigint)` | `admin` | Full booking + `customer`, `items`, `proofs`, `competing_inquiries` JSONB | `AdminBookingService::getBookingDetail()` |
| `fn_get_payment_proof_path(p_proof_id bigint)` | `admin` | `id`, `booking_id`, `receipt_image_path` | `AdminBookingService::getPaymentProofPath()` |
| `fn_get_event_prep_sheet(p_booking_id bigint)` | `admin` | Header + pinned `special_requests` + `items` + `required_consumables` JSONB | `AdminBookingService::getPrepSheet()` |
| `fn_list_customers(p_repeat_only boolean, p_search text, p_limit integer, p_offset integer)` | `admin` | Paginated customer rows + `total_count` | `CustomerService::listCustomers()` |
| `fn_get_customer_detail(p_customer_id bigint)` | `admin` | Customer profile + chronological `bookings` JSONB | `CustomerService::getCustomerDetail()` |
| `fn_get_dashboard_summary()` | `admin` | `upcoming_events_7d`, `inventory_health`, `pending_counts`, `unread_notifications` | `DashboardService::getSummary()` |
| `fn_list_notifications(p_unread_only boolean, p_limit integer, p_offset integer)` | `admin` | Paginated alerts + `total_count`, `unread_count` | `NotificationService::listNotifications()` |
| `fn_get_unsent_email_notifications(p_limit integer)` | `admin` | Oldest unsent notifications (`email_sent = FALSE`) | `NotificationService::getUnsentEmails()` |
| `fn_list_inventory_items(p_category text, p_low_stock_only boolean, p_search text, p_limit integer, p_offset integer)` | `admin` | Paginated consumables + `is_low_stock`, `total_count` | `InventoryService::listItems()` |
| `fn_list_inventory_logs(p_inventory_item_id bigint, p_limit integer, p_offset integer)` | `admin` | Paginated stock audit trail + `total_count` | `InventoryService::listLogs()` |
| `fn_get_consumable_mappings(p_package_tier_id bigint, p_addon_tier_id bigint)` | `admin` | Mapped consumables + `current_stock` + `required_quantity` | `InventoryService::getMappings()` |
| `fn_check_event_stock_readiness(p_days_from integer, p_days_to integer)` | `admin` | `events`, `required_totals`, `shortages` JSONB | `InventoryService::checkReadiness()` |
| `fn_get_cashflow_summary(p_date_from date, p_date_to date)` | `admin` | `total_money_in`, `total_money_out`, `net_cash_flow`, `collectibles_due` | `FinanceService::getCashflowSummary()` |
| `fn_get_sales_summary(p_date_from date, p_date_to date)` | `admin` | `by_package`, `by_month`, `total_bookings`, `total_sales` | `FinanceService::getSalesSummary()` |
| `fn_list_ledger(p_type text, p_category text, p_date_from date, p_date_to date, p_search text, p_limit integer, p_offset integer)` | `admin` | Paginated `transactions_ledger` + `total_count` | `FinanceService::listLedger()` |
| `fn_export_report_rows(p_report_type text, p_date_from date, p_date_to date, p_limit integer)` | `admin` | Tabular `row_data` JSONB for CSV streaming | `ReportService::buildCsv()` |
| `fn_get_replication_status()` | `admin` | `pg_stat_replication` rows (`client_addr`, `state`, `replay_lag_ms`, etc.) | `SystemService::getReplicationStatus()` |
| `fn_admin_list_packages()` | `admin` | All packages (active & inactive) + nested `tiers` JSONB | `CatalogService::getAdminPackages()` |

---

## 5. Stored Procedures Catalog (19 `sp_*` Procedures)

All procedures are defined with `SECURITY DEFINER SET search_path = public, pg_temp` and execute atomically without internal `COMMIT`/`ROLLBACK`.

| Procedure Signature | Allowed Role(s) | Validation / `RAISE EXCEPTION` Rules | Calling PHP Service |
| :--- | :--- | :--- | :--- |
| `sp_create_standard_booking(..., INOUT o_booking_id, INOUT o_reference_code, INOUT o_total_price, INOUT o_status)` | `public`, `admin` | Validates open date, active catalog tiers, `quantity > 0`, server-side pricing, optional receipt `amount_claimed > 0` | `PublicBookingService::createStandardBooking()` |
| `sp_create_custom_quote(..., INOUT o_booking_id, INOUT o_reference_code, INOUT o_status)` | `public`, `admin` | Validates open date, required custom package & pax labels | `PublicBookingService::createCustomQuote()` |
| `sp_upload_payment_proof(..., INOUT o_proof_id, INOUT o_verification_status)` | `public`, `admin` | Verifies ref + contact ownership; rejects `Cancelled`/`Rejected`/`Completed` | `PublicBookingService::uploadPaymentProof()` |
| `sp_set_daily_capacity(p_calendar_date, p_max_events, p_note, p_admin_id)` | `admin` | `p_max_events >= 0`; blocks lowering below existing `Confirmed`/`Completed` count | `CalendarService::setDailyCapacity()` |
| `sp_create_manual_booking(..., INOUT o_booking_id, INOUT o_reference_code)` | `admin` | Validates items (`Package`/`Addon`/`Custom`), non-negative prices, logs `Down Payment` if `> 0` | `AdminBookingService::createManualBooking()` |
| `sp_admin_update_booking_status(..., INOUT o_status, INOUT o_total_price, INOUT o_down_payment_verified, INOUT o_amount_paid_total, INOUT o_balance_due, INOUT o_is_fully_paid)` | `admin` | Enforces valid state transitions across 9 actions (`approve`, `reject`, `set_quote`, `verify_payment`, `reject_payment`, `mark_fully_paid`, `complete`, `reschedule`, `cancel`) | `AdminBookingService::updateBookingStatus()` |
| `sp_save_inventory_item(..., INOUT o_inventory_item_id)` | `admin` | Validates non-empty fields, non-negative stock/threshold, unique `LOWER(item_name)` | `InventoryService::saveItem()` |
| `sp_delete_inventory_item(p_inventory_item_id, INOUT o_deleted)` | `admin` | Blocks deletion if referenced in `package_consumable_mappings` | `InventoryService::deleteItem()` |
| `sp_adjust_inventory_stock(..., INOUT o_current_stock, INOUT o_is_low_stock)` | `admin` | Validates `change_type`, non-zero quantity, and `resulting_stock >= 0` | `InventoryService::adjustStock()` |
| `sp_save_consumable_mappings(p_package_tier_id, p_addon_tier_id, p_mappings_json, INOUT o_saved_count)` | `admin` | Validates XOR tier existence, valid items, `required_quantity > 0` | `InventoryService::saveMappings()` |
| `sp_mark_notifications_read(p_notification_id, p_mark_all, INOUT o_updated_count)` | `admin` | Requires `p_notification_id` or `p_mark_all = TRUE` | `NotificationService::markRead()` |
| `sp_mark_notification_email_sent(p_notification_id)` | `admin` | Sets `email_sent = TRUE` | `NotificationService::markEmailSent()` |
| `sp_run_daily_stock_readiness_check(p_days_from, p_days_to, INOUT o_shortage_alerts_created, INOUT o_low_stock_alerts_created)` | `admin` | Deduplicates unread `Event_Stock_Shortage` & `Low_Stock_Restock` alerts | `InventoryService::runDailyStockCheck()` |
| `sp_create_expense(..., INOUT o_transaction_id)` | `admin` | Validates non-empty category/description, `amount > 0`, valid date | `FinanceService::createExpense()` |
| `sp_update_expense(..., INOUT o_transaction_id)` | `admin` | Enforces `transaction_type = 'Money_Out' AND booking_id IS NULL` | `FinanceService::updateExpense()` |
| `sp_delete_expense(p_transaction_id, INOUT o_deleted)` | `admin` | Enforces `transaction_type = 'Money_Out' AND booking_id IS NULL` | `FinanceService::deleteExpense()` |
| `sp_import_historical_batch(..., INOUT o_imported_bookings, INOUT o_skipped_duplicates, INOUT o_imported_customers, INOUT o_imported_stock, INOUT o_imported_expenses)` | `admin` | Deduplicates bookings, sets past dates to `Completed`, upserts stock, inserts expenses | `ExcelImportService::commit()` |
| `sp_admin_save_package(..., INOUT o_package_id)` | `admin` | Validates name, `pax_count` (`1..2000`), `price >= 0`; syncs `package_tiers` | `CatalogService::savePackage()` |
| `sp_admin_toggle_package_status(p_id, p_is_active, INOUT o_is_active)` | `admin` | Updates `packages.is_active` | `CatalogService::togglePackageStatus()` |

---

## 6. Role & Privilege Matrix

- `PUBLIC`: `REVOKE ALL ON ALL TABLES/SEQUENCES` and `REVOKE EXECUTE ON ALL FUNCTIONS/PROCEDURES` (including `ALTER DEFAULT PRIVILEGES`).
- **`mardis_public_role`** (`LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT`): **0** table/sequence privileges; `EXECUTE` on `5` public `fn_*` (`fn_get_catalog_packages`, `fn_get_catalog_addons`, `fn_get_month_availability`, `fn_track_booking`, `fn_get_db_node_status`) and `3` public `sp_*` (`sp_create_standard_booking`, `sp_create_custom_quote`, `sp_upload_payment_proof`).
- **`mardis_admin_role`** (`LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT`): **0** table/sequence privileges; `EXECUTE` on all `25` callable `fn_*` and `17` `sp_*` routines.
- **`replicator`** (`REPLICATION LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT`): **0** database, schema, table, sequence, function, or procedure privileges; WAL streaming only.

---

## 7. End-to-End Traceability Matrix

### A. Functional Requirements (`FR-01`–`FR-21` & `NFR-03`–`NFR-05`)

| Req ID | Feature | Stored Routine(s) | PHP Endpoint(s) |
| :--- | :--- | :--- | :--- |
| `FR-01` | Grazing Packages & Add-ons Catalog | `fn_get_catalog_packages`, `fn_get_catalog_addons` | `GET /api/catalog/packages.php` |
| `FR-02` | Public Calendar Slot Availability | `fn_get_month_availability` | `GET /api/catalog/availability.php` |
| `FR-03` | Standard Guest Booking + Optional Receipt | `sp_create_standard_booking` | `POST /api/bookings/create.php` |
| `FR-04` | Custom Grazing Quote Request | `sp_create_custom_quote` | `POST /api/bookings/quote.php` |
| `FR-05` | Public Reference Tracker & Receipt Upload | `fn_track_booking`, `sp_upload_payment_proof` | `GET /api/bookings/track.php`, `POST /api/bookings/upload_receipt.php` |
| `FR-06` | Admin Session Authentication | `fn_get_admin_by_email` | `POST /api/auth/login.php`, `logout.php`, `GET me.php` |
| `FR-07` | Master Calendar & Daily Capacity Overrides | `fn_get_admin_calendar`, `sp_set_daily_capacity` | `GET /api/bookings/calendar.php`, `POST /api/catalog/set_capacity.php` |
| `FR-08` | Manual Walk-in / Messenger Booking | `sp_create_manual_booking` | `POST /api/bookings/manual_create.php` |
| `FR-09` | Admin Booking List, Detail & Receipt Stream | `fn_list_admin_bookings`, `fn_get_booking_detail`, `fn_get_payment_proof_path` | `GET /api/bookings/admin_list.php`, `detail.php`, `receipt_image.php` |
| `FR-10` | Booking Lifecycle & Payment Verification | `sp_admin_update_booking_status` | `POST /api/bookings/update_status.php` |
| `FR-11` | Event Prep Sheet & Required Consumables | `fn_get_event_prep_sheet` | `GET /api/bookings/prep_sheet.php` |
| `FR-12` | Repeat Customer Directory & History | `fn_list_customers`, `fn_get_customer_detail` | `GET /api/customers/list.php`, `detail.php` |
| `FR-13` | Consumable Inventory C_UD & Stock Logs | `fn_list_inventory_items`, `fn_list_inventory_logs`, `sp_save_inventory_item`, `sp_delete_inventory_item`, `sp_adjust_inventory_stock` | `GET/POST /api/inventory/list.php`, `save.php`, `delete.php`, `adjust.php`, `logs.php` |
| `FR-14` | Package-to-Consumable Mappings | `fn_get_consumable_mappings`, `sp_save_consumable_mappings` | `GET /api/inventory/mappings.php`, `POST mappings_save.php` |
| `FR-15/16` | 3–7 Day Event Readiness & Deficits | `fn_check_event_stock_readiness`, `sp_run_daily_stock_readiness_check` | `GET /api/inventory/readiness.php` |
| `FR-17` | Priority Admin Dashboard | `fn_get_dashboard_summary` | `GET /api/dashboard/summary.php` |
| `FR-18` | Notification Feed & Mark Read | `fn_list_notifications`, `sp_mark_notifications_read` | `GET /api/notifications/list.php`, `POST mark_read.php` |
| `FR-19` | Expense C_UD & Ledger | `fn_list_ledger`, `sp_create_expense`, `sp_update_expense`, `sp_delete_expense` | `GET /api/finance/ledger.php`, `POST expense_create/update/delete.php` |
| `FR-20` | Cash Flow, Sales Summary & CSV Export | `fn_get_cashflow_summary`, `fn_get_sales_summary`, `fn_export_report_rows` | `GET /api/finance/cashflow_summary.php`, `sales_summary.php`, `export_csv.php` |
| `FR-21` | Historical `.xlsx` Preview & Commit | `sp_import_historical_batch` | `POST /api/import/excel_preview.php`, `excel_commit.php` |
| `NFR-03` | Daily Scheduled Readiness & Email Job | `sp_run_daily_stock_readiness_check`, `fn_get_unsent_email_notifications`, `sp_mark_notification_email_sent` | `php jobs/daily_stock_check.php` |
| `NFR-05` | HA Node Health & Replication Monitor | `fn_get_db_node_status`, `fn_get_replication_status` | `GET /api/system/health.php`, `replication.php` |

### B. PostgreSQL DBA Rubric Traceability

| Rubric | Requirement | Implementation & Verification |
| :---: | :--- | :--- |
| **#1** | 1,000,000+ Row Scale | `database/08_generate_1m.sql` populates `1,000` customers, `2,000` bookings, and `1,000,000` `transactions_ledger` rows (`0` orphans) |
| **#2** | Targeted Indexes & Benchmarks | `database/02_indexes.sql` (`30` custom indexes) + `09_benchmark_indexes.sql` (`378x` faster paginated ledger, `120x` faster category lookup) |
| **#3** | Stored Functions for Reads | `database/04_functions.sql` (`26` `fn_*` functions); zero raw `SELECT` on base tables in PHP |
| **#4** | Stored Procedures for Writes | `database/05_procedures.sql` (`17` `sp_*` procedures with `INOUT`); zero raw `INSERT`/`UPDATE`/`DELETE` in PHP |
| **#5** | Least-Privilege Roles & Security | `00_roles.sql`, `10_ha_replication_role.sql`, `06_grants.sql`; `SECURITY DEFINER`; direct table access denied for all 3 app/rep roles |
| **#6** | Automated Database Triggers | `03_triggers.sql` (`6` triggers: `updated_at`, repeat stats, `pg_advisory_xact_lock` capacity, deduplicated low-stock alerts) |
| **#7** | High Availability (Option 2) | `shared/config/database.php` (`target_session_attrs=read-write`), `11_ha_failover_runbook.md`, `/api/system/health.php`, `/api/system/replication.php` |
