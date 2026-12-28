<?php $x = $pages['services']['facilities']; ?>
    <!-- Facilities -->
    <section class="facilties section-padding">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="section-subtitle"><?= e($x['eyebrow']) ?></div>
                    <div class="section-title"><?= e($x['title']) ?></div>
                </div>
            </div>
            <div class="row">
<?php foreach ($x['items'] as $item): ?>
                <div class="col-md-4">
                    <div class="single-facility animate-box" data-animate-effect="fadeInUp">
                        <span class="<?= e($item['icon']) ?>"></span>
                        <h5><?= e($item['title']) ?></h5>
                        <p><?= e($item['text']) ?></p>
                        <div class="facility-shape"> <span class="<?= e($item['icon']) ?>"></span> </div>
                    </div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
