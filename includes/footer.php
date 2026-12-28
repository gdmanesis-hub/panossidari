<div class="footer-top">
            <div class="container">
                <div class="row">
                    <div class="col-md-4">
                        <div class="footer-column footer-about">
                            <h3 class="footer-title">About Katerina's Apts</h3>
                            <p class="footer-about-text"><?= e($pages['about']['footer_text']) ?></p> 
                        </div>
                    </div>
                    <div class="col-md-3 offset-md-1">
                        <div class="footer-column footer-explore clearfix">
                            <h3 class="footer-title">Explore</h3>
                            <ul class="footer-explore-list list-unstyled">
                                <li><a href="index.php">Home</a></li>
                                <li><a href="about.php">About</a></li>
                                <li><a href="gallery.php">Gallery</a></li>
                                <li><a href="contact.php">Contact</a></li>
                                <li><a href="dp.php">Privacy Policy</a></li>
                                <li><a href="dp.php#cookies">Cookies Policy</a></li>
<?php if (GA4_ID !== ''): ?>
                                <li><a href="#" data-consent-reset>Cookie Settings</a></li>
<?php endif; ?>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="footer-column footer-contact">
                            <h3 class="footer-title">Contact</h3>
                            <p class="footer-contact-text"><?= e(CONTACT_ADDRESS) ?><br><?= e(CONTACT_COUNTRY) ?></p>
                            <div class="footer-contact-info">
                                <p class="footer-contact-phone"><span class="flaticon-call"></span><a href="tel:<?= e(CONTACT_PHONE_INTL) ?>"><?= e(CONTACT_PHONE) ?></a></p>
                                <p class="footer-contact-mail"><?= e(email_shown()) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <div class="row">
                    <div class="col-md-12">
                        <div class="footer-bottom-inner">
                            <p class="footer-bottom-copy-right">© Copyright <?= date('Y') ?> Katerina Apartments</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>