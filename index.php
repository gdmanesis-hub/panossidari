<?php
$pageKey = 'index';
$heroImage = 'img/slider/katerinas-apt-sidari-corfu.webp'; // first slide in js/custom.js
include 'includes/head.php';
?>
    
    <!-- Kenburns Slider -->
    <aside class="kenburns-section" id="kenburnsSliderContainer" data-overlay-dark="1">
        <div class="kenburns-inner h-100">
            <div class="v-middle caption text-center">
                <div class="container">
                    <div class="row h-100">
                        <div class="col-md-12"> <span>
                            </span>
                            <h4><?= e($pages['home']['hero_eyebrow']) ?></h4>
                            <h1><?= e($pages['home']['hero_title']) ?></h1>
                            <div class="butn-dark mt-30 mb-30"> <a href="#rooms" data-scroll-nav="1"><span>Rooms</span></a> </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- reservation -->
        <div class="reservation">
            <a href="mailto:<?= e(CONTACT_EMAIL) ?>">
                <div class="icon d-flex justify-content-center align-items-center">
                    <i class="flaticon-envelope"></i>
                </div>
                <div class="call"><span><?= e(CONTACT_EMAIL) ?></span> <br>Reservation</div>
            </a> 
        </div>
    </aside>
<?php
part('intro', ['x' => $pages['home']['intro'], 'contact' => 'email']);
part('rooms', ['dark' => false]);
part('extras', ['dark' => true]);
part('facilities');
part('reviews', ['background' => 'slider/apartments-studios-canaldamour-corfu-sidari.webp', 'overlay' => 1]);
part('explore');
include 'includes/foot.php';
