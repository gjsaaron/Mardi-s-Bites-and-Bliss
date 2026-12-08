<?php
/**
 * Sample data for Grazing Table packages, add-ons, highlights, and testimonials.
 * Structured as PHP arrays so PostgreSQL queries can replace them in the backend phase.
 */

function get_grazing_packages(): array
{
    return [
        [
            'id' => 'intimate-bliss',
            'name' => 'Intimate Bliss Table',
            'category' => 'Intimate',
            'price' => 5500,
            'min_guests' => 15,
            'max_guests' => 25,
            'setup_length' => '1.2m table spread',
            'summary' => 'A cozy, curated spread of artisanal cheeses, cold cuts, fresh fruits, crackers, and honey for small celebrations.',
            'inclusions' => [
                '3 varieties of artisanal cheese (Brie, Aged Cheddar, Gouda)',
                '2 selections of cured meats (Salami, Prosciutto)',
                'Seasonal fresh fruits, dried apricots, and roasted nuts',
                'Assorted gourmet crackers, breadsticks, and baguette slices',
                '2 signature dips (Classic Hummus & Whipped Herb Cream Cheese)',
                'Wildflower honey, fruit compote, and fresh rosemary styling',
                'Eco-friendly plates, wooden cutlery, and napkins',
            ],
            'image' => ASSETS_URL . '/images/757665902_122180908688857549_5880551058234479526_n.jpg',
            'featured' => true,
        ],
        [
            'id' => 'classic-grazing',
            'name' => 'Classic Grazing Table',
            'category' => 'Signature',
            'price' => 8500,
            'min_guests' => 30,
            'max_guests' => 50,
            'setup_length' => '1.8m styled spread',
            'summary' => 'Our signature crowd-pleaser featuring multi-tiered boards, gourmet bites, dips, and botanical accents.',
            'inclusions' => [
                '4 varieties of imported & local artisanal cheeses',
                '3 selections of premium cold cuts & charcuterie',
                'Caprese skewers, olives, pickled gherkins, and seasonal fruits',
                'Artisanal sourdough, grissini, lavash, and assorted crackers',
                '3 house-made dips (Roasted Garlic Hummus, Spinach Artichoke, Pesto)',
                'Mini chocolate-dipped strawberries and sweet bite-sized pastries',
                'Full table styling with wooden risers, linen runners, and foliage',
            ],
            'image' => ASSETS_URL . '/images/756745457_122180912120857549_345895924846754257_n.jpg',
            'featured' => true,
        ],
        [
            'id' => 'grand-celebration',
            'name' => 'Grand Celebration Spread',
            'category' => 'Weddings & Milestones',
            'price' => 14500,
            'min_guests' => 60,
            'max_guests' => 80,
            'setup_length' => '2.6m luxury spread',
            'summary' => 'An abundant, show-stopping centerpiece designed for weddings, debuts, and milestone receptions.',
            'inclusions' => [
                '6 curated cheeses including Honeycomb Brie and Truffle Gouda',
                '4 premium charcuterie & smoked meat selections',
                'Warm mini quiches, croissant sandwiches, and savory tartlets',
                'Fresh berries, figs, grapes, crudités, and marinated olives',
                '4 signature dips with artisanal breads and gourmet crackers',
                'Assorted macarons, mini brownies, and chocolate truffles',
                'Dedicated 2-hour on-site styling with floral & eucalyptus accents',
            ],
            'image' => ASSETS_URL . '/images/784816710_122184410456857549_268615103074710830_n.jpg',
            'featured' => true,
        ],
        [
            'id' => 'corporate-social',
            'name' => 'Corporate Social Graze',
            'category' => 'Corporate',
            'price' => 11200,
            'min_guests' => 40,
            'max_guests' => 60,
            'setup_length' => '2.2m neat buffet spread',
            'summary' => 'Easy-to-mingle finger foods, savory canapés, and clean presentation tailored for office socials and launches.',
            'inclusions' => [
                '4 cheese selections & 3 cold cut varieties pre-portioned for easy grab',
                '24 mini brioche sliders & 24 herb chicken pinwheels',
                'Fresh fruit cups, crudités, and roasted nut bowls',
                '3 savory dips with crisp pita chips and water crackers',
                'Assorted bite-sized brownies and lemon bars',
                'Clean modern risers, tongs, and compostable cocktail napkins',
            ],
            'image' => ASSETS_URL . '/images/785993216_122184411464857549_6119187634996312410_n.jpg',
            'featured' => false,
        ],
    ];
}

function get_package_by_id(string $id): ?array
{
    foreach (get_grazing_packages() as $package) {
        if ($package['id'] === $id) {
            return $package;
        }
    }

    return null;
}

function get_grazing_addons(): array
{
    return [
        [
            'id' => 'floral-decor',
            'name' => 'Fresh Floral Table Accent',
            'price' => 1500,
            'description' => 'Seasonal white & cream blooms with eucalyptus woven along the grazing table.',
        ],
        [
            'id' => 'mini-sliders',
            'name' => 'Brioche Mini Sliders (24 pcs)',
            'price' => 1800,
            'description' => 'Tender beef or pulled chicken sliders with caramelized onions and herb aioli.',
        ],
        [
            'id' => 'sweet-dessert-corner',
            'name' => 'Petite Dessert Corner',
            'price' => 2200,
            'description' => 'Assorted macarons, chocolate-dipped strawberries, and mini cheesecakes.',
        ],
        [
            'id' => 'grazing-cups',
            'name' => 'Individual Grazing Cups (20 pcs)',
            'price' => 2400,
            'description' => 'Grab-and-go bamboo cups filled with cheese, salami, fruit, and crackers.',
        ],
    ];
}

function get_home_highlights(): array
{
    return [
        [
            'icon' => 'bi-sliders2',
            'title' => 'Customizable Menus',
            'description' => 'Tailor cheeses, cold cuts, pork-free options, and add-ons to fit your celebration.',
        ],
        [
            'icon' => 'bi-gem',
            'title' => 'Fresh & Quality Ingredients',
            'description' => 'Hand-picked seasonal fruits, imported cheeses, and freshly baked breads.',
        ],
        [
            'icon' => 'bi-heart',
            'title' => 'Perfect for Any Occasion',
            'description' => 'Styled for weddings, birthdays, corporate mixers, and intimate home gatherings.',
        ],
        [
            'icon' => 'bi-calendar2-check',
            'title' => 'Professional Service',
            'description' => 'On-time setup, thoughtful styling, and effortless coordination from inquiry to event day.',
        ],
    ];
}

function get_customer_testimonials(): array
{
    return [
        [
            'name' => 'Camille & Marco Santos',
            'event' => 'Garden Wedding Cocktail Hour · 70 Guests',
            'quote' => 'Our guests could not stop taking photos of the Grand Celebration Spread before grabbing a plate. Everything tasted as fresh as it looked!',
        ],
        [
            'name' => 'Trisha Reyes',
            'event' => 'Corporate Product Launch · 45 Guests',
            'quote' => 'Booking took five minutes and the team arrived early to style our office lounge. The mini sliders and grazing cups were a huge hit.',
        ],
        [
            'name' => 'Paolo Mendoza',
            'event' => '30th Birthday Dinner · 20 Guests',
            'quote' => 'The Intimate Bliss Table turned our living room into a boutique bistro. Super responsive and accommodating with our nut-free request.',
        ],
    ];
}
