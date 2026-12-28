<?php
test('htaccess: internal folders deny every request on their own too', function () {
    foreach (['admin/lib', 'includes', 'tools', 'tests', 'docs'] as $dir) {
        assert_contains('Require all denied', (string) @file_get_contents(ROOT_DIR . "/$dir/.htaccess"), $dir);
    }
});
