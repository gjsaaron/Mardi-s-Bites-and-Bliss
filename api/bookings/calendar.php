<?php
/**
 * FR-07: GET /api/bookings/calendar.php?year=2026&month=12
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/CalendarService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $year = isset($_GET['year']) && $_GET['year'] !== '' ? (int) $_GET['year'] : (int) date('Y');
    $month = isset($_GET['month']) && $_GET['month'] !== '' ? (int) $_GET['month'] : (int) date('n');

    $days = CalendarService::getAdminCalendar($year, $month);
    jsonSuccess(['days' => $days], 'Calendar loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    error_log('[api/bookings/calendar] ' . $e->getMessage());
    jsonError('Failed to load calendar.', 500);
}
