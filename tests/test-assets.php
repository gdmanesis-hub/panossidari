<?php
require_once ROOT_DIR . '/includes/helpers.php';
test('assets: every font the CSS and the page head name exists', function () {
    $css = file_get_contents(ROOT_DIR . '/css/plugins.css') . file_get_contents(ROOT_DIR . '/css/style.css') . file_get_contents(ROOT_DIR . '/includes/head.php');
    preg_match_all('#fonts/[\w.-]+\.(?:woff2?|ttf)#', $css, $m);
    assert_true(count($m[0]) >= 5);
    foreach ($m[0] as $font) {
        assert_true(is_file(ROOT_DIR . "/$font"), $font);
    }
});

test('assets: every themify icon used by a page is in the trimmed set', function () {
    $css = file_get_contents(ROOT_DIR . '/css/plugins.css');
    $files = array_merge(glob(ROOT_DIR . '/*.php'), glob(ROOT_DIR . '/includes/*.php'), glob(ROOT_DIR . '/includes/parts/*.php'), [ROOT_DIR . '/js/custom.js']);
    foreach ($files as $f) {
        preg_match_all('/["\' ](ti-[a-z0-9-]+)/', (string) file_get_contents($f), $m);
        foreach ($m[1] as $icon) {
            assert_contains(".$icon:before", $css, basename($f));
        }
    }
});

test('assets: every page banner exists, has a phone-size version, and the CSS shows both', function () {
    $css = file_get_contents(ROOT_DIR . '/css/style.css');
    assert_contains('background-image: var(--banner);', $css);
    assert_contains('background-image: var(--banner-small);', $css);
    $n = 0;
    foreach (glob(ROOT_DIR . '/*.php') as $f) {
        if (preg_match("/heroImage = '([^']+)'/", (string) file_get_contents($f), $m) && basename($f) !== 'index.php') {
            $n++;
            assert_true(is_file(ROOT_DIR . "/$m[1]"), $m[1]);
            assert_eq('img/slider/small/' . basename($m[1]), banner_small($m[1]));
        }
    }
    assert_eq(5, $n);
});

test('photos: content saved with an old number name shows the renamed file, thumbnail included', function () {
    foreach (RENAMED_PHOTOS as $old => $new) {
        foreach (['jpg', 'webp'] as $ext) {
            assert_true(is_file(image_file("$old.$ext")), "$old.$ext");
            assert_eq("img/$new.$ext", photo_src("$old.$ext"));
        }
    }
    assert_eq('img/thumbs/studio-studio-kitchen-sidari-corfu.webp', photo_src('studio/6.webp', true));
    assert_eq('img/team/1.webp', photo_src('team/1.webp'));
});
