<?php
/**
 * PostgreSQL native pgsql connection & query helpers.
 * Supports HA comma-separated hosts/ports, least-privilege roles ('public'|'admin'),
 * clean RAISE EXCEPTION extraction, and HTTP 503 JSON error handling (never die()).
 */

require_once __DIR__ . '/env.php';
require_once dirname(__DIR__) . '/helpers/response.php';

$dbError = null;

if (!function_exists('resetDbError')) {
    /**
     * Clear the global database error state before each query/connection attempt.
     */
    function resetDbError(): void
    {
        global $dbError;
        $dbError = null;
    }
}

if (!function_exists('getDbError')) {
    /**
     * Return the last captured database error message, or null if none.
     */
    function getDbError(): ?string
    {
        global $dbError;
        return $dbError;
    }
}

if (!function_exists('extractPgExceptionMessage')) {
    /**
     * Extract a clean user-facing message from PostgreSQL RAISE EXCEPTION output.
     */
    function extractPgExceptionMessage(string $rawError): string
    {
        $clean = trim($rawError);
        if ($clean === '') {
            return 'Database operation failed.';
        }

        // Strip trailing CONTEXT / DETAIL / HINT / LINE sections appended by libpq
        $lines = preg_split('/\r\n|\r|\n/', $clean) ?: [$clean];
        $kept = [];
        foreach ($lines as $line) {
            $trimmedLine = trim($line);
            if ($trimmedLine === '') {
                continue;
            }
            if (preg_match('/^(CONTEXT|DETAIL|HINT|LINE \d+|QUERY|PL\/pgSQL):/i', $trimmedLine)) {
                break;
            }
            $kept[] = $trimmedLine;
        }

        $message = implode(' ', $kept);
        $message = preg_replace('/^ERROR:\s*/i', '', $message) ?? $message;
        $message = trim($message);

        return $message !== '' ? $message : 'Database operation failed.';
    }
}

if (!function_exists('quoteLibpqValue')) {
    /**
     * Quote a single libpq connection string parameter value.
     */
    function quoteLibpqValue(string $value): string
    {
        $escaped = str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
        return "'{$escaped}'";
    }
}

if (!function_exists('buildPgConnString')) {
    /**
     * Build a libpq connection string for the requested role ('public' or 'admin').
     * Supports comma-separated DB_HOST and DB_PORT values for PostgreSQL HA failover.
     */
    function buildPgConnString(string $role): string
    {
        $hostsRaw = trim((string) env('DB_HOST', 'localhost'));
        $portsRaw = trim((string) env('DB_PORT', '5432'));
        $hosts = implode(',', array_filter(array_map('trim', explode(',', $hostsRaw)), static fn ($v) => $v !== ''));
        $ports = implode(',', array_filter(array_map('trim', explode(',', $portsRaw)), static fn ($v) => $v !== ''));
        $dbName = trim((string) env('DB_NAME', 'mardis_bites_and_bliss'));
        $timeout = trim((string) env('DB_CONNECT_TIMEOUT', '5'));
        $targetSessionAttrs = trim((string) env('DB_TARGET_SESSION_ATTRS', 'read-write'));

        if ($role === 'admin') {
            $user = (string) env('DB_ADMIN_USER', 'mardis_admin_role');
            $pass = (string) env('DB_ADMIN_PASS', '');
        } else {
            $user = (string) env('DB_PUBLIC_USER', 'mardis_public_role');
            $pass = (string) env('DB_PUBLIC_PASS', '');
        }

        $parts = [
            'host=' . quoteLibpqValue($hosts !== '' ? $hosts : 'localhost'),
            'port=' . quoteLibpqValue($ports !== '' ? $ports : '5432'),
            'dbname=' . quoteLibpqValue($dbName !== '' ? $dbName : 'mardis_bites_and_bliss'),
            'user=' . quoteLibpqValue($user),
            'password=' . quoteLibpqValue($pass),
            'connect_timeout=' . quoteLibpqValue($timeout !== '' ? $timeout : '5'),
            'target_session_attrs=' . quoteLibpqValue($targetSessionAttrs !== '' ? $targetSessionAttrs : 'read-write'),
            'options=' . quoteLibpqValue('--client_encoding=UTF8'),
        ];

        return implode(' ', $parts);
    }
}

