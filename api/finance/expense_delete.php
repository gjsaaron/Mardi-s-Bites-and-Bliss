<?php
/**
 * FR-19: POST /api/finance/expense_delete.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/finance/FinanceService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    $input = getJsonBody();
    $txId = isset($input['transaction_id']) ? (int) $input['transaction_id'] : 0;
    $result = FinanceService::deleteExpense($txId);
    jsonSuccess($result, 'Expense deleted.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to delete expense.', 500);
}
