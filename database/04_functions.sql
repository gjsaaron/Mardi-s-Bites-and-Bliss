-- ============================================================================
-- 04_functions.sql — Read/Search/Report Stored Functions (Rubric #3)
-- ============================================================================

-- 1. Active Grazing Packages with Nested Active Tiers
CREATE OR REPLACE FUNCTION fn_get_catalog_packages()
RETURNS TABLE (
    id              BIGINT,
    name            VARCHAR(120),
    description     TEXT,
    inclusions_text TEXT,
    sort_order      INTEGER,
    tiers           JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        p.id,
        p.name,
        p.description,
        p.inclusions_text,
        p.sort_order,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', pt.id,
                        'pax_count', pt.pax_count,
                        'price', pt.price
                    )
                    ORDER BY pt.pax_count ASC
                )
                FROM package_tiers pt
                WHERE pt.package_id = p.id
                  AND pt.is_active = TRUE
            ),
            '[]'::JSONB
        ) AS tiers
    FROM packages p
    WHERE p.is_active = TRUE
    ORDER BY p.sort_order ASC, p.id ASC;
$$;

-- 2. Active Add-ons with Nested Active Tiers
CREATE OR REPLACE FUNCTION fn_get_catalog_addons()
RETURNS TABLE (
    id          BIGINT,
    name        VARCHAR(120),
    description TEXT,
    sort_order  INTEGER,
    tiers       JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        a.id,
        a.name,
        a.description,
        a.sort_order,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', at.id,
                        'pax_label', at.pax_label,
                        'price', at.price
                    )
                    ORDER BY at.price ASC, at.id ASC
                )
                FROM addon_tiers at
                WHERE at.addon_id = a.id
                  AND at.is_active = TRUE
            ),
            '[]'::JSONB
        ) AS tiers
    FROM addons a
    WHERE a.is_active = TRUE
    ORDER BY a.sort_order ASC, a.id ASC;
$$;

-- 3. Monthly Calendar Availability (generate_series across every date in month)
CREATE OR REPLACE FUNCTION fn_get_month_availability(
    p_year  INTEGER,
    p_month INTEGER
)
RETURNS TABLE (
    calendar_date   DATE,
    max_events      INTEGER,
    confirmed_count INTEGER,
    remaining_slots INTEGER,
    is_available    BOOLEAN
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_start_date     DATE;
    v_end_date       DATE;
    v_prep_lead_days INTEGER;
    v_default_cap    INTEGER;
    v_earliest_date  DATE;
BEGIN
    IF p_year IS NULL OR p_year < 2000 OR p_year > 2100 THEN
        RAISE EXCEPTION 'Year must be between 2000 and 2100.';
    END IF;
    IF p_month IS NULL OR p_month < 1 OR p_month > 12 THEN
        RAISE EXCEPTION 'Month must be between 1 and 12.';
    END IF;

    SELECT COALESCE(ss.prep_lead_days, 3), COALESCE(ss.default_daily_capacity, 3)
      INTO v_prep_lead_days, v_default_cap
      FROM site_settings ss
     WHERE ss.id = 1;

    v_prep_lead_days := COALESCE(v_prep_lead_days, 3);
    v_default_cap    := COALESCE(v_default_cap, 3);
    v_earliest_date  := (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Manila')::DATE
                        + CASE WHEN v_prep_lead_days > 0 THEN (v_prep_lead_days + 1) ELSE 0 END;

    v_start_date := make_date(p_year, p_month, 1);
    v_end_date   := (v_start_date + INTERVAL '1 month - 1 day')::DATE;

    RETURN QUERY
    WITH days AS (
        SELECT gs::DATE AS d
        FROM generate_series(v_start_date, v_end_date, INTERVAL '1 day') AS gs
    ),
    booked AS (
        SELECT b.event_date, COUNT(*)::INTEGER AS cnt
        FROM bookings b
        WHERE b.event_date BETWEEN v_start_date AND v_end_date
          AND b.status IN ('Confirmed', 'Completed')
        GROUP BY b.event_date
    )
    SELECT
        days.d AS calendar_date,
        COALESCE(dc.max_events, v_default_cap) AS max_events,
        COALESCE(booked.cnt, 0) AS confirmed_count,
        GREATEST(COALESCE(dc.max_events, v_default_cap) - COALESCE(booked.cnt, 0), 0) AS remaining_slots,
        (
            days.d >= v_earliest_date
            AND COALESCE(dc.max_events, v_default_cap) > 0
            AND COALESCE(booked.cnt, 0) < COALESCE(dc.max_events, v_default_cap)
        ) AS is_available
    FROM days
    LEFT JOIN daily_capacities dc ON dc.calendar_date = days.d
    LEFT JOIN booked ON booked.event_date = days.d
    ORDER BY days.d ASC;
END;
$$;

-- 4. Public Booking Reference Tracker (requires reference_code + phone or email)
DROP FUNCTION IF EXISTS fn_track_booking(TEXT, TEXT);
CREATE OR REPLACE FUNCTION fn_track_booking(
    p_reference_code TEXT,
    p_contact        TEXT
)
RETURNS TABLE (
    booking_id            BIGINT,
    reference_code        VARCHAR(32),
    client_name           VARCHAR(160),
    customer_email        VARCHAR(160),
    status                VARCHAR(30),
    event_type            VARCHAR(100),
    event_date            DATE,
    event_time            TIME,
    event_location        TEXT,
    special_requests      TEXT,
    promo_notes           TEXT,
    custom_package_label  VARCHAR(150),
    custom_pax_label      VARCHAR(100),
    total_price           NUMERIC(12,2),
    down_payment_verified NUMERIC(12,2),
    amount_paid_total     NUMERIC(12,2),
    balance_due           NUMERIC(12,2),
    is_fully_paid         BOOLEAN,
    items                 JSONB,
    proofs                JSONB
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_ref         TEXT;
    v_email_norm  TEXT;
    v_phone_digits TEXT;
    v_phone_norm  TEXT;
BEGIN
    v_ref := LOWER(TRIM(COALESCE(p_reference_code, '')));
    v_email_norm := LOWER(TRIM(COALESCE(p_contact, '')));

    IF v_ref = '' OR v_email_norm = '' THEN
        RETURN;
    END IF;

    v_phone_digits := regexp_replace(COALESCE(p_contact, ''), '\D+', '', 'g');
    IF v_phone_digits ~ '^639[0-9]{9}$' THEN
        v_phone_norm := '0' || substr(v_phone_digits, 3);
    ELSE
        v_phone_norm := v_phone_digits;
    END IF;

    RETURN QUERY
    SELECT
        b.id AS booking_id,
        b.reference_code,
        c.full_name AS client_name,
        c.email AS customer_email,
        b.status,
        b.event_type,
        b.event_date,
        b.event_time,
        b.event_location,
        b.special_requests,
        b.promo_notes,
        b.custom_package_label,
        b.custom_pax_label,
        b.total_price,
        b.down_payment_verified,
        b.amount_paid_total,
        b.balance_due,
        b.is_fully_paid,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', bi.id,
                        'item_type', bi.item_type,
                        'label', CASE
                            WHEN bi.item_type = 'Package' THEN p.name || ' (' || pt.pax_count || ' pax)'
                            WHEN bi.item_type = 'Addon' THEN a.name || ' (' || at.pax_label || ')'
                            ELSE COALESCE(bi.custom_label, 'Custom Package')
                        END,
                        'quantity', bi.quantity,
                        'unit_price', bi.unit_price,
                        'line_total', bi.line_total
                    )
                    ORDER BY bi.id ASC
                )
                FROM booking_items bi
                LEFT JOIN package_tiers pt ON pt.id = bi.package_tier_id
                LEFT JOIN packages p ON p.id = pt.package_id
                LEFT JOIN addon_tiers at ON at.id = bi.addon_tier_id
                LEFT JOIN addons a ON a.id = at.addon_id
                WHERE bi.booking_id = b.id
            ),
            '[]'::JSONB
        ) AS items,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', pp.id,
                        'payment_stage', pp.payment_stage,
                        'amount_claimed', pp.amount_claimed,
                        'reference_number', pp.reference_number,
                        'verification_status', pp.verification_status,
                        'verified_amount', pp.verified_amount,
                        'rejection_reason', pp.rejection_reason,
                        'uploaded_at', pp.uploaded_at
                    )
                    ORDER BY pp.uploaded_at DESC, pp.id DESC
                )
                FROM payment_proofs pp
                WHERE pp.booking_id = b.id
            ),
            '[]'::JSONB
        ) AS proofs
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE LOWER(b.reference_code) = v_ref
      AND (
          (v_phone_norm <> '' AND c.phone_normalized = v_phone_norm)
          OR (c.email IS NOT NULL AND LOWER(c.email) = v_email_norm)
      )
    LIMIT 1;
