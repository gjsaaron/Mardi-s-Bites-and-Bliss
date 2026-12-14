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

    /**
     * Admin: list all packages (active and inactive) with their tiers.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAdminPackages(): array
    {
        $rows = dbFetchAll('SELECT * FROM fn_admin_list_packages()', [], 'admin');
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load admin packages.');
        }

        return array_map(static function (array $row): array {
            $tiers = json_decode((string) ($row['tiers'] ?? '[]'), true);
            if (!is_array($tiers)) {
                $tiers = [];
            }

            $isActive = $row['is_active'] === true || $row['is_active'] === 't' || $row['is_active'] === 'true' || $row['is_active'] === '1';

            return [
                'id'              => (int) $row['id'],
                'name'            => (string) $row['name'],
                'description'     => (string) $row['description'],
                'inclusions_text' => (string) $row['inclusions_text'],
                'is_active'       => $isActive,
                'sort_order'      => (int) $row['sort_order'],
                'tiers'           => array_map(static fn (array $t): array => [
                    'id'        => (int) $t['id'],
                    'pax_count' => (int) $t['pax_count'],
                    'price'     => (float) $t['price'],
                    'is_active' => ($t['is_active'] ?? true) === true || ($t['is_active'] ?? '') === 't',
                ], $tiers),
            ];
        }, $rows);
    }

    /**
     * Admin: create or update a package and sync its pax tiers.
     *
     * @param array<string, mixed> $input
     * @return array{package_id: int}
     */
    public static function savePackage(array $input): array
    {
        require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

        $id = isset($input['id']) && $input['id'] !== null && $input['id'] !== ''
            ? validatePositiveInt($input['id'], 'id')
            : null;
        $name = validateRequiredString($input, 'name', 'Package name', 120);
        $description = validateOptionalString($input, 'description', 1000) ?? '';
        $inclusionsText = validateOptionalString($input, 'inclusions_text', 2000) ?? '';
        $isActive = !isset($input['is_active']) || ($input['is_active'] !== false && $input['is_active'] !== 0 && $input['is_active'] !== '0' && $input['is_active'] !== 'false');

        $rawTiers = $input['tiers'] ?? null;
        if (!is_array($rawTiers) || count($rawTiers) === 0) {
            throw new InvalidArgumentException('At least one pax tier is required.');
        }

        $normalizedTiers = [];
        foreach ($rawTiers as $tier) {
            if (!is_array($tier)) {
                throw new InvalidArgumentException('Each tier must be an object.');
            }
            $normalizedTiers[] = [
                'pax_count' => validatePositiveIntRange($tier['pax_count'] ?? 0, 'Tier pax count', 1, 2000),
                'price'     => validateNonNegativeNumber($tier['price'] ?? null, 'Tier price'),
            ];
        }

        $res = dbCallProcedure(
            'CALL sp_admin_save_package($1, $2, $3, $4, $5, $6::jsonb, NULL)',
            [
                $id,
                $name,
                $description,
                $inclusionsText,
                $isActive ? 'true' : 'false',
                json_encode($normalizedTiers, JSON_UNESCAPED_SLASHES),
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save package.');
        }

        return [
            'package_id' => (int) ($res['o_package_id'] ?? 0),
        ];
    }

    /**
     * Admin: toggle active/inactive status of a package.
     *
     * @return array{package_id: int, is_active: bool}
     */
    public static function togglePackageStatus(int $packageId, ?bool $isActive = null): array
    {
        if ($packageId <= 0) {
            throw new InvalidArgumentException('Valid package_id is required.');
        }

        $activeParam = $isActive === null ? null : ($isActive ? 'true' : 'false');
        $res = dbCallProcedure(
            'CALL sp_admin_toggle_package_status($1, $2, NULL)',
            [$packageId, $activeParam],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to update package status.');
        }

        $val = $res['o_is_active'] ?? false;
        return [
            'package_id' => $packageId,
            'is_active'  => $val === true || $val === 't' || $val === 'true' || $val === '1',
        ];
    }

    /**
     * Admin: list all optional add-ons (active and inactive) with their tiers.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAdminAddons(): array
    {
        $rows = dbFetchAll('SELECT * FROM fn_admin_list_addons()', [], 'admin');
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load admin add-ons.');
        }

        return array_map(static function (array $row): array {
            $tiers = json_decode((string) ($row['tiers'] ?? '[]'), true);
            if (!is_array($tiers)) {
                $tiers = [];
            }

            $isActive = $row['is_active'] === true || $row['is_active'] === 't' || $row['is_active'] === 'true' || $row['is_active'] === '1';

            return [
                'id'          => (int) $row['id'],
                'name'        => (string) $row['name'],
                'description' => (string) $row['description'],
                'is_active'   => $isActive,
                'sort_order'  => (int) $row['sort_order'],
                'tiers'       => array_map(static fn (array $t): array => [
                    'id'        => (int) $t['id'],
                    'pax_label' => (string) $t['pax_label'],
                    'price'     => (float) $t['price'],
                    'is_active' => ($t['is_active'] ?? true) === true || ($t['is_active'] ?? '') === 't',
                ], $tiers),
            ];
        }, $rows);
    }

    /**
     * Admin: create or update an optional add-on and sync its option/pax tiers.
     *
     * @param array<string, mixed> $input
     * @return array{addon_id: int}
     */
    public static function saveAddon(array $input): array
    {
        require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

        $id = isset($input['id']) && $input['id'] !== null && $input['id'] !== ''
            ? validatePositiveInt($input['id'], 'id')
            : null;
        $name = validateRequiredString($input, 'name', 'Add-on name', 120);
        $description = validateOptionalString($input, 'description', 1000) ?? '';
        $isActive = !isset($input['is_active']) || ($input['is_active'] !== false && $input['is_active'] !== 0 && $input['is_active'] !== '0' && $input['is_active'] !== 'false');

        $rawTiers = $input['tiers'] ?? null;
        if (!is_array($rawTiers) || count($rawTiers) === 0) {
            throw new InvalidArgumentException('At least one pricing tier is required.');
        }

        $normalizedTiers = [];
        $seenLabels = [];
        foreach ($rawTiers as $tier) {
            if (!is_array($tier)) {
                throw new InvalidArgumentException('Each tier must be an object.');
            }
            $paxLabel = validateRequiredString($tier, 'pax_label', 'Tier option / pax label', 80);
            $lowerLabel = strtolower($paxLabel);
            if (isset($seenLabels[$lowerLabel])) {
                throw new InvalidArgumentException("Duplicate tier option \"{$paxLabel}\". Each tier option must be unique.");
            }
            $seenLabels[$lowerLabel] = true;

            $normalizedTiers[] = [
                'pax_label' => $paxLabel,
                'price'     => validateNonNegativeNumber($tier['price'] ?? null, 'Tier price'),
            ];
        }

        $res = dbCallProcedure(
            'CALL sp_admin_save_addon($1, $2, $3, $4, $5::jsonb, NULL)',
            [
                $id,
                $name,
                $description,
                $isActive ? 'true' : 'false',
                json_encode($normalizedTiers, JSON_UNESCAPED_SLASHES),
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save add-on.');
        }

        return [
            'addon_id' => (int) ($res['o_addon_id'] ?? 0),
        ];
    }

    /**
     * Admin: toggle active/inactive status of an optional add-on.
     *
     * @return array{addon_id: int, is_active: bool}
     */
    public static function toggleAddonStatus(int $addonId, ?bool $isActive = null): array
    {
        if ($addonId <= 0) {
            throw new InvalidArgumentException('Valid addon_id is required.');
        }

        $activeParam = $isActive === null ? null : ($isActive ? 'true' : 'false');
        $res = dbCallProcedure(
            'CALL sp_admin_toggle_addon_status($1, $2, NULL)',
            [$addonId, $activeParam],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to update add-on status.');
        }

        $val = $res['o_is_active'] ?? false;
        return [
            'addon_id'  => $addonId,
            'is_active' => $val === true || $val === 't' || $val === 'true' || $val === '1',
        ];
    }
}
