<?php
/**
 * CSV Report Export Service with RFC-4180 formatting and CSV formula-injection neutralization.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class ReportService
{
    /**
     * Neutralize spreadsheet formula injection (=, +, -, @, tab, CR) on string cells.
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        $str = (string) $value;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Fetch export rows from fn_export_report_rows() and build RFC-4180 CSV string.
     */
    public static function buildCsv(string $reportType, ?string $dateFrom, ?string $dateTo, int $limit = 50000): string
    {
        $validType = validateEnum(strtolower(trim($reportType)), ['cashflow', 'bookings', 'expenses', 'sales'], 'report_type');
        $from = $dateFrom !== null && trim($dateFrom) !== '' ? validateDate($dateFrom, 'date_from') : null;
        $to = $dateTo !== null && trim($dateTo) !== '' ? validateDate($dateTo, 'date_to') : null;

        $rows = dbFetchAll(
            'SELECT row_data FROM fn_export_report_rows($1, $2, $3, $4)',
            [$validType, $from, $to, $limit],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to export report rows.');
        }

        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            throw new RuntimeException('Unable to open temporary stream for CSV export.');
        }

        // UTF-8 BOM for clean Excel opening
        fwrite($fh, "\xEF\xBB\xBF");

        $headersWritten = false;
        foreach ($rows as $r) {
            $decoded = json_decode((string) ($r['row_data'] ?? '{}'), true);
            if (!is_array($decoded) || count($decoded) === 0) {
                continue;
            }
            if (!$headersWritten) {
                fputcsv($fh, array_map([self::class, 'sanitizeCsvCell'], array_keys($decoded)), ',', '"', '');
                $headersWritten = true;
            }
            fputcsv($fh, array_map([self::class, 'sanitizeCsvCell'], array_values($decoded)), ',', '"', '');
        }

        if (!$headersWritten) {
            fputcsv($fh, ['No records found for the selected filters'], ',', '"', '');
        }

        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv !== false ? $csv : '';
    }
}
