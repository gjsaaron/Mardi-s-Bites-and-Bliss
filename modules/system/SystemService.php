<?php
/**
 * System & High Availability Monitoring Service.
 * Uses fn_get_db_node_status() ('public') and fn_get_replication_status() ('admin').
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';

class SystemService
{
    private static function toBool(mixed $val): bool
    {
        return $val === true || $val === 't' || $val === 'true' || $val === '1';
    }

    /**
     * Return current connected PostgreSQL node status (Primary vs Standby).
     *
     * @return array<string, mixed>
     */
    public static function getNodeStatus(): array
    {
        $row = dbFetchOne('SELECT * FROM fn_get_db_node_status()', [], 'public');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to query database node status.');
        }

        if ($row === null) {
            throw new RuntimeException('Database node status returned empty.');
        }

        return [
            'server_addr'      => (string) $row['server_addr'],
            'server_port'      => (int) $row['server_port'],
            'database_name'    => (string) $row['database_name'],
            'is_in_recovery'   => self::toBool($row['is_in_recovery']),
            'node_role'        => (string) $row['node_role'],
            'server_time'      => (string) $row['server_time'],
            'ledger_row_count' => (int) $row['ledger_row_count'],
        ];
    }

    /**
     * Return connected Standby replicas from pg_stat_replication (Admin ONLY).
     *
     * @return array{standbys: array<int, array<string, mixed>>, count: int}
     */
    public static function getReplicationStatus(): array
    {
        $rows = dbFetchAll('SELECT * FROM fn_get_replication_status()', [], 'admin');
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to query replication status.');
        }

        $standbys = array_map(static fn (array $r): array => [
            'application_name' => (string) $r['application_name'],
            'client_addr'      => (string) $r['client_addr'],
            'state'            => (string) $r['state'],
            'sync_state'       => (string) $r['sync_state'],
            'sent_lsn'         => (string) $r['sent_lsn'],
            'write_lsn'        => (string) $r['write_lsn'],
            'flush_lsn'        => (string) $r['flush_lsn'],
            'replay_lsn'       => (string) $r['replay_lsn'],
            'replay_lag_ms'    => (float) $r['replay_lag_ms'],
        ], $rows);

        return [
            'standbys' => $standbys,
            'count'    => count($standbys),
        ];
    }
}
