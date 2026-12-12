<?php
/**
 * FR-04: POST /api/bookings/quote.php
 * Public endpoint for custom grazing quote requests (JSON).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/PublicBookingService.php';

requireHttpMethod('POST');

try {
    $input = getJsonBody();
    $result = PublicBookingService::createCustomQuote($input);
    jsonSuccess($result, 'Custom quote request submitted successfully.', 201);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    $msg = $e->getMessage();
    $code = (str_contains($msg, 'fully booked') || str_contains($msg, 'blocked')) ? 409 : 422;
    jsonError($msg, $code);
} catch (Throwable $e) {
    jsonError('Failed to submit custom quote request.', 500);
}
