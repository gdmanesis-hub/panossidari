<?php
require_once __DIR__ . '/admin-lib.php';

test('backup: the JSON bundle restores what was changed, without the password', function () {
    $seed = seed_fixture();
    store_write('admin', ['password_hash' => 'SECRET']);
    $json = backup_json();
    assert_not_contains('SECRET', $json);
    store_write('rooms', ['studio' => ['name' => 'X'] + $seed['rooms']['studio']] + $seed['rooms']);
    assert_eq(['restored' => ['rooms'], 'images' => 0], backup_apply(backup_parse_json($json)));
    store_cache_clear();
    assert_eq($seed['rooms'], store_read('rooms'));
});

test('backup: altered bundles are refused and nothing is written', function () {
    $seed = seed_fixture();
    $good = json_decode(backup_json(), true);
    $bad = [
        'unknown store' => fn ($b) => ['stores' => ['admin' => ['password_hash' => 'x']]] + $b,
        'missing room' => function ($b) { unset($b['stores']['rooms']['studio']); return $b; },
        'path in image' => function ($b) { $b['stores']['gallery']['items'][0]['image'] = '../../x.jpg'; return $b; },
        'unknown icon' => function ($b) { $b['stores']['rooms']['studio']['amenities'][0]['icon'] = '" onclick="x'; return $b; },
        'bad email' => function ($b) { $b['stores']['settings']['contact']['email'] = 'x'; return $b; },
        'text instead of photos' => function ($b) { $b['stores']['rooms']['studio']['photos'] = 'x'; return $b; },
        'other format' => fn ($b) => ['format' => 'mnonline-backup'] + $b,
    ];
    foreach ($bad as $name => $change) {
        $caught = false;
        try {
            backup_parse_json(json_encode($change($good)));
        } catch (BackupException) {
            $caught = true;
        }
        assert_true($caught, $name);
    }
    store_cache_clear();
    assert_eq($seed['rooms'], store_read('rooms'));
});

test('backup: scripts in rich text are removed on restore', function () {
    seed_fixture();
    $b = json_decode(backup_json(), true);
    $b['stores']['pages']['home']['intro']['html'] = '<p>Hi<script>alert(1)</script></p>';
    assert_eq('<p>Hi</p>', backup_parse_json(json_encode($b))['stores']['pages']['home']['intro']['html']);
});

test('backup: zip entry names', function () {
    $id = '0123456789abcdef';
    assert_eq(['store', 'rooms'], backup_zip_entry('data/rooms.json'));
    foreach (["$id.jpg", "$id.webp", "$id-t.webp"] as $f) {
        assert_eq(['image', $f], backup_zip_entry("data/uploads/$f"));
    }
    foreach (['data/admin.json', "data/uploads/$id-t.jpg", "data/uploads/$id.php", '../data/rooms.json', 'data/uploads/../rooms.json'] as $f) {
        assert_eq(null, backup_zip_entry($f), $f);
    }
});