END;
$$;


-- ============================================================================
-- Slice 3: Admin Read Functions (mardis_admin_role ONLY)
-- ============================================================================

-- 5. Admin Authentication Lookup
CREATE OR REPLACE FUNCTION fn_get_admin_by_email(p_email TEXT)
RETURNS TABLE (
    id            BIGINT,
    name          VARCHAR(120),
    email         VARCHAR(160),
    password_hash VARCHAR(255)
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT a.id, a.name, a.email, a.password_hash
    FROM admins a
    WHERE LOWER(a.email) = LOWER(TRIM(COALESCE(p_email, '')))
      AND a.is_active = TRUE
    LIMIT 1;
$$;

-- 6. Admin Master Calendar (Full Month with Per-Day Events)
CREATE OR REPLACE FUNCTION fn_get_admin_calendar(
    p_year  INTEGER,
    p_month INTEGER
)
RETURNS TABLE (
    calendar_date   DATE,
    max_events      INTEGER,
    capacity_note   VARCHAR(255),
    confirmed_count INTEGER,
    pending_count   INTEGER,
    events          JSONB
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_start_date  DATE;
    v_end_date    DATE;
    v_default_cap INTEGER;
BEGIN
    IF p_year IS NULL OR p_year < 2000 OR p_year > 2100 THEN
        RAISE EXCEPTION 'Year must be between 2000 and 2100.';
    END IF;
    IF p_month IS NULL OR p_month < 1 OR p_month > 12 THEN
        RAISE EXCEPTION 'Month must be between 1 and 12.';
    END IF;

    SELECT COALESCE(ss.default_daily_capacity, 3)
      INTO v_default_cap
      FROM site_settings ss
     WHERE ss.id = 1;
    v_default_cap := COALESCE(v_default_cap, 3);

    v_start_date := make_date(p_year, p_month, 1);
    v_end_date   := (v_start_date + INTERVAL '1 month - 1 day')::DATE;

    RETURN QUERY
    WITH days AS (
        SELECT gs::DATE AS d
        FROM generate_series(v_start_date, v_end_date, INTERVAL '1 day') AS gs
    ),
    day_bookings AS (
        SELECT
            b.event_date,
            COUNT(*) FILTER (WHERE b.status IN ('Confirmed', 'Completed'))::INTEGER AS confirmed_cnt,
            COUNT(*) FILTER (WHERE b.status IN ('Pending Review', 'Quote Sent', 'Awaiting Down Payment'))::INTEGER AS pending_cnt,
            jsonb_agg(
                jsonb_build_object(
                    'id', b.id,
                    'reference_code', b.reference_code,
                    'client_name', c.full_name,
                    'event_type', b.event_type,
                    'event_time', b.event_time,
                    'status', b.status,
                    'total_price', b.total_price,
                    'balance_due', b.balance_due,
                    'special_requests', b.special_requests,
                    'promo_notes', b.promo_notes
                )
                ORDER BY b.event_time ASC NULLS LAST, b.id ASC
            ) AS events_json
        FROM bookings b
        JOIN customers c ON c.id = b.customer_id
        WHERE b.event_date BETWEEN v_start_date AND v_end_date
          AND b.status NOT IN ('Cancelled', 'Rejected')
        GROUP BY b.event_date
    )
    SELECT
        days.d AS calendar_date,
        COALESCE(dc.max_events, v_default_cap) AS max_events,
        dc.note AS capacity_note,
        COALESCE(db.confirmed_cnt, 0) AS confirmed_count,
        COALESCE(db.pending_cnt, 0) AS pending_count,
        COALESCE(db.events_json, '[]'::JSONB) AS events
    FROM days
    LEFT JOIN daily_capacities dc ON dc.calendar_date = days.d
    LEFT JOIN day_bookings db ON db.event_date = days.d
    ORDER BY days.d ASC;
END;
$$;

-- 7. Paginated Admin Bookings List
CREATE OR REPLACE FUNCTION fn_list_admin_bookings(
    p_status    TEXT DEFAULT NULL,
    p_date_from DATE DEFAULT NULL,
    p_date_to   DATE DEFAULT NULL,
    p_search    TEXT DEFAULT NULL,
    p_limit     INTEGER DEFAULT 20,
    p_offset    INTEGER DEFAULT 0
)
RETURNS TABLE (
    id                    BIGINT,
    reference_code        VARCHAR(32),
    customer_id           BIGINT,
    client_name           VARCHAR(160),
    phone_normalized      VARCHAR(32),
    email                 VARCHAR(160),
    is_repeat_customer    BOOLEAN,
    event_type            VARCHAR(100),
    event_date            DATE,
    event_time            TIME,
    event_location        TEXT,
    booking_source        VARCHAR(30),
    status                VARCHAR(30),
    total_price           NUMERIC(12,2),
    down_payment_verified NUMERIC(12,2),
    amount_paid_total     NUMERIC(12,2),
    balance_due           NUMERIC(12,2),
    is_fully_paid         BOOLEAN,
    created_at            TIMESTAMPTZ,
    total_count           BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_status TEXT := NULLIF(TRIM(COALESCE(p_status, '')), '');
    v_search TEXT := NULLIF(LOWER(TRIM(COALESCE(p_search, ''))), '');
    v_limit  INTEGER := LEAST(GREATEST(COALESCE(p_limit, 20), 1), 100);
    v_offset INTEGER := GREATEST(COALESCE(p_offset, 0), 0);
BEGIN
    RETURN QUERY
    SELECT
        b.id,
        b.reference_code,
        b.customer_id,
        c.full_name AS client_name,
        c.phone_normalized,
        c.email,
        c.is_repeat_customer,
        b.event_type,
        b.event_date,
        b.event_time,
        b.event_location,
        b.booking_source,
        b.status,
        b.total_price,
        b.down_payment_verified,
        b.amount_paid_total,
        b.balance_due,
        b.is_fully_paid,
        b.created_at,
        COUNT(*) OVER()::BIGINT AS total_count
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE (v_status IS NULL OR b.status = v_status)
      AND (p_date_from IS NULL OR b.event_date >= p_date_from)
      AND (p_date_to IS NULL OR b.event_date <= p_date_to)
      AND (
          v_search IS NULL
          OR LOWER(b.reference_code) LIKE '%' || v_search || '%'
          OR LOWER(c.full_name) LIKE '%' || v_search || '%'
          OR c.phone_raw LIKE '%' || v_search || '%'
          OR c.phone_normalized LIKE '%' || v_search || '%'
          OR LOWER(b.event_location) LIKE '%' || v_search || '%'
          OR LOWER(b.event_type) LIKE '%' || v_search || '%'
      )
    ORDER BY b.event_date DESC, b.created_at DESC, b.id DESC
    LIMIT v_limit OFFSET v_offset;
END;
$$;

-- 8. Admin Full Booking Detail + Customer + Items + Proofs + Competing Inquiries
CREATE OR REPLACE FUNCTION fn_get_booking_detail(p_booking_id BIGINT)
RETURNS TABLE (
    id                    BIGINT,
    reference_code        VARCHAR(32),
    event_type            VARCHAR(100),
    event_date            DATE,
    event_time            TIME,
    event_location        TEXT,
    booking_source        VARCHAR(30),
    status                VARCHAR(30),
    special_requests      TEXT,
    promo_notes           TEXT,
    custom_package_label  VARCHAR(150),
    custom_pax_label      VARCHAR(100),
    total_price           NUMERIC(12,2),
    down_payment_verified NUMERIC(12,2),
    amount_paid_total     NUMERIC(12,2),
    balance_due           NUMERIC(12,2),
    is_fully_paid         BOOLEAN,
    created_at            TIMESTAMPTZ,
    updated_at            TIMESTAMPTZ,
    customer              JSONB,
    items                 JSONB,
    proofs                JSONB,
    competing_inquiries   JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        b.id,
        b.reference_code,
        b.event_type,
        b.event_date,
        b.event_time,
        b.event_location,
        b.booking_source,
        b.status,
        b.special_requests,
        b.promo_notes,
        b.custom_package_label,
        b.custom_pax_label,
        b.total_price,
        b.down_payment_verified,
        b.amount_paid_total,
        b.balance_due,
        b.is_fully_paid,
        b.created_at,
        b.updated_at,
        jsonb_build_object(
            'id', c.id,
            'full_name', c.full_name,
            'phone_raw', c.phone_raw,
            'phone_normalized', c.phone_normalized,
            'email', c.email,
            'total_bookings_count', c.total_bookings_count,
            'is_repeat_customer', c.is_repeat_customer
        ) AS customer,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', bi.id,
                        'item_type', bi.item_type,
                        'package_tier_id', bi.package_tier_id,
                        'addon_tier_id', bi.addon_tier_id,
                        'label', CASE
                            WHEN bi.item_type = 'Package' THEN p.name || ' (' || pt.pax_count || ' pax)'
                            WHEN bi.item_type = 'Addon' THEN a.name || ' (' || at.pax_label || ')'
                            ELSE COALESCE(bi.custom_label, 'Custom Package')
                        END,
                        'quantity', bi.quantity,
                        'unit_price', bi.unit_price,
                        'line_total', bi.line_total
                    )
                    ORDER BY bi.id ASC
                )
                FROM booking_items bi
                LEFT JOIN package_tiers pt ON pt.id = bi.package_tier_id
                LEFT JOIN packages p ON p.id = pt.package_id
                LEFT JOIN addon_tiers at ON at.id = bi.addon_tier_id
                LEFT JOIN addons a ON a.id = at.addon_id
                WHERE bi.booking_id = b.id
            ),
            '[]'::JSONB
        ) AS items,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', pp.id,
                        'payment_stage', pp.payment_stage,
                        'amount_claimed', pp.amount_claimed,
                        'reference_number', pp.reference_number,
                        'verification_status', pp.verification_status,
                        'verified_amount', pp.verified_amount,
                        'rejection_reason', pp.rejection_reason,
                        'verified_by_admin_id', pp.verified_by_admin_id,
                        'verified_at', pp.verified_at,
                        'uploaded_at', pp.uploaded_at
                    )
                    ORDER BY pp.uploaded_at DESC, pp.id DESC
                )
                FROM payment_proofs pp
                WHERE pp.booking_id = b.id
            ),
            '[]'::JSONB
        ) AS proofs,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', cb.id,
                        'reference_code', cb.reference_code,
                        'client_name', cc.full_name,
                        'event_type', cb.event_type,
                        'event_time', cb.event_time,
                        'status', cb.status
                    )
                    ORDER BY cb.event_time ASC NULLS LAST, cb.id ASC
                )
                FROM bookings cb
                JOIN customers cc ON cc.id = cb.customer_id
                WHERE cb.event_date = b.event_date
                  AND cb.id <> b.id
                  AND cb.status NOT IN ('Cancelled', 'Rejected')
            ),
            '[]'::JSONB
        ) AS competing_inquiries
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE b.id = p_booking_id
    LIMIT 1;
