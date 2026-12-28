<?php
/**
 * Backups: download (zip of the content stores and uploaded images when the zip extension exists, else a JSON
 * bundle of the content stores) and restore from such a file. A restore never trusts the file: only whitelisted
 * store names and image names are accepted, every store is type-checked against what the public templates and the
 * admin read, its rich text is re-sanitised, images are decoded and re-encoded, and no store is written until the
 * whole file has been validated. Names inside the archive are never used as paths.
 * The admin store (password hash, trusted-device secret), login counters and sessions are never backed up or restored.
 */
const BACKUP_FORMAT = 'katerinas-backup';
const BACKUP_STORES = ['rooms', 'pages', 'gallery', 'settings'];
const BACKUP_MAX_BYTES = 64 * 1024 * 1024;          // uploaded zip
const BACKUP_MAX_STORE_BYTES = 8 * 1024 * 1024;     // one store inside a zip
const BACKUP_MAX_JSON_BYTES = 16 * 1024 * 1024;     // uploaded JSON bundle (all stores, decoded in one go)
const BACKUP_MAX_ENTRIES = 5000;                    // zip entries
const BACKUP_MAX_UNPACKED = 256 * 1024 * 1024;      // total unpacked size of the entries we read
const BACKUP_IMAGE_RE = '[a-f0-9]{16}(?:\.jpg|(?:-t)?\.webp)'; // an upload, its WebP twin, its thumbnail

final class BackupException extends RuntimeException {}

/** Never in a backup: login counters, sessions, the setup code, the password hash, alerts, locks and temp files. */
function backup_skip(string $relative): bool
{
    return str_starts_with($relative, '_auth/') || str_starts_with($relative, '_sessions/') || str_starts_with($relative, '_history/admin/')
        || in_array($relative, ['SETUP-CODE.txt', 'admin.json', '_alerts.json'], true)
        || str_ends_with($relative, '.lock') || str_ends_with($relative, '.tmp');
}

/** A name from an uploaded file, safe to show in a message or keep in the session: valid UTF-8, at most 100 characters. */
function backup_shown_name(string $name): string
{
    return mb_substr(mb_scrub($name, 'UTF-8'), 0, 100);
}

/* ---------- download ---------- */

/** Content stores only (no images): the format used when the server has no zip extension. */
function backup_json(): string
{
    $bundle = ['format' => BACKUP_FORMAT, 'version' => 1, 'created' => date('c'),
        'note' => 'Χωρίς εικόνες (ο server δεν υποστηρίζει zip)', 'stores' => []];
    foreach (BACKUP_STORES as $name) {
        if (store_exists($name)) {
            $bundle['stores'][$name] = store_read($name);
        }
    }
    return json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

/**
 * Writes a zip of the content stores and uploaded images to $file. Only files that backup_zip_entry() reads back as
 * a store or an image are added (the same allowlist both ways), so the site's own zip always restores and stray
 * files, history versions and secrets never leave the server. Needs ZipArchive: callers check class_exists() first.
 */
function backup_zip_write(string $file): void
{
    $zip = new ZipArchive();
    if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create backup zip');
    }
    $files = array_merge(glob(DATA_DIR . '/*.json') ?: [], glob(DATA_DIR . '/uploads/*') ?: []);
    foreach ($files as $path) {
        $entry = 'data/' . str_replace('\\', '/', substr($path, strlen(DATA_DIR) + 1));
        $kind = backup_zip_entry($entry);
        if (!is_file($path) || !in_array($kind[0] ?? null, ['store', 'image'], true) || backup_skip(substr($entry, 5))) {
            continue;
        }
        $zip->addFile($path, $entry);
        if ($kind[0] === 'image') {
            $zip->setCompressionName($entry, ZipArchive::CM_STORE); // already compressed
        }
    }
    if (!$zip->close()) {
        throw new RuntimeException('Cannot write backup zip');
    }
}

/* ---------- restore: parsing and validation (no store writes) ---------- */

/**
 * What a zip entry name means: ['store', name], ['image', file name], ['ignore', null] (parts of older backups that
 * are not restored: history versions, .htaccess files, directory entries) or null (refused).
 */
