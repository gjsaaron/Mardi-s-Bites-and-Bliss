<?php
/**
 * FR-09: GET /api/bookings/admin_list.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/AdminBookingService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $result = AdminBookingService::listBookings($_GET);
    jsonSuccess($result, 'Bookings loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    error_log('[api/bookings/admin_list] ' . $e->getMessage());
    jsonError('Failed to load bookings.', 500);
}
