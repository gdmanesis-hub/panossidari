<?php
require __DIR__ . '/lib/bootstrap.php';
if (!admin_is_post()) {
    admin_redirect('index.php');
}
admin_require_csrf();
admin_logout();
header('Location: ' . admin_url('login.php'), true, 303);
exit;
