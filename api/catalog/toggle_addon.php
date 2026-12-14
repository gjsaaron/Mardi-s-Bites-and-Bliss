<?php
/**
 * Admin: POST /api/catalog/toggle_addon.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $addonId = isset($input['addon_id']) ? (int) $input['addon_id'] : 0;
    $isActive = array_key_exists('is_active', $input) ? (bool) $input['is_active'] : null;

    $result = CatalogService::toggleAddonStatus($addonId, $isActive);
    jsonSuccess($result, 'Add-on status updated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 404);
} catch (Throwable $e) {
    jsonError('Failed to update add-on status.', 500);
}
