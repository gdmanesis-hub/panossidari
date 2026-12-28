<?php
/**
 * Seeds data/*.json from tools/seed/seed-content.php: on the first public request (includes/content.php) and on the
 * admin first-run screen.
 * Never overwrites an existing file unless $force is true.
 */
require_once ROOT_DIR . '/includes/store.php';
require_once ROOT_DIR . '/includes/sanitize.php';

// settings is LAST: settings.json is the "already seeded" sentinel, so a partial seed is retried
const SEED_STORES = ['rooms', 'pages', 'gallery', 'settings'];
const SETUP_CODE_FILE = 'SETUP-CODE.txt';
const SETUP_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/** The complete seed keyed by store name, built in memory (no disk writes). */
function migrate_seed_data(): array
{
    static $data = null;
    if ($data === null) {
        $all = require ROOT_DIR . '/tools/seed/seed-content.php';
        $data = [];
        foreach (SEED_STORES as $name) {
            $data[$name] = $all[$name];
        }
        if (array_diff_key($all, $data)) {
            throw new StoreException('Seed defines stores missing from SEED_STORES');
        }
    }
    return $data;
}

/**
 * Writes missing store files (all of them with $force), protects data/, prepares first-run setup.
 * @return array{written: list<string>, setup_code: ?string}
 * @throws StoreException when data/ cannot be created or written
 */
function migrate_seed(bool $force = false): array
{
    store_ensure_dir(DATA_DIR);
    $lock = @fopen(DATA_DIR . '/.seed.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new StoreException('Cannot lock seeding');
    }
    try {
        $written = [];
        foreach (migrate_seed_data() as $name => $value) {
            if ($force || !store_exists($name)) { // re-checked under the lock: another request may have seeded
                store_write($name, $value);
                $written[] = $name;
            }
        }
        migrate_protect_data_dir();
        return ['written' => $written, 'setup_code' => migrate_setup_code()];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/** Defence in depth next to the root .htaccess rule: deny data/, allow only images in data/uploads/. */
function migrate_protect_data_dir(): void
{
    store_ensure_dir(DATA_DIR . '/uploads');
    if (!is_file(DATA_DIR . '/.htaccess')
        && @file_put_contents(DATA_DIR . '/.htaccess', "# Content store: never served directly\nRequire all denied\n") === false) {
        throw new StoreException('Cannot write data/.htaccess');
    }
    if (!is_file(DATA_DIR . '/uploads/.htaccess')) {
        $rules = "# Reached only through the /media/ rewrite; images only\nRequire all denied\n<FilesMatch \"^[a-f0-9]{16}(\.jpg|(-t)?\.webp)$\">\n  Require all granted\n</FilesMatch>\n";
        if (@file_put_contents(DATA_DIR . '/uploads/.htaccess', $rules) === false) {
            throw new StoreException('Cannot write data/uploads/.htaccess');
        }
    }
}

/** Current setup code (creating one if needed), or null once the admin password is set. */
function migrate_setup_code(): ?string
{
    $file = DATA_DIR . '/' . SETUP_CODE_FILE;
    if (!empty(store_read('admin')['password_hash'])) {
        if (is_file($file)) {
            @unlink($file);
        }
        return null;
    }
    if (is_file($file)) {
        $existing = trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($file)));
        if (preg_match('/^[A-Z2-9]{12}$/', $existing) === 1) {
            return $existing;
        }
    }
    $code = '';
    for ($i = 0; $i < 12; $i++) {
        $code .= SETUP_CODE_ALPHABET[random_int(0, strlen(SETUP_CODE_ALPHABET) - 1)];
    }
    if (@file_put_contents($file, $code . "\n") === false) {
        throw new StoreException('Cannot write setup code');
    }
    return $code;
}