if (!function_exists('getDbConnection')) {
    /**
     * Return a cached native PgSql\Connection for 'public' or 'admin' role.
     * On failure, emits HTTP 503 JSON error (unless $abortOnFailure is false) and never calls die().
     *
     * @return PgSql\Connection|false
     */
    function getDbConnection(string $role = 'public', bool $abortOnFailure = true)
    {
        static $connections = [];
        global $dbError;

        resetDbError();

        $normalizedRole = ($role === 'admin') ? 'admin' : 'public';

        if (
            isset($connections[$normalizedRole])
            && $connections[$normalizedRole] instanceof PgSql\Connection
            && pg_connection_status($connections[$normalizedRole]) === PGSQL_CONNECTION_OK
        ) {
            return $connections[$normalizedRole];
        }

        $connStr = buildPgConnString($normalizedRole);
        $lastPhpWarning = null;

        set_error_handler(static function (int $severity, string $message) use (&$lastPhpWarning): bool {
            $lastPhpWarning = $message;
            return true;
        });
        $conn = pg_connect($connStr, PGSQL_CONNECT_FORCE_NEW);
        restore_error_handler();

        if ($conn === false || pg_connection_status($conn) !== PGSQL_CONNECTION_OK) {
            $dbError = $lastPhpWarning
                ? extractPgExceptionMessage($lastPhpWarning)
                : 'Unable to connect to PostgreSQL.';
            error_log("[DB Connection Error][{$normalizedRole}] {$dbError}");

            if ($abortOnFailure) {
                jsonError('Database service is temporarily unavailable.', 503);
            }
            return false;
        }

        @pg_query($conn, "SET TIME ZONE 'Asia/Manila';");

        $connections[$normalizedRole] = $conn;
        return $conn;
    }
}

if (!function_exists('dbQuery')) {
    /**
     * Execute a parameterized PostgreSQL query (stored function or procedure call).
     * Resets $dbError on every call and captures clean RAISE EXCEPTION messages on failure.
     *
     * @param array<int, mixed> $params
     * @return PgSql\Result|false
     */
    function dbQuery(string $sql, array $params = [], string $role = 'public', bool $abortOnConnFailure = true)
    {
        global $dbError;
        resetDbError();

        $conn = getDbConnection($role, $abortOnConnFailure);
        if ($conn === false) {
            return false;
        }

        $result = @pg_query_params($conn, $sql, $params);
        if ($result === false) {
            $rawError = pg_last_error($conn) ?: 'PostgreSQL query failed.';
            $dbError = extractPgExceptionMessage($rawError);
            error_log("[DB Query Error][{$role}] {$rawError}");
            return false;
        }

        return $result;
    }
}

if (!function_exists('dbFetchAll')) {
    /**
     * Execute a parameterized query and return all rows as associative arrays.
     *
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>|false
     */
    function dbFetchAll(string $sql, array $params = [], string $role = 'public', bool $abortOnConnFailure = true): array|false
    {
        $result = dbQuery($sql, $params, $role, $abortOnConnFailure);
        if ($result === false) {
            return false;
        }

        $rows = pg_fetch_all($result, PGSQL_ASSOC);
        pg_free_result($result);
        return $rows === false ? [] : $rows;
    }
}

if (!function_exists('dbFetchOne')) {
    /**
     * Execute a parameterized query and return the first row, or null if empty.
     *
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null|false
     */
    function dbFetchOne(string $sql, array $params = [], string $role = 'public', bool $abortOnConnFailure = true): array|null|false
    {
        $result = dbQuery($sql, $params, $role, $abortOnConnFailure);
        if ($result === false) {
            return false;
        }

        $row = pg_fetch_assoc($result);
        pg_free_result($result);
        return $row === false ? null : $row;
    }
}

if (!function_exists('dbCallProcedure')) {
    /**
     * Execute a PostgreSQL stored procedure (CALL sp_...) and return its INOUT result row if present.
     *
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null|false
     */
    function dbCallProcedure(string $sql, array $params = [], string $role = 'public', bool $abortOnConnFailure = true): array|null|false
    {
        $result = dbQuery($sql, $params, $role, $abortOnConnFailure);
        if ($result === false) {
            return false;
        }

        $row = pg_num_rows($result) > 0 ? pg_fetch_assoc($result) : null;
        pg_free_result($result);
        return $row === false ? null : $row;
    }
}
