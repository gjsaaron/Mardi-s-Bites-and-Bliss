<?php
/**
 * FR-18: GET /api/notifications/list.php?unread_only=0&limit=30&offset=0
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/notifications/NotificationService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $result = NotificationService::listNotifications($_GET);
    jsonSuccess($result, 'Notifications loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