$$;

-- 9. Secure Payment Proof File Path Lookup
CREATE OR REPLACE FUNCTION fn_get_payment_proof_path(p_proof_id BIGINT)
RETURNS TABLE (
    id                 BIGINT,
    booking_id         BIGINT,
    receipt_image_path VARCHAR(255)
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT pp.id, pp.booking_id, pp.file_path AS receipt_image_path
    FROM payment_proofs pp
    WHERE pp.id = p_proof_id
    LIMIT 1;
$$;

-- 10. Event Prep Sheet (Header + Inclusions + Required Consumables)
CREATE OR REPLACE FUNCTION fn_get_event_prep_sheet(p_booking_id BIGINT)
RETURNS TABLE (
    booking_id           BIGINT,
    reference_code       VARCHAR(32),
    client_name          VARCHAR(160),
    phone_raw            VARCHAR(40),
    phone_normalized     VARCHAR(32),
    event_date           DATE,
    event_time           TIME,
    event_location       TEXT,
    event_type           VARCHAR(100),
    special_requests     TEXT,
    promo_notes          TEXT,
    status               VARCHAR(30),
    items                JSONB,
    required_consumables JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        b.id AS booking_id,
        b.reference_code,
        c.full_name AS client_name,
        c.phone_raw,
        c.phone_normalized,
        b.event_date,
        b.event_time,
        b.event_location,
        b.event_type,
        b.special_requests,
        b.promo_notes,
        b.status,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', bi.id,
                        'item_type', bi.item_type,
                        'label', CASE
                            WHEN bi.item_type = 'Package' THEN p.name || ' (' || pt.pax_count || ' pax)'
                            WHEN bi.item_type = 'Addon' THEN a.name || ' (' || at.pax_label || ')'
                            ELSE COALESCE(bi.custom_label, 'Custom Package')
                        END,
                        'description', COALESCE(p.description, a.description, ''),
                        'inclusions_text', COALESCE(p.inclusions_text, ''),
                        'quantity', bi.quantity
                    )
                    ORDER BY bi.id ASC
                )
                FROM booking_items bi
                LEFT JOIN package_tiers pt ON pt.id = bi.package_tier_id
                LEFT JOIN packages p ON p.id = pt.package_id
                LEFT JOIN addon_tiers at ON at.id = bi.addon_tier_id
                LEFT JOIN addons a ON a.id = at.addon_id
                WHERE bi.booking_id = b.id
            ),
            '[]'::JSONB
        ) AS items,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'inventory_item_id', cons.inventory_item_id,
                        'item_name', cons.item_name,
                        'unit_of_measure', cons.unit_of_measure,
                        'required_quantity', cons.req_qty,
                        'current_stock', cons.current_stock
                    )
                    ORDER BY cons.item_name ASC
                )
                FROM (
                    SELECT
                        ii.id AS inventory_item_id,
                        ii.item_name,
                        ii.unit_of_measure,
                        ii.current_stock,
                        SUM(pcm.required_quantity * bi.quantity) AS req_qty
                    FROM booking_items bi
                    JOIN package_consumable_mappings pcm
                      ON (pcm.package_tier_id = bi.package_tier_id AND bi.package_tier_id IS NOT NULL)
                      OR (pcm.addon_tier_id = bi.addon_tier_id AND bi.addon_tier_id IS NOT NULL)
                    JOIN inventory_items ii ON ii.id = pcm.inventory_item_id
                    WHERE bi.booking_id = b.id
                    GROUP BY ii.id, ii.item_name, ii.unit_of_measure, ii.current_stock
                ) cons
            ),
            '[]'::JSONB
        ) AS required_consumables
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE b.id = p_booking_id
    LIMIT 1;
$$;

