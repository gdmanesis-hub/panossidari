<?php
require_once __DIR__ . '/admin-lib.php';
require_once ROOT_DIR . '/includes/structured-data.php';
defined('SITE_NAME') || define('SITE_NAME', "Katerina's Apartments & Studios");

test('structured data: business, address, and every room with its price', function () {
    $s = seed_fixture();
    $d = schema_lodging($s['settings'], $s['rooms'], 'img/x.webp');
    assert_eq(['@type' => 'PostalAddress', 'streetAddress' => 'Melitsa', 'postalCode' => '490 81', 'addressLocality' => 'Sidari', 'addressRegion' => 'Corfu', 'addressCountry' => 'GR'], $d['address']);
    assert_eq(count($s['rooms']), count($d['makesOffer']));
    assert_eq('80', $d['makesOffer'][0]['priceSpecification']['price']);
    assert_eq(['@type' => 'QuantitativeValue', 'unitCode' => 'MTK', 'minValue' => 25, 'maxValue' => 30], $d['makesOffer'][0]['itemOffered']['floorSize']);
    assert_eq('€80 per night', $d['priceRange']);
});

test('structured data: a room page lists only its room; prices follow the admin', function () {
    $s = seed_fixture();
    $s['rooms']['studio']['price'] = 65.5;
    $d = schema_lodging($s['settings'], $s['rooms'], 'img/x.webp', 'studio');
    assert_eq(1, count($d['makesOffer']));
    assert_eq('65.5', $d['makesOffer'][0]['priceSpecification']['price']);
    assert_eq('€65.5-€80 per night', $d['priceRange']);
});

test('structured data: an address in another form stays whole, an empty size is left out', function () {
    $s = seed_fixture();
    assert_eq('Somewhere 5', schema_address('Somewhere 5', 'Greece')['streetAddress']);
    assert_true(!isset(schema_room('studio', ['size' => ''] + $s['rooms']['studio'])['floorSize']));
});

test('structured data: a text cannot close the script tag', function () {
    $s = seed_fixture();
    $s['rooms']['studio']['name'] = '</script><script>alert(1)</script>';
    $json = schema_json(schema_lodging($s['settings'], $s['rooms'], 'img/x.webp'));
    assert_true(!str_contains($json, '<'));
    assert_eq('</script><script>alert(1)</script>', json_decode($json, true)['makesOffer'][0]['itemOffered']['name']);
});
