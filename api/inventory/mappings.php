<?php
/**
 * FR-14: GET /api/inventory/mappings.php?package_tier_id=&addon_tier_id=
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/inventory/InventoryService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $pkgTierId = isset($_GET['package_tier_id']) && $_GET['package_tier_id'] !== '' ? (int) $_GET['package_tier_id'] : null;
    $addonTierId = isset($_GET['addon_tier_id']) && $_GET['addon_tier_id'] !== '' ? (int) $_GET['addon_tier_id'] : null;

    $mappings = InventoryService::getMappings($pkgTierId, $addonTierId);
    jsonSuccess(['mappings' => $mappings], 'Consumable mappings loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
