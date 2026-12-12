<?php
/**
 * FR-14: POST /api/inventory/mappings_save.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/inventory/InventoryService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $result = InventoryService::saveMappings($input);
    jsonSuccess($result, 'Consumable mappings saved.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to save consumable mappings.', 500);
}
