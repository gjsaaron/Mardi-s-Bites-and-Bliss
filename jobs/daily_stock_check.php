<?php
/**
 * NFR-03: Daily Scheduled CLI Job for 3-7 Day Event Stock Readiness & Email Dispatch.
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
require_once dirname(__DIR__) . '/modules/inventory/InventoryService.php';
require_once dirname(__DIR__) . '/modules/notifications/NotificationService.php';
require_once dirname(__DIR__) . '/modules/notifications/Mailer.php';

try {
    $checkResult = InventoryService::runDailyStockCheck(3, 7);
    $unsent = NotificationService::getUnsentEmails(50);

    $adminEmail = trim((string) env('SMTP_FROM_EMAIL', 'admin@mardisbites.com'));
    if ($adminEmail === '') {
        $adminEmail = 'admin@mardisbites.com';
    }

    $emailsAttempted = 0;
    $emailsSent = 0;

    foreach ($unsent as $notif) {
        $emailsAttempted++;
        $sent = Mailer::send(
            $adminEmail,
            'Mardi Admin',
            '[Mardi\'s Bites & Bliss] ' . (string) $notif['title'],
            (string) $notif['message']
        );

        if ($sent) {
            NotificationService::markEmailSent((int) $notif['id']);
            $emailsSent++;
        }
    }

    $summary = [
        'timestamp'                => date('c'),
        'status'                   => 'ok',
        'shortage_alerts_created'  => $checkResult['shortage_alerts_created'],
        'low_stock_alerts_created' => $checkResult['low_stock_alerts_created'],
        'unsent_notifications'     => count($unsent),
        'emails_attempted'         => $emailsAttempted,
        'emails_sent'              => $emailsSent,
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
