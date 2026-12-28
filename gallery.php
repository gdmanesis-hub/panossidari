<?php
$pageKey = 'gallery';
$heroImage = 'img/slider/canal-d-amour-corfu-apts.webp';
include 'includes/head.php';
?>
    <!-- Header Banner -->
    <div class="banner-header section-padding valign bg-img bg-fixed" data-overlay-dark="4" style="<?= e(banner_style($heroImage)) ?>">
        <div class="container">
            <div class="row">
                <div class="col-md-12 text-left caption mt-90">
                    <h5>Images &amp; Videos</h5>
                    <h1>Our Gallery</h1>
                </div>
            </div>
        </div>
    </div>
    <!-- Image Gallery -->
    <section class="section-padding">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="section-subtitle">Images</div>
                    <div class="section-title">Image Gallery</div>
                </div>
<?php foreach ($gallery as $i => $photo): // rows of 3, 2 and 3 photos in turn ?>
                <div class="<?= in_array($i % 8, [3, 4], true) ? 'col-md-6' : 'col-md-4' ?> gallery-item">
                    <a href="<?= e(photo_src($photo['image'])) ?>" title="<?= e($photo['alt']) ?>" class="img-zoom">
                        <div class="gallery-box">
                            <div class="gallery-img"> <img src="<?= e(photo_src($photo['image'], true)) ?>" <?= photo_size($photo['image'], true) ?> loading="lazy" class="img-fluid mx-auto d-block" alt="<?= e($photo['alt'] !== '' ? $photo['alt'] : "Katerina's Apartments, Sidari - gallery photo " . ($i + 1)) ?>"> </div>
                        </div>
                    </a>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php include 'includes/foot.php'; ?>
