<?php /* Presentation block of the home and about pages. $x: its texts, $contact: 'email' or 'phone'. */ ?>
    <!-- About -->
    <section class="about section-padding">
        <div class="container">
            <div class="row">
                <div class="col-md-6 mb-30 animate-box" data-animate-effect="fadeInUp">
                    <span>
                    </span>
                    <div class="section-subtitle"><?= e($x['eyebrow']) ?></div>
                    <div class="section-title"><?= e($x['title']) ?></div>
                    <?= rich($x['html']) ?>
                    <!-- call -->
                    <div class="reservations">
                        <div class="icon"><span class="<?= $contact === 'email' ? 'flaticon-envelope' : 'flaticon-call' ?>"></span></div>
                        <div class="text">
<?php if ($contact === 'email'): ?>
                            <p>Reservation</p> <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(email_shown()) ?></a>
<?php else: ?>
                            <p>Reservation</p> <a href="tel:<?= e(CONTACT_PHONE_INTL) ?>"><?= e(CONTACT_PHONE) ?></a>
<?php endif; ?>
                        </div>
                    </div>
                </div>
<?php if ($x['image1'] !== ''): ?>
                <div class="col col-md-3 animate-box" data-animate-effect="fadeInUp">
                    <img src="<?= e(photo_src($x['image1'])) ?>" <?= photo_size($x['image1']) ?> loading="lazy" alt="" class="mt-90 mb-30">
                </div>
<?php endif; if ($x['image2'] !== ''): ?>
                <div class="col col-md-3 animate-box" data-animate-effect="fadeInUp">
                    <img src="<?= e(photo_src($x['image2'])) ?>" <?= photo_size($x['image2']) ?> loading="lazy" alt="">
                </div>
<?php endif; ?>
            </div>
        </div>
    </section>
