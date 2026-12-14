-- ============================================================================
-- 01_schema.sql — Core Relational Schema (15 Tables)
-- ============================================================================

-- 1. Admins
CREATE TABLE IF NOT EXISTS admins (
    id              BIGSERIAL PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    email           VARCHAR(160) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. Packages
CREATE TABLE IF NOT EXISTS packages (
    id              BIGSERIAL PRIMARY KEY,
    name            VARCHAR(120) NOT NULL UNIQUE,
    description     TEXT NOT NULL DEFAULT '',
    inclusions_text TEXT NOT NULL DEFAULT '',
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 3. Package Tiers
CREATE TABLE IF NOT EXISTS package_tiers (
    id              BIGSERIAL PRIMARY KEY,
    package_id      BIGINT NOT NULL REFERENCES packages(id) ON DELETE CASCADE,
    pax_count       INTEGER NOT NULL CHECK (pax_count > 0 AND pax_count <= 2000),
    price           NUMERIC(12,2) NOT NULL CHECK (price >= 0),
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_package_tiers_pkg_pax UNIQUE (package_id, pax_count)
);

-- 4. Add-ons
CREATE TABLE IF NOT EXISTS addons (
    id              BIGSERIAL PRIMARY KEY,
    name            VARCHAR(120) NOT NULL UNIQUE,
    description     TEXT NOT NULL DEFAULT '',
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 5. Add-on Tiers
CREATE TABLE IF NOT EXISTS addon_tiers (
    id              BIGSERIAL PRIMARY KEY,
    addon_id        BIGINT NOT NULL REFERENCES addons(id) ON DELETE CASCADE,
    pax_label       VARCHAR(80) NOT NULL,
    price           NUMERIC(12,2) NOT NULL CHECK (price >= 0),
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_addon_tiers_addon_label UNIQUE (addon_id, pax_label)
);

-- 6. Daily Capacities
CREATE TABLE IF NOT EXISTS daily_capacities (
    calendar_date   DATE PRIMARY KEY,
    max_events      INTEGER NOT NULL DEFAULT 3 CHECK (max_events >= 0),
    note            VARCHAR(255),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 7. Customers
CREATE TABLE IF NOT EXISTS customers (
    id                   BIGSERIAL PRIMARY KEY,
    full_name            VARCHAR(160) NOT NULL CHECK (LENGTH(TRIM(full_name)) > 0),
    phone_raw            VARCHAR(40) NOT NULL CHECK (LENGTH(TRIM(phone_raw)) > 0),
    phone_normalized     VARCHAR(32) NOT NULL UNIQUE CHECK (phone_normalized ~ '^09[0-9]{9}$' OR phone_normalized ~ '^(HIST|IMP)-[A-Za-z0-9-]+$'),
    email                VARCHAR(160) CHECK (email IS NULL OR (LENGTH(TRIM(email)) > 0 AND email ~* '^[^@\s]+@[^@\s]+\.[^@\s]+$')),
    total_bookings_count INTEGER NOT NULL DEFAULT 0 CHECK (total_bookings_count >= 0),
    is_repeat_customer   BOOLEAN NOT NULL DEFAULT FALSE,
    created_at           TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 8. Bookings
CREATE TABLE IF NOT EXISTS bookings (
    id                    BIGSERIAL PRIMARY KEY,
    reference_code        VARCHAR(32) NOT NULL UNIQUE,
    customer_id           BIGINT NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    event_type            VARCHAR(100) NOT NULL CHECK (LENGTH(TRIM(event_type)) > 0),
    event_date            DATE NOT NULL,
    event_time            TIME,
    event_location        TEXT NOT NULL CHECK (LENGTH(TRIM(event_location)) > 0 AND LENGTH(event_location) <= 1000),
    booking_source        VARCHAR(30) NOT NULL DEFAULT 'Web'
                          CHECK (booking_source IN ('Web', 'Web_Standard', 'Web_Custom_Quote', 'Manual_WalkIn_Messenger', 'Admin_Manual', 'Quote_Request', 'Excel_Import')),
    status                VARCHAR(30) NOT NULL DEFAULT 'Pending Review'
                          CHECK (status IN ('Pending Review', 'Quote Sent', 'Awaiting Down Payment', 'Confirmed', 'Completed', 'Cancelled', 'Rejected')),
    special_requests      TEXT CHECK (special_requests IS NULL OR LENGTH(special_requests) <= 2000),
    promo_notes           TEXT CHECK (promo_notes IS NULL OR LENGTH(promo_notes) <= 2000),
    custom_package_label  VARCHAR(150),
    custom_pax_label      VARCHAR(100),
    total_price           NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (total_price >= 0),
    down_payment_verified NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (down_payment_verified >= 0),
    amount_paid_total     NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (amount_paid_total >= 0),
    balance_due           NUMERIC(12,2) GENERATED ALWAYS AS (GREATEST(total_price - amount_paid_total, 0)) STORED,
    is_fully_paid         BOOLEAN NOT NULL DEFAULT FALSE,
    dp_reminder_sent_at   TIMESTAMPTZ,
    created_at            TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at            TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 9. Booking Items
CREATE TABLE IF NOT EXISTS booking_items (
    id              BIGSERIAL PRIMARY KEY,
    booking_id      BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    item_type       VARCHAR(20) NOT NULL CHECK (item_type IN ('Package', 'Addon', 'Custom')),
    package_tier_id BIGINT REFERENCES package_tiers(id) ON DELETE RESTRICT,
    addon_tier_id   BIGINT REFERENCES addon_tiers(id) ON DELETE RESTRICT,
    custom_label    VARCHAR(180),
    quantity        INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0 AND quantity <= 500),
    unit_price      NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (unit_price >= 0),
    line_total      NUMERIC(12,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    CONSTRAINT chk_booking_items_type_ref CHECK (
        (item_type = 'Package' AND package_tier_id IS NOT NULL AND addon_tier_id IS NULL)
        OR (item_type = 'Addon' AND addon_tier_id IS NOT NULL AND package_tier_id IS NULL)
        OR (item_type = 'Custom' AND package_tier_id IS NULL AND addon_tier_id IS NULL)
    )
);

-- 10. Payment Proofs
CREATE TABLE IF NOT EXISTS payment_proofs (
    id                   BIGSERIAL PRIMARY KEY,
    booking_id           BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    payment_stage        VARCHAR(20) NOT NULL CHECK (payment_stage IN ('Down_Payment', 'Full_Balance')),
    amount_claimed       NUMERIC(12,2) NOT NULL CHECK (amount_claimed > 0),
    reference_number     VARCHAR(120),
    file_path            VARCHAR(255) NOT NULL,
    verification_status  VARCHAR(20) NOT NULL DEFAULT 'Pending'
                         CHECK (verification_status IN ('Pending', 'Verified', 'Rejected')),
    verified_amount      NUMERIC(12,2) CHECK (verified_amount IS NULL OR verified_amount >= 0),
    rejection_reason     TEXT,
    verified_by_admin_id BIGINT REFERENCES admins(id) ON DELETE SET NULL,
    verified_at          TIMESTAMPTZ,
    uploaded_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 11. Inventory Items (Consumables)
CREATE TABLE IF NOT EXISTS inventory_items (
    id                BIGSERIAL PRIMARY KEY,
    item_name         VARCHAR(150) NOT NULL UNIQUE,
    category          VARCHAR(80) NOT NULL,
    unit_of_measure   VARCHAR(40) NOT NULL,
    current_stock     NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (current_stock >= 0),
    reorder_threshold NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (reorder_threshold >= 0),
    unit_cost         NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (unit_cost >= 0),
    is_active         BOOLEAN NOT NULL DEFAULT TRUE,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 12. Package/Addon Consumable Mappings
CREATE TABLE IF NOT EXISTS package_consumable_mappings (
    id                BIGSERIAL PRIMARY KEY,
    package_tier_id   BIGINT REFERENCES package_tiers(id) ON DELETE CASCADE,
    addon_tier_id     BIGINT REFERENCES addon_tiers(id) ON DELETE CASCADE,
    inventory_item_id BIGINT NOT NULL REFERENCES inventory_items(id) ON DELETE CASCADE,
    required_quantity NUMERIC(12,2) NOT NULL CHECK (required_quantity > 0),
    CONSTRAINT chk_mapping_tier_xor CHECK (
        (package_tier_id IS NOT NULL AND addon_tier_id IS NULL)
        OR (package_tier_id IS NULL AND addon_tier_id IS NOT NULL)
    )
);

-- 13. Inventory Logs
CREATE TABLE IF NOT EXISTS inventory_logs (
    id                 BIGSERIAL PRIMARY KEY,
    inventory_item_id  BIGINT NOT NULL REFERENCES inventory_items(id) ON DELETE CASCADE,
    change_type        VARCHAR(30) NOT NULL
                       CHECK (change_type IN ('Stock_In', 'Manual_Usage', 'Spoilage_Adjustment', 'Event_Deduction', 'Initial_Import')),
    quantity_change    NUMERIC(12,2) NOT NULL,
    resulting_stock    NUMERIC(12,2) NOT NULL CHECK (resulting_stock >= 0),
    related_booking_id BIGINT REFERENCES bookings(id) ON DELETE SET NULL,
    admin_id           BIGINT REFERENCES admins(id) ON DELETE SET NULL,
    remarks            TEXT CHECK (remarks IS NULL OR LENGTH(remarks) <= 1000),
    created_at         TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 14. Transactions Ledger (1,000,000+ row scale target)
CREATE TABLE IF NOT EXISTS transactions_ledger (
    id                   BIGSERIAL PRIMARY KEY,
    booking_id           BIGINT REFERENCES bookings(id) ON DELETE SET NULL,
    transaction_type     VARCHAR(20) NOT NULL CHECK (transaction_type IN ('Money_In', 'Money_Out')),
    category             VARCHAR(80) NOT NULL,
    description          TEXT NOT NULL CHECK (LENGTH(TRIM(description)) > 0 AND LENGTH(description) <= 1000),
    amount               NUMERIC(12,2) NOT NULL CHECK (amount >= 0),
    transaction_date     DATE NOT NULL,
    recorded_by_admin_id BIGINT REFERENCES admins(id) ON DELETE SET NULL,
    created_at           TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 15. Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id                        BIGSERIAL PRIMARY KEY,
    notification_type         VARCHAR(30) NOT NULL
                              CHECK (notification_type IN ('New_Booking', 'Custom_Quote', 'Quote_Request', 'Receipt_Uploaded', 'Payment_Uploaded', 'Low_Stock_Restock', 'Upcoming_Shortage', 'Event_Stock_Shortage')),
    title                     VARCHAR(160) NOT NULL,
    message                   TEXT NOT NULL CHECK (LENGTH(TRIM(message)) > 0 AND LENGTH(message) <= 2000),
    related_booking_id        BIGINT REFERENCES bookings(id) ON DELETE CASCADE,
    related_inventory_item_id BIGINT REFERENCES inventory_items(id) ON DELETE CASCADE,
    is_read                   BOOLEAN NOT NULL DEFAULT FALSE,
    email_sent                BOOLEAN NOT NULL DEFAULT FALSE,
    created_at                TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 16. Site Settings (Single-row configurable platform defaults)
CREATE TABLE IF NOT EXISTS site_settings (
    id                     SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
    business_name          VARCHAR(160) NOT NULL CHECK (LENGTH(TRIM(business_name)) > 0),
    tagline                VARCHAR(255) NOT NULL DEFAULT '',
    contact_mobile         VARCHAR(40) NOT NULL CHECK (LENGTH(TRIM(contact_mobile)) > 0),
    contact_email          VARCHAR(160) NOT NULL CHECK (LENGTH(TRIM(contact_email)) > 0 AND contact_email ~* '^[^@\s]+@[^@\s]+\.[^@\s]+$'),
    payment_number         VARCHAR(60) NOT NULL CHECK (LENGTH(TRIM(payment_number)) > 0),
    down_payment_rate      NUMERIC(4,2) NOT NULL DEFAULT 0.50 CHECK (down_payment_rate >= 0.10 AND down_payment_rate <= 1.00),
    prep_lead_days         INTEGER NOT NULL DEFAULT 3 CHECK (prep_lead_days >= 0 AND prep_lead_days <= 30),
    stock_alert_min_days   INTEGER NOT NULL DEFAULT 3 CHECK (stock_alert_min_days >= 1 AND stock_alert_min_days <= 14),
    stock_alert_max_days   INTEGER NOT NULL DEFAULT 7 CHECK (stock_alert_max_days >= stock_alert_min_days AND stock_alert_max_days <= 30),
    default_daily_capacity INTEGER NOT NULL DEFAULT 3 CHECK (default_daily_capacity >= 1 AND default_daily_capacity <= 20),
    payment_channels       JSONB NOT NULL DEFAULT '[]'::JSONB,
    updated_by_admin_id    BIGINT REFERENCES admins(id) ON DELETE SET NULL,
    updated_at             TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
