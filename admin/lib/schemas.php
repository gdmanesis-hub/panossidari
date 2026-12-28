<?php
/** What the owner can edit: field schemas for rooms, page texts, gallery and settings (shapes match tools/seed/seed-content.php). */

/** Icons of the theme's font that make sense for services and amenities. */
const ICON_OPTIONS = [
    'ti-check' => '✓ Γενικό', 'flaticon-wifi' => 'Wifi', 'flaticon-bath' => 'Μπάνιο', 'flaticon-towel' => 'Πετσέτες / παντόφλες',
    'flaticon-bed' => 'Κρεβάτι', 'flaticon-kitchen' => 'Κουζίνα', 'flaticon-serving-dish' => 'Φαγητό', 'flaticon-breakfast' => 'Πρωινό',
    'flaticon-coffee-cup' => 'Καφές', 'flaticon-barbecue' => 'Μπάρμπεκιου', 'flaticon-swimming' => 'Κολύμπι / πισίνα',
    'flaticon-world' => 'Τοποθεσία / παραλία', 'flaticon-car' => 'Πάρκινγκ', 'flaticon-housekeeping' => 'Καθαριότητα',
    'flaticon-home' => 'Σπίτι', 'flaticon-shield' => 'Ασφάλεια', 'flaticon-clock-1' => 'Ώρες',
];

/** The rooms are fixed (each has its own page file); the owner edits their content. */
const ROOM_KEYS = ['studio', 'apt-ground', 'apt-floor'];

const SEO_PAGES = [
    'index' => 'Αρχική', 'about' => 'About', 'studio' => 'Studio Ground Floor', 'apt-ground' => 'Apartment Ground Floor',
    'apt-floor' => 'Apartment 1st Floor', 'gallery' => 'Gallery', 'contact' => 'Contact', 'booking' => 'Booking', 'dp' => 'Privacy Policy',
];

function sf(string $key, string $type, string $label, array $extra = []): array
{
    return ['key' => $key, 'type' => $type, 'label' => $label] + $extra;
}

function room_fields(): array
{
    $guests = [];
    for ($i = 1; $i <= 8; $i++) {
        $guests[(string) $i] = (string) $i;
    }
    return [
        sf('name', 'text', 'Όνομα', ['required' => true, 'max' => 80, 'help' => 'Εμφανίζεται στη σελίδα, στο μενού και στη φόρμα κράτησης.']),
        sf('price', 'number', 'Τιμή ανά διανυκτέρευση (€)', ['required' => true, 'min' => 1, 'max' => 999]),
        sf('guests', 'select', 'Μέγιστος αριθμός ατόμων', ['required' => true, 'options' => $guests, 'help' => 'Η φόρμα κράτησης δεν δέχεται περισσότερα άτομα.']),
        sf('size', 'text', 'Εμβαδόν', ['max' => 40, 'help' => 'π.χ. 25-30 ㎡']),
        sf('html', 'rich', 'Περιγραφή', ['required' => true]),
        sf('amenities', 'list', 'Παροχές', ['item_label' => 'Παροχή', 'fields' => [
            sf('icon', 'select', 'Εικονίδιο', ['required' => true, 'options' => ICON_OPTIONS]),
            sf('text', 'text', 'Κείμενο', ['required' => true, 'max' => 80]),
        ]]),
        sf('card_image', 'image', 'Φωτογραφία κάρτας (όρθια)', ['required' => true, 'help' => 'Εμφανίζεται στη λίστα «Rooms».']),
        sf('photos', 'photos', 'Φωτογραφίες σελίδας', ['required' => true, 'max' => 20]),
    ];
}

function gallery_fields(): array
{
    return [sf('items', 'photos', 'Φωτογραφίες', ['alt' => true])];
}

