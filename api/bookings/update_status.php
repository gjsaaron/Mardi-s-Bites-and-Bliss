<?php
/**
 * FR-09 / FR-10: POST /api/bookings/update_status.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/AdminBookingService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $result = AdminBookingService::updateBookingStatus($input, $admin['id']);
    jsonSuccess($result, 'Booking updated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    $msg = $e->getMessage();
    $code = (str_contains($msg, 'capacity') || str_contains($msg, 'blocked')) ? 409 : 422;
    jsonError($msg, $code);
} catch (Throwable $e) {
    jsonError('Failed to update booking.', 500);
}
