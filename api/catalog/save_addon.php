<?php
/**
 * Admin: POST /api/catalog/save_addon.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $result = CatalogService::saveAddon($input);
    jsonSuccess($result, 'Add-on saved successfully.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 409);
} catch (Throwable $e) {
    jsonError('Failed to save add-on.', 500);
}
