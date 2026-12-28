<?php
require_once ROOT_DIR . '/tools/migrate-lib.php';
require_once ROOT_DIR . '/admin/lib/auth.php';

test('auth: 5 failures from one IP lock login; clearing unlocks', function () {
    assert_true(!admin_locked());
    for ($i = 0; $i < ADMIN_FAILS_PER_IP; $i++) {
        assert_true(admin_reserve_attempt());
    }
    assert_true(admin_locked());
    admin_clear_failures();
    assert_true(!admin_locked());
});

test('auth: old failures fall out of the window', function () {
    store_ensure_dir(DATA_DIR . '/_auth');
    $old = time() - ADMIN_FAIL_WINDOW - 5;
    file_put_contents(DATA_DIR . '/_auth/attempts.json', json_encode([admin_ip_key() => array_fill(0, 9, $old), '_all' => array_fill(0, 9, $old)]));
    assert_true(!admin_locked());
});

test('auth: setup requires the code, then sets the password and removes the code', function () {
    $code = migrate_seed()['setup_code'];
    $errors = admin_setup('WRONGCODE123', 'secret-pass-123', 'secret-pass-123');
    assert_true(isset($errors['code']), 'wrong code rejected');
    assert_true(!admin_has_password());
    $errors = admin_setup($code, 'short', 'short');
    assert_true(isset($errors['password']), 'short password rejected');
    $errors = admin_setup(strtolower($code), 'secret-pass-123', 'different-123');
    assert_true(isset($errors['password2']), 'mismatch rejected');
    assert_eq([], admin_setup(strtolower($code), 'secret-pass-123', 'secret-pass-123'), 'code is case-insensitive');
    assert_true(admin_has_password());
    assert_true(!is_file(DATA_DIR . '/' . SETUP_CODE_FILE));
    assert_true(password_verify('secret-pass-123', store_read('admin')['password_hash']));
});

test('auth: login checks the password and records failures', function () {
    admin_set_password('secret-pass-123');
    assert_true(!admin_login('nope'));
    assert_eq(1, count(admin_attempts()[admin_ip_key()] ?? []));
    assert_true(admin_login('secret-pass-123'));
    assert_eq([], admin_attempts()[admin_ip_key()] ?? [], 'success clears this IP');
});

test('auth: password rules', function () {
    assert_true(isset(admin_password_errors('123456789', '123456789')['password']), 'min length 10');
    assert_eq([], admin_password_errors('1234567890', '1234567890'));
});

test('auth: global failures lock untrusted requests but a trusted-device cookie passes', function () {
    admin_set_password('secret-pass-123');
    $trusted = admin_td_make();
    store_ensure_dir(DATA_DIR . '/_auth');
    file_put_contents(DATA_DIR . '/_auth/attempts.json', json_encode(['_all' => array_fill(0, 25, time()), 'other' => array_fill(0, 25, time())]));
    unset($_COOKIE['ktadmin_td']);
    assert_true(admin_locked(), 'untrusted + global threshold = locked');
    assert_true(!admin_reserve_attempt());
    assert_true(!admin_login('secret-pass-123'));
    $_COOKIE['ktadmin_td'] = $trusted;
    assert_true(admin_trusted_device());
    assert_true(!admin_locked());
    assert_true(admin_login('secret-pass-123'), 'trusted device gets in');
    unset($_COOKIE['ktadmin_td']);
});

test('auth: tampered, foreign or rotated trusted-device cookies fail', function () {
    admin_set_password('secret-pass-123');
    $v = admin_td_make();
    [$rand, $ts, $mac] = explode('.', $v);
    $_COOKIE['ktadmin_td'] = "$rand.$ts." . strrev($mac);
    assert_true(!admin_trusted_device(), 'tampered mac');
    $_COOKIE['ktadmin_td'] = str_repeat('a', 32) . ".$ts.$mac";
    assert_true(!admin_trusted_device(), 'tampered value');
    $_COOKIE['ktadmin_td'] = 'garbage';
    assert_true(!admin_trusted_device());
    $_COOKIE['ktadmin_td'] = $v;
    assert_true(admin_trusted_device());
    admin_set_password('another-secret-456');
    assert_true(!admin_trusted_device(), 'password change invalidates old devices');
    unset($_COOKIE['ktadmin_td']);
});

test('auth: a trusted device is still subject to the per-IP limit', function () {
    admin_set_password('secret-pass-123');
    $_COOKIE['ktadmin_td'] = admin_td_make();
    for ($i = 0; $i < ADMIN_FAILS_PER_IP; $i++) {
        assert_true(admin_reserve_attempt());
    }
    assert_true(!admin_reserve_attempt());
    assert_true(admin_locked());
    unset($_COOKIE['ktadmin_td']);
});

test('auth: IPv6 addresses are keyed by /64, IPv4 by the full address', function () {
    $key = function (string $ip) {
        $_SERVER['REMOTE_ADDR'] = $ip;
        return admin_ip_key();
    };
    assert_eq($key('2001:db8:1:2:aaaa::1'), $key('2001:db8:1:2:bbbb:cccc:dddd:eeee'));
    assert_true($key('2001:db8:1:2::1') !== $key('2001:db8:1:3::1'));
    assert_eq(hash('sha256', '203.0.113.7'), $key('203.0.113.7'));
    unset($_SERVER['REMOTE_ADDR']);
});

