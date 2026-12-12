<?php
/**
 * FR-05: GET /api/bookings/track.php?reference_code=MBB-...&contact=09...
 * Public endpoint for tracking booking status, pricing, items, and payment proofs.
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/PublicBookingService.php';

requireHttpMethod('GET');

try {
    $referenceCode = (string) ($_GET['reference_code'] ?? '');
    $contact = (string) ($_GET['contact'] ?? '');

    $booking = PublicBookingService::trackBooking($referenceCode, $contact);
    if ($booking === null) {
        jsonError('No matching booking found for the provided reference code and contact.', 404);
    }

    jsonSuccess($booking, 'Booking details loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