function backup_zip_entry(string $name): ?array
{
    $stores = implode('|', BACKUP_STORES);
    if (preg_match('#^data/(' . $stores . ')\.json\z#', $name, $m)) {
        return ['store', $m[1]];
    }
    if (preg_match('#^data/uploads/(' . BACKUP_IMAGE_RE . ')\z#', $name, $m)) {
        return ['image', $m[1]];
    }
    if (preg_match('#^data/(?:\.htaccess|uploads/\.htaccess|_history/(?:' . $stores . ')/\d{8}-\d{6}-\d{6}\.json|(?:uploads/|_history/(?:(?:' . $stores . ')/)?)?)\z#', $name)) {
        return ['ignore', null];
    }
    return null;
}

/**
 * Any backup file: a zip (by its signature) or a JSON bundle.
 * @return array{stores: array, images: array<string,string>} images: file name => validated temp file in data/uploads
 */
function backup_parse_file(string $path, int $max = BACKUP_MAX_BYTES): array
{
    $size = @filesize($path);
    if ($size === false || $size === 0) {
        throw new BackupException('Το αρχείο είναι κενό ή δεν διαβάζεται.');
    }
    if ($size > $max) {
        throw new BackupException('Το αρχείο είναι πολύ μεγάλο (έως ' . image_size_label($max) . ').');
    }
    $head = (string) @file_get_contents($path, false, null, 0, 2);
    if ($head === 'PK') {
        if (!class_exists('ZipArchive')) {
            throw new BackupException('Ο server δεν υποστηρίζει αρχεία zip. Επαναφορά γίνεται μόνο από αντίγραφο .json.');
        }
        return backup_parse_zip($path);
    }
    $jsonMax = min($max, BACKUP_MAX_JSON_BYTES);
    if ($size > $jsonMax) {
        throw new BackupException('Το αρχείο .json είναι πολύ μεγάλο (έως ' . image_size_label($jsonMax) . '). Ένα αντίγραφο αυτού του ιστότοπου είναι πολύ μικρότερο: ελέγξτε ότι διαλέξατε το σωστό αρχείο.');
    }
    return backup_parse_json((string) file_get_contents($path), $jsonMax);
}

/** @return array{stores: array, images: array} */
function backup_parse_json(string $raw, int $max = BACKUP_MAX_JSON_BYTES): array
{
    if (strlen($raw) > $max) {
        throw new BackupException('Το αρχείο είναι πολύ μεγάλο (έως ' . image_size_label($max) . ').');
    }
    $raw = (string) preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    try {
        $b = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new BackupException('Το αρχείο δεν είναι αντίγραφο ασφαλείας (μη έγκυρο JSON).');
    }
    if (!is_array($b) || ($b['format'] ?? null) !== BACKUP_FORMAT || !is_array($b['stores'] ?? null)) {
        throw new BackupException('Το αρχείο δεν είναι αντίγραφο ασφαλείας αυτού του ιστότοπου.');
    }
    $stores = [];
    foreach ($b['stores'] as $name => $data) {
        $stores[(string) $name] = $data;
    }
    return ['stores' => backup_validate_stores($stores), 'images' => []];
}

/**
 * Needs ZipArchive. Images are re-encoded straight into temp files in data/uploads (never served: the uploads
 * .htaccess only allows exact image names), so memory stays flat; on any error they are deleted again.
 * @return array{stores: array, images: array<string,string>}
 */
