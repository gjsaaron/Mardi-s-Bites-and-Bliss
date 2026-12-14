# API Contract — Mardi's Bites and Bliss (v1.0)

**Base Path:** `${BASE_URL}/api`
**Content-Type:** `application/json` (except `multipart/form-data` for file uploads and `text/csv` / `image/*` for downloads).

### Standard Response Envelope
- **Success (`200` / `201`):** `{ "success": true, "data": <object|array>, "message": "<optional>" }`
- **Error (`4xx` / `5xx`):** `{ "success": false, "error": "<clean error message>" }`

---

## A. Public Showcase & Guest Booking (`mardis_public_role` — No Login)

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| FR-01 | `GET` | `/api/catalog/packages.php` | *(none)* | `{ packages: [{ id, name, description, inclusions_text, tiers: [...] }], addons: [{ id, name, description, tiers: [...] }] }` |
| FR-02 | `GET` | `/api/catalog/availability.php` | `?year=2026&month=12` | `[{ date, max_events, confirmed_count, remaining_slots, is_available }]` |
| FR-03 | `POST` | `/api/bookings/create.php` | `FormData` or `JSON`: `full_name`, `phone`, `email`, `event_type`, `event_date`, `event_time` (opt), `event_location`, `items` (JSON array of `{ item_type, package_tier_id?, addon_tier_id?, quantity }`), `special_requests` (opt), `receipt_file` (opt, `FormData` only), `receipt_ref` (opt), `amount_claimed` (opt) | `{ reference_code, status, total_price }` |
| FR-04 | `POST` | `/api/bookings/quote.php` | `JSON`: `full_name`, `phone`, `email`, `event_type`, `event_date`, `event_time` (opt), `event_location`, `custom_package_label`, `custom_pax_label`, `special_requests` | `{ reference_code, status: "Pending Review" }` |
| FR-05 | `GET` | `/api/bookings/track.php` | `?reference_code=MBB-...&contact=09...` *(phone or email)* | `{ reference_code, client_name, customer_email, status, event_type, event_date, event_time, event_location, special_requests, promo_notes, custom_package_label, custom_pax_label, total_price, down_payment_verified, amount_paid_total, balance_due, is_fully_paid, items: [...], proofs: [...] }` |
| FR-05 | `POST` | `/api/bookings/upload_receipt.php` | `FormData`: `reference_code`, `contact`, `payment_stage` (`Down_Payment`\|`Full_Balance`), `amount_claimed`, `reference_number`, `receipt_file` | `{ proof_id, verification_status: "Pending" }` |
| FR-05 | `POST` | `/api/bookings/send_receipt_email.php` | `JSON`: `reference_code`, `contact` | `{ sent: true, email }` |

---

## B. Admin Authentication (`mardis_admin_role` — Session Auth)

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| FR-06 | `POST` | `/api/auth/login.php` | `JSON`: `email`, `password` | `{ admin: { id, name, email } }` |
| FR-06 | `POST` | `/api/auth/logout.php` | *(none)* | `{ logged_out: true }` |
| FR-06 | `GET` | `/api/auth/me.php` | *(none)* | `{ admin: { id, name, email } }` *(or `401`)* |

---

## C. Admin Dashboard & Notifications (`mardis_admin_role`)

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| FR-17 | `GET` | `/api/dashboard/summary.php` | *(none)* | `{ upcoming_events_7d: [{ id, reference_code, client_name, event_type, event_date, event_time, event_location, status, special_requests, promo_notes, balance_due, is_fully_paid }], inventory_health: { total_items, low_stock_count, shortage_events_count }, pending_counts: { reviews, quotes, receipts }, unread_notifications: [...], recent_receipts: [{ proof_id, booking_id, reference_code, client_name, payment_stage, amount_claimed, verified_amount, reference_number, verification_status, uploaded_at, has_file }] }` |
| FR-18 | `GET` | `/api/notifications/list.php` | `?unread_only=0&limit=30&offset=0` | `{ rows: [...], unread_count, total }` |
| FR-18 | `POST` | `/api/notifications/mark_read.php` | `JSON`: `notification_id` *(or `mark_all: true`)* | `{ updated_count }` |

---

