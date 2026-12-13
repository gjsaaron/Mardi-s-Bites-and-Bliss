# Frontend Integration Handoff — Remaining 20 UI Tasks

> [!IMPORTANT]
> **All 45 Backend APIs Are Live & Verified:** Every PostgreSQL stored routine (`27 fn_*`, `19 sp_*`), role permission (`mardis_public_role` / `mardis_admin_role`), and PHP endpoint under `/api/`—including fixes **`P0-1`** (`fn_track_booking()` customer fields + phone-lookup receipt email), **`P0-6`** (`status` in `upcoming_events_7d`), and **`P1-9`** (`recent_receipts`, computed `-3d`/`-2d` dates, and `shortage_events_count` on Dashboard)—is **complete and verified**.  
> **Zero SQL or backend PHP edits are required** to implement the remaining 20 tasks below (with the single architectural note on **`P0-8`** regarding whether Settings should be static read-only or backed later).

---

## Global Conventions (Already Configured in `assets/js/main.js`)

- **Fetch Wrapper:** Always use `await window.apiFetch(path, options)` (`assets/js/main.js:37-65`), which prepends `window.BASE_URL` (`/Mardi-s-Bites-and-Bliss`), attaches `credentials: 'same-origin'`, toggles the loading overlay, and unwraps `{ success: true, data, message }` -> `data` (or throws `Error(payload.error)`).
- **Formatting & XSS Helpers:** `window.MardiHelpers.escapeHtml(val)` and `window.MardiHelpers.formatPeso(amount)` (`assets/js/main.js:69-85`); toasts via `window.MardiUI.showToast(msg, 'success' | 'error')`.
- **Standard Date Format:** `YYYY-MM-DD` (all backend dates use `Asia/Manila` timezone). For local browser dates, avoid `new Date().toISOString().slice(0, 10)` (UTC shift); use `getLocalIsoDate()` (`assets/js/owner-operations.js:9-17`).

---

## Task Index by Priority & File

| Priority | Count | IDs Included |
| :--- | :--- | :--- |
| **P0 — Critical Functional UI** | 6 | `P0-2`, `P0-3`, `P0-4`, `P0-5`, `P0-7`, `P0-8` |
| **P1 — Orphaned Endpoints & Full FR Coverage** | 10 | `P1-1`, `P1-2`, `P1-3`, `P1-4`, `P1-5`, `P1-6`, `P1-7`, `P1-8`, `P1-10`, `P1-11` |
| **P2 — UI Cleanup & Consistency** | 4 | `P2-3`, `P2-4`, `P2-5`, `P2-6` |

---

## P0 — Critical Functional UI Tasks

### P0-2 (FR-09 / FR-10) — Custom Quote Pricing (`set_quote`), Reject Booking, Verified Amount, Rejection Reason & Cancel Refund UI
- **Target Files:**
  - `pages/owner/booking-details.php` (lines `57-83`, `135-183` modals)
  - `assets/js/owner-bookings.js` (lines `111-223`, `244-328`)
- **Live Backend Endpoint:** `POST /api/bookings/update_status.php` (admin session required)
- **Verified Request Payloads (JSON):**
  - `set_quote`: `{ booking_id: int, action: "set_quote", total_price: number (> 0), promo_notes?: string }` *(allowed only when `status` is `Pending Review` or `Quote Sent`; transitions to `Quote Sent`)*
  - `reject`: `{ booking_id: int, action: "reject" }` *(blocked when `status` is `Completed`, `Cancelled`, or `Rejected`)*
  - `verify_payment`: `{ booking_id: int, action: "verify_payment", proof_id: int, verified_amount: number (> 0) }` *(must be `> 0`; if `total_price <= 0`, DB rejects until quote is set)*
  - `reject_payment`: `{ booking_id: int, action: "reject_payment", proof_id: int, rejection_reason?: string }`
  - `cancel`: `{ booking_id: int, action: "cancel", refund_amount?: number (>= 0) }`
- **Verified Response Keys:**
  - `{ booking_id, status, total_price, down_payment_verified, amount_paid_total, balance_due, is_fully_paid }`
