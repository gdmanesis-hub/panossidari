<?php
/**
 * schema.org data for search engines, built from the same content the pages show. Only facts that are on the pages.
 * Included by head.php. Once the domain is known, url/image can become absolute addresses.
 */
const GEO_LOCATION = ['latitude' => 39.7942, 'longitude' => 19.6960]; // the pin of the map on contact.php

/** "Melitsa, 490 81 Sidari, Corfu" → its parts; an address written another way stays whole. */
function schema_address(string $address, string $country): array
{
    $out = ['@type' => 'PostalAddress'];
    if (preg_match('/^(.+?),\s*(\d{3} ?\d{2})\s+([^,]+),\s*([^,]+)$/u', $address, $m)) {
        $out += ['streetAddress' => $m[1], 'postalCode' => $m[2], 'addressLocality' => $m[3], 'addressRegion' => $m[4]];
    } else {
        $out['streetAddress'] = $address;
    }
    return $out + ['addressCountry' => $country === 'Greece' ? 'GR' : $country];
}

/** One room as schema.org Apartment. */
function schema_room(string $key, array $room): array
{
    $out = [
        '@type' => 'Apartment',
        'name' => $room['name'],
        'url' => url("$key.php"),
        'description' => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('</p>', ' ', $room['html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
        'image' => array_map(fn ($p) => url(photo_src($p['image'])), $room['photos']),
        'occupancy' => ['@type' => 'QuantitativeValue', 'maxValue' => (int) $room['guests']],
        'petsAllowed' => false,
        'amenityFeature' => array_map(fn ($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a['text'], 'value' => true], $room['amenities']),
    ];
    if (preg_match('/^\s*(\d+)(?:\s*[-–]\s*(\d+))?/u', $room['size'], $m)) {
        $out['floorSize'] = ['@type' => 'QuantitativeValue', 'unitCode' => 'MTK']
            + (isset($m[2]) ? ['minValue' => (int) $m[1], 'maxValue' => (int) $m[2]] : ['value' => (int) $m[1]]);
    }
    return $out;
}

/** The whole block. $only: list just this room (its own page), else all of them. */
function schema_lodging(array $settings, array $rooms, string $image, ?string $only = null): array
{
    $c = $settings['contact'];
    $prices = array_map(fn ($r) => (float) $r['price'], array_values($rooms));
    $low = price_text(min($prices));
    $high = price_text(max($prices));
    $offers = [];
    foreach ($only !== null ? [$only => $rooms[$only]] : $rooms as $key => $room) {
        $offers[] = [
            '@type' => 'Offer',
            'url' => url("booking.php?room=$key"),
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => price_text($room['price']), 'priceCurrency' => 'EUR', 'unitCode' => 'DAY'],
            'itemOffered' => schema_room($key, $room),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'LodgingBusiness',
        'name' => SITE_NAME,
        'description' => $settings['seo']['index']['description'],
        'url' => url('/'),
        'image' => url($image),
        'telephone' => $c['phone_intl'],
        'address' => schema_address($c['address'], $c['country']),
        'geo' => ['@type' => 'GeoCoordinates'] + GEO_LOCATION,
        'priceRange' => ($low === $high ? "€$low" : "€$low-€$high") . ' per night',
        'checkinTime' => '15:00',
        'checkoutTime' => '11:00',
        'petsAllowed' => false,
        'makesOffer' => $offers,
    ];
}

/** Safe inside <script>: "<", ">" and "&" are escaped, so no text can close the tag. */
function schema_json(array $data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}
