-- ============================================================================
-- 06_grants.sql — Strict Least-Privilege Revokes & Stored Routine Grants
-- Always re-run after modifying 04_functions.sql or 05_procedures.sql.
-- ============================================================================

-- 1. Revoke all direct table and sequence access from PUBLIC and app roles
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC, mardis_public_role, mardis_admin_role;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, mardis_public_role, mardis_admin_role;

-- 2. Revoke execute on all functions and procedures from PUBLIC and app roles
REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC, mardis_public_role, mardis_admin_role;
REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC, mardis_public_role, mardis_admin_role;

-- 3. Prevent future objects created by postgres from granting default privileges
ALTER DEFAULT PRIVILEGES IN SCHEMA public
    REVOKE ALL ON TABLES FROM PUBLIC, mardis_public_role, mardis_admin_role;

ALTER DEFAULT PRIVILEGES IN SCHEMA public
    REVOKE ALL ON SEQUENCES FROM PUBLIC, mardis_public_role, mardis_admin_role;

ALTER DEFAULT PRIVILEGES IN SCHEMA public
    REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC, mardis_public_role, mardis_admin_role;

-- 4. Slice 2 Public Read Functions
GRANT EXECUTE ON FUNCTION fn_get_catalog_packages() TO mardis_public_role, mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_catalog_addons() TO mardis_public_role, mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_month_availability(INTEGER, INTEGER) TO mardis_public_role, mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_track_booking(TEXT, TEXT) TO mardis_public_role, mardis_admin_role;

-- 5. Slice 2 Public Write Procedures
GRANT EXECUTE ON PROCEDURE sp_create_standard_booking(
    TEXT, TEXT, TEXT, TEXT, TEXT, DATE, TIME, TEXT, JSONB, TEXT, TEXT, TEXT, NUMERIC,
    BIGINT, TEXT, NUMERIC, TEXT
) TO mardis_public_role, mardis_admin_role;

GRANT EXECUTE ON PROCEDURE sp_create_custom_quote(
    TEXT, TEXT, TEXT, TEXT, TEXT, DATE, TIME, TEXT, TEXT, TEXT, TEXT,
    BIGINT, TEXT, TEXT
) TO mardis_public_role, mardis_admin_role;

GRANT EXECUTE ON PROCEDURE sp_upload_payment_proof(
    TEXT, TEXT, TEXT, NUMERIC, TEXT, TEXT,
    BIGINT, TEXT
) TO mardis_public_role, mardis_admin_role;


