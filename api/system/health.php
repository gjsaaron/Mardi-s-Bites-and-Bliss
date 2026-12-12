<?php
/**
 * NFR-05: GET /api/system/health.php
 * Public HA health check using mardis_public_role — shows live node role & IP during failover demo.
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/system/SystemService.php';

requireHttpMethod('GET');

try {
    $status = SystemService::getNodeStatus();
    jsonSuccess($status, 'Database node healthy.');
} catch (Throwable $e) {
    jsonError($e->getMessage(), 503);
}
