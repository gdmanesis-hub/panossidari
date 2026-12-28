<?php
/** Single-user admin auth: own session + CSRF, login with lockout, first-run setup code. */
const ADMIN_IDLE_SECONDS = 7200;
const ADMIN_FAILS_PER_IP = 5;
const ADMIN_FAILS_GLOBAL = 20;
const ADMIN_FAIL_WINDOW = 900;
const ADMIN_MIN_PASSWORD = 10;

function admin_url(string $file = ''): string
{
    return url('/admin/' . ltrim($file, '/'));
}

/** Separate from the public contact-form session (config.php start_session()). */
function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Sessions live in data/_sessions (not served: data/ is denied) and expire with the idle timeout
    ini_set('session.gc_maxlifetime', (string) ADMIN_IDLE_SECONDS);
    // Debian-style hosts set gc_probability=0 and rely on a cron job that never sees our custom save path
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    if (PHP_SAPI !== 'cli') {
        store_ensure_dir(DATA_DIR . '/_sessions');
        session_save_path(DATA_DIR . '/_sessions');
    }
    session_name('ktadmin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_PATH . '/admin/',
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => admin_cookie_secure(IS_HTTPS, IS_PRODUCTION),
    ]);
    session_start();
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(admin_csrf_token()) . '">';
}

/** PHP drops the whole body when it exceeds post_max_size, leaving $_POST and $_FILES empty. */
function admin_post_too_large(array $post, array $files, int $contentLength): bool
{
    return $post === [] && $files === [] && $contentLength > 0;
}

/** An empty session token never validates (hash_equals('', '') is true). */
function admin_require_csrf(): void
{
    if (admin_post_too_large($_POST, $_FILES, (int) ($_SERVER['CONTENT_LENGTH'] ?? 0))) {
        admin_fatal('Το αρχείο είναι πολύ μεγάλο για τον διακομιστή.', 413);
    }
    $sent = $_POST['csrf'] ?? '';
    $own = $_SESSION['csrf'] ?? '';
    if (!is_string($sent) || $own === '' || !hash_equals($own, $sent)) {
        admin_fatal('Η συνεδρία έληξε. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.', 403);
    }
}

function admin_is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** The stored session epoch ('' for a record written before epochs existed). */
function admin_session_epoch(): string
{
    return (string) (store_read('admin')['session_epoch'] ?? '');
}

function admin_logged_in(): bool
{
    if (empty($_SESSION['admin']) || time() - (int) ($_SESSION['last'] ?? 0) > ADMIN_IDLE_SECONDS) {
        return false;
    }
    // A password change sets a new epoch: every session begun before it is logged out
    if (!hash_equals(admin_session_epoch(), (string) ($_SESSION['epoch'] ?? ''))) {
        return false;
    }
    $_SESSION['last'] = time();
    return true;
}

/** Gate for every screen except login.php; also enforces CSRF on every POST. */
function admin_require_login(): void
{
    if (!admin_logged_in()) {
        $q = $_SERVER['QUERY_STRING'] ?? '';
        $next = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . ($q !== '' ? '?' . $q : '');
        admin_redirect('login.php?next=' . rawurlencode($next));
    }
    if (admin_is_post()) {
        admin_require_csrf();
    }
}

function admin_has_password(): bool
{
    return !empty(store_read('admin')['password_hash']);
}


/* ---------- lockout ---------- */
// NOTE: clients are identified by REMOTE_ADDR. Deploy WITHOUT a reverse proxy or CDN in front of /admin, or add
// proxy-aware IP handling first; otherwise every visitor shares the proxy's address (one IP = one shared lockout).

const ADMIN_TD_COOKIE = 'ktadmin_td';
const ADMIN_TD_DAYS = 180;
const ADMIN_MAX_ATTEMPT_KEYS = 1000;

/** Per-client key: IPv4 by full address, IPv6 by its /64 (a single subscriber controls a whole /64). */
function admin_ip_key(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '-');
    $bin = @inet_pton($ip);
    if ($bin !== false && strlen($bin) === 16 && str_starts_with(bin2hex($bin), '00000000000000000000ffff')) {
        return hash('sha256', inet_ntop(substr($bin, 12))); // IPv4-mapped (::ffff:a.b.c.d): key it like the plain IPv4 address
    }
    if ($bin !== false && strlen($bin) === 16) {
        return hash('sha256', 'v6:' . bin2hex(substr($bin, 0, 8)));
    }
    return hash('sha256', $ip);
}

/**
 * Reads (and with $fn, rewrites) data/_auth/attempts.json under a lock, dropping expired entries.
 * Fails closed: if the file cannot be opened or locked the result is ['_error' => true] and $fn is not run;
 * if $fn ran but its result cannot be written, the result is also ['_error' => true] (treated as locked).
 */
