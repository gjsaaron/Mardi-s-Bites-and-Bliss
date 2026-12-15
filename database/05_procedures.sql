-- ============================================================================
-- 05_procedures.sql — Write Stored Procedures (Rubric #4)
-- No COMMIT/ROLLBACK inside procedure bodies; rely on atomic CALL semantics.
-- ============================================================================

-- Helper: Generate next unique MBB-YYYY-NNNN reference code
CREATE OR REPLACE FUNCTION fn_next_booking_reference_code(p_year INTEGER)
RETURNS VARCHAR(32)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_prefix TEXT;
    v_seq    INTEGER;
BEGIN
    v_prefix := 'MBB-' || p_year::TEXT || '-';
    PERFORM pg_advisory_xact_lock(hashtext('booking_ref:' || v_prefix));

    SELECT COALESCE(
        MAX((regexp_match(reference_code, '^MBB-' || p_year::TEXT || '-([0-9]+)$'))[1]::INTEGER),
        0
    ) + 1
      INTO v_seq
      FROM bookings
     WHERE reference_code LIKE v_prefix || '%';

    RETURN v_prefix || LPAD(v_seq::TEXT, 4, '0');
END;
$$;


-- 1. Create Standard Guest Booking
CREATE OR REPLACE PROCEDURE sp_create_standard_booking(
    p_full_name         TEXT,
    p_phone_raw         TEXT,
    p_phone_normalized  TEXT,
    p_email             TEXT,
    p_event_type        TEXT,
    p_event_date        DATE,
    p_event_time        TIME,
    p_event_location    TEXT,
    p_items_json        JSONB,
    p_special_requests  TEXT,
    p_receipt_file_path TEXT,
    p_receipt_ref       TEXT,
    p_amount_claimed    NUMERIC,
    INOUT o_booking_id     BIGINT DEFAULT NULL,
    INOUT o_reference_code TEXT DEFAULT NULL,
    INOUT o_total_price    NUMERIC DEFAULT NULL,
    INOUT o_status         TEXT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_max_events      INTEGER;
    v_confirmed_count INTEGER;
    v_prep_lead_days  INTEGER;
    v_default_cap     INTEGER;
    v_earliest_date   DATE;
    v_customer_id     BIGINT;
    v_booking_id      BIGINT;
    v_ref_code        VARCHAR(32);
    v_total_price     NUMERIC(12,2) := 0;
    v_item            JSONB;
    v_item_type       TEXT;
    v_tier_id         BIGINT;
    v_qty             INTEGER;
    v_unit_price      NUMERIC(12,2);
    v_clean_email     TEXT;
    v_clean_phone     TEXT;
BEGIN
    v_clean_phone := regexp_replace(TRIM(COALESCE(p_phone_normalized, '')), '\D+', '', 'g');
    IF v_clean_phone ~ '^639[0-9]{9}$' THEN
        v_clean_phone := '0' || substr(v_clean_phone, 3);
    END IF;
    v_clean_email := NULLIF(LOWER(TRIM(COALESCE(p_email, ''))), '');

    SELECT COALESCE(ss.prep_lead_days, 3), COALESCE(ss.default_daily_capacity, 3)
      INTO v_prep_lead_days, v_default_cap
      FROM site_settings ss
     WHERE ss.id = 1;
    v_prep_lead_days := COALESCE(v_prep_lead_days, 3);
    v_default_cap    := COALESCE(v_default_cap, 3);
    v_earliest_date  := (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')::DATE
                        + CASE WHEN v_prep_lead_days > 0 THEN (v_prep_lead_days + 1) ELSE 0 END;

    IF TRIM(COALESCE(p_full_name, '')) = '' THEN
        RAISE EXCEPTION 'Full name is required.';
    END IF;
    IF v_clean_phone !~ '^09[0-9]{9}$' THEN
        RAISE EXCEPTION 'Phone number must be a valid 11-digit Philippine mobile number starting with 09 (or +639).';
    END IF;
    IF p_event_date IS NULL THEN
        RAISE EXCEPTION 'Event date is required.';
    END IF;
    IF p_event_date < v_earliest_date THEN
        RAISE EXCEPTION 'Bookings require at least % days advance prep notice. Earliest available date is %.',
            v_prep_lead_days, v_earliest_date;
    END IF;
    IF TRIM(COALESCE(p_event_type, '')) = '' THEN
        RAISE EXCEPTION 'Event type is required.';
    END IF;
    IF TRIM(COALESCE(p_event_location, '')) = '' THEN
        RAISE EXCEPTION 'Event location is required.';
    END IF;
    IF p_items_json IS NULL OR jsonb_typeof(p_items_json) <> 'array' OR jsonb_array_length(p_items_json) = 0 THEN
        RAISE EXCEPTION 'At least one package or add-on item is required.';
    END IF;

    -- Check date availability with advisory lock
    PERFORM pg_advisory_xact_lock(hashtext('booking_date:' || p_event_date::TEXT));

    SELECT dc.max_events
      INTO v_max_events
      FROM daily_capacities dc
     WHERE dc.calendar_date = p_event_date;

    IF v_max_events IS NULL THEN
        v_max_events := v_default_cap;
    END IF;

    IF v_max_events = 0 THEN
        RAISE EXCEPTION 'Selected event date % is blocked and unavailable.', p_event_date;
    END IF;

    SELECT COUNT(*)::INTEGER
      INTO v_confirmed_count
      FROM bookings b
     WHERE b.event_date = p_event_date
       AND b.status IN ('Confirmed', 'Completed');

    IF v_confirmed_count >= v_max_events THEN
        RAISE EXCEPTION 'Selected event date % is already fully booked.', p_event_date;
    END IF;

    -- Validate all items and compute total strictly server-side
    FOR v_item IN SELECT * FROM jsonb_array_elements(p_items_json)
    LOOP
        v_item_type := COALESCE(v_item->>'item_type', '');
        v_qty := COALESCE((v_item->>'quantity')::INTEGER, 0);

        IF v_qty <= 0 OR v_qty > 500 THEN
            RAISE EXCEPTION 'Item quantity must be between 1 and 500.';
        END IF;

        IF v_item_type IN ('Package', 'Package_Tier') THEN
            v_tier_id := NULLIF(v_item->>'package_tier_id', '')::BIGINT;
            IF v_tier_id IS NULL THEN
                RAISE EXCEPTION 'package_tier_id is required for Package items.';
            END IF;

            SELECT pt.price
              INTO v_unit_price
              FROM package_tiers pt
              JOIN packages p ON p.id = pt.package_id
             WHERE pt.id = v_tier_id
               AND pt.is_active = TRUE
               AND p.is_active = TRUE;

            IF v_unit_price IS NULL THEN
                RAISE EXCEPTION 'Selected package tier (%) is invalid or inactive.', v_tier_id;
            END IF;

            v_total_price := v_total_price + (v_unit_price * v_qty);

        ELSIF v_item_type IN ('Addon', 'Addon_Tier') THEN
            v_tier_id := NULLIF(v_item->>'addon_tier_id', '')::BIGINT;
            IF v_tier_id IS NULL THEN
                RAISE EXCEPTION 'addon_tier_id is required for Addon items.';
            END IF;

            SELECT at.price
              INTO v_unit_price
              FROM addon_tiers at
              JOIN addons a ON a.id = at.addon_id
             WHERE at.id = v_tier_id
               AND at.is_active = TRUE
               AND a.is_active = TRUE;

            IF v_unit_price IS NULL THEN
                RAISE EXCEPTION 'Selected add-on tier (%) is invalid or inactive.', v_tier_id;
            END IF;

            v_total_price := v_total_price + (v_unit_price * v_qty);
        ELSE
            RAISE EXCEPTION 'Invalid item_type: %.', v_item_type;
        END IF;
    END LOOP;

    -- Auto-link or insert customer (phone_normalized first, then LOWER(email))
    SELECT c.id
      INTO v_customer_id
      FROM customers c
     WHERE c.phone_normalized = v_clean_phone
     LIMIT 1;

    IF v_customer_id IS NULL AND v_clean_email IS NOT NULL THEN
        SELECT c.id
          INTO v_customer_id
          FROM customers c
         WHERE c.email IS NOT NULL
           AND LOWER(c.email) = v_clean_email
         LIMIT 1;
    END IF;

    IF v_customer_id IS NULL THEN
        INSERT INTO customers (full_name, phone_raw, phone_normalized, email)
        VALUES (TRIM(p_full_name), TRIM(COALESCE(p_phone_raw, v_clean_phone)), v_clean_phone, v_clean_email)
        RETURNING id INTO v_customer_id;
    ELSE
        UPDATE customers
           SET full_name = TRIM(p_full_name),
               email     = COALESCE(v_clean_email, email)
         WHERE id = v_customer_id;
    END IF;

    v_ref_code := fn_next_booking_reference_code(EXTRACT(YEAR FROM CURRENT_DATE)::INTEGER);

    INSERT INTO bookings (
        reference_code,
        customer_id,
        event_type,
        event_date,
        event_time,
        event_location,
        booking_source,
        status,
        special_requests,
        total_price
    )
    VALUES (
        v_ref_code,
        v_customer_id,
        TRIM(p_event_type),
        p_event_date,
        p_event_time,
        TRIM(p_event_location),
        'Web_Standard',
        'Pending Review',
        NULLIF(TRIM(COALESCE(p_special_requests, '')), ''),
        v_total_price
    )
    RETURNING id INTO v_booking_id;

    -- Insert line items
    FOR v_item IN SELECT * FROM jsonb_array_elements(p_items_json)
    LOOP
        v_item_type := COALESCE(v_item->>'item_type', '');
        v_qty := (v_item->>'quantity')::INTEGER;

        IF v_item_type IN ('Package', 'Package_Tier') THEN
            v_tier_id := (v_item->>'package_tier_id')::BIGINT;
            SELECT pt.price INTO v_unit_price FROM package_tiers pt WHERE pt.id = v_tier_id;

            INSERT INTO booking_items (booking_id, item_type, package_tier_id, quantity, unit_price)
            VALUES (v_booking_id, 'Package', v_tier_id, v_qty, v_unit_price);
        ELSE
            v_tier_id := (v_item->>'addon_tier_id')::BIGINT;
            SELECT at.price INTO v_unit_price FROM addon_tiers at WHERE at.id = v_tier_id;

            INSERT INTO booking_items (booking_id, item_type, addon_tier_id, quantity, unit_price)
            VALUES (v_booking_id, 'Addon', v_tier_id, v_qty, v_unit_price);
        END IF;
    END LOOP;

    -- Notification for new booking
    INSERT INTO notifications (notification_type, title, message, related_booking_id)
    VALUES (
        'New_Booking',
        'New Booking Inquiry: ' || v_ref_code,
        TRIM(p_full_name) || ' requested ' || TRIM(p_event_type) || ' on ' || p_event_date::TEXT || '.',
        v_booking_id
    );

    -- Optional initial down-payment receipt
    IF NULLIF(TRIM(COALESCE(p_receipt_file_path, '')), '') IS NOT NULL THEN
        IF p_amount_claimed IS NULL OR p_amount_claimed <= 0 THEN
            RAISE EXCEPTION 'Amount claimed must be greater than zero when uploading a receipt.';
        END IF;

        INSERT INTO payment_proofs (
            booking_id,
            payment_stage,
            amount_claimed,
            reference_number,
            file_path,
            verification_status
        )
        VALUES (
            v_booking_id,
            'Down_Payment',
            p_amount_claimed,
            NULLIF(TRIM(COALESCE(p_receipt_ref, '')), ''),
            TRIM(p_receipt_file_path),
            'Pending'
        );

        INSERT INTO notifications (notification_type, title, message, related_booking_id)
        VALUES (
            'Receipt_Uploaded',
            'Payment Receipt Uploaded: ' || v_ref_code,
            'Down payment receipt (PHP ' || TRIM(TO_CHAR(p_amount_claimed, 'FM999,999,990.00')) || ') awaiting verification.',
            v_booking_id
        );
    END IF;

    o_booking_id     := v_booking_id;
    o_reference_code := v_ref_code;
    o_total_price    := v_total_price;
    o_status         := 'Pending Review';
END;
$$;


-- 2. Create Custom Quote Request
CREATE OR REPLACE PROCEDURE sp_create_custom_quote(
    p_full_name            TEXT,
    p_phone_raw            TEXT,
    p_phone_normalized     TEXT,
    p_email                TEXT,
    p_event_type           TEXT,
    p_event_date           DATE,
    p_event_time           TIME,
    p_event_location       TEXT,
    p_custom_package_label TEXT,
    p_custom_pax_label     TEXT,
    p_special_requests     TEXT,
    INOUT o_booking_id     BIGINT DEFAULT NULL,
    INOUT o_reference_code TEXT DEFAULT NULL,
    INOUT o_status         TEXT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_max_events      INTEGER;
    v_confirmed_count INTEGER;
    v_prep_lead_days  INTEGER;
    v_default_cap     INTEGER;
    v_earliest_date   DATE;
    v_customer_id     BIGINT;
    v_booking_id      BIGINT;
    v_ref_code        VARCHAR(32);
    v_clean_email     TEXT;
    v_clean_phone     TEXT;
    v_custom_label    TEXT;
BEGIN
    v_clean_phone := regexp_replace(TRIM(COALESCE(p_phone_normalized, '')), '\D+', '', 'g');
    IF v_clean_phone ~ '^639[0-9]{9}$' THEN
        v_clean_phone := '0' || substr(v_clean_phone, 3);
    END IF;
    v_clean_email := NULLIF(LOWER(TRIM(COALESCE(p_email, ''))), '');

    SELECT COALESCE(ss.prep_lead_days, 3), COALESCE(ss.default_daily_capacity, 3)
      INTO v_prep_lead_days, v_default_cap
      FROM site_settings ss
     WHERE ss.id = 1;
    v_prep_lead_days := COALESCE(v_prep_lead_days, 3);
    v_default_cap    := COALESCE(v_default_cap, 3);
    v_earliest_date  := (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')::DATE
                        + CASE WHEN v_prep_lead_days > 0 THEN (v_prep_lead_days + 1) ELSE 0 END;

    IF TRIM(COALESCE(p_full_name, '')) = '' THEN
        RAISE EXCEPTION 'Full name is required.';
    END IF;
    IF v_clean_phone !~ '^09[0-9]{9}$' THEN
        RAISE EXCEPTION 'Phone number must be a valid 11-digit Philippine mobile number starting with 09 (or +639).';
    END IF;
    IF p_event_date IS NULL THEN
        RAISE EXCEPTION 'Event date is required.';
    END IF;
    IF p_event_date < v_earliest_date THEN
        RAISE EXCEPTION 'Custom quotes require at least % days advance prep notice. Earliest available date is %.',
            v_prep_lead_days, v_earliest_date;
    END IF;
    IF TRIM(COALESCE(p_event_type, '')) = '' THEN
        RAISE EXCEPTION 'Event type is required.';
    END IF;
    IF TRIM(COALESCE(p_event_location, '')) = '' THEN
        RAISE EXCEPTION 'Event location is required.';
    END IF;
    IF TRIM(COALESCE(p_custom_package_label, '')) = '' THEN
        RAISE EXCEPTION 'Custom package description is required.';
    END IF;
    IF TRIM(COALESCE(p_custom_pax_label, '')) = '' THEN
        RAISE EXCEPTION 'Estimated pax count/range is required.';
    END IF;

    -- Check date availability with advisory lock
    PERFORM pg_advisory_xact_lock(hashtext('booking_date:' || p_event_date::TEXT));

    SELECT dc.max_events
      INTO v_max_events
      FROM daily_capacities dc
     WHERE dc.calendar_date = p_event_date;

    IF v_max_events IS NULL THEN
        v_max_events := v_default_cap;
    END IF;

    IF v_max_events = 0 THEN
        RAISE EXCEPTION 'Selected event date % is blocked and unavailable.', p_event_date;
    END IF;

    SELECT COUNT(*)::INTEGER
      INTO v_confirmed_count
      FROM bookings b
     WHERE b.event_date = p_event_date
       AND b.status IN ('Confirmed', 'Completed');

    IF v_confirmed_count >= v_max_events THEN
        RAISE EXCEPTION 'Selected event date % is already fully booked.', p_event_date;
    END IF;

    -- Auto-link or insert customer
    SELECT c.id
      INTO v_customer_id
      FROM customers c
     WHERE c.phone_normalized = v_clean_phone
     LIMIT 1;

    IF v_customer_id IS NULL AND v_clean_email IS NOT NULL THEN
        SELECT c.id
          INTO v_customer_id
          FROM customers c
         WHERE c.email IS NOT NULL
           AND LOWER(c.email) = v_clean_email
         LIMIT 1;
    END IF;

    IF v_customer_id IS NULL THEN
        INSERT INTO customers (full_name, phone_raw, phone_normalized, email)
        VALUES (TRIM(p_full_name), TRIM(COALESCE(p_phone_raw, v_clean_phone)), v_clean_phone, v_clean_email)
        RETURNING id INTO v_customer_id;
    ELSE
        UPDATE customers
           SET full_name = TRIM(p_full_name),
               email     = COALESCE(v_clean_email, email)
         WHERE id = v_customer_id;
    END IF;

    v_ref_code := fn_next_booking_reference_code(EXTRACT(YEAR FROM CURRENT_DATE)::INTEGER);

    INSERT INTO bookings (
        reference_code,
        customer_id,
        event_type,
        event_date,
        event_time,
        event_location,
        booking_source,
        status,
        special_requests,
        custom_package_label,
        custom_pax_label,
        total_price
    )
    VALUES (
        v_ref_code,
        v_customer_id,
        TRIM(p_event_type),
        p_event_date,
        p_event_time,
        TRIM(p_event_location),
        'Web_Custom_Quote',
        'Pending Review',
        NULLIF(TRIM(COALESCE(p_special_requests, '')), ''),
        TRIM(p_custom_package_label),
        TRIM(p_custom_pax_label),
        0
    )
    RETURNING id INTO v_booking_id;

    v_custom_label := LEFT(TRIM(p_custom_package_label) || ' (' || TRIM(p_custom_pax_label) || ')', 180);

    INSERT INTO booking_items (booking_id, item_type, custom_label, quantity, unit_price)
    VALUES (v_booking_id, 'Custom', v_custom_label, 1, 0);

    INSERT INTO notifications (notification_type, title, message, related_booking_id)
    VALUES (
        'Custom_Quote',
        'New Custom Quote Request: ' || v_ref_code,
        TRIM(p_full_name) || ' requested a custom quote (' || v_custom_label || ') for ' || p_event_date::TEXT || '.',
        v_booking_id
    );

    o_booking_id     := v_booking_id;
    o_reference_code := v_ref_code;
    o_status         := 'Pending Review';
END;
$$;


-- 3. Upload Payment Proof via Reference Tracker
CREATE OR REPLACE PROCEDURE sp_upload_payment_proof(
    p_reference_code        TEXT,
    p_contact               TEXT,
    p_payment_stage         TEXT,
    p_amount_claimed        NUMERIC,
    p_reference_number      TEXT,
    p_file_path             TEXT,
    INOUT o_proof_id            BIGINT DEFAULT NULL,
    INOUT o_verification_status TEXT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_ref          TEXT;
    v_email_norm   TEXT;
    v_phone_digits TEXT;
    v_phone_norm   TEXT;
    v_booking_id   BIGINT;
    v_booking_ref  VARCHAR(32);
    v_status       VARCHAR(30);
    v_is_fully_paid BOOLEAN;
    v_balance_due  NUMERIC(12,2);
    v_pending_cnt  INTEGER;
    v_rejected_cnt INTEGER;
    v_proof_id     BIGINT;
BEGIN
    v_ref := LOWER(TRIM(COALESCE(p_reference_code, '')));
    v_email_norm := LOWER(TRIM(COALESCE(p_contact, '')));

    IF v_ref = '' OR v_email_norm = '' THEN
        RAISE EXCEPTION 'Reference code and contact details are required.';
    END IF;
    IF p_payment_stage NOT IN ('Down_Payment', 'Full_Balance') THEN
        RAISE EXCEPTION 'Invalid payment stage.';
    END IF;
    IF p_amount_claimed IS NULL OR p_amount_claimed <= 0 THEN
        RAISE EXCEPTION 'Amount claimed must be greater than zero.';
    END IF;
    IF TRIM(COALESCE(p_file_path, '')) = '' THEN
        RAISE EXCEPTION 'Receipt file path is required.';
    END IF;

    v_phone_digits := regexp_replace(COALESCE(p_contact, ''), '\D+', '', 'g');
    IF v_phone_digits ~ '^639[0-9]{9}$' THEN
        v_phone_norm := '0' || substr(v_phone_digits, 3);
    ELSE
        v_phone_norm := v_phone_digits;
    END IF;

    SELECT b.id, b.reference_code, b.status, b.is_fully_paid, b.balance_due
      INTO v_booking_id, v_booking_ref, v_status, v_is_fully_paid, v_balance_due
      FROM bookings b
      JOIN customers c ON c.id = b.customer_id
     WHERE LOWER(b.reference_code) = v_ref
       AND (
           (v_phone_norm <> '' AND c.phone_normalized = v_phone_norm)
           OR (c.email IS NOT NULL AND LOWER(c.email) = v_email_norm)
       )
     LIMIT 1;

    IF v_booking_id IS NULL THEN
        RAISE EXCEPTION 'Booking not found or contact does not match.';
    END IF;

    IF v_status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
        RAISE EXCEPTION 'Payment receipts can only be uploaded after your booking is approved.';
    END IF;

    IF v_is_fully_paid IS TRUE OR COALESCE(v_balance_due, 0) <= 0 THEN
        RAISE EXCEPTION 'This booking is already fully paid. No further payment uploads are needed.';
    END IF;

    SELECT COUNT(*)::INTEGER
      INTO v_pending_cnt
      FROM payment_proofs
     WHERE booking_id = v_booking_id
       AND verification_status = 'Pending';

    IF v_pending_cnt > 0 THEN
        RAISE EXCEPTION 'A payment proof is already pending admin verification for this booking.';
    END IF;

    SELECT COUNT(*)::INTEGER
      INTO v_rejected_cnt
      FROM payment_proofs
     WHERE booking_id = v_booking_id
       AND verification_status = 'Rejected';

    IF v_rejected_cnt >= 3 THEN
        RAISE EXCEPTION 'Maximum payment receipt re-upload attempts reached for this booking. Please contact us directly for assistance.';
    END IF;

    INSERT INTO payment_proofs (
        booking_id,
        payment_stage,
        amount_claimed,
        reference_number,
        file_path,
        verification_status
    )
    VALUES (
        v_booking_id,
        p_payment_stage,
        p_amount_claimed,
        NULLIF(TRIM(COALESCE(p_reference_number, '')), ''),
        TRIM(p_file_path),
        'Pending'
    )
    RETURNING id INTO v_proof_id;

    INSERT INTO notifications (notification_type, title, message, related_booking_id)
    VALUES (
        'Receipt_Uploaded',
        'Payment Receipt Uploaded: ' || v_booking_ref,
        p_payment_stage || ' receipt (PHP ' || TRIM(TO_CHAR(p_amount_claimed, 'FM999,999,990.00')) || ') awaiting verification.',
        v_booking_id
    );

    o_proof_id            := v_proof_id;
    o_verification_status := 'Pending';
END;
$$;


-- ============================================================================
-- Slice 3: Admin Write Procedures (mardis_admin_role ONLY)
-- ============================================================================

-- 4. Set or Override Daily Event Capacity
CREATE OR REPLACE PROCEDURE sp_set_daily_capacity(
    p_calendar_date DATE,
    p_max_events    INTEGER,
    p_note          TEXT,
    p_admin_id      BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_confirmed_count INTEGER;
BEGIN
    IF p_calendar_date IS NULL THEN
        RAISE EXCEPTION 'Calendar date is required.';
    END IF;
    IF p_max_events IS NULL OR p_max_events < 0 THEN
        RAISE EXCEPTION 'Max events must be 0 or greater.';
    END IF;

    PERFORM pg_advisory_xact_lock(hashtext('booking_date:' || p_calendar_date::TEXT));

    SELECT COUNT(*)::INTEGER
      INTO v_confirmed_count
      FROM bookings b
     WHERE b.event_date = p_calendar_date
       AND b.status IN ('Confirmed', 'Completed');

    IF p_max_events < v_confirmed_count THEN
        RAISE EXCEPTION 'Cannot lower capacity to %; % already has % confirmed/completed booking(s).',
            p_max_events, p_calendar_date, v_confirmed_count;
    END IF;

    INSERT INTO daily_capacities (calendar_date, max_events, note)
    VALUES (p_calendar_date, p_max_events, NULLIF(TRIM(COALESCE(p_note, '')), ''))
    ON CONFLICT (calendar_date) DO UPDATE
    SET max_events = EXCLUDED.max_events,
        note       = EXCLUDED.note;
END;
$$;


-- 5. Create Manual Walk-in / Messenger Booking
CREATE OR REPLACE PROCEDURE sp_create_manual_booking(
    p_full_name             TEXT,
    p_phone_raw             TEXT,
    p_phone_normalized      TEXT,
    p_email                 TEXT,
    p_event_type            TEXT,
    p_event_date            DATE,
    p_event_time            TIME,
    p_event_location        TEXT,
    p_items_json            JSONB,
    p_special_requests      TEXT,
    p_promo_notes           TEXT,
    p_total_price           NUMERIC,
    p_down_payment_verified NUMERIC,
    p_status                TEXT,
    p_admin_id              BIGINT,
    INOUT o_booking_id      BIGINT DEFAULT NULL,
    INOUT o_reference_code  TEXT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_customer_id     BIGINT;
    v_booking_id      BIGINT;
    v_ref_code        VARCHAR(32);
    v_clean_email     TEXT;
    v_clean_phone     TEXT;
    v_total_price     NUMERIC(12,2);
    v_dp_verified     NUMERIC(12,2);
    v_is_fully_paid   BOOLEAN;
    v_status          VARCHAR(30);
    v_item            JSONB;
    v_item_type       TEXT;
    v_tier_id         BIGINT;
    v_qty             INTEGER;
    v_unit_price      NUMERIC(12,2);
    v_custom_label    TEXT;
BEGIN
    v_clean_phone := regexp_replace(TRIM(COALESCE(p_phone_normalized, '')), '\D+', '', 'g');
    IF v_clean_phone ~ '^639[0-9]{9}$' THEN
        v_clean_phone := '0' || substr(v_clean_phone, 3);
    END IF;
    v_clean_email := NULLIF(LOWER(TRIM(COALESCE(p_email, ''))), '');
    v_total_price := COALESCE(p_total_price, 0);
    v_dp_verified := COALESCE(p_down_payment_verified, 0);
    v_status      := COALESCE(NULLIF(TRIM(COALESCE(p_status, '')), ''), 'Pending Review');

    IF TRIM(COALESCE(p_full_name, '')) = '' THEN
        RAISE EXCEPTION 'Full name is required.';
    END IF;
    IF v_clean_phone !~ '^09[0-9]{9}$' THEN
        RAISE EXCEPTION 'Phone number must be a valid 11-digit Philippine mobile number starting with 09 (or +639).';
    END IF;
    IF p_event_date IS NULL THEN
        RAISE EXCEPTION 'Event date is required.';
    END IF;
    IF p_event_date < (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')::DATE THEN
        RAISE EXCEPTION 'Event date cannot be in the past (earliest allowed: %).',
            (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')::DATE;
    END IF;
    IF TRIM(COALESCE(p_event_type, '')) = '' THEN
        RAISE EXCEPTION 'Event type is required.';
    END IF;
    IF TRIM(COALESCE(p_event_location, '')) = '' THEN
        RAISE EXCEPTION 'Event location is required.';
    END IF;
    IF v_total_price < 0 OR v_dp_verified < 0 THEN
        RAISE EXCEPTION 'Prices and down payment cannot be negative.';
    END IF;
    IF v_dp_verified > v_total_price THEN
        RAISE EXCEPTION 'Down payment verified (%) cannot exceed total price (%).', v_dp_verified, v_total_price;
    END IF;
    IF v_status NOT IN ('Pending Review', 'Quote Sent', 'Awaiting Down Payment', 'Confirmed') THEN
        RAISE EXCEPTION 'Invalid initial status for manual booking: %.', v_status;
    END IF;
    IF p_items_json IS NULL OR jsonb_typeof(p_items_json) <> 'array' OR jsonb_array_length(p_items_json) = 0 THEN
        RAISE EXCEPTION 'At least one booking item is required.';
    END IF;

    -- Auto-link or insert customer
    SELECT c.id INTO v_customer_id
      FROM customers c
     WHERE c.phone_normalized = v_clean_phone
     LIMIT 1;

    IF v_customer_id IS NULL AND v_clean_email IS NOT NULL THEN
        SELECT c.id INTO v_customer_id
          FROM customers c
         WHERE c.email IS NOT NULL AND LOWER(c.email) = v_clean_email
         LIMIT 1;
    END IF;

    IF v_customer_id IS NULL THEN
        INSERT INTO customers (full_name, phone_raw, phone_normalized, email)
        VALUES (TRIM(p_full_name), TRIM(COALESCE(p_phone_raw, v_clean_phone)), v_clean_phone, v_clean_email)
        RETURNING id INTO v_customer_id;
    ELSE
        UPDATE customers
           SET full_name = TRIM(p_full_name),
               email     = COALESCE(v_clean_email, email)
         WHERE id = v_customer_id;
    END IF;

    v_ref_code := fn_next_booking_reference_code(EXTRACT(YEAR FROM CURRENT_DATE)::INTEGER);
    v_is_fully_paid := (v_total_price > 0 AND v_dp_verified >= v_total_price);

    INSERT INTO bookings (
        reference_code,
        customer_id,
        event_type,
        event_date,
        event_time,
        event_location,
        booking_source,
        status,
        special_requests,
        promo_notes,
        total_price,
        down_payment_verified,
        amount_paid_total,
        is_fully_paid
    )
    VALUES (
        v_ref_code,
        v_customer_id,
        TRIM(p_event_type),
        p_event_date,
        p_event_time,
        TRIM(p_event_location),
        'Manual_WalkIn_Messenger',
        v_status,
        NULLIF(TRIM(COALESCE(p_special_requests, '')), ''),
        NULLIF(TRIM(COALESCE(p_promo_notes, '')), ''),
        v_total_price,
        v_dp_verified,
        v_dp_verified,
        v_is_fully_paid
    )
    RETURNING id INTO v_booking_id;

    -- Insert line items
    FOR v_item IN SELECT * FROM jsonb_array_elements(p_items_json)
    LOOP
        v_item_type := COALESCE(v_item->>'item_type', '');
        v_qty := COALESCE((v_item->>'quantity')::INTEGER, 0);
        IF v_qty <= 0 OR v_qty > 500 THEN
            RAISE EXCEPTION 'Item quantity must be between 1 and 500.';
        END IF;

        IF v_item_type IN ('Package', 'Package_Tier') THEN
            v_tier_id := NULLIF(v_item->>'package_tier_id', '')::BIGINT;
            SELECT pt.price INTO v_unit_price FROM package_tiers pt WHERE pt.id = v_tier_id;
            IF v_unit_price IS NULL THEN
                RAISE EXCEPTION 'Invalid package_tier_id: %.', v_tier_id;
            END IF;
            INSERT INTO booking_items (booking_id, item_type, package_tier_id, quantity, unit_price)
            VALUES (v_booking_id, 'Package', v_tier_id, v_qty, v_unit_price);

        ELSIF v_item_type IN ('Addon', 'Addon_Tier') THEN
            v_tier_id := NULLIF(v_item->>'addon_tier_id', '')::BIGINT;
            SELECT at.price INTO v_unit_price FROM addon_tiers at WHERE at.id = v_tier_id;
            IF v_unit_price IS NULL THEN
                RAISE EXCEPTION 'Invalid addon_tier_id: %.', v_tier_id;
            END IF;
            INSERT INTO booking_items (booking_id, item_type, addon_tier_id, quantity, unit_price)
            VALUES (v_booking_id, 'Addon', v_tier_id, v_qty, v_unit_price);

        ELSIF v_item_type IN ('Custom', 'Custom_Item') THEN
            v_custom_label := NULLIF(TRIM(COALESCE(v_item->>'custom_label', '')), '');
            v_unit_price := COALESCE((v_item->>'unit_price')::NUMERIC(12,2), 0);
            IF v_custom_label IS NULL THEN
                RAISE EXCEPTION 'custom_label is required for Custom items.';
            END IF;
            INSERT INTO booking_items (booking_id, item_type, custom_label, quantity, unit_price)
            VALUES (v_booking_id, 'Custom', LEFT(v_custom_label, 180), v_qty, v_unit_price);
        ELSE
            RAISE EXCEPTION 'Invalid item_type: %.', v_item_type;
        END IF;
    END LOOP;

    -- Log Revenue in transactions_ledger if down payment verified > 0
    IF v_dp_verified > 0 THEN
        INSERT INTO transactions_ledger (
            booking_id,
            transaction_type,
            category,
            description,
            amount,
            transaction_date,
            recorded_by_admin_id
        )
        VALUES (
            v_booking_id,
            'Money_In',
            'Down Payment',
            'Down payment for manual booking ' || v_ref_code,
            v_dp_verified,
            CURRENT_DATE,
            p_admin_id
        );
    END IF;

    o_booking_id     := v_booking_id;
    o_reference_code := v_ref_code;
END;
$$;


-- 6. Admin Booking Lifecycle & Payment Verification Procedure
CREATE OR REPLACE PROCEDURE sp_admin_update_booking_status(
    p_booking_id                BIGINT,
    p_action                    TEXT,
    p_admin_id                  BIGINT,
    p_total_price               NUMERIC DEFAULT NULL,
    p_proof_id                  BIGINT DEFAULT NULL,
    p_verified_amount           NUMERIC DEFAULT NULL,
    p_new_event_date            DATE DEFAULT NULL,
    p_new_event_time            TIME DEFAULT NULL,
    p_promo_notes               TEXT DEFAULT NULL,
    p_refund_amount             NUMERIC DEFAULT NULL,
    p_rejection_reason          TEXT DEFAULT NULL,
    INOUT o_status              TEXT DEFAULT NULL,
    INOUT o_total_price         NUMERIC DEFAULT NULL,
    INOUT o_down_payment_verified NUMERIC DEFAULT NULL,
    INOUT o_amount_paid_total   NUMERIC DEFAULT NULL,
    INOUT o_balance_due         NUMERIC DEFAULT NULL,
    INOUT o_is_fully_paid       BOOLEAN DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_booking       RECORD;
    v_proof         RECORD;
    v_remaining     NUMERIC(12,2);
    v_stage_cat     TEXT;
    v_new_paid      NUMERIC(12,2);
    v_new_dp        NUMERIC(12,2);
    v_new_fully     BOOLEAN;
    v_dp_target     NUMERIC(12,2);
    v_dp_needed     NUMERIC(12,2);
    v_dp_rate       NUMERIC(4,2);
    v_dp_pct        INTEGER;
    v_max_events    INTEGER;
    v_confirmed_cnt INTEGER;
BEGIN
    SELECT COALESCE(ss.down_payment_rate, 0.50)
      INTO v_dp_rate
      FROM site_settings ss
     WHERE ss.id = 1;
    v_dp_rate := LEAST(1.00, GREATEST(0.10, COALESCE(v_dp_rate, 0.50)));
    v_dp_pct  := ROUND(v_dp_rate * 100)::INTEGER;
    SELECT * INTO v_booking
      FROM bookings
     WHERE id = p_booking_id
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Booking ID % not found.', p_booking_id;
    END IF;

    CASE p_action
        WHEN 'approve' THEN
            IF v_booking.status NOT IN ('Pending Review', 'Quote Sent') THEN
                RAISE EXCEPTION 'Only Pending Review or Quote Sent bookings can be approved (current: %).', v_booking.status;
            END IF;
            IF v_booking.total_price IS NULL OR v_booking.total_price <= 0 THEN
                RAISE EXCEPTION 'Please set a custom quote price greater than zero before approving this booking.';
            END IF;
            UPDATE bookings
               SET status      = 'Awaiting Down Payment',
                   promo_notes = COALESCE(NULLIF(TRIM(COALESCE(p_promo_notes, '')), ''), promo_notes)
             WHERE id = p_booking_id;

        WHEN 'reject' THEN
            IF v_booking.status NOT IN ('Pending Review', 'Quote Sent') THEN
                RAISE EXCEPTION 'Only Pending Review or Quote Sent bookings can be rejected (current: %).', v_booking.status;
            END IF;
            UPDATE bookings
               SET status = 'Rejected'
             WHERE id = p_booking_id;

        WHEN 'set_quote' THEN
            IF v_booking.status NOT IN ('Pending Review', 'Quote Sent') THEN
                RAISE EXCEPTION 'Can only set quote for Pending Review or Quote Sent bookings (current: %).', v_booking.status;
            END IF;
            IF p_total_price IS NULL OR p_total_price <= 0 THEN
                RAISE EXCEPTION 'Total price must be greater than zero when setting a quote.';
            END IF;
            UPDATE bookings
               SET total_price   = p_total_price,
                   promo_notes   = COALESCE(NULLIF(TRIM(COALESCE(p_promo_notes, '')), ''), promo_notes),
                   status        = 'Quote Sent',
                   is_fully_paid = (amount_paid_total >= p_total_price)
             WHERE id = p_booking_id;

        WHEN 'verify_payment' THEN
            IF v_booking.status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
                RAISE EXCEPTION 'Cannot verify payment for a % booking.', v_booking.status;
            END IF;
            IF p_proof_id IS NULL THEN
                RAISE EXCEPTION 'proof_id is required to verify payment.';
            END IF;
            IF p_verified_amount IS NULL OR p_verified_amount <= 0 THEN
                RAISE EXCEPTION 'Verified amount must be greater than zero.';
            END IF;

            SELECT * INTO v_proof
              FROM payment_proofs
             WHERE id = p_proof_id
               AND booking_id = p_booking_id
             FOR UPDATE;

            IF NOT FOUND THEN
                RAISE EXCEPTION 'Payment proof % not found for booking %.', p_proof_id, p_booking_id;
            END IF;
            IF v_proof.verification_status <> 'Pending' THEN
                RAISE EXCEPTION 'Payment proof % is already %.', p_proof_id, v_proof.verification_status;
            END IF;
            IF v_booking.total_price IS NULL OR v_booking.total_price <= 0 THEN
                RAISE EXCEPTION 'Cannot verify payment before a quote price greater than zero is set.';
            END IF;

            v_remaining := GREATEST(v_booking.total_price - v_booking.amount_paid_total, 0);
            IF v_remaining <= 0 THEN
                RAISE EXCEPTION 'Booking % is already fully paid.', v_booking.reference_code;
            END IF;
            IF p_verified_amount > v_remaining THEN
                RAISE EXCEPTION 'Verified amount (%) exceeds remaining balance of %.', p_verified_amount, v_remaining;
            END IF;

            v_new_paid  := v_booking.amount_paid_total + p_verified_amount;
            v_new_dp    := CASE
                WHEN v_proof.payment_stage = 'Down_Payment' THEN v_booking.down_payment_verified + p_verified_amount
                ELSE v_booking.down_payment_verified
            END;
            v_new_fully := (v_new_paid >= v_booking.total_price);

            IF v_proof.payment_stage = 'Full_Balance' AND v_new_paid < v_booking.total_price THEN
                RAISE EXCEPTION 'Full balance payment must settle the remaining balance of %.', v_remaining;
            END IF;

            UPDATE payment_proofs
               SET verification_status  = 'Verified',
                   verified_amount      = p_verified_amount,
                   verified_by_admin_id = p_admin_id,
                   verified_at          = CURRENT_TIMESTAMP
             WHERE id = p_proof_id;

            UPDATE bookings
               SET amount_paid_total     = v_new_paid,
                   down_payment_verified = v_new_dp,
                   is_fully_paid         = v_new_fully,
                   status                = CASE
                       WHEN status = 'Completed' THEN 'Completed'
                       WHEN v_new_paid >= ROUND(v_booking.total_price * v_dp_rate, 2) THEN 'Confirmed'
                       ELSE status
                   END
             WHERE id = p_booking_id;

            IF v_new_fully THEN
                UPDATE payment_proofs
                   SET verification_status  = 'Rejected',
                       rejection_reason     = 'Superseded — booking already fully paid.',
                       verified_by_admin_id = p_admin_id,
                       verified_at          = CURRENT_TIMESTAMP
                 WHERE booking_id = p_booking_id
                   AND verification_status = 'Pending'
                   AND id <> p_proof_id;
            END IF;

            v_stage_cat := CASE
                WHEN v_proof.payment_stage = 'Down_Payment' THEN 'Down Payment'
                ELSE 'Final Balance'
            END;

            INSERT INTO transactions_ledger (
                booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
            )
            VALUES (
                p_booking_id,
                'Money_In',
                v_stage_cat,
                v_stage_cat || ' verified for ' || v_booking.reference_code,
                p_verified_amount,
                CURRENT_DATE,
                p_admin_id
            );

        WHEN 'reject_payment' THEN
            IF v_booking.status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
                RAISE EXCEPTION 'Cannot reject payment for a % booking.', v_booking.status;
            END IF;
            IF p_proof_id IS NULL THEN
                RAISE EXCEPTION 'proof_id is required to reject payment.';
            END IF;
            SELECT * INTO v_proof
              FROM payment_proofs
             WHERE id = p_proof_id
               AND booking_id = p_booking_id
             FOR UPDATE;

            IF NOT FOUND THEN
                RAISE EXCEPTION 'Payment proof % not found for booking %.', p_proof_id, p_booking_id;
            END IF;
            IF v_proof.verification_status <> 'Pending' THEN
                RAISE EXCEPTION 'Payment proof % is already %.', p_proof_id, v_proof.verification_status;
            END IF;

            UPDATE payment_proofs
               SET verification_status  = 'Rejected',
                   rejection_reason     = NULLIF(TRIM(COALESCE(p_rejection_reason, '')), ''),
                   verified_by_admin_id = p_admin_id,
                   verified_at          = CURRENT_TIMESTAMP
             WHERE id = p_proof_id;

        WHEN 'mark_dp_paid' THEN
            IF v_booking.status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
                RAISE EXCEPTION 'Cannot record down payment for a % booking.', v_booking.status;
            END IF;
            IF v_booking.total_price IS NULL OR v_booking.total_price <= 0 THEN
                RAISE EXCEPTION 'Cannot record down payment before a quote price greater than zero is set.';
            END IF;

            v_dp_target := ROUND(v_booking.total_price * v_dp_rate, 2);
            v_dp_needed := GREATEST(v_dp_target - v_booking.amount_paid_total, 0);
            IF v_dp_needed <= 0 THEN
                RAISE EXCEPTION 'Down payment (%) is already satisfied for booking %.', v_dp_pct || '%', v_booking.reference_code;
            END IF;

            UPDATE bookings
               SET down_payment_verified = GREATEST(down_payment_verified, v_dp_target),
                   amount_paid_total     = amount_paid_total + v_dp_needed,
                   is_fully_paid         = ((amount_paid_total + v_dp_needed) >= total_price),
                   status                = CASE
                       WHEN status IN ('Pending Review', 'Quote Sent', 'Awaiting Down Payment') THEN 'Confirmed'
                       ELSE status
                   END
             WHERE id = p_booking_id;

            INSERT INTO transactions_ledger (
                booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
            )
            VALUES (
                p_booking_id,
                'Money_In',
                'Down Payment',
                v_dp_pct || '% down payment recorded for ' || v_booking.reference_code,
                v_dp_needed,
                CURRENT_DATE,
                p_admin_id
            );

        WHEN 'mark_fully_paid' THEN
            IF v_booking.status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
                RAISE EXCEPTION 'Cannot mark a % booking as fully paid.', v_booking.status;
            END IF;
            IF v_booking.total_price IS NULL OR v_booking.total_price <= 0 THEN
                RAISE EXCEPTION 'Cannot mark fully paid before a quote price greater than zero is set.';
            END IF;
            v_remaining := GREATEST(v_booking.total_price - v_booking.amount_paid_total, 0);
            IF v_remaining <= 0 THEN
                RAISE EXCEPTION 'Booking % is already fully paid.', v_booking.reference_code;
            END IF;

            UPDATE bookings
               SET amount_paid_total     = amount_paid_total + v_remaining,
                   down_payment_verified = GREATEST(down_payment_verified, ROUND(v_booking.total_price * v_dp_rate, 2)),
                   is_fully_paid         = TRUE,
                   status                = CASE WHEN status = 'Completed' THEN 'Completed' ELSE 'Confirmed' END
             WHERE id = p_booking_id;

            UPDATE payment_proofs
               SET verification_status  = 'Rejected',
                   rejection_reason     = 'Superseded — booking already fully paid.',
                   verified_by_admin_id = p_admin_id,
                   verified_at          = CURRENT_TIMESTAMP
             WHERE booking_id = p_booking_id
               AND verification_status = 'Pending';

            INSERT INTO transactions_ledger (
                booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
            )
            VALUES (
                p_booking_id,
                'Money_In',
                'Final Balance',
                'Final balance settled for ' || v_booking.reference_code,
                v_remaining,
                CURRENT_DATE,
                p_admin_id
            );

        WHEN 'complete' THEN
            IF v_booking.status <> 'Confirmed' THEN
                RAISE EXCEPTION 'Only Confirmed bookings can be marked Completed (current: %).', v_booking.status;
            END IF;
            IF NOT v_booking.is_fully_paid OR v_booking.balance_due > 0 THEN
                RAISE EXCEPTION 'Booking must be fully paid before marking as Completed (balance due: %).', v_booking.balance_due;
            END IF;
            UPDATE bookings
               SET status = 'Completed'
             WHERE id = p_booking_id;

        WHEN 'reschedule' THEN
            IF v_booking.status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
                RAISE EXCEPTION 'Only Awaiting Down Payment or Confirmed bookings can be rescheduled (current: %).', v_booking.status;
            END IF;
            IF p_new_event_date IS NULL THEN
                RAISE EXCEPTION 'new_event_date is required to reschedule.';
            END IF;
            IF p_new_event_date < (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')::DATE THEN
                RAISE EXCEPTION 'Cannot reschedule to a past date (%).', p_new_event_date;
            END IF;

            PERFORM pg_advisory_xact_lock(hashtext('booking_date:' || p_new_event_date::TEXT));

            SELECT dc.max_events
              INTO v_max_events
              FROM daily_capacities dc
             WHERE dc.calendar_date = p_new_event_date;

            IF v_max_events IS NULL THEN
                SELECT COALESCE(ss.default_daily_capacity, 3)
                  INTO v_max_events
                  FROM site_settings ss
                 WHERE ss.id = 1;
                v_max_events := COALESCE(v_max_events, 3);
            END IF;

            IF v_max_events = 0 THEN
                RAISE EXCEPTION 'Event date % is blocked and not accepting bookings.', p_new_event_date;
            END IF;

            SELECT COUNT(*)::INTEGER
              INTO v_confirmed_cnt
              FROM bookings b
             WHERE b.event_date = p_new_event_date
               AND b.status IN ('Confirmed', 'Completed')
               AND b.id <> p_booking_id;

            IF v_confirmed_cnt >= v_max_events THEN
                RAISE EXCEPTION 'Event date % is already at full capacity (%/% events).',
                    p_new_event_date, v_confirmed_cnt, v_max_events;
            END IF;

            UPDATE bookings
               SET event_date = p_new_event_date,
                   event_time = COALESCE(p_new_event_time, event_time)
             WHERE id = p_booking_id;

        WHEN 'cancel' THEN
            IF v_booking.status NOT IN ('Awaiting Down Payment', 'Confirmed') THEN
                RAISE EXCEPTION 'Only Awaiting Down Payment or Confirmed bookings can be cancelled (current: %).', v_booking.status;
            END IF;
            IF p_refund_amount IS NOT NULL AND p_refund_amount > v_booking.amount_paid_total THEN
                RAISE EXCEPTION 'Refund amount (%) cannot exceed total amount paid (%).',
                    p_refund_amount, v_booking.amount_paid_total;
            END IF;
            UPDATE bookings
               SET status = 'Cancelled'
             WHERE id = p_booking_id;

            IF p_refund_amount IS NOT NULL AND p_refund_amount > 0 THEN
                INSERT INTO transactions_ledger (
                    booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
                )
                VALUES (
                    p_booking_id,
                    'Money_Out',
                    'Customer Refund',
                    'Refund issued for cancelled booking ' || v_booking.reference_code,
                    p_refund_amount,
                    CURRENT_DATE,
                    p_admin_id
                );
            END IF;

        ELSE
            RAISE EXCEPTION 'Unsupported booking action: %.', p_action;
    END CASE;

    SELECT status, total_price, down_payment_verified, amount_paid_total, balance_due, is_fully_paid
      INTO o_status, o_total_price, o_down_payment_verified, o_amount_paid_total, o_balance_due, o_is_fully_paid
      FROM bookings
     WHERE id = p_booking_id;
END;
$$;


-- ============================================================================
-- Slice 4: Inventory, Mappings, Notifications & Daily Check Procedures
-- ============================================================================

-- 7. Create or Update Consumable Inventory Item
DROP PROCEDURE IF EXISTS sp_save_inventory_item(BIGINT, TEXT, TEXT, TEXT, NUMERIC, NUMERIC, BIGINT, BIGINT);
CREATE OR REPLACE PROCEDURE sp_save_inventory_item(
    p_id                        BIGINT,
    p_item_name                 TEXT,
    p_category                  TEXT,
    p_unit_of_measure           TEXT,
    p_current_stock             NUMERIC,
    p_reorder_threshold         NUMERIC,
    p_admin_id                  BIGINT,
    p_unit_cost                 NUMERIC DEFAULT 0,
    p_is_active                 BOOLEAN DEFAULT TRUE,
    INOUT o_inventory_item_id   BIGINT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_name      TEXT := TRIM(COALESCE(p_item_name, ''));
    v_category  TEXT := TRIM(COALESCE(p_category, ''));
    v_unit      TEXT := TRIM(COALESCE(p_unit_of_measure, ''));
    v_stock     NUMERIC(12,2) := COALESCE(p_current_stock, 0);
    v_threshold NUMERIC(12,2) := COALESCE(p_reorder_threshold, 0);
    v_cost      NUMERIC(12,2) := COALESCE(p_unit_cost, 0);
    v_active    BOOLEAN := COALESCE(p_is_active, TRUE);
    v_item_id   BIGINT;
BEGIN
    IF v_name = '' THEN
        RAISE EXCEPTION 'Item name is required.';
    END IF;
    IF v_category = '' THEN
        RAISE EXCEPTION 'Category is required.';
    END IF;
    IF v_unit = '' THEN
        RAISE EXCEPTION 'Unit of measure is required.';
    END IF;
    IF v_stock < 0 THEN
        RAISE EXCEPTION 'Current stock cannot be negative.';
    END IF;
    IF v_threshold < 0 THEN
        RAISE EXCEPTION 'Reorder threshold cannot be negative.';
    END IF;
    IF v_cost < 0 THEN
        RAISE EXCEPTION 'Unit cost cannot be negative.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM inventory_items ii
        WHERE LOWER(ii.item_name) = LOWER(v_name)
          AND (p_id IS NULL OR ii.id <> p_id)
    ) THEN
        RAISE EXCEPTION 'An inventory item named "%" already exists.', v_name;
    END IF;

    IF p_id IS NULL THEN
        INSERT INTO inventory_items (item_name, category, unit_of_measure, current_stock, reorder_threshold, unit_cost, is_active)
        VALUES (v_name, v_category, v_unit, v_stock, v_threshold, v_cost, v_active)
        RETURNING id INTO v_item_id;

        IF v_stock > 0 THEN
            INSERT INTO inventory_logs (inventory_item_id, change_type, quantity_change, resulting_stock, admin_id, remarks)
            VALUES (v_item_id, 'Stock_In', v_stock, v_stock, p_admin_id, 'Initial stock on item creation');
        END IF;
    ELSE
        UPDATE inventory_items
           SET item_name         = v_name,
               category          = v_category,
               unit_of_measure   = v_unit,
               reorder_threshold = v_threshold,
               unit_cost         = v_cost,
               is_active         = v_active
         WHERE id = p_id
        RETURNING id INTO v_item_id;

        IF v_item_id IS NULL THEN
            RAISE EXCEPTION 'Inventory item ID % not found.', p_id;
        END IF;
    END IF;

    o_inventory_item_id := v_item_id;
END;
$$;


-- 8. Delete Consumable Inventory Item (blocked if mapped)
CREATE OR REPLACE PROCEDURE sp_delete_inventory_item(
    p_inventory_item_id BIGINT,
    INOUT o_deleted     BOOLEAN DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM inventory_items WHERE id = p_inventory_item_id) THEN
        RAISE EXCEPTION 'Inventory item ID % not found.', p_inventory_item_id;
    END IF;

    IF EXISTS (SELECT 1 FROM package_consumable_mappings WHERE inventory_item_id = p_inventory_item_id) THEN
        RAISE EXCEPTION 'Cannot delete inventory item because it is currently mapped to one or more package or add-on tiers.';
    END IF;

    DELETE FROM inventory_items WHERE id = p_inventory_item_id;
    o_deleted := TRUE;
END;
$$;


-- 9. Adjust Consumable Stock (Stock_In / Manual_Usage / Spoilage_Adjustment)
CREATE OR REPLACE PROCEDURE sp_adjust_inventory_stock(
    p_inventory_item_id     BIGINT,
    p_change_type           TEXT,
    p_quantity_change       NUMERIC,
    p_remarks               TEXT,
    p_admin_id              BIGINT,
    INOUT o_current_stock   NUMERIC DEFAULT NULL,
    INOUT o_is_low_stock    BOOLEAN DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_item        RECORD;
    v_delta       NUMERIC(12,2);
    v_new_stock   NUMERIC(12,2);
BEGIN
    IF p_change_type NOT IN ('Stock_In', 'Manual_Usage', 'Spoilage_Adjustment') THEN
        RAISE EXCEPTION 'Invalid change_type: %. Must be Stock_In, Manual_Usage, or Spoilage_Adjustment.', p_change_type;
    END IF;
    IF p_quantity_change IS NULL OR p_quantity_change = 0 THEN
        RAISE EXCEPTION 'Quantity change must be non-zero.';
    END IF;

    SELECT * INTO v_item
      FROM inventory_items
     WHERE id = p_inventory_item_id
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Inventory item ID % not found.', p_inventory_item_id;
    END IF;

    IF p_change_type = 'Stock_In' THEN
        v_delta := ABS(p_quantity_change);
    ELSE
        v_delta := -ABS(p_quantity_change);
    END IF;

    v_new_stock := v_item.current_stock + v_delta;
    IF v_new_stock < 0 THEN
        RAISE EXCEPTION 'Insufficient stock for %: current is %, cannot deduct %.',
            v_item.item_name, v_item.current_stock, ABS(v_delta);
    END IF;

    UPDATE inventory_items
       SET current_stock = v_new_stock
     WHERE id = p_inventory_item_id;

    INSERT INTO inventory_logs (
        inventory_item_id, change_type, quantity_change, resulting_stock, admin_id, remarks
    )
    VALUES (
        p_inventory_item_id,
        p_change_type,
        v_delta,
        v_new_stock,
        p_admin_id,
        NULLIF(TRIM(COALESCE(p_remarks, '')), '')
    );

    o_current_stock := v_new_stock;
    o_is_low_stock  := (v_new_stock <= v_item.reorder_threshold);
END;
$$;


-- 10. Replace Consumable Mappings for a Package Tier or Add-on Tier
CREATE OR REPLACE PROCEDURE sp_save_consumable_mappings(
    p_package_tier_id   BIGINT,
    p_addon_tier_id     BIGINT,
    p_mappings_json     JSONB,
    INOUT o_saved_count INTEGER DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_item      JSONB;
    v_inv_id    BIGINT;
    v_req_qty   NUMERIC(12,2);
    v_count     INTEGER := 0;
BEGIN
    IF (p_package_tier_id IS NULL AND p_addon_tier_id IS NULL)
       OR (p_package_tier_id IS NOT NULL AND p_addon_tier_id IS NOT NULL) THEN
        RAISE EXCEPTION 'Provide exactly one of package_tier_id or addon_tier_id.';
    END IF;

    IF p_package_tier_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM package_tiers WHERE id = p_package_tier_id) THEN
        RAISE EXCEPTION 'Package tier ID % not found.', p_package_tier_id;
    END IF;
    IF p_addon_tier_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM addon_tiers WHERE id = p_addon_tier_id) THEN
        RAISE EXCEPTION 'Add-on tier ID % not found.', p_addon_tier_id;
    END IF;
    IF p_mappings_json IS NULL OR jsonb_typeof(p_mappings_json) <> 'array' THEN
        RAISE EXCEPTION 'mappings must be a JSON array.';
    END IF;

    IF p_package_tier_id IS NOT NULL THEN
        DELETE FROM package_consumable_mappings WHERE package_tier_id = p_package_tier_id;
    ELSE
        DELETE FROM package_consumable_mappings WHERE addon_tier_id = p_addon_tier_id;
    END IF;

    FOR v_item IN SELECT * FROM jsonb_array_elements(p_mappings_json)
    LOOP
        v_inv_id  := NULLIF(v_item->>'inventory_item_id', '')::BIGINT;
        v_req_qty := COALESCE((v_item->>'required_quantity')::NUMERIC(12,2), 0);

        IF v_inv_id IS NULL OR NOT EXISTS (SELECT 1 FROM inventory_items WHERE id = v_inv_id) THEN
            RAISE EXCEPTION 'Invalid inventory_item_id in mappings.';
        END IF;
        IF v_req_qty <= 0 THEN
            RAISE EXCEPTION 'required_quantity must be greater than zero.';
        END IF;

        INSERT INTO package_consumable_mappings (package_tier_id, addon_tier_id, inventory_item_id, required_quantity)
        VALUES (p_package_tier_id, p_addon_tier_id, v_inv_id, v_req_qty);

        v_count := v_count + 1;
    END LOOP;

    o_saved_count := v_count;
END;
$$;


-- 11. Mark Single or All Notifications as Read
CREATE OR REPLACE PROCEDURE sp_mark_notifications_read(
    p_notification_id     BIGINT DEFAULT NULL,
    p_mark_all            BOOLEAN DEFAULT FALSE,
    INOUT o_updated_count INTEGER DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_updated INTEGER := 0;
BEGIN
    IF COALESCE(p_mark_all, FALSE) = TRUE THEN
        UPDATE notifications
           SET is_read = TRUE
         WHERE is_read = FALSE;
        GET DIAGNOSTICS v_updated = ROW_COUNT;
    ELSIF p_notification_id IS NOT NULL THEN
        UPDATE notifications
           SET is_read = TRUE
         WHERE id = p_notification_id
           AND is_read = FALSE;
        GET DIAGNOSTICS v_updated = ROW_COUNT;
    ELSE
        RAISE EXCEPTION 'Provide notification_id or set mark_all = true.';
    END IF;

    o_updated_count := v_updated;
END;
$$;


-- 12. Mark Notification Email Sent
CREATE OR REPLACE PROCEDURE sp_mark_notification_email_sent(p_notification_id BIGINT)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    UPDATE notifications
       SET email_sent = TRUE
     WHERE id = p_notification_id;
END;
$$;


-- 13. Daily Stock Readiness & Low Stock Alert Check (CLI Job)
CREATE OR REPLACE PROCEDURE sp_run_daily_stock_readiness_check(
    p_days_from                       INTEGER DEFAULT 3,
    p_days_to                         INTEGER DEFAULT 7,
    INOUT o_shortage_alerts_created   INTEGER DEFAULT NULL,
    INOUT o_low_stock_alerts_created  INTEGER DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_readiness       RECORD;
    v_shortage        JSONB;
    v_inv_id          BIGINT;
    v_item_name       TEXT;
    v_unit            TEXT;
    v_req_qty         NUMERIC(12,2);
    v_cur_stock       NUMERIC(12,2);
    v_deficit         NUMERIC(12,2);
    v_shortage_cnt    INTEGER := 0;
    v_low_cnt         INTEGER := 0;
    v_low_item        RECORD;
BEGIN
    SELECT * INTO v_readiness FROM fn_check_event_stock_readiness(p_days_from, p_days_to);

    FOR v_shortage IN SELECT * FROM jsonb_array_elements(COALESCE(v_readiness.shortages, '[]'::JSONB))
    LOOP
        v_inv_id    := (v_shortage->>'inventory_item_id')::BIGINT;
        v_item_name := v_shortage->>'item_name';
        v_unit      := v_shortage->>'unit_of_measure';
        v_req_qty   := (v_shortage->>'required_qty')::NUMERIC(12,2);
        v_cur_stock := (v_shortage->>'current_stock')::NUMERIC(12,2);
        v_deficit   := (v_shortage->>'deficit')::NUMERIC(12,2);

        IF NOT EXISTS (
            SELECT 1 FROM notifications n
             WHERE n.notification_type = 'Event_Stock_Shortage'
               AND n.related_inventory_item_id = v_inv_id
               AND n.is_read = FALSE
        ) THEN
            INSERT INTO notifications (
                notification_type,
                title,
                message,
                related_inventory_item_id
            )
            VALUES (
                'Event_Stock_Shortage',
                'Upcoming Event Shortage: ' || v_item_name,
                'Confirmed events in the next ' || p_days_from || '-' || p_days_to || ' days require '
                    || v_req_qty || ' ' || v_unit || ' of ' || v_item_name
                    || ' (current stock: ' || v_cur_stock || ' ' || v_unit
                    || ', deficit: ' || v_deficit || ' ' || v_unit || ').',
                v_inv_id
            );
            v_shortage_cnt := v_shortage_cnt + 1;
        END IF;
    END LOOP;

    FOR v_low_item IN
        SELECT ii.id, ii.item_name, ii.current_stock, ii.reorder_threshold, ii.unit_of_measure
          FROM inventory_items ii
         WHERE ii.is_active = TRUE
           AND ii.current_stock <= ii.reorder_threshold
           AND NOT EXISTS (
               SELECT 1 FROM notifications n
                WHERE n.notification_type = 'Low_Stock_Restock'
                  AND n.related_inventory_item_id = ii.id
                  AND n.is_read = FALSE
           )
    LOOP
        INSERT INTO notifications (
            notification_type,
            title,
            message,
            related_inventory_item_id
        )
        VALUES (
            'Low_Stock_Restock',
            'Low Stock Alert: ' || v_low_item.item_name,
            v_low_item.item_name || ' is at ' || v_low_item.current_stock || ' ' || v_low_item.unit_of_measure
                || ' (reorder threshold: ' || v_low_item.reorder_threshold || ' ' || v_low_item.unit_of_measure || ').',
            v_low_item.id
        );
        v_low_cnt := v_low_cnt + 1;
    END LOOP;

    o_shortage_alerts_created  := v_shortage_cnt;
    o_low_stock_alerts_created := v_low_cnt;
END;
$$;


-- ============================================================================
-- Slice 5: Expense C_UD & Historical Excel Batch Import Procedures
-- ============================================================================

-- 14. Create Manual Expense (Money_Out, booking_id = NULL)
CREATE OR REPLACE PROCEDURE sp_create_expense(
    p_category             TEXT,
    p_description          TEXT,
    p_amount               NUMERIC,
    p_transaction_date     DATE,
    p_admin_id             BIGINT,
    INOUT o_transaction_id BIGINT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_category TEXT := TRIM(COALESCE(p_category, ''));
    v_desc     TEXT := TRIM(COALESCE(p_description, ''));
BEGIN
    IF v_category = '' THEN
        RAISE EXCEPTION 'Expense category is required.';
    END IF;
    IF v_desc = '' THEN
        RAISE EXCEPTION 'Expense description is required.';
    END IF;
    IF p_amount IS NULL OR p_amount <= 0 THEN
        RAISE EXCEPTION 'Expense amount must be greater than zero.';
    END IF;
    IF p_transaction_date IS NULL THEN
        RAISE EXCEPTION 'Transaction date is required.';
    END IF;

    INSERT INTO transactions_ledger (
        booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
    )
    VALUES (
        NULL, 'Money_Out', v_category, v_desc, p_amount, p_transaction_date, p_admin_id
    )
    RETURNING id INTO o_transaction_id;
END;
$$;


-- 15. Update Manual Expense (Money_Out & booking_id IS NULL only)
CREATE OR REPLACE PROCEDURE sp_update_expense(
    p_transaction_id       BIGINT,
    p_category             TEXT,
    p_description          TEXT,
    p_amount               NUMERIC,
    p_transaction_date     DATE,
    p_admin_id             BIGINT,
    INOUT o_transaction_id BIGINT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_existing RECORD;
    v_category TEXT := TRIM(COALESCE(p_category, ''));
    v_desc     TEXT := TRIM(COALESCE(p_description, ''));
BEGIN
    IF v_category = '' THEN
        RAISE EXCEPTION 'Expense category is required.';
    END IF;
    IF v_desc = '' THEN
        RAISE EXCEPTION 'Expense description is required.';
    END IF;
    IF p_amount IS NULL OR p_amount <= 0 THEN
        RAISE EXCEPTION 'Expense amount must be greater than zero.';
    END IF;
    IF p_transaction_date IS NULL THEN
        RAISE EXCEPTION 'Transaction date is required.';
    END IF;

    SELECT id, transaction_type, booking_id
      INTO v_existing
      FROM transactions_ledger
     WHERE id = p_transaction_id
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Transaction ID % not found.', p_transaction_id;
    END IF;
    IF v_existing.transaction_type <> 'Money_Out' OR v_existing.booking_id IS NOT NULL THEN
        RAISE EXCEPTION 'Only manual Money_Out expense entries can be edited.';
    END IF;

    UPDATE transactions_ledger
       SET category             = v_category,
           description          = v_desc,
           amount               = p_amount,
           transaction_date     = p_transaction_date,
           recorded_by_admin_id = p_admin_id
     WHERE id = p_transaction_id;

    o_transaction_id := p_transaction_id;
END;
$$;


-- 16. Delete Manual Expense (Money_Out & booking_id IS NULL only)
CREATE OR REPLACE PROCEDURE sp_delete_expense(
    p_transaction_id BIGINT,
    INOUT o_deleted  BOOLEAN DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_existing RECORD;
BEGIN
    SELECT id, transaction_type, booking_id
      INTO v_existing
      FROM transactions_ledger
     WHERE id = p_transaction_id
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Transaction ID % not found.', p_transaction_id;
    END IF;
    IF v_existing.transaction_type <> 'Money_Out' OR v_existing.booking_id IS NOT NULL THEN
        RAISE EXCEPTION 'Only manual Money_Out expense entries can be deleted.';
    END IF;

    DELETE FROM transactions_ledger WHERE id = p_transaction_id;
    o_deleted := TRUE;
END;
$$;


-- 17. Atomic Historical Excel Batch Import
CREATE OR REPLACE PROCEDURE sp_import_historical_batch(
    p_bookings_json            JSONB,
    p_stock_json               JSONB,
    p_expenses_json            JSONB,
    p_admin_id                 BIGINT,
    INOUT o_imported_bookings  INTEGER DEFAULT NULL,
    INOUT o_skipped_duplicates INTEGER DEFAULT NULL,
    INOUT o_imported_customers INTEGER DEFAULT NULL,
    INOUT o_imported_stock     INTEGER DEFAULT NULL,
    INOUT o_imported_expenses  INTEGER DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_b             JSONB;
    v_s             JSONB;
    v_e             JSONB;
    v_imp_bookings  INTEGER := 0;
    v_skip_dups     INTEGER := 0;
    v_imp_cust      INTEGER := 0;
    v_imp_stock     INTEGER := 0;
    v_imp_exp       INTEGER := 0;

    v_full_name     TEXT;
    v_phone_raw     TEXT;
    v_phone_norm    TEXT;
    v_email         TEXT;
    v_event_type    TEXT;
    v_event_date    DATE;
    v_event_loc     TEXT;
    v_pkg_label     TEXT;
    v_pax_label     TEXT;
    v_total_price   NUMERIC(12,2);
    v_paid_amount   NUMERIC(12,2);
    v_ref_code      VARCHAR(32);
    v_status        VARCHAR(30);
    v_customer_id   BIGINT;
    v_booking_id    BIGINT;
    v_is_dup        BOOLEAN;

    v_item_name     TEXT;
    v_category      TEXT;
    v_unit          TEXT;
    v_qty           NUMERIC(12,2);
    v_threshold     NUMERIC(12,2);
    v_inv_id        BIGINT;
    v_new_stock     NUMERIC(12,2);

    v_exp_date      DATE;
    v_exp_cat       TEXT;
    v_exp_desc      TEXT;
    v_exp_amt       NUMERIC(12,2);
BEGIN
    -- 1. Import Bookings
    IF p_bookings_json IS NOT NULL AND jsonb_typeof(p_bookings_json) = 'array' THEN
        FOR v_b IN SELECT * FROM jsonb_array_elements(p_bookings_json)
        LOOP
            v_full_name   := TRIM(COALESCE(v_b->>'full_name', 'Imported Client'));
            v_phone_raw   := TRIM(COALESCE(v_b->>'phone', ''));
            v_phone_norm  := regexp_replace(v_phone_raw, '\D+', '', 'g');
            IF v_phone_norm ~ '^639[0-9]{9}$' THEN
                v_phone_norm := '0' || substr(v_phone_norm, 3);
            END IF;
            IF v_phone_norm = '' THEN
                v_phone_norm := 'IMP-' || substr(md5(LOWER(v_full_name)), 1, 12);
                v_phone_raw  := v_phone_norm;
            END IF;

            v_email       := NULLIF(LOWER(TRIM(COALESCE(v_b->>'email', ''))), '');
            v_event_type  := COALESCE(NULLIF(TRIM(COALESCE(v_b->>'event_type', '')), ''), 'Event');
            v_event_date  := (v_b->>'event_date')::DATE;
            v_event_loc   := COALESCE(NULLIF(TRIM(COALESCE(v_b->>'event_location', '')), ''), 'Imported Record');
            v_pkg_label   := COALESCE(NULLIF(TRIM(COALESCE(v_b->>'package_label', '')), ''), 'Grazing Set');
            v_pax_label   := NULLIF(TRIM(COALESCE(v_b->>'pax_label', '')), '');
            v_total_price := GREATEST(COALESCE((v_b->>'total_price')::NUMERIC(12,2), 0), 0);
            v_paid_amount := GREATEST(COALESCE((v_b->>'paid_amount')::NUMERIC(12,2), 0), 0);
            v_ref_code    := NULLIF(TRIM(COALESCE(v_b->>'reference_code', '')), '');

            -- Deduplicate by reference_code OR (customer + event_date + total_price)
            v_is_dup := FALSE;
            IF v_ref_code IS NOT NULL AND EXISTS (
                SELECT 1 FROM bookings WHERE LOWER(reference_code) = LOWER(v_ref_code)
            ) THEN
                v_is_dup := TRUE;
            ELSIF EXISTS (
                SELECT 1
                  FROM bookings b
                  JOIN customers c ON c.id = b.customer_id
                 WHERE b.event_date = v_event_date
                   AND b.total_price = v_total_price
                   AND (c.phone_normalized = v_phone_norm OR LOWER(c.full_name) = LOWER(v_full_name))
            ) THEN
                v_is_dup := TRUE;
            END IF;

            IF v_is_dup THEN
                v_skip_dups := v_skip_dups + 1;
                CONTINUE;
            END IF;

            -- Upsert customer
            SELECT id INTO v_customer_id
              FROM customers
             WHERE phone_normalized = v_phone_norm
             LIMIT 1;

            IF v_customer_id IS NULL THEN
                INSERT INTO customers (full_name, phone_raw, phone_normalized, email)
                VALUES (v_full_name, v_phone_raw, v_phone_norm, v_email)
                RETURNING id INTO v_customer_id;
                v_imp_cust := v_imp_cust + 1;
            END IF;

            IF v_ref_code IS NULL THEN
                v_ref_code := fn_next_booking_reference_code(EXTRACT(YEAR FROM v_event_date)::INTEGER);
            END IF;

            -- Past dates use 'Completed' so historical imports never trip Confirmed capacity triggers
            IF v_event_date < CURRENT_DATE THEN
                v_status := 'Completed';
            ELSE
                v_status := COALESCE(NULLIF(TRIM(COALESCE(v_b->>'status', '')), ''), 'Pending Review');
                IF v_status NOT IN ('Pending Review', 'Quote Sent', 'Awaiting Down Payment', 'Confirmed', 'Completed') THEN
                    v_status := 'Pending Review';
                END IF;
            END IF;

            INSERT INTO bookings (
                reference_code, customer_id, event_type, event_date, event_location,
                booking_source, status, custom_package_label, custom_pax_label,
                total_price, down_payment_verified, amount_paid_total, is_fully_paid
            )
            VALUES (
                v_ref_code, v_customer_id, v_event_type, v_event_date, v_event_loc,
                'Excel_Import', v_status, v_pkg_label, v_pax_label,
                v_total_price, v_paid_amount, v_paid_amount,
                (v_total_price > 0 AND v_paid_amount >= v_total_price)
            )
            RETURNING id INTO v_booking_id;

            INSERT INTO booking_items (booking_id, item_type, custom_label, quantity, unit_price)
            VALUES (
                v_booking_id,
                'Custom',
                LEFT(v_pkg_label || COALESCE(' (' || v_pax_label || ')', ''), 180),
                1,
                v_total_price
            );

            IF v_paid_amount > 0 THEN
                INSERT INTO transactions_ledger (
                    booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
                )
                VALUES (
                    v_booking_id,
                    'Money_In',
                    CASE WHEN v_paid_amount >= v_total_price THEN 'Final Balance' ELSE 'Down Payment' END,
                    'Imported payment for ' || v_ref_code,
                    v_paid_amount,
                    v_event_date,
                    p_admin_id
                );
            END IF;

            v_imp_bookings := v_imp_bookings + 1;
        END LOOP;
    END IF;

    -- 2. Import Stock
    IF p_stock_json IS NOT NULL AND jsonb_typeof(p_stock_json) = 'array' THEN
        FOR v_s IN SELECT * FROM jsonb_array_elements(p_stock_json)
        LOOP
            v_item_name := TRIM(COALESCE(v_s->>'item_name', ''));
            IF v_item_name = '' THEN
                CONTINUE;
            END IF;
            v_category  := COALESCE(NULLIF(TRIM(COALESCE(v_s->>'category', '')), ''), 'General');
            v_unit      := COALESCE(NULLIF(TRIM(COALESCE(v_s->>'unit_of_measure', '')), ''), 'pcs');
            v_qty       := GREATEST(COALESCE((v_s->>'quantity')::NUMERIC(12,2), 0), 0);
            v_threshold := GREATEST(COALESCE((v_s->>'reorder_threshold')::NUMERIC(12,2), 0), 0);

            SELECT id, current_stock INTO v_inv_id, v_new_stock
              FROM inventory_items
             WHERE LOWER(item_name) = LOWER(v_item_name)
             LIMIT 1;

            IF v_inv_id IS NULL THEN
                INSERT INTO inventory_items (item_name, category, unit_of_measure, current_stock, reorder_threshold, is_active)
                VALUES (v_item_name, v_category, v_unit, v_qty, v_threshold, TRUE)
                RETURNING id, current_stock INTO v_inv_id, v_new_stock;
            ELSE
                v_new_stock := v_new_stock + v_qty;
                UPDATE inventory_items
                   SET current_stock = v_new_stock
                 WHERE id = v_inv_id;
            END IF;

            IF v_qty > 0 THEN
                INSERT INTO inventory_logs (
                    inventory_item_id, change_type, quantity_change, resulting_stock, admin_id, remarks
                )
                VALUES (
                    v_inv_id, 'Stock_In', v_qty, v_new_stock, p_admin_id, 'Historical Excel import'
                );
            END IF;

            v_imp_stock := v_imp_stock + 1;
        END LOOP;
    END IF;

    -- 3. Import Expenses
    IF p_expenses_json IS NOT NULL AND jsonb_typeof(p_expenses_json) = 'array' THEN
        FOR v_e IN SELECT * FROM jsonb_array_elements(p_expenses_json)
        LOOP
            v_exp_date := (v_e->>'transaction_date')::DATE;
            v_exp_cat  := COALESCE(NULLIF(TRIM(COALESCE(v_e->>'category', '')), ''), 'Ingredients');
            v_exp_desc := COALESCE(NULLIF(TRIM(COALESCE(v_e->>'description', '')), ''), 'Imported Expense');
            v_exp_amt  := COALESCE((v_e->>'amount')::NUMERIC(12,2), 0);

            IF v_exp_amt <= 0 THEN
                CONTINUE;
            END IF;

            INSERT INTO transactions_ledger (
                booking_id, transaction_type, category, description, amount, transaction_date, recorded_by_admin_id
            )
            VALUES (
                NULL, 'Money_Out', v_exp_cat, v_exp_desc, v_exp_amt, v_exp_date, p_admin_id
            );

            v_imp_exp := v_imp_exp + 1;
        END LOOP;
    END IF;

    o_imported_bookings  := v_imp_bookings;
    o_skipped_duplicates := v_skip_dups;
    o_imported_customers := v_imp_cust;
    o_imported_stock     := v_imp_stock;
    o_imported_expenses  := v_imp_exp;
END;
$$;


-- ============================================================================
-- QA Fix #4: Admin Package Create / Update / Toggle Procedures
-- ============================================================================

-- 18. Create or Update Package and Sync Package Tiers
CREATE OR REPLACE PROCEDURE sp_admin_save_package(
    p_id              BIGINT,
    p_name            TEXT,
    p_description     TEXT,
    p_inclusions_text TEXT,
    p_is_active       BOOLEAN,
    p_tiers_json      JSONB,
    INOUT o_package_id BIGINT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_name       TEXT := TRIM(COALESCE(p_name, ''));
    v_desc       TEXT := TRIM(COALESCE(p_description, ''));
    v_inclusions TEXT := TRIM(COALESCE(p_inclusions_text, ''));
    v_active     BOOLEAN := COALESCE(p_is_active, TRUE);
    v_pkg_id     BIGINT;
    v_tier       JSONB;
    v_pax        INTEGER;
    v_price      NUMERIC(12,2);
    v_kept_pax   INTEGER[] := ARRAY[]::INTEGER[];
BEGIN
    IF v_name = '' THEN
        RAISE EXCEPTION 'Package name is required.';
    END IF;
    IF p_tiers_json IS NULL OR jsonb_typeof(p_tiers_json) <> 'array' OR jsonb_array_length(p_tiers_json) = 0 THEN
        RAISE EXCEPTION 'At least one pax tier is required.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM packages p
        WHERE LOWER(p.name) = LOWER(v_name)
          AND (p_id IS NULL OR p.id <> p_id)
    ) THEN
        RAISE EXCEPTION 'A package named "%" already exists.', v_name;
    END IF;

    IF p_id IS NULL THEN
        INSERT INTO packages (name, description, inclusions_text, is_active)
        VALUES (v_name, v_desc, v_inclusions, v_active)
        RETURNING id INTO v_pkg_id;
    ELSE
        UPDATE packages
           SET name            = v_name,
               description     = v_desc,
               inclusions_text = v_inclusions,
               is_active       = v_active
         WHERE id = p_id
        RETURNING id INTO v_pkg_id;

        IF v_pkg_id IS NULL THEN
            RAISE EXCEPTION 'Package ID % not found.', p_id;
        END IF;
    END IF;

    FOR v_tier IN SELECT * FROM jsonb_array_elements(p_tiers_json)
    LOOP
        v_pax   := COALESCE((v_tier->>'pax_count')::INTEGER, 0);
        v_price := COALESCE((v_tier->>'price')::NUMERIC(12,2), -1);

        IF v_pax <= 0 OR v_pax > 2000 THEN
            RAISE EXCEPTION 'Tier pax_count must be between 1 and 2000.';
        END IF;
        IF v_price < 0 THEN
            RAISE EXCEPTION 'Tier price cannot be negative.';
        END IF;

        v_kept_pax := array_append(v_kept_pax, v_pax);

        INSERT INTO package_tiers (package_id, pax_count, price, is_active)
        VALUES (v_pkg_id, v_pax, v_price, TRUE)
        ON CONFLICT (package_id, pax_count) DO UPDATE
        SET price     = EXCLUDED.price,
            is_active = TRUE;
    END LOOP;

    -- Deactivate tiers removed from the submitted list (preserves FK history on booking_items)
    UPDATE package_tiers
       SET is_active = FALSE
     WHERE package_id = v_pkg_id
       AND NOT (pax_count = ANY(v_kept_pax));

    o_package_id := v_pkg_id;
END;
$$;

-- 19. Toggle Package Active Status
CREATE OR REPLACE PROCEDURE sp_admin_toggle_package_status(
    p_id              BIGINT,
    p_is_active       BOOLEAN,
    INOUT o_is_active BOOLEAN DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_updated BOOLEAN;
BEGIN
    UPDATE packages
       SET is_active = COALESCE(p_is_active, NOT is_active)
     WHERE id = p_id
    RETURNING is_active INTO v_updated;

    IF v_updated IS NULL THEN
        RAISE EXCEPTION 'Package ID % not found.', p_id;
    END IF;

    o_is_active := v_updated;
END;
$$;

-- 20. Save Platform Site Settings (Admin ONLY)
CREATE OR REPLACE PROCEDURE sp_save_site_settings(
    p_business_name          TEXT,
    p_tagline                TEXT,
    p_contact_mobile         TEXT,
    p_contact_email          TEXT,
    p_payment_number         TEXT,
    p_down_payment_rate      NUMERIC,
    p_prep_lead_days         INTEGER,
    p_stock_alert_min_days   INTEGER,
    p_stock_alert_max_days   INTEGER,
    p_default_daily_capacity INTEGER,
    p_admin_id               BIGINT,
    p_payment_channels       JSONB DEFAULT '[]'::JSONB,
    INOUT o_updated_at       TIMESTAMPTZ DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_biz_name    TEXT := TRIM(COALESCE(p_business_name, ''));
    v_tagline     TEXT := TRIM(COALESCE(p_tagline, ''));
    v_mobile      TEXT := TRIM(COALESCE(p_contact_mobile, ''));
    v_email       TEXT := LOWER(TRIM(COALESCE(p_contact_email, '')));
    v_pay_num     TEXT := TRIM(COALESCE(p_payment_number, ''));
BEGIN
    IF v_biz_name = '' OR LENGTH(v_biz_name) > 160 THEN
        RAISE EXCEPTION 'Business name is required (max 160 characters).';
    END IF;
    IF LENGTH(v_tagline) > 255 THEN
        RAISE EXCEPTION 'Tagline must be at most 255 characters.';
    END IF;
    IF v_mobile = '' OR LENGTH(v_mobile) > 40 THEN
        RAISE EXCEPTION 'Contact mobile is required (max 40 characters).';
    END IF;
    IF v_email = '' OR LENGTH(v_email) > 160 OR v_email !~* '^[^@\s]+@[^@\s]+\.[^@\s]+$' THEN
        RAISE EXCEPTION 'A valid contact email address is required.';
    END IF;
    IF v_pay_num = '' OR LENGTH(v_pay_num) > 60 THEN
        RAISE EXCEPTION 'GCash / Maya payment number is required (max 60 characters).';
    END IF;
    IF p_down_payment_rate IS NULL OR p_down_payment_rate < 0.10 OR p_down_payment_rate > 1.00 THEN
        RAISE EXCEPTION 'Down payment rate must be between 0.10 and 1.00 (10%% to 100%%).';
    END IF;
    IF p_prep_lead_days IS NULL OR p_prep_lead_days < 0 OR p_prep_lead_days > 30 THEN
        RAISE EXCEPTION 'Prep lead days must be between 0 and 30.';
    END IF;
    IF p_stock_alert_min_days IS NULL OR p_stock_alert_min_days < 1 OR p_stock_alert_min_days > 14 THEN
        RAISE EXCEPTION 'Stock alert min days must be between 1 and 14.';
    END IF;
    IF p_stock_alert_max_days IS NULL OR p_stock_alert_max_days < p_stock_alert_min_days OR p_stock_alert_max_days > 30 THEN
        RAISE EXCEPTION 'Stock alert max days must be between min days and 30.';
    END IF;
    IF p_default_daily_capacity IS NULL OR p_default_daily_capacity < 1 OR p_default_daily_capacity > 20 THEN
        RAISE EXCEPTION 'Default daily capacity must be between 1 and 20.';
    END IF;

    INSERT INTO site_settings (
        id,
        business_name,
        tagline,
        contact_mobile,
        contact_email,
        payment_number,
        down_payment_rate,
        prep_lead_days,
        stock_alert_min_days,
        stock_alert_max_days,
        default_daily_capacity,
        payment_channels,
        updated_by_admin_id
    )
    VALUES (
        1,
        v_biz_name,
        v_tagline,
        v_mobile,
        v_email,
        v_pay_num,
        ROUND(p_down_payment_rate, 2),
        p_prep_lead_days,
        p_stock_alert_min_days,
        p_stock_alert_max_days,
        p_default_daily_capacity,
        COALESCE(p_payment_channels, '[]'::JSONB),
        p_admin_id
    )
    ON CONFLICT (id) DO UPDATE
    SET business_name          = EXCLUDED.business_name,
        tagline                = EXCLUDED.tagline,
        contact_mobile         = EXCLUDED.contact_mobile,
        contact_email          = EXCLUDED.contact_email,
        payment_number         = EXCLUDED.payment_number,
        down_payment_rate      = EXCLUDED.down_payment_rate,
        prep_lead_days         = EXCLUDED.prep_lead_days,
        stock_alert_min_days   = EXCLUDED.stock_alert_min_days,
        stock_alert_max_days   = EXCLUDED.stock_alert_max_days,
        default_daily_capacity = EXCLUDED.default_daily_capacity,
        payment_channels       = EXCLUDED.payment_channels,
        updated_by_admin_id    = EXCLUDED.updated_by_admin_id,
        updated_at             = CURRENT_TIMESTAMP
    RETURNING updated_at INTO o_updated_at;
END;
$$;


-- 22. Mark Unpaid Down-Payment Reminder Email Sent
CREATE OR REPLACE PROCEDURE sp_mark_dp_reminder_sent(p_booking_id INTEGER)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    IF p_booking_id IS NULL OR p_booking_id <= 0 THEN
        RAISE EXCEPTION 'Valid booking ID is required.';
    END IF;

    UPDATE bookings
       SET dp_reminder_sent_at = NOW()
     WHERE id = p_booking_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Booking not found (id=%).', p_booking_id;
    END IF;
END;
$$;


-- 23. Create or Update Optional Add-on and Sync Add-on Tiers
CREATE OR REPLACE PROCEDURE sp_admin_save_addon(
    p_id              BIGINT,
    p_name            TEXT,
    p_description     TEXT,
    p_is_active       BOOLEAN,
    p_tiers_json      JSONB,
    INOUT o_addon_id  BIGINT DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_name         TEXT := TRIM(COALESCE(p_name, ''));
    v_desc         TEXT := TRIM(COALESCE(p_description, ''));
    v_active       BOOLEAN := COALESCE(p_is_active, TRUE);
    v_addon_id     BIGINT;
    v_tier         JSONB;
    v_pax_label    TEXT;
    v_price        NUMERIC(12,2);
    v_kept_labels  TEXT[] := ARRAY[]::TEXT[];
    v_kept_lower   TEXT[] := ARRAY[]::TEXT[];
BEGIN
    IF v_name = '' THEN
        RAISE EXCEPTION 'Add-on name is required.';
    END IF;
    IF LENGTH(v_name) > 120 THEN
        RAISE EXCEPTION 'Add-on name must not exceed 120 characters.';
    END IF;
    IF LENGTH(v_desc) > 1000 THEN
        RAISE EXCEPTION 'Add-on description must not exceed 1000 characters.';
    END IF;
    IF p_tiers_json IS NULL OR jsonb_typeof(p_tiers_json) <> 'array' OR jsonb_array_length(p_tiers_json) = 0 THEN
        RAISE EXCEPTION 'At least one pricing tier is required.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM addons a
        WHERE LOWER(a.name) = LOWER(v_name)
          AND (p_id IS NULL OR a.id <> p_id)
    ) THEN
        RAISE EXCEPTION 'An add-on named "%" already exists.', v_name;
    END IF;

    IF p_id IS NULL THEN
        INSERT INTO addons (name, description, is_active)
        VALUES (v_name, v_desc, v_active)
        RETURNING id INTO v_addon_id;
    ELSE
        UPDATE addons
           SET name        = v_name,
               description = v_desc,
               is_active   = v_active
         WHERE id = p_id
        RETURNING id INTO v_addon_id;

        IF v_addon_id IS NULL THEN
            RAISE EXCEPTION 'Add-on ID % not found.', p_id;
        END IF;
    END IF;

    FOR v_tier IN SELECT * FROM jsonb_array_elements(p_tiers_json)
    LOOP
        v_pax_label := TRIM(COALESCE(v_tier->>'pax_label', ''));
        v_price     := COALESCE((v_tier->>'price')::NUMERIC(12,2), -1);

        IF v_pax_label = '' THEN
            RAISE EXCEPTION 'Each tier requires a non-empty option / pax label.';
        END IF;
        IF LENGTH(v_pax_label) > 80 THEN
            RAISE EXCEPTION 'Tier option / pax label must not exceed 80 characters.';
        END IF;
        IF LOWER(v_pax_label) = ANY(v_kept_lower) THEN
            RAISE EXCEPTION 'Duplicate tier option "%". Each tier option must be unique.', v_pax_label;
        END IF;
        IF v_price < 0 THEN
            RAISE EXCEPTION 'Tier price cannot be negative.';
        END IF;

        v_kept_labels := array_append(v_kept_labels, v_pax_label);
        v_kept_lower  := array_append(v_kept_lower, LOWER(v_pax_label));

        INSERT INTO addon_tiers (addon_id, pax_label, price, is_active)
        VALUES (v_addon_id, v_pax_label, v_price, TRUE)
        ON CONFLICT (addon_id, pax_label) DO UPDATE
        SET price     = EXCLUDED.price,
            is_active = TRUE;
    END LOOP;

    -- Deactivate tiers removed from the submitted list (preserves FK history on booking_items)
    UPDATE addon_tiers
       SET is_active = FALSE
     WHERE addon_id = v_addon_id
       AND NOT (pax_label = ANY(v_kept_labels));

    o_addon_id := v_addon_id;
END;
$$;


-- 24. Toggle Optional Add-on Active Status
CREATE OR REPLACE PROCEDURE sp_admin_toggle_addon_status(
    p_id              BIGINT,
    p_is_active       BOOLEAN,
    INOUT o_is_active BOOLEAN DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_updated BOOLEAN;
BEGIN
    UPDATE addons
       SET is_active = COALESCE(p_is_active, NOT is_active)
     WHERE id = p_id
    RETURNING is_active INTO v_updated;

    IF v_updated IS NULL THEN
        RAISE EXCEPTION 'Add-on ID % not found.', p_id;
    END IF;

    o_is_active := v_updated;
END;
$$;
