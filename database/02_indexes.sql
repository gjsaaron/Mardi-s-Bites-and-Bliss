-- ============================================================================
-- 02_indexes.sql — B-Tree, Composite, Partial, and Expression Indexes
-- ============================================================================

-- Catalog & Tier Lookups
CREATE INDEX IF NOT EXISTS idx_package_tiers_pkg_active
    ON package_tiers (package_id, pax_count)
    WHERE is_active = TRUE;

CREATE INDEX IF NOT EXISTS idx_addon_tiers_addon_active
    ON addon_tiers (addon_id)
    WHERE is_active = TRUE;

-- Customers (Expression & Filter Indexes)
CREATE INDEX IF NOT EXISTS idx_customers_lower_full_name
    ON customers (LOWER(full_name));

CREATE INDEX IF NOT EXISTS idx_customers_lower_email
    ON customers (LOWER(email))
    WHERE email IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_customers_repeat
    ON customers (is_repeat_customer, total_bookings_count DESC);

-- Bookings (Composite & Partial Indexes)
CREATE INDEX IF NOT EXISTS idx_bookings_customer_created
    ON bookings (customer_id, created_at DESC);

CREATE INDEX IF NOT EXISTS idx_bookings_status_event_date
    ON bookings (status, event_date);

CREATE INDEX IF NOT EXISTS idx_bookings_event_date_created
    ON bookings (event_date, created_at DESC);

CREATE INDEX IF NOT EXISTS idx_bookings_confirmed_event_date
    ON bookings (event_date)
    WHERE status = 'Confirmed';

CREATE INDEX IF NOT EXISTS idx_bookings_collectibles
    ON bookings (event_date)
    WHERE status IN ('Confirmed', 'Completed') AND is_fully_paid = FALSE;

CREATE INDEX IF NOT EXISTS idx_bookings_lower_ref
    ON bookings (LOWER(reference_code));

-- Booking Items
CREATE INDEX IF NOT EXISTS idx_booking_items_booking_id
    ON booking_items (booking_id);

CREATE INDEX IF NOT EXISTS idx_booking_items_pkg_tier
    ON booking_items (package_tier_id)
    WHERE package_tier_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_booking_items_addon_tier
    ON booking_items (addon_tier_id)
    WHERE addon_tier_id IS NOT NULL;

-- Payment Proofs
CREATE INDEX IF NOT EXISTS idx_payment_proofs_booking_uploaded
    ON payment_proofs (booking_id, uploaded_at DESC);

CREATE INDEX IF NOT EXISTS idx_payment_proofs_pending
    ON payment_proofs (uploaded_at DESC)
    WHERE verification_status = 'Pending';

-- Inventory & Mappings
CREATE INDEX IF NOT EXISTS idx_inventory_lower_item_name
    ON inventory_items (LOWER(item_name));

CREATE INDEX IF NOT EXISTS idx_inventory_category_active
    ON inventory_items (category, is_active);

CREATE INDEX IF NOT EXISTS idx_inventory_low_stock
    ON inventory_items (id)
    WHERE is_active = TRUE AND current_stock <= reorder_threshold;

CREATE UNIQUE INDEX IF NOT EXISTS uq_mapping_pkg_tier_item
    ON package_consumable_mappings (package_tier_id, inventory_item_id)
    WHERE package_tier_id IS NOT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_mapping_addon_tier_item
    ON package_consumable_mappings (addon_tier_id, inventory_item_id)
    WHERE addon_tier_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_inventory_logs_item_created
    ON inventory_logs (inventory_item_id, created_at DESC);

-- Transactions Ledger (1,000,000+ Row Scale Indexes)
CREATE INDEX IF NOT EXISTS idx_ledger_date_type
    ON transactions_ledger (transaction_date DESC, transaction_type);

CREATE INDEX IF NOT EXISTS idx_ledger_type_category_date
    ON transactions_ledger (transaction_type, category, transaction_date DESC);

CREATE INDEX IF NOT EXISTS idx_ledger_date_id_desc
    ON transactions_ledger (transaction_date DESC, id DESC);

CREATE INDEX IF NOT EXISTS idx_ledger_booking_id
    ON transactions_ledger (booking_id)
    WHERE booking_id IS NOT NULL;

-- Notifications
CREATE INDEX IF NOT EXISTS idx_notifications_unread_created
    ON notifications (is_read, created_at DESC);

DROP INDEX IF EXISTS idx_notifications_unread_low_stock;
CREATE UNIQUE INDEX idx_notifications_unread_low_stock
    ON notifications (related_inventory_item_id)
    WHERE notification_type = 'Low_Stock_Restock' AND is_read = FALSE;


CREATE INDEX IF NOT EXISTS idx_notifications_unsent_email
    ON notifications (created_at ASC)
    WHERE email_sent = FALSE;


-- Slice 5: 1M+ Row Covering & Composite Ledger Indexes
CREATE INDEX IF NOT EXISTS idx_ledger_date_type_amount
    ON transactions_ledger (transaction_date, transaction_type) INCLUDE (amount);

CREATE INDEX IF NOT EXISTS idx_ledger_type_date_id_desc
    ON transactions_ledger (transaction_type, transaction_date DESC, id DESC);

CREATE INDEX IF NOT EXISTS idx_ledger_category_date_desc
    ON transactions_ledger (category, transaction_date DESC);
