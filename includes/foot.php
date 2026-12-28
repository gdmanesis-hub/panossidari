    <!-- Footer -->
    <footer class="footer">
<?php include __DIR__ . '/footer.php'; ?>
    </footer>
<?php if (GA4_ID !== '') { include __DIR__ . '/consent.php'; } ?>
    <!-- Scripts: plugins.js = jQuery, Bootstrap, scrollIt, Waypoints, Owl Carousel, Magnific Popup, Vegas -->
    <script defer src="js/plugins.js?v=<?= filemtime(__DIR__ . '/../js/plugins.js') ?>"></script>
    <script defer src="js/custom.js?v=<?= filemtime(__DIR__ . '/../js/custom.js') ?>"></script>
</body>
</html>
