<?php
/**
 * The content the site was built with: written to data/ on the first request, and rendered from memory when data/
 * cannot be written. After that the owner's edits in data/ are what the site shows; changing this file changes nothing.
 */
$amenities = [
    ['icon' => 'flaticon-wifi', 'text' => 'Free Wifi'],
    ['icon' => 'flaticon-bath', 'text' => 'Bath amenities'],
    ['icon' => 'flaticon-towel', 'text' => 'Slippers'],
];

$rooms = [
    'studio' => [
        'name' => 'Studio Ground Floor',
        'price' => 80,
        'guests' => '2',
        'size' => '25-30 ㎡',
        'html' => <<<'HTML'
<p>Katerina's Apartment 2 is a ground floor studio for two people, only a 2 minute walk from Apotripiti beach. The bedroom and the kitchen share one bright room, with a double bed, an open wardrobe, a desk with a mirror and glass doors that lead to the balcony.</p>
<p>The kitchen has a fridge, a hob, a microwave, a toaster, a kettle and a dining table, so you can make breakfast or a simple dinner at home. The studio also has air conditioning, a flat-screen TV, a private bathroom and free WiFi. Bed linen and towels are included.</p>
<p>Canal d'Amour is 500m away and the centre of Sidari, with its restaurants, bars and shops, is 1km away. The studio is a good choice for a couple.</p>
HTML,
        'amenities' => $amenities,
        'card_image' => 'rooms/katerinas-studio-sidari-canaldamour.webp',
        'photos' => [
            ['image' => 'studio/studio-for-rent-sidari-corfu.webp'],
            ['image' => 'studio/studios-vacations-beach-canal-damour--sidari.webp'],
            ['image' => 'studio/studio-double-bed-and-kitchen-sidari.webp'],
            ['image' => 'studio/studio-open-plan-room-sidari-corfu.webp'],
            ['image' => 'studio/studio-double-bed-sidari-corfu.webp'],
            ['image' => 'studio/studio-kitchen-sidari-corfu.webp'],
            ['image' => 'studio/studio-bed-and-desk-sidari-corfu.webp'],
        ],
    ],
    'apt-ground' => [
        'name' => 'Apartment Ground Floor',
        'price' => 80,
        'guests' => '4',
        'size' => '25-30 ㎡',
        'html' => <<<'HTML'
<p>Katerina's Apartment 3 is a ground floor apartment for up to four people, only a 2 minute walk from Apotripiti beach. It has a separate bedroom with a double bed, and a living room with a corner sofa that turns into a second bed.</p>
<p>The fully equipped kitchen is open to the living room. It has a full-size fridge, a cooker with an oven, a washing machine and a dining table for four, which makes the apartment practical for families and longer stays. The living room and the bedroom both have air conditioning.</p>
<p>There is also a spacious balcony, a desk, a flat-screen TV, a private bathroom with a shower and free WiFi. Bed linen and towels are included. Canal d'Amour is 500m away and the centre of Sidari is 1km away.</p>
HTML,
        'amenities' => $amenities,
        'card_image' => 'rooms/apartment-sidari-corfu.webp',
        'photos' => [
            ['image' => 'apt-ground/apartment-for-rent-sidari-corfu.webp'],
            ['image' => 'apt-ground/apartment-for-holidays-canal-damour-sidari-corfu.webp'],
            ['image' => 'apt-ground/ground-floor-apartment-bedroom-wardrobe-sidari.webp'],
            ['image' => 'apt-ground/ground-floor-apartment-bathroom-sidari.webp'],
            ['image' => 'apt-ground/ground-floor-apartment-living-room-sidari.webp'],
            ['image' => 'apt-ground/ground-floor-apartment-living-room-tv-sidari.webp'],
            ['image' => 'apt-ground/ground-floor-apartment-sofa-and-kitchen-sidari.webp'],
            ['image' => 'apt-ground/ground-floor-apartment-kitchen-sidari.webp'],
        ],
    ],
    'apt-floor' => [
        'name' => 'Apartment 1st Floor',
        'price' => 80,
        'guests' => '4',
        'size' => '25-30 ㎡',
        'html' => <<<'HTML'
<p>This first floor apartment is on two levels, joined by a wooden staircase, and sleeps up to four people. Upstairs, under the wooden beams of the roof, is a spacious attic bedroom with a double bed, a small dressing table and space for clothes and luggage.</p>
<p>Downstairs is the living room, with a wooden ceiling, a flat-screen TV and a corner sofa that turns into a second bed. Next to it are the kitchen, with a fridge, a microwave and a dining table, and the private bathroom with a shower. The balcony is private too, with a table and two chairs.</p>
<p>Apotripiti beach is a 2 minute walk away, Canal d'Amour 500m and the centre of Sidari 1km. Free WiFi, bed linen and towels are included. Please note that the bedroom is reached only by the stairs.</p>
HTML,
        'amenities' => $amenities,
        'card_image' => 'rooms/katerinas-apartment-sidari-corfu.webp',
        'photos' => [
            ['image' => 'apt-floor/first-floor-apartment-attic-double-bed-sidari.webp'],
            ['image' => 'apt-floor/two-floors-apartment-sidari-corfu.webp'],
            ['image' => 'apt-floor/two-levels-apartment-for-holidays-in-sidari-canal-damour-luxury.webp'],
            ['image' => 'apt-floor/first-floor-apartment-corner-sofa-sidari.webp'],
            ['image' => 'apt-floor/first-floor-apartment-living-room-and-kitchen-sidari.webp'],
            ['image' => 'apt-floor/first-floor-apartment-kitchen-sidari.webp'],
            ['image' => 'apt-floor/first-floor-apartment-attic-bedroom-sidari.webp'],
            ['image' => 'apt-floor/first-floor-apartment-attic-bed-and-desk-sidari.webp'],
            ['image' => 'apt-floor/first-floor-apartment-bathroom-sidari.webp'],
        ],
    ],
];