## D. Admin Bookings, Calendar, Prep Sheet & Customers (`mardis_admin_role`)

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| FR-07 | `GET` | `/api/bookings/calendar.php` | `?year=2026&month=12` | `{ days: [{ date, max_events, capacity_note, confirmed_count, pending_count, events: [...] }] }` |
| FR-07 | `POST` | `/api/catalog/set_capacity.php` | `JSON`: `calendar_date`, `max_events` (`0` = blocked), `note` (opt) | `{ calendar_date, max_events, note }` |
| FR-07 | `GET` | `/api/catalog/admin_packages.php` | *(none)* | `{ packages: [{ id, name, description, inclusions_text, is_active, sort_order, tiers: [...] }], addons: [{ id, name, description, is_active, sort_order, tiers: [{ id, pax_label, price, is_active }] }] }` |
| FR-07 | `POST` | `/api/catalog/save_package.php` | `JSON`: `id` (null to create, int to update), `name`, `description`, `inclusions_text`, `is_active`, `tiers: [{ pax_count, price }]` | `{ package_id }` |
| FR-07 | `POST` | `/api/catalog/toggle_package.php` | `JSON`: `package_id`, `is_active` (opt) | `{ package_id, is_active }` |
| FR-07 | `POST` | `/api/catalog/save_addon.php` | `JSON`: `id` (null to create, int to update), `name`, `description`, `is_active`, `tiers: [{ pax_label, price }]` | `{ addon_id }` |
| FR-07 | `POST` | `/api/catalog/toggle_addon.php` | `JSON`: `addon_id`, `is_active` (opt) | `{ addon_id, is_active }` |
| FR-09 | `GET` | `/api/bookings/admin_list.php` | `?status=&date_from=&date_to=&search=&limit=20&offset=0` | `{ rows: [...], total }` |
| FR-09 | `GET` | `/api/bookings/detail.php` | `?booking_id=42` | Full booking record + customer profile + line items + payment proofs + competing same-date inquiries |
| FR-09/NFR-04 | `GET` | `/api/bookings/receipt_image.php` | `?proof_id=15` | Streams verified image bytes (`image/jpeg`, `image/png`, `image/webp`) |
| FR-08 | `POST` | `/api/bookings/manual_create.php` | `JSON`: customer & event fields, `items`, `promo_notes` (opt), `total_price`, `down_payment_verified` (opt), `status` | `{ booking_id, reference_code }` |
| FR-09/10 | `POST` | `/api/bookings/update_status.php` | `JSON`: `booking_id`, `action` (`approve`\|`reject`\|`set_quote`\|`verify_payment`\|`reject_payment`\|`mark_dp_paid`\|`mark_fully_paid`\|`complete`\|`reschedule`\|`cancel`), plus action fields (`total_price`, `proof_id`, `verified_amount`, `new_event_date`, `new_event_time`, `promo_notes`, `refund_amount`, `rejection_reason`) | Updated booking summary `{ booking_id, status, total_price, down_payment_verified, amount_paid_total, balance_due, is_fully_paid }` |
| FR-11 | `GET` | `/api/bookings/prep_sheet.php` | `?booking_id=42` | Structured printable/mobile prep sheet: client, event date/time/location, pinned `special_requests`, `promo_notes`, package inclusions, items, and required consumables |
| FR-12 | `GET` | `/api/customers/list.php` | `?repeat_only=0&search=&limit=20&offset=0` | `{ rows: [{ id, full_name, phone_normalized, email, total_bookings_count, is_repeat_customer }], total }` |
| FR-12 | `GET` | `/api/customers/detail.php` | `?customer_id=7` | `{ customer: {...}, bookings: [...] }` |

---

## E. Admin Consumable Inventory & Forecasting (`mardis_admin_role`)

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| FR-13 | `GET` | `/api/inventory/list.php` | `?category=&low_stock_only=0&include_inactive=0&search=&limit=50&offset=0` | `{ rows: [...], total }` *(includes `unit_cost`, `is_active`)* |
| FR-13 | `POST` | `/api/inventory/save.php` | `JSON`: `id` (null to create, int to update), `item_name`, `category`, `unit_of_measure`, `current_stock` (create only), `reorder_threshold`, `unit_cost` (opt), `is_active` (opt) | `{ inventory_item_id }` |
| FR-13 | `POST` | `/api/inventory/delete.php` | `JSON`: `inventory_item_id` | `{ deleted: true }` |
| FR-13 | `POST` | `/api/inventory/adjust.php` | `JSON`: `inventory_item_id`, `change_type` (`Stock_In`\|`Manual_Usage`\|`Spoilage_Adjustment`), `quantity_change`, `remarks` | `{ inventory_item_id, current_stock, is_low_stock }` |
| FR-13 | `GET` | `/api/inventory/logs.php` | `?inventory_item_id=&limit=50&offset=0` | `{ rows: [...], total }` |
| FR-14 | `GET` | `/api/inventory/mappings.php` | `?package_tier_id=&addon_tier_id=` | `{ mappings: [{ id, inventory_item_id, item_name, unit_of_measure, current_stock, required_quantity }] }` |
| FR-14 | `POST` | `/api/inventory/mappings_save.php` | `JSON`: `package_tier_id` or `addon_tier_id`, `mappings: [{ inventory_item_id, required_quantity }]` | `{ saved_count }` |
| FR-15/16 | `GET` | `/api/inventory/readiness.php` | `?days_from=3&days_to=7` | `{ events: [...], required_totals: [...], shortages: [{ item_name, required_qty, current_stock, deficit }] }` |

