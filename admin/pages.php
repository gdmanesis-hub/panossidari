<?php
require __DIR__ . '/lib/bootstrap.php';
admin_require_login();

$schemas = page_schemas();
$key = query_str('page', 20);
if (!isset($schemas[$key])) {
    $key = 'home';
}
$tabs = [];
foreach ($schemas as $k => $s) {
    $tabs[$k] = ["pages.php?page=$k", $s['label']];
}
admin_schema_screen(['title' => 'Κείμενα', 'active' => 'pages', 'store' => 'pages', 'key' => $key, 'fields' => $schemas[$key]['fields'],
    'prefix' => 'p', 'self' => "pages.php?page=$key", 'view' => $schemas[$key]['view'], 'tabs' => $tabs]);
