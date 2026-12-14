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

require_once dirname(__DIR__) . '/settings/SettingsService.php';

function get_payment_channels(): array
{
    $s = SettingsService::getSettings();
    if (!empty($s['payment_channels']) && is_array($s['payment_channels'])) {
        return $s['payment_channels'];
    }

    $bizName = (string) ($s['business_name'] ?? "Mardi's Bites & Bliss");
    $payNum = (string) ($s['payment_number'] ?? '0917 555 0148');

    return [
        [
            'method' => 'GCash',
            'account_name' => $bizName,
            'account_number' => $payNum,
            'qr_image' => '',
        ],
        [
            'method' => 'Maya',
            'account_name' => $bizName,
            'account_number' => $payNum,
            'qr_image' => '',
        ],
        [
            'method' => 'Bank Transfer (BPI)',
            'account_name' => $bizName . ' Catering',
            'account_number' => '1234-5678-90',
            'qr_image' => '',
        ],
    ];
}
