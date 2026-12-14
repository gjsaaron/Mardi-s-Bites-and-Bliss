<?php
/**
 * Daily Scheduled CLI Job:
 * 1) Generates in-app 3-7 day Event Stock Readiness & Low-Stock Dashboard alerts (no admin email).
 * 2) Sends automated customer reminder emails for bookings 3 days out without a verified/pending down payment.
 *
 * Intended for Windows Task Scheduler:
 *   php C:\xampp\htdocs\Mardi-s-Bites-and-Bliss\jobs\daily_stock_check.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'CLI execution only.']);
    exit(1);
}

require_once dirname(__DIR__) . '/shared/config/env.php';
require_once dirname(__DIR__) . '/modules/settings/SettingsService.php';
require_once dirname(__DIR__) . '/modules/inventory/InventoryService.php';
require_once dirname(__DIR__) . '/modules/bookings/AdminBookingService.php';
require_once dirname(__DIR__) . '/modules/notifications/Mailer.php';

try {
    $settings = SettingsService::getSettings();
    $minDays = max(1, (int) ($settings['stock_alert_min_days'] ?? 3));
    $maxDays = max($minDays, (int) ($settings['stock_alert_max_days'] ?? 7));

    // In-app dashboard stock readiness & low-stock alerts only (admin emails disabled)
    $checkResult = InventoryService::runDailyStockCheck($minDays, $maxDays);

    // 3-day pre-event unpaid down-payment reminders to customers
    $reminders = AdminBookingService::getUnpaidDpReminders(3);
    $remindersSent = 0;

    foreach ($reminders as $booking) {
        $sent = Mailer::sendUnpaidDpReminderEmail($booking);
        if ($sent) {
            AdminBookingService::markDpReminderSent((int) $booking['booking_id']);
            $remindersSent++;
        }
    }

    $summary = [
        'timestamp'                => date('c'),
        'status'                   => 'ok',
        'stock_alert_window'       => "{$minDays}-{$maxDays} days",
        'shortage_alerts_created'  => $checkResult['shortage_alerts_created'],
        'low_stock_alerts_created' => $checkResult['low_stock_alerts_created'],
        'unpaid_dp_reminders_found' => count($reminders),
        'unpaid_dp_reminders_sent' => $remindersSent,
    ];

    echo json_encode($summary, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'timestamp' => date('c'),
        'status'    => 'error',
        'error'     => $e->getMessage(),
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
