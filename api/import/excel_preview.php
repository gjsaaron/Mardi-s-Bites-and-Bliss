<?php
/**
 * FR-21: POST /api/import/excel_preview.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/import/ExcelImportService.php';

requireHttpMethod('POST');
requireAdminAuth();

try {
    if (!isset($_FILES['excel_file'])) {
        jsonError('excel_file upload is required.', 422);
    }

    $result = ExcelImportService::preview($_FILES['excel_file']);
    jsonSuccess($result, 'Excel preview generated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Failed to parse Excel workbook.', 500);
}
