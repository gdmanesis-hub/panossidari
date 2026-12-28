<?php
$pageKey = 'apt-ground';
include 'includes/head.php';
part('room-page', ['key' => $pageKey]);
part('rooms', ['dark' => true]);
part('extras', ['dark' => false]);
include 'includes/foot.php';
