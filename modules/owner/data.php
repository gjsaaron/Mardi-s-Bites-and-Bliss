<?php
/**
 * Sample operational data for Owner Dashboard & Bookings.
 * Structured as PHP arrays so PostgreSQL queries can replace them in the backend phase.
 *
 * Business rules reflected:
 * - Preparation starts 3 days before an event.
 * - Event and restocking reminders appear 2 days before an event.
 */

function get_owner_bookings(): array
{
    return [
        [
            'id' => 'MB-2026-1042',
            'event_name' => 'Santos Garden Wedding',
            'event_type' => 'Wedding Reception',
            'customer_name' => 'Camille Santos',
            'customer_phone' => '+63 917 555 0148',
            'customer_email' => 'camille.santos@example.com',
            'event_date' => date('Y-m-d', strtotime('+3 days')),
            'event_time' => '4:00 PM',
            'venue' => 'The Glass Garden, Pasig City',
            'guests' => 70,
            'package_id' => 'grand-celebration',
            'package_name' => 'Grand Celebration Spread',
            'package_price' => 14500,
            'addons' => [
                ['name' => 'Fresh Floral Table Accent', 'price' => 1500],
                ['name' => 'Petite Dessert Corner', 'price' => 2200],
            ],
            'total_amount' => 18200,
            'paid_amount' => 9100,
            'status' => 'confirmed',
            'allergies' => ['Nut-free'],
            'special_requests' => 'Cream and olive botanical motif. Setup by 2:00 PM sharp.',
            'image' => ASSETS_URL . '/images/784816710_122184410456857549_268615103074710830_n.jpg',
            'payments' => [
                ['date' => date('Y-m-d', strtotime('-10 days')), 'method' => 'GCash', 'amount' => 9100, 'note' => '50% Down Payment'],
            ],
            'notes' => [
                ['author' => 'Mardi', 'date' => date('Y-m-d', strtotime('-5 days')), 'text' => 'Confirmed ingress gate pass with venue coordinator.'],
            ],
            'activity' => [
                ['time' => 'Today, 9:00 AM', 'text' => 'Preparation window opened (3 days before event).'],
                ['time' => date('M j', strtotime('-10 days')), 'text' => '50% down payment verified via GCash; status changed to Confirmed.'],
                ['time' => date('M j', strtotime('-11 days')), 'text' => 'Booking request submitted by Camille Santos.'],
            ],
        ],
        [
            'id' => 'MB-2026-1043',
            'event_name' => 'Reyes Corporate Mixer',
            'event_type' => 'Corporate Event',
            'customer_name' => 'Trisha Reyes',
            'customer_phone' => '+63 918 442 0199',
            'customer_email' => 'trisha.reyes@example.com',
            'event_date' => date('Y-m-d', strtotime('+2 days')),
            'event_time' => '5:00 PM',
            'venue' => 'High Street Lounge, BGC Taguig',
            'guests' => 45,
            'package_id' => 'corporate-social',
            'package_name' => 'Corporate Social Graze',
            'package_price' => 11200,
            'addons' => [
                ['name' => 'Individual Grazing Cups (20 pcs)', 'price' => 2400],
            ],
            'total_amount' => 13600,
            'paid_amount' => 6800,
            'status' => 'awaiting-payment',
            'allergies' => ['Pork-free'],
            'special_requests' => 'No pork cold cuts; replace with smoked turkey & roast beef.',
            'image' => ASSETS_URL . '/images/785993216_122184411464857549_6119187634996312410_n.jpg',
            'payments' => [
                ['date' => date('Y-m-d', strtotime('-7 days')), 'method' => 'Bank Transfer (BPI)', 'amount' => 6800, 'note' => '50% Down Payment'],
            ],
            'notes' => [
                ['author' => 'Mardi', 'date' => date('Y-m-d', strtotime('-1 day')), 'text' => 'Remaining 50% balance requested ahead of event day.'],
            ],
            'activity' => [
                ['time' => 'Today, 8:30 AM', 'text' => '2-day event & restocking reminder triggered.'],
                ['time' => date('M j', strtotime('-7 days')), 'text' => 'Down payment logged; awaiting final balance settlement.'],
            ],
        ],
        [
            'id' => 'MB-2026-1044',
            'event_name' => 'Mendoza 30th Birthday',
            'event_type' => 'Birthday Celebration',
            'customer_name' => 'Paolo Mendoza',
            'customer_phone' => '+63 917 889 3321',
            'customer_email' => 'paolo.m@example.com',
            'event_date' => date('Y-m-d', strtotime('+5 days')),
            'event_time' => '6:00 PM',
            'venue' => 'White Plains Clubhouse, Quezon City',
            'guests' => 35,
            'package_id' => 'classic-grazing',
            'package_name' => 'Classic Grazing Table',
            'package_price' => 8500,
            'addons' => [
                ['name' => 'Brioche Mini Sliders (24 pcs)', 'price' => 1800],
            ],
            'total_amount' => 10300,
            'paid_amount' => 0,
            'status' => 'pending',
            'allergies' => [],
            'special_requests' => 'Include extra crackers and wildflower honey.',
            'image' => ASSETS_URL . '/images/756745457_122180912120857549_345895924846754257_n.jpg',
            'payments' => [],
            'notes' => [],
            'activity' => [
                ['time' => 'Yesterday, 4:15 PM', 'text' => 'New booking request received via website.'],
            ],
        ],
        [
            'id' => 'MB-2026-1045',
            'event_name' => 'Aquino Bridal Shower',
            'event_type' => 'Bridal / Baby Shower',
            'customer_name' => 'Bea Aquino',
            'customer_phone' => '+63 920 311 7742',
            'customer_email' => 'bea.aquino@example.com',
            'event_date' => date('Y-m-d', strtotime('+9 days')),
            'event_time' => '2:00 PM',
            'venue' => 'Salcedo Village Residence, Makati',
            'guests' => 22,
            'package_id' => 'intimate-bliss',
            'package_name' => 'Intimate Bliss Table',
            'package_price' => 5500,
            'addons' => [
                ['name' => 'Fresh Floral Table Accent', 'price' => 1500],
            ],
            'total_amount' => 7000,
            'paid_amount' => 3500,
            'status' => 'for-follow-up',
            'allergies' => ['Vegetarian-friendly'],
            'special_requests' => 'Confirm condo service elevator schedule.',
            'image' => ASSETS_URL . '/images/757665902_122180908688857549_5880551058234479526_n.jpg',
            'payments' => [
                ['date' => date('Y-m-d', strtotime('-3 days')), 'method' => 'Maya', 'amount' => 3500, 'note' => '50% Down Payment'],
            ],
            'notes' => [
                ['author' => 'Mardi', 'date' => date('Y-m-d', strtotime('-2 days')), 'text' => 'Waiting on condo admin permit copy.'],
            ],
            'activity' => [
                ['time' => '2 days ago', 'text' => 'Marked For Follow-up pending venue permit.'],
            ],
        ],
        [
            'id' => 'MB-2026-1039',
            'event_name' => 'Lim Family Anniversary',
            'event_type' => 'Anniversary',
            'customer_name' => 'Grace Lim',
            'customer_phone' => '+63 917 204 8810',
            'customer_email' => 'grace.lim@example.com',
            'event_date' => date('Y-m-d', strtotime('-4 days')),
            'event_time' => '5:00 PM',
            'venue' => 'Greenhills West, San Juan',
            'guests' => 40,
            'package_id' => 'classic-grazing',
            'package_name' => 'Classic Grazing Table',
            'package_price' => 8500,
            'addons' => [],
            'total_amount' => 8500,
            'paid_amount' => 8500,
            'status' => 'completed',
            'allergies' => [],
            'special_requests' => 'Full balance settled on site.',
            'image' => ASSETS_URL . '/images/756745457_122180912120857549_345895924846754257_n.jpg',
            'payments' => [
                ['date' => date('Y-m-d', strtotime('-14 days')), 'method' => 'GCash', 'amount' => 4250, 'note' => '50% Down Payment'],
                ['date' => date('Y-m-d', strtotime('-4 days')), 'method' => 'GCash', 'amount' => 4250, 'note' => 'Final Balance'],
            ],
            'notes' => [],
            'activity' => [
                ['time' => date('M j', strtotime('-4 days')), 'text' => 'Event completed and final payment settled.'],
            ],
        ],
    ];
}

