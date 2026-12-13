<?php
/**
 * Daily Scheduled CLI Job: 4-Day Unpaid Down Payment Reminder.
 * Emails customers whose event is 4 days away with no verified down payment
 * to settle within the day or the booking will be cancelled.
 *
 * Intended for Windows Task Scheduler:
 *   php C:\xampp\htdocs\Mardi-s-Bites-and-Bliss\jobs\daily_dp_reminder.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'CLI execution only.']);
    exit(1);
}

date_default_timezone_set('Asia/Manila');

require_once dirname(__DIR__) . '/shared/config/config.php';
require_once dirname(__DIR__) . '/modules/bookings/AdminBookingService.php';
require_once dirname(__DIR__) . '/modules/notifications/Mailer.php';

try {
    $targetDate = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))
        ->modify('+4 days')
        ->format('Y-m-d');

    $list = AdminBookingService::listBookings([
        'date_from' => $targetDate,
        'date_to'   => $targetDate,
        'limit'     => 100,
        'offset'    => 0,
    ]);

    $eligibleStatuses = ['Pending Review', 'Quote Sent', 'Awaiting Down Payment'];
    $checked = 0;
    $reminded = 0;

    foreach ($list['rows'] as $row) {
        if (!in_array((string) ($row['status'] ?? ''), $eligibleStatuses, true)) {
            continue;
        }
        if ((float) ($row['down_payment_verified'] ?? 0) > 0) {
            continue;
        }

        $checked++;
        $email = trim((string) ($row['email'] ?? ''));
        if ($email === '') {
            continue;
        }

        $total = (float) ($row['total_price'] ?? 0);
        $requiredDp = round($total * DOWN_PAYMENT_RATE, 2);

        $sent = Mailer::sendDownPaymentReminder(
            $email,
            (string) ($row['client_name'] ?? 'Valued Guest'),
            (string) ($row['reference_code'] ?? ''),
            (string) ($row['event_date'] ?? $targetDate),
            $total,
            $requiredDp
        );

        if ($sent) {
            $reminded++;
        }
    }

    echo json_encode([
        'timestamp'   => date('c'),
        'status'      => 'ok',
        'target_date' => $targetDate,
        'unpaid_dp'   => $checked,
        'emails_sent' => $reminded,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'timestamp' => date('c'),
        'status'    => 'error',
        'error'     => $e->getMessage(),
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
