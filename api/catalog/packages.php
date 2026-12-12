<?php
/**
 * FR-01: GET /api/catalog/packages.php
 * Public endpoint returning active grazing packages and add-ons with tiers.
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('GET');

try {
    $catalog = CatalogService::getCatalog();
    jsonSuccess($catalog, 'Catalog loaded.');
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
