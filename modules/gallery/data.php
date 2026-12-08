<?php
/**
 * Sample gallery items for the Gallery preview and full Gallery page.
 */

function get_gallery_items(): array
{
    return [
        [
            'id' => 'gal-1',
            'title' => 'Golden Hour Garden Wedding Graze',
            'category' => 'Weddings',
            'guests' => '80 guests',
            'caption' => '2.6m Grand Celebration Spread styled with eucalyptus, cream roses, and tiered acacia risers.',
            'image' => ASSETS_URL . '/images/778972730_122184408254857549_8574675546209530012_n.jpg',
        ],
        [
            'id' => 'gal-2',
            'title' => 'Intimate Condo Birthday Spread',
            'category' => 'Birthdays',
            'guests' => '20 guests',
            'caption' => 'Cozy Intimate Bliss Table featuring Brie, grapes, sourdough slices, and wildflower honey.',
            'image' => ASSETS_URL . '/images/784351570_122184498842857549_8262113574241140221_n.jpg',
        ],
        [
            'id' => 'gal-3',
            'title' => 'BGC Studio Brand Launch',
            'category' => 'Corporate',
            'guests' => '50 guests',
            'caption' => 'Clean buffet-style grazing table paired with individual bamboo grazing cups.',
            'image' => ASSETS_URL . '/images/784617522_122184495818857549_3010024431426571628_n.jpg',
        ],
        [
            'id' => 'gal-4',
            'title' => 'Rustic Barn Debut Cocktail Table',
            'category' => 'Weddings',
            'guests' => '65 guests',
            'caption' => 'Abundant cheese & charcuterie centerpiece with petite macarons and chocolate strawberries.',
            'image' => ASSETS_URL . '/images/785080722_122184498818857549_540331355982003667_n.jpg',
        ],
        [
            'id' => 'gal-5',
            'title' => 'Sunday Bridal Shower Brunch',
            'category' => 'Intimate',
            'guests' => '25 guests',
            'caption' => 'Fresh berries, mini croissants, whipped herb dip, and delicate floral accents.',
            'image' => ASSETS_URL . '/images/786898999_122184498866857549_3169844674580341687_n.jpg',
        ],
        [
            'id' => 'gal-6',
            'title' => 'Executive Year-End Mixer',
            'category' => 'Corporate',
            'guests' => '55 guests',
            'caption' => 'Savory sliders, pinwheels, artisanal cheeses, and crisp crackers for effortless mingling.',
            'image' => ASSETS_URL . '/images/756745457_122180912120857549_345895924846754257_n.jpg',
        ],
    ];
}
