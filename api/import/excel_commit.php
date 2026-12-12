<?php
/**
 * FR-21: POST /api/import/excel_commit.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/import/ExcelImportService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $token = (string) ($input['import_token'] ?? '');
    $result = ExcelImportService::commit($token, $admin['id']);
    jsonSuccess($result, 'Historical import committed successfully.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to commit historical import.', 500);
}