/** Tabs of the "Κείμενα" screen: key => label, public page that shows it, fields. */
function page_schemas(): array
{
    $heading = [sf('eyebrow', 'text', 'Μικρός τίτλος', ['max' => 80]), sf('title', 'text', 'Τίτλος', ['required' => true, 'max' => 120])];
    $intro = sf('intro', 'object', 'Ενότητα παρουσίασης', ['fields' => [
        ...$heading,
        sf('html', 'rich', 'Κείμενο', ['required' => true]),
        sf('image1', 'image', 'Φωτογραφία 1 (όρθια)'),
        sf('image2', 'image', 'Φωτογραφία 2 (όρθια)'),
    ]]);
    return [
        'home' => ['label' => 'Αρχική', 'view' => '/index.php', 'fields' => [
            sf('hero_eyebrow', 'text', 'Μικρός τίτλος στην κορυφή', ['max' => 80]),
            sf('hero_title', 'text', 'Κεντρικός τίτλος', ['required' => true, 'max' => 80]),
            $intro,
        ]],
        'about' => ['label' => 'About', 'view' => '/about.php', 'fields' => [
            sf('hero_eyebrow', 'text', 'Μικρός τίτλος στην κορυφή', ['max' => 80]),
            sf('hero_title', 'text', 'Κεντρικός τίτλος', ['required' => true, 'max' => 80]),
            $intro,
            sf('footer_text', 'textarea', 'Κείμενο στο υποσέλιδο όλων των σελίδων', ['max' => 600]),
        ]],
        'explore' => ['label' => 'Explore', 'view' => '/index.php#explore', 'fields' => [
            sf('items', 'list', 'Μέρη', ['item_label' => 'Μέρος', 'fields' => [
                sf('eyebrow', 'text', 'Μικρός τίτλος', ['max' => 40]),
                sf('title', 'text', 'Τίτλος', ['required' => true, 'max' => 80]),
                sf('text', 'textarea', 'Κείμενο', ['required' => true, 'max' => 600]),
                sf('image', 'image', 'Φωτογραφία (οριζόντια)', ['required' => true]),
                sf('image_alt', 'text', 'Περιγραφή φωτογραφίας στα αγγλικά', ['max' => 150]),
            ]]),
        ]],
        'services' => ['label' => 'Υπηρεσίες', 'view' => '/about.php', 'fields' => [
            sf('facilities', 'object', 'Facilities', ['fields' => [
                ...$heading,
                sf('items', 'list', 'Υπηρεσίες', ['item_label' => 'Υπηρεσία', 'fields' => [
                    sf('icon', 'select', 'Εικονίδιο', ['required' => true, 'options' => ICON_OPTIONS]),
                    sf('title', 'text', 'Τίτλος', ['required' => true, 'max' => 60]),
                    sf('text', 'textarea', 'Κείμενο', ['max' => 300]),
                ]]),
            ]]),
            sf('extras', 'object', 'Extra Services', ['fields' => [
                ...$heading,
                sf('html', 'rich', 'Κείμενο'),
                sf('cards', 'list', 'Κάρτες', ['item_label' => 'Κάρτα', 'fields' => [
                    sf('name', 'text', 'Τίτλος', ['required' => true, 'max' => 60]),
                    sf('amount', 'text', 'Τιμή ή ένδειξη', ['max' => 30, 'help' => 'π.χ. Fees, Included, 15€']),
                    sf('note', 'text', 'Μικρό κείμενο δίπλα', ['max' => 40]),
                    sf('image', 'image', 'Φωτογραφία (οριζόντια)', ['required' => true]),
                    sf('lines', 'textarea', 'Λίστα (μία γραμμή για κάθε σημείο)', ['max' => 500, 'rows' => 4]),
                ]]),
            ]]),
        ]],
        'reviews' => ['label' => 'Κριτικές', 'view' => '/about.php', 'fields' => [
            ...$heading,
            sf('items', 'list', 'Κριτικές', ['item_label' => 'Κριτική', 'fields' => [
                sf('text', 'textarea', 'Κείμενο', ['required' => true, 'max' => 800]),
                sf('name', 'text', 'Όνομα', ['required' => true, 'max' => 60]),
                sf('note', 'text', 'Κάτω από το όνομα', ['max' => 60]),
                sf('image', 'image', 'Φωτογραφία (τετράγωνη)'),
            ]]),
        ]],
    ];
}

function settings_fields(): array
{
    $seo = [];
    foreach (SEO_PAGES as $key => $label) {
        $seo[] = sf($key, 'object', $label, ['fields' => [
            sf('title', 'text', 'Τίτλος σελίδας', ['required' => true, 'max' => 120, 'counter' => '30,60']),
            sf('description', 'textarea', 'Περιγραφή για τη Google', ['max' => 300, 'counter' => '70,155']),
        ]]);
    }
    return [
        sf('contact', 'object', 'Στοιχεία επικοινωνίας', ['fields' => [
            sf('email', 'text', 'Email', ['required' => true, 'max' => 120, 'help' => 'Εδώ έρχονται τα μηνύματα και τα αιτήματα κράτησης.']),
            sf('phone', 'text', 'Τηλέφωνο (όπως εμφανίζεται)', ['required' => true, 'max' => 40]),
            sf('phone_intl', 'text', 'Τηλέφωνο για κλήση (διεθνής μορφή)', ['required' => true, 'max' => 40, 'help' => 'π.χ. +306979011943']),
            sf('address', 'text', 'Διεύθυνση', ['required' => true, 'max' => 120]),
            sf('country', 'text', 'Χώρα', ['required' => true, 'max' => 60]),
        ]]),
        sf('seo', 'object', 'Τίτλοι σελίδων (αγγλικά)', ['fields' => $seo]),
        sf('ga4_id', 'text', 'Google Analytics (GA4 ID)', ['max' => 30, 'help' => 'π.χ. G-AB12CD34EF. Κενό = χωρίς στατιστικά. Πριν το συμπληρώσετε, η πολιτική απορρήτου πρέπει να αναφέρει το Google Analytics.']),
    ];
}
