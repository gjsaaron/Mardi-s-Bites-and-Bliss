<?php
/**
 * Contact details and FAQ items for the Contact page.
 */

require_once dirname(__DIR__) . '/settings/SettingsService.php';

function get_contact_details(): array
{
    $s = SettingsService::getSettings();
    return [
        'phone' => (string) ($s['contact_mobile'] ?? '+63 917 555 0148'),
        'email' => (string) ($s['contact_email'] ?? 'hello@mardisbites.ph'),
        'location' => (string) ($s['business_address'] ?? 'Real, Calamba, Laguna'),
        'hours' => 'Monday – Sunday, 9:00 AM – 7:00 PM',
        'instagram' => '@mardisbitesandbliss',
    ];
}

function get_contact_faqs(): array
{
    $s = SettingsService::getSettings();
    $prepDays = (int) ($s['prep_lead_days'] ?? 3);
    $dpPct = (int) ($s['down_payment_percent'] ?? 50);
    $balPct = max(0, 100 - $dpPct);

    return [
        [
            'id' => 'faq-lead-time',
            'question' => 'How early should I book my grazing table?',
            'answer' => "We recommend booking as early as possible. Minimum advance prep notice is {$prepDays} day(s) prior to your celebration.",
        ],
        [
            'id' => 'faq-payment',
            'question' => 'What are the payment terms and accepted methods?',
            'answer' => "A {$dpPct}% down payment secures your date and package. The remaining {$balPct}% balance is settled on or before your event day. We accept GCash, Maya, and Bank Transfer (BPI / BDO).",
        ],
        [
            'id' => 'faq-setup',
            'question' => 'How long does setup take on event day?',
            'answer' => 'Our styling team arrives 1.5 to 2 hours before your event start time. We only need a sturdy table (or we can coordinate table rental) in a cool, shaded area.',
        ],
        [
            'id' => 'faq-dietary',
            'question' => 'Can you accommodate pork-free, vegetarian, or allergy requests?',
            'answer' => 'Yes! You can list allergies and dietary preferences (such as pork-free, nut-free, or vegetarian) during Step 2 of the booking flow and we will customize your board accordingly.',
        ],
        [
            'id' => 'faq-area',
            'question' => 'Which areas do you deliver to?',
            'answer' => 'We are based in Real, Calamba, Laguna and serve Laguna, Cavite, Batangas, Rizal, and Metro Manila. Delivery and styling fees vary slightly for venues outside Calamba.',
        ],
    ];
}
