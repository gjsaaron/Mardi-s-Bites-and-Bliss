<?php
/**
 * Admin Notification Feed & Email Dispatch Tracking Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class NotificationService
{
    private static function toBool(mixed $val): bool
    {
        return $val === true || $val === 't' || $val === 'true' || $val === '1';
    }

    /**
     * List notifications with optional unread-only filter and pagination.
     *
     * @param array<string, mixed> $query
     * @return array{rows: array<int, array<string, mixed>>, unread_count: int, total: int}
     */
    public static function listNotifications(array $query): array
    {
        $unreadOnly = !empty($query['unread_only']) && $query['unread_only'] !== '0' && $query['unread_only'] !== 'false';
        $pg = validatePagination($query, 30, 100);

        $rows = dbFetchAll(
            'SELECT * FROM fn_list_notifications($1, $2, $3)',
            [$unreadOnly ? 'true' : 'false', $pg['limit'], $pg['offset']],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load notifications.');
        }

        $total = count($rows) > 0 ? (int) $rows[0]['total_count'] : 0;
        $unreadCount = count($rows) > 0 ? (int) $rows[0]['unread_count'] : 0;
        if ($total === 0 && $pg['offset'] > 0) {
            $probe = dbFetchOne(
                'SELECT total_count, unread_count FROM fn_list_notifications($1, 1, 0)',
                [$unreadOnly ? 'true' : 'false'],
                'admin'
            );
            if (is_array($probe)) {
                $total = (int) ($probe['total_count'] ?? 0);
                $unreadCount = (int) ($probe['unread_count'] ?? 0);
            }
        }

        $mapped = array_map(static fn (array $r): array => [
            'id'                        => (int) $r['id'],
            'notification_type'         => (string) $r['notification_type'],
            'title'                     => (string) $r['title'],
            'message'                   => (string) $r['message'],
            'related_booking_id'        => $r['related_booking_id'] !== null ? (int) $r['related_booking_id'] : null,
            'related_inventory_item_id' => $r['related_inventory_item_id'] !== null ? (int) $r['related_inventory_item_id'] : null,
            'is_read'                   => self::toBool($r['is_read']),
            'email_sent'                => self::toBool($r['email_sent']),
            'created_at'                => (string) $r['created_at'],
        ], $rows);

        return [
            'rows'         => $mapped,
            'unread_count' => $unreadCount,
            'total'        => $total,
        ];
    }

    /**
     * Mark a single notification or all unread notifications as read.
     *
     * @param array<string, mixed> $input
     * @return array{updated_count: int}
     */
    public static function markRead(array $input): array
    {
        $markAll = !empty($input['mark_all']) && $input['mark_all'] !== '0' && $input['mark_all'] !== 'false';
        $notificationId = isset($input['notification_id']) && $input['notification_id'] !== ''
            ? validatePositiveInt($input['notification_id'], 'notification_id')
            : null;

        if (!$markAll && $notificationId === null) {
            throw new InvalidArgumentException('Provide notification_id or set mark_all to true.');
        }

        $res = dbCallProcedure(
            'CALL sp_mark_notifications_read($1, $2, NULL)',
            [$notificationId, $markAll ? 'true' : 'false'],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to mark notifications as read.');
        }

        return [
            'updated_count' => (int) ($res['o_updated_count'] ?? 0),
        ];
    }

    /**
     * Fetch unsent email notifications for CLI dispatch.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getUnsentEmails(int $limit = 50): array
    {
        $rows = dbFetchAll('SELECT * FROM fn_get_unsent_email_notifications($1)', [$limit], 'admin');
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to fetch unsent notifications.');
        }

        return $rows;
    }

    /**
     * Mark a notification's email as sent.
     */
    public static function markEmailSent(int $notificationId): void
    {
        $res = dbCallProcedure('CALL sp_mark_notification_email_sent($1)', [$notificationId], 'admin');
        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to mark notification email sent.');
        }
    }
}