- **UI Behavior & Edge Cases:**
  1. Add a **Set Custom Quote** button + modal (`#setQuoteModal`) in `#bdActionButtons`, visible when `status` is `Pending Review` or `Quote Sent`, pre-filling `total_price` and `promo_notes`.
  2. Add a **Reject Booking** button (`data-booking-action="reject"`) with confirmation dialog, hidden for `Completed`, `Cancelled`, or `Rejected` bookings.
  3. On each pending proof card (`owner-bookings.js:210-213`), replace the blind `Verify Payment` click (`line 296` passing `amount_claimed`) with a modal or inline numeric input pre-filled with `p.amount_claimed` so the admin can confirm/adjust the actual peso `verified_amount` received.
  4. On **Reject Proof**, prompt via a small modal for `rejection_reason` (`maxlength="1000"`)—`owner-bookings.js:185` and `customer.js:277` already render `p.rejection_reason`.
  5. On **Cancel Booking**, open a confirmation modal allowing an optional `refund_amount` (`>= 0`; if `> 0`, the backend automatically logs a `Money_Out` `Customer Refund` row in `transactions_ledger`). Also guard `mark_fully_paid` (`line 70`) with a confirmation dialog showing `balance_due` and hide/disable action buttons when already paid/closed.
- **Browser Check:** Create a custom quote via `pages/contact.php`, open it in `booking-details.php`, click **Set Custom Quote** -> verify status becomes `Quote Sent` and Total updates; test **Verify Payment** with edited amount and **Reject Proof** with reason.

---

### P0-3 (FR-08) — Manual Walk-In / Facebook Messenger Booking Modal
- **Target Files:**
  - `pages/owner/bookings.php` (lines `22-46` add `+ Add Manual Booking` button + modal)
  - `assets/js/owner-bookings.js` (`initBookingsListApi`, lines `10-92`)
- **Live Backend Endpoints:**
  - `GET /api/catalog/admin_packages.php` & `GET /api/catalog/packages.php` (to populate package tiers & add-on tiers dropdowns)
  - `POST /api/bookings/manual_create.php` (admin session required)
- **Verified Request Payload (JSON):**
  ```json
  {
    "full_name": "Maria Santos",
    "phone": "09171234567",
    "email": "maria@example.com",
    "event_type": "Birthday",
    "event_date": "2026-12-25",
    "event_time": "14:00",
    "event_location": "Quezon City",
    "items": [
      { "item_type": "Package", "package_tier_id": 1, "quantity": 1 },
      { "item_type": "Addon", "addon_tier_id": 1, "quantity": 1 },
      { "item_type": "Custom", "custom_label": "Extra Dessert Tray", "quantity": 1, "unit_price": 1500 }
    ],
    "special_requests": "Pork-free please",
    "promo_notes": "Holiday discount",
    "total_price": 12500,
    "down_payment_verified": 6250,
    "status": "Confirmed"
  }
  ```
  - Valid `status` enum: `Pending Review` | `Quote Sent` | `Awaiting Down Payment` | `Confirmed`.
  - Phone must normalize to PH `09XXXXXXXXX` (or `+639XXXXXXXXX`). `event_time` accepts `HH:MM` (24h). `items` must have `>= 1` entry (`quantity` `1..500`).
- **Verified Response Keys (`201`):** `{ booking_id, reference_code }`
- **UI Behavior & Edge Cases:**
  - NOTE: Backend does **not** enforce the 3-day public lead-time on manual bookings, so owners can log last-minute walk-ins. If `status === "Confirmed"`, PostgreSQL still enforces daily capacity (`HTTP 409` on full/blocked dates)—surface `err.message` cleanly via `showToast()`.
  - Also add optional `date_from`, `date_to`, and Prev/Next pagination controls (`limit=20&offset=...`) on `bookings.php` (`admin_list.php` returns `{ rows, total }`).
- **Browser Check:** Click **+ Add Manual Booking**, select a package + enter `down_payment_verified` + `status: "Confirmed"`, submit, confirm new `MBB-...` row appears in Bookings list and Payments ledger.

---

### P0-4 (FR-14) — Package-to-Consumable Recipe Mapping UI
- **Target Files:**
  - `pages/owner/packages.php` (lines `35-100`, add a Manage Recipe / Consumables modal)
  - `assets/js/owner-operations.js` (`initPackagesCatalogApi`, lines `223-438`)