$pages = [
    'home' => [
        'hero_eyebrow' => "Welcome to Katerina's Apartments",
        'hero_title' => "Katerina's Apartments",
        'intro' => [
            'eyebrow' => "KATERINA'S APARTMENTS",
            'title' => 'Enjoy a Luxury Experience',
            'html' => <<<'HTML'
<p>Katerina's Apartments is a small apartment block that consists of 6 apartments.
Apartments 1, 2 and 3 are on the ground floor and apartments 4, 5 and 6 are on the 1st floor.
Apartment 6 is on the first floor and it has two levels.</p>
<p>On the first level there is the living room(corner sofa, tv), the kitchen, a kitchen table with four chairs, the bathroom and the balcony. The corner sofa can be easily transformed into a comfortable double bed (the couch also has an extra mattress pad that gives you an extra comfort level).</p>
<p>The wooden staircase leads to the second level which is a spacious attic with a double bed, a small dressing table with a mirror and a chair and space to put clothes and luggage.
Apartment 6 has its own private balcony that has a table and two chairs.</p>
<p>Just 500m from Canal' d' amour and 1km from Sidari, the touristic centre, you can enjoy a convenient location as well as a peaceful getaway.</p>
HTML,
            'image1' => 'rooms/katerinas-apartment-sidari-corfu.webp',
            'image2' => 'rooms/canaldamour-sidari-apartments-studios.webp',
        ],
    ],
    'about' => [
        'hero_eyebrow' => "Katerina's Apts & Studios",
        'hero_title' => 'About Us',
        'intro' => [
            'eyebrow' => "KATERINA'S APTS & STUDIOS",
            'title' => 'Enjoy a Luxury Experience',
            'html' => <<<'HTML'
<p>Only 2 minute walk from Apotripiti beach, Katerina's Apartments combine great location and relaxation.</p>
<p>Just 500m from Canal' d' amour and 1km from Sidari, the touristic centre, you can enjoy a convenient location as well as a peaceful getaway.</p>
<p>Katerina's Apartments is a small apartment block that consists of 6 apartments.
Apartments 1, 2 and 3 are on the ground floor and apartments 4, 5 and 6 are on the 1st floor.
Apartment 6 is on the first floor and it has two levels.</p>
<p>On the first level there is the living room(corner sofa, tv), the kitchen, a kitchen table with four chairs, the bathroom and the balcony. The corner sofa can be easily transformed into a comfortable double bed (the couch also has an extra mattress pad that gives you an extra comfort level).</p>
<p>The wooden staircase leads to the second level which is a spacious attic with a double bed, a small dressing table with a mirror and a chair and space to put clothes and luggage.
Apartment 6 has its own private balcony that has a table and two chairs.</p>
HTML,
            'image1' => 'rooms/canaldamour-sidari-apartments-studios.webp',
            'image2' => 'rooms/katerinas-apartment-sidari-corfu.webp',
        ],
        'footer_text' => "Katerina's Apartments is a small apartment block that consists of 6 apartments.\nApartments 1, 2 and 3 are on the ground floor and apartments 4, 5 and 6 are on the 1st floor. Apartment 6 is on the first floor and it has two levels.",
    ],
    'explore' => ['items' => [
        [
            'eyebrow' => 'Discover', 'title' => "Canal D'Amour",
            'text' => 'A narrow sea channel between sandstone cliffs, and the best known swimming spot in Sidari. It is about 500m from the apartments.',
            'image' => 'sights/canal-damour-sidari-katerinas-apartment.webp', 'image_alt' => "Canal d'Amour",
        ],
        [
            'eyebrow' => 'Experiences', 'title' => 'Cape Drastis',
            'text' => 'The north-western tip of Corfu, with white cliffs and small islets just offshore. The view from above is one of the most photographed on the island.',
            'image' => 'sights/cape-drastis-corf-sidari-katerina-studio.webp', 'image_alt' => 'Cape Drastis',
        ],
        [
            'eyebrow' => 'Explore', 'title' => 'Apotripiti Beach',
            'text' => 'A quiet beach below the cliffs, only a two minute walk from the apartments.',
            'image' => 'sights/apotripiti-beach-sidari-corfu-apartments.webp', 'image_alt' => 'Apotripiti beach',
        ],
        [
            'eyebrow' => 'Experiences', 'title' => 'Sidari',
            'text' => 'The lively centre of the area, with a long sandy beach, restaurants, bars and shops, about 1km from the apartments.',
            'image' => 'sights/siari-nightlife-corfu-apartments-studios-for-rent.webp', 'image_alt' => 'Sidari',
        ],
    ]],
    'services' => [
        'facilities' => ['eyebrow' => 'Our Services', 'title' => 'Facilities', 'items' => [
            ['icon' => 'flaticon-world', 'title' => 'Near the beach', 'text' => "500m from Canal D'Amour beach"],
            ['icon' => 'flaticon-car', 'title' => 'Parking Space', 'text' => 'Free parking area'],
            ['icon' => 'flaticon-bed', 'title' => 'Housekeeping', 'text' => '3 times per week, with fresh towels and bed linen'],
            ['icon' => 'flaticon-kitchen', 'title' => 'Fully equipped kitchen', 'text' => 'The open-plan kitchen opens from the living room and it is equipped with all necessary tools and appliances for cooking.'],
            ['icon' => 'flaticon-wifi', 'title' => 'Free Wifi', 'text' => 'Free Wifi access in all areas'],
            ['icon' => 'flaticon-serving-dish', 'title' => 'Self-catering', 'text' => 'Every apartment has its own kitchen, so you can cook and eat when you like.'],
        ]],
        'extras' => [
            'eyebrow' => 'Best Prices',
            'title' => 'Extra Services',
            'html' => <<<'HTML'
<p>Every room has a desk, a flat-screen TV, a private bathroom, bed linen and towels. Free WiFi is available to all guests, while some rooms will provide you with a patio.</p>
<p>Cleaning maid service 3 times per Week ( towels change &amp; bed linen 3 times per week ).</p>
<p>All apartments and suites are self-catering units, feature a fully equipped kitchen including cutlery and kitchen utensils.</p>
HTML,
            'cards' => [
                [
                    'name' => 'Extra Maid Services', 'amount' => 'Fees', 'note' => '/ for customers',
                    'image' => 'double-bed-apartment-sidari-corfu.webp',
                    'lines' => "12:00 - 15:00\n15€ towels change & bed linen\n10€/extra bed",
                ],
                [
                    'name' => 'Self-Catering', 'amount' => 'Included', 'note' => '/ every stay',
                    'image' => 'luxury-apartment-sidari-corfu.webp',
                    'lines' => "Fully equipped kitchen\nCutlery and utensils\nCook and eat when you like",
                ],
            ],
        ],
    ],
    'reviews' => ['eyebrow' => 'Testimonials', 'title' => 'What our guests say', 'items' => [
        [
            'text' => 'Very nice , modern accommodation with everything you need. I felt very comfortable and would book it again and again, great hosts and a very tasty family-run restaurant',
            'name' => 'Ludger', 'note' => 'Guest review', 'image' => 'team/1.webp',
        ],
        [
            'text' => 'Great property. Great location. Great hosts. Amazing food in Katrina’s restaurant',
            'name' => 'Peter', 'note' => 'Guest review', 'image' => 'team/2.webp',
        ],
        [
            'text' => 'We had such a fantastic time. Lovely, clean apartment just a stone throw from the beach in a wonderful town. Lovely hosts xx',
            'name' => 'Marili', 'note' => 'Guest review', 'image' => 'team/3.webp',
        ],
    ]],
];

