<?php
/**
 * POST /api/bookings/send_receipt_email.php
 * Public endpoint to email the official digital receipt to the customer
 * after verifying matching reference_code + contact (phone or email).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/PublicBookingService.php';
require_once dirname(__DIR__, 2) . '/modules/notifications/Mailer.php';

requireHttpMethod('POST');

try {
    $input = getJsonBody();
    $referenceCode = trim((string) ($input['reference_code'] ?? ''));
    $contact = trim((string) ($input['contact'] ?? ''));

    $booking = PublicBookingService::trackBooking($referenceCode, $contact);
    if ($booking === null) {
        jsonError('No matching booking found for the provided reference code and contact.', 404);
    }

    if ((float) ($booking['amount_paid_total'] ?? 0) <= 0 && empty($booking['is_fully_paid'])) {
        jsonError('No verified payment found for this booking yet.', 422);
    }

    $targetEmail = '';
    if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
        $targetEmail = $contact;
    } elseif (!empty($booking['customer_email'])) {
        $targetEmail = (string) $booking['customer_email'];
    } elseif (!empty($booking['email'])) {
        $targetEmail = (string) $booking['email'];
    }

    if ($targetEmail === '' || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
        jsonError('Please look up your booking using your email address to receive the receipt by email.', 422);
    }

    $clientName = trim((string) ($booking['client_name'] ?? '')) ?: 'Valued Guest';

    $sent = Mailer::sendPaymentReceiptEmail(
        $targetEmail,
        $clientName,
        (string) ($booking['reference_code'] ?? $referenceCode),
        (string) ($booking['event_type'] ?? 'Event'),
        (string) ($booking['event_date'] ?? ''),
        (string) ($booking['event_location'] ?? ''),
        (float) ($booking['total_price'] ?? 0),
        (float) ($booking['amount_paid_total'] ?? 0),
        (float) ($booking['balance_due'] ?? 0)
    );

    if (!$sent) {
        jsonError('Unable to send receipt email right now. Please check SMTP configuration or try again later.', 500);
    }

    jsonSuccess(['sent' => true, 'email' => $targetEmail], 'Official receipt sent to your email.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to send receipt email.', 500);
}
