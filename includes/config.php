<?php
/** Site-wide constants and base-path detection. Loaded by includes/content.php and admin/lib/bootstrap.php. */
if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__));
}
const SITE_NAME = "Katerina's Apartments & Studios";
date_default_timezone_set('Europe/Athens');

// URL path of the site root, so it works at a domain root and in a subfolder (http://localhost/panos/).
// Scripts in admin/ report the site root, not their own folder.
$_basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$_basePath = (string) preg_replace('#/admin$#', '', $_basePath);
define('BASE_PATH', PHP_SAPI === 'cli' || $_basePath === '.' ? '' : rtrim($_basePath, '/'));

// "Local" needs a local host name AND a loopback connection: a forged Host header stays production.
$_host = strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
define('IS_LOCAL', in_array($_host, ['localhost', '127.0.0.1', '[::1]'], true)
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true));
define('IS_PRODUCTION', !IS_LOCAL);
// The review copy must not be indexed; any other host (the real domain) is
define('IS_REVIEW', (bool) preg_match('/(^|\.)ergastiri\.net$/', $_host));
define('IS_HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('display_errors', IS_LOCAL ? '1' : '0');
ini_set('log_errors', '1');

/** A query-string value as a string; arrays (?q[]=x) and missing keys become ''. */
function query_str(string $key, int $max = 100): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
