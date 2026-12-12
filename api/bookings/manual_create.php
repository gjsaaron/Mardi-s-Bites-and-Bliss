<?php
/**
 * FR-08: POST /api/bookings/manual_create.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/AdminBookingService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $result = AdminBookingService::createManualBooking($input, $admin['id']);
    jsonSuccess($result, 'Manual booking created.', 201);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    $msg = $e->getMessage();
    $code = (str_contains($msg, 'capacity') || str_contains($msg, 'blocked')) ? 409 : 422;
    jsonError($msg, $code);
} catch (Throwable $e) {
    jsonError('Failed to create manual booking.', 500);
}
