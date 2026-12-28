<?php
$pageTitle = 'Book Your Stay - Katerina\'s Apartments, Sidari, Corfu';
$pageDescription = 'Send a booking request for a studio or apartment at Katerina\'s Apartments in Sidari, Corfu. We check availability and reply to you.';
$rooms = require __DIR__ . '/includes/rooms.php';
$selected = $_GET['room'] ?? '';
$today = new DateTimeImmutable('now', new DateTimeZone('Europe/Athens'));
$maxGuests = max(array_column($rooms, 'guests'));
include 'includes/head.php';
?>
    <!-- Header Banner -->
    <div class="banner-header section-padding valign bg-img bg-fixed" data-overlay-dark="1" data-background="img/slider/studios-apts-in-sidari-corfu.webp">
        <div class="container">
            <div class="row">
                <div class="col-md-12 text-left caption mt-90">
                    <h5>Reservations</h5>
                    <h1>Book Your Stay</h1>
                </div>
            </div>
        </div>
    </div>
    <!-- Booking request -->
    <section class="contact section-padding">
        <div class="container">
            <div class="row">
                <div class="col-md-7 mb-60">
                    <h2 class="booking-title">Booking request</h2>
                    <p>This is a request, not a confirmed booking. We will check availability and reply to you.</p>
                    <form method="post" class="contact__form booking__form" action="booking-mail.php">
                        <!-- honeypot: hidden from people, see includes/mailer.php -->
                        <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                        <div class="row">
                            <div class="col-md-12 form-group">
                                <label for="room">Room type *</label>
                                <select id="room" name="room" required>
                                    <option value="">Choose a room</option>
<?php foreach ($rooms as $key => $room): ?>
                                    <option value="<?= $key ?>" data-guests="<?= $room['guests'] ?>"<?= $key === $selected ? ' selected' : '' ?>><?= htmlspecialchars($room['name']) ?> (up to <?= $room['guests'] ?> guests)</option>
<?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="checkin">Check-in *</label>
                                <input id="checkin" name="checkin" type="date" min="<?= $today->format('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="checkout">Check-out *</label>
                                <input id="checkout" name="checkout" type="date" min="<?= $today->modify('+1 day')->format('Y-m-d') ?>" required>
                            </div>
                            <div class="col-6 form-group">
                                <label for="adults">Adults *</label>
                                <select id="adults" name="adults" required>
<?php for ($i = 1; $i <= $maxGuests; $i++): ?>
                                    <option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option>
<?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-6 form-group">
                                <label for="children">Children</label>
                                <select id="children" name="children">
<?php for ($i = 0; $i < $maxGuests; $i++): ?>
                                    <option><?= $i ?></option>
<?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="name">Your name *</label>
                                <input id="name" name="name" type="text" maxlength="100" autocomplete="name" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="email">Your email *</label>
                                <input id="email" name="email" type="email" maxlength="200" autocomplete="email" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="phone">Your phone number *</label>
                                <input id="phone" name="phone" type="tel" maxlength="50" autocomplete="tel" required>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="message">Message</label>
                                <textarea id="message" name="message" rows="4" maxlength="5000"></textarea>
                            </div>
                            <div class="col-md-12">
                                <div class="alert alert-success contact__msg" style="display: none" role="alert"></div>
                                <button type="submit" class="btn-form2-submit">Send Request</button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-md-4 offset-md-1 mb-30">
                    <h2 class="booking-title">Good to know</h2>
                    <ul class="list-unstyled page-list mb-30">
                        <li>
                            <div class="page-list-icon"> <span class="ti-check"></span> </div>
                            <div class="page-list-text"><p>Check-in from 3:00 PM (after 10:00 PM please contact us)</p></div>
                        </li>
                        <li>
                            <div class="page-list-icon"> <span class="ti-check"></span> </div>
                            <div class="page-list-text"><p>Check-out by 11:00 AM</p></div>
                        </li>
                        <li>
                            <div class="page-list-icon"> <span class="ti-check"></span> </div>
                            <div class="page-list-text"><p>Pets not allowed</p></div>
                        </li>
                    </ul>
                    <div class="reservations mb-30">
                        <div class="icon"><span class="flaticon-call"></span></div>
                        <div class="text">
                            <p>Phone</p> <a href="tel:+306979011943">+30 6979 011 943</a>
                        </div>
                    </div>
                    <div class="reservations">
                        <div class="icon"><span class="flaticon-envelope"></span></div>
                        <div class="text">
                            <p>Email</p> <a href="mailto:info@katerinaaptssidari.com">info[at]katerinaaptssidari.com</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php include 'includes/foot.php'; ?>
