<?php
/**
 * Admin: GET /api/catalog/admin_packages.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $packages = CatalogService::getAdminPackages();
    $addons = CatalogService::getAdminAddons();
    jsonSuccess([
        'packages' => $packages,
        'addons'   => $addons,
    ], 'Admin catalog loaded.');
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
