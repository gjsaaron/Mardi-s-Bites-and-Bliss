<?php
/**
 * FR-18: POST /api/notifications/mark_read.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/notifications/NotificationService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $result = NotificationService::markRead($input);
    jsonSuccess($result, 'Notifications updated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