function get_booking_by_id(string $id): ?array
{
    foreach (get_owner_bookings() as $booking) {
        if ($booking['id'] === $id) {
            return $booking;
        }
    }

    return null;
}

function get_preparation_tasks(): array
{
    return [
        [
            'id' => 'task-1',
            'title' => 'Restock Brie Wheels, Grapes & Sourdough',
            'booking_ref' => 'MB-2026-1043',
            'event_name' => 'Reyes Corporate Mixer',
            'due_label' => 'Restock Reminder (2 days before)',
            'urgent' => true,
            'done' => false,
        ],
        [
            'id' => 'task-2',
            'title' => 'Begin cheese & charcuterie prep + wash wooden risers',
            'booking_ref' => 'MB-2026-1042',
            'event_name' => 'Santos Garden Wedding',
            'due_label' => 'Prep Starts Today (3 days before)',
            'urgent' => true,
            'done' => false,
        ],
        [
            'id' => 'task-3',
            'title' => 'Confirm 20 bamboo grazing cups & turkey cold cuts',
            'booking_ref' => 'MB-2026-1043',
            'event_name' => 'Reyes Corporate Mixer',
            'due_label' => '2 days before event',
            'urgent' => false,
            'done' => true,
        ],
        [
            'id' => 'task-4',
            'title' => 'Order cream roses & fresh eucalyptus stems',
            'booking_ref' => 'MB-2026-1042',
            'event_name' => 'Santos Garden Wedding',
            'due_label' => '3 days before event',
            'urgent' => false,
            'done' => false,
        ],
    ];
}

function get_low_stock_alerts(): array
{
    return [
        ['item' => 'Brie Cheese Wheel (250g)', 'qty' => 2, 'unit' => 'wheels', 'reorder' => 6, 'status' => 'low-stock'],
        ['item' => 'Bamboo Grazing Cups', 'qty' => 0, 'unit' => 'packs', 'reorder' => 5, 'status' => 'out-of-stock'],
        ['item' => 'Wildflower Honey Jars', 'qty' => 3, 'unit' => 'jars', 'reorder' => 8, 'status' => 'low-stock'],
    ];
}

function get_sales_chart_data(): array
{
    return [
        'labels' => ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'revenue' => [42500, 58000, 51200, 69400, 84500, 96200],
        'bookings_count' => [4, 6, 5, 7, 9, 11],
    ];
}
