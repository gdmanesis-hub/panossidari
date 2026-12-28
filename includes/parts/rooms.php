<?php /* Room cards. $dark: black background with light headings (room pages); else the cream block of the home page. */ ?>
    <!-- Rooms -->
    <section class="rooms1 section-padding <?= $dark ? 'bg-black"' : 'bg-cream" id="rooms" data-scroll-index="1"' ?>>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
<?php if ($dark): ?>
                    <div class="section-subtitle"><span>KATERINA'S APTS &amp; STUDIO</span></div>
                    <div class="section-title"><span>Rooms</span></div>
<?php else: ?>
                    <div class="section-subtitle">KATERINA'S APTS &amp; STUDIO</div>
                    <div class="section-title">Rooms</div>
<?php endif; ?>
                </div>
            </div>
            <div class="row">
<?php foreach ($rooms as $key => $room): ?>
                <div class="col-md-4">
                    <div class="item">
                        <div class="position-re o-hidden"> <img src="<?= e(photo_src($room['card_image'], is_upload($room['card_image']))) ?>" <?= photo_size($room['card_image'], is_upload($room['card_image'])) ?> loading="lazy" alt="<?= e($room['name']) ?>"> </div> <span class="category"><a href="booking.php?room=<?= e($key) ?>">Book</a></span>
                        <div class="con">
                            <h6><a href="<?= e($key) ?>.php"><?= e(price_text($room['price'])) ?>€ / Night</a></h6>
                            <h5><a href="<?= e($key) ?>.php"><?= e($room['name']) ?></a></h5>
                            <div class="line"></div>
                            <div class="row facilities">
                                <div class="col col-md-7">
                                    <ul>
                                        <li><i class="flaticon-bed"></i></li>
                                        <li><i class="flaticon-bath"></i></li>
                                        <li><i class="flaticon-kitchen"></i></li>
                                        <li><i class="flaticon-towel"></i></li>
                                    </ul>
                                </div>
                                <div class="col col-md-5 text-right">
                                    <div class="permalink"><a href="<?= e($key) ?>.php">Details <i class="ti-arrow-right"></i></a></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
