<?php
/**
 * Public Catalog & Calendar Availability Service.
 * Uses mardis_public_role ('public') and PostgreSQL stored functions ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';

class CatalogService
{
    /**
     * Fetch active grazing packages and add-ons with their active tiers.
     *
     * @return array{packages: array<int, array<string, mixed>>, addons: array<int, array<string, mixed>>}
     */
    public static function getCatalog(): array
    {
        $packageRows = dbFetchAll('SELECT * FROM fn_get_catalog_packages()', [], 'public');
        if ($packageRows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load catalog packages.');
        }

        $addonRows = dbFetchAll('SELECT * FROM fn_get_catalog_addons()', [], 'public');
        if ($addonRows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load catalog add-ons.');
        }

        $packages = array_map(static function (array $row): array {
            $tiers = json_decode((string) ($row['tiers'] ?? '[]'), true);
            if (!is_array($tiers)) {
                $tiers = [];
            }

            return [
                'id'              => (int) $row['id'],
                'name'            => (string) $row['name'],
                'description'     => (string) $row['description'],
                'inclusions_text' => (string) $row['inclusions_text'],
                'tiers'           => array_map(static fn (array $t): array => [
                    'id'        => (int) $t['id'],
                    'pax_count' => (int) $t['pax_count'],
                    'price'     => (float) $t['price'],
                ], $tiers),
            ];
        }, $packageRows);

        $addons = array_map(static function (array $row): array {
            $tiers = json_decode((string) ($row['tiers'] ?? '[]'), true);
            if (!is_array($tiers)) {
                $tiers = [];
            }

            return [
                'id'          => (int) $row['id'],
                'name'        => (string) $row['name'],
                'description' => (string) $row['description'],
                'tiers'       => array_map(static fn (array $t): array => [
                    'id'        => (int) $t['id'],
                    'pax_label' => (string) $t['pax_label'],
                    'price'     => (float) $t['price'],
                ], $tiers),
            ];
        }, $addonRows);

        return [
            'packages' => $packages,
            'addons'   => $addons,
        ];
    }

    /**
     * Fetch daily event slot availability for a given year and month.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getMonthAvailability(int $year, int $month): array
    {
        if ($year < 2000 || $year > 2100) {
            throw new InvalidArgumentException('Year must be between 2000 and 2100.');
        }
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('Month must be between 1 and 12.');
        }

        $rows = dbFetchAll(
            'SELECT * FROM fn_get_month_availability($1, $2)',
            [$year, $month],
            'public'
        );
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load calendar availability.');
        }

        return array_map(static function (array $row): array {
            $isAvail = $row['is_available'] === true
                || $row['is_available'] === 't'
                || $row['is_available'] === 'true'
                || $row['is_available'] === '1';

            return [
                'date'            => (string) $row['calendar_date'],
                'max_events'      => (int) $row['max_events'],
                'confirmed_count' => (int) $row['confirmed_count'],
                'remaining_slots' => (int) $row['remaining_slots'],
                'is_available'    => $isAvail,
            ];
        }, $rows);
    }
}