function backup_parse_zip(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::RDONLY) !== true) {
        throw new BackupException('Το αρχείο zip είναι κατεστραμμένο ή δεν διαβάζεται.');
    }
    $images = [];
    try {
        if ($zip->numFiles > BACKUP_MAX_ENTRIES) {
            throw new BackupException('Το αρχείο zip περιέχει υπερβολικά πολλά αρχεία.');
        }
        $stores = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = is_array($stat) ? (string) $stat['name'] : '';
            $shown = backup_shown_name($name);
            $kind = backup_zip_entry($name);
            if ($kind === null) {
                throw new BackupException('Μη αναμενόμενο αρχείο μέσα στο αντίγραφο: «' . $shown . '». Η επαναφορά ακυρώθηκε.');
            }
            if ($kind[0] === 'ignore') {
                continue;
            }
            $limit = $kind[0] === 'store' ? BACKUP_MAX_STORE_BYTES : IMAGE_MAX_BYTES;
            if ((int) $stat['size'] > $limit || isset($stores[$kind[1]]) || isset($images[$kind[1]])) {
                throw new BackupException('Μη έγκυρο αρχείο μέσα στο αντίγραφο: «' . $shown . '».');
            }
            $bytes = $zip->getFromIndex($i, $limit + 1); // the declared size can lie: never read past the limit
            $total += is_string($bytes) ? strlen($bytes) : 0;
            if (!is_string($bytes) || strlen($bytes) > $limit || $total > BACKUP_MAX_UNPACKED) {
                throw new BackupException('Μη έγκυρο αρχείο μέσα στο αντίγραφο: «' . $shown . '».');
            }
            if ($kind[0] === 'store') {
                $data = store_decode($bytes);
                if ($data === null) {
                    throw new BackupException('Το αρχείο «' . $shown . '» του αντιγράφου δεν είναι έγκυρο JSON.');
                }
                $stores[$kind[1]] = $data;
                continue;
            }
            $encoded = backup_reencode_image($kind[1], $bytes);
            unset($bytes);
            if ($encoded !== null) {
                $images[$kind[1]] = backup_temp_image($kind[1], $encoded);
            }
        }
        // A .webp is only ever served next to its .jpg: drop one whose .jpg is neither in the backup nor on disk
        foreach (array_keys($images) as $file) {
            $jpg = substr($file, 0, 16) . '.jpg';
            if (str_ends_with($file, '.webp') && !isset($images[$jpg]) && !is_file(DATA_DIR . '/uploads/' . $jpg)) {
                @unlink($images[$file]);
                unset($images[$file]);
            }
        }
        $stores = backup_validate_stores($stores);
    } catch (Throwable $e) {
        backup_discard(['images' => $images]);
        throw $e;
    } finally {
        $zip->close();
    }
    return ['stores' => $stores, 'images' => $images];
}

function backup_temp_image(string $file, string $bytes): string
{
    $dir = DATA_DIR . '/uploads';
    store_ensure_dir($dir);
    $tmp = "$dir/$file." . bin2hex(random_bytes(4)) . '.restore.tmp';
    if (@file_put_contents($tmp, $bytes) !== strlen($bytes)) {
        @unlink($tmp);
        throw new StoreException("Cannot write $tmp");
    }
    return $tmp;
}

/** Deletes the temp images of a parsed backup that is not (or no longer) going to be applied. */
function backup_discard(array $parsed): void
{
    foreach ($parsed['images'] ?? [] as $tmp) {
        @unlink($tmp);
    }
}

