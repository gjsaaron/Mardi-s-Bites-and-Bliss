<?php
/**
 * Admin Cash Flow, Sales Summary, Ledger & Expense C_UD Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class FinanceService
{
    private static function toBool(mixed $val): bool
    {
        return $val === true || $val === 't' || $val === 'true' || $val === '1';
    }

    /**
     * Cash Flow Summary (Money In, Money Out, Net Cash Flow, Collectibles Due).
     *
     * @return array{total_money_in:float, total_money_out:float, net_cash_flow:float, collectibles_due:float}
     */
    public static function getCashflowSummary(?string $dateFrom, ?string $dateTo): array
    {
        $from = $dateFrom !== null && trim($dateFrom) !== '' ? validateDate($dateFrom, 'date_from') : null;
        $to = $dateTo !== null && trim($dateTo) !== '' ? validateDate($dateTo, 'date_to') : null;

        $row = dbFetchOne('SELECT * FROM fn_get_cashflow_summary($1, $2)', [$from, $to], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load cash flow summary.');
        }

        return [
            'total_money_in'   => (float) ($row['total_money_in'] ?? 0),
            'total_money_out'  => (float) ($row['total_money_out'] ?? 0),
            'net_cash_flow'    => (float) ($row['net_cash_flow'] ?? 0),
            'collectibles_due' => (float) ($row['collectibles_due'] ?? 0),
        ];
    }

    /**
     * Sales Summary by package and by month.
     *
     * @return array{by_package: array<int, mixed>, by_month: array<int, mixed>, total_bookings: int, total_sales: float}
     */
    public static function getSalesSummary(?string $dateFrom, ?string $dateTo): array
    {
        $from = $dateFrom !== null && trim($dateFrom) !== '' ? validateDate($dateFrom, 'date_from') : null;
        $to = $dateTo !== null && trim($dateTo) !== '' ? validateDate($dateTo, 'date_to') : null;

        $row = dbFetchOne('SELECT * FROM fn_get_sales_summary($1, $2)', [$from, $to], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load sales summary.');
        }

        return [
            'by_package'     => json_decode((string) ($row['by_package'] ?? '[]'), true) ?: [],
            'by_month'       => json_decode((string) ($row['by_month'] ?? '[]'), true) ?: [],
            'total_bookings' => (int) ($row['total_bookings'] ?? 0),
            'total_sales'    => (float) ($row['total_sales'] ?? 0),
        ];
    }

    /**
     * Paginated chronological ledger (1M+ row optimized).
     *
     * @param array<string, mixed> $query
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function listLedger(array $query): array
    {
        $type = isset($query['type']) && trim((string) $query['type']) !== ''
            ? validateEnum($query['type'], ['Money_In', 'Money_Out'], 'type')
            : null;
        $category = isset($query['category']) && trim((string) $query['category']) !== ''
            ? trim((string) $query['category'])
            : null;
        $from = isset($query['date_from']) && trim((string) $query['date_from']) !== ''
            ? validateDate((string) $query['date_from'], 'date_from')
            : null;
        $to = isset($query['date_to']) && trim((string) $query['date_to']) !== ''
            ? validateDate((string) $query['date_to'], 'date_to')
            : null;
        $search = isset($query['search']) && trim((string) $query['search']) !== ''
            ? trim((string) $query['search'])
            : null;
        $pg = validatePagination($query, 50, 200);

        $rows = dbFetchAll(
            'SELECT * FROM fn_list_ledger($1, $2, $3, $4, $5, $6, $7)',
            [$type, $category, $from, $to, $search, $pg['limit'], $pg['offset']],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load transactions ledger.');
        }

        $total = count($rows) > 0 ? (int) $rows[0]['total_count'] : 0;
        if ($total === 0 && $pg['offset'] > 0) {
            $probe = dbFetchOne(
                'SELECT total_count FROM fn_list_ledger($1, $2, $3, $4, $5, 1, 0)',
                [$type, $category, $from, $to, $search],
                'admin'
            );
            $total = is_array($probe) ? (int) ($probe['total_count'] ?? 0) : 0;
        }
        $mapped = array_map(static fn (array $r): array => [
            'id'               => (int) $r['id'],
            'booking_id'       => $r['booking_id'] !== null ? (int) $r['booking_id'] : null,
            'reference_code'   => $r['reference_code'] !== null ? (string) $r['reference_code'] : null,
            'transaction_type' => (string) $r['transaction_type'],
            'category'         => (string) $r['category'],
            'description'      => (string) $r['description'],
            'amount'           => (float) $r['amount'],
            'transaction_date' => (string) $r['transaction_date'],
            'recorded_by_name' => $r['recorded_by_name'] !== null ? (string) $r['recorded_by_name'] : null,
            'created_at'       => (string) $r['created_at'],
        ], $rows);

        return [
            'rows'  => $mapped,
            'total' => $total,
        ];
    }

    /**
     * Create a manual Money_Out expense entry.
     *
     * @param array<string, mixed> $input
     * @return array{transaction_id: int}
     */
    public static function createExpense(array $input, int $adminId): array
    {
        $category = validateRequiredString($input, 'category', 'Category', 80);
        $description = validateRequiredString($input, 'description', 'Description', 1000);
        $amount = validateNonNegativeNumber($input['amount'] ?? null, 'Amount');
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }
        $date = validateDate((string) ($input['transaction_date'] ?? ''), 'Transaction date');

        $res = dbCallProcedure(
            'CALL sp_create_expense($1, $2, $3, $4, $5, NULL)',
            [$category, $description, $amount, $date, $adminId],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to create expense.');
        }

        return [
            'transaction_id' => (int) ($res['o_transaction_id'] ?? 0),
        ];
    }

    /**
     * Update a manual Money_Out expense entry.
     *
     * @param array<string, mixed> $input
     * @return array{transaction_id: int}
     */
    public static function updateExpense(array $input, int $adminId): array
    {
        $txId = validatePositiveInt($input['transaction_id'] ?? 0, 'transaction_id');
        $category = validateRequiredString($input, 'category', 'Category', 80);
        $description = validateRequiredString($input, 'description', 'Description', 1000);
        $amount = validateNonNegativeNumber($input['amount'] ?? null, 'Amount');
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }
        $date = validateDate((string) ($input['transaction_date'] ?? ''), 'Transaction date');

        $res = dbCallProcedure(
            'CALL sp_update_expense($1, $2, $3, $4, $5, $6, NULL)',
            [$txId, $category, $description, $amount, $date, $adminId],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to update expense.');
        }

        return [
            'transaction_id' => (int) ($res['o_transaction_id'] ?? $txId),
        ];
    }

    /**
     * Delete a manual Money_Out expense entry.
     *
     * @return array{deleted: bool}
     */
    public static function deleteExpense(int $transactionId): array
    {
        if ($transactionId <= 0) {
            throw new InvalidArgumentException('Valid transaction_id is required.');
        }

        $res = dbCallProcedure('CALL sp_delete_expense($1, NULL)', [$transactionId], 'admin');
        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to delete expense.');
        }

        return [
            'deleted' => self::toBool($res['o_deleted'] ?? true),
        ];
    }
}
