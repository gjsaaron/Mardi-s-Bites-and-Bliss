<?php
/**
 * POST /api/settings/save.php
 * Admin-only endpoint to update platform settings (mardis_admin_role).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/settings/SettingsService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $saved = SettingsService::saveSettings($input, $admin['id']);
    jsonSuccess($saved, 'Platform settings saved successfully.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to save platform settings.', 500);
}
