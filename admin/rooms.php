<?php
require __DIR__ . '/lib/bootstrap.php';
admin_require_login();

$key = query_str('room', 20);
if (!in_array($key, ROOM_KEYS, true)) {
    $key = ROOM_KEYS[0];
}
$tabs = [];
foreach (ROOM_KEYS as $k) {
    $tabs[$k] = ["rooms.php?room=$k", (string) (store_read('rooms')[$k]['name'] ?? $k)];
}
admin_schema_screen(['title' => 'Δωμάτια', 'active' => 'rooms', 'store' => 'rooms', 'key' => $key, 'fields' => room_fields(),
    'prefix' => 'r', 'self' => "rooms.php?room=$key", 'view' => "/$key.php", 'tabs' => $tabs]);