$gallery = ['items' => [
        ['image' => 'apt-floor/first-floor-apartment-attic-double-bed-sidari.webp', 'alt' => 'Attic bedroom with a double bed under wooden beams, first floor apartment'],
        ['image' => 'apt-ground/apartment-for-rent-sidari-corfu.webp', 'alt' => 'Bedroom of the ground floor apartment, with a double bed, desk and round mirror'],
        ['image' => 'studio/studio-for-rent-sidari-corfu.webp', 'alt' => 'Ground floor studio with a double bed and glass doors to the balcony'],
        ['image' => 'sights/cape-drastis-corf-sidari-katerina-studio.webp', 'alt' => 'White cliffs and small islets at Cape Drastis, north-west Corfu'],
        ['image' => 'sights/apotripiti-beach-sidari-corfu-apartments.webp', 'alt' => 'Apotripiti beach in Sidari, with sand, shallow water and cliffs'],
        ['image' => 'rooms/apartment-sidari-corfu.webp', 'alt' => 'Bedroom of the ground floor apartment, with open wardrobe and air conditioning'],
        ['image' => 'rooms/canaldamour-sidari-apartments-studios.webp', 'alt' => 'Aerial view of a long rocky islet off the coast of Sidari'],
        ['image' => 'rooms/katerinas-apartment-sidari-corfu.webp', 'alt' => 'Double bed with fresh towels in the attic of the first floor apartment'],
        ['image' => 'apt-floor/two-floors-apartment-sidari-corfu.webp', 'alt' => 'Living room with corner sofa, TV and wooden staircase, first floor apartment'],
        ['image' => 'apt-ground/ground-floor-apartment-living-room-sidari.webp', 'alt' => 'Living room of the ground floor apartment, with corner sofa, armchair and TV'],
        ['image' => 'studio/studio-kitchen-sidari-corfu.webp', 'alt' => 'Studio kitchen with fridge, hob, microwave and dining table'],
        ['image' => 'studio/studio-for-rent-sidari-corfu.webp', 'alt' => 'Double bed in the ground floor studio, with fresh towels and bedside lamps'],
        ['image' => 'slider/canal-d-amour-corfu-apts.webp', 'alt' => 'Aerial view of the cliffs and turquoise water of Canal d\'Amour, Sidari'],
        ['image' => 'slider/studios-apts-in-sidari-corfu.webp', 'alt' => 'Katerina\'s Apartments in Sidari, a two-storey building with balconies'],
        ['image' => 'slider/cape-drastis-apartments-studio-sidari.webp', 'alt' => 'Studio with a double bed, desk, TV and air conditioning'],
        ['image' => 'slider/katerinas-apt-sidari-corfu.webp', 'alt' => 'Ground floor apartment bedroom with a double bed and light curtains'],
]];

