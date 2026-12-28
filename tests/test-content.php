<?php
require_once __DIR__ . '/admin-lib.php';

/** store name => [fields, data] for every form the admin shows. */
function all_forms(array $seed): array
{
    $forms = ['gallery' => [gallery_fields(), $seed['gallery']], 'settings' => [settings_fields(), $seed['settings']]];
    foreach (ROOM_KEYS as $k) {
        $forms["rooms.$k"] = [room_fields(), $seed['rooms'][$k]];
    }
    foreach (page_schemas() as $k => $s) {
        $forms["pages.$k"] = [$s['fields'], $seed['pages'][$k]];
    }
    return $forms;
}

test('content: an unchanged save of any form gives back exactly the stored data', function () {
    foreach (all_forms(seed_fixture()) as $name => [$fields, $data]) {
        [$out, $errors] = submit_form($fields, $data);
        assert_eq([], $errors, $name);
        assert_eq($data, $out, $name);
    }
});

test('content: the seed matches the schemas (nothing missing, right types)', function () {
    foreach (seed_fixture() as $store => $data) {
        assert_eq(null, backup_store_error($store, $data), $store);
    }
});

test('content: every seed image exists', function () {
    $seed = seed_fixture();
    array_walk_recursive($seed, function ($v, $k) {
        if (in_array($k, ['image', 'image1', 'image2', 'card_image'], true) && $v !== '') {
            assert_true(is_file(image_file($v)) && preg_match(IMAGE_REF_RE, $v) === 1, "missing or invalid: $v");
        }
    });
});

test('content: every icon option exists in the theme fonts', function () {
    $css = file_get_contents(ROOT_DIR . '/css/plugins.css') . file_get_contents(ROOT_DIR . '/css/style.css');
    foreach (array_keys(ICON_OPTIONS) as $icon) {
        assert_true((bool) preg_match('/\.' . preg_quote($icon, '/') . '::?before/', $css), $icon);
    }
});

test('content: a room price keeps decimals, and rejects text, zero and more than 999', function () {
    $room = seed_fixture()['rooms']['studio'];
    $price = fn (string $v) => submit_form(room_fields(), $room, function ($p) use ($v) { $p['x']['price'] = $v; return $p; });
    assert_eq('85.5', price_text($price('85,50')[0]['price']));
    foreach (['abc', '0', '-5', '1000', ''] as $bad) {
        assert_true(isset($price($bad)[1]['x.price']), "'$bad' rejected");
    }
});

test('content: a tampered select value and a missing room name are errors', function () {
    $room = seed_fixture()['rooms']['studio'];
    [, $errors] = submit_form(room_fields(), $room, function ($p) { $p['x']['guests'] = '99'; $p['x']['name'] = ''; return $p; });
    assert_eq(['x.name', 'x.guests'], array_keys($errors));
});

test('content: a cut-short POST changes nothing', function () {
    $room = seed_fixture()['rooms']['studio'];
    [$out, $errors] = submit_form(room_fields(), $room, function ($p) { unset($p[SCHEMA_END_FIELD]); $p['x']['name'] = 'X'; return $p; });
    assert_eq($room, $out);
    assert_true(isset($errors[SCHEMA_END_FIELD]));
});

test('content: a form opened before another save is refused, so no row is lost', function () {
    $g = seed_fixture()['gallery'];
    [$out, $errors] = submit_form(gallery_fields(), $g, function ($p) { $p[SCHEMA_END_FIELD] = schema_fingerprint(['items' => []]); return $p; });
    assert_eq($g, $out);
    assert_true(isset($errors[SCHEMA_END_FIELD]));
});

test('content: store_save replaces one part, keeps the order, and skips an unchanged save', function () {
    $rooms = seed_fixture()['rooms'];
    assert_true(!store_save('rooms', $rooms['apt-ground'], 'apt-ground'));
    assert_true(store_save('rooms', ['name' => 'New'] + $rooms['apt-ground'], 'apt-ground'));
    store_cache_clear();
    assert_eq(ROOM_KEYS, array_keys(store_read('rooms')));
    assert_eq('New', store_read('rooms')['apt-ground']['name']);
    assert_eq($rooms['studio'], store_read('rooms')['studio']);
});

test('content: price and guest texts', function () {
    assert_eq(['80', '85.5', '1 Person', '1-4 Persons'], [price_text(80), price_text(85.5), persons_text(1), persons_text(4)]);
});