---

## F. Admin Cash Flow, Reports & Historical Excel Import (`mardis_admin_role`)

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| FR-20 | `GET` | `/api/finance/cashflow_summary.php` | `?date_from=2026-01-01&date_to=2026-12-31` | `{ total_money_in, total_money_out, net_cash_flow, collectibles_due }` |
| FR-20 | `GET` | `/api/finance/sales_summary.php` | `?date_from=2026-01-01&date_to=2026-12-31` | `{ by_package: [...], by_month: [...], total_bookings, total_sales }` |
| FR-19/20 | `GET` | `/api/finance/ledger.php` | `?type=&category=&date_from=&date_to=&search=&limit=50&offset=0` | `{ rows: [...], total }` |
| FR-19 | `POST` | `/api/finance/expense_create.php` | `JSON`: `category`, `description`, `amount`, `transaction_date` | `{ transaction_id }` |
| FR-19 | `POST` | `/api/finance/expense_update.php` | `JSON`: `transaction_id`, `category`, `description`, `amount`, `transaction_date` | `{ transaction_id }` |
| FR-19 | `POST` | `/api/finance/expense_delete.php` | `JSON`: `transaction_id` | `{ deleted: true }` |
| FR-20 | `GET` | `/api/finance/export_csv.php` | `?report_type=cashflow\|bookings\|expenses\|sales&date_from=&date_to=` | Streams `.csv` download |
| FR-21 | `POST` | `/api/import/excel_preview.php` | `FormData`: `excel_file` (`.xlsx` — supports both `Mardis.xlsx` format and standard 3-tab workbook) | `{ import_token, summary: { bookings_valid, stock_valid, expenses_valid, error_count }, preview_rows: [...], errors: [...] }` |
| FR-21 | `POST` | `/api/import/excel_commit.php` | `JSON`: `import_token` | `{ imported_bookings, skipped_duplicates, imported_customers, imported_stock, imported_expenses }` |


---

## G. System & High Availability Monitoring

| FR | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| NFR-05 | `GET` | `/api/system/health.php` | *(none — `mardis_public_role`, no auth)* | `{ server_addr, server_port, database_name, is_in_recovery, node_role, server_time, ledger_row_count }` |
| NFR-05 | `GET` | `/api/system/replication.php` | *(none — `mardis_admin_role`, session auth)* | `{ standbys: [{ application_name, client_addr, state, sync_state, sent_lsn, write_lsn, flush_lsn, replay_lsn, replay_lag_ms }], count }` |


---

## H. Configurable Platform Settings (`site_settings`)

| Role | Method | Endpoint | Inputs | Success `data` |
| :--- | :--- | :--- | :--- | :--- |
| Public (`mardis_public_role`) | `GET` | `/api/settings/get.php` | *(none)* | `{ business_name, tagline, contact_mobile, contact_email, payment_number, down_payment_rate, down_payment_percent, prep_lead_days, stock_alert_min_days, stock_alert_max_days, default_daily_capacity, updated_at }` |
| Admin (`mardis_admin_role`) | `POST` | `/api/settings/save.php` | `JSON`: `business_name`, `tagline`, `contact_mobile`, `contact_email`, `payment_number`, `down_payment_rate` (`0.10`–`1.00`, or `down_payment_percent` `10`–`100`), `prep_lead_days` (`0`–`30`), `stock_alert_min_days` (`1`–`14`), `stock_alert_max_days` (`min`–`30`), `default_daily_capacity` (`1`–`20`) | Updated settings object `{ business_name, tagline, contact_mobile, contact_email, payment_number, down_payment_rate, down_payment_percent, prep_lead_days, stock_alert_min_days, stock_alert_max_days, default_daily_capacity, updated_at }` |
