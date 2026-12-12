<?php
/**
 * FR-20: GET /api/finance/cashflow_summary.php?date_from=2026-01-01&date_to=2026-12-31
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/finance/FinanceService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $dateFrom = isset($_GET['date_from']) ? (string) $_GET['date_from'] : null;
    $dateTo = isset($_GET['date_to']) ? (string) $_GET['date_to'] : null;

    $summary = FinanceService::getCashflowSummary($dateFrom, $dateTo);
    jsonSuccess($summary, 'Cash flow summary loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
