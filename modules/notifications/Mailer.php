<?php
/**
 * Authenticated SMTP Mailer (Gmail STARTTLS / SSL) using native PHP sockets.
 * Sends multipart/alternative (text/plain + branded text/html) emails.
 * Gracefully skips and logs if SMTP credentials in .env are blank.
 */

require_once dirname(__DIR__, 2) . '/shared/config/env.php';

class Mailer
{
    /**
     * Build the absolute base URL for links inside emails.
     */
    private static function getPublicAppUrl(): string
    {
        $appUrl = trim((string) env('APP_URL', ''));
        if ($appUrl !== '') {
            return rtrim($appUrl, '/');
        }

        $basePath = trim((string) env('BASE_URL', '/Mardi-s-Bites-and-Bliss'));
        $basePath = $basePath !== '' ? '/' . ltrim(rtrim($basePath, '/'), '/') : '';

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

        return "{$scheme}://{$host}{$basePath}";
    }

    /**
     * Build a direct Track Your Booking URL with pre-filled reference & email.
     */
    public static function buildTrackingUrl(string $referenceCode, string $contactEmail): string
    {
        $qs = http_build_query([
            'ref'     => $referenceCode,
            'contact' => $contactEmail,
        ]);
        return self::getPublicAppUrl() . '/pages/track.php?' . $qs;
    }

