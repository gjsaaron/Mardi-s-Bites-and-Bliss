<?php
/**
 * FR-15 / FR-16: GET /api/inventory/readiness.php?days_from=3&days_to=7
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/inventory/InventoryService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $daysFrom = isset($_GET['days_from']) && $_GET['days_from'] !== '' ? (int) $_GET['days_from'] : 3;
    $daysTo = isset($_GET['days_to']) && $_GET['days_to'] !== '' ? (int) $_GET['days_to'] : 7;

    $result = InventoryService::checkReadiness($daysFrom, $daysTo);
    jsonSuccess($result, 'Event stock readiness loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
