<?php
/**
 * FR-12: GET /api/customers/detail.php?customer_id=7
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/customers/CustomerService.php';

requireHttpMethod('GET');
requireAdminAuth();

try {
    $customerId = isset($_GET['customer_id']) ? (int) $_GET['customer_id'] : 0;
    $detail = CustomerService::getCustomerDetail($customerId);
    if ($detail === null) {
        jsonError('Customer not found.', 404);
    }

    jsonSuccess($detail, 'Customer detail loaded.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
