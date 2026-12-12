-- ============================================================================
-- 00_roles.sql — Least-Privilege PostgreSQL Roles
-- Run as superuser (postgres):
--   psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/00_roles.sql
-- ============================================================================

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'mardis_public_role') THEN
        CREATE ROLE mardis_public_role
            WITH LOGIN
            PASSWORD 'MardisPublic2026!'
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT;
    ELSE
        ALTER ROLE mardis_public_role
            WITH LOGIN
            PASSWORD 'MardisPublic2026!'
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'mardis_admin_role') THEN
        CREATE ROLE mardis_admin_role
            WITH LOGIN
            PASSWORD 'MardisAdmin2026!'
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT;
    ELSE
        ALTER ROLE mardis_admin_role
            WITH LOGIN
            PASSWORD 'MardisAdmin2026!'
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT;
    END IF;
END
$$;

GRANT CONNECT ON DATABASE mardis_bites_and_bliss TO mardis_public_role, mardis_admin_role;
GRANT USAGE ON SCHEMA public TO mardis_public_role, mardis_admin_role;
