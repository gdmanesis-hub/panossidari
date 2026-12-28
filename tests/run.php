<?php
/**
 * CLI test runner: php tests/run.php [filter]
 * Every test gets a fresh, empty DATA_DIR in the system temp folder (never the real data/).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('ROOT_DIR', dirname(__DIR__));
define('DATA_DIR', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kt-test-data-' . getmypid());
// Constants normally set by includes/config.php; defined once here so every test file agrees
define('BASE_PATH', '');
require __DIR__ . '/lib.php';

$filter = $argv[1] ?? '';
foreach (glob(__DIR__ . '/test-*.php') as $file) {
    if ($filter === '' || str_contains(basename($file), $filter)) {
        require $file;
    }
}

$pass = $fail = 0;
foreach ($GLOBALS['__tests'] as [$name, $fn]) {
    rrmdir(DATA_DIR);
    mkdir(DATA_DIR, 0777, true);
    if (function_exists('store_cache_clear')) {
        store_cache_clear();
    }
    try {
        $fn();
        $pass++;
        echo "  ok    $name\n";
    } catch (Throwable $e) {
        $fail++;
        echo "  FAIL  $name\n        " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}
rrmdir(DATA_DIR);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
