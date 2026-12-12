-- ============================================================================
-- 10_ha_replication_role.sql — Dedicated Least-Privilege Replication Role
-- Run as superuser (postgres):
--   psql -h localhost -U postgres -d mardis_bites_and_bliss -v ON_ERROR_STOP=1 -f database/10_ha_replication_role.sql
-- ============================================================================

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'replicator') THEN
        CREATE ROLE replicator
            WITH REPLICATION
            LOGIN
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT
            PASSWORD 'MardisReplicator2026!';
    ELSE
        ALTER ROLE replicator
            WITH REPLICATION
            LOGIN
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT
            PASSWORD 'MardisReplicator2026!';
    END IF;
END
$$;

-- Strictly revoke all database/schema/table/sequence/routine privileges
REVOKE ALL ON DATABASE mardis_bites_and_bliss FROM replicator;
REVOKE ALL ON SCHEMA public FROM replicator;
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM replicator;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM replicator;
REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM replicator;
REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM replicator;
