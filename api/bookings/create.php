<?php
/**
 * FR-03: POST /api/bookings/create.php
 * Public endpoint for standard guest booking submission (multipart/form-data or JSON).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/PublicBookingService.php';

requireHttpMethod('POST');

try {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $input = str_contains($contentType, 'application/json') ? getJsonBody() : $_POST;
    $receiptFile = $_FILES['receipt_file'] ?? null;

    $result = PublicBookingService::createStandardBooking($input, $receiptFile);
    jsonSuccess($result, 'Booking request submitted successfully.', 201);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    $msg = $e->getMessage();
    $code = (str_contains($msg, 'fully booked') || str_contains($msg, 'blocked')) ? 409 : 422;
    jsonError($msg, $code);
} catch (Throwable $e) {
    jsonError('Failed to submit booking request.', 500);
}
