<?php
/** Admin page chrome (Greek UI) and response helpers. */
const ADMIN_NAV = [
    'index' => ['index.php', 'Πίνακας'],
    'rooms' => ['rooms.php', 'Δωμάτια'],
    'pages' => ['pages.php', 'Κείμενα'],
    'gallery' => ['gallery.php', 'Gallery'],
    'settings' => ['settings.php', 'Ρυθμίσεις'],
    'backup' => ['backup.php', 'Αντίγραφα'],
];
const ADMIN_STORE_LABELS = [
    'rooms' => 'Δωμάτια', 'pages' => 'Κείμενα', 'gallery' => 'Gallery', 'settings' => 'Ρυθμίσεις',
];

function admin_asset(string $file): string
{
    $path = ROOT_DIR . '/admin/assets/' . $file;
    return BASE_PATH . '/admin/assets/' . $file . (is_file($path) ? '?v=' . filemtime($path) : '');
}

function admin_flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function admin_redirect(string $to): never
{
    header('Location: ' . admin_url($to), true, 303);
    exit;
}

/** Stand-alone error page (no session needed). */
function admin_fatal(string $message, int $status = 500): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="el"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>Διαχείριση</title><link rel="stylesheet" href="' . e(admin_asset('admin.css')) . '"></head>'
        . '<body class="admin admin--bare"><main class="admin-main admin-main--bare"><div class="notice notice--error" role="alert">' . e($message) . '</div>'
        . '<p><a href="' . e(admin_url('index.php')) . '">Επιστροφή στη διαχείριση</a></p></main></body></html>';
    exit;
}

function admin_header(string $title, string $active = '', bool $chrome = true): void
{
    $GLOBALS['__adminChrome'] = $chrome;
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    ?>
<!DOCTYPE html>
<html lang="el">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Διαχείριση <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= e(admin_asset('admin.css')) ?>">
</head>
<body class="admin<?= $chrome ? '' : ' admin--bare' ?>">
<?php if ($chrome): ?>
<header class="admin-top">
  <a class="admin-brand" href="<?= e(admin_url('index.php')) ?>"><?= e(SITE_NAME) ?> · Διαχείριση</a>
  <a class="admin-view" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Προβολή ιστότοπου ↗</a>
  <form method="post" action="<?= e(admin_url('logout.php')) ?>" class="admin-logout"><?= admin_csrf_field() ?><button class="btn btn--ghost" type="submit">Αποσύνδεση</button></form>
</header>
<div class="admin-wrap">
<nav class="admin-nav" aria-label="Ενότητες διαχείρισης"><ul>
<?php foreach (ADMIN_NAV as $key => [$file, $label]): ?>
  <li><a href="<?= e(admin_url($file)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
<?php endforeach; ?>
</ul></nav>
<?php endif; ?>
<main class="admin-main<?= $chrome ? '' : ' admin-main--bare' ?>" id="main">
<?php foreach ($flashes as [$type, $msg]): ?>
<div class="notice notice--<?= e($type) ?>" role="status"><?= e($msg) ?></div>
<?php endforeach; ?>
<?php if ($chrome): foreach (store_alerts() as $a): ?>
<div class="notice notice--error" role="alert">Πρόβλημα στο αρχείο «<?= e(ADMIN_STORE_LABELS[$a['name']] ?? $a['name']) ?>»: <?= e($a['message']) ?> <a href="<?= e(admin_url('backup.php')) ?>">Αντίγραφα &amp; επαναφορά</a></div>
<?php endforeach; endif; ?>
<h1><?= e($title) ?></h1>
<?php
}

function admin_footer(): void
{
    ?>
</main>
<?php if (!empty($GLOBALS['__adminChrome'])): ?></div><?php endif; ?>
<script src="<?= e(admin_asset('admin.js')) ?>" defer></script>
<script src="<?= e(admin_asset('editor.js')) ?>" defer></script>
</body>
</html>
<?php
}
