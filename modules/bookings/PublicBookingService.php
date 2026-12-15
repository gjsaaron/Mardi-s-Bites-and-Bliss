<?php
/**
 * Public Guest Booking, Custom Quote, and Reference Tracker Service.
 * Uses mardis_public_role ('public') and PostgreSQL stored routines ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';
require_once dirname(__DIR__) . '/catalog/CatalogService.php';
require_once dirname(__DIR__) . '/notifications/Mailer.php';
require_once dirname(__DIR__) . '/settings/SettingsService.php';

class PublicBookingService
{
    /**
     * Save a validated receipt image to uploads/receipts/ with a randomized filename.
     *
     * @param array<string, mixed> $file
     */
    private static function storeReceiptFile(array $file): string
    {
        $validated = validateReceiptUpload($file);

        if (!is_dir(RECEIPTS_UPLOAD_PATH) && !mkdir(RECEIPTS_UPLOAD_PATH, 0755, true) && !is_dir(RECEIPTS_UPLOAD_PATH)) {
            throw new RuntimeException('Unable to prepare receipts upload directory.');
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $validated['extension'];
        $destPath = RECEIPTS_UPLOAD_PATH . DIRECTORY_SEPARATOR . $randomName;

        $moved = is_uploaded_file($validated['tmp_name'])
            ? move_uploaded_file($validated['tmp_name'], $destPath)
            : copy($validated['tmp_name'], $destPath);

        if (!$moved) {
            throw new RuntimeException('Failed to save uploaded receipt image.');
        }

        return $randomName;
    }

    /**
     * Delete an uploaded receipt file if a database call fails afterward.
     */
    private static function cleanupReceiptFile(?string $fileName): void
    {
        if ($fileName === null || $fileName === '') {
            return;
        }
        $fullPath = RECEIPTS_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($fileName);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Enforce minimum advance prep lead time in Asia/Manila from site_settings.
     */
    private static function assertMinimumPrepLeadTime(string $eventDate): void
    {
        $settings = SettingsService::getSettings();
        $prepLeadDays = max(0, (int) ($settings['prep_lead_days'] ?? 3));
        $offsetDays = $prepLeadDays > 0 ? ($prepLeadDays + 1) : 0;

        $tz = new DateTimeZone('Asia/Manila');
        $earliest = (new DateTimeImmutable('today', $tz))->modify("+{$offsetDays} days")->format('Y-m-d');
        if ($eventDate < $earliest) {
            throw new InvalidArgumentException(
                "Bookings require at least {$prepLeadDays} days advance prep notice. Earliest available date is {$earliest}."
            );
        }
    }

    /**
     * Create a standard guest booking (with optional down-payment receipt).
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $receiptFile
     * @return array{reference_code:string, status:string, total_price:float}
     */
    public static function createStandardBooking(array $input, ?array $receiptFile = null): array
    {
        $fullName = validateRequiredString($input, 'full_name', 'Full name', 160);
        $phoneRaw = validateRequiredString($input, 'phone', 'Phone number', 40);
        $phoneNormalized = validatePhone($phoneRaw);

        $email = validateEmail($input['email'] ?? null, false);
        $eventType = validateRequiredString($input, 'event_type', 'Event type', 100);
        $eventDate = validateDate((string) ($input['event_date'] ?? ''), 'Event date');
        self::assertMinimumPrepLeadTime($eventDate);
        $eventTime = validateTime($input['event_time'] ?? null);
        $eventLocation = validateRequiredString($input, 'event_location', 'Event location', 1000);
        $specialRequests = validateOptionalString($input, 'special_requests', 2000);

        $rawItems = $input['items'] ?? null;
        if (is_string($rawItems)) {
            $rawItems = json_decode($rawItems, true);
        }
        if (!is_array($rawItems) || count($rawItems) === 0) {
            throw new InvalidArgumentException('At least one package or add-on item is required.');
        }

        // Load active package tiers via CatalogService (zero raw SQL) to verify guest_count bounds & tier pax capacity
        $catalog = CatalogService::getCatalog();
        $tierPaxById = [];
        $maxStandardPax = 0;
        foreach (($catalog['packages'] ?? []) as $pkg) {
            foreach (($pkg['tiers'] ?? []) as $tier) {
                $tId = (int) ($tier['id'] ?? 0);
                $tPax = (int) ($tier['pax_count'] ?? 0);
                if ($tId > 0 && $tPax > 0) {
                    $tierPaxById[$tId] = $tPax;
                    if ($tPax > $maxStandardPax) {
                        $maxStandardPax = $tPax;
                    }
                }
            }
        }
        if ($maxStandardPax < 15) {
            $maxStandardPax = 200;
        }

        if (!array_key_exists('guest_count', $input) || $input['guest_count'] === '' || $input['guest_count'] === null) {
            throw new InvalidArgumentException("Guest count is required and must be a whole number between 15 and {$maxStandardPax}.");
        }
        $rawGuest = $input['guest_count'];
        if (is_bool($rawGuest) || is_array($rawGuest) || filter_var($rawGuest, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("Guest count must be a whole number between 15 and {$maxStandardPax}.");
        }
        $guestCount = (int) $rawGuest;
        if ($guestCount < 15) {
            throw new InvalidArgumentException('Minimum guest count for standard bookings is 15 guests.');
        }
        if ($guestCount > $maxStandardPax) {
            throw new InvalidArgumentException(
                "Standard packages support up to {$maxStandardPax} guests. For larger events ({$guestCount} guests), please submit a Custom Quote request."
            );
        }

        $normalizedItems = [];
        $totalPackagePaxCapacity = 0;
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Each booking item must be an object.');
            }
            $itemType = validateEnum($item['item_type'] ?? '', ['Package', 'Package_Tier', 'Addon', 'Addon_Tier'], 'Item type');
            $qty = validatePositiveIntRange($item['quantity'] ?? 0, 'Item quantity', 1, 500);

            if (in_array($itemType, ['Package', 'Package_Tier'], true)) {
                $tierId = validatePositiveInt($item['package_tier_id'] ?? 0, 'Package tier ID');
                if (isset($tierPaxById[$tierId])) {
                    $totalPackagePaxCapacity += ($tierPaxById[$tierId] * $qty);
                }
                $normalizedItems[] = [
                    'item_type'       => 'Package',
                    'package_tier_id' => $tierId,
                    'quantity'        => $qty,
                ];
            } else {
                $tierId = validatePositiveInt($item['addon_tier_id'] ?? 0, 'Add-on tier ID');
                $normalizedItems[] = [
                    'item_type'     => 'Addon',
                    'addon_tier_id' => $tierId,
                    'quantity'      => $qty,
                ];
            }
        }

        if ($totalPackagePaxCapacity > 0 && $guestCount > $totalPackagePaxCapacity) {
            throw new InvalidArgumentException(
                "Selected package tier capacity ({$totalPackagePaxCapacity} pax) is smaller than your guest count ({$guestCount} guests). Please select a larger pax tier."
            );
        }

        $savedFileName = null;
        $receiptRef = validateOptionalString($input, 'receipt_ref', 120);
        $amountClaimed = null;

        $hasFile = is_array($receiptFile) && (($receiptFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        if ($hasFile) {
            $amountClaimed = validateNonNegativeNumber($input['amount_claimed'] ?? null, 'Amount claimed');
            if ($amountClaimed <= 0) {
                throw new InvalidArgumentException('Amount claimed must be greater than zero when uploading a receipt.');
            }
            $savedFileName = self::storeReceiptFile($receiptFile);
        }

        $result = dbCallProcedure(
            'CALL sp_create_standard_booking($1, $2, $3, $4, $5, $6, $7, $8, $9::jsonb, $10, $11, $12, $13, NULL, NULL, NULL, NULL)',
            [
                $fullName,
                $phoneRaw,
                $phoneNormalized,
                $email,
                $eventType,
                $eventDate,
                $eventTime,
                $eventLocation,
                json_encode($normalizedItems, JSON_UNESCAPED_SLASHES),
                $specialRequests,
                $savedFileName,
                $receiptRef,
                $amountClaimed,
            ],
            'public'
        );

        if ($result === false) {
            self::cleanupReceiptFile($savedFileName);
            throw new RuntimeException(getDbError() ?: 'Unable to create booking.');
        }

        $refCode = (string) ($result['o_reference_code'] ?? '');
        $totalPrice = (float) ($result['o_total_price'] ?? 0);
        $status = (string) ($result['o_status'] ?? 'Pending Review');

        $itemsSummary = null;
        try {
            $tracked = self::trackBooking($refCode, $phoneNormalized ?: ($email ?? ''));
            if (is_array($tracked) && !empty($tracked['items']) && is_array($tracked['items'])) {
                $parts = [];
                foreach ($tracked['items'] as $item) {
                    $label = trim((string) ($item['label'] ?? ''));
                    $qty = (int) ($item['quantity'] ?? 1);
                    if ($label !== '') {
                        $parts[] = $qty > 1 ? "{$label} x{$qty}" : $label;
                    }
                }
                if (!empty($parts)) {
                    $itemsSummary = implode(', ', $parts);
                }
            }
        } catch (Throwable $e) {
            error_log('[PublicBookingService][Confirmation summary lookup skipped] ' . $e->getMessage());
        }

        Mailer::sendBookingConfirmation(
            $email,
            $fullName,
            $refCode,
            $eventDate,
            $totalPrice,
            $eventType,
            $eventLocation,
            $itemsSummary
        );

        return [
            'reference_code' => $refCode,
            'status'         => $status,
            'total_price'    => $totalPrice,
        ];
    }

    /**
     * Create a custom quote request.
     *
     * @param array<string, mixed> $input
     * @return array{reference_code:string, status:string}
     */
    public static function createCustomQuote(array $input): array
    {
        $fullName = validateRequiredString($input, 'full_name', 'Full name', 160);
        $phoneRaw = validateRequiredString($input, 'phone', 'Phone number', 40);
        $phoneNormalized = validatePhone($phoneRaw);

        $email = validateEmail($input['email'] ?? null, false);
        $eventType = validateRequiredString($input, 'event_type', 'Event type', 100);
        $eventDate = validateDate((string) ($input['event_date'] ?? ''), 'Event date');
        self::assertMinimumPrepLeadTime($eventDate);
        $eventTime = validateTime($input['event_time'] ?? null);
        $eventLocation = validateRequiredString($input, 'event_location', 'Event location', 1000);
        $customPackageLabel = validateRequiredString($input, 'custom_package_label', 'Custom package description', 150);
        $customPaxLabel = validateRequiredString($input, 'custom_pax_label', 'Estimated pax count', 100);
        $specialRequests = validateOptionalString($input, 'special_requests', 2000);

        $result = dbCallProcedure(
            'CALL sp_create_custom_quote($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, NULL, NULL, NULL)',
            [
                $fullName,
                $phoneRaw,
                $phoneNormalized,
                $email,
                $eventType,
                $eventDate,
                $eventTime,
                $eventLocation,
                $customPackageLabel,
                $customPaxLabel,
                $specialRequests,
            ],
            'public'
        );

        if ($result === false) {
            throw new RuntimeException(getDbError() ?: 'Unable to submit custom quote request.');
        }

        $refCode = (string) ($result['o_reference_code'] ?? '');
        $status = (string) ($result['o_status'] ?? 'Pending Review');

        Mailer::sendQuoteAcknowledgement($email, $fullName, $refCode, $eventDate);

        return [
            'reference_code' => $refCode,
            'status'         => $status,
        ];
    }

    /**
     * Track a booking by reference code and matching phone or email.
     *
     * @return array<string, mixed>|null
     */
    public static function trackBooking(string $referenceCode, string $contact): ?array
    {
        $ref = trim($referenceCode);
        $contactTrimmed = trim($contact);

        if ($ref === '' || $contactTrimmed === '') {
            throw new InvalidArgumentException('Reference code and contact (phone or email) are required.');
        }

        $row = dbFetchOne(
            'SELECT * FROM fn_track_booking($1, $2)',
            [$ref, $contactTrimmed],
            'public'
        );

        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Unable to look up booking.');
        }

        if ($row === null) {
            return null;
        }

        $items = json_decode((string) ($row['items'] ?? '[]'), true);
        $proofs = json_decode((string) ($row['proofs'] ?? '[]'), true);
        $isFullyPaid = $row['is_fully_paid'] === true
            || $row['is_fully_paid'] === 't'
            || $row['is_fully_paid'] === 'true'
            || $row['is_fully_paid'] === '1';

        return [
            'reference_code'        => (string) $row['reference_code'],
            'client_name'           => (string) ($row['client_name'] ?? ''),
            'customer_email'        => $row['customer_email'] !== null ? (string) $row['customer_email'] : null,
            'status'                => (string) $row['status'],
            'event_type'            => (string) $row['event_type'],
            'event_date'            => (string) $row['event_date'],
            'event_time'            => $row['event_time'] !== null ? (string) $row['event_time'] : null,
            'event_location'        => (string) $row['event_location'],
            'special_requests'      => $row['special_requests'] !== null ? (string) $row['special_requests'] : null,
            'promo_notes'           => $row['promo_notes'] !== null ? (string) $row['promo_notes'] : null,
            'custom_package_label'  => $row['custom_package_label'] !== null ? (string) $row['custom_package_label'] : null,
            'custom_pax_label'      => $row['custom_pax_label'] !== null ? (string) $row['custom_pax_label'] : null,
            'total_price'           => (float) $row['total_price'],
            'down_payment_verified' => (float) $row['down_payment_verified'],
            'amount_paid_total'     => (float) $row['amount_paid_total'],
            'balance_due'           => (float) $row['balance_due'],
            'is_fully_paid'         => $isFullyPaid,
            'items'                 => is_array($items) ? $items : [],
            'proofs'                => is_array($proofs) ? $proofs : [],
        ];
    }

    /**
     * Upload a payment receipt for an existing booking via Reference Tracker.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $receiptFile
     * @return array{proof_id:int, verification_status:string}
     */
    public static function uploadPaymentProof(array $input, array $receiptFile): array
    {
        $referenceCode = validateRequiredString($input, 'reference_code', 'Reference code', 32);
        $contact = validateRequiredString($input, 'contact', 'Phone or email', 160);
        $paymentStage = validateEnum($input['payment_stage'] ?? '', ['Down_Payment', 'Full_Balance'], 'Payment stage');
        $amountClaimed = validateNonNegativeNumber($input['amount_claimed'] ?? null, 'Amount claimed');
        if ($amountClaimed <= 0) {
            throw new InvalidArgumentException('Amount claimed must be greater than zero.');
        }

        $referenceNumber = validateOptionalString($input, 'reference_number', 120);

        $preCheck = self::trackBooking($referenceCode, $contact);
        if ($preCheck === null) {
            throw new RuntimeException('Booking not found or contact does not match.');
        }
        if (!in_array((string) ($preCheck['status'] ?? ''), ['Awaiting Down Payment', 'Confirmed'], true)) {
            throw new InvalidArgumentException('Payment receipts can only be uploaded after your booking is approved.');
        }
        if (!empty($preCheck['is_fully_paid']) || (float) ($preCheck['balance_due'] ?? 0) <= 0) {
            throw new InvalidArgumentException('This booking is already fully paid. No further payment uploads are needed.');
        }
        $existingProofs = is_array($preCheck['proofs'] ?? null) ? $preCheck['proofs'] : [];
        $rejectedCount = 0;
        foreach ($existingProofs as $existingProof) {
            $pStatus = (string) ($existingProof['verification_status'] ?? '');
            if ($pStatus === 'Pending') {
                throw new InvalidArgumentException('A payment proof is already pending admin verification for this booking.');
            }
            if ($pStatus === 'Rejected') {
                $rejectedCount += 1;
            }
        }
        if ($rejectedCount >= 3) {
            throw new InvalidArgumentException('Maximum payment receipt re-upload attempts reached for this booking. Please contact us directly for assistance.');
        }

        $savedFileName = self::storeReceiptFile($receiptFile);

        $result = dbCallProcedure(
            'CALL sp_upload_payment_proof($1, $2, $3, $4, $5, $6, NULL, NULL)',
            [
                $referenceCode,
                $contact,
                $paymentStage,
                $amountClaimed,
                $referenceNumber,
                $savedFileName,
            ],
            'public'
        );

        if ($result === false) {
            self::cleanupReceiptFile($savedFileName);
            throw new RuntimeException(getDbError() ?: 'Unable to upload payment proof.');
        }

        try {
            $tracked = self::trackBooking($referenceCode, $contact);
            $customerName = trim((string) ($tracked['client_name'] ?? '')) ?: 'Guest';
            $emailTo = filter_var($contact, FILTER_VALIDATE_EMAIL)
                ? $contact
                : trim((string) ($tracked['customer_email'] ?? ''));
            if ($emailTo !== '' && filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
                Mailer::sendReceiptUploadedAcknowledgement($emailTo, $customerName, $referenceCode, $paymentStage, $amountClaimed);
            }
        } catch (Throwable $e) {
            error_log('[PublicBookingService][Auto-email skipped] ' . $e->getMessage());
        }

        return [
            'proof_id'            => (int) ($result['o_proof_id'] ?? 0),
            'verification_status' => (string) ($result['o_verification_status'] ?? 'Pending'),
        ];
    }
}
