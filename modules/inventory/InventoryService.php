<?php
/**
 * Consumable Inventory, Recipe Mappings & 3-7 Day Event Readiness Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class InventoryService
{
    private static function toBool(mixed $val): bool
    {
        return $val === true || $val === 't' || $val === 'true' || $val === '1';
    }

    /**
     * List consumable inventory items with optional filters and pagination.
     *
     * @param array<string, mixed> $query
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function listItems(array $query): array
    {
        $category = isset($query['category']) && trim((string) $query['category']) !== ''
            ? trim((string) $query['category'])
            : null;
        $lowStockOnly = !empty($query['low_stock_only']) && $query['low_stock_only'] !== '0' && $query['low_stock_only'] !== 'false';
        $includeInactive = !empty($query['include_inactive']) && $query['include_inactive'] !== '0' && $query['include_inactive'] !== 'false';
        $search = isset($query['search']) && trim((string) $query['search']) !== ''
            ? trim((string) $query['search'])
            : null;
        $pg = validatePagination($query, 50, 100);

        $rows = dbFetchAll(
            'SELECT * FROM fn_list_inventory_items($1, $2, $3, $4, $5, $6)',
            [$category, $lowStockOnly ? 'true' : 'false', $search, $pg['limit'], $pg['offset'], $includeInactive ? 'true' : 'false'],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to list inventory items.');
        }

        $total = count($rows) > 0 ? (int) $rows[0]['total_count'] : 0;
        if ($total === 0 && $pg['offset'] > 0) {
            $probe = dbFetchOne(
                'SELECT total_count FROM fn_list_inventory_items($1, $2, $3, 1, 0, $4)',
                [$category, $lowStockOnly ? 'true' : 'false', $search, $includeInactive ? 'true' : 'false'],
                'admin'
            );
            $total = is_array($probe) ? (int) ($probe['total_count'] ?? 0) : 0;
        }
        $mapped = array_map(static fn (array $r): array => [
            'id'                => (int) $r['id'],
            'item_name'         => (string) $r['item_name'],
            'category'          => (string) $r['category'],
            'unit_of_measure'   => (string) $r['unit_of_measure'],
            'current_stock'     => (float) $r['current_stock'],
            'reorder_threshold' => (float) $r['reorder_threshold'],
            'unit_cost'         => (float) ($r['unit_cost'] ?? 0),
            'is_active'         => self::toBool($r['is_active'] ?? true),
            'is_low_stock'      => self::toBool($r['is_low_stock']),
            'updated_at'        => (string) $r['updated_at'],
        ], $rows);

        return [
            'rows'  => $mapped,
            'total' => $total,
        ];
    }

    /**
     * Create or update a consumable inventory item.
     *
     * @param array<string, mixed> $input
     * @return array{inventory_item_id: int}
     */
    public static function saveItem(array $input, int $adminId): array
    {
        $id = isset($input['id']) && $input['id'] !== null && $input['id'] !== ''
            ? validatePositiveInt($input['id'], 'id')
            : null;
        $itemName = validateRequiredString($input, 'item_name', 'Item name', 150);
        $category = validateRequiredString($input, 'category', 'Category', 80);
        $unit = validateRequiredString($input, 'unit_of_measure', 'Unit of measure', 40);
        $currentStock = isset($input['current_stock']) && $input['current_stock'] !== ''
            ? validateNonNegativeNumber($input['current_stock'], 'current_stock')
            : 0.0;
        $threshold = validateNonNegativeNumber($input['reorder_threshold'] ?? 0, 'reorder_threshold');
        $unitCost = validateNonNegativeNumber($input['unit_cost'] ?? 0, 'unit_cost');
        $isActive = !isset($input['is_active']) || ($input['is_active'] !== false && $input['is_active'] !== 0 && $input['is_active'] !== '0' && $input['is_active'] !== 'false');

        $res = dbCallProcedure(
            'CALL sp_save_inventory_item($1, $2, $3, $4, $5, $6, $7, $8, $9, NULL)',
            [$id, $itemName, $category, $unit, $currentStock, $threshold, $adminId, $unitCost, $isActive ? 'true' : 'false'],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save inventory item.');
        }

        return [
            'inventory_item_id' => (int) ($res['o_inventory_item_id'] ?? 0),
        ];
    }

    /**
     * Delete an unmapped consumable inventory item.
     *
     * @return array{deleted: bool}
     */
    public static function deleteItem(int $inventoryItemId): array
    {
        if ($inventoryItemId <= 0) {
            throw new InvalidArgumentException('Valid inventory_item_id is required.');
        }

        $res = dbCallProcedure(
            'CALL sp_delete_inventory_item($1, NULL)',
            [$inventoryItemId],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to delete inventory item.');
        }

        return [
            'deleted' => self::toBool($res['o_deleted'] ?? true),
        ];
    }

    /**
     * Adjust stock level (Stock_In, Manual_Usage, Spoilage_Adjustment).
     *
     * @param array<string, mixed> $input
     * @return array{inventory_item_id: int, current_stock: float, is_low_stock: bool}
     */
    public static function adjustStock(array $input, int $adminId): array
    {
        $itemId = validatePositiveInt($input['inventory_item_id'] ?? 0, 'inventory_item_id');
        $changeType = validateEnum(
            $input['change_type'] ?? '',
            ['Stock_In', 'Manual_Usage', 'Spoilage_Adjustment'],
            'change_type'
        );
        $qtyChange = validateNonNegativeNumber($input['quantity_change'] ?? null, 'quantity_change');
        if ($qtyChange <= 0) {
            throw new InvalidArgumentException('quantity_change must be greater than zero.');
        }
        $remarks = validateOptionalString($input, 'remarks', 1000);

        $res = dbCallProcedure(
            'CALL sp_adjust_inventory_stock($1, $2, $3, $4, $5, NULL, NULL)',
            [$itemId, $changeType, $qtyChange, $remarks, $adminId],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to adjust inventory stock.');
        }

        return [
            'inventory_item_id' => $itemId,
            'current_stock'     => (float) ($res['o_current_stock'] ?? 0),
            'is_low_stock'      => self::toBool($res['o_is_low_stock'] ?? false),
        ];
    }

    /**
     * List stock audit history logs.
     *
     * @param array<string, mixed> $query
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function listLogs(array $query): array
    {
        $itemId = isset($query['inventory_item_id']) && $query['inventory_item_id'] !== ''
            ? validatePositiveInt($query['inventory_item_id'], 'inventory_item_id')
            : null;
        $pg = validatePagination($query, 50, 100);

        $rows = dbFetchAll(
            'SELECT * FROM fn_list_inventory_logs($1, $2, $3)',
            [$itemId, $pg['limit'], $pg['offset']],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load inventory logs.');
        }

        $total = count($rows) > 0 ? (int) $rows[0]['total_count'] : 0;
        if ($total === 0 && $pg['offset'] > 0) {
            $probe = dbFetchOne(
                'SELECT total_count FROM fn_list_inventory_logs($1, 1, 0)',
                [$itemId],
                'admin'
            );
            $total = is_array($probe) ? (int) ($probe['total_count'] ?? 0) : 0;
        }
        $mapped = array_map(static fn (array $r): array => [
            'id'                 => (int) $r['id'],
            'inventory_item_id'  => (int) $r['inventory_item_id'],
            'item_name'          => (string) $r['item_name'],
            'change_type'        => (string) $r['change_type'],
            'quantity_change'    => (float) $r['quantity_change'],
            'resulting_stock'    => (float) $r['resulting_stock'],
            'related_booking_id' => $r['related_booking_id'] !== null ? (int) $r['related_booking_id'] : null,
            'admin_name'         => $r['admin_name'] !== null ? (string) $r['admin_name'] : null,
            'remarks'            => $r['remarks'] !== null ? (string) $r['remarks'] : null,
            'created_at'         => (string) $r['created_at'],
        ], $rows);

        return [
            'rows'  => $mapped,
            'total' => $total,
        ];
    }

    /**
     * Get consumable mappings for a package_tier_id or addon_tier_id.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getMappings(?int $packageTierId, ?int $addonTierId): array
    {
        if (($packageTierId === null && $addonTierId === null) || ($packageTierId !== null && $addonTierId !== null)) {
            throw new InvalidArgumentException('Provide exactly one of package_tier_id or addon_tier_id.');
        }

        $rows = dbFetchAll(
            'SELECT * FROM fn_get_consumable_mappings($1, $2)',
            [$packageTierId, $addonTierId],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load consumable mappings.');
        }

        return array_map(static fn (array $r): array => [
            'id'                => (int) $r['id'],
            'inventory_item_id' => (int) $r['inventory_item_id'],
            'item_name'         => (string) $r['item_name'],
            'unit_of_measure'   => (string) $r['unit_of_measure'],
            'current_stock'     => (float) $r['current_stock'],
            'required_quantity' => (float) $r['required_quantity'],
        ], $rows);
    }

    /**
     * Replace consumable mappings for a package_tier_id or addon_tier_id.
     *
     * @param array<string, mixed> $input
     * @return array{saved_count: int}
     */
    public static function saveMappings(array $input): array
    {
        $pkgTierId = isset($input['package_tier_id']) && $input['package_tier_id'] !== '' && $input['package_tier_id'] !== null
            ? validatePositiveInt($input['package_tier_id'], 'package_tier_id')
            : null;
        $addonTierId = isset($input['addon_tier_id']) && $input['addon_tier_id'] !== '' && $input['addon_tier_id'] !== null
            ? validatePositiveInt($input['addon_tier_id'], 'addon_tier_id')
            : null;

        if (($pkgTierId === null && $addonTierId === null) || ($pkgTierId !== null && $addonTierId !== null)) {
            throw new InvalidArgumentException('Provide exactly one of package_tier_id or addon_tier_id.');
        }

        $mappings = $input['mappings'] ?? null;
        if (!is_array($mappings)) {
            throw new InvalidArgumentException('mappings must be an array.');
        }

        $res = dbCallProcedure(
            'CALL sp_save_consumable_mappings($1, $2, $3::jsonb, NULL)',
            [$pkgTierId, $addonTierId, json_encode($mappings, JSON_UNESCAPED_SLASHES)],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to save consumable mappings.');
        }

        return [
            'saved_count' => (int) ($res['o_saved_count'] ?? 0),
        ];
    }

    /**
     * Check 3-7 day event stock readiness and deficits.
     *
     * @return array{events: array<int, mixed>, required_totals: array<int, mixed>, shortages: array<int, mixed>}
     */
    public static function checkReadiness(int $daysFrom = 3, int $daysTo = 7): array
    {
        if ($daysFrom < 0 || $daysTo < $daysFrom) {
            throw new InvalidArgumentException('Invalid days_from / days_to range.');
        }

        $row = dbFetchOne('SELECT * FROM fn_check_event_stock_readiness($1, $2)', [$daysFrom, $daysTo], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to check event stock readiness.');
        }

        return [
            'events'          => json_decode((string) ($row['events'] ?? '[]'), true) ?: [],
            'required_totals' => json_decode((string) ($row['required_totals'] ?? '[]'), true) ?: [],
            'shortages'       => json_decode((string) ($row['shortages'] ?? '[]'), true) ?: [],
        ];
    }

    /**
     * Run daily stock readiness check procedure (creates deduplicated shortage/low-stock alerts).
     *
     * @return array{shortage_alerts_created: int, low_stock_alerts_created: int}
     */
    public static function runDailyStockCheck(int $daysFrom = 3, int $daysTo = 7): array
    {
        $res = dbCallProcedure(
            'CALL sp_run_daily_stock_readiness_check($1, $2, NULL, NULL)',
            [$daysFrom, $daysTo],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to run daily stock readiness check.');
        }

        return [
            'shortage_alerts_created'  => (int) ($res['o_shortage_alerts_created'] ?? 0),
            'low_stock_alerts_created' => (int) ($res['o_low_stock_alerts_created'] ?? 0),
        ];
    }
}
