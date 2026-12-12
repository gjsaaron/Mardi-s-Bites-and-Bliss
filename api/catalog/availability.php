<?php
/**
 * FR-02: GET /api/catalog/availability.php?year=2026&month=12
 * Public endpoint returning daily slot availability for a calendar month.
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/catalog/CatalogService.php';

requireHttpMethod('GET');

try {
    $year = isset($_GET['year']) && $_GET['year'] !== '' ? (int) $_GET['year'] : (int) date('Y');
    $month = isset($_GET['month']) && $_GET['month'] !== '' ? (int) $_GET['month'] : (int) date('n');

    $availability = CatalogService::getMonthAvailability($year, $month);
    jsonSuccess($availability, 'Availability loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