-- 11. Paginated Customer Directory
CREATE OR REPLACE FUNCTION fn_list_customers(
    p_repeat_only BOOLEAN DEFAULT FALSE,
    p_search      TEXT DEFAULT NULL,
    p_limit       INTEGER DEFAULT 20,
    p_offset      INTEGER DEFAULT 0
)
RETURNS TABLE (
    id                   BIGINT,
    full_name            VARCHAR(160),
    phone_normalized     VARCHAR(32),
    email                VARCHAR(160),
    total_bookings_count INTEGER,
    is_repeat_customer   BOOLEAN,
    total_count          BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_search TEXT := NULLIF(LOWER(TRIM(COALESCE(p_search, ''))), '');
    v_limit  INTEGER := LEAST(GREATEST(COALESCE(p_limit, 20), 1), 100);
    v_offset INTEGER := GREATEST(COALESCE(p_offset, 0), 0);
BEGIN
    RETURN QUERY
    SELECT
        c.id,
        c.full_name,
        c.phone_normalized,
        c.email,
        c.total_bookings_count,
        c.is_repeat_customer,
        COUNT(*) OVER()::BIGINT AS total_count
    FROM customers c
    WHERE (COALESCE(p_repeat_only, FALSE) = FALSE OR c.is_repeat_customer = TRUE)
      AND (
          v_search IS NULL
          OR LOWER(c.full_name) LIKE '%' || v_search || '%'
          OR c.phone_raw LIKE '%' || v_search || '%'
          OR c.phone_normalized LIKE '%' || v_search || '%'
          OR (c.email IS NOT NULL AND LOWER(c.email) LIKE '%' || v_search || '%')
      )
    ORDER BY c.total_bookings_count DESC, c.id DESC
    LIMIT v_limit OFFSET v_offset;
END;
$$;

-- 12. Customer Detail with Chronological Booking History
CREATE OR REPLACE FUNCTION fn_get_customer_detail(p_customer_id BIGINT)
RETURNS TABLE (
    id                   BIGINT,
    full_name            VARCHAR(160),
    phone_raw            VARCHAR(40),
    phone_normalized     VARCHAR(32),
    email                VARCHAR(160),
    total_bookings_count INTEGER,
    is_repeat_customer   BOOLEAN,
    created_at           TIMESTAMPTZ,
    bookings             JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        c.id,
        c.full_name,
        c.phone_raw,
        c.phone_normalized,
        c.email,
        c.total_bookings_count,
        c.is_repeat_customer,
        c.created_at,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', b.id,
                        'reference_code', b.reference_code,
                        'event_type', b.event_type,
                        'event_date', b.event_date,
                        'event_time', b.event_time,
                        'event_location', b.event_location,
                        'status', b.status,
                        'total_price', b.total_price,
                        'amount_paid_total', b.amount_paid_total,
                        'balance_due', b.balance_due,
                        'is_fully_paid', b.is_fully_paid,
                        'created_at', b.created_at
                    )
                    ORDER BY b.event_date DESC, b.id DESC
                )
                FROM bookings b
                WHERE b.customer_id = c.id
            ),
            '[]'::JSONB
        ) AS bookings
    FROM customers c
    WHERE c.id = p_customer_id
    LIMIT 1;
$$;


-- ============================================================================
-- Slice 4: Inventory, Readiness, Notifications & Dashboard Read Functions
-- ============================================================================

