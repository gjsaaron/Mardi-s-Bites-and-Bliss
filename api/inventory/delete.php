<?php
/**
 * FR-13: POST /api/inventory/delete.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/inventory/InventoryService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $itemId = isset($input['inventory_item_id']) ? (int) $input['inventory_item_id'] : 0;
    $result = InventoryService::deleteItem($itemId);
    jsonSuccess($result, 'Inventory item deleted.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 409);
} catch (Throwable $e) {
    jsonError('Failed to delete inventory item.', 500);
}
