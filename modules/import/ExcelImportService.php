<?php
/**
 * Historical Excel Importer Service (supports Mardis.xlsx GRAZING layout and 3-tab workbook).
 * Stages validated payloads in uploads/imports/ and commits atomically via sp_import_historical_batch().
 */

require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';
require_once __DIR__ . '/XlsxReader.php';

class ExcelImportService
{
    private const IMPORTS_DIR = ROOT_PATH . '/uploads/imports';

    /**
     * Validate an uploaded .xlsx file, parse rows, stage token JSON, and return preview summary.
     *
     * @param array<string, mixed> $file
     * @return array<string, mixed>
     */
    public static function preview(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Valid .xlsx file upload is required.');
        }

        $maxBytes = 10 * 1024 * 1024;
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException('Excel file must be between 1 byte and 10 MB.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            throw new InvalidArgumentException('Uploaded Excel file is missing.');
        }

        $sheets = XlsxReader::readFile($tmpName);
        if (count($sheets) === 0) {
            throw new InvalidArgumentException('Excel workbook contains no readable sheets.');
        }

        $bookings = [];
        $stock = [];
        $expenses = [];
        $errors = [];

        foreach ($sheets as $sheetName => $rows) {
            if (count($rows) < 2) {
                continue;
            }
            $normName = strtolower(trim($sheetName));
            $headers = array_map(static fn ($h) => strtoupper(trim((string) $h)), $rows[0]);

            // Detect Mardis.xlsx GRAZING layout (DATE, TYPE OF EVENTS, PAX, PAID AMOUNT, BALANCE, SET, CLIENT)
            if (str_contains($normName, 'grazing') || (in_array('TYPE OF EVENTS', $headers, true) && in_array('CLIENT', $headers, true))) {
                self::parseGrazingSheet($sheetName, $rows, $headers, $bookings, $errors);
            } elseif (str_contains($normName, 'booking')) {
                self::parseStandardBookingsSheet($sheetName, $rows, $headers, $bookings, $errors);
            } elseif (str_contains($normName, 'stock') || str_contains($normName, 'inventory')) {
                self::parseStockSheet($sheetName, $rows, $headers, $stock, $errors);
            } elseif (str_contains($normName, 'expense')) {
                self::parseExpensesSheet($sheetName, $rows, $headers, $expenses, $errors);
            }
        }

        if (count($bookings) === 0 && count($stock) === 0 && count($expenses) === 0 && count($errors) === 0) {
            throw new InvalidArgumentException('No recognized Bookings, Stock, Expenses, or GRAZING tabs found.');
        }

        if (!is_dir(self::IMPORTS_DIR) && !mkdir(self::IMPORTS_DIR, 0755, true) && !is_dir(self::IMPORTS_DIR)) {
            throw new RuntimeException('Unable to prepare imports staging directory.');
        }

        $token = bin2hex(random_bytes(16));
        $stagingPath = self::IMPORTS_DIR . DIRECTORY_SEPARATOR . $token . '.json';
        $payload = [
            'bookings' => $bookings,
            'stock'    => $stock,
            'expenses' => $expenses,
        ];

        if (file_put_contents($stagingPath, json_encode($payload, JSON_UNESCAPED_SLASHES)) === false) {
            throw new RuntimeException('Failed to write import staging file.');
        }