-- 13. Event Stock Readiness Check (3-7 Days Ahead by Default)
CREATE OR REPLACE FUNCTION fn_check_event_stock_readiness(
    p_days_from INTEGER DEFAULT 3,
    p_days_to   INTEGER DEFAULT 7
)
RETURNS TABLE (
    events          JSONB,
    required_totals JSONB,
    shortages       JSONB
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_start_date DATE;
    v_end_date   DATE;
    v_events     JSONB;
    v_totals     JSONB;
    v_shortages  JSONB;
BEGIN
    IF p_days_from IS NULL OR p_days_to IS NULL OR p_days_from < 0 OR p_days_to < p_days_from THEN
        RAISE EXCEPTION 'Invalid day range: days_from (%) and days_to (%).', p_days_from, p_days_to;
    END IF;

    v_start_date := CURRENT_DATE + p_days_from;
    v_end_date   := CURRENT_DATE + p_days_to;

    SELECT COALESCE(
        jsonb_agg(
            jsonb_build_object(
                'booking_id', b.id,
                'reference_code', b.reference_code,
                'client_name', c.full_name,
                'event_type', b.event_type,
                'event_date', b.event_date,
                'event_time', b.event_time
            )
            ORDER BY b.event_date ASC, b.event_time ASC NULLS LAST, b.id ASC
        ),
        '[]'::JSONB
    )
    INTO v_events
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE b.status = 'Confirmed'
      AND b.event_date BETWEEN v_start_date AND v_end_date;

    WITH agg AS (
        SELECT
            ii.id AS inventory_item_id,
            ii.item_name,
            ii.unit_of_measure,
            ii.current_stock,
            SUM(pcm.required_quantity * bi.quantity) AS required_qty
        FROM bookings b
        JOIN booking_items bi ON bi.booking_id = b.id
        JOIN package_consumable_mappings pcm
          ON (pcm.package_tier_id = bi.package_tier_id AND bi.package_tier_id IS NOT NULL)
          OR (pcm.addon_tier_id = bi.addon_tier_id AND bi.addon_tier_id IS NOT NULL)
        JOIN inventory_items ii ON ii.id = pcm.inventory_item_id
        WHERE b.status = 'Confirmed'
          AND b.event_date BETWEEN v_start_date AND v_end_date
          AND ii.is_active = TRUE
        GROUP BY ii.id, ii.item_name, ii.unit_of_measure, ii.current_stock
    )
    SELECT
        COALESCE(
            jsonb_agg(
                jsonb_build_object(
                    'inventory_item_id', agg.inventory_item_id,
                    'item_name', agg.item_name,
                    'unit_of_measure', agg.unit_of_measure,
                    'required_qty', agg.required_qty,
                    'current_stock', agg.current_stock
                )
                ORDER BY agg.item_name ASC
            ),
            '[]'::JSONB
        ),
        COALESCE(
            jsonb_agg(
                jsonb_build_object(
                    'inventory_item_id', agg.inventory_item_id,
                    'item_name', agg.item_name,
                    'unit_of_measure', agg.unit_of_measure,
                    'required_qty', agg.required_qty,
                    'current_stock', agg.current_stock,
                    'deficit', (agg.required_qty - agg.current_stock)
                )
                ORDER BY (agg.required_qty - agg.current_stock) DESC, agg.item_name ASC
            ) FILTER (WHERE agg.required_qty > agg.current_stock),
            '[]'::JSONB
        )
    INTO v_totals, v_shortages
    FROM agg;

    RETURN QUERY SELECT v_events, v_totals, v_shortages;
END;
$$;

-- 14. Priority Admin Dashboard Summary
DROP FUNCTION IF EXISTS fn_get_dashboard_summary();
CREATE OR REPLACE FUNCTION fn_get_dashboard_summary()
RETURNS TABLE (
    upcoming_events_7d   JSONB,
    inventory_health     JSONB,
    pending_counts       JSONB,
    unread_notifications JSONB,
    recent_receipts      JSONB
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_upcoming          JSONB;
    v_total_items       INTEGER;
    v_low_stock_count   INTEGER;
    v_shortage_events   INTEGER;
    v_pending_reviews   INTEGER;
    v_pending_quotes    INTEGER;
    v_pending_receipts  INTEGER;
    v_unread_notifs     JSONB;
    v_recent_receipts   JSONB;
    v_stock_min_days    INTEGER;
    v_stock_max_days    INTEGER;
BEGIN
    SELECT COALESCE(ss.stock_alert_min_days, 3), COALESCE(ss.stock_alert_max_days, 7)
      INTO v_stock_min_days, v_stock_max_days
      FROM site_settings ss
     WHERE ss.id = 1;

    v_stock_min_days := COALESCE(v_stock_min_days, 3);
    v_stock_max_days := GREATEST(v_stock_min_days, COALESCE(v_stock_max_days, 7));
    SELECT COALESCE(
        jsonb_agg(
            jsonb_build_object(
                'id', b.id,
                'reference_code', b.reference_code,
                'client_name', c.full_name,
                'event_type', b.event_type,
                'event_date', b.event_date,
                'event_time', b.event_time,
                'event_location', b.event_location,
                'status', b.status,
                'special_requests', b.special_requests,
                'promo_notes', b.promo_notes,
                'balance_due', b.balance_due,
                'is_fully_paid', b.is_fully_paid
            )
            ORDER BY b.event_date ASC, b.event_time ASC NULLS LAST, b.id ASC
        ),
        '[]'::JSONB
    )
    INTO v_upcoming
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE b.status = 'Confirmed'
      AND b.event_date BETWEEN CURRENT_DATE AND (CURRENT_DATE + 7);

    SELECT
        COUNT(*)::INTEGER,
        COUNT(*) FILTER (WHERE current_stock <= reorder_threshold)::INTEGER
    INTO v_total_items, v_low_stock_count
    FROM inventory_items
    WHERE is_active = TRUE;

    WITH total_req AS (
        SELECT
            ii.id AS inventory_item_id,
            ii.current_stock,
            SUM(pcm.required_quantity * bi.quantity) AS total_needed
        FROM bookings b
        JOIN booking_items bi ON bi.booking_id = b.id
        JOIN package_consumable_mappings pcm
          ON (pcm.package_tier_id = bi.package_tier_id AND bi.package_tier_id IS NOT NULL)
          OR (pcm.addon_tier_id = bi.addon_tier_id AND bi.addon_tier_id IS NOT NULL)
        JOIN inventory_items ii ON ii.id = pcm.inventory_item_id
        WHERE b.status = 'Confirmed'
          AND b.event_date BETWEEN (CURRENT_DATE + v_stock_min_days) AND (CURRENT_DATE + v_stock_max_days)
          AND ii.is_active = TRUE
        GROUP BY ii.id, ii.current_stock
    ),
    deficit_items AS (
        SELECT inventory_item_id
        FROM total_req
        WHERE total_needed > current_stock
    )
    SELECT COUNT(DISTINCT b.id)::INTEGER
    INTO v_shortage_events
    FROM bookings b
    JOIN booking_items bi ON bi.booking_id = b.id
    JOIN package_consumable_mappings pcm
      ON (pcm.package_tier_id = bi.package_tier_id AND bi.package_tier_id IS NOT NULL)
      OR (pcm.addon_tier_id = bi.addon_tier_id AND bi.addon_tier_id IS NOT NULL)
    JOIN deficit_items di ON di.inventory_item_id = pcm.inventory_item_id
    WHERE b.status = 'Confirmed'
      AND b.event_date BETWEEN (CURRENT_DATE + v_stock_min_days) AND (CURRENT_DATE + v_stock_max_days);

    SELECT
        COUNT(*) FILTER (WHERE status = 'Pending Review' AND booking_source NOT IN ('Web_Custom_Quote', 'Quote_Request'))::INTEGER,
        COUNT(*) FILTER (WHERE status = 'Pending Review' AND booking_source IN ('Web_Custom_Quote', 'Quote_Request'))::INTEGER
    INTO v_pending_reviews, v_pending_quotes
    FROM bookings;

    SELECT COUNT(*)::INTEGER
    INTO v_pending_receipts
    FROM payment_proofs
    WHERE verification_status = 'Pending';

    SELECT COALESCE(
        jsonb_agg(t ORDER BY t.created_at DESC, t.id DESC),
        '[]'::JSONB
    )
    INTO v_unread_notifs
    FROM (
        SELECT
            n.id,
            n.notification_type,
            n.title,
            n.message,
            n.related_booking_id,
            n.related_inventory_item_id,
            n.is_read,
            n.created_at
        FROM notifications n
        WHERE n.is_read = FALSE
        ORDER BY n.created_at DESC, n.id DESC
        LIMIT 15
    ) t;

    SELECT COALESCE(
        jsonb_agg(r ORDER BY r.uploaded_at DESC, r.proof_id DESC),
        '[]'::JSONB
    )
    INTO v_recent_receipts
    FROM (
        SELECT
            pp.id AS proof_id,
            pp.booking_id,
            b.reference_code,
            c.full_name AS client_name,
            pp.payment_stage,
            pp.amount_claimed,
            pp.verified_amount,
            pp.reference_number,
            pp.verification_status,
            pp.uploaded_at,
            (pp.file_path IS NOT NULL AND TRIM(pp.file_path) <> '') AS has_file
        FROM payment_proofs pp
        JOIN bookings b ON b.id = pp.booking_id
        JOIN customers c ON c.id = b.customer_id
        ORDER BY pp.uploaded_at DESC, pp.id DESC
        LIMIT 6
    ) r;

    RETURN QUERY SELECT
        v_upcoming,
        jsonb_build_object(
            'total_items', v_total_items,
            'low_stock_count', v_low_stock_count,
            'shortage_events_count', COALESCE(v_shortage_events, 0)
        ),
        jsonb_build_object(
            'reviews', COALESCE(v_pending_reviews, 0),
            'quotes', COALESCE(v_pending_quotes, 0),
            'receipts', COALESCE(v_pending_receipts, 0)
        ),
        v_unread_notifs,
        v_recent_receipts;
END;
$$;

-- 15. Paginated Notification Feed
CREATE OR REPLACE FUNCTION fn_list_notifications(
    p_unread_only BOOLEAN DEFAULT FALSE,
    p_limit       INTEGER DEFAULT 30,
    p_offset      INTEGER DEFAULT 0
)
RETURNS TABLE (
    id                        BIGINT,
    notification_type         VARCHAR(30),
    title                     VARCHAR(160),
    message                   TEXT,
    related_booking_id        BIGINT,
    related_inventory_item_id BIGINT,
    is_read                   BOOLEAN,
    email_sent                BOOLEAN,
    created_at                TIMESTAMPTZ,
    total_count               BIGINT,
    unread_count              BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_limit  INTEGER := LEAST(GREATEST(COALESCE(p_limit, 30), 1), 100);
    v_offset INTEGER := GREATEST(COALESCE(p_offset, 0), 0);
    v_unread BIGINT;
BEGIN
    SELECT COUNT(*)::BIGINT INTO v_unread
    FROM notifications n2
    WHERE n2.is_read = FALSE;

    RETURN QUERY
    SELECT
        n.id,
        n.notification_type,
        n.title,
        n.message,
        n.related_booking_id,
        n.related_inventory_item_id,
        n.is_read,
        n.email_sent,
        n.created_at,
        COUNT(*) OVER()::BIGINT AS total_count,
        v_unread AS unread_count
    FROM notifications n
    WHERE (COALESCE(p_unread_only, FALSE) = FALSE OR n.is_read = FALSE)
    ORDER BY n.created_at DESC, n.id DESC
    LIMIT v_limit OFFSET v_offset;
END;
$$;

-- 16. Unsent Email Notifications for CLI Job
CREATE OR REPLACE FUNCTION fn_get_unsent_email_notifications(p_limit INTEGER DEFAULT 50)
RETURNS TABLE (
    id                        BIGINT,
    notification_type         VARCHAR(30),
    title                     VARCHAR(160),
    message                   TEXT,
    related_booking_id        BIGINT,
    related_inventory_item_id BIGINT,
    created_at                TIMESTAMPTZ
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        n.id,
        n.notification_type,
        n.title,
        n.message,
        n.related_booking_id,
        n.related_inventory_item_id,
        n.created_at
    FROM notifications n
    WHERE n.email_sent = FALSE
    ORDER BY n.created_at ASC, n.id ASC
    LIMIT LEAST(GREATEST(COALESCE(p_limit, 50), 1), 200);
$$;

-- 17. Paginated Consumable Inventory List
DROP FUNCTION IF EXISTS fn_list_inventory_items(TEXT, BOOLEAN, TEXT, INTEGER, INTEGER);
CREATE OR REPLACE FUNCTION fn_list_inventory_items(
    p_category         TEXT DEFAULT NULL,
    p_low_stock_only   BOOLEAN DEFAULT FALSE,
    p_search           TEXT DEFAULT NULL,
    p_limit            INTEGER DEFAULT 50,
    p_offset           INTEGER DEFAULT 0,
    p_include_inactive BOOLEAN DEFAULT FALSE
)
RETURNS TABLE (
    id                BIGINT,
    item_name         VARCHAR(150),
    category          VARCHAR(80),
    unit_of_measure   VARCHAR(40),
    current_stock     NUMERIC(12,2),
    reorder_threshold NUMERIC(12,2),
    unit_cost         NUMERIC(12,2),
    is_active         BOOLEAN,
    is_low_stock      BOOLEAN,
    updated_at        TIMESTAMPTZ,
    total_count       BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_category TEXT := NULLIF(TRIM(COALESCE(p_category, '')), '');
    v_search   TEXT := NULLIF(LOWER(TRIM(COALESCE(p_search, ''))), '');
    v_limit    INTEGER := LEAST(GREATEST(COALESCE(p_limit, 50), 1), 100);
    v_offset   INTEGER := GREATEST(COALESCE(p_offset, 0), 0);
BEGIN
    RETURN QUERY
    SELECT
        ii.id,
        ii.item_name,
        ii.category,
        ii.unit_of_measure,
        ii.current_stock,
        ii.reorder_threshold,
        ii.unit_cost,
        ii.is_active,
        (ii.current_stock <= ii.reorder_threshold) AS is_low_stock,
        ii.updated_at,
        COUNT(*) OVER()::BIGINT AS total_count
    FROM inventory_items ii
    WHERE (COALESCE(p_include_inactive, FALSE) = TRUE OR ii.is_active = TRUE)
      AND (v_category IS NULL OR ii.category = v_category)
      AND (COALESCE(p_low_stock_only, FALSE) = FALSE OR ii.current_stock <= ii.reorder_threshold)
      AND (
          v_search IS NULL
          OR LOWER(ii.item_name) LIKE '%' || v_search || '%'
          OR LOWER(ii.category) LIKE '%' || v_search || '%'
      )
    ORDER BY (ii.current_stock <= ii.reorder_threshold) DESC, ii.item_name ASC
    LIMIT v_limit OFFSET v_offset;
END;
$$;

-- 18. Paginated Inventory Audit Logs
CREATE OR REPLACE FUNCTION fn_list_inventory_logs(
    p_inventory_item_id BIGINT DEFAULT NULL,
    p_limit             INTEGER DEFAULT 50,
    p_offset            INTEGER DEFAULT 0
)
RETURNS TABLE (
    id                 BIGINT,
    inventory_item_id  BIGINT,
    item_name          VARCHAR(150),
    change_type        VARCHAR(30),
    quantity_change    NUMERIC(12,2),
    resulting_stock    NUMERIC(12,2),
    related_booking_id BIGINT,
    admin_name         VARCHAR(120),
    remarks            TEXT,
    created_at         TIMESTAMPTZ,
    total_count        BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_limit  INTEGER := LEAST(GREATEST(COALESCE(p_limit, 50), 1), 100);
    v_offset INTEGER := GREATEST(COALESCE(p_offset, 0), 0);
BEGIN
    RETURN QUERY
    SELECT
        il.id,
        il.inventory_item_id,
        ii.item_name,
        il.change_type,
        il.quantity_change,
        il.resulting_stock,
        il.related_booking_id,
        a.name AS admin_name,
        il.remarks,
        il.created_at,
        COUNT(*) OVER()::BIGINT AS total_count
    FROM inventory_logs il
    JOIN inventory_items ii ON ii.id = il.inventory_item_id
    LEFT JOIN admins a ON a.id = il.admin_id
    WHERE (p_inventory_item_id IS NULL OR il.inventory_item_id = p_inventory_item_id)
    ORDER BY il.created_at DESC, il.id DESC
    LIMIT v_limit OFFSET v_offset;
END;
$$;

-- 19. Package/Addon Consumable Mappings
CREATE OR REPLACE FUNCTION fn_get_consumable_mappings(
    p_package_tier_id BIGINT DEFAULT NULL,
    p_addon_tier_id   BIGINT DEFAULT NULL
)
RETURNS TABLE (
    id                BIGINT,
    inventory_item_id BIGINT,
    item_name         VARCHAR(150),
    unit_of_measure   VARCHAR(40),
    current_stock     NUMERIC(12,2),
    required_quantity NUMERIC(12,2)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    IF (p_package_tier_id IS NULL AND p_addon_tier_id IS NULL)
       OR (p_package_tier_id IS NOT NULL AND p_addon_tier_id IS NOT NULL) THEN
        RAISE EXCEPTION 'Provide exactly one of package_tier_id or addon_tier_id.';
    END IF;

    RETURN QUERY
    SELECT
        pcm.id,
        ii.id AS inventory_item_id,
        ii.item_name,
        ii.unit_of_measure,
        ii.current_stock,
        pcm.required_quantity
    FROM package_consumable_mappings pcm
    JOIN inventory_items ii ON ii.id = pcm.inventory_item_id
    WHERE (p_package_tier_id IS NOT NULL AND pcm.package_tier_id = p_package_tier_id)
       OR (p_addon_tier_id IS NOT NULL AND pcm.addon_tier_id = p_addon_tier_id)
    ORDER BY ii.item_name ASC;
END;
$$;


-- ============================================================================
-- Slice 5: Cash Flow, Sales Reporting, Ledger & CSV Export Functions
-- ============================================================================

-- 20. Cash Flow Summary (Index-Only Scan friendly on 1M+ rows)
CREATE OR REPLACE FUNCTION fn_get_cashflow_summary(
    p_date_from DATE DEFAULT NULL,
    p_date_to   DATE DEFAULT NULL
)
RETURNS TABLE (
    total_money_in   NUMERIC(14,2),
    total_money_out  NUMERIC(14,2),
    net_cash_flow    NUMERIC(14,2),
    collectibles_due NUMERIC(14,2)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_from         DATE := COALESCE(p_date_from, DATE '1900-01-01');
    v_to           DATE := COALESCE(p_date_to, DATE '2999-12-31');
    v_in           NUMERIC(14,2);
    v_out          NUMERIC(14,2);
    v_collectibles NUMERIC(14,2);
BEGIN
    SELECT
        COALESCE(SUM(tl.amount) FILTER (WHERE tl.transaction_type = 'Money_In'), 0)::NUMERIC(14,2),
        COALESCE(SUM(tl.amount) FILTER (WHERE tl.transaction_type = 'Money_Out'), 0)::NUMERIC(14,2)
      INTO v_in, v_out
      FROM transactions_ledger tl
     WHERE tl.transaction_date BETWEEN v_from AND v_to;

    SELECT COALESCE(SUM(b.balance_due), 0)::NUMERIC(14,2)
      INTO v_collectibles
      FROM bookings b
     WHERE b.status NOT IN ('Cancelled', 'Rejected')
       AND b.is_fully_paid = FALSE
       AND b.event_date BETWEEN v_from AND v_to;

    RETURN QUERY SELECT
        v_in,
        v_out,
        (v_in - v_out)::NUMERIC(14,2),
        v_collectibles;
END;
$$;

-- 21. Sales Summary (by_package, by_month, total_bookings, total_sales)
CREATE OR REPLACE FUNCTION fn_get_sales_summary(
    p_date_from DATE DEFAULT NULL,
    p_date_to   DATE DEFAULT NULL
)
RETURNS TABLE (
    by_package     JSONB,
    by_month       JSONB,
    total_bookings BIGINT,
    total_sales    NUMERIC(14,2)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_from         DATE := COALESCE(p_date_from, DATE '1900-01-01');
    v_to           DATE := COALESCE(p_date_to, DATE '2999-12-31');
    v_by_pkg       JSONB;
    v_by_month     JSONB;
    v_total_cnt    BIGINT;
    v_total_sales  NUMERIC(14,2);
BEGIN
    SELECT COUNT(*)::BIGINT, COALESCE(SUM(b.total_price), 0)::NUMERIC(14,2)
      INTO v_total_cnt, v_total_sales
      FROM bookings b
     WHERE b.status NOT IN ('Cancelled', 'Rejected')
       AND b.event_date BETWEEN v_from AND v_to;

    SELECT COALESCE(
        jsonb_agg(
            jsonb_build_object(
                'package_name', pkg.pkg_name,
                'booking_count', pkg.booking_cnt,
                'total_sales', pkg.sales_total
            )
            ORDER BY pkg.sales_total DESC, pkg.pkg_name ASC
        ),
        '[]'::JSONB
    )
    INTO v_by_pkg
    FROM (
        SELECT
            COALESCE(p.name, a.name, bi.custom_label, b.custom_package_label, 'Custom / Unspecified') AS pkg_name,
            COUNT(DISTINCT b.id)::BIGINT AS booking_cnt,
            COALESCE(SUM(bi.line_total), 0)::NUMERIC(14,2) AS sales_total
        FROM bookings b
        LEFT JOIN booking_items bi ON bi.booking_id = b.id
        LEFT JOIN package_tiers pt ON pt.id = bi.package_tier_id
        LEFT JOIN packages p ON p.id = pt.package_id
        LEFT JOIN addon_tiers at ON at.id = bi.addon_tier_id
        LEFT JOIN addons a ON a.id = at.addon_id
        WHERE b.status NOT IN ('Cancelled', 'Rejected')
          AND b.event_date BETWEEN v_from AND v_to
        GROUP BY 1
    ) pkg;

    SELECT COALESCE(
        jsonb_agg(
            jsonb_build_object(
                'month', m.ym,
                'booking_count', m.booking_cnt,
                'total_sales', m.sales_total
            )
            ORDER BY m.ym ASC
        ),
        '[]'::JSONB
    )
    INTO v_by_month
    FROM (
        SELECT
            TO_CHAR(b.event_date, 'YYYY-MM') AS ym,
            COUNT(*)::BIGINT AS booking_cnt,
            COALESCE(SUM(b.total_price), 0)::NUMERIC(14,2) AS sales_total
        FROM bookings b
        WHERE b.status NOT IN ('Cancelled', 'Rejected')
          AND b.event_date BETWEEN v_from AND v_to
        GROUP BY 1
    ) m;

    RETURN QUERY SELECT v_by_pkg, v_by_month, v_total_cnt, v_total_sales;
END;
$$;

-- 22. Paginated Chronological Ledger (1M+ Row Scale Optimized)
CREATE OR REPLACE FUNCTION fn_list_ledger(
    p_type      TEXT DEFAULT NULL,
    p_category  TEXT DEFAULT NULL,
    p_date_from DATE DEFAULT NULL,
    p_date_to   DATE DEFAULT NULL,
    p_search    TEXT DEFAULT NULL,
    p_limit     INTEGER DEFAULT 50,
    p_offset    INTEGER DEFAULT 0
)
RETURNS TABLE (
    id               BIGINT,
    booking_id       BIGINT,
    reference_code   VARCHAR(32),
    transaction_type VARCHAR(20),
    category         VARCHAR(80),
    description      TEXT,
    amount           NUMERIC(12,2),
    transaction_date DATE,
    recorded_by_name VARCHAR(120),
    created_at       TIMESTAMPTZ,
    total_count      BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_type     TEXT := NULLIF(TRIM(COALESCE(p_type, '')), '');
    v_category TEXT := NULLIF(TRIM(COALESCE(p_category, '')), '');
    v_from     DATE := COALESCE(p_date_from, DATE '1900-01-01');
    v_to       DATE := COALESCE(p_date_to, DATE '2999-12-31');
    v_search   TEXT := NULLIF(LOWER(TRIM(COALESCE(p_search, ''))), '');
    v_limit    INTEGER := LEAST(GREATEST(COALESCE(p_limit, 50), 1), 200);
    v_offset   INTEGER := GREATEST(COALESCE(p_offset, 0), 0);
    v_total    BIGINT;
BEGIN
    SELECT COUNT(*)::BIGINT
      INTO v_total
      FROM transactions_ledger tl
      LEFT JOIN bookings b ON b.id = tl.booking_id
     WHERE tl.transaction_date BETWEEN v_from AND v_to
       AND (v_type IS NULL OR tl.transaction_type = v_type)
       AND (v_category IS NULL OR tl.category = v_category)
       AND (
           v_search IS NULL
           OR LOWER(tl.description) LIKE '%' || v_search || '%'
           OR LOWER(tl.category) LIKE '%' || v_search || '%'
           OR (b.reference_code IS NOT NULL AND LOWER(b.reference_code) LIKE '%' || v_search || '%')
       );

    RETURN QUERY
    SELECT
        tl.id,
        tl.booking_id,
        b.reference_code,
        tl.transaction_type,
        tl.category,
        tl.description,
        tl.amount,
        tl.transaction_date,
        a.name AS recorded_by_name,
        tl.created_at,
        v_total AS total_count
    FROM transactions_ledger tl
    LEFT JOIN bookings b ON b.id = tl.booking_id
    LEFT JOIN admins a ON a.id = tl.recorded_by_admin_id
    WHERE tl.transaction_date BETWEEN v_from AND v_to
      AND (v_type IS NULL OR tl.transaction_type = v_type)
      AND (v_category IS NULL OR tl.category = v_category)
      AND (
          v_search IS NULL
          OR LOWER(tl.description) LIKE '%' || v_search || '%'
          OR LOWER(tl.category) LIKE '%' || v_search || '%'
          OR (b.reference_code IS NOT NULL AND LOWER(b.reference_code) LIKE '%' || v_search || '%')
      )
    ORDER BY tl.transaction_date DESC, tl.id DESC
    LIMIT v_limit OFFSET v_offset;
END;
$$;

-- 23. Report Export Rows (CSV Streaming via PHP)
CREATE OR REPLACE FUNCTION fn_export_report_rows(
    p_report_type TEXT,
    p_date_from   DATE DEFAULT NULL,
    p_date_to     DATE DEFAULT NULL,
    p_limit       INTEGER DEFAULT 50000
)
RETURNS TABLE (row_data JSONB)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_type  TEXT := LOWER(TRIM(COALESCE(p_report_type, '')));
    v_from  DATE := COALESCE(p_date_from, DATE '1900-01-01');
    v_to    DATE := COALESCE(p_date_to, DATE '2999-12-31');
    v_limit INTEGER := LEAST(GREATEST(COALESCE(p_limit, 50000), 1), 50000);
BEGIN
    IF v_type = 'cashflow' THEN
        RETURN QUERY
        SELECT jsonb_build_object(
            'id', tl.id,
            'transaction_date', tl.transaction_date,
            'transaction_type', tl.transaction_type,
            'category', tl.category,
            'description', tl.description,
            'amount', tl.amount,
            'reference_code', COALESCE(b.reference_code, ''),
            'recorded_by', COALESCE(a.name, '')
        )
        FROM transactions_ledger tl
        LEFT JOIN bookings b ON b.id = tl.booking_id
        LEFT JOIN admins a ON a.id = tl.recorded_by_admin_id
        WHERE tl.transaction_date BETWEEN v_from AND v_to
        ORDER BY tl.transaction_date DESC, tl.id DESC
        LIMIT v_limit;

    ELSIF v_type = 'expenses' THEN
        RETURN QUERY
        SELECT jsonb_build_object(
            'id', tl.id,
            'transaction_date', tl.transaction_date,
            'category', tl.category,
            'description', tl.description,
            'amount', tl.amount,
            'recorded_by', COALESCE(a.name, '')
        )
        FROM transactions_ledger tl
        LEFT JOIN admins a ON a.id = tl.recorded_by_admin_id
        WHERE tl.transaction_type = 'Money_Out'
          AND tl.transaction_date BETWEEN v_from AND v_to
        ORDER BY tl.transaction_date DESC, tl.id DESC
        LIMIT v_limit;

    ELSIF v_type = 'bookings' THEN
        RETURN QUERY
        SELECT jsonb_build_object(
            'reference_code', b.reference_code,
            'event_date', b.event_date,
            'event_type', b.event_type,
            'client_name', c.full_name,
            'phone', c.phone_normalized,
            'status', b.status,
            'booking_source', b.booking_source,
            'total_price', b.total_price,
            'amount_paid_total', b.amount_paid_total,
            'balance_due', b.balance_due,
            'is_fully_paid', b.is_fully_paid
        )
        FROM bookings b
        JOIN customers c ON c.id = b.customer_id
        WHERE b.event_date BETWEEN v_from AND v_to
        ORDER BY b.event_date DESC, b.id DESC
        LIMIT v_limit;

    ELSIF v_type = 'sales' THEN
        RETURN QUERY
        SELECT jsonb_build_object(
            'month', s.ym,
            'booking_count', s.booking_cnt,
            'total_sales', s.sales_total,
            'total_collected', s.collected_total,
            'total_balance_due', s.balance_total
        )
        FROM (
            SELECT
                TO_CHAR(b.event_date, 'YYYY-MM') AS ym,
                COUNT(*)::BIGINT AS booking_cnt,
                COALESCE(SUM(b.total_price), 0) AS sales_total,
                COALESCE(SUM(b.amount_paid_total), 0) AS collected_total,
                COALESCE(SUM(b.balance_due), 0) AS balance_total
            FROM bookings b
            WHERE b.status NOT IN ('Cancelled', 'Rejected')
              AND b.event_date BETWEEN v_from AND v_to
            GROUP BY 1
            ORDER BY 1 ASC
            LIMIT v_limit
        ) s;
    ELSE
        RAISE EXCEPTION 'Invalid report_type: %. Must be cashflow, bookings, expenses, or sales.', p_report_type;
    END IF;
END;
$$;


-- ============================================================================
-- Slice 6: High Availability Node & Replication Monitoring Functions
-- ============================================================================

-- 24. Current Connected PostgreSQL Node Status (< 5 ms)
CREATE OR REPLACE FUNCTION fn_get_db_node_status()
RETURNS TABLE (
    server_addr      TEXT,
    server_port      INTEGER,
    database_name    TEXT,
    is_in_recovery   BOOLEAN,
    node_role        TEXT,
    server_time      TIMESTAMPTZ,
    ledger_row_count BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_approx_count BIGINT;
BEGIN
    SELECT GREATEST(c.reltuples::BIGINT, 0)
      INTO v_approx_count
      FROM pg_class c
      JOIN pg_namespace n ON n.oid = c.relnamespace
     WHERE n.nspname = 'public'
       AND c.relname = 'transactions_ledger'
     LIMIT 1;

    IF v_approx_count IS NULL OR v_approx_count = 0 THEN
        SELECT COUNT(*)::BIGINT INTO v_approx_count FROM transactions_ledger;
    END IF;

    RETURN QUERY
    SELECT
        COALESCE(inet_server_addr()::TEXT, 'local') AS server_addr,
        COALESCE(inet_server_port(), 5432)::INTEGER AS server_port,
        current_database()::TEXT AS database_name,
        pg_is_in_recovery() AS is_in_recovery,
        CASE WHEN pg_is_in_recovery() THEN 'STANDBY' ELSE 'PRIMARY' END AS node_role,
        clock_timestamp() AS server_time,
        v_approx_count AS ledger_row_count;
END;
$$;

-- 25. Live Streaming Replication Status from pg_stat_replication (Admin ONLY)
CREATE OR REPLACE FUNCTION fn_get_replication_status()
RETURNS TABLE (
    application_name TEXT,
    client_addr      TEXT,
    state            TEXT,
    sync_state       TEXT,
    sent_lsn         TEXT,
    write_lsn        TEXT,
    flush_lsn        TEXT,
    replay_lsn       TEXT,
    replay_lag_ms    NUMERIC
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        COALESCE(sr.application_name, '')::TEXT,
        COALESCE(sr.client_addr::TEXT, 'local'),
        COALESCE(sr.state, '')::TEXT,
        COALESCE(sr.sync_state, '')::TEXT,
        COALESCE(sr.sent_lsn::TEXT, ''),
        COALESCE(sr.write_lsn::TEXT, ''),
        COALESCE(sr.flush_lsn::TEXT, ''),
        COALESCE(sr.replay_lsn::TEXT, ''),
        ROUND(EXTRACT(EPOCH FROM COALESCE(sr.replay_lag, INTERVAL '0')) * 1000.0, 2)::NUMERIC
    FROM pg_stat_replication sr
    ORDER BY sr.client_addr ASC NULLS LAST, sr.application_name ASC;
$$;


-- 26. Admin Catalog Package List (Includes Inactive Packages & Tiers)
CREATE OR REPLACE FUNCTION fn_admin_list_packages()
RETURNS TABLE (
    id              BIGINT,
    name            VARCHAR(120),
    description     TEXT,
    inclusions_text TEXT,
    is_active       BOOLEAN,
    sort_order      INTEGER,
    tiers           JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        p.id,
        p.name,
        p.description,
        p.inclusions_text,
        p.is_active,
        p.sort_order,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', pt.id,
                        'pax_count', pt.pax_count,
                        'price', pt.price,
                        'is_active', pt.is_active
                    )
                    ORDER BY pt.pax_count ASC
                )
                FROM package_tiers pt
                WHERE pt.package_id = p.id
            ),
            '[]'::JSONB
        ) AS tiers
    FROM packages p
    ORDER BY p.is_active DESC, p.sort_order ASC, p.id ASC;
$$;

-- 27. Read Platform Settings (Public & Admin Safe)
CREATE OR REPLACE FUNCTION fn_get_site_settings()
RETURNS TABLE (
    business_name          VARCHAR(160),
    tagline                VARCHAR(255),
    contact_mobile         VARCHAR(40),
    contact_email          VARCHAR(160),
    payment_number         VARCHAR(60),
    down_payment_rate      NUMERIC(4,2),
    prep_lead_days         INTEGER,
    stock_alert_min_days   INTEGER,
    stock_alert_max_days   INTEGER,
    default_daily_capacity INTEGER,
    payment_channels       JSONB,
    updated_at             TIMESTAMPTZ
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        ss.business_name,
        ss.tagline,
        ss.contact_mobile,
        ss.contact_email,
        ss.payment_number,
        ss.down_payment_rate,
        ss.prep_lead_days,
        ss.stock_alert_min_days,
        ss.stock_alert_max_days,
        ss.default_daily_capacity,
        ss.payment_channels,
        ss.updated_at
    FROM site_settings ss
    WHERE ss.id = 1
    LIMIT 1;
$$;

-- 28. Unpaid Down-Payment Reminders (3 Days Prior to Event)
CREATE OR REPLACE FUNCTION fn_get_unpaid_dp_reminders(p_days_before INTEGER DEFAULT 3)
RETURNS TABLE (
    booking_id            BIGINT,
    reference_code        VARCHAR(32),
    client_name           VARCHAR(160),
    customer_email        VARCHAR(160),
    event_type            VARCHAR(100),
    event_date            DATE,
    total_price           NUMERIC(12,2),
    required_down_payment NUMERIC(12,2),
    amount_paid_total     NUMERIC(12,2),
    balance_due           NUMERIC(12,2)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_days    INTEGER := LEAST(GREATEST(COALESCE(p_days_before, 3), 0), 30);
    v_today   DATE    := (NOW() AT TIME ZONE 'Asia/Manila')::DATE;
    v_dp_rate NUMERIC(4,2) := COALESCE(
        (SELECT ss.down_payment_rate FROM site_settings ss WHERE ss.id = 1 LIMIT 1),
        0.50
    );
BEGIN
    RETURN QUERY
    SELECT
        b.id AS booking_id,
        b.reference_code,
        c.full_name AS client_name,
        c.email AS customer_email,
        b.event_type,
        b.event_date,
        b.total_price,
        ROUND(b.total_price * v_dp_rate, 2)::NUMERIC(12,2) AS required_down_payment,
        b.amount_paid_total,
        b.balance_due
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    WHERE b.status = 'Awaiting Down Payment'
      AND b.total_price > 0
      AND b.down_payment_verified <= 0
      AND b.amount_paid_total < ROUND(b.total_price * v_dp_rate, 2)
      AND b.dp_reminder_sent_at IS NULL
      AND b.event_date BETWEEN v_today AND (v_today + v_days)
      AND NULLIF(TRIM(c.email), '') IS NOT NULL
      AND NOT EXISTS (
          SELECT 1
            FROM payment_proofs pp
           WHERE pp.booking_id = b.id
             AND pp.verification_status = 'Pending'
      )
    ORDER BY b.event_date ASC, b.id ASC;
END;
$$;

-- 29. Admin: List All Optional Add-ons (Active + Inactive) with Tiers
CREATE OR REPLACE FUNCTION fn_admin_list_addons()
RETURNS TABLE (
    id          BIGINT,
    name        VARCHAR(120),
    description TEXT,
    is_active   BOOLEAN,
    sort_order  INTEGER,
    tiers       JSONB
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        a.id,
        a.name,
        a.description,
        a.is_active,
        a.sort_order,
        COALESCE(
            (
                SELECT jsonb_agg(
                    jsonb_build_object(
                        'id', at.id,
                        'pax_label', at.pax_label,
                        'price', at.price,
                        'is_active', at.is_active
                    )
                    ORDER BY at.is_active DESC, at.price ASC, at.id ASC
                )
                FROM addon_tiers at
                WHERE at.addon_id = a.id
            ),
            '[]'::JSONB
        ) AS tiers
    FROM addons a
    ORDER BY a.is_active DESC, a.sort_order ASC, a.id ASC;
$$;
