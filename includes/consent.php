<?php /* Google Analytics with consent: included by foot.php only when an ID is set in the admin. js/consent.js does the work. */ ?>
    <div id="cookie-consent" class="cookie-consent" role="region" aria-label="Cookie consent" data-ga="<?= e(GA4_ID) ?>" hidden>
        <p>We use statistics cookies only with your consent. See our <a href="dp.php#cookies">Cookies Policy</a>.</p>
        <!-- Equal weight for both choices: rejecting must be as easy as accepting -->
        <div class="cookie-consent-actions">
            <button type="button" data-consent="reject">Reject</button>
            <button type="button" data-consent="accept">Accept</button>
        </div>
    </div>
    <script defer src="js/consent.js?v=<?= filemtime(__DIR__ . '/../js/consent.js') ?>"></script>
