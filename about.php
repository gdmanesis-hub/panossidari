<?php
$pageKey = 'about';
$heroImage = 'img/slider/canal-damour-sidari-apartments.webp';
include 'includes/head.php';
?>
    <!-- Header Banner -->
    <div class="banner-header section-padding valign bg-img bg-fixed" data-overlay-dark="1" style="<?= e(banner_style($heroImage)) ?>">
        <div class="container">
            <div class="row">
                <div class="col-md-12 caption mt-90">
                    <h5><?= e($pages['about']['hero_eyebrow']) ?></h5>
                    <h1><?= e($pages['about']['hero_title']) ?></h1>
                </div>
            </div>
        </div>
    </div>
<?php
part('intro', ['x' => $pages['about']['intro'], 'contact' => 'phone']);
part('extras', ['dark' => true]);
part('facilities');
part('reviews', ['background' => 'slider/canal-d-amour-corfu-apts.webp', 'overlay' => 2]);
include 'includes/foot.php';