-- 6. Slice 3 Admin Read Functions (mardis_admin_role ONLY)
GRANT EXECUTE ON FUNCTION fn_get_admin_by_email(TEXT) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_admin_calendar(INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_list_admin_bookings(TEXT, DATE, DATE, TEXT, INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_booking_detail(BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_payment_proof_path(BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_event_prep_sheet(BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_list_customers(BOOLEAN, TEXT, INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_customer_detail(BIGINT) TO mardis_admin_role;

-- 7. Slice 3 Admin Write Procedures (mardis_admin_role ONLY)
GRANT EXECUTE ON PROCEDURE sp_set_daily_capacity(DATE, INTEGER, TEXT, BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_create_manual_booking(
    TEXT, TEXT, TEXT, TEXT, TEXT, DATE, TIME, TEXT, JSONB, TEXT, TEXT, NUMERIC, NUMERIC, TEXT, BIGINT,
    BIGINT, TEXT
) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_admin_update_booking_status(
    BIGINT, TEXT, BIGINT, NUMERIC, BIGINT, NUMERIC, DATE, TIME, TEXT, NUMERIC, TEXT,
    TEXT, NUMERIC, NUMERIC, NUMERIC, NUMERIC, BOOLEAN
) TO mardis_admin_role;


-- 8. Slice 4 Admin Read Functions (mardis_admin_role ONLY)
GRANT EXECUTE ON FUNCTION fn_check_event_stock_readiness(INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_dashboard_summary() TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_list_notifications(BOOLEAN, INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_unsent_email_notifications(INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_list_inventory_items(TEXT, BOOLEAN, TEXT, INTEGER, INTEGER, BOOLEAN) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_list_inventory_logs(BIGINT, INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_consumable_mappings(BIGINT, BIGINT) TO mardis_admin_role;

-- 9. Slice 4 Admin Write Procedures (mardis_admin_role ONLY)
GRANT EXECUTE ON PROCEDURE sp_save_inventory_item(
    BIGINT, TEXT, TEXT, TEXT, NUMERIC, NUMERIC, BIGINT, NUMERIC, BOOLEAN, BIGINT
) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_delete_inventory_item(BIGINT, BOOLEAN) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_adjust_inventory_stock(
    BIGINT, TEXT, NUMERIC, TEXT, BIGINT, NUMERIC, BOOLEAN
) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_save_consumable_mappings(BIGINT, BIGINT, JSONB, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_mark_notifications_read(BIGINT, BOOLEAN, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_mark_notification_email_sent(BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_run_daily_stock_readiness_check(INTEGER, INTEGER, INTEGER, INTEGER) TO mardis_admin_role;


-- 10. Slice 5 Admin Read Functions (mardis_admin_role ONLY)
GRANT EXECUTE ON FUNCTION fn_get_cashflow_summary(DATE, DATE) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_sales_summary(DATE, DATE) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_list_ledger(TEXT, TEXT, DATE, DATE, TEXT, INTEGER, INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_export_report_rows(TEXT, DATE, DATE, INTEGER) TO mardis_admin_role;

-- 11. Slice 5 Admin Write Procedures (mardis_admin_role ONLY)
GRANT EXECUTE ON PROCEDURE sp_create_expense(TEXT, TEXT, NUMERIC, DATE, BIGINT, BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_update_expense(BIGINT, TEXT, TEXT, NUMERIC, DATE, BIGINT, BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_delete_expense(BIGINT, BOOLEAN) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_import_historical_batch(
    JSONB, JSONB, JSONB, BIGINT, INTEGER, INTEGER, INTEGER, INTEGER, INTEGER
) TO mardis_admin_role;


-- 12. Slice 6 HA Monitoring Functions
GRANT EXECUTE ON FUNCTION fn_get_db_node_status() TO mardis_public_role, mardis_admin_role;
GRANT EXECUTE ON FUNCTION fn_get_replication_status() TO mardis_admin_role;


-- 13. QA Fix #4 Admin Package Management (mardis_admin_role ONLY)
GRANT EXECUTE ON FUNCTION fn_admin_list_packages() TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_admin_save_package(BIGINT, TEXT, TEXT, TEXT, BOOLEAN, JSONB, BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_admin_toggle_package_status(BIGINT, BOOLEAN, BOOLEAN) TO mardis_admin_role;

-- 14. Configurable Platform Site Settings
GRANT EXECUTE ON FUNCTION fn_get_site_settings() TO mardis_public_role, mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_save_site_settings(
    TEXT, TEXT, TEXT, TEXT, TEXT, NUMERIC, INTEGER, INTEGER, INTEGER, INTEGER, BIGINT, JSONB, TIMESTAMPTZ
) TO mardis_admin_role;

-- 15. Unpaid Down-Payment Auto-Reminders (mardis_admin_role ONLY)
GRANT EXECUTE ON FUNCTION fn_get_unpaid_dp_reminders(INTEGER) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_mark_dp_reminder_sent(INTEGER) TO mardis_admin_role;

-- 16. Admin Optional Add-on Management (mardis_admin_role ONLY)
GRANT EXECUTE ON FUNCTION fn_admin_list_addons() TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_admin_save_addon(BIGINT, TEXT, TEXT, BOOLEAN, JSONB, BIGINT) TO mardis_admin_role;
GRANT EXECUTE ON PROCEDURE sp_admin_toggle_addon_status(BIGINT, BOOLEAN, BOOLEAN) TO mardis_admin_role;
