<?php
/**
 * GET/POST /api/system/settings.php
 * Admin endpoint to read and update site & booking settings in PostgreSQL.
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/system/SystemService.php';

requireHttpMethod(['GET', 'POST']);
requireAdminAuth();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonBody();
        $saved = SystemService::saveSiteSettings($input);
        jsonSuccess($saved, 'Settings saved successfully.');
    }

    $settings = SystemService::getSiteSettings();
    jsonSuccess($settings, 'Settings loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