test('auth: an unusable attempts store fails closed (locked)', function () {
    ini_set('error_log', sys_get_temp_dir() . '/mn-test-errlog');
    store_ensure_dir(DATA_DIR . '/_auth');
    mkdir(DATA_DIR . '/_auth/attempts.json'); // fopen on a directory fails
    assert_true(admin_locked());
    assert_true(!admin_reserve_attempt());
    rmdir(DATA_DIR . '/_auth/attempts.json');
    file_put_contents(DATA_DIR . '/_auth/attempts.json', '123'); // valid JSON but not an array
    assert_true(!admin_locked());
    assert_true(admin_reserve_attempt());
});

test('auth: attempts store keeps at most 1000 keys (newest) plus _all', function () {
    store_ensure_dir(DATA_DIR . '/_auth');
    $data = [];
    for ($i = 0; $i < 1100; $i++) {
        $data['k' . $i] = [time() - 800 + (int) ($i / 10)]; // higher index = newer
    }
    file_put_contents(DATA_DIR . '/_auth/attempts.json', json_encode($data));
    assert_true(admin_reserve_attempt());
    $a = admin_attempts();
    assert_true(isset($a['_all']));
    assert_eq(1000, count($a) - 1, 'non-_all keys');
    assert_true(isset($a['k1099']) && !isset($a['k0']), 'oldest dropped, newest kept');
});

test('auth: an oversized POST (empty $_POST and $_FILES with a body) is detected', function () {
    assert_true(admin_post_too_large([], [], 5000000));
    assert_true(!admin_post_too_large(['a' => '1'], [], 50));
    assert_true(!admin_post_too_large([], [], 0));
});

test('auth: after the per-IP limit even the correct password is refused', function () {
    admin_set_password('secret-pass-123');
    admin_clear_failures();
    for ($i = 0; $i < ADMIN_FAILS_PER_IP; $i++) {
        assert_true(!admin_login('wrong'));
    }
    assert_true(admin_locked());
    assert_true(!admin_login('secret-pass-123'));
    admin_clear_failures();
});

test('auth: admin_reserve_attempt refuses at the limit without appending', function () {
    admin_clear_failures();
    for ($i = 0; $i < ADMIN_FAILS_PER_IP; $i++) {
        assert_true(admin_reserve_attempt());
    }
    $before = admin_attempts();
    assert_true(!admin_reserve_attempt());
    assert_eq($before, admin_attempts());
    assert_eq(ADMIN_FAILS_PER_IP, count($before[admin_ip_key()]));
    admin_clear_failures();
});

test('auth: IPv4-mapped IPv6 addresses are keyed like the plain IPv4 address', function () {
    $key = function (string $ip) {
        $_SERVER['REMOTE_ADDR'] = $ip;
        return admin_ip_key();
    };
    assert_eq($key('1.2.3.4'), $key('::ffff:1.2.3.4'));
    assert_true($key('::ffff:1.2.3.4') !== $key('::ffff:5.6.7.8'), 'mapped addresses must not share one key');
    unset($_SERVER['REMOTE_ADDR']);
});

test('auth: trusted-device tokens carry a signed issue time and expire after 180 days', function () {
    admin_set_password('secret-pass-123');
    $v = admin_td_make();
    assert_true((bool) preg_match('/^[a-f0-9]{32}\.\d+\.[a-f0-9]{64}$/', $v), 'format rand.ts.mac: ' . $v);
    $_COOKIE['ktadmin_td'] = $v;
    assert_true(admin_trusted_device());
    $_COOKIE['ktadmin_td'] = admin_td_make(time() - 181 * 86400);
    assert_true(!admin_trusted_device(), 'backdated token rejected');
    $_COOKIE['ktadmin_td'] = admin_td_make(time() - 179 * 86400);
    assert_true(admin_trusted_device(), '179 days old still valid');
    [$rand, , $mac] = explode('.', $v);
    $_COOKIE['ktadmin_td'] = $rand . '.' . (time() + 10) . '.' . $mac;
    assert_true(!admin_trusted_device(), 'the time is covered by the mac');
    unset($_COOKIE['ktadmin_td']);
});

test('auth: attempts are written atomically; a failed write keeps the old file and fails closed', function () {
    ini_set('error_log', sys_get_temp_dir() . '/mn-test-errlog');
    admin_clear_failures();
    assert_true(admin_reserve_attempt());
    $file = DATA_DIR . '/_auth/attempts.json';
    $good = file_get_contents($file);
    assert_true(is_array(json_decode($good, true)));
    assert_true(is_file(DATA_DIR . '/_auth/attempts.lock'), 'a separate lock file');
    assert_eq([], glob(DATA_DIR . '/_auth/*.tmp'), 'no temp file left behind');
    mkdir($file . '.tmp'); // the temp file cannot be written
    assert_true(!admin_reserve_attempt(), 'unrecorded attempt is refused');
    assert_eq($good, file_get_contents($file), 'previous contents intact');
    rmdir($file . '.tmp');
    admin_clear_failures();
});

