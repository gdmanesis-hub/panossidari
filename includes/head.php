<?php
// Shared page head: doctype, <head>, preloader, scroll-to-top button and the navbar.
// Each page sets $pageKey (a key of the "seo" settings) before including this file, and $heroImage when it has a
// photo at the top (room pages: their first photo).
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/structured-data.php';
$heroImage ??= isset($rooms[$pageKey]['photos'][0]) ? photo_src($rooms[$pageKey]['photos'][0]['image']) : '';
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
    <link rel="preload" href="fonts/gilda-display.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="fonts/barlow-condensed.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="fonts/barlow.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="fonts/Flaticon.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="css/plugins.css?v=<?= filemtime(__DIR__ . '/../css/plugins.css') ?>">
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
<?php if ($heroImage !== ''): // a background, so the browser would find it late ?>
<?php $heroSmall = banner_small($heroImage); if ($heroSmall !== $heroImage): ?>
    <link rel="preload" href="<?= e($heroSmall) ?>" as="image" media="(max-width: 767px)">
    <link rel="preload" href="<?= e($heroImage) ?>" as="image" media="(min-width: 768px)">
<?php else: ?>
    <link rel="preload" href="<?= e($heroImage) ?>" as="image">
<?php endif; ?>
<?php endif; ?>
<?php if ($pageKey === 'index' || $pageKey === 'contact' || isset($rooms[$pageKey])): ?>
    <script type="application/ld+json"><?= schema_json(schema_lodging($settings, $rooms, 'img/slider/studios-apts-in-sidari-corfu.webp', isset($rooms[$pageKey]) ? $pageKey : null)) ?></script>
<?php endif; ?>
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
