<?php
/**
 * Platform Site Settings Service.
 * Uses mardis_public_role ('public') for reads and mardis_admin_role ('admin') for updates.
 */

require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class SettingsService
{
    /** @var array<string, mixed>|null */
    private static ?array $cached = null;

    /**
     * Config-backed safe fallback defaults when DB is unavailable or unseeded.
     *
     * @return array<string, mixed>
     */
    public static function getDefaults(): array
    {
        return [
            'business_name'          => APP_NAME,
            'tagline'                => APP_TAGLINE,
            'contact_mobile'         => '+63 917 555 0148',
            'contact_email'          => 'hello@mardisbites.ph',
            'business_address'       => 'Real, Calamba, Laguna',
            'payment_number'         => '0917 555 0148',
            'down_payment_rate'      => (float) DOWN_PAYMENT_RATE,
            'down_payment_percent'   => (int) round(((float) DOWN_PAYMENT_RATE) * 100),
            'prep_lead_days'         => 3,
            'stock_alert_min_days'   => 3,
            'stock_alert_max_days'   => 7,
            'default_daily_capacity' => 3,
            'payment_channels'       => [
                ['method' => 'GCash', 'account_name' => APP_NAME, 'account_number' => '0917 555 0148', 'qr_image' => ''],
                ['method' => 'Maya', 'account_name' => APP_NAME, 'account_number' => '0917 555 0148', 'qr_image' => ''],
                ['method' => 'Bank Transfer (BPI)', 'account_name' => APP_NAME, 'account_number' => '1234-5678-90', 'qr_image' => ''],
            ],
            'updated_at'             => null,
        ];
    }

    /**
     * Fetch configurable platform settings via fn_get_site_settings().
     *
     * @return array<string, mixed>
     */
    public static function getSettings(bool $bypassCache = false): array
    {
        if (!$bypassCache && self::$cached !== null) {
            return self::$cached;
        }

        $defaults = self::getDefaults();

        try {
            $row = dbFetchOne('SELECT * FROM fn_get_site_settings()', [], 'public');
            if ($row === false || $row === null) {
                return $defaults;
            }

            $rate = isset($row['down_payment_rate']) ? (float) $row['down_payment_rate'] : (float) $defaults['down_payment_rate'];
            $rate = max(0.10, min(1.00, round($rate, 2)));

            $channelsRaw = $row['payment_channels'] ?? null;
            $channels = is_string($channelsRaw) ? json_decode($channelsRaw, true) : $channelsRaw;
            if (!is_array($channels)) {
                $channels = $defaults['payment_channels'];
            }

            self::$cached = [
                'business_name'          => (string) ($row['business_name'] ?? $defaults['business_name']),
                'tagline'                => (string) ($row['tagline'] ?? $defaults['tagline']),
                'contact_mobile'         => (string) ($row['contact_mobile'] ?? $defaults['contact_mobile']),
                'contact_email'          => (string) ($row['contact_email'] ?? $defaults['contact_email']),
                'business_address'       => (string) $defaults['business_address'],
                'payment_number'         => (string) ($row['payment_number'] ?? $defaults['payment_number']),
                'down_payment_rate'      => $rate,
                'down_payment_percent'   => (int) round($rate * 100),
                'prep_lead_days'         => (int) ($row['prep_lead_days'] ?? $defaults['prep_lead_days']),
                'stock_alert_min_days'   => (int) ($row['stock_alert_min_days'] ?? $defaults['stock_alert_min_days']),
                'stock_alert_max_days'   => (int) ($row['stock_alert_max_days'] ?? $defaults['stock_alert_max_days']),
                'default_daily_capacity' => (int) ($row['default_daily_capacity'] ?? $defaults['default_daily_capacity']),
                'payment_channels'       => self::normalizePaymentChannels($channels),
                'updated_at'             => isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            ];

            return self::$cached;
        } catch (Throwable $e) {
            return $defaults;
        }
    }

    /**
     * Validate and save platform settings via sp_save_site_settings() (admin ONLY).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function saveSettings(array $input, int $adminId): array
    {
        $businessName = validateRequiredString($input, 'business_name', 'Business name', 160);
        $tagline = validateOptionalString($input, 'tagline', 255) ?? '';
        $contactMobile = validateRequiredString($input, 'contact_mobile', 'Contact mobile', 40);
        $contactEmail = validateEmail($input['contact_email'] ?? null, true);
        $previousSettings = self::getSettings(true);
        $previousChannels = is_array($previousSettings['payment_channels'] ?? null)
            ? $previousSettings['payment_channels']
            : [];

        $channels = array_key_exists('payment_channels', $input) && is_array($input['payment_channels'])
            ? self::normalizePaymentChannels($input['payment_channels'])
            : $previousChannels;
        $rawPayNum = trim((string) ($input['payment_number'] ?? ''));
        if ($rawPayNum === '') {
            $rawPayNum = (string) ($channels[0]['account_number'] ?? $contactMobile);
        }
        $paymentNumber = mb_substr($rawPayNum, 0, 60);

        if (isset($input['down_payment_rate']) && $input['down_payment_rate'] !== '' && $input['down_payment_rate'] !== null) {
            if (!is_numeric($input['down_payment_rate'])) {
                throw new InvalidArgumentException('down_payment_rate must be a decimal between 0.10 and 1.00.');
            }
            $dpRate = round((float) $input['down_payment_rate'], 2);
        } elseif (isset($input['down_payment_percent']) && $input['down_payment_percent'] !== '' && $input['down_payment_percent'] !== null) {
            if (!is_numeric($input['down_payment_percent'])) {
                throw new InvalidArgumentException('down_payment_percent must be a number between 10 and 100.');
            }
            $dpRate = round(((float) $input['down_payment_percent']) / 100.0, 2);
        } else {
            throw new InvalidArgumentException('Down payment rate is required.');
        }

        if ($dpRate < 0.10 || $dpRate > 1.00) {
            throw new InvalidArgumentException('Down payment percentage must be between 10% and 100%.');
        }

        $prepLeadDays = self::validateIntRange($input['prep_lead_days'] ?? null, 'Prep lead days', 0, 30);
        $stockMinDays = self::validateIntRange($input['stock_alert_min_days'] ?? null, 'Stock alert min days', 1, 14);
        $stockMaxDays = self::validateIntRange($input['stock_alert_max_days'] ?? null, 'Stock alert max days', $stockMinDays, 30);
        $defaultCapacity = self::validateIntRange($input['default_daily_capacity'] ?? null, 'Default daily capacity', 1, 20);

        $res = dbCallProcedure(
            'CALL sp_save_site_settings($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, NULL)',
            [
                $businessName,
                $tagline,
                $contactMobile,
                $contactEmail,
                $paymentNumber,
                $dpRate,
                $prepLeadDays,
                $stockMinDays,
                $stockMaxDays,
                $defaultCapacity,
                $adminId,
                json_encode($channels, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save platform settings.');
        }

        self::$cached = null;
        self::cleanupRemovedQrImages($previousChannels, $channels);
        return self::getSettings(true);
    }

    /**
     * Delete orphaned uploaded QR files that are no longer referenced by saved channels.
     *
     * @param array<int, array<string, mixed>> $previousChannels
     * @param array<int, array<string, mixed>> $currentChannels
     */
    private static function cleanupRemovedQrImages(array $previousChannels, array $currentChannels): void
    {
        $kept = [];
        foreach ($currentChannels as $ch) {
            $qr = trim((string) ($ch['qr_image'] ?? ''));
            if ($qr !== '') {
                $kept[$qr] = true;
            }
        }

        $qrDirReal = realpath(ROOT_PATH . '/assets/images/qr');
        if ($qrDirReal === false) {
            return;
        }

        foreach ($previousChannels as $ch) {
            $oldQr = trim((string) ($ch['qr_image'] ?? ''));
            if ($oldQr === '' || isset($kept[$oldQr])) {
                continue;
            }
            if (preg_match('#^assets/images/qr/qr_[a-f0-9]+\.(jpg|png|webp)$#', $oldQr) !== 1) {
                continue;
            }
            $absPath = realpath(ROOT_PATH . '/' . $oldQr);
            if ($absPath !== false && str_starts_with($absPath, $qrDirReal . DIRECTORY_SEPARATOR) && is_file($absPath)) {
                @unlink($absPath);
            }
        }
    }

    /**
     * Normalize payment_channels array entries.
     *
     * @param array<int, mixed> $raw
     * @return array<int, array{method:string, account_name:string, account_number:string, qr_image:string}>
     */
    private static function normalizePaymentChannels(array $raw): array
    {
        $out = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $method = trim((string) ($item['method'] ?? ''));
            $accName = trim((string) ($item['account_name'] ?? ''));
            $accNum = trim((string) ($item['account_number'] ?? ''));
            $qr = trim((string) ($item['qr_image'] ?? ''));
            if ($method === '' || $accNum === '') {
                continue;
            }
            if ($qr !== '' && (str_contains($qr, '..') || preg_match('#^assets/images/qr/[A-Za-z0-9._-]+$#', $qr) !== 1)) {
                $qr = '';
            }
            $out[] = [
                'method'         => mb_substr($method, 0, 80),
                'account_name'   => mb_substr($accName !== '' ? $accName : APP_NAME, 0, 120),
                'account_number' => mb_substr($accNum, 0, 80),
                'qr_image'       => mb_substr($qr, 0, 255),
            ];
        }
        return $out;
    }

    /**
     * Validate and store an uploaded QR code image under assets/images/qr/.
     *
     * @param array<string, mixed> $file
     * @return array{qr_image:string}
     */
    public static function uploadQrImage(array $file): array
    {
        if (!isset($file['tmp_name'], $file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Valid QR image upload is required.');
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('QR image must be under 5 MB.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, (string) $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            throw new InvalidArgumentException('Only JPG, PNG, or WEBP QR images are allowed.');
        }

        $qrDir = ROOT_PATH . '/assets/images/qr';
        if (!is_dir($qrDir) && !mkdir($qrDir, 0755, true) && !is_dir($qrDir)) {
            throw new RuntimeException('Unable to create QR upload directory.');
        }

        $filename = 'qr_' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        $dest = $qrDir . '/' . $filename;
        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            throw new RuntimeException('Failed to save uploaded QR image.');
        }

        return ['qr_image' => 'assets/images/qr/' . $filename];
    }

    private static function validateIntRange(mixed $value, string $fieldName, int $min, int $max): int
    {
        if (is_bool($value) || is_array($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("{$fieldName} must be a whole number between {$min} and {$max}.");
        }
        $intVal = (int) $value;
        if ($intVal < $min || $intVal > $max) {
            throw new InvalidArgumentException("{$fieldName} must be between {$min} and {$max}.");
        }
        return $intVal;
    }
}
