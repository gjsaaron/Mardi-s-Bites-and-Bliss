<?php
/**
 * Lightweight SMTP/Mail notification helper.
 * Gracefully skips and logs if SMTP credentials in .env are blank.
 */

require_once dirname(__DIR__, 2) . '/shared/config/env.php';

class Mailer
{
    /**
     * Send an email if SMTP is configured; otherwise log and skip gracefully.
     */
    public static function send(string $toEmail, string $toName, string $subject, string $bodyText): bool
    {
        $toEmail = trim($toEmail);
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $smtpHost = trim((string) env('SMTP_HOST', ''));
        $smtpUser = trim((string) env('SMTP_USER', ''));
        $smtpPass = trim((string) env('SMTP_PASS', ''));

        if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '') {
            error_log("[Mailer][Skipped - SMTP unconfigured] To: {$toEmail} | Subject: {$subject}");
            return false;
        }

        $fromEmail = trim((string) env('SMTP_FROM_EMAIL', $smtpUser));
        $fromName = trim((string) env('SMTP_FROM_NAME', "Mardi's Bites and Bliss"));

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . ($fromName !== '' ? "{$fromName} <{$fromEmail}>" : $fromEmail),
        ];

        $sent = @mail($toEmail, $subject, $bodyText, implode("\r\n", $headers));
        if (!$sent) {
            error_log("[Mailer][Send Failed] To: {$toEmail} | Subject: {$subject}");
        }

        return $sent;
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
}
