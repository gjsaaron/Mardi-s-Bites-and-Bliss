<?php
/**
 * FR-12: GET /api/customers/list.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/customers/CustomerService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $result = CustomerService::listCustomers($_GET);
    jsonSuccess($result, 'Customers loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
