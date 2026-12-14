<?php
/**
 * Admin Booking Operations, Payment Verification, Manual Booking & Prep Sheet Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';
require_once dirname(__DIR__) . '/notifications/Mailer.php';

class AdminBookingService
{
    private static function toBool(mixed $val): bool
    {
        return $val === true || $val === 't' || $val === 'true' || $val === '1';
    }

    /**
     * List bookings with optional status, date range, search, and pagination.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function listBookings(array $filters): array
    {
        $rawStatus = isset($filters['status']) && trim((string) $filters['status']) !== ''
            ? trim((string) $filters['status'])
            : null;
        $status = $rawStatus !== null
            ? validateEnum(
                $rawStatus,
                ['Pending Review', 'Quote Sent', 'Awaiting Down Payment', 'Confirmed', 'Completed', 'Cancelled', 'Rejected'],
                'status'
            )
            : null;
        $dateFrom = isset($filters['date_from']) && trim((string) $filters['date_from']) !== ''
            ? validateDate((string) $filters['date_from'], 'date_from')
            : null;
        $dateTo = isset($filters['date_to']) && trim((string) $filters['date_to']) !== ''
            ? validateDate((string) $filters['date_to'], 'date_to')
            : null;
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            throw new InvalidArgumentException('date_from must not be after date_to.');
        }
        $search = validateOptionalString($filters, 'search', 120);

        $pg = validatePagination($filters, 20, 100);

        $rows = dbFetchAll(
            'SELECT * FROM fn_list_admin_bookings($1, $2, $3, $4, $5, $6)',
            [$status, $dateFrom, $dateTo, $search, $pg['limit'], $pg['offset']],
            'admin'
        );

        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to list bookings.');
        }

        $total = count($rows) > 0 ? (int) $rows[0]['total_count'] : 0;
        if ($total === 0 && $pg['offset'] > 0) {
            $probe = dbFetchOne(
                'SELECT total_count FROM fn_list_admin_bookings($1, $2, $3, $4, 1, 0)',
                [$status, $dateFrom, $dateTo, $search],
                'admin'
            );
            $total = is_array($probe) ? (int) ($probe['total_count'] ?? 0) : 0;
        }
        $mapped = array_map(static function (array $r): array {
            return [
                'id'                    => (int) $r['id'],
                'reference_code'        => (string) $r['reference_code'],
                'customer_id'           => (int) $r['customer_id'],
                'client_name'           => (string) $r['client_name'],
                'phone_normalized'      => (string) $r['phone_normalized'],
                'email'                 => $r['email'] !== null ? (string) $r['email'] : null,
                'is_repeat_customer'    => self::toBool($r['is_repeat_customer']),
                'event_type'            => (string) $r['event_type'],
                'event_date'            => (string) $r['event_date'],
                'event_time'            => $r['event_time'] !== null ? (string) $r['event_time'] : null,
                'event_location'        => (string) $r['event_location'],
                'booking_source'        => (string) $r['booking_source'],
                'status'                => (string) $r['status'],
                'total_price'           => (float) $r['total_price'],
                'down_payment_verified' => (float) $r['down_payment_verified'],
                'amount_paid_total'     => (float) $r['amount_paid_total'],
                'balance_due'           => (float) $r['balance_due'],
                'is_fully_paid'         => self::toBool($r['is_fully_paid']),
                'created_at'            => (string) $r['created_at'],
            ];
        }, $rows);

        return [
            'rows'  => $mapped,
            'total' => $total,
        ];
    }

    /**
     * Fetch full booking detail, customer profile, items, proofs, and competing inquiries.
     *
     * @return array<string, mixed>|null
     */
    public static function getBookingDetail(int $bookingId): ?array
    {
        if ($bookingId <= 0) {
            throw new InvalidArgumentException('Valid booking_id is required.');
        }

        $row = dbFetchOne('SELECT * FROM fn_get_booking_detail($1)', [$bookingId], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load booking detail.');
        }
        if ($row === null) {
            return null;
        }

        return [
            'id'                    => (int) $row['id'],
            'reference_code'        => (string) $row['reference_code'],
            'event_type'            => (string) $row['event_type'],
            'event_date'            => (string) $row['event_date'],
            'event_time'            => $row['event_time'] !== null ? (string) $row['event_time'] : null,
            'event_location'        => (string) $row['event_location'],
            'booking_source'        => (string) $row['booking_source'],
            'status'                => (string) $row['status'],
            'special_requests'      => $row['special_requests'] !== null ? (string) $row['special_requests'] : null,
            'promo_notes'           => $row['promo_notes'] !== null ? (string) $row['promo_notes'] : null,
            'custom_package_label'  => $row['custom_package_label'] !== null ? (string) $row['custom_package_label'] : null,
            'custom_pax_label'      => $row['custom_pax_label'] !== null ? (string) $row['custom_pax_label'] : null,
            'total_price'           => (float) $row['total_price'],
            'down_payment_verified' => (float) $row['down_payment_verified'],
            'amount_paid_total'     => (float) $row['amount_paid_total'],
            'balance_due'           => (float) $row['balance_due'],
            'is_fully_paid'         => self::toBool($row['is_fully_paid']),
            'created_at'            => (string) $row['created_at'],
            'updated_at'            => (string) $row['updated_at'],
            'customer'              => json_decode((string) ($row['customer'] ?? '{}'), true) ?: [],
            'items'                 => json_decode((string) ($row['items'] ?? '[]'), true) ?: [],
            'proofs'                => json_decode((string) ($row['proofs'] ?? '[]'), true) ?: [],
            'competing_inquiries'   => json_decode((string) ($row['competing_inquiries'] ?? '[]'), true) ?: [],
        ];
    }

    /**
     * Look up the stored receipt file name for a payment proof.
     *
     * @return array{id:int, booking_id:int, receipt_image_path:string}|null
     */
    public static function getPaymentProofPath(int $proofId): ?array
    {
        if ($proofId <= 0) {
            throw new InvalidArgumentException('Valid proof_id is required.');
        }

        $row = dbFetchOne('SELECT * FROM fn_get_payment_proof_path($1)', [$proofId], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to look up payment proof.');
        }
        if ($row === null) {
            return null;
        }

        return [
            'id'                 => (int) $row['id'],
            'booking_id'         => (int) $row['booking_id'],
            'receipt_image_path' => (string) $row['receipt_image_path'],
        ];
    }

    /**
     * Create a manual walk-in or Messenger booking.
     *
     * @param array<string, mixed> $input
     * @return array{booking_id:int, reference_code:string}
     */
    public static function createManualBooking(array $input, int $adminId): array
    {
        $fullName = validateRequiredString($input, 'full_name', 'Full name', 160);
        $phoneRaw = validateRequiredString($input, 'phone', 'Phone number', 40);
        $phoneNormalized = validatePhone($phoneRaw);

        $email = validateEmail($input['email'] ?? null, false);
        $eventType = validateRequiredString($input, 'event_type', 'Event type', 100);
        $eventDate = validateDate((string) ($input['event_date'] ?? ''), 'Event date');
        $eventTime = validateTime($input['event_time'] ?? null);
        $eventLocation = validateRequiredString($input, 'event_location', 'Event location', 1000);
        $specialRequests = validateOptionalString($input, 'special_requests', 2000);
        $promoNotes = validateOptionalString($input, 'promo_notes', 2000);

        $totalPrice = validateNonNegativeNumber($input['total_price'] ?? 0, 'Total price');
        $dpVerified = validateNonNegativeNumber($input['down_payment_verified'] ?? 0, 'Down payment verified');
        $status = validateEnum(
            $input['status'] ?? 'Pending Review',
            ['Pending Review', 'Quote Sent', 'Awaiting Down Payment', 'Confirmed'],
            'Status'
        );

        $rawItems = $input['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            throw new InvalidArgumentException('At least one booking item is required.');
        }

        $normalizedItems = [];
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Each booking item must be an object.');
            }
            $itemType = validateEnum($item['item_type'] ?? '', ['Package', 'Package_Tier', 'Addon', 'Addon_Tier', 'Custom', 'Custom_Item'], 'Item type');
            $qty = validatePositiveIntRange($item['quantity'] ?? 0, 'Item quantity', 1, 500);

            if (in_array($itemType, ['Package', 'Package_Tier'], true)) {
                $normalizedItems[] = [
                    'item_type'       => 'Package',
                    'package_tier_id' => validatePositiveInt($item['package_tier_id'] ?? 0, 'Package tier ID'),
                    'quantity'        => $qty,
                ];
            } elseif (in_array($itemType, ['Addon', 'Addon_Tier'], true)) {
                $normalizedItems[] = [
                    'item_type'     => 'Addon',
                    'addon_tier_id' => validatePositiveInt($item['addon_tier_id'] ?? 0, 'Add-on tier ID'),
                    'quantity'      => $qty,
                ];
            } else {
                $normalizedItems[] = [
                    'item_type'    => 'Custom',
                    'custom_label' => validateRequiredString($item, 'custom_label', 'Custom item label', 180),
                    'quantity'     => $qty,
                    'unit_price'   => validateNonNegativeNumber($item['unit_price'] ?? 0, 'Custom item unit price'),
                ];
            }
        }

        $res = dbCallProcedure(
            'CALL sp_create_manual_booking($1, $2, $3, $4, $5, $6, $7, $8, $9::jsonb, $10, $11, $12, $13, $14, $15, NULL, NULL)',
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
                $promoNotes,
                $totalPrice,
                $dpVerified,
                $status,
                $adminId,
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to create manual booking.');
        }

        return [
            'booking_id'     => (int) ($res['o_booking_id'] ?? 0),
            'reference_code' => (string) ($res['o_reference_code'] ?? ''),
        ];
    }

    /**
     * Perform an admin lifecycle or payment verification action on a booking.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function updateBookingStatus(array $input, int $adminId): array
    {
        $bookingId = validatePositiveInt($input['booking_id'] ?? 0, 'booking_id');
        $action = validateEnum(
            $input['action'] ?? '',
            ['approve', 'reject', 'set_quote', 'verify_payment', 'reject_payment', 'mark_dp_paid', 'mark_fully_paid', 'complete', 'reschedule', 'cancel'],
            'action'
        );

        $totalPrice = isset($input['total_price']) && $input['total_price'] !== ''
            ? validateNonNegativeNumber($input['total_price'], 'total_price')
            : null;
        $proofId = isset($input['proof_id']) && $input['proof_id'] !== ''
            ? validatePositiveInt($input['proof_id'], 'proof_id')
            : null;
        $verifiedAmount = isset($input['verified_amount']) && $input['verified_amount'] !== ''
            ? validateNonNegativeNumber($input['verified_amount'], 'verified_amount')
            : null;
        $newEventDate = isset($input['new_event_date']) && trim((string) $input['new_event_date']) !== ''
            ? validateDate((string) $input['new_event_date'], 'new_event_date')
            : null;
        $newEventTime = validateTime($input['new_event_time'] ?? null);
        $promoNotes = validateOptionalString($input, 'promo_notes', 2000);
        $refundAmount = isset($input['refund_amount']) && $input['refund_amount'] !== ''
            ? validateNonNegativeNumber($input['refund_amount'], 'refund_amount')
            : null;
        $rejectionReason = validateOptionalString($input, 'rejection_reason', 1000);

        $res = dbCallProcedure(
            'CALL sp_admin_update_booking_status($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, NULL, NULL, NULL, NULL, NULL, NULL)',
            [
                $bookingId,
                $action,
                $adminId,
                $totalPrice,
                $proofId,
                $verifiedAmount,
                $newEventDate,
                $newEventTime,
                $promoNotes,
                $refundAmount,
                $rejectionReason,
            ],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to update booking status.');
        }

        $updated = [
            'booking_id'            => $bookingId,
            'status'                => (string) ($res['o_status'] ?? ''),
            'total_price'           => (float) ($res['o_total_price'] ?? 0),
            'down_payment_verified' => (float) ($res['o_down_payment_verified'] ?? 0),
            'amount_paid_total'     => (float) ($res['o_amount_paid_total'] ?? 0),
            'balance_due'           => (float) ($res['o_balance_due'] ?? 0),
            'is_fully_paid'         => self::toBool($res['o_is_fully_paid'] ?? false),
        ];

        $emailAttempted = false;
        $emailSent = false;

        try {
            $detail = self::getBookingDetail($bookingId);
            if ($detail !== null && !empty($detail['customer']['email'])) {
                $emailAttempted = true;
                $customerEmail = (string) $detail['customer']['email'];
                $customerName = (string) ($detail['customer']['full_name'] ?? 'Guest');
                $refCode = (string) ($detail['reference_code'] ?? '');
                $eventDate = (string) ($detail['event_date'] ?? '');

                if ($updated['is_fully_paid'] && in_array($action, ['verify_payment', 'mark_fully_paid'], true)) {
                    $emailSent = Mailer::sendPaymentReceiptEmail(
                        $customerEmail,
                        $customerName,
                        $refCode,
                        (string) ($detail['event_type'] ?? 'Event'),
                        $eventDate,
                        (string) ($detail['event_location'] ?? ''),
                        $updated['total_price'],
                        $updated['amount_paid_total'],
                        $updated['balance_due']
                    );
                } else {
                    $extraNote = null;
                    if ($action === 'reject_payment' && $rejectionReason !== null) {
                        $extraNote = $rejectionReason;
                    } elseif ($action === 'reschedule' && $newEventDate !== null) {
                        $extraNote = 'New schedule: ' . $newEventDate . ($newEventTime ? ' at ' . $newEventTime : '');
                    }

                    $emailSent = Mailer::sendBookingStatusUpdate(
                        $customerEmail,
                        $customerName,
                        $refCode,
                        $action,
                        $updated['status'],
                        $eventDate,
                        $updated['total_price'],
                        $updated['balance_due'],
                        $extraNote
                    );
                }
            }
        } catch (Throwable $e) {
            error_log('[AdminBookingService][Auto-email skipped] ' . $e->getMessage());
        }

        $updated['email_attempted'] = $emailAttempted;
        $updated['email_sent'] = $emailSent;

        return $updated;
    }

    /**
     * Fetch structured printable/mobile Event Prep Sheet for a booking.
     *
     * @return array<string, mixed>|null
     */
    public static function getPrepSheet(int $bookingId): ?array
    {
        if ($bookingId <= 0) {
            throw new InvalidArgumentException('Valid booking_id is required.');
        }

        $row = dbFetchOne('SELECT * FROM fn_get_event_prep_sheet($1)', [$bookingId], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load prep sheet.');
        }
        if ($row === null) {
            return null;
        }

        return [
            'booking_id'           => (int) $row['booking_id'],
            'reference_code'       => (string) $row['reference_code'],
            'client_name'          => (string) $row['client_name'],
            'phone_raw'            => (string) $row['phone_raw'],
            'phone_normalized'     => (string) $row['phone_normalized'],
            'event_date'           => (string) $row['event_date'],
            'event_time'           => $row['event_time'] !== null ? (string) $row['event_time'] : null,
            'event_location'       => (string) $row['event_location'],
            'event_type'           => (string) $row['event_type'],
            'special_requests'     => $row['special_requests'] !== null ? (string) $row['special_requests'] : null,
            'promo_notes'          => $row['promo_notes'] !== null ? (string) $row['promo_notes'] : null,
            'status'               => (string) $row['status'],
            'items'                => json_decode((string) ($row['items'] ?? '[]'), true) ?: [],
            'required_consumables' => json_decode((string) ($row['required_consumables'] ?? '[]'), true) ?: [],
        ];
    }

    /**
     * Fetch bookings approaching their event date with no down payment and no pending proof.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getUnpaidDpReminders(int $daysBefore = 3): array
    {
        $days = max(0, min(30, $daysBefore));
        $rows = dbFetchAll('SELECT * FROM fn_get_unpaid_dp_reminders($1)', [$days], 'admin');
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to fetch unpaid down-payment reminders.');
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'booking_id'            => (int) $row['booking_id'],
                'reference_code'        => (string) $row['reference_code'],
                'client_name'           => (string) $row['client_name'],
                'customer_email'        => (string) $row['customer_email'],
                'event_type'            => (string) $row['event_type'],
                'event_date'            => (string) $row['event_date'],
                'total_price'           => (float) $row['total_price'],
                'required_down_payment' => (float) $row['required_down_payment'],
                'amount_paid_total'     => (float) $row['amount_paid_total'],
                'balance_due'           => (float) $row['balance_due'],
            ];
        }

        return $result;
    }

    /**
     * Mark a booking's 3-day unpaid down-payment reminder email as sent.
     */
    public static function markDpReminderSent(int $bookingId): void
    {
        if ($bookingId <= 0) {
            throw new InvalidArgumentException('Valid booking_id is required.');
        }

        $result = dbCallProcedure('CALL sp_mark_dp_reminder_sent($1)', [$bookingId], 'admin');
        if ($result === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to mark down-payment reminder sent.');
        }
    }
}