function admin_attempts(?callable $fn = null): array
{
    store_ensure_dir(DATA_DIR . '/_auth');
    $file = DATA_DIR . '/_auth/attempts.json';
    // A separate lock file, so the data file itself can be replaced atomically (temp + rename) while locked
    $fh = @fopen(DATA_DIR . '/_auth/attempts.lock', 'c');
    if (!$fh) {
        error_log('admin: cannot open attempts.lock');
        return ['_error' => true];
    }
    if (!flock($fh, LOCK_EX)) {
        error_log('admin: cannot lock attempts.lock');
        fclose($fh);
        return ['_error' => true];
    }
    $raw = file_exists($file) ? @file_get_contents($file) : '';
    if ($raw === false || (file_exists($file) && !is_file($file))) {
        error_log('admin: cannot read attempts.json');
        flock($fh, LOCK_UN);
        fclose($fh);
        return ['_error' => true];
    }
    $data = $raw === '' ? [] : json_decode($raw, true);
    if (!is_array($data)) {
        error_log('admin: attempts.json is not a JSON object, starting over');
        $data = [];
    }
    $cut = time() - ADMIN_FAIL_WINDOW;
    foreach ($data as $k => $list) {
        $data[$k] = array_values(array_filter((array) $list, fn ($t) => is_int($t) && $t > $cut));
        if (!$data[$k]) {
            unset($data[$k]);
        }
    }
    if ($fn !== null) {
        $data = $fn($data);
        // Bound the file: keep '_all' plus the 1000 most recently active clients
        $all = $data['_all'] ?? null;
        unset($data['_all']);
        if (count($data) > ADMIN_MAX_ATTEMPT_KEYS) {
            uasort($data, fn ($a, $b) => max($b) <=> max($a));
            $data = array_slice($data, 0, ADMIN_MAX_ATTEMPT_KEYS, true);
        }
        if ($all !== null) {
            $data['_all'] = $all;
        }
        $json = (string) json_encode($data);
        if (!admin_attempts_replace($file, $json)) {
            error_log('admin: cannot write attempts.json');
            flock($fh, LOCK_UN);
            fclose($fh);
            return ['_error' => true]; // fail closed: an unrecorded attempt counts as locked
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data;
}

/** Atomically replaces $file with $json (temp file in the same directory, then rename); false on failure. */
function admin_attempts_replace(string $file, string $json): bool
{
    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $json) !== strlen($json)) {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
        return false;
    }
    for ($try = 0; $try < 5; $try++) {
        if ($try > 0) {
            usleep(20000); // Windows: rename over a file another request has open can fail transiently
        }
        if (@rename($tmp, $file)) {
            return true;
        }
    }
    @unlink($tmp);
    return false;
}

/* Trusted device: a signed cookie set on successful login/setup. It lets the owner through while the GLOBAL
   failure threshold is active (a distributed attack), without letting attackers lock the owner out.
   The secret lives in the admin store and is regenerated on every password change. */

function admin_td_secret(): string
{
    $admin = store_read('admin');
    $secret = (string) ($admin['td_secret'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $secret)) {
        $secret = bin2hex(random_bytes(32));
        $admin['td_secret'] = $secret;
        store_write('admin', $admin);
    }
    return $secret;
}

/** "<rand>.<issued unix time>.<hmac over "rand.ts">"; $issued is only overridden by tests. */
function admin_td_make(?int $issued = null): string
{
    $payload = bin2hex(random_bytes(16)) . '.' . ($issued ?? time());
    return $payload . '.' . hash_hmac('sha256', $payload, admin_td_secret());
}

function admin_trusted_device(): bool
{
    $v = $_COOKIE[ADMIN_TD_COOKIE] ?? '';
    if (!is_string($v) || !preg_match('/^([a-f0-9]{32}\.(\d{1,12}))\.([a-f0-9]{64})$/', $v, $m)) {
        return false;
    }
    $secret = (string) (store_read('admin')['td_secret'] ?? '');
    if ($secret === '' || !hash_equals(hash_hmac('sha256', $m[1], $secret), $m[3])) {
        return false;
    }
    $age = time() - (int) $m[2];
    return $age >= -300 && $age <= ADMIN_TD_DAYS * 86400; // small allowance for clock skew
}

function admin_issue_trusted_device(): void
{
    $value = admin_td_make();
    if (headers_sent()) {
        return; // unit tests (CLI output already started)
    }
    setcookie(ADMIN_TD_COOKIE, $value, [
        'expires' => time() + ADMIN_TD_DAYS * 86400,
        'path' => BASE_PATH . '/admin/',
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => admin_cookie_secure(IS_HTTPS, IS_PRODUCTION),
    ]);
}

function admin_locked(): bool
{
    $a = admin_attempts();
    if (isset($a['_error']) || count($a[admin_ip_key()] ?? []) >= ADMIN_FAILS_PER_IP) {
        return true;
    }
    return count($a['_all'] ?? []) >= ADMIN_FAILS_GLOBAL && !admin_trusted_device();
}