$settings = [
    'contact' => [
        'email' => 'info@katerinaaptssidari.com',
        'phone' => '+30 6979 011 943',
        'phone_intl' => '+306979011943',
        'address' => 'Melitsa, 490 81 Sidari, Corfu',
        'country' => 'Greece',
    ],
    'seo' => [
        'index' => [
            'title' => 'Katerina\'s Apartments & Studios - Sidari, Corfu',
            'description' => 'Self-catering apartments and a studio in Sidari, Corfu, 500m from Canal d\'Amour and a short walk from Apotripiti beach. Free WiFi and parking.',
        ],
        'about' => [
            'title' => 'About - Katerina\'s Apartments & Studios, Sidari, Corfu',
            'description' => 'A small block of six self-catering apartments in Sidari, north Corfu, 500m from Canal d\'Amour and 1km from the centre of Sidari.',
        ],
        'studio' => [
            'title' => 'Studio Ground Floor - Katerina\'s Apartments, Sidari',
            'description' => 'Ground floor studio for two in Sidari, Corfu, with kitchen and balcony, a two minute walk from Apotripiti beach.',
        ],
        'apt-ground' => [
            'title' => 'Apartment Ground Floor - Katerina\'s Apartments, Sidari',
            'description' => 'Ground floor apartment in Sidari, Corfu, with a bedroom, a sofa bed in the living room, a fully equipped kitchen and a spacious balcony.',
        ],
        'apt-floor' => [
            'title' => 'Apartment 1st Floor - Katerina\'s Apartments, Sidari',
            'description' => 'First floor apartment on two levels in Sidari, Corfu, with an attic bedroom, living room, kitchen and a private balcony.',
        ],
        'gallery' => [
            'title' => 'Gallery - Katerina\'s Apartments & Studios, Sidari, Corfu',
            'description' => 'Photos of Katerina\'s Apartments & Studios in Sidari, Corfu, and of the nearby Canal d\'Amour, Cape Drastis and Apotripiti beach.',
        ],
        'contact' => [
            'title' => 'Contact - Katerina\'s Apartments, Sidari, Corfu',
            'description' => 'Contact Katerina\'s Apartments & Studios in Sidari, Corfu, with any question about your stay. Phone, email and map.',
        ],
        'booking' => [
            'title' => 'Book Your Stay - Katerina\'s Apartments, Sidari, Corfu',
            'description' => 'Send a booking request for a studio or apartment at Katerina\'s Apartments in Sidari, Corfu. We check availability and reply to you.',
        ],
        'dp' => [
            'title' => 'Privacy Policy - Katerina\'s Apartments & Studios',
            'description' => 'How Katerina\'s Apartments & Studios handles personal data on this website.',
        ],
    ],
    'ga4_id' => '',
];

// Texts are stored exactly as the admin form reads them back (LF line breaks, sanitised rich text), so an unchanged
// save changes nothing. Git on Windows may have checked this file out with CRLF.
$clean = function (array $data) use (&$clean): array {
    foreach ($data as $k => $v) {
        if (is_string($v)) {
            $v = str_replace("\r\n", "\n", $v);
        }
        $data[$k] = is_array($v) ? $clean($v) : ($k === 'html' ? sanitize_html($v) : $v);
    }
    return $data;
};
return ['rooms' => $clean($rooms), 'pages' => $clean($pages), 'gallery' => $gallery, 'settings' => $settings];
