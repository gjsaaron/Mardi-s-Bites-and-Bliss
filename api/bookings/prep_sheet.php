<?php
/**
 * FR-11: GET /api/bookings/prep_sheet.php?booking_id=42
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/AdminBookingService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $bookingId = validatePositiveInt($_GET['booking_id'] ?? null, 'booking_id');
    $sheet = AdminBookingService::getPrepSheet($bookingId);
    if ($sheet === null) {
        jsonError('Booking not found.', 404);
    }

    jsonSuccess($sheet, 'Prep sheet loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
