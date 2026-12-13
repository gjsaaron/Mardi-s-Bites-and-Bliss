<?php
/**
 * Admin Repeat Customer Directory Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class CustomerService
{
    private static function toBool(mixed $val): bool
    {
        return $val === true || $val === 't' || $val === 'true' || $val === '1';
    }

    /**
     * List customers with repeat-only filter, search, and pagination.
     *
     * @param array<string, mixed> $query
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function listCustomers(array $query): array
    {
        $repeatOnly = !empty($query['repeat_only']) && $query['repeat_only'] !== '0' && $query['repeat_only'] !== 'false';
        $search = isset($query['search']) && trim((string) $query['search']) !== ''
            ? trim((string) $query['search'])
            : null;
        $pg = validatePagination($query, 20, 100);

        $rows = dbFetchAll(
            'SELECT * FROM fn_list_customers($1, $2, $3, $4)',
            [$repeatOnly ? 'true' : 'false', $search, $pg['limit'], $pg['offset']],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to list customers.');
        }

        $total = count($rows) > 0 ? (int) $rows[0]['total_count'] : 0;
        if ($total === 0 && $pg['offset'] > 0) {
            $probe = dbFetchOne(
                'SELECT total_count FROM fn_list_customers($1, $2, 1, 0)',
                [$repeatOnly ? 'true' : 'false', $search],
                'admin'
            );
            $total = is_array($probe) ? (int) ($probe['total_count'] ?? 0) : 0;
        }
        $mapped = array_map(static fn (array $r): array => [
            'id'                   => (int) $r['id'],
            'full_name'            => (string) $r['full_name'],
            'phone_normalized'     => (string) $r['phone_normalized'],
            'email'                => $r['email'] !== null ? (string) $r['email'] : null,
            'total_bookings_count' => (int) $r['total_bookings_count'],
            'is_repeat_customer'   => self::toBool($r['is_repeat_customer']),
        ], $rows);

        return [
            'rows'  => $mapped,
            'total' => $total,
        ];
    }

    /**
     * Get full customer profile and chronological booking history.
     *
     * @return array{customer: array<string, mixed>, bookings: array<int, array<string, mixed>>}|null
     */
    public static function getCustomerDetail(int $customerId): ?array
    {
        if ($customerId <= 0) {
            throw new InvalidArgumentException('Valid customer_id is required.');
        }

        $row = dbFetchOne('SELECT * FROM fn_get_customer_detail($1)', [$customerId], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load customer detail.');
        }
        if ($row === null) {
            return null;
        }

        $bookings = json_decode((string) ($row['bookings'] ?? '[]'), true);

        return [
            'customer' => [
                'id'                   => (int) $row['id'],
                'full_name'            => (string) $row['full_name'],
                'phone_raw'            => (string) $row['phone_raw'],
                'phone_normalized'     => (string) $row['phone_normalized'],
                'email'                => $row['email'] !== null ? (string) $row['email'] : null,
                'total_bookings_count' => (int) $row['total_bookings_count'],
                'is_repeat_customer'   => self::toBool($row['is_repeat_customer']),
                'created_at'           => (string) $row['created_at'],
            ],
            'bookings' => is_array($bookings) ? $bookings : [],
        ];
    }
}
