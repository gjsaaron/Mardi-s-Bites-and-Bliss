<?php
/**
 * FR-13: GET /api/inventory/logs.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/inventory/InventoryService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $result = InventoryService::listLogs($_GET);
    jsonSuccess($result, 'Inventory logs loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
