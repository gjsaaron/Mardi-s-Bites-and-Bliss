<?php
/**
 * FR-13: POST /api/inventory/save.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/inventory/InventoryService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $result = InventoryService::saveItem($input, $admin['id']);
    jsonSuccess($result, 'Inventory item saved.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 409);
} catch (Throwable $e) {
    jsonError('Failed to save inventory item.', 500);
}
