-- ============================================================================
-- 00_roles.sql — Least-Privilege PostgreSQL Roles
-- Run as superuser (postgres) supplying credentials from .env:
--   psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 \
--     -v public_pass="<DB_PUBLIC_PASS>" -v admin_pass="<DB_ADMIN_PASS>" \
--     -f database/00_roles.sql
-- ============================================================================

SELECT set_config('app.public_pass', :'public_pass', false);
SELECT set_config('app.admin_pass', :'admin_pass', false);

DO $$
DECLARE
    v_public_pass TEXT := NULLIF(current_setting('app.public_pass', true), '');
    v_admin_pass  TEXT := NULLIF(current_setting('app.admin_pass', true), '');
BEGIN
    IF v_public_pass IS NULL OR v_admin_pass IS NULL THEN
        RAISE EXCEPTION 'Missing role passwords. Pass -v public_pass=... and -v admin_pass=... from .env.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'mardis_public_role') THEN
        EXECUTE format(
            'CREATE ROLE mardis_public_role WITH LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT',
            v_public_pass
        );
    ELSE
        EXECUTE format('ALTER ROLE mardis_public_role WITH PASSWORD %L', v_public_pass);
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'mardis_admin_role') THEN
        EXECUTE format(
            'CREATE ROLE mardis_admin_role WITH LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT',
            v_admin_pass
        );
    ELSE
        EXECUTE format('ALTER ROLE mardis_admin_role WITH PASSWORD %L', v_admin_pass);
    END IF;
END
$$;

GRANT CONNECT ON DATABASE mardis_bites_and_bliss TO mardis_public_role, mardis_admin_role;
GRANT USAGE ON SCHEMA public TO mardis_public_role, mardis_admin_role;
