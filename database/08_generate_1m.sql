-- ============================================================================
-- 08_generate_1m.sql — Idempotent 1,000,000-Row Ledger Data Generator (Rubric #1)
--
-- Generates:
--   * 1,000 historical customers
--   * 2,000 Completed Excel_Import bookings spread evenly across 2018-2025,
--     covering all 25 (event_type, event_location) pairs evenly
--   * 1,000,000 transactions_ledger rows dated 2018-01-01 through 2025-12-31:
--       Part A —   4,000 booking-linked Money_In rows (Down Payment + Final Balance
--                  per historical booking; reconciles 100% with bookings.total_price)
--       Part B — 996,000 unlinked operational rows (60% Money_In / 40% Money_Out,
--                  realistic ~40% net margin, no unlinked Customer Refund rows)
--
-- Idempotent: skips generation when transactions_ledger already has >= 1,000,000 rows.
-- ============================================================================

DO $$
DECLARE
    v_existing_count BIGINT;
    v_admin_id       BIGINT;
    v_hist_bookings  INTEGER;
    v_linked_rows    BIGINT;
    v_bulk_rows      BIGINT;
BEGIN
    SELECT COUNT(*) INTO v_existing_count FROM transactions_ledger;
    IF v_existing_count >= 1000000 THEN
        RAISE NOTICE 'transactions_ledger already has % rows (>= 1,000,000). Skipping generation.', v_existing_count;
        RETURN;
    END IF;

    SELECT id INTO v_admin_id FROM admins ORDER BY id ASC LIMIT 1;
    IF v_admin_id IS NULL THEN
        RAISE EXCEPTION 'No admin found in admins table. Run 07_seed_catalog.sql first.';
    END IF;

    -- ------------------------------------------------------------------------
    -- 1. 1,000 historical customers
    -- ------------------------------------------------------------------------
    INSERT INTO customers (full_name, phone_raw, phone_normalized, email)
    SELECT
        'Historical Client ' || gs,
        '0917' || LPAD(gs::TEXT, 7, '0'),
        'HIST-' || LPAD(gs::TEXT, 7, '0'),
        'hist' || gs || '@example.com'
    FROM generate_series(1, 1000) AS gs
    ON CONFLICT (phone_normalized) DO NOTHING;

    -- ------------------------------------------------------------------------
    -- 2. 2,000 historical Completed bookings
    --    * event_date spread evenly from 2018-01-01 (gs=1) to 2025-12-31 (gs=2000)
    --    * event_type and event_location decoupled -> all 25 pairs appear 80x each
    --    * fully paid, with a 50% verified down payment
    -- ------------------------------------------------------------------------
    INSERT INTO bookings (
        reference_code,
        customer_id,
        event_type,
        event_date,
        event_location,
        booking_source,
        status,
        total_price,
        down_payment_verified,
        amount_paid_total,
        is_fully_paid
    )
    SELECT
        'MBB-HIST-' || LPAD(gs::TEXT, 5, '0'),
        c.id,
        (ARRAY['Birthday', 'Wedding', 'Corporate', 'Baptism', 'Anniversary'])[1 + ((gs - 1) % 5)],
        DATE '2018-01-01' + (((gs - 1) * 2921) / 1999),
        (ARRAY['Makati City', 'BGC Taguig', 'Quezon City', 'Pasig City', 'Alabang Muntinlupa'])[1 + (((gs - 1) / 5) % 5)],
        'Excel_Import',
        'Completed',
        15000.00 + ((gs % 10) * 2500.00),
        ROUND((15000.00 + ((gs % 10) * 2500.00)) * 0.50, 2),
        15000.00 + ((gs % 10) * 2500.00),
        TRUE
    FROM generate_series(1, 2000) AS gs
    JOIN customers c ON c.phone_normalized = 'HIST-' || LPAD((1 + ((gs - 1) % 1000))::TEXT, 7, '0')
    ON CONFLICT (reference_code) DO NOTHING;

    SELECT COUNT(*) INTO v_hist_bookings FROM bookings WHERE reference_code LIKE 'MBB-HIST-%';
    IF v_hist_bookings = 0 THEN
        RAISE EXCEPTION 'Failed to load historical bookings.';
    END IF;

    -- ------------------------------------------------------------------------
    -- 3A. Booking-linked ledger rows (exactly 2 Money_In rows per historical booking)
    --     Down Payment  = down_payment_verified, 14 days before the event (floored at 2018-01-01)
    --     Final Balance = total_price - down_payment_verified, on the event date
    -- ------------------------------------------------------------------------
    INSERT INTO transactions_ledger (
        booking_id,
        transaction_type,
        category,
        description,
        amount,
        transaction_date,
        recorded_by_admin_id
    )
    SELECT
        b.id,
        'Money_In',
        'Down Payment',
        'Down payment for historical booking ' || b.reference_code,
        b.down_payment_verified,
        GREATEST(DATE '2018-01-01', b.event_date - 14),
        v_admin_id
    FROM bookings b
    WHERE b.reference_code LIKE 'MBB-HIST-%'
    UNION ALL
    SELECT
        b.id,
        'Money_In',
        'Final Balance',
        'Final balance for historical booking ' || b.reference_code,
        b.total_price - b.down_payment_verified,
        b.event_date,
        v_admin_id
    FROM bookings b
    WHERE b.reference_code LIKE 'MBB-HIST-%';

    GET DIAGNOSTICS v_linked_rows = ROW_COUNT;

    -- ------------------------------------------------------------------------
    -- 3B. Unlinked bulk operational rows (fills the ledger to exactly 1,000,000)
    --     60% Money_In  (PHP 500 - 4,500) : Down Payment / Final Balance
    --     40% Money_Out (PHP 400 - 4,200) : operating expense categories
    -- ------------------------------------------------------------------------
    INSERT INTO transactions_ledger (
        booking_id,
        transaction_type,
        category,
        description,
        amount,
        transaction_date,
        recorded_by_admin_id
    )
    SELECT
        NULL,
        CASE WHEN (gs % 5) < 3 THEN 'Money_In' ELSE 'Money_Out' END,
        CASE WHEN (gs % 5) < 3
            THEN (ARRAY['Down Payment', 'Final Balance'])[1 + (gs % 2)]
            ELSE (ARRAY[
                'Ingredients',
                'Consumables',
                'Transport',
                'Labor',
                'Utilities',
                'Equipment Maintenance'
            ])[1 + (gs % 6)]
        END,
        CASE WHEN (gs % 5) < 3
            THEN 'Historical catering payment #' || gs
            ELSE 'Historical operational expense #' || gs
        END,
        CASE WHEN (gs % 5) < 3
            THEN ROUND((500 + ((gs * 37) % 4000) + ((gs % 100) * 0.01))::NUMERIC, 2)
            ELSE ROUND((400 + ((gs * 53) % 3800) + ((gs % 100) * 0.01))::NUMERIC, 2)
        END,
        DATE '2018-01-01' + (((gs * 73) % 2922)::INTEGER),
        v_admin_id
    FROM generate_series(1, 1000000 - v_linked_rows - v_existing_count) AS gs;

    GET DIAGNOSTICS v_bulk_rows = ROW_COUNT;

    RAISE NOTICE 'Inserted % booking-linked + % bulk rows into transactions_ledger.', v_linked_rows, v_bulk_rows;
END
$$;

VACUUM ANALYZE transactions_ledger, bookings, customers;

SELECT COUNT(*) AS total_ledger_rows FROM transactions_ledger;