- **Live Backend Endpoints:**
  - `GET /api/inventory/list.php?limit=100&offset=0` *(to populate consumable item `<select>`)*
  - `GET /api/inventory/mappings.php?package_tier_id=1` *(or `?addon_tier_id=1` — exactly one must be non-empty)*
  - `POST /api/inventory/mappings_save.php`
- **Verified Response (`GET /api/inventory/mappings.php`):**
  ```json
  {
    "mappings": [
      {
        "id": 12,
        "inventory_item_id": 3,
        "item_name": "Paper Plates (Eco)",
        "unit_of_measure": "pcs",
        "current_stock": 250,
        "required_quantity": 50
      }
    ]
  }
  ```
- **Verified Request & Response (`POST /api/inventory/mappings_save.php`):**
  - Request JSON: `{ package_tier_id: 1, mappings: [{ inventory_item_id: 3, required_quantity: 50 }] }` *(or `addon_tier_id` instead of `package_tier_id`; passing an empty `mappings: []` clears all mappings for that tier)*
  - Response: `{ saved_count }`
- **UI Behavior & Edge Cases:**
  - On each package card's tier badges (`owner-operations.js:268-270`) and add-on tier rows (`lines 304-306`), add a **Recipe** button/click trigger opening a `#tierMappingsModal` showing current mapped consumables with dynamic `+ Add Ingredient/Consumable` rows (`required_quantity > 0`, unit label preview).
- **Browser Check:** Open Recipe modal on a 50 pax tier, add/edit a consumable mapping, save (`saved_count`), reopen to confirm persistence, and verify the booking's **Prep Sheet** tab shows the updated consumable requirement.

---

### P0-5 (FR-21) — Historical Excel (.xlsx) Importer UI
- **Target Files:**
  - `pages/owner/reports.php` (or `pages/owner/settings.php` — `reports.php` is the natural home alongside CSV Export)
  - `assets/js/owner-reports.js`
- **Live Backend Endpoints:**
  - `POST /api/import/excel_preview.php` (`FormData` with field `excel_file`, `.xlsx` only, max 10 MB)
  - `POST /api/import/excel_commit.php` (`JSON`: `{ import_token }`)
- **Verified Response (`excel_preview.php`):**
  ```json
  {
    "import_token": "32-char-hex-token",
    "summary": { "bookings_valid": 12, "stock_valid": 5, "expenses_valid": 8, "error_count": 0 },
    "preview_rows": { "bookings": [...], "stock": [...], "expenses": [...] },
    "errors": ["Sheet row 4: Missing valid DATE or CLIENT."]
  }
  ```
- **Verified Response (`excel_commit.php`):**
  ```json
  {
    "imported_bookings": 12,
    "skipped_duplicates": 0,
    "imported_customers": 10,
    "imported_stock": 5,
    "imported_expenses": 8
  }
  ```
