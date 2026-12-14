-- ============================================================================
-- 03_triggers.sql — Database Triggers (Rubric #6)
-- ============================================================================

-- 1. Auto-update updated_at timestamp on bookings, inventory_items, daily_capacities
CREATE OR REPLACE FUNCTION trg_fn_set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_set_updated_at ON bookings;
CREATE TRIGGER trg_set_updated_at
    BEFORE UPDATE ON bookings
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_set_updated_at ON inventory_items;
CREATE TRIGGER trg_set_updated_at
    BEFORE UPDATE ON inventory_items
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_set_updated_at ON daily_capacities;
CREATE TRIGGER trg_set_updated_at
    BEFORE UPDATE ON daily_capacities
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_set_updated_at ON site_settings;
CREATE TRIGGER trg_set_updated_at
    BEFORE UPDATE ON site_settings
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_set_updated_at();


-- 2. Auto-maintain customers.total_bookings_count & is_repeat_customer
CREATE OR REPLACE FUNCTION trg_fn_sync_customer_repeat_stats()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_count INTEGER;
BEGIN
    IF TG_OP IN ('INSERT', 'UPDATE') AND NEW.customer_id IS NOT NULL THEN
        SELECT COUNT(*)::INTEGER
          INTO v_count
          FROM bookings
         WHERE customer_id = NEW.customer_id
           AND status NOT IN ('Cancelled', 'Rejected');

        UPDATE customers
           SET total_bookings_count = v_count,
               is_repeat_customer   = (v_count >= 2)
         WHERE id = NEW.customer_id;
    END IF;

    IF TG_OP IN ('DELETE', 'UPDATE') AND OLD.customer_id IS NOT NULL
       AND (TG_OP = 'DELETE' OR OLD.customer_id IS DISTINCT FROM NEW.customer_id) THEN
        SELECT COUNT(*)::INTEGER
          INTO v_count
          FROM bookings
         WHERE customer_id = OLD.customer_id
           AND status NOT IN ('Cancelled', 'Rejected');

        UPDATE customers
           SET total_bookings_count = v_count,
               is_repeat_customer   = (v_count >= 2)
         WHERE id = OLD.customer_id;
    END IF;

    RETURN NULL;
END;
$$;

DROP TRIGGER IF EXISTS trg_sync_customer_repeat_stats ON bookings;
CREATE TRIGGER trg_sync_customer_repeat_stats
    AFTER INSERT OR UPDATE OF status, customer_id OR DELETE ON bookings
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_sync_customer_repeat_stats();


-- 3. Enforce daily event capacity with advisory lock when status = 'Confirmed'
CREATE OR REPLACE FUNCTION trg_fn_enforce_daily_event_capacity()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_max_events      INTEGER;
    v_confirmed_count INTEGER;
BEGIN
    IF NEW.status = 'Confirmed' THEN
        PERFORM pg_advisory_xact_lock(hashtext('booking_date:' || NEW.event_date::TEXT));

        SELECT dc.max_events
          INTO v_max_events
          FROM daily_capacities dc
         WHERE dc.calendar_date = NEW.event_date;

        IF v_max_events IS NULL THEN
            SELECT COALESCE(ss.default_daily_capacity, 3)
              INTO v_max_events
              FROM site_settings ss
             WHERE ss.id = 1;
            v_max_events := COALESCE(v_max_events, 3);
        END IF;

        IF v_max_events = 0 THEN
            RAISE EXCEPTION 'Event date % is blocked and not accepting bookings.', NEW.event_date;
        END IF;

        SELECT COUNT(*)::INTEGER
          INTO v_confirmed_count
          FROM bookings b
         WHERE b.event_date = NEW.event_date
           AND b.status IN ('Confirmed', 'Completed')
           AND b.id IS DISTINCT FROM NEW.id;

        IF v_confirmed_count >= v_max_events THEN
            RAISE EXCEPTION 'Event date % is already at full capacity (%/% events).',
                NEW.event_date, v_confirmed_count, v_max_events;
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_enforce_daily_event_capacity ON bookings;
CREATE TRIGGER trg_enforce_daily_event_capacity
    BEFORE INSERT OR UPDATE OF status, event_date ON bookings
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_enforce_daily_event_capacity();


-- 4. Auto-insert Low_Stock_Restock notification without unread duplicates
CREATE OR REPLACE FUNCTION trg_fn_low_stock_alert()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    IF NEW.is_active = TRUE AND NEW.current_stock <= NEW.reorder_threshold THEN
        IF NOT EXISTS (
            SELECT 1
              FROM notifications n
             WHERE n.notification_type = 'Low_Stock_Restock'
               AND n.related_inventory_item_id = NEW.id
               AND n.is_read = FALSE
        ) THEN
            INSERT INTO notifications (
                notification_type,
                title,
                message,
                related_inventory_item_id
            )
            VALUES (
                'Low_Stock_Restock',
                'Low Stock Alert: ' || NEW.item_name,
                NEW.item_name || ' is at ' || NEW.current_stock || ' ' || NEW.unit_of_measure
                    || ' (reorder threshold: ' || NEW.reorder_threshold || ' ' || NEW.unit_of_measure || ').',
                NEW.id
            );
        END IF;
    END IF;

    RETURN NULL;
END;
$$;

DROP TRIGGER IF EXISTS trg_low_stock_alert ON inventory_items;
CREATE TRIGGER trg_low_stock_alert
    AFTER INSERT OR UPDATE OF current_stock, reorder_threshold ON inventory_items
    FOR EACH ROW
    EXECUTE FUNCTION trg_fn_low_stock_alert();