        return [
            'import_token' => $token,
            'summary'      => [
                'bookings_valid' => count($bookings),
                'stock_valid'    => count($stock),
                'expenses_valid' => count($expenses),
                'error_count'    => count($errors),
            ],
            'preview_rows' => [
                'bookings' => array_slice($bookings, 0, 20),
                'stock'    => array_slice($stock, 0, 20),
                'expenses' => array_slice($expenses, 0, 20),
            ],
            'errors'       => array_slice($errors, 0, 50),
        ];
    }

    /**
     * Commit a previously staged import_token atomically via sp_import_historical_batch().
     *
     * @return array<string, int>
     */
    public static function commit(string $importToken, int $adminId): array
    {
        $cleanToken = preg_replace('/[^a-f0-9]/', '', strtolower(trim($importToken))) ?? '';
        if (strlen($cleanToken) !== 32) {
            throw new InvalidArgumentException('Invalid import_token.');
        }

        $baseDir = realpath(self::IMPORTS_DIR);
        $targetPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $cleanToken . '.json') : false;

        if (
            $baseDir === false
            || $targetPath === false
            || !str_starts_with($targetPath, $baseDir . DIRECTORY_SEPARATOR)
            || !is_file($targetPath)
        ) {
            throw new InvalidArgumentException('Import token not found or already committed.');
        }

        $decoded = json_decode((string) file_get_contents($targetPath), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Corrupted import staging payload.');
        }

        $res = dbCallProcedure(
            'CALL sp_import_historical_batch($1::jsonb, $2::jsonb, $3::jsonb, $4, NULL, NULL, NULL, NULL, NULL)',
            [
                json_encode($decoded['bookings'] ?? [], JSON_UNESCAPED_SLASHES),
                json_encode($decoded['stock'] ?? [], JSON_UNESCAPED_SLASHES),
                json_encode($decoded['expenses'] ?? [], JSON_UNESCAPED_SLASHES),
                $adminId,
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to commit historical import.');
        }

        @unlink($targetPath);

        return [
            'imported_bookings'  => (int) ($res['o_imported_bookings'] ?? 0),
            'skipped_duplicates' => (int) ($res['o_skipped_duplicates'] ?? 0),
            'imported_customers' => (int) ($res['o_imported_customers'] ?? 0),
            'imported_stock'     => (int) ($res['o_imported_stock'] ?? 0),
            'imported_expenses'  => (int) ($res['o_imported_expenses'] ?? 0),
        ];
    }

    private static function parseFlexibleDate(string $raw): ?string
    {
        $t = trim($raw);
        if ($t === '') {
            return null;
        }
        if (is_numeric($t)) {
            return XlsxReader::excelSerialToDate((float) $t);
        }
        foreach (['Y-m-d', 'm/d/Y', 'n/j/Y', 'd/m/Y', 'M j, Y', 'F j, Y'] as $fmt) {
            $dt = DateTimeImmutable::createFromFormat($fmt, $t);
            if ($dt !== false) {
                return $dt->format('Y-m-d');
            }
        }
        $ts = strtotime($t);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private static function parseMoney(string $raw): float
    {
        $cleaned = preg_replace('/[^0-9.\-]/', '', $raw) ?? '';
        return is_numeric($cleaned) ? max(0.0, round((float) $cleaned, 2)) : 0.0;
    }

    private static function findCol(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $cand) {
            $idx = array_search(strtoupper($cand), $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }
        return null;
    }

    private static function parseGrazingSheet(string $sheetName, array $rows, array $headers, array &$bookings, array &$errors): void
    {
        $cDate = self::findCol($headers, ['DATE', 'EVENT DATE']);
        $cType = self::findCol($headers, ['TYPE OF EVENTS', 'EVENT TYPE']);
        $cPax = self::findCol($headers, ['PAX']);
        $cPaid = self::findCol($headers, ['PAID AMOUNT', 'PAID']);
        $cBal = self::findCol($headers, ['BALANCE']);
        $cSet = self::findCol($headers, ['SET', 'PACKAGE']);
        $cClient = self::findCol($headers, ['CLIENT', 'CLIENT NAME']);
        $cPhone = self::findCol($headers, ['PHONE', 'CONTACT']);
        $cLoc = self::findCol($headers, ['LOCATION', 'VENUE']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $date = self::parseFlexibleDate($r[$cDate ?? -1] ?? '');
            $client = trim((string) ($r[$cClient ?? -1] ?? ''));
            if ($date === null || $client === '') {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing valid DATE or CLIENT.';
                continue;
            }
            $paid = self::parseMoney($r[$cPaid ?? -1] ?? '0');
            $bal = self::parseMoney($r[$cBal ?? -1] ?? '0');
            $bookings[] = [
                'full_name'      => $client,
                'phone'          => trim((string) ($r[$cPhone ?? -1] ?? '')),
                'event_type'     => trim((string) ($r[$cType ?? -1] ?? '')) ?: 'Event',
                'event_date'     => $date,
                'event_location' => trim((string) ($r[$cLoc ?? -1] ?? '')) ?: 'Imported Record',
                'package_label'  => trim((string) ($r[$cSet ?? -1] ?? '')) ?: 'Grazing Set',
                'pax_label'      => trim((string) ($r[$cPax ?? -1] ?? '')),
                'paid_amount'    => $paid,
                'total_price'    => round($paid + $bal, 2),
            ];
        }
    }

    private static function parseStandardBookingsSheet(string $sheetName, array $rows, array $headers, array &$bookings, array &$errors): void
    {
        $cRef = self::findCol($headers, ['REFERENCE_CODE', 'REFERENCE CODE']);
        $cName = self::findCol($headers, ['FULL_NAME', 'CLIENT_NAME', 'CLIENT', 'NAME']);
        $cPhone = self::findCol($headers, ['PHONE', 'CONTACT']);
        $cType = self::findCol($headers, ['EVENT_TYPE', 'EVENT TYPE']);
        $cDate = self::findCol($headers, ['EVENT_DATE', 'EVENT DATE', 'DATE']);
        $cLoc = self::findCol($headers, ['EVENT_LOCATION', 'LOCATION']);
        $cPkg = self::findCol($headers, ['PACKAGE_LABEL', 'PACKAGE', 'SET']);
        $cPax = self::findCol($headers, ['PAX_LABEL', 'PAX']);
        $cTotal = self::findCol($headers, ['TOTAL_PRICE', 'TOTAL']);
        $cPaid = self::findCol($headers, ['PAID_AMOUNT', 'AMOUNT_PAID']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $date = self::parseFlexibleDate($r[$cDate ?? -1] ?? '');
            $name = trim((string) ($r[$cName ?? -1] ?? ''));
            if ($date === null || $name === '') {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing valid event_date or full_name.';
                continue;
            }
            $bookings[] = [
                'reference_code' => trim((string) ($r[$cRef ?? -1] ?? '')),
                'full_name'      => $name,
                'phone'          => trim((string) ($r[$cPhone ?? -1] ?? '')),
                'event_type'     => trim((string) ($r[$cType ?? -1] ?? '')) ?: 'Event',
                'event_date'     => $date,
                'event_location' => trim((string) ($r[$cLoc ?? -1] ?? '')) ?: 'Imported Record',
                'package_label'  => trim((string) ($r[$cPkg ?? -1] ?? '')) ?: 'Grazing Set',
                'pax_label'      => trim((string) ($r[$cPax ?? -1] ?? '')),
                'total_price'    => self::parseMoney($r[$cTotal ?? -1] ?? '0'),
                'paid_amount'    => self::parseMoney($r[$cPaid ?? -1] ?? '0'),
            ];
        }
    }

    private static function parseStockSheet(string $sheetName, array $rows, array $headers, array &$stock, array &$errors): void
    {
        $cItem = self::findCol($headers, ['ITEM_NAME', 'ITEM NAME', 'ITEM']);
        $cCat = self::findCol($headers, ['CATEGORY']);
        $cUnit = self::findCol($headers, ['UNIT_OF_MEASURE', 'UNIT']);
        $cQty = self::findCol($headers, ['QUANTITY', 'CURRENT_STOCK', 'STOCK']);
        $cThresh = self::findCol($headers, ['REORDER_THRESHOLD', 'THRESHOLD']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $item = trim((string) ($r[$cItem ?? -1] ?? ''));
            if ($item === '') {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing item_name.';
                continue;
            }
            $stock[] = [
                'item_name'         => $item,
                'category'          => trim((string) ($r[$cCat ?? -1] ?? '')) ?: 'General',
                'unit_of_measure'   => trim((string) ($r[$cUnit ?? -1] ?? '')) ?: 'pcs',
                'quantity'          => self::parseMoney($r[$cQty ?? -1] ?? '0'),
                'reorder_threshold' => self::parseMoney($r[$cThresh ?? -1] ?? '0'),
            ];
        }
    }

    private static function parseExpensesSheet(string $sheetName, array $rows, array $headers, array &$expenses, array &$errors): void
    {
        $cDate = self::findCol($headers, ['TRANSACTION_DATE', 'DATE']);
        $cCat = self::findCol($headers, ['CATEGORY']);
        $cDesc = self::findCol($headers, ['DESCRIPTION', 'REMARKS']);
        $cAmt = self::findCol($headers, ['AMOUNT']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $date = self::parseFlexibleDate($r[$cDate ?? -1] ?? '');
            $amt = self::parseMoney($r[$cAmt ?? -1] ?? '0');
            if ($date === null || $amt <= 0) {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing valid transaction_date or positive amount.';
                continue;
            }
            $expenses[] = [
                'transaction_date' => $date,
                'category'         => trim((string) ($r[$cCat ?? -1] ?? '')) ?: 'Ingredients',
                'description'      => trim((string) ($r[$cDesc ?? -1] ?? '')) ?: 'Imported Expense',
                'amount'           => $amt,
            ];
        }
    }
}
