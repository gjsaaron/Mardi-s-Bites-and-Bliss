<?php
/**
 * FR-05: GET /api/bookings/lookup.php?reference_code=MBB-...&contact=09...
 * Ad-blocker-safe alias for /api/bookings/track.php.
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
    jsonError('Failed to look up booking details.', 500);
}
