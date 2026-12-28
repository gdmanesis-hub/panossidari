<?php
require_once ROOT_DIR . '/includes/store.php';
require_once ROOT_DIR . '/admin/lib/images.php';

function make_png(int $w, int $h): string
{
    $f = tempnam(sys_get_temp_dir(), 'png');
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 200, 30, 40));
    imagepng($im, $f);
    return $f;
}

test('images: large PNG becomes a ≤1600px JPEG + WebP pair under media/', function () {
    $ref = image_store_file(make_png(2400, 1200), 1000);
    assert_eq(1, preg_match('#^media/[a-f0-9]{16}\.jpg$#', $ref));
    $jpg = DATA_DIR . '/uploads/' . substr($ref, 6);
    assert_true(is_file($jpg));
    assert_true(is_file(substr($jpg, 0, -4) . '.webp'));
    [$w, $h, $type] = getimagesize($jpg);
    assert_eq([1600, 800, IMAGETYPE_JPEG], [$w, $h, $type]);
});

test('images: non-images and oversize files are rejected', function () {
    $txt = tempnam(sys_get_temp_dir(), 'txt');
    file_put_contents($txt, '<?php echo 1;');
    assert_throws(ImageException::class, fn () => image_store_file($txt, 20));
    assert_throws(ImageException::class, fn () => image_store_file(make_png(10, 10), IMAGE_MAX_BYTES + 1));
});

test('images: clean-up keeps referenced files, deletes orphans', function () {
    $used = image_store_file(make_png(50, 50), 100);
    $orphan = image_store_file(make_png(50, 50), 100);
    store_write('gallery', ['items' => [['image' => $used]]]);
    $old = time() - IMAGE_GC_MIN_AGE - 60;
    foreach (glob(DATA_DIR . '/uploads/*') as $f) touch($f, $old);
    assert_eq(1, image_gc());
    assert_true(is_file(DATA_DIR . '/uploads/' . substr($used, 6)));
    assert_true(!is_file(DATA_DIR . '/uploads/' . substr($orphan, 6)));
});

test('images: ini sizes are parsed and the limit is the smaller of ini and 8 MB', function () {
    assert_eq(10 * 1024 * 1024, image_ini_bytes('10M'));
    assert_eq(2048, image_ini_bytes('2k'));
    assert_eq(1024 ** 3, image_ini_bytes('1G'));
    assert_eq(-1, image_ini_bytes('-1'));
    assert_eq(2 * 1024 * 1024, image_max_bytes('2M'));
    assert_eq(IMAGE_MAX_BYTES, image_max_bytes('20M'));
    assert_eq(IMAGE_MAX_BYTES, image_max_bytes('0'));
});

test('images: memory guard needs w*h*5 (w*h*9 for JPEGs, EXIF rotation holds two copies) + 32 MB and refuses absurd sizes', function () {
    assert_eq(1000 * 1000 * 5 + 32 * 1024 * 1024, image_memory_needed(1000, 1000));
    assert_eq(1000 * 1000 * 9 + 32 * 1024 * 1024, image_memory_needed(1000, 1000, true));
    assert_true(image_ensure_memory(100, 100));
    assert_true(!image_ensure_memory(20000, 20000));
});

test('images: EXIF orientation maps to GD operations', function () {
    assert_eq(['rotate' => 0, 'flip' => null], image_orientation_ops(1));
    assert_eq(['rotate' => 0, 'flip' => IMG_FLIP_HORIZONTAL], image_orientation_ops(2));
    assert_eq(['rotate' => 180, 'flip' => null], image_orientation_ops(3));
    assert_eq(['rotate' => 0, 'flip' => IMG_FLIP_VERTICAL], image_orientation_ops(4));
    assert_eq(['rotate' => 270, 'flip' => IMG_FLIP_HORIZONTAL], image_orientation_ops(5));
    assert_eq(['rotate' => 270, 'flip' => null], image_orientation_ops(6));
    assert_eq(['rotate' => 90, 'flip' => IMG_FLIP_HORIZONTAL], image_orientation_ops(7));
    assert_eq(['rotate' => 90, 'flip' => null], image_orientation_ops(8));
    assert_eq(['rotate' => 0, 'flip' => null], image_orientation_ops(99));
});

