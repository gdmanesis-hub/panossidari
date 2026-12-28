<?php
require __DIR__ . '/lib/bootstrap.php';
admin_require_login();

admin_schema_screen(['title' => 'Gallery', 'active' => 'gallery', 'store' => 'gallery', 'key' => null, 'fields' => gallery_fields(),
    'prefix' => 'g', 'self' => 'gallery.php', 'view' => '/gallery.php']);
