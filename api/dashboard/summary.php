<?php
/**
 * FR-17: GET /api/dashboard/summary.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/dashboard/DashboardService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $summary = DashboardService::getSummary();
    jsonSuccess($summary, 'Dashboard summary loaded.');
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