/* ---------- password change (Task 18 review) ---------- */

test('auth: a password change ends every other session (session epoch)', function () {
    admin_set_password('old-password-123');
    $_SESSION = [];
    admin_begin_session();
    assert_true(admin_logged_in(), 'logged in after begin_session');
    $other = $_SESSION; // another browser's session, started under the old epoch
    admin_set_password('new-password-123');
    assert_true(!admin_logged_in(), 'a session from before the change is logged out');
    $_SESSION = $other;
    assert_true(!admin_logged_in(), 'the other session too');
    $_SESSION = [];
});

test('auth: admin_change_password keeps the current session and rotates the td secret', function () {
    admin_set_password('old-password-123');
    $_SESSION = [];
    admin_begin_session();
    $other = $_SESSION;
    $secret = admin_td_secret();
    assert_eq([], admin_change_password('old-password-123', 'new-password-123', 'new-password-123'));
    assert_true(admin_logged_in(), 'the current session stays logged in');
    assert_true(admin_td_secret() !== $secret, 'td secret rotated');
    $_SESSION = $other;
    assert_true(!admin_logged_in(), 'the other session is logged out');
    $_SESSION = [];
});

test('auth: a wrong current password counts as a failed attempt; a locked-out IP cannot change it', function () {
    admin_set_password('old-password-123');
    assert_true(isset(admin_change_password('wrong-password', 'new-password-123', 'new-password-123')['current']));
    assert_eq(1, count(admin_attempts()[admin_ip_key()] ?? []), 'one attempt recorded');
    for ($i = 1; $i < ADMIN_FAILS_PER_IP; $i++) {
        admin_reserve_attempt();
    }
    $errors = admin_change_password('old-password-123', 'new-password-123', 'new-password-123');
    assert_contains('Πολλές αποτυχημένες', $errors['current'] ?? '', 'locked out');
    assert_true(password_verify('old-password-123', store_read('admin')['password_hash']), 'password unchanged');
    admin_clear_failures();
});

/* ---------- final review I2: the admin store keeps no history ---------- */

test('I2: deleting admin.json enters setup mode (no old password comes back from history)', function () {
    migrate_seed();
    admin_set_password('first-password-1');
    admin_set_password('second-password-2');
    assert_true(!is_dir(DATA_DIR . '/_history/admin'), 'no history directory for admin');
    assert_eq([], store_history('admin'));
    unlink(DATA_DIR . '/admin.json');
    store_cache_clear();
    assert_true(!admin_has_password(), 'no password after admin.json is deleted');
    $code = migrate_seed()['setup_code']; // what login.php runs in setup mode
    assert_true(is_string($code) && is_file(DATA_DIR . '/' . SETUP_CODE_FILE), 'a new setup code is written');
    assert_eq([], admin_setup($code, 'third-password-3', 'third-password-3'));
    assert_true(password_verify('third-password-3', store_read('admin')['password_hash']));
});

test('I2: a corrupt admin.json enters setup mode too', function () {
    migrate_seed();
    admin_set_password('first-password-1');
    admin_set_password('second-password-2');
    file_put_contents(DATA_DIR . '/admin.json', '{"password_hash": "$2y$');
    store_cache_clear();
    assert_true(!admin_has_password());
    assert_eq([], store_alerts(), 'no "restored from history" alert');
    assert_true(is_string(migrate_seed()['setup_code']));
});

test('I2: an existing _history/admin/ from older code is removed on the next admin write', function () {
    store_ensure_dir(DATA_DIR . '/_history/admin');
    file_put_contents(DATA_DIR . '/_history/admin/20260101-000000-000000.json', json_encode(['password_hash' => password_hash('old-password-1', PASSWORD_DEFAULT)]));
    store_cache_clear();
    assert_true(!admin_has_password(), 'old history is not used as a fallback');
    admin_set_password('new-password-12');
    assert_true(!is_dir(DATA_DIR . '/_history/admin'), 'history directory removed');
});

test('M1: admin cookies are Secure on HTTPS and on every production host (as the public session)', function () {
    assert_true(admin_cookie_secure(true, false));
    assert_true(admin_cookie_secure(false, true));
    assert_true(!admin_cookie_secure(false, false), 'local http dev');
    $src = file_get_contents(ROOT_DIR . '/admin/lib/auth.php');
    assert_eq(3, substr_count($src, "'secure' => admin_cookie_secure(IS_HTTPS, IS_PRODUCTION)"), 'session, trusted-device and logout cookies');
});

test('M2: a successful login does not count towards the global failure threshold', function () {
    admin_set_password('secret-pass-123');
    assert_true(admin_login('secret-pass-123'));
    assert_true(!admin_login('wrong-pass'));
    assert_true(admin_login('secret-pass-123'));
    assert_eq(1, count(admin_attempts()['_all'] ?? []), 'only the failure is counted globally');
});
