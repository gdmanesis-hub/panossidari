<?php
/** Uploaded images: validate, re-encode with GD (never keep the original), store in data/uploads. */
const IMAGE_MAX_BYTES = 8 * 1024 * 1024;
const IMAGE_MAX_SIDE = 1600;
const IMAGE_THUMB_WIDTH = 800; // <id>-t.webp, written only for wider images
const IMAGE_MAX_PIXELS = 40_000_000; // decompression-bomb guard
/** A stored image ref: an upload (media/<16 hex>.jpg) or a file under img/ (no dots or traversal in the path). */
const IMAGE_REF_RE = '#^(media/[a-f0-9]{16}\.jpg|[a-z0-9_-]+(/[a-z0-9_-]+)*\.(jpe?g|png|webp))\z#';

final class ImageException extends RuntimeException {}

/** php.ini shorthand ("10M", "512k", "1G", "-1") to bytes. */
function image_ini_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '') {
        return 0;
    }
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) {
        'g' => $n * 1024 ** 3,
        'm' => $n * 1024 ** 2,
        'k' => $n * 1024,
        default => $n,
    };
}

/** The effective upload limit: our 8 MB cap, or the server's upload_max_filesize when that is smaller. */
function image_max_bytes(?string $uploadMax = null): int
{
    $ini = image_ini_bytes($uploadMax ?? (string) ini_get('upload_max_filesize'));
    return $ini > 0 ? min(IMAGE_MAX_BYTES, $ini) : IMAGE_MAX_BYTES;
}

/** "8 MB", "1.5 MB" */
function image_size_label(int $bytes): string
{
    $mb = $bytes / 1048576;
    return ($mb == (int) $mb ? (int) $mb : round($mb, 1)) . ' MB';
}

function image_too_big_message(): string
{
    return 'Η εικόνα είναι πολύ μεγάλη (έως ' . image_size_label(image_max_bytes()) . ').';
}

/**
 * Bytes GD needs to decode and resample an image (truecolor ~5 bytes/pixel incl. the copy) plus headroom.
 * JPEGs may be EXIF-rotated, and imagerotate() holds the source and the rotated copy at once: ~9 bytes/pixel.
 */
function image_memory_needed(int $w, int $h, bool $jpeg = false): int
{
    return $w * $h * ($jpeg ? 9 : 5) + 32 * 1024 * 1024;
}

/** True when decoding fits in memory_limit, raising the limit (up to 1 GB) when it is too low. */
function image_ensure_memory(int $w, int $h, bool $jpeg = false): bool
{
    $limit = image_ini_bytes((string) ini_get('memory_limit'));
    if ($limit < 0) {
        return true;
    }
    $need = image_memory_needed($w, $h, $jpeg) + memory_get_usage(true);
    if ($need <= $limit) {
        return true;
    }
    if ($need > 1024 ** 3) {
        return false;
    }
    @ini_set('memory_limit', (string) $need);
    $now = image_ini_bytes((string) ini_get('memory_limit'));
    return $now < 0 || $now >= $need;
}

/** EXIF Orientation (1-8) as GD operations: rotate counter-clockwise by 'rotate' degrees, then flip. */
function image_orientation_ops(int $o): array
{
    return match ($o) {
        2 => ['rotate' => 0, 'flip' => IMG_FLIP_HORIZONTAL],
        3 => ['rotate' => 180, 'flip' => null],
        4 => ['rotate' => 0, 'flip' => IMG_FLIP_VERTICAL],
        5 => ['rotate' => 270, 'flip' => IMG_FLIP_HORIZONTAL],
        6 => ['rotate' => 270, 'flip' => null],
        7 => ['rotate' => 90, 'flip' => IMG_FLIP_HORIZONTAL],
        8 => ['rotate' => 90, 'flip' => null],
        default => ['rotate' => 0, 'flip' => null],
    };
}

/** Refs created during this request, so a failed save can delete them (form_discard_uploads()). */
$GLOBALS['__uploadedRefs'] = [];

function image_upload_error(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => image_too_big_message(),
        UPLOAD_ERR_PARTIAL => 'Η αποστολή διακόπηκε. Δοκιμάστε ξανά.',
        UPLOAD_ERR_NO_FILE => 'Δεν επιλέχθηκε αρχείο.',
        default => 'Σφάλμα κατά την αποστολή του αρχείου.',
    };
}

/** @param array{error:int,tmp_name:string,size:int} $file one entry of $_FILES */
function image_store_upload(array $file): string
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        throw new ImageException(image_upload_error($err));
    }
    if (!is_uploaded_file((string) $file['tmp_name'])) {
        throw new ImageException('Μη έγκυρο αρχείο.');
    }
    $ref = image_store_file((string) $file['tmp_name'], (int) $file['size']);
    $GLOBALS['__uploadedRefs'][] = $ref;
    return $ref;
}

