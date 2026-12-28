<?php
// Shared page head: doctype, <head>, preloader, scroll-to-top button and the navbar.
// Each page sets $pageKey (a key of the "seo" settings) before including this file.
require_once __DIR__ . '/content.php';
$seo = $settings['seo'][$pageKey ?? ''] ?? ['title' => SITE_NAME . ' - Sidari, Corfu', 'description' => ''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (IS_REVIEW): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <title><?= e($seo['title']) ?></title>
    <meta name="description" content="<?= e($seo['description']) ?>">
    <link rel="icon" href="img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="fonts/Flaticon.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow&family=Barlow+Condensed&family=Gilda+Display&display=swap">
    <link rel="stylesheet" href="css/plugins.css?v=<?= filemtime(__DIR__ . '/../css/plugins.css') ?>">
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body data-email="<?= e(CONTACT_EMAIL) ?>">
    <!-- Progress scroll totop -->
    <div class="progress-wrap cursor-pointer">
        <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
            <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
        </svg>
    </div>
    <!-- Navbar -->
<?php include __DIR__ . '/nav-bar.php'; ?>
