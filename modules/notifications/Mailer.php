<?php
/**
 * Authenticated SMTP Mailer (Gmail STARTTLS / SSL) using native PHP sockets.
 * Gracefully skips and logs if SMTP credentials in .env are blank.
 */

require_once dirname(__DIR__, 2) . '/shared/config/env.php';

class Mailer
{
    /**
     * Read a multi-line SMTP response and verify the expected status code prefix.
     *
     * @param resource $socket
     */
    private static function expectResponse($socket, string $expectedCode): bool
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if (!str_starts_with($response, $expectedCode)) {
            error_log("[Mailer][SMTP Unexpected Response] Expected {$expectedCode}, got: " . trim($response));
            return false;
        }
        return true;
    }

    /**
     * Send an SMTP command and check the expected response code.
     *
     * @param resource $socket
     */
    private static function sendCommand($socket, string $command, string $expectedCode): bool
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            return false;
        }
        return self::expectResponse($socket, $expectedCode);
    }

    /**
     * Send an email via authenticated SMTP (supports STARTTLS on 587 and SSL on 465).
     */
    public static function send(string $toEmail, string $toName, string $subject, string $bodyText): bool
    {
        $toEmail = trim($toEmail);
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $smtpHost = trim((string) env('SMTP_HOST', ''));
        $smtpPort = (int) env('SMTP_PORT', '587');
        $smtpUser = trim((string) env('SMTP_USER', ''));
        $smtpPass = trim((string) env('SMTP_PASS', ''));

        if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '') {
            error_log("[Mailer][Skipped - SMTP unconfigured] To: {$toEmail} | Subject: {$subject}");
            return false;
        }

        $fromEmail = trim((string) env('SMTP_FROM_EMAIL', ''));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = $smtpUser;
        }
        $fromName = trim((string) env('SMTP_FROM_NAME', "Mardi's Bites and Bliss"));

        $scheme = $smtpPort === 465 ? 'ssl://' : 'tcp://';
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $scheme . $smtpHost . ':' . $smtpPort,
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT
        );

        if (!$socket) {
            error_log("[Mailer][Connect Failed] {$errstr} ({$errno})");
            return false;
        }

        stream_set_timeout($socket, 15);

        try {
            if (!self::expectResponse($socket, '220')) {
                return false;
            }
            if (!self::sendCommand($socket, 'EHLO localhost', '250')) {
                return false;
            }

            if ($smtpPort !== 465) {
                if (!self::sendCommand($socket, 'STARTTLS', '220')) {
                    return false;
                }
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    error_log('[Mailer][STARTTLS Failed] Unable to negotiate TLS.');
                    return false;
                }
                if (!self::sendCommand($socket, 'EHLO localhost', '250')) {
                    return false;
                }
            }

            if (!self::sendCommand($socket, 'AUTH LOGIN', '334')) {
                return false;
            }
            if (!self::sendCommand($socket, base64_encode($smtpUser), '334')) {
                return false;
            }
            if (!self::sendCommand($socket, base64_encode($smtpPass), '235')) {
                return false;
            }

            if (!self::sendCommand($socket, "MAIL FROM:<{$fromEmail}>", '250')) {
                return false;
            }
            if (!self::sendCommand($socket, "RCPT TO:<{$toEmail}>", '250')) {
                return false;
            }
            if (!self::sendCommand($socket, 'DATA', '354')) {
                return false;
            }

            $safeFromName = str_replace(["\r", "\n"], '', $fromName);
            $safeToName = str_replace(["\r", "\n"], '', $toName);
            $safeSubject = str_replace(["\r", "\n"], '', $subject);

            $headers = [
                'Date: ' . date('r'),
                'From: ' . ($safeFromName !== '' ? "\"{$safeFromName}\" <{$fromEmail}>" : $fromEmail),
                'To: ' . ($safeToName !== '' ? "\"{$safeToName}\" <{$toEmail}>" : $toEmail),
                'Subject: ' . $safeSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ];

            $normalizedBody = str_replace(["\r\n", "\r"], "\n", $bodyText);
            $lines = explode("\n", $normalizedBody);
            foreach ($lines as &$line) {
                if (str_starts_with($line, '.')) {
                    $line = '.' . $line;
                }
            }
            unset($line);

            $message = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $lines) . "\r\n.";
            if (!self::sendCommand($socket, $message, '250')) {
                return false;
            }

            self::sendCommand($socket, 'QUIT', '221');
            return true;
        } finally {
            fclose($socket);
        }
    }

    /**
     * Send a standard booking acknowledgement email.
     */
    public static function sendBookingConfirmation(
        ?string $toEmail,
        string $fullName,
        string $referenceCode,
        string $eventDate,
        float $totalPrice
    ): bool {
        if ($toEmail === null || trim($toEmail) === '') {
            return false;
        }

        $subject = "Booking Inquiry Received ({$referenceCode}) - Mardi's Bites and Bliss";
        $body = "Hi {$fullName},\n\n"
            . "Thank you for booking with Mardi's Bites and Bliss!\n"
            . "Reference Code: {$referenceCode}\n"
            . "Event Date: {$eventDate}\n"
            . "Estimated Total: PHP " . number_format($totalPrice, 2) . "\n"
            . "Status: Pending Review\n\n"
            . "You can track your booking anytime using your reference code and phone/email.\n";

        return self::send($toEmail, $fullName, $subject, $body);
    }

    /**
     * Send a custom quote request acknowledgement email.
     */
    public static function sendQuoteAcknowledgement(
        ?string $toEmail,
        string $fullName,
        string $referenceCode,
        string $eventDate
    ): bool {
        if ($toEmail === null || trim($toEmail) === '') {
            return false;
        }

        $subject = "Custom Quote Request Received ({$referenceCode}) - Mardi's Bites and Bliss";
        $body = "Hi {$fullName},\n\n"
            . "We have received your custom grazing quote request.\n"
            . "Reference Code: {$referenceCode}\n"
            . "Event Date: {$eventDate}\n"
            . "Status: Pending Review\n\n"
            . "Our team will review your request and update your quote soon.\n";

        return self::send($toEmail, $fullName, $subject, $body);
    }

    /**
     * Send an automatic email when an admin updates a booking's status or payment.
     */
    public static function sendBookingStatusUpdate(
        ?string $toEmail,
        string $fullName,
        string $referenceCode,
        string $action,
        string $newStatus,
        string $eventDate,
        float $totalPrice,
        float $balanceDue
    ): bool {
        if ($toEmail === null || trim($toEmail) === '') {
            return false;
        }

        $actionLabels = [
            'approve'         => 'Your booking has been approved',
            'set_quote'       => 'Your custom quote is ready',
            'verify_payment'  => 'Your payment receipt has been verified',
            'reject_payment'  => 'Your payment receipt needs attention',
            'mark_fully_paid' => 'Your booking is marked fully paid',
            'reschedule'      => 'Your event schedule has been updated',
            'complete'        => 'Thank you for celebrating with us',
            'cancel'          => 'Your booking has been cancelled',
            'reject'          => 'Update regarding your booking request',
        ];
        $headline = $actionLabels[$action] ?? 'Booking status updated';

        $subject = "{$headline} ({$referenceCode}) - Mardi's Bites and Bliss";
        $body = "Hi {$fullName},\n\n"
            . "{$headline}.\n\n"
            . "Reference Code: {$referenceCode}\n"
            . "Current Status: {$newStatus}\n"
            . "Event Date: {$eventDate}\n"
            . "Total Price: PHP " . number_format($totalPrice, 2) . "\n"
            . "Balance Due: PHP " . number_format($balanceDue, 2) . "\n\n"
            . "You can check full details or upload receipts anytime on our Track Your Booking page.\n";

        return self::send($toEmail, $fullName, $subject, $body);
    }
}
