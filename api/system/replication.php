<?php
/**
 * NFR-05: GET /api/system/replication.php
 * Admin-only streaming replication monitor (pg_stat_replication).
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/system/SystemService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $rep = SystemService::getReplicationStatus();
    jsonSuccess($rep, 'Replication status loaded.');
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