function image_store_file(string $path, int $size): string
{
    if ($size > image_max_bytes()) {
        throw new ImageException(image_too_big_message());
    }
    $info = @getimagesize($path);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new ImageException('Επιτρέπονται μόνο εικόνες JPG, PNG ή WebP.');
    }
    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > IMAGE_MAX_PIXELS) {
        throw new ImageException('Η ανάλυση της εικόνας δεν υποστηρίζεται.');
    }
    if (!image_ensure_memory($w, $h, $info[2] === IMAGETYPE_JPEG)) {
        throw new ImageException('Η εικόνα είναι πολύ μεγάλη σε ανάλυση. Μικρύνετε τη και δοκιμάστε ξανά.');
    }
    if ($info[2] === IMAGETYPE_WEBP && !function_exists('imagecreatefromwebp')) {
        throw new ImageException('Ο server δεν υποστηρίζει εικόνες WebP. Χρησιμοποιήστε JPG ή PNG.');
    }
    $src = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => @imagecreatefromwebp($path),
    };
    if (!$src) {
        throw new ImageException('Η εικόνα δεν μπορεί να διαβαστεί.');
    }
    // Phone photos are stored rotated + an EXIF flag; re-encoding drops the flag, so bake the rotation in first
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $ops = image_orientation_ops((int) ($exif['Orientation'] ?? 1));
        if ($ops['rotate']) {
            $rot = imagerotate($src, $ops['rotate'], 0);
            if ($rot) {
                imagedestroy($src); // free the unrotated copy before resampling
                $src = $rot;
            }
        }
        if ($ops['flip'] !== null) {
            imageflip($src, $ops['flip']);
        }
        $w = imagesx($src);
        $h = imagesy($src);
    }
    $k = min(1, IMAGE_MAX_SIDE / max($w, $h));
    $nw = max(1, (int) round($w * $k));
    $nh = max(1, (int) round($h * $k));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // flatten transparency onto white
    imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $dir = DATA_DIR . '/uploads';
    store_ensure_dir($dir);
    $name = bin2hex(random_bytes(8));
    // Without WebP output support only the JPEG is written; photo_ref() checks is_file() for the .webp
    $webpOk = !function_exists('imagewebp') || imagewebp($out, "$dir/$name.webp", 80);
    if (!imagejpeg($out, "$dir/$name.jpg", 82) || !$webpOk) {
        image_delete_files($name);
        throw new ImageException('Η εικόνα δεν μπόρεσε να αποθηκευτεί.');
    }
    if ($nw > IMAGE_THUMB_WIDTH && function_exists('imagewebp')) {
        $thumb = imagescale($out, IMAGE_THUMB_WIDTH, -1, IMG_BICUBIC);
        if (!$thumb || !imagewebp($thumb, "$dir/$name-t.webp", 80)) {
            @unlink("$dir/$name-t.webp"); // the pages fall back to the full image
        }
    }
    return "media/$name.jpg";
}

/** Deletes an upload with its WebP twin and thumbnail; $id = its 16 hex characters. */
function image_delete_files(string $id): void
{
    foreach (['.jpg', '.webp', '-t.webp'] as $end) {
        @unlink(DATA_DIR . "/uploads/$id$end");
    }
}

/** Every media/ ref mentioned in current data files OR history (so restoring a version never breaks images). */
function image_refs_in_use(): array
{
    $refs = [];
    $files = array_merge(glob(DATA_DIR . '/*.json') ?: [], glob(DATA_DIR . '/_history/*/*.json') ?: []);
    foreach ($files as $f) {
        preg_match_all('#media/[a-f0-9]{16}\.jpg#', (string) @file_get_contents($f), $m);
        foreach ($m[0] as $r) {
            $refs[$r] = true;
        }
    }
    return $refs;
}

const IMAGE_GC_MIN_AGE = 7200; // an upload this recent may belong to a save still in progress in another tab
const IMAGE_GC_TMP_AGE = 3600; // backup-restore temp files older than this are leftovers of a failed request

/**
 * Deletes uploads that no data file or history version refers to (only ones older than IMAGE_GC_MIN_AGE), orphan
 * .webp twins and thumbnails whose .jpg is gone, and stale *.restore.tmp files; returns how many images were removed.
 */
function image_gc(): int
{
    $used = image_refs_in_use();
    $dir = DATA_DIR . '/uploads/';
    $old = fn (string $f, int $age): bool => (int) @filemtime($f) < time() - $age;
    $n = 0;
    foreach (glob($dir . '*.jpg') ?: [] as $jpg) {
        if (!isset($used['media/' . basename($jpg)]) && $old($jpg, IMAGE_GC_MIN_AGE)) {
            image_delete_files(basename($jpg, '.jpg'));
            $n++;
        }
    }
    foreach (glob($dir . '*.webp') ?: [] as $webp) {
        if (!is_file($dir . substr(basename($webp), 0, 16) . '.jpg') && $old($webp, IMAGE_GC_MIN_AGE) && @unlink($webp)) {
            $n++;
        }
    }
    foreach (glob($dir . '*.restore.tmp') ?: [] as $tmp) {
        if ($old($tmp, IMAGE_GC_TMP_AGE)) {
            @unlink($tmp);
        }
    }
    return $n;
}
