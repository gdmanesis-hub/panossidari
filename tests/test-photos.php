<?php
require_once __DIR__ . '/admin-lib.php';

function photo_png(int $w, int $h): string
{
    $f = tempnam(sys_get_temp_dir(), 'png');
    imagepng(imagecreatetruecolor($w, $h), $f);
    return $f;
}

test('photos: order and remove apply on save', function () {
    $g = seed_fixture()['gallery'];
    [$out, $errors] = submit_form(gallery_fields(), $g, function ($p) {
        $p['x']['items'][0]['__order'] = '99';
        $p['x']['items'][1]['__remove'] = '1';
        return $p;
    });
    assert_eq([], $errors);
    assert_eq(count($g['items']) - 1, count($out['items']));
    assert_eq($g['items'][0], end($out['items']));
    assert_eq($g['items'][2], $out['items'][0]);
});

test('photos: a room keeps at least one photo, a gallery may be empty', function () {
    $seed = seed_fixture();
    $removeAll = function (string $key) {
        return function ($p) use ($key) {
            foreach ($p['x'][$key] as &$row) { $row['__remove'] = '1'; }
            return $p;
        };
    };
    assert_true(isset(submit_form(room_fields(), $seed['rooms']['studio'], $removeAll('photos'))[1]['x.photos.new']));
    [$out, $errors] = submit_form(gallery_fields(), $seed['gallery'], $removeAll('items'));
    assert_eq([[], []], [$out['items'], $errors]);
});

test('photos: more files than allowed are refused before any is stored', function () {
    seed_fixture();
    $n = PHOTOS_MAX_NEW + 1;
    $_POST = [];
    $_FILES = ['upload__x__items__new' => ['name' => array_fill(0, $n, 'a.jpg'), 'tmp_name' => array_fill(0, $n, ''), 'error' => array_fill(0, $n, 0), 'size' => array_fill(0, $n, 1)]];
    assert_eq([], photos_read(gallery_fields()[0], 'x.items', []));
    assert_true(isset(form_errors()['x.items.new']));
    $_FILES = [];
    $GLOBALS['formErrors'] = [];
});

test('photos: after a rejected save the new rows are dropped, replaced ones get their stored photo back', function () {
    $stored = [['image' => 'rooms/a.webp', 'alt' => '']];
    $GLOBALS['__uploadedRefs'] = ['media/1111111111111111.jpg', 'media/2222222222222222.jpg'];
    $GLOBALS['__replacedImages'] = ['media/1111111111111111.jpg' => 'rooms/a.webp'];
    $data = ['items' => [['image' => 'media/1111111111111111.jpg', 'alt' => ''], ['image' => 'media/2222222222222222.jpg', 'alt' => '']]];
    assert_eq($stored, form_restore_replaced_images(photos_drop_discarded(gallery_fields(), $data))['items']);
    $GLOBALS['__uploadedRefs'] = $GLOBALS['__replacedImages'] = [];
});

test('photos: a wide upload gets an 800px thumbnail; delete and clean-up handle all three files', function () {
    $ref = image_store_file(photo_png(2000, 1000), 1000);
    $id = substr($ref, 6, 16);
    $files = fn () => array_map('basename', glob(DATA_DIR . "/uploads/$id*"));
    assert_eq(3, count($files()));
    assert_eq("media/$id-t.webp", photo_src($ref, true));
    assert_eq("media/$id.webp", photo_src($ref));
    assert_eq('width="800" height="400"', photo_size($ref, true));
    foreach (glob(DATA_DIR . "/uploads/$id*") as $f) { touch($f, time() - IMAGE_GC_MIN_AGE - 60); }
    store_write('gallery', ['items' => [['image' => $ref, 'alt' => '']]]);
    assert_eq(0, image_gc(), 'thumbnail of a used photo is kept');
    assert_eq(3, count($files()));
    image_delete_files($id);
    assert_eq([], $files());
});

test('photos: a small upload has no thumbnail and falls back to the full image', function () {
    $ref = image_store_file(photo_png(400, 300), 1000);
    assert_eq(str_replace('.jpg', '.webp', $ref), photo_src($ref, true));
});
