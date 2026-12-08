<?php
/**
 * Sample data for Inventory, Customers, Payments & Expenses, Reports, and Settings.
 * Structured as PHP arrays so PostgreSQL queries can replace them in the backend phase.
 */

function get_inventory_items(): array
{
    return [
        ['id' => 'inv-1', 'name' => 'Brie Cheese Wheel (250g)', 'category' => 'Cheese', 'qty' => 2, 'unit' => 'wheels', 'reorder' => 6, 'status' => 'low-stock'],
        ['id' => 'inv-2', 'name' => 'Aged Cheddar Block (500g)', 'category' => 'Cheese', 'qty' => 9, 'unit' => 'blocks', 'reorder' => 4, 'status' => 'confirmed'],
        ['id' => 'inv-3', 'name' => 'Genoa Salami (250g)', 'category' => 'Charcuterie', 'qty' => 12, 'unit' => 'packs', 'reorder' => 5, 'status' => 'confirmed'],
        ['id' => 'inv-4', 'name' => 'Bamboo Grazing Cups', 'category' => 'Packaging', 'qty' => 0, 'unit' => 'packs', 'reorder' => 5, 'status' => 'out-of-stock'],
        ['id' => 'inv-5', 'name' => 'Wildflower Honey Jars', 'category' => 'Pantry', 'qty' => 3, 'unit' => 'jars', 'reorder' => 8, 'status' => 'low-stock'],
        ['id' => 'inv-6', 'name' => 'Gourmet Water Crackers', 'category' => 'Bakery', 'qty' => 18, 'unit' => 'boxes', 'reorder' => 6, 'status' => 'confirmed'],
        ['id' => 'inv-7', 'name' => 'Acacia Tiered Risers', 'category' => 'Equipment', 'qty' => 14, 'unit' => 'sets', 'reorder' => 4, 'status' => 'confirmed'],
    ];
}

function get_owner_customers(): array
{
    return [
        [
            'id' => 'CUST-01',
            'name' => 'Camille Santos',
            'phone' => '+63 917 555 0148',
            'email' => 'camille.santos@example.com',
            'bookings_count' => 3,
            'total_spent' => 34700,
            'last_event' => 'Santos Garden Wedding',
            'repeat' => true,
        ],
        [
            'id' => 'CUST-02',
            'name' => 'Trisha Reyes',
            'phone' => '+63 918 442 0199',
            'email' => 'trisha.reyes@example.com',
            'bookings_count' => 2,
            'total_spent' => 22100,
            'last_event' => 'Reyes Corporate Mixer',
            'repeat' => true,
        ],
        [
            'id' => 'CUST-03',
            'name' => 'Paolo Mendoza',
            'phone' => '+63 917 889 3321',
            'email' => 'paolo.m@example.com',
            'bookings_count' => 1,
            'total_spent' => 10300,
            'last_event' => 'Mendoza 30th Birthday',
            'repeat' => false,
        ],
        [
            'id' => 'CUST-04',
            'name' => 'Grace Lim',
            'phone' => '+63 917 204 8810',
            'email' => 'grace.lim@example.com',
            'bookings_count' => 4,
            'total_spent' => 42000,
            'last_event' => 'Lim Family Anniversary',
            'repeat' => true,
        ],
    ];
}

function get_owner_expenses(): array
{
    return [
        ['date' => date('Y-m-d', strtotime('-1 day')), 'category' => 'Ingredients', 'description' => 'Imported Brie, Gouda & seasonal berries', 'amount' => 4850],
        ['date' => date('Y-m-d', strtotime('-3 days')), 'category' => 'Packaging', 'description' => 'Eco-friendly plates & wooden forks', 'amount' => 1450],
        ['date' => date('Y-m-d', strtotime('-5 days')), 'category' => 'Florals', 'description' => 'Cream roses & eucalyptus stems (Dangwa)', 'amount' => 1200],
        ['date' => date('Y-m-d', strtotime('-8 days')), 'category' => 'Transport', 'description' => 'Chilled delivery van fuel & toll', 'amount' => 950],
    ];
}

function get_reports_summary(): array
{
    return [
        'weekly' => [
            ['period' => 'Week 1', 'events' => 2, 'revenue' => 23900, 'expenses' => 6300],
            ['period' => 'Week 2', 'events' => 3, 'revenue' => 34200, 'expenses' => 8450],
            ['period' => 'Week 3', 'events' => 2, 'revenue' => 19500, 'expenses' => 5100],
            ['period' => 'Week 4', 'events' => 4, 'revenue' => 41800, 'expenses' => 10200],
        ],
        'monthly' => [
            ['period' => 'Oct 2026', 'events' => 7, 'revenue' => 69400, 'expenses' => 18200],
            ['period' => 'Nov 2026', 'events' => 9, 'revenue' => 84500, 'expenses' => 22100],
            ['period' => 'Dec 2026', 'events' => 11, 'revenue' => 96200, 'expenses' => 25400],
        ],
    ];
}

function get_calendar_conflicts(): array
{
    return [
        [
            'date' => date('Y-m-d', strtotime('+2 days')),
            'message' => 'Reyes Corporate Mixer event day overlaps with Santos Garden Wedding preparation (-1 day prep).',
        ],
    ];
}
