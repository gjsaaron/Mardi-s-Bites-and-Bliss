<?php
/**
 * POST /api/system/upload_qr.php
 * Admin endpoint to upload a payment channel QR image (JPG/PNG/WEBP, max 5 MB).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/system/SystemService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    if (!isset($_FILES['qr_file'])) {
        jsonError('QR image file is required.', 422);
    }

    $relativePath = SystemService::uploadQrImage($_FILES['qr_file']);
    jsonSuccess(['qr_image' => $relativePath], 'QR image uploaded.', 201);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
