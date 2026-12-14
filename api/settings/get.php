<?php
/**
 * GET /api/settings/get.php
 * Public endpoint returning configurable platform settings (mardis_public_role).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/settings/SettingsService.php';

requireHttpMethod('GET');

try {
    $settings = SettingsService::getSettings(true);
    jsonSuccess($settings, 'Platform settings loaded.');
} catch (Throwable $e) {
    jsonError('Failed to load platform settings.', 500);
}
