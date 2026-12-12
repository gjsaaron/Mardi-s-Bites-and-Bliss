-- ============================================================================
-- 08_generate_1m.sql — Idempotent 1,000,000-Row Ledger Data Generator (Rubric #1)
-- Generates 1,000 historical customers, 2,000 Completed bookings (2018-2025),
-- and 1,000,000 transactions_ledger rows dated 2018-01-01 through 2025-12-31.
-- ============================================================================

DO $$
DECLARE
    v_existing_count BIGINT;
    v_admin_id       BIGINT;
    v_booking_ids    BIGINT[];
    v_booking_count  INTEGER;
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

    -- 1. Generate 1,000 realistic historical customers (2018-2025)
    INSERT INTO customers (full_name, phone_raw, phone_normalized, email)
    SELECT
        'Historical Client ' || gs,
        '0917' || LPAD(gs::TEXT, 7, '0'),
        'HIST-' || LPAD(gs::TEXT, 7, '0'),
        'hist' || gs || '@example.com'
    FROM generate_series(1, 1000) AS gs
    ON CONFLICT (phone_normalized) DO NOTHING;

    -- 2. Generate 2,000 historical Completed bookings (2018-01-01 to 2025-12-31)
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
        (ARRAY['Birthday', 'Wedding', 'Corporate', 'Baptism', 'Anniversary'])[1 + (gs % 5)],
        DATE '2018-01-01' + ((gs * 1461) % 2921),
        (ARRAY['Makati City', 'BGC Taguig', 'Quezon City', 'Pasig City', 'Alabang Muntinlupa'])[1 + (gs % 5)],
        'Excel_Import',
        'Completed',
        15000.00 + ((gs % 10) * 2500.00),
        5000.00,
        15000.00 + ((gs % 10) * 2500.00),
        TRUE
    FROM generate_series(1, 2000) AS gs
    JOIN customers c ON c.phone_normalized = 'HIST-' || LPAD((1 + ((gs - 1) % 1000))::TEXT, 7, '0')
    ON CONFLICT (reference_code) DO NOTHING;

    SELECT ARRAY_AGG(id ORDER BY id)
      INTO v_booking_ids
      FROM bookings
     WHERE reference_code LIKE 'MBB-HIST-%';

    v_booking_count := COALESCE(array_length(v_booking_ids, 1), 0);
    IF v_booking_count = 0 THEN
        RAISE EXCEPTION 'Failed to load historical booking IDs.';
    END IF;

    -- 3. Generate 1,000,000 transactions_ledger rows (2018-01-01 through 2025-12-31)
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
        CASE WHEN (gs % 10) < 4
            THEN v_booking_ids[1 + ((gs - 1) % v_booking_count)]
            ELSE NULL
        END AS booking_id,
        CASE WHEN (gs % 10) < 4
            THEN 'Money_In'
            ELSE 'Money_Out'
        END AS transaction_type,
        CASE WHEN (gs % 10) < 4
            THEN (ARRAY['Down Payment', 'Final Balance'])[1 + (gs % 2)]
            ELSE (ARRAY[
                'Ingredients',
                'Consumables',
                'Transport',
                'Labor',
                'Utilities',
                'Equipment Maintenance',
                'Customer Refund'
            ])[1 + (gs % 7)]
        END AS category,
        CASE WHEN (gs % 10) < 4
            THEN 'Historical booking payment #' || gs
            ELSE 'Historical operational expense #' || gs
        END AS description,
        ROUND((250 + ((gs * 37) % 18500) + ((gs % 99) * 0.01))::NUMERIC, 2) AS amount,
        DATE '2018-01-01' + ((gs * 73) % 2922) AS transaction_date,
        v_admin_id
    FROM generate_series(1, 1000000) AS gs;

    RAISE NOTICE 'Inserted 1,000,000 historical rows into transactions_ledger.';
END
$$;

VACUUM ANALYZE transactions_ledger;

SELECT COUNT(*) AS total_ledger_rows FROM transactions_ledger;