/** Decodes an image from a backup with GD and returns freshly encoded bytes (null: WebP not supported here). */
function backup_reencode_image(string $file, string $bytes): ?string
{
    $bad = new BackupException("Η εικόνα «{$file}» του αντιγράφου δεν είναι έγκυρη.");
    $info = @getimagesizefromstring($bytes);
    $webp = str_ends_with($file, '.webp');
    if (!$info || $info[2] !== ($webp ? IMAGETYPE_WEBP : IMAGETYPE_JPEG)) {
        throw $bad;
    }
    if ($info[0] < 1 || $info[1] < 1 || $info[0] > IMAGE_MAX_SIDE * 2 || $info[1] > IMAGE_MAX_SIDE * 2
        || !image_ensure_memory($info[0], $info[1], !$webp)) {
        throw $bad;
    }
    if ($webp && (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp'))) {
        return null; // photo_ref() falls back to the JPEG
    }
    $im = @imagecreatefromstring($bytes);
    if (!$im) {
        throw $bad;
    }
    ob_start();
    $ok = $webp ? imagewebp($im, null, 80) : imagejpeg($im, null, 82);
    $out = (string) ob_get_clean();
    imagedestroy($im);
    if (!$ok || $out === '') {
        throw $bad;
    }
    return $out;
}

/** Every store must be known (never 'admin') and have the types the site reads; rich text is sanitised again. */
function backup_validate_stores(array $stores): array
{
    if (!$stores) {
        throw new BackupException('Το αντίγραφο δεν περιέχει κανένα περιεχόμενο.');
    }
    $out = [];
    foreach ($stores as $name => $data) {
        $name = (string) $name;
        if (!in_array($name, BACKUP_STORES, true)) {
            throw new BackupException('Το αντίγραφο περιέχει άγνωστη ενότητα «' . backup_shown_name($name) . '». Η επαναφορά ακυρώθηκε.');
        }
        $label = defined('ADMIN_STORE_LABELS') ? (ADMIN_STORE_LABELS[$name] ?? $name) : $name;
        $error = is_array($data) ? backup_store_error($name, $data) : 'δεν είναι λίστα ή αντικείμενο';
        if ($error !== null) {
            throw new BackupException("Μη έγκυρο περιεχόμενο στην ενότητα «{$label}»: {$error}. Η επαναφορά ακυρώθηκε.");
        }
        $out[$name] = backup_resanitize($data, $label);
    }
    return $out;
}

/* ---------- type checks: mirror what the public templates and the admin screens read ---------- */

function backup_is_map(mixed $v): bool
{
    return is_array($v) && ($v === [] || !array_is_list($v));
}

function backup_image_ok(mixed $v, bool $required): bool
{
    return is_string($v) && ($v === '' ? !$required : (bool) preg_match(IMAGE_REF_RE, $v));
}

/** Greek reason, or null when $v matches the schema-form field $f (lib/schema-form.php types). */
function backup_field_error(array $f, mixed $v, string $path): ?string
{
    $req = !empty($f['required']);
    $ok = match ($f['type']) {
        'text', 'textarea', 'rich' => is_string($v) && (!$req || trim($v) !== ''),
        // Same rule as the admin form (schema-form.php): printed as an href by the public templates
        'url' => is_string($v) && ($v === '' ? !$req : (bool) preg_match('#^https?://[^\s/?\#]+\S*\z#i', $v)),
        'number' => $v === null || is_int($v) || is_float($v),
        'checkbox' => is_bool($v),
        'image' => backup_image_ok($v, $req),
        'select' => is_string($v) && ($v === '' ? !$req : isset($f['options'][$v])),
        'object' => is_array($v) && backup_is_map($v),
        'group' => is_array($v) && array_is_list($v) && count($v) === (int) ($f['count'] ?? 0),
        'list', 'photos' => is_array($v) && array_is_list($v),
        default => false,
    };
    if (!$ok) {
        return "μη έγκυρη τιμή στο πεδίο «{$path}»";
    }
    return match ($f['type']) {
        'object' => backup_fields_error($f['fields'], $v, $path),
        'group', 'list', 'photos' => (function () use ($f, $v, $path) {
            foreach ($v as $i => $item) {
                $e = backup_fields_error(schema_row_fields($f), $item, "$path.$i");
                if ($e !== null) {
                    return $e;
                }
            }
            return null;
        })(),
        default => null,
    };
}

/** Every field of the schema must be present (the admin always stores all of them) with the right type. */
function backup_fields_error(array $fields, mixed $data, string $path): ?string
{
    if (!backup_is_map($data)) {
        return "μη έγκυρη τιμή στο πεδίο «{$path}»";
    }
    foreach ($fields as $f) {
        $p = $path === '' ? $f['key'] : "$path.{$f['key']}";
        if (!array_key_exists($f['key'], $data)) {
            return "λείπει το πεδίο «{$p}»";
        }
        $e = backup_field_error($f, $data[$f['key']], $p);
        if ($e !== null) {
            return $e;
        }
    }
    return null;
}

/** Greek reason, or null when $data has the types the site reads for store $name. */
function backup_store_error(string $name, array $data): ?string
{
    switch ($name) {
        case 'gallery':
            return backup_fields_error(gallery_fields(), $data, '');
        case 'rooms':
        case 'pages':
            $schemas = $name === 'pages' ? page_schemas() : array_fill_keys(ROOM_KEYS, ['fields' => room_fields()]);
            if (!backup_is_map($data) || array_diff_key($data, $schemas) || array_diff_key($schemas, $data)) {
                return 'αναμένονταν ακριβώς τα ' . implode(', ', array_keys($schemas));
            }
            foreach ($schemas as $key => $schema) {
                $e = backup_fields_error($schema['fields'], $data[$key], (string) $key);
                if ($e !== null) {
                    return $e;
                }
            }
            return null;
        case 'settings':
            $e = backup_fields_error(settings_fields(), $data, '');
            if ($e !== null) {
                return $e;
            }
            // the same value checks as the settings screen (email, phones, GA4, single-line text)
            $saved = $GLOBALS['formErrors'] ?? [];
            $GLOBALS['formErrors'] = [];
            settings_check($data);
            $errors = form_errors();
            $GLOBALS['formErrors'] = $saved;
            if ($errors !== []) {
                $path = backup_shown_name(preg_replace('/^s\./', '', (string) array_key_first($errors)));
                return "μη έγκυρη τιμή στο πεδίο «{$path}»: " . rtrim((string) reset($errors), '.');
            }
            return null;
    }
    return 'άγνωστη ενότητα';
}

/**
 * Rich-text fields ("html", "*_html") are printed unescaped on the site: run them through the whitelist again.
 * The key is checked first, so an "html" field holding an array or object is rejected, never recursed into.
 */
function backup_resanitize(array $data, string $label): array
{
    foreach ($data as $k => $v) {
        if (is_string($k) && preg_match('/(^|_)html\z/i', $k)) {
            if (!is_string($v)) {
                throw new BackupException("Μη έγκυρο περιεχόμενο στην ενότητα «{$label}»: το πεδίο «" . backup_shown_name($k) . '» δεν είναι κείμενο. Η επαναφορά ακυρώθηκε.');
            }
            $data[$k] = sanitize_html($v);
        } elseif (is_array($v)) {
            $data[$k] = backup_resanitize($v, $label);
        }
    }
    return $data;
}

/* ---------- restore: apply ---------- */

/**
 * Writes a validated backup: images first (temp files renamed into place; names that already exist are kept), then
 * every store that differs from the current one, through store_write() so the replaced state is kept in history
 * and the restore can be undone.
 * @return array{restored: list<string>, images: int}
 */
function backup_apply(array $parsed): array
{
    $n = 0;
    $dir = DATA_DIR . '/uploads';
    try {
        foreach ($parsed['images'] as $file => $tmp) {
            if (!preg_match('/^' . BACKUP_IMAGE_RE . '\z/', (string) $file) || is_file("$dir/$file")) {
                @unlink($tmp);
                continue;
            }
            if (!@rename($tmp, "$dir/$file")) {
                throw new StoreException("Cannot write upload $file");
            }
            $n++;
        }
    } finally {
        backup_discard($parsed); // whatever was not renamed
    }
    $restored = [];
    foreach (BACKUP_STORES as $name) {
        if (!array_key_exists($name, $parsed['stores'])) {
            continue;
        }
        $data = $parsed['stores'][$name];
        if (store_exists($name) && store_read($name) === $data) {
            continue;
        }
        try {
            store_write($name, $data);
        } catch (StoreException $e) {
            if (!$restored) {
                throw $e; // nothing changed yet: the generic "nothing was lost" message is true
            }
            error_log("backup: restore stopped at $name: " . $e->getMessage());
            $labels = array_map(fn ($s) => (defined('ADMIN_STORE_LABELS') ? ADMIN_STORE_LABELS[$s] ?? $s : $s), $restored);
            throw new BackupException('Η επαναφορά σταμάτησε στη μέση (πρόβλημα εγγραφής στον server). Επανήλθαν μόνο: '
                . implode(', ', $labels) . '. Μπορείτε να αναιρέσετε αυτή τη μερική επαναφορά από τις «Προηγούμενες εκδόσεις» παρακάτω, ή να δοκιμάσετε ξανά.', 0, $e);
        }
        $restored[] = $name;
    }
    return ['restored' => $restored, 'images' => $n];
}

/** The largest backup file this server accepts: our cap, or the PHP upload/post limits when they are lower. */
function backup_max_upload(): int
{
    $limits = [BACKUP_MAX_BYTES];
    foreach (['upload_max_filesize', 'post_max_size'] as $k) {
        $v = image_ini_bytes((string) ini_get($k));
        if ($v > 0) {
            $limits[] = $v;
        }
    }
    return min($limits);
}

/** Greek message for a failed upload of the backup file. */
function backup_upload_error(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Το αρχείο είναι πολύ μεγάλο για τον server.',
        UPLOAD_ERR_PARTIAL => 'Η αποστολή διακόπηκε. Δοκιμάστε ξανά.',
        UPLOAD_ERR_NO_FILE => 'Επιλέξτε το αρχείο του αντιγράφου.',
        default => 'Σφάλμα κατά την αποστολή του αρχείου.',
    };
}
