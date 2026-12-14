<?php
/**
 * FR-09: GET /api/bookings/detail.php?booking_id=42
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/AdminBookingService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $bookingId = validatePositiveInt($_GET['booking_id'] ?? null, 'booking_id');
    $detail = AdminBookingService::getBookingDetail($bookingId);
    if ($detail === null) {
        jsonError('Booking not found.', 404);
    }

    jsonSuccess($detail, 'Booking detail loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
