<?php
/**
 * Admin: POST /api/catalog/toggle_package.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $pkgId = isset($input['package_id']) ? (int) $input['package_id'] : 0;
    $isActive = array_key_exists('is_active', $input) ? (bool) $input['is_active'] : null;

    $result = CatalogService::togglePackageStatus($pkgId, $isActive);
    jsonSuccess($result, 'Package status updated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 404);
} catch (Throwable $e) {
    jsonError('Failed to update package status.', 500);
}
