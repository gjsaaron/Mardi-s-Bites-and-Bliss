<?php
/**
 * Contact details and FAQ items for the Contact page.
 */

function get_contact_details(): array
{
    return [
        'phone' => '+63 917 555 0148',
        'email' => 'hello@mardisbites.ph',
        'location' => 'Quezon City, Metro Manila (Serving NCR & nearby provinces)',
        'hours' => 'Monday – Sunday, 9:00 AM – 7:00 PM',
        'instagram' => '@mardisbitesandbliss',
    ];
}

function get_contact_faqs(): array
{
    return [
        [
            'id' => 'faq-lead-time',
            'question' => 'How early should I book my grazing table?',
            'answer' => 'We recommend booking at least 7 to 14 days in advance so we can source fresh ingredients and reserve your event date. Preparation begins 3 days prior to your celebration.',
        ],
        [
            'id' => 'faq-payment',
            'question' => 'What are the payment terms and accepted methods?',
            'answer' => 'A 50% down payment secures your date and package. The remaining 50% balance is settled on or before your event day. We accept GCash, Maya, and Bank Transfer (BPI / BDO).',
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
            'answer' => 'We serve Metro Manila, Rizal, Cavite, Laguna, and Bulacan. Delivery and styling fees vary slightly for venues outside Quezon City.',
        ],
    ];
}
