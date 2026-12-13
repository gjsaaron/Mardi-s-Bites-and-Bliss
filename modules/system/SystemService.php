<?php
/**
 * System & High Availability Monitoring Service.
 * Uses fn_get_db_node_status() ('public') and fn_get_replication_status() ('admin').
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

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

    /**
     * Load persisted site & booking settings.
     *
     * @return array<string, mixed>
     */
    public static function getSiteSettings(): array
    {
        $row = dbFetchOne('SELECT * FROM fn_get_site_settings()', [], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load site settings.');
        }

        if ($row === null) {
            return [
                'business_name'          => "Mardi's Bites & Bliss",
                'contact_phone'          => '+63 917 555 0148',
                'contact_email'          => 'hello@mardisbites.ph',
                'gcash_number'           => '0917 555 0148',
                'down_payment_percent'   => 50,
                'prep_lead_days'         => 3,
                'reminder_lead_days'     => 2,
                'default_daily_capacity' => 3,
                'payment_channels'       => [],
                'updated_at'             => null,
            ];
        }

        $channels = json_decode((string) ($row['payment_channels'] ?? '[]'), true);
        if (!is_array($channels)) {
            $channels = [];
        }

        return [
            'business_name'          => (string) $row['business_name'],
            'contact_phone'          => (string) $row['contact_phone'],
            'contact_email'          => (string) $row['contact_email'],
            'gcash_number'           => (string) $row['gcash_number'],
            'down_payment_percent'   => (int) $row['down_payment_percent'],
            'prep_lead_days'         => (int) $row['prep_lead_days'],
            'reminder_lead_days'     => (int) $row['reminder_lead_days'],
            'default_daily_capacity' => (int) $row['default_daily_capacity'],
            'payment_channels'       => $channels,
            'updated_at'             => (string) $row['updated_at'],
        ];
    }

    /**
     * Validate and persist site & booking settings.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function saveSiteSettings(array $input): array
    {
        $businessName = validateRequiredString($input, 'business_name', 'Business name', 160);
        $contactPhone = validateRequiredString($input, 'contact_phone', 'Contact phone', 40);
        $contactEmail = validateEmail($input['contact_email'] ?? '', true) ?? '';
        $gcashNumber = validateRequiredString($input, 'gcash_number', 'GCash / Maya number', 80);

        $dpPercent = validatePositiveInt($input['down_payment_percent'] ?? 0, 'Down payment percentage');
        $prepDays = validatePositiveInt($input['prep_lead_days'] ?? 0, 'Prep lead days');
        $reminderDays = validatePositiveInt($input['reminder_lead_days'] ?? 0, 'Reminder lead days');
        $dailyCap = validatePositiveInt($input['default_daily_capacity'] ?? 0, 'Default daily capacity');

        $rawChannels = $input['payment_channels'] ?? [];
        $cleanChannels = [];
        if (is_array($rawChannels)) {
            foreach ($rawChannels as $ch) {
                if (!is_array($ch)) {
                    continue;
                }
                $method = trim((string) ($ch['method'] ?? ''));
                $accName = trim((string) ($ch['account_name'] ?? ''));
                $accNum = trim((string) ($ch['account_number'] ?? ''));
                $qrImg = trim((string) ($ch['qr_image'] ?? ''));
                if ($method === '' || $accName === '' || $accNum === '') {
                    continue;
                }
                $cleanChannels[] = [
                    'method'         => mb_substr($method, 0, 80),
                    'account_name'   => mb_substr($accName, 0, 120),
                    'account_number' => mb_substr($accNum, 0, 80),
                    'qr_image'       => mb_substr($qrImg, 0, 255),
                ];
            }
        }

        $ok = dbCallProcedure(
            'CALL sp_save_site_settings($1, $2, $3, $4, $5, $6, $7, $8, $9::jsonb)',
            [
                $businessName,
                $contactPhone,
                $contactEmail,
                $gcashNumber,
                $dpPercent,
                $prepDays,
                $reminderDays,
                $dailyCap,
                json_encode($cleanChannels, JSON_UNESCAPED_SLASHES),
            ],
            'admin'
        );

        if ($ok === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save site settings.');
        }

        return self::getSiteSettings();
    }

    /**
     * Save an uploaded payment QR image under assets/images/qr/.
     *
     * @param array<string, mixed> $file
     */
    public static function uploadQrImage(array $file): string
    {
        $validated = validateReceiptUpload($file);
        $qrDir = dirname(__DIR__, 2) . '/assets/images/qr';
        if (!is_dir($qrDir) && !mkdir($qrDir, 0755, true) && !is_dir($qrDir)) {
            throw new RuntimeException('Unable to prepare QR upload directory.');
        }

        $fileName = 'qr-' . bin2hex(random_bytes(8)) . '.' . $validated['extension'];
        $destPath = $qrDir . DIRECTORY_SEPARATOR . $fileName;

        $moved = is_uploaded_file($validated['tmp_name'])
            ? move_uploaded_file($validated['tmp_name'], $destPath)
            : copy($validated['tmp_name'], $destPath);

        if (!$moved) {
            throw new RuntimeException('Failed to save uploaded QR image.');
        }

        return 'assets/images/qr/' . $fileName;
    }
}
