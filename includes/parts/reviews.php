<?php /* Guest reviews. $background: image ref, $overlay: how dark it gets (0-9). */ $x = $pages['reviews']; if (!$x['items']) { return; } ?>
    <!-- Testimonials -->
    <section class="testimonials">
        <div class="background bg-img bg-fixed section-padding pb-0" data-background="<?= e(photo_src($background)) ?>" data-overlay-dark="<?= (int) $overlay ?>">
            <div class="container">
                <div class="row">
                    <div class="col-md-8 offset-md-2">
                        <div class="testimonials-box">
                            <div class="head-box">
                                <h6><?= e($x['eyebrow']) ?></h6>
                                <h4><?= e($x['title']) ?></h4>
                                <div class="line"></div>
                            </div>
                            <div class="owl-carousel owl-theme">
<?php foreach ($x['items'] as $item): ?>
                                <div class="item">
                                    <span class="quote"><img src="img/quot.png" width="211" height="216" loading="lazy" alt=""></span>
                                    <p><?= e($item['text']) ?></p>
                                    <div class="info">
<?php if ($item['image'] !== ''): ?>
                                        <div class="author-img"> <img src="<?= e(photo_src($item['image'], true)) ?>" <?= photo_size($item['image'], true) ?> loading="lazy" alt=""> </div>
<?php endif; ?>
                                        <div class="cont"> <span></span>
                                            <h6><?= e($item['name']) ?></h6> <span><?= e($item['note']) ?></span>
                                        </div>
                                    </div>
                                </div>
<?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
