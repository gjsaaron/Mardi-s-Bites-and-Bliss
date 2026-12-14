<?php
/**
 * Admin: POST /api/system/upload_qr.php
 * Uploads a payment channel QR code image (JPG/PNG/WEBP, max 5 MB).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/settings/SettingsService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    if (!isset($_FILES['qr_file'])) {
        jsonError('Please choose a QR image file to upload.', 422);
    }
    $result = SettingsService::uploadQrImage($_FILES['qr_file']);
    jsonSuccess($result, 'QR image uploaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
