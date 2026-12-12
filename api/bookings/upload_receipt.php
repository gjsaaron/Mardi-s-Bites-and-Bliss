<?php
/**
 * FR-05: POST /api/bookings/upload_receipt.php
 * Public endpoint for uploading a payment receipt via Reference Tracker.
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/PublicBookingService.php';

requireHttpMethod('POST');

try {
    if (!isset($_FILES['receipt_file'])) {
        jsonError('Receipt image file is required.', 422);
    }

    $result = PublicBookingService::uploadPaymentProof($_POST, $_FILES['receipt_file']);
    jsonSuccess($result, 'Payment receipt uploaded and awaiting verification.', 201);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    $msg = $e->getMessage();
    $code = str_contains($msg, 'not found') ? 404 : 422;
    jsonError($msg, $code);
} catch (Throwable $e) {
    jsonError('Failed to upload payment receipt.', 500);
}
