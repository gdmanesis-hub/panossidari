<?php /* Places to see, photo left and right in turn. */ if (!$pages['explore']['items']) { return; } ?>
    <!-- Explore -->
    <section class="services section-padding" id="explore">
        <div class="container">
<?php foreach ($pages['explore']['items'] as $i => $item): $left = $i % 2 === 0; ob_start(); ?>
                <div class="col-md-6 p-0 <?= $left ? '' : 'order1 ' ?>animate-box" data-animate-effect="<?= $left ? 'fadeInLeft' : 'fadeInRight' ?>">
                    <div class="img<?= $left ? ' left' : '' ?>">
                        <img src="<?= e(photo_src($item['image'])) ?>" <?= photo_size($item['image']) ?> loading="lazy" alt="<?= e($item['image_alt']) ?>">
                    </div>
                </div>
<?php $photo = ob_get_clean(); ob_start(); ?>
                <div class="col-md-6 <?= $left ? 'p-0 bg-cream' : 'bg-cream p-0 order2' ?> valign animate-box" data-animate-effect="<?= $left ? 'fadeInRight' : 'fadeInLeft' ?>">
                    <div class="content">
                        <div class="cont text-left">
                            <div class="info">
                                <h6><?= e($item['eyebrow']) ?></h6>
                            </div>
                            <h4><?= e($item['title']) ?></h4>
                            <p><?= e($item['text']) ?></p>
                        </div>
                    </div>
                </div>
<?php $text = ob_get_clean(); ?>
            <div class="row">
<?= $left ? $photo . $text : $text . $photo ?>
            </div>
<?php endforeach; ?>
        </div>
    </section>
