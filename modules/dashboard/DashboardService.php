<?php
/**
 * Priority Admin Dashboard Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';

class DashboardService
{
    /**
     * Fetch the Priority Admin Dashboard summary payload.
     *
     * @return array<string, mixed>
     */
    public static function getSummary(): array
    {
        $row = dbFetchOne('SELECT * FROM fn_get_dashboard_summary()', [], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load dashboard summary.');
        }

        if ($row === null) {
            return [
                'upcoming_events_7d'   => [],
                'inventory_health'     => ['total_items' => 0, 'low_stock_count' => 0, 'shortage_events_count' => 0],
                'pending_counts'       => ['reviews' => 0, 'quotes' => 0, 'receipts' => 0],
                'unread_notifications' => [],
                'recent_receipts'      => [],
            ];
        }

        return [
            'upcoming_events_7d'   => json_decode((string) ($row['upcoming_events_7d'] ?? '[]'), true) ?: [],
            'inventory_health'     => json_decode((string) ($row['inventory_health'] ?? '{}'), true) ?: [],
            'pending_counts'       => json_decode((string) ($row['pending_counts'] ?? '{}'), true) ?: [],
            'unread_notifications' => json_decode((string) ($row['unread_notifications'] ?? '[]'), true) ?: [],
            'recent_receipts'      => json_decode((string) ($row['recent_receipts'] ?? '[]'), true) ?: [],
        ];
    }
}
