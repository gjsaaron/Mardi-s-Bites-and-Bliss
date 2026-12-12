<?php
/**
 * FR-20: GET /api/finance/export_csv.php?report_type=cashflow|bookings|expenses|sales&date_from=&date_to=
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/finance/ReportService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $reportType = (string) ($_GET['report_type'] ?? 'cashflow');
    $dateFrom = isset($_GET['date_from']) ? (string) $_GET['date_from'] : null;
    $dateTo = isset($_GET['date_to']) ? (string) $_GET['date_to'] : null;

    $csv = ReportService::buildCsv($reportType, $dateFrom, $dateTo);
    $safeType = preg_replace('/[^a-z_]/', '', strtolower($reportType)) ?: 'report';
    $filename = "mardis_{$safeType}_" . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    echo $csv;
    exit;
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to export CSV report.', 500);
}