    /**
     * Render a branded HTML email card matching Mardi's Bites and Bliss styling.
     *
     * @param array<int, array{label:string, value:string}> $rows
     */
    private static function renderHtmlTemplate(
        string $title,
        string $greetingName,
        string $introText,
        array $rows,
        string $ctaLabel,
        string $ctaUrl,
        string $footerNote
    ): string {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $rowsHtml = '';
        foreach ($rows as $row) {
            $rowsHtml .= '<tr>'
                . '<td style="padding:10px 0;border-bottom:1px solid #EFE7DA;color:#6E5A49;font-size:14px;">' . $esc($row['label']) . '</td>'
                . '<td style="padding:10px 0;border-bottom:1px solid #EFE7DA;color:#382719;font-size:14px;font-weight:600;text-align:right;">' . $esc($row['value']) . '</td>'
                . '</tr>';
        }

        return '<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background-color:#F8F3EA;font-family:\'Segoe UI\',Arial,sans-serif;color:#382719;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F8F3EA;padding:28px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFDF9;border:1px solid #E8D8C3;border-radius:16px;overflow:hidden;box-shadow:0 6px 20px rgba(56,39,25,0.08);">
          <tr>
            <td style="background:linear-gradient(135deg,#737744 0%,#5A5E34 100%);padding:24px 28px;text-align:center;">
              <div style="display:inline-block;background-color:#FFFDF9;border-radius:999px;padding:8px 14px;margin-bottom:10px;">
                <img src="cid:mbb-logo" alt="Mardi\'s Bites &amp; Bliss" style="height:52px;width:auto;display:block;border:0;">
              </div>
              <div style="font-family:Georgia,serif;font-size:22px;font-weight:700;color:#FFFDF9;letter-spacing:0.3px;">Mardi\'s Bites &amp; Bliss</div>
              <div style="font-size:12px;color:#EFE7DA;margin-top:4px;">Artisanal Grazing Tables &amp; Curated Spreads</div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <h1 style="margin:0 0 12px;font-family:Georgia,serif;font-size:22px;color:#382719;">' . $esc($title) . '</h1>
              <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#4B3829;">Hi ' . $esc($greetingName) . ',</p>
              <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#4B3829;">' . $esc($introText) . '</p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FAF5ED;border:1px solid #E8D8C3;border-radius:12px;padding:6px 16px;margin-bottom:24px;">
                ' . $rowsHtml . '
              </table>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td align="center" style="padding:4px 0 8px;">
                    <a href="' . $esc($ctaUrl) . '" target="_blank" style="display:inline-block;background-color:#70401F;color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:600;padding:13px 28px;border-radius:999px;">' . $esc($ctaLabel) . '</a>
                  </td>
                </tr>
              </table>
              <p style="margin:20px 0 0;font-size:13px;line-height:1.5;color:#6E5A49;text-align:center;">' . $esc($footerNote) . '</p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#FAF5ED;border-top:1px solid #E8D8C3;padding:14px 28px;text-align:center;font-size:12px;color:#7D6A5B;">
              Mardi\'s Bites and Bliss &middot; Quezon City, Metro Manila
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
    }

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
     * Dot-stuff lines for SMTP DATA transmission.
     */
    private static function dotStuff(string $content): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $content);
        $lines = explode("\n", $normalized);
        foreach ($lines as &$line) {
            if (str_starts_with($line, '.')) {
                $line = '.' . $line;
            }
        }
        unset($line);
        return implode("\r\n", $lines);
    }

    /**
     * Load a lightweight PNG logo for inline CID embedding.
     */
    private static function getInlineLogoPng(): ?string
    {
        $logoPath = dirname(__DIR__, 2) . '/assets/images/logo.png';
        if (!is_file($logoPath)) {
            return null;
        }

        if (function_exists('imagecreatefrompng') && function_exists('imagescale')) {
            $src = @imagecreatefrompng($logoPath);
            if ($src !== false) {
                $width = imagesx($src);
                if ($width > 180) {
                    $scaled = @imagescale($src, 180, -1, IMG_BICUBIC);
                    imagedestroy($src);
                    $src = $scaled;
                }
                if ($src !== false) {
                    imagesavealpha($src, true);
                    ob_start();
                    imagepng($src, null, 6);
                    $png = ob_get_clean();
                    imagedestroy($src);
                    if (is_string($png) && $png !== '') {
                        return $png;
                    }
                }
            }
        }

        $raw = @file_get_contents($logoPath);
        return is_string($raw) && $raw !== '' ? $raw : null;
    }

    /**
     * Send an email via authenticated SMTP (supports STARTTLS on 587 and SSL on 465).
     */
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $bodyText,
        ?string $bodyHtml = null
    ): bool {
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
            ];

            if ($bodyHtml !== null && $bodyHtml !== '') {
                $altBoundary = 'MBB_ALT_' . bin2hex(random_bytes(10));
                $altPayload = "--{$altBoundary}\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n"
                    . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                    . self::dotStuff($bodyText) . "\r\n\r\n"
                    . "--{$altBoundary}\r\n"
                    . "Content-Type: text/html; charset=UTF-8\r\n"
                    . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                    . self::dotStuff($bodyHtml) . "\r\n\r\n"
                    . "--{$altBoundary}--";

                $logoPng = str_contains($bodyHtml, 'cid:mbb-logo') ? self::getInlineLogoPng() : null;
                if ($logoPng !== null) {
                    $relBoundary = 'MBB_REL_' . bin2hex(random_bytes(10));
                    $headers[] = 'Content-Type: multipart/related; boundary="' . $relBoundary . '"';
                    $bodyPayload = "--{$relBoundary}\r\n"
                        . 'Content-Type: multipart/alternative; boundary="' . $altBoundary . "\"\r\n\r\n"
                        . $altPayload . "\r\n\r\n"
                        . "--{$relBoundary}\r\n"
                        . "Content-Type: image/png; name=\"logo.png\"\r\n"
                        . "Content-Transfer-Encoding: base64\r\n"
                        . "Content-ID: <mbb-logo>\r\n"
                        . "Content-Disposition: inline; filename=\"logo.png\"\r\n\r\n"
                        . rtrim(chunk_split(base64_encode($logoPng), 76, "\r\n")) . "\r\n"
                        . "--{$relBoundary}--";
                } else {
                    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $altBoundary . '"';
                    $bodyPayload = $altPayload;
                }
            } else {
                $headers[] = 'Content-Type: text/plain; charset=UTF-8';
                $headers[] = 'Content-Transfer-Encoding: 8bit';
                $bodyPayload = self::dotStuff($bodyText);
            }

            $message = implode("\r\n", $headers) . "\r\n\r\n" . $bodyPayload . "\r\n.";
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

        $trackUrl = self::buildTrackingUrl($referenceCode, $toEmail);
        $subject = "Booking Inquiry Received ({$referenceCode}) - Mardi's Bites and Bliss";
        $bodyText = "Hi {$fullName},\n\n"
            . "Thank you for booking with Mardi's Bites and Bliss!\n"
            . "Reference Code: {$referenceCode}\n"
            . "Event Date: {$eventDate}\n"
            . "Estimated Total: PHP " . number_format($totalPrice, 2) . "\n"
            . "Status: Pending Review\n\n"
            . "Track your booking & upload payment receipts here:\n{$trackUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            'Booking Inquiry Received',
            $fullName,
            "Thank you for booking with Mardi's Bites and Bliss! Here is a summary of your event request.",
            [
                ['label' => 'Reference Code', 'value' => $referenceCode],
                ['label' => 'Event Date', 'value' => $eventDate],
                ['label' => 'Estimated Total', 'value' => '₱' . number_format($totalPrice, 2)],
                ['label' => 'Status', 'value' => 'Pending Review'],
            ],
            'Track Your Booking',
            $trackUrl,
            'You can check your booking status or upload your 50% down-payment receipt anytime using the button above.'
        );

        return self::send($toEmail, $fullName, $subject, $bodyText, $bodyHtml);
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

        $trackUrl = self::buildTrackingUrl($referenceCode, $toEmail);
        $subject = "Custom Quote Request Received ({$referenceCode}) - Mardi's Bites and Bliss";
        $bodyText = "Hi {$fullName},\n\n"
            . "We have received your custom grazing quote request.\n"
            . "Reference Code: {$referenceCode}\n"
            . "Event Date: {$eventDate}\n"
            . "Status: Pending Review\n\n"
            . "Track your request here:\n{$trackUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            'Custom Quote Request Received',
            $fullName,
            'We have received your custom grazing quote request. Our team will review your event details and send your quote soon.',
            [
                ['label' => 'Reference Code', 'value' => $referenceCode],
                ['label' => 'Event Date', 'value' => $eventDate],
                ['label' => 'Status', 'value' => 'Pending Review'],
            ],
            'Track Your Booking',
            $trackUrl,
            'Click the button above anytime to check for quote updates.'
        );

        return self::send($toEmail, $fullName, $subject, $bodyText, $bodyHtml);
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
        float $balanceDue,
        ?string $extraNote = null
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
        $trackUrl = self::buildTrackingUrl($referenceCode, $toEmail);

        $rows = [
            ['label' => 'Reference Code', 'value' => $referenceCode],
            ['label' => 'Current Status', 'value' => $newStatus],
            ['label' => 'Event Date', 'value' => $eventDate],
            ['label' => 'Total Price', 'value' => '₱' . number_format($totalPrice, 2)],
            ['label' => 'Balance Due', 'value' => '₱' . number_format($balanceDue, 2)],
        ];
        if ($extraNote !== null && trim($extraNote) !== '') {
            $rows[] = ['label' => 'Note', 'value' => trim($extraNote)];
        }

        $subject = "{$headline} ({$referenceCode}) - Mardi's Bites and Bliss";
        $bodyText = "Hi {$fullName},\n\n"
            . "{$headline}.\n\n"
            . "Reference Code: {$referenceCode}\n"
            . "Current Status: {$newStatus}\n"
            . "Event Date: {$eventDate}\n"
            . "Total Price: PHP " . number_format($totalPrice, 2) . "\n"
            . "Balance Due: PHP " . number_format($balanceDue, 2) . "\n"
            . ($extraNote !== null && trim($extraNote) !== '' ? "Note: " . trim($extraNote) . "\n" : '')
            . "\nTrack your booking here:\n{$trackUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            $headline,
            $fullName,
            "{$headline}. Here are your latest booking details.",
            $rows,
            'Track Your Booking',
            $trackUrl,
            'Use the button above to view your booking status or upload payment receipts.'
        );

        return self::send($toEmail, $fullName, $subject, $bodyText, $bodyHtml);
    }

    /**
     * Acknowledge a newly uploaded payment receipt.
     */
    public static function sendReceiptUploadedAcknowledgement(
        ?string $toEmail,
        string $fullName,
        string $referenceCode,
        string $paymentStage,
        float $amountClaimed
    ): bool {
        if ($toEmail === null || trim($toEmail) === '') {
            return false;
        }

        $stageLabel = $paymentStage === 'Full_Balance' ? 'Full / Remaining Balance' : 'Down Payment';
        $trackUrl = self::buildTrackingUrl($referenceCode, $toEmail);
        $subject = "Payment Receipt Received ({$referenceCode}) - Mardi's Bites and Bliss";
        $bodyText = "Hi {$fullName},\n\n"
            . "We have received your {$stageLabel} receipt (PHP " . number_format($amountClaimed, 2) . ").\n"
            . "Our team will verify it shortly.\n\n"
            . "Track your booking here:\n{$trackUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            'Payment Receipt Received',
            $fullName,
            'We have received your payment receipt and queued it for admin verification.',
            [
                ['label' => 'Reference Code', 'value' => $referenceCode],
                ['label' => 'Payment Stage', 'value' => $stageLabel],
                ['label' => 'Amount Claimed', 'value' => '₱' . number_format($amountClaimed, 2)],
                ['label' => 'Verification Status', 'value' => 'Pending'],
            ],
            'Track Your Booking',
            $trackUrl,
            'You will receive another email once our team verifies your payment.'
        );

        return self::send($toEmail, $fullName, $subject, $bodyText, $bodyHtml);
    }

    /**
     * Send an official digital receipt email (used automatically on full payment and on-demand).
     */
    public static function sendPaymentReceiptEmail(
        ?string $toEmail,
        string $fullName,
        string $referenceCode,
        string $eventType,
        string $eventDate,
        string $eventLocation,
        float $totalPrice,
        float $amountPaid,
        float $balanceDue
    ): bool {
        if ($toEmail === null || trim($toEmail) === '') {
            return false;
        }

        $trackUrl = self::buildTrackingUrl($referenceCode, $toEmail);
        $paymentStatus = $balanceDue <= 0 ? 'Fully Paid' : 'Partial Payment Verified';
        $subject = "Official Receipt ({$referenceCode}) - Mardi's Bites and Bliss";
        $bodyText = "Hi {$fullName},\n\n"
            . "Here is your official payment receipt from Mardi's Bites and Bliss.\n\n"
            . "Reference Code: {$referenceCode}\n"
            . "Event: {$eventType}\n"
            . "Event Date: {$eventDate}\n"
            . "Location: {$eventLocation}\n"
            . "Total Price: PHP " . number_format($totalPrice, 2) . "\n"
            . "Amount Paid: PHP " . number_format($amountPaid, 2) . "\n"
            . "Balance Due: PHP " . number_format($balanceDue, 2) . "\n"
            . "Payment Status: {$paymentStatus}\n\n"
            . "View your booking anytime:\n{$trackUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            'Official Payment Receipt',
            $fullName,
            "Thank you for your payment! Below is your receipt summary for your upcoming event with Mardi's Bites and Bliss.",
            [
                ['label' => 'Reference Code', 'value' => $referenceCode],
                ['label' => 'Event', 'value' => $eventType],
                ['label' => 'Event Date', 'value' => $eventDate],
                ['label' => 'Venue', 'value' => $eventLocation],
                ['label' => 'Total Price', 'value' => '₱' . number_format($totalPrice, 2)],
                ['label' => 'Total Paid', 'value' => '₱' . number_format($amountPaid, 2)],
                ['label' => 'Balance Due', 'value' => '₱' . number_format($balanceDue, 2)],
                ['label' => 'Status', 'value' => $paymentStatus],
            ],
            'View Booking Summary',
            $trackUrl,
            'Keep this email as your digital copy of payment confirmation. Thank you for celebrating with us!'
        );

        return self::send($toEmail, $fullName, $subject, $bodyText, $bodyHtml);
    }

    /**
     * Send an urgent 4-day down-payment reminder warning of cancellation if unpaid within the day.
     */
    public static function sendDownPaymentReminder(
        ?string $toEmail,
        string $fullName,
        string $referenceCode,
        string $eventDate,
        float $totalPrice,
        float $requiredDownPayment
    ): bool {
        if ($toEmail === null || trim($toEmail) === '') {
            return false;
        }

        $trackUrl = self::buildTrackingUrl($referenceCode, $toEmail);
        $subject = "Action Required: Settle Down Payment Today ({$referenceCode}) - Mardi's Bites and Bliss";
        $bodyText = "Hi {$fullName},\n\n"
            . "Your event ({$referenceCode}) is 4 days away ({$eventDate}), and we have not yet received your 50% down payment.\n"
            . "Please settle PHP " . number_format($requiredDownPayment, 2) . " within the day and upload your payment receipt, or your booking will be cancelled.\n\n"
            . "Total Price: PHP " . number_format($totalPrice, 2) . "\n"
            . "Required 50% Down Payment: PHP " . number_format($requiredDownPayment, 2) . "\n\n"
            . "Upload your receipt here:\n{$trackUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            'Down Payment Reminder (4 Days Left)',
            $fullName,
            'Your event is only 4 days away and we have not yet received your 50% down payment. Please settle within the day and upload your receipt, otherwise your booking will be cancelled.',
            [
                ['label' => 'Reference Code', 'value' => $referenceCode],
                ['label' => 'Event Date', 'value' => $eventDate],
                ['label' => 'Total Price', 'value' => '₱' . number_format($totalPrice, 2)],
                ['label' => 'Required 50% DP', 'value' => '₱' . number_format($requiredDownPayment, 2)],
                ['label' => 'Deadline', 'value' => 'Within today'],
            ],
            'Upload Receipt Now',
            $trackUrl,
            'If you have already sent your payment, please upload your receipt immediately using the button above.'
        );

        return self::send($toEmail, $fullName, $subject, $bodyText, $bodyHtml);
    }

    /**
     * Send an internal alert email to the configured admin/SMTP inbox.
     */
    public static function sendAdminAlert(string $subject, string $headline, array $rows): bool
    {
        $adminEmail = trim((string) env('ADMIN_ALERT_EMAIL', env('SMTP_USER', '')));
        if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $bodyText = $headline . "\n\n";
        foreach ($rows as $row) {
            $bodyText .= $row['label'] . ': ' . $row['value'] . "\n";
        }
        $ownerUrl = self::getPublicAppUrl() . '/pages/owner/bookings.php';
        $bodyText .= "\nOpen Owner Portal:\n{$ownerUrl}\n";

        $bodyHtml = self::renderHtmlTemplate(
            $headline,
            'Admin',
            'A new customer action requires your attention in the Owner Portal.',
            $rows,
            'Open Bookings',
            $ownerUrl,
            'Log in to the Owner Portal to review and take action.'
        );

        return self::send($adminEmail, 'Mardi Admin', $subject, $bodyText, $bodyHtml);
    }
}
