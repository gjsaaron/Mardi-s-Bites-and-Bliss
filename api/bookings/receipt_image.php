<?php
/**
 * FR-09 / NFR-04: GET /api/bookings/receipt_image.php?proof_id=15
 * Securely streams verified receipt images after admin authentication and realpath containment check.
 */

require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/AdminBookingService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $proofId = validatePositiveInt($_GET['proof_id'] ?? null, 'proof_id');
    $proof = AdminBookingService::getPaymentProofPath($proofId);
    if ($proof === null) {
        jsonError('Payment proof not found.', 404);
    }

    $baseDir = realpath(RECEIPTS_UPLOAD_PATH);
    $fileName = basename((string) $proof['receipt_image_path']);
    $targetPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $fileName) : false;

    if (
        $baseDir === false
        || $targetPath === false
        || !str_starts_with($targetPath, $baseDir . DIRECTORY_SEPARATOR)
        || !is_file($targetPath)
    ) {
        jsonError('Receipt image file not found.', 404);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($targetPath);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!is_string($mime) || !in_array($mime, $allowedMimes, true)) {
        jsonError('Unsupported receipt file format.', 415);
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($targetPath));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=300');
    readfile($targetPath);
    exit;
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to stream receipt image.', 500);
}
