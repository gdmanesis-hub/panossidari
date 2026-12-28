<?php
require_once ROOT_DIR . '/includes/store.php';

test('store: write then read round-trips, pretty UTF-8 JSON on disk', function () {
    store_write('pages', ['home' => ['title' => 'Καλημέρα']]);
    store_cache_clear();
    assert_eq(['home' => ['title' => 'Καλημέρα']], store_read('pages'));
    $raw = file_get_contents(DATA_DIR . '/pages.json');
    assert_contains('"Καλημέρα"', $raw, 'unescaped unicode');
    assert_contains("\n", $raw, 'pretty printed');
});

test('store: missing file reads as empty array', function () {
    assert_eq([], store_read('gallery'));
    assert_true(!store_exists('gallery'));
});

test('store: unknown name is rejected', function () {
    assert_throws(StoreException::class, fn () => store_read('../config'));
    assert_throws(StoreException::class, fn () => store_write('nope', []));
});

test('store: each write snapshots the previous version', function () {
    store_write('rooms', ['v' => 1]);
    store_write('rooms', ['v' => 2]);
    $h = store_history('rooms');
    assert_eq(1, count($h));
    $old = json_decode(file_get_contents(DATA_DIR . '/_history/rooms/' . $h[0]['id'] . '.json'), true);
    assert_eq(['v' => 1], $old);
});

test('store: history is pruned to 20, newest first', function () {
    for ($i = 1; $i <= 25; $i++) {
        store_write('settings', ['v' => $i]);
    }
    $h = store_history('settings');
    assert_eq(STORE_HISTORY_KEEP, count($h));
    $newest = json_decode(file_get_contents(DATA_DIR . '/_history/settings/' . $h[0]['id'] . '.json'), true);
    assert_eq(['v' => 24], $newest, 'newest history entry is the version before the current one');
});

test('store: corrupt file falls back to newest valid history and raises an alert', function () {
    store_write('settings', ['a' => 1]);
    store_write('settings', ['a' => 2]);
    file_put_contents(DATA_DIR . '/settings.json', '{not json');
    store_cache_clear();
    assert_eq(['a' => 1], store_read('settings'));
    $alerts = store_alerts();
    assert_eq('settings', $alerts[0]['name'] ?? null);
});

test('store: restore brings back an old version and snapshots the current one first', function () {
    store_write('pages', ['v' => 'old']);
    store_write('pages', ['v' => 'new']);
    $id = store_history('pages')[0]['id'];
    store_restore('pages', $id);
    store_cache_clear();
    assert_eq(['v' => 'old'], store_read('pages'));
    $ids = array_column(store_history('pages'), 'id');
    $latest = json_decode(file_get_contents(DATA_DIR . '/_history/pages/' . $ids[0] . '.json'), true);
    assert_eq(['v' => 'new'], $latest, 'pre-restore state was snapshotted');
});

test('store: restore rejects bad ids', function () {
    assert_throws(StoreException::class, fn () => store_restore('pages', '../../config'));
    assert_throws(StoreException::class, fn () => store_restore('pages', '20990101-000000-000000'));
});

test('store: failed write leaves the old file intact', function () {
    store_write('gallery', [['id' => 'a']]);
    mkdir(DATA_DIR . '/gallery.json.tmp'); // a directory where the temp file must go => write fails
    assert_throws(StoreException::class, fn () => store_write('gallery', [['id' => 'b']]));
    rmdir(DATA_DIR . '/gallery.json.tmp');
    store_cache_clear();
    assert_eq([['id' => 'a']], store_read('gallery'));
});
