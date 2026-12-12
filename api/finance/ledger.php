<?php
/**
 * FR-19 / FR-20: GET /api/finance/ledger.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/finance/FinanceService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $result = FinanceService::listLedger($_GET);
    jsonSuccess($result, 'Ledger loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