/** Atomically (under the flock) refuses when locked, else records the attempt up front. */
function admin_reserve_attempt(): bool
{
    $ok = false;
    $trusted = admin_trusted_device();
    $result = admin_attempts(function (array $a) use (&$ok, $trusted): array {
        $k = admin_ip_key();
        if (count($a[$k] ?? []) >= ADMIN_FAILS_PER_IP) {
            return $a;
        }
        if (count($a['_all'] ?? []) >= ADMIN_FAILS_GLOBAL && !$trusted) {
            return $a;
        }
        $a[$k][] = time();
        $a['_all'][] = time();
        $a['_all'] = array_slice($a['_all'], -200);
        $ok = true;
        return $a;
    });
    return $ok && !isset($result['_error']); // an attempt that could not be recorded is refused
}

/** Delay after a failed attempt (skipped in unit tests); extra slow-down while many failures are seen globally. */
function admin_failure_delay(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    sleep(1);
    if (count(admin_attempts()['_all'] ?? []) >= ADMIN_FAILS_GLOBAL) {
        sleep(2);
    }
}


/**
 * After a success (login, or setup with the right code): clears this IP's failures and takes this request's own
 * reserved attempt back out of the global count, so only failures count towards ADMIN_FAILS_GLOBAL.
 */
function admin_clear_failures(): void
{
    admin_attempts(function (array $a): array {
        unset($a[admin_ip_key()]);
        if (!empty($a['_all'])) {
            array_pop($a['_all']);
        }
        if (empty($a['_all'])) {
            unset($a['_all']);
        }
        return $a;
    });
}

function admin_cookie_secure(bool $https, bool $production): bool
{
    return $https || $production; // as the public session in includes/config.php
}

/* ---------- login / setup / logout ---------- */

function admin_begin_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['admin'] = true;
    $_SESSION['last'] = time();
    $_SESSION['epoch'] = admin_session_epoch();
    unset($_SESSION['csrf']);
}

function admin_login(string $password): bool
{
    if (!admin_reserve_attempt()) {
        return false;
    }
    $hash = (string) (store_read('admin')['password_hash'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        admin_failure_delay(); // the reserved attempt is the recorded failure
        return false;
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        admin_set_password($password);
    }
    admin_clear_failures();
    admin_begin_session();
    admin_issue_trusted_device();
    return true;
}

function admin_set_password(string $password): void
{
    store_write('admin', ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'updated_at' => date('c'), 'td_secret' => bin2hex(random_bytes(32)), 'session_epoch' => bin2hex(random_bytes(16))]); // new secret = old trusted devices stop working; new epoch = every existing session is logged out
}

/**
 * Password change from the settings screen. The current password is checked like a login attempt (counted, delayed
 * on failure); on success the current session is begun again under the new epoch (every other session is logged
 * out) and the trusted-device cookie is renewed (the new password rotates the td secret). @return array<string,string> field => Greek message
 */
function admin_change_password(string $current, string $password, string $repeat): array
{
    if (!admin_reserve_attempt()) {
        return ['current' => 'Πολλές αποτυχημένες προσπάθειες. Δοκιμάστε ξανά σε 15 λεπτά.'];
    }
    if (!password_verify($current, (string) (store_read('admin')['password_hash'] ?? ''))) {
        admin_failure_delay();
        return ['current' => 'Λάθος τρέχων κωδικός.'];
    }
    admin_clear_failures(); // the current password was right; a weak new one is not a guessing attempt
    $errors = admin_password_errors($password, $repeat);
    if ($errors) {
        return $errors;
    }
    admin_set_password($password);
    admin_begin_session();
    admin_issue_trusted_device();
    return [];
}

/** @return array<string,string> field => Greek message */
function admin_password_errors(string $password, string $repeat): array
{
    if (mb_strlen($password) < ADMIN_MIN_PASSWORD) {
        return ['password' => 'Ο κωδικός πρέπει να έχει τουλάχιστον ' . ADMIN_MIN_PASSWORD . ' χαρακτήρες.'];
    }
    if (!hash_equals($password, $repeat)) {
        return ['password2' => 'Οι δύο κωδικοί δεν ταιριάζουν.'];
    }
    return [];
}

/** First run: the setup code from data/SETUP-CODE.txt proves file access to the server. */
function admin_setup(string $code, string $password, string $repeat): array
{
    if (!admin_reserve_attempt()) {
        return ['code' => 'Πολλές αποτυχημένες προσπάθειες. Δοκιμάστε ξανά σε 15 λεπτά.'];
    }
    $file = DATA_DIR . '/' . SETUP_CODE_FILE;
    // Single reader: migrate_setup_code() strips a BOM, validates the format and regenerates a broken file
    $expected = (string) migrate_setup_code();
    if ($expected === '' || !hash_equals($expected, strtoupper(trim($code)))) {
        admin_failure_delay();
        return ['code' => 'Λάθος κωδικός εγκατάστασης.'];
    }
    $errors = admin_password_errors($password, $repeat);
    if ($errors) {
        admin_clear_failures(); // the code was right; a weak password is not a guessing attempt
        return $errors;
    }
    admin_set_password($password);
    @unlink($file);
    admin_clear_failures();
    admin_begin_session();
    admin_issue_trusted_device();
    return [];
}

function admin_logout(): void
{
    $_SESSION = [];
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => BASE_PATH . '/admin/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => admin_cookie_secure(IS_HTTPS, IS_PRODUCTION)]);
    session_destroy();
}
