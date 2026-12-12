<?php
/**
 * FR-19: POST /api/finance/expense_update.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/finance/FinanceService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $result = FinanceService::updateExpense($input, $admin['id']);
    jsonSuccess($result, 'Expense updated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to update expense.', 500);
}
