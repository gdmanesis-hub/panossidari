<?php
/**
 * JSON content store: the ONLY code that reads or writes data/*.json.
 * - write: lock, snapshot previous version to data/_history/<name>/, write temp file, rename (atomic)
 * - read: per-request cache; a missing/corrupt file falls back to the newest valid history version
 * The admin store (password hash, secrets) keeps NO history: a missing or corrupt admin.json means first-run setup,
 * so deleting it is the password reset, and an old password can never come back from a version.
 */
if (!defined('DATA_DIR')) {
    define('DATA_DIR', ROOT_DIR . '/data');
}

const STORE_NAMES = ['rooms', 'pages', 'gallery', 'settings', 'admin'];
const STORE_HISTORY_KEEP = 20;
const STORE_NO_HISTORY = ['admin'];

final class StoreException extends RuntimeException {}

function store_path(string $name): string
{
    if (!in_array($name, STORE_NAMES, true)) {
        throw new StoreException("Unknown store: $name");
    }
    return DATA_DIR . '/' . $name . '.json';
}

function store_exists(string $name): bool
{
    return is_file(store_path($name));
}

/** True when data/ exists (or can be created) and PHP can write to it. */
function store_writable(): bool
{
    return is_dir(DATA_DIR) ? is_writable(DATA_DIR) : is_writable(dirname(DATA_DIR));
}

function store_ensure_dir(string $dir): void
{
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new StoreException("Cannot create $dir");
    }
}

function &store_cache(): array
{
    static $cache = [];
    return $cache;
}

function store_cache_clear(): void
{
    $cache = &store_cache();
    $cache = [];
}

function store_decode(string $json): ?array
{
    try {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return null;
    }
    return is_array($data) ? $data : null;
}

function store_read(string $name): array
{
    $cache = &store_cache();
    if (array_key_exists($name, $cache)) {
        return $cache[$name];
    }
    $file = store_path($name);
    $data = is_file($file) ? store_decode((string) @file_get_contents($file)) : null;
    if ($data === null && !in_array($name, STORE_NO_HISTORY, true)) {
        $fallback = store_newest_valid_history($name);
        if ($fallback !== null) {
            $data = $fallback;
            store_alert($name, is_file($file)
                ? 'Το αρχείο ήταν κατεστραμμένο· εμφανίζεται η τελευταία έγκυρη έκδοση.'
                : 'Το αρχείο έλειπε· εμφανίζεται η τελευταία έγκυρη έκδοση.');
            error_log("store: $name.json missing or corrupt, served newest valid history version");
        }
    }
    return $cache[$name] = $data ?? [];
}

function store_write(string $name, array $data): void
{
    $file = store_path($name);
    store_ensure_dir(DATA_DIR);
    $lock = @fopen(DATA_DIR . '/' . $name . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new StoreException("Cannot lock $name");
    }
    try {
        try {
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new StoreException("Cannot encode $name: " . $e->getMessage(), 0, $e);
        }
        $history = !in_array($name, STORE_NO_HISTORY, true);
        if ($history && is_file($file)) {
            store_snapshot($name, $file);
        }
        $tmp = $file . '.tmp';
        // Secrets (admin.json) are readable by the site's own user only, from the moment the file exists
        $mask = $history ? null : umask(0077);
        $bytes = @file_put_contents($tmp, $json);
        if ($mask !== null) {
            umask($mask);
        }
        if ($bytes !== strlen($json)) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
            throw new StoreException("Cannot write $name");
        }
        $renamed = false;
        for ($try = 0; $try < 5 && !$renamed; $try++) {
            if ($try > 0) {
                usleep(20000); // Windows: rename over a file another request has open can fail transiently
            }
            $renamed = @rename($tmp, $file);
        }
        if (!$renamed) {
            @unlink($tmp);
            throw new StoreException("Cannot replace $name");
        }
        $history ? store_prune($name) : store_drop_history($name);
        $cache = &store_cache();
        $cache[$name] = $data;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function store_history_dir(string $name): string
{
    store_path($name); // validates the name
    return DATA_DIR . '/_history/' . $name;
}

/** Sortable, collision-safe version id: YYYYMMDD-HHMMSS-microseconds */
function store_new_history_id(): string
{
    [$usec, $sec] = explode(' ', microtime());
    return gmdate('Ymd-His', (int) $sec) . '-' . sprintf('%06d', min(999999, (int) floor((float) $usec * 1_000_000)));
}

function store_snapshot(string $name, string $file): void
{
    $dir = store_history_dir($name);
    store_ensure_dir($dir);
    $id = store_new_history_id();
    while (is_file("$dir/$id.json")) {
        usleep(1);
        $id = store_new_history_id();
    }
    if (!@copy($file, "$dir/$id.json")) {
        throw new StoreException("Cannot snapshot $name");
    }
}

function store_prune(string $name): void
{
    $files = glob(store_history_dir($name) . '/*.json') ?: [];
    rsort($files);
    foreach (array_slice($files, STORE_HISTORY_KEEP) as $old) {
        @unlink($old);
    }
}

/** Deletes every history version of $name (left behind by older code for the admin store). */
function store_drop_history(string $name): void
{
    $dir = store_history_dir($name);
    if (!is_dir($dir)) {
        return;
    }
    foreach (glob($dir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($dir);
}

/** [{id, saved_at (unix), bytes}] newest first */
function store_history(string $name): array
{
    $files = glob(store_history_dir($name) . '/*.json') ?: [];
    rsort($files);
    return array_map(fn ($f) => ['id' => basename($f, '.json'), 'saved_at' => filemtime($f), 'bytes' => filesize($f)], $files);
}

function store_newest_valid_history(string $name): ?array
{
    foreach (store_history($name) as $h) {
        $data = store_decode((string) @file_get_contents(store_history_dir($name) . '/' . $h['id'] . '.json'));
        if ($data !== null) {
            return $data;
        }
    }
    return null;
}

function store_restore(string $name, string $id): void
{
    if (!preg_match('/^\d{8}-\d{6}-\d{6}$/', $id)) {
        throw new StoreException('Invalid version id');
    }
    $file = store_history_dir($name) . '/' . $id . '.json';
    $data = is_file($file) ? store_decode((string) file_get_contents($file)) : null;
    if ($data === null) {
        throw new StoreException('Version not found or unreadable');
    }
    store_write($name, $data); // snapshots the current state first
}

/* ---------- alerts shown on the admin dashboard (best effort, never throws) ---------- */

function store_alert(string $name, string $message): void
{
    $file = DATA_DIR . '/_alerts.json';
    $alerts = is_file($file) ? (store_decode((string) @file_get_contents($file)) ?? []) : [];
    foreach ($alerts as $a) {
        if (($a['name'] ?? '') === $name) {
            return; // already reported
        }
    }
    $alerts[] = ['name' => $name, 'message' => $message, 'at' => date('c')];
    @file_put_contents($file, json_encode($alerts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function store_alerts(): array
{
    $file = DATA_DIR . '/_alerts.json';
    return is_file($file) ? (store_decode((string) @file_get_contents($file)) ?? []) : [];
}

function store_alerts_clear(): void
{
    @unlink(DATA_DIR . '/_alerts.json');
}
