<?php /* Slider and description of one room. $key: its key in $rooms. */ $room = $rooms[$key]; ?>
    <!-- Room Page Slider -->
    <header class="header slider">
        <div class="owl-carousel owl-theme">
            <!-- The opacity on the image is made with "data-overlay-dark="number". You can change it using the numbers 0-9. -->
<?php foreach ($room['photos'] as $i => $photo): ?>
            <div class="text-center item bg-img" data-overlay-dark="1" data-background="<?= e(photo_src($photo['image'])) ?>"<?php if ($i === 0): ?> style="background-image: url('<?= e(photo_src($photo['image'])) ?>')"<?php endif; ?>></div>
<?php endforeach; ?>
        </div>
        <!-- arrow down -->
        <div class="arrow bounce text-center">
            <a href="#" data-scroll-nav="1" class=""> <i class="ti-arrow-down"></i> </a>
        </div>
    </header>
    <!-- Room Content -->
    <section class="rooms-page section-padding" data-scroll-index="1">
        <div class="container">
            <!-- project content -->
            <div class="row">
                <div class="col-md-12"> 
                    <span>
                    </span>
                    <div class="section-subtitle">KATERINA'S APTS &amp; STUDIO</div>
                    <h1 class="section-title"><?= e($room['name']) ?></h1>
                </div>
                <div class="col-md-8">
                    <?= rich($room['html'], 'mb-30') ?>

                    <div class="row">
                        <div class="col-md-6">
                            <h6>Check-in</h6>
                            <ul class="list-unstyled page-list mb-30">
                                <li>
                                    <div class="page-list-icon"> <span class="ti-check"></span> </div>
                                    <div class="page-list-text">
                                        <p>Check-in from 3:00 PM - anytime (after 22:00PM please contact us)</p>
                                    </div>
                                </li>
                                <li>
                                    <div class="page-list-icon"> <span class="ti-check"></span> </div>
                                    <div class="page-list-text">
                                        <p>Early check-in subject to availability</p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Check-out</h6>
                            <ul class="list-unstyled page-list mb-30">
                                <li>
                                    <div class="page-list-icon"> <span class="ti-check"></span> </div>
                                    <div class="page-list-text">
                                        <p>Check-out by 11:00 AM</p>
                                    </div>
                                </li>
                                <li>
                                    <div class="page-list-icon"> <span class="ti-check"></span> </div>
                                    <div class="page-list-text">
                                        <p>Express check-out</p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-12">
                            <h6>Pets</h6>
                            <p>Pets not allowed</p>
                        </div>
                        <div class="col-md-12">
                            <div class="butn-dark mt-15 mb-30"> <a href="booking.php?room=<?= e($key) ?>"><span>Book Now</span></a> </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 offset-md-1">
                    <h6>Amenities</h6>
                    <ul class="list-unstyled page-list mb-30">
<?php if ($room['size'] !== ''): ?>
                        <li>
                            <div class="page-list-icon"> <span class="flaticon-clock-1"></span> </div>
                            <div class="page-list-text">
                                <p><?= e($room['size']) ?> room</p>
                            </div>
                        </li>
<?php endif; ?>
                        <li>
                            <div class="page-list-icon"> <span class="flaticon-group"></span> </div>
                            <div class="page-list-text">
                                <p><?= e(persons_text((int) $room['guests'])) ?></p>
                            </div>
                        </li>
<?php foreach ($room['amenities'] as $item): ?>
                        <li>
                            <div class="page-list-icon"> <span class="<?= e($item['icon']) ?>"></span> </div>
                            <div class="page-list-text">
                                <p><?= e($item['text']) ?></p>
                            </div>
                        </li>
<?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>
