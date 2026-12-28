<?php
$pageTitle = 'Contact - Katerina\'s Apartments, Sidari, Corfu';
$pageDescription = 'Contact Katerina\'s Apartments & Studios in Sidari, Corfu, with any question about your stay. Phone, email and map.';
include 'includes/head.php';
?>
    <!-- Header Banner -->
    <div class="banner-header section-padding valign bg-img bg-fixed" data-overlay-dark="1" data-background="img/slider/studios-apts-in-sidari-corfu.webp">
        <div class="container">
            <div class="row">
                <div class="col-md-12 text-left caption mt-90">
                    <h5>Get in touch</h5>
                    <h1>Contact Us</h1>
                </div>
            </div>
        </div>
    </div>
    <!-- Contact -->
    <section class="contact section-padding">
        <div class="container">
            <div class="row mb-90">
                <div class="col-md-6 mb-60">
                    <h3>KATERINA'S APARTMENTS &amp; STUDIO</h3>
                    <p>Just 500m from Canal' d' amour and 1km from Sidari, the touristic centre, you can enjoy a convenient location as well as a peaceful getaway.</p>
                    <div class="reservations mb-30">
                        <div class="icon"><span class="flaticon-envelope"></span></div>
                        <div class="text">
                            <p>Reservation</p> <a href="mailto:info@katerinaaptssidari.com">info[at]katerinaaptssidari.com</a>
                        </div>
                    </div>
                    <div class="reservations mb-30">
                        <div class="icon"><span class="flaticon-call"></span></div>
                        <div class="text">
                            <p>Info</p> 
                            <a href="tel:+306979011943">+30 6979 011 943</a>
                        </div>
                    </div>
                    <div class="reservations">
                        <div class="icon"><span class="flaticon-location-pin"></span></div>
                        <div class="text">
                            <p>Address</p>
                             Melitsa, 490 81 Sidari, Corfu
                           <br>
                      Greece</div>
                    </div>
                </div>
                <div class="col-md-5 mb-30 offset-md-1">
                    <h3>Get in touch</h3>
                    <form method="post" class="contact__form" action="mail.php">
                        <!-- form message -->
                        <div class="row">
                            <div class="col-12">
                                <div class="alert alert-success contact__msg" style="display: none" role="alert"> Your message was sent successfully. </div>
                            </div>
                        </div>
                        <!-- honeypot: hidden from people, see mail.php -->
                        <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                        <!-- form elements -->
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <input name="name" aria-label="Your name" type="text" placeholder="Your Name *" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <input name="email" aria-label="Your email" type="email" placeholder="Your Email *" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <input name="phone" aria-label="Your phone number" type="text" placeholder="Your Number *" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <input name="subject" aria-label="Subject" type="text" placeholder="Subject *" required>
                            </div>
                            <div class="col-md-12 form-group">
                                <textarea name="message" aria-label="Message" id="message" cols="30" rows="4" placeholder="Message *" required></textarea>
                            </div>
                            <div class="col-md-12">
                                <button type="submit" class="btn-form2-submit">Send Message</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Map Section -->
            <div class="row">
                <div class="col-md-12 map animate-box" data-animate-effect="fadeInUp">
                    <iframe title="Map: Katerina's Apartments, Sidari" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d766.3923797084695!2d19.696005169635242!3d39.79421512865714!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x270a7a70b5a0de79%3A0x926ecc9088f47884!2sKaterina&#39;s%20Apartments!5e0!3m2!1sel!2sgr!4v1739811564719!5m2!1sel!2sgr" width="100%" height="600" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </div>
    </section>
<?php include 'includes/foot.php'; ?>
