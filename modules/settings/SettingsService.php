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
            'payment_number'         => '0917 555 0148',
            'down_payment_rate'      => (float) DOWN_PAYMENT_RATE,
            'down_payment_percent'   => (int) round(((float) DOWN_PAYMENT_RATE) * 100),
            'prep_lead_days'         => 3,
            'stock_alert_min_days'   => 3,
            'stock_alert_max_days'   => 7,
            'default_daily_capacity' => 3,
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

            self::$cached = [
                'business_name'          => (string) ($row['business_name'] ?? $defaults['business_name']),
                'tagline'                => (string) ($row['tagline'] ?? $defaults['tagline']),
                'contact_mobile'         => (string) ($row['contact_mobile'] ?? $defaults['contact_mobile']),
                'contact_email'          => (string) ($row['contact_email'] ?? $defaults['contact_email']),
                'payment_number'         => (string) ($row['payment_number'] ?? $defaults['payment_number']),
                'down_payment_rate'      => $rate,
                'down_payment_percent'   => (int) round($rate * 100),
                'prep_lead_days'         => (int) ($row['prep_lead_days'] ?? $defaults['prep_lead_days']),
                'stock_alert_min_days'   => (int) ($row['stock_alert_min_days'] ?? $defaults['stock_alert_min_days']),
                'stock_alert_max_days'   => (int) ($row['stock_alert_max_days'] ?? $defaults['stock_alert_max_days']),
                'default_daily_capacity' => (int) ($row['default_daily_capacity'] ?? $defaults['default_daily_capacity']),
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
        $paymentNumber = validateRequiredString($input, 'payment_number', 'GCash / Maya number', 60);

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
            'CALL sp_save_site_settings($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, NULL)',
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
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save platform settings.');
        }

        self::$cached = null;
        return self::getSettings(true);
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