- **UI Behavior & Edge Cases:**
  - Provide a two-step workflow UI: (1) Select `.xlsx` file (supports both the client's `Mardis.xlsx` `GRAZING` tab format and standard 3-tab `Bookings`/`Stock`/`Expenses` workbooks) -> **Preview Import** (do **not** set manual `Content-Type` header on `FormData`); (2) Display counts, validation `errors[]`, and sample `preview_rows` table -> **Confirm & Commit Import** button sending `import_token` -> show result summary toast with `imported_*` & `skipped_duplicates`.
- **Browser Check:** Upload a sample `.xlsx`, verify preview counts and errors render cleanly, click **Confirm & Commit**, verify counts match and staging token cannot be committed twice.

---

### P0-7 (FR-07) — Dynamic Daily Event Capacity & Block Date Modal
- **Target Files:**
  - `pages/owner/calendar.php` (add Override Capacity / Block Date modal + trigger button/clickable day header)
  - `assets/js/owner-calendar.js` (lines `122-170`)
- **Live Backend Endpoint:** `POST /api/catalog/set_capacity.php` (admin session required)
- **Verified Request Payload (JSON):**
  ```json
  {
    "calendar_date": "2026-12-24",
    "max_events": 0,
    "note": "Christmas Eve - Closed"
  }
  ```
  - `max_events`: integer `>= 0` (`0` = blocked date; default in DB when unset is `3`). Backend throws `HTTP 409` if you try to lower `max_events` below the existing `confirmed_count` on that date.
- **Verified Response Keys:** `{ calendar_date, max_events, note }`
- **UI Behavior & Edge Cases:**
  - Add a small edit button/click handler on each calendar day cell (or an **Override Capacity** toolbar button) pre-filling `calendar_date`, `max_events` (from `d.max_events`), and `note` (from `d.capacity_note`). After saving, call `loadLiveCalendar(viewYear, viewMonth)` so the Month grid and `#calConflictAlert` immediately update, and confirm the public calendar on `pages/book.php` marks blocked dates unavailable.
- **Browser Check:** Block a future date (`max_events = 0`), reload `calendar.php` to verify it displays `Blocked`, and open `pages/book.php` to verify that date is disabled.

---

### P0-8 — Fix No-Op Owner Settings Form (`#ownerSettingsForm`)
- **Target Files:**
  - `pages/owner/settings.php` (lines `20-80`)
  - `assets/js/owner-operations.js` (lines `732`, `739-826`)
- **Backend Note:** There is **no** settings read/write API or `settings` table in the current schema (`Business Profile` and `Operations & Booking Rules` on `settings.php` are static HTML).
- **UI Fix Options:**
  - **Recommended quick fix (zero backend changes):** Convert the static inputs on `settings.php` into a read-only **Configured Platform Rules** summary (showing live constants from `config.php` such as `DOWN_PAYMENT_RATE * 100`, `3 days prep lead time`, `max 3 events/day default`), remove the misleading `Save Settings` submit button, and remove `'ownerSettingsForm'` from `initStandardOwnerForms()` (`owner-operations.js:732`) so it never shows a fake `"Settings saved successfully."` toast.
  - *(Alternative: defer full DB-backed settings until a dedicated backend milestone adds a `site_settings` table + `fn_`/`sp_` endpoints.)*
- **Browser Check:** Open `pages/owner/settings.php` and verify live PostgreSQL Node Health (`#settingsDbHealth`) still renders cleanly with no fake save action.

---

## P1 — Orphaned Endpoints & Missing UI Wiring

### P1-1 (FR-18) — Notification Bell Mark-Read & "Mark All Read" Actions
- **Target Files:**
  - `shared/components/sidebar.php` (lines `73-83`, `#ownerNotifMenu`)
  - `assets/js/main.js` (lines `116-146`)
- **Live Backend Endpoint:** `POST /api/notifications/mark_read.php`
- **Verified Request Payloads (JSON):**
  - Single item: `{ notification_id: 15 }`
  - Mark all: `{ mark_all: true }`
- **Verified Response Keys:** `{ updated_count }`
- **UI Behavior:**
  - Currently `main.js:121` loads `limit=5` unread notifications into `#ownerNotifMenu` with no way to dismiss them. Add a **Mark all read** button in the dropdown header (`e.stopPropagation()` so Bootstrap keeps the menu open or reloads cleanly) and trigger `{ notification_id: row.id }` before navigating when an individual alert link is clicked. Re-fetch `/api/notifications/list.php?unread_only=1&limit=15&offset=0` to update `#ownerNotifBadge` and `#ownerNotifMenu`.
- **Browser Check:** Click an alert or **Mark all read** in the topbar bell; confirm `#ownerNotifBadge` decrements/hides and stays dismissed after page reload.

---

### P1-2 (FR-20) — Multi-Type CSV Export Selector, Search & Cash Flow Date Range
- **Target Files:**
  - `pages/owner/reports.php` (lines `23-51`, add report-type export dropdown + keyword search)
  - `assets/js/owner-reports.js` (lines `67-178`, especially `75-83` & `140-146`)
  - `pages/owner/payments.php` & `assets/js/owner-operations.js` (`490-506`, add date range inputs for Cash Flow summary cards)
- **Live Backend Endpoints:**
  - `GET /api/finance/export_csv.php?report_type=cashflow|bookings|expenses|sales&date_from=YYYY-MM-DD&date_to=YYYY-MM-DD` (downloads CSV)
  - `GET /api/finance/cashflow_summary.php?date_from=YYYY-MM-DD&date_to=YYYY-MM-DD` -> `{ total_money_in, total_money_out, net_cash_flow, collectibles_due }`
  - `GET /api/bookings/admin_list.php?date_from=...&date_to=...&search=...&limit=50&offset=0` -> `{ rows, total }`
- **UI Behavior:**
  - Replace hardcoded `report_type: 'cashflow'` (`owner-reports.js:78`) with a `<select id="reportExportType">` (`cashflow`, `bookings`, `expenses`, `sales`) synced whenever the filter or active report tab changes (`monthly`->`sales`, `by-package`->`sales`, `per-event`->`bookings`, or explicit dropdown).
  - Add a debounced search box on `reports.php` passed to `admin_list.php?search=...` for Per-Event reports.
  - On `payments.php`, add `From` / `To` date inputs above the 4 Cash Flow summary cards so `refreshCashflowCards()` isn't locked to the current calendar year (`owner-operations.js:490`).

---

### P1-3 (FR-19) — Full Revenue (`Money_In`) & Expense (`Money_Out`) Ledger Toggle
- **Target Files:**
  - `pages/owner/payments.php` (lines `74-149`, rename section to "Transactions Ledger" or add `Type` filter dropdown)
  - `assets/js/owner-operations.js` (lines `539-701`, specifically `line 554`)
- **Live Backend Endpoint:** `GET /api/finance/ledger.php?type=&category=&date_from=&date_to=&search=&limit=20&offset=0`
- **Verified Query & Response Keys:**
  - `type`: `""` (All) | `"Money_In"` | `"Money_Out"`
  - Response: `{ rows: [{ id, booking_id, reference_code, transaction_type, category, description, amount, transaction_date, recorded_by_name, created_at }], total }`
- **UI Behavior:**
  - Remove hardcoded `type: 'Money_Out'` (`owner-operations.js:554`) and bind a `<select id="expFilterType">` (`Money_Out` Expenses default, `Money_In` Revenues, or `""` All Cash Flow). Render a `Type` badge (`Money In` green vs `Money Out` neutral) and link `exp.reference_code` to `booking-details.php?booking_id=${exp.booking_id}` when `exp.booking_id !== null`. Keep Edit/Delete restricted to manual expenses (`transaction_type === 'Money_Out' && booking_id == null`).

---

### P1-4 (FR-12) — Customer Search, Repeat-Only Filter, Pagination & Booking History Modal
- **Target Files:**
  - `pages/owner/customers.php` (lines `21-28`, add search input + Repeat Customers Only switch + pagination + detail modal)
  - `assets/js/owner-operations.js` (`initCustomersApi`, lines `440-481`)
- **Live Backend Endpoints:**
  - `GET /api/customers/list.php?repeat_only=0|1&search=&limit=20&offset=0` -> `{ rows: [{ id, full_name, phone_normalized, email, total_bookings_count, is_repeat_customer }], total }`
  - `GET /api/customers/detail.php?customer_id={id}` -> `{ customer: { id, full_name, phone_raw, phone_normalized, email, total_bookings_count, is_repeat_customer, created_at }, bookings: [{ id, reference_code, event_type, event_date, event_time, event_location, status, total_price, amount_paid_total, balance_due, is_fully_paid, created_at }] }`
- **UI Behavior:**
  - Wire debounced search (`#custSearchInput`), `#custRepeatOnly` switch, and Prev/Next pagination (`offset`). Add a **View History** button on each customer card (`data-customer-detail-id="${c.id}"`) opening `#customerDetailModal` showing full contact profile and chronological bookings linking to `booking-details.php?booking_id=...`.

---

### P1-5 (FR-13) — Inventory Stock Audit Logs Modal/Drawer
- **Target Files:**
  - `pages/owner/inventory.php` (lines `23-85`, add global "Stock Logs" button + modal `#inventoryLogsModal`)
  - `assets/js/owner-operations.js` (`initInventoryFilterAndRestock`, lines `36-221`)
- **Live Backend Endpoint:** `GET /api/inventory/logs.php?inventory_item_id=&limit=50&offset=0`
- **Verified Response Keys:**
  - `{ rows: [{ id, inventory_item_id, item_name, change_type, quantity_change, resulting_stock, related_booking_id, admin_name, remarks, created_at }], total }`
- **UI Behavior:**
  - Add a **Logs** button per row (`data-logs-inventory-id="${item.id}"`) and a header **All Stock Logs** button (`inventory_item_id=""`) opening `#inventoryLogsModal` displaying timestamp, item name, change type (`Stock_In`, `Manual_Usage`, `Spoilage_Adjustment`, `Event_Deduction`, `Initial_Import`), delta, resulting stock, admin name, and remarks with Prev/Next pagination.

---

### P1-6 (FR-03) — Optional Down Payment Receipt Upload on Public Booking Step 3
- **Target Files:**
  - `pages/book.php` (lines `288-323`, inside Step 3 `<section data-step-panel="3">`)
  - `assets/js/booking.js` (lines `536-546`)
- **Live Backend Endpoint:** `POST /api/bookings/create.php` (`FormData`)
- **Verified Optional FormData Fields (`PublicBookingService.php:123-135`):**
  - `receipt_file`: Image file (`JPG` / `PNG` / `WEBP`, max 5 MB)
  - `amount_claimed`: Numeric `> 0` (**required** on the backend whenever `receipt_file` is attached!)
  - `receipt_ref`: Optional payment reference string (`maxlength="120"`, e.g., GCash ref #)
- **UI Behavior:**
  - Add an optional "Already Paid Down Payment? Attach Receipt (Optional)" section in Step 3 (`#bookingReceiptFile`, `#bookingReceiptRef`, `#bookingAmountClaimed`, pre-filled with 50% DP when a file is chosen). In `booking.js`, if `fileInput.files[0]` is present, validate `amount_claimed > 0` client-side and append `receipt_file`, `amount_claimed`, and `receipt_ref` to `fd`.

---

### P1-7 (FR-11) — Pinned Customization Checklist & Printable Event Prep Sheet
- **Target Files:**
  - `pages/owner/booking-details.php` (lines `49-56`, `100-130`, `125-130`)
  - `assets/js/owner-bookings.js` (lines `128-130`, `225-241`)
  - `assets/css/owner.css` (optional `@media print` styling)
- **Live Backend Endpoint:** `GET /api/bookings/prep_sheet.php?booking_id={id}`
- **Verified Response Keys (`AdminBookingService.php:390-405`):**
  ```json
  {
    "booking_id": 42,
    "reference_code": "MBB-2026-0001",
    "client_name": "...",
    "phone_raw": "...",
    "phone_normalized": "...",
    "event_date": "2026-12-20",
    "event_time": "14:00:00",
    "event_location": "...",
    "event_type": "Wedding",
    "special_requests": "Pinned dietary / styling notes",
    "promo_notes": "...",
    "status": "Confirmed",
    "items": [{ "id": 1, "item_type": "Package", "label": "Set A (50 pax)", "description": "...", "inclusions_text": "...", "quantity": 1 }],
    "required_consumables": [{ "inventory_item_id": 2, "item_name": "Paper Plates", "unit_of_measure": "pcs", "required_quantity": 50, "current_stock": 200 }]
  }
  ```
- **UI Behavior:**
  - Pin `special_requests` & `promo_notes` inside a highlighted callout box in the left column of `booking-details.php` (always visible without clicking Tab 2).
  - Inside `#bdPrepSheet`, render the full printable sheet: Event/Client header, Pinned Special Requests, Package Inclusions (`items[].inclusions_text`), and Consumables table comparing `required_quantity` vs `current_stock` (highlighting deficits in red if `current_stock < required_quantity`), plus a **Print Prep Sheet** button (`window.print()`).

---

### P1-8 (FR-01) — Full Package Tier Tables, Real Categories & Fallback Fix
- **Target Files:**
  - `shared/components/cards.php` (lines `38-51` — category & `tiers` handling)
  - `pages/package-details.php` (lines `74-132`)
  - `pages/book.php` (lines `213-229` add-on PHP fallback)
- **Live Backend Endpoint:** `GET /api/catalog/packages.php` -> `{ packages: [{ id, name, description, inclusions_text, tiers: [{ id, pax_count, price }] }], addons: [{ id, name, description, tiers: [{ id, pax_label, price }] }] }`
- **UI Behavior:**
  - In `pages/package-details.php`, display all pax tiers (`50 / 100 / 150 / 200 pax` with prices from `$package['tiers']`) and all add-on tiers (`Donut Wall` 3 tiers + `Audio Guestbook`) instead of only a single starting price.
  - In `shared/components/cards.php:41`, stop setting every live package to `'Signature'` (which breaks the category filter pills on `pages/grazing-tables.php:37-41`); derive distinct display categories or filter by pax/menu style until a `category` column is added.
  - In `pages/book.php:219`, fix the PHP fallback loop to iterate `$addon['tiers']` and emit the tier `id` with `data-addon-tier-id`, matching `booking.js:138-160`.

---

### P1-10 (FR-06) — Global `401` Redirect & Status-Aware Error Handling in `apiFetch()`
- **Target File:** `assets/js/main.js` (lines `37-65`)
- **UI Behavior:**
  - When `!res.ok`, attach `err.status = res.status`. Inside owner portal pages (`document.querySelector('.owner-shell')`), if `res.status === 401` on any endpoint other than `/api/auth/login.php`, automatically redirect to `${baseUrl}/pages/owner/login.php` instead of leaving the user on a broken page with expired cookies.

---

### P1-11 (FR-09 / FR-10 / FR-12) — Surface `competing_inquiries`, `down_payment_verified` & Repeat Badge on Booking Details
- **Target Files:**
  - `pages/owner/booking-details.php` (lines `50-61`)
  - `assets/js/owner-bookings.js` (lines `114-143`, `276-289`)
- **Live Data Already Returned by `GET /api/bookings/detail.php`:**
  - `detail.down_payment_verified`
  - `detail.customer.is_repeat_customer` & `detail.customer.total_bookings_count`
  - `detail.competing_inquiries`: `[{ id, reference_code, client_name, event_type, event_time, status }]`
- **UI Behavior:**
  - Rename button label on `booking-details.php:60` from `"Approve / Confirm"` to `"Approve (Await DP)"` (since `action: "approve"` moves `Pending Review` -> `Awaiting Down Payment`, whereas payment verification/Mark DP Paid confirms the booking). Only show **Approve (Await DP)** when `status === 'Pending Review'`.
  - Display Verified Down Payment (`b.down_payment_verified`) alongside Total / Paid / Balance Due.
  - Show a `"Repeat Customer (N bookings)"` badge next to `#bdClient` when `cust.is_repeat_customer` is true.
  - Render a warning banner/list when `detail.competing_inquiries.length > 0` linking to competing same-date bookings.

---

## P2 — Minor Cleanup & Consistency Tasks

### P2-3 — Remove Dead PHP Mock Calls & Stale Subtitle on Owner Dashboard
- **Target File:** `pages/owner/dashboard.php` (lines `10`, `20-34`, `195`, `206`)
- **Change:** Remove unused `require_once MODULES_PATH . '/owner/data.php';` and mock arrays `$allBookings`, `$prepTasks`, `$lowStockAlerts`, `$salesChartData`, remove `data-chart="..."` on `#ownerSalesChart`, and update line `195` subtitle from `(July – December)` to `(Year-to-Date)` to match `owner-dashboard.js:308-309`.

### P2-4 — Add Weekday Headers & Leading Day Spacers to Owner Calendar Month Grid
- **Target Files:** `pages/owner/calendar.php` (line `60`) & `assets/js/owner-calendar.js` (lines `121-170`)
- **Change:** Prepend a 7-column Sun–Sat weekday header row and `firstDayIndex` (`new Date(year, month - 1, 1).getDay()`) empty spacer `<div class="owner-calendar-cell opacity-50"></div>` elements before Day 1 so calendar dates align to true days of the week.

### P2-5 — Clean Up Admin Login Page Pre-filled Email & Fallback Form Action
- **Target File:** `pages/owner/login.php` (lines `25`, `28`)
- **Change:** Remove `value="admin@mardisbites.com"` (`line 28`) so credentials are not pre-filled in production HTML, and add `<noscript>` guidance or remove misleading `action=".../dashboard.php"` fallback (`line 25`).

### P2-6 — Standardize `booking_id` Query Param on Payments Link
- **Target File:** `assets/js/owner-operations.js` (line `521`)
- **Change:** Update `href="booking-details.php?id=${encodeURIComponent(b.id)}"` to `href="booking-details.php?booking_id=${encodeURIComponent(b.id)}"` for consistency with all other owner pages.