test('images: a JPEG with EXIF orientation 6 is stored upright (dimensions swapped)', function () {
    if (!function_exists('exif_read_data')) {
        return;
    }
    $plain = tempnam(sys_get_temp_dir(), 'jpg');
    $im = imagecreatetruecolor(300, 100);
    imagejpeg($im, $plain);
    $bytes = (string) file_get_contents($plain);
    $tiff = "II\x2A\x00\x08\x00\x00\x00" . "\x01\x00" . "\x12\x01\x03\x00\x01\x00\x00\x00\x06\x00\x00\x00" . "\x00\x00\x00\x00";
    $app1 = "Exif\x00\x00" . $tiff;
    $oriented = substr($bytes, 0, 2) . "\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($bytes, 2);
    $f = tempnam(sys_get_temp_dir(), 'jpg');
    file_put_contents($f, $oriented);
    assert_eq(6, exif_read_data($f)['Orientation'] ?? null, 'fixture is oriented');
    $ref = image_store_file($f, strlen($oriented));
    [$w, $h] = getimagesize(DATA_DIR . '/uploads/' . substr($ref, 6));
    assert_eq([100, 300], [$w, $h]);
});

test('images: size labels for help texts and messages', function () {
    assert_eq('8 MB', image_size_label(8 * 1048576));
    assert_eq('1.5 MB', image_size_label(1572864));
    assert_eq('64 MB', image_size_label(image_ini_bytes('64M')));
    assert_contains(image_size_label(image_max_bytes()), image_too_big_message());
});

test('images: clean-up spares recent uploads (a save in progress) and collects orphan .webp and stale restore temp files', function () {
    $recent = image_store_file(make_png(50, 50), 100);   // unreferenced but just uploaded: another tab may be saving it
    $old = image_store_file(make_png(50, 50), 100);
    $dir = DATA_DIR . '/uploads/';
    $long = time() - IMAGE_GC_MIN_AGE - 60;
    touch($dir . substr($old, 6), $long);
    touch($dir . substr($old, 6, 16) . '.webp', $long);
    file_put_contents($dir . 'aaaaaaaaaaaaaaaa.webp', 'x');                      // orphan twin, old
    touch($dir . 'aaaaaaaaaaaaaaaa.webp', $long);
    file_put_contents($dir . 'bbbbbbbbbbbbbbbb.webp', 'x');                      // orphan twin, recent
    file_put_contents($dir . 'cccccccccccccccc.jpg.1a2b3c4d.restore.tmp', 'x'); // stale restore temp
    touch($dir . 'cccccccccccccccc.jpg.1a2b3c4d.restore.tmp', time() - 3700);
    file_put_contents($dir . 'dddddddddddddddd.jpg.1a2b3c4d.restore.tmp', 'x'); // restore in progress
    image_gc();
    assert_true(is_file($dir . substr($recent, 6)), 'recent upload kept');
    assert_true(!is_file($dir . substr($old, 6)) && !is_file($dir . substr($old, 6, 16) . '.webp'), 'old orphan and its twin deleted');
    assert_true(!is_file($dir . 'aaaaaaaaaaaaaaaa.webp'), 'old orphan .webp deleted');
    assert_true(is_file($dir . 'bbbbbbbbbbbbbbbb.webp'), 'recent .webp kept');
    assert_true(!is_file($dir . 'cccccccccccccccc.jpg.1a2b3c4d.restore.tmp'), 'stale restore temp deleted');
    assert_true(is_file($dir . 'dddddddddddddddd.jpg.1a2b3c4d.restore.tmp'), 'fresh restore temp kept');
});
