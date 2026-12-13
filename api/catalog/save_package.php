<?php
/**
 * Admin: POST /api/catalog/save_package.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $result = CatalogService::savePackage($input);
    jsonSuccess($result, 'Package saved successfully.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 409);
} catch (Throwable $e) {
    jsonError('Failed to save package.', 500);
}
