<?php /* "Extra Services". $dark: black background. */ $x = $pages['services']['extras']; ?>
    <!-- Pricing -->
    <section class="pricing section-padding<?= $dark ? ' bg-black' : '' ?>">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <div class="section-subtitle"><span><?= e($x['eyebrow']) ?></span></div>
                    <div class="section-title"><span><?= e($x['title']) ?></span></div>
                    <?= rich($x['html'], 'color-2') ?>
                    <div class="reservations mb-30">
                        <div class="icon"><span class="flaticon-envelope"></span></div>
                        <div class="text">
                            <p class="color-2">For information</p> <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(email_shown()) ?></a>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="owl-carousel owl-theme">
<?php foreach ($x['cards'] as $card): ?>
                        <div class="pricing-card">
                            <img src="<?= e(photo_src($card['image'], true)) ?>" <?= photo_size($card['image'], true) ?> loading="lazy" alt="">
                            <div class="desc">
                                <div class="name"><?= e($card['name']) ?></div>
                                <div class="amount"><?= e($card['amount']) ?><span><?= e($card['note']) ?></span></div>
                                <ul class="list-unstyled list">
<?php foreach (text_lines($card['lines']) as $line): ?>
                                    <li><i class="ti-check"></i> <?= e($line) ?></li>
<?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
<?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
