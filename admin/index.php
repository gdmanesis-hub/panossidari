<?php
require __DIR__ . '/lib/bootstrap.php';
admin_require_login();

if (admin_is_post() && post_str('op', 20) === 'clear_alerts') {
    store_alerts_clear();
    admin_flash('Οι ειδοποιήσεις διαγράφηκαν.');
    admin_redirect('index.php');
}

$changes = [];
foreach (ADMIN_STORE_LABELS as $name => $label) {
    if (store_exists($name)) {
        $changes[] = [filemtime(store_path($name)), $label];
    }
}
rsort($changes);

admin_header('Πίνακας', 'index');
?>
<div class="cards">
  <?php foreach (store_read('rooms') as $key => $room): ?>
  <a class="card" href="<?= e(admin_url('rooms.php?room=' . $key)) ?>"><strong><?= e(price_text($room['price'])) ?>€</strong><span><?= e($room['name']) ?></span></a>
  <?php endforeach; ?>
  <a class="card" href="<?= e(admin_url('gallery.php')) ?>"><strong><?= count(store_read('gallery')['items'] ?? []) ?></strong><span>Φωτογραφίες στο Gallery</span></a>
</div>
<?php if (store_alerts()): ?>
<form method="post"><?= admin_csrf_field() ?><button class="btn btn--ghost" name="op" value="clear_alerts">Απόκρυψη ειδοποιήσεων</button></form>
<?php endif; ?>
<p class="help">Τα αιτήματα κράτησης έρχονται στο email <?= e(CONTACT_EMAIL) ?>. Αλλάζει από τις <a href="<?= e(admin_url('settings.php')) ?>">Ρυθμίσεις</a>.</p>
<h2>Τελευταίες αλλαγές</h2>
<table class="table"><tbody>
<?php foreach ($changes as [$t, $label]): ?>
  <tr><td><?= e($label) ?></td><td><?= e(date('d/m/Y H:i', $t)) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php admin_footer();
