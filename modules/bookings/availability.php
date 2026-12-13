<?php
/**
 * Sample booking availability, event types, and payment channels.
 * Structured as PHP arrays so PostgreSQL queries can replace them in the backend phase.
 */

function get_booking_event_types(): array
{
    return [
        'Wedding Reception',
        'Birthday Celebration',
        'Corporate Event',
        'Baptism / Dedication',
        'Anniversary',
        'Bridal / Baby Shower',
        'Intimate Gathering',
        'Other',
    ];
}

/**
 * Sample unavailable (already booked or blocked) dates in Y-m-d format.
 * Dynamically anchored around the current month so the calendar always demonstrates disabled dates.
 */
function get_unavailable_booking_dates(): array
{
    $yearMonth = date('Y-m');
    $nextMonth = date('Y-m', strtotime('+1 month'));

    return [
        $yearMonth . '-12' => 'Fully Booked (2 Events)',
        $yearMonth . '-19' => 'Fully Booked (Wedding)',
        $yearMonth . '-24' => 'Holiday Block',
        $yearMonth . '-25' => 'Holiday Block',
        $nextMonth . '-03' => 'Fully Booked (Corporate)',
        $nextMonth . '-14' => 'Fully Booked (Debut)',
    ];
}

function get_payment_channels(): array
{
    $defaults = [
        [
            'method' => 'GCash',
            'account_name' => "Mardi's Bites & Bliss",
            'account_number' => '0917 555 0148',
            'qr_image' => '',
        ],
        [
            'method' => 'Maya',
            'account_name' => "Mardi's Bites & Bliss",
            'account_number' => '0917 555 0148',
            'qr_image' => '',
        ],
        [
            'method' => 'Bank Transfer (BPI)',
            'account_name' => "Mardi's Bites & Bliss Catering",
            'account_number' => '1234-5678-90',
            'qr_image' => '',
        ],
    ];

    try {
        require_once dirname(__DIR__, 2) . '/shared/config/database.php';
        $row = dbFetchOne('SELECT payment_channels FROM fn_get_site_settings()', [], 'public');
        if (is_array($row) && isset($row['payment_channels'])) {
            $decoded = json_decode((string) $row['payment_channels'], true);
            if (is_array($decoded) && count($decoded) > 0) {
                return $decoded;
            }
        }
    } catch (Throwable $e) {
        // Fall back to defaults if DB is unavailable
    }

    return $defaults;
}
