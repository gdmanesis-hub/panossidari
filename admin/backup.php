<?php
require __DIR__ . '/lib/bootstrap.php'; // also loads lib/backup.php
admin_require_login(); // every POST below is CSRF-checked here

$op = admin_is_post() ? post_str('op', 20) : '';
if ($op === 'download' || $op === 'upload') {
    @set_time_limit(300); // a zip with many images takes a while to build or to verify
}

if ($op === 'download') {
    $stamp = date('Ymd-His');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, max-age=0');
    if (class_exists('ZipArchive')) {
        $tmp = tempnam(sys_get_temp_dir(), 'ktb');
        try {
            backup_zip_write($tmp);
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="katerinas-backup-' . $stamp . '.zip"');
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
        } finally {
            @unlink($tmp);
        }
    } else {
        // Host without the zip extension: content only (no images)
        $json = backup_json();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="katerinas-backup-' . $stamp . '.json"');
        header('Content-Length: ' . strlen($json));
        echo $json;
    }
    exit;
}

if ($op === 'upload') {
    $file = uploaded_files('backup')[0] ?? ['error' => UPLOAD_ERR_NO_FILE];
    try {
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new BackupException(backup_upload_error((int) $file['error']));
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            throw new BackupException('Μη έγκυρο αρχείο.');
        }
        $result = backup_apply(backup_parse_file((string) $file['tmp_name'])); // StoreException goes to the handler
    } catch (BackupException $e) {
        admin_flash($e->getMessage(), 'error');
        admin_redirect('backup.php');
    }
    store_alerts_clear();
    $labels = array_map(fn ($n) => ADMIN_STORE_LABELS[$n] ?? $n, $result['restored']);
    admin_flash($labels
        ? 'Έγινε επαναφορά από το αντίγραφο: ' . implode(', ', $labels) . '. Η προηγούμενη κατάσταση κάθε ενότητας κρατήθηκε ως νέα έκδοση και μπορεί να επανέλθει από τη λίστα παρακάτω.'
            . ($result['images'] ? ' Επανήλθαν ' . $result['images'] . ' αρχεία εικόνων.' : '')
        : 'Το αντίγραφο είναι ίδιο με το τωρινό περιεχόμενο· δεν άλλαξε τίποτα.'
            . ($result['images'] ? ' Επανήλθαν ' . $result['images'] . ' αρχεία εικόνων.' : ''));
    admin_redirect('backup.php');
}

if ($op === 'restore') {
    $name = post_str('name', 30);
    if (!in_array($name, BACKUP_STORES, true)) {
        admin_fatal('Μη έγκυρο αρχείο.', 400);
    }
    try {
        store_restore($name, post_str('id', 40));
        store_alerts_clear();
        admin_flash('Έγινε επαναφορά: ' . (ADMIN_STORE_LABELS[$name] ?? $name) . '. Η προηγούμενη κατάσταση κρατήθηκε ως νέα έκδοση.');
    } catch (StoreException $e) {
        error_log('admin: version restore failed: ' . $e->getMessage());
        admin_flash('Η επαναφορά απέτυχε: η έκδοση δεν βρέθηκε ή δεν διαβάζεται.', 'error');
    }
    admin_redirect('backup.php');
}

if ($op === 'gc') {
    $n = image_gc();
    admin_flash($n ? "Διαγράφηκαν $n εικόνες που δεν χρησιμοποιούνται πουθενά." : 'Δεν βρέθηκαν αχρησιμοποίητες εικόνες.');
    admin_redirect('backup.php');
}

admin_header('Αντίγραφα ασφαλείας', 'backup');
$zip = class_exists('ZipArchive');
?>
<h2>Λήψη αντιγράφου</h2>
<form method="post" action="<?= e(admin_url('backup.php')) ?>">
  <?= admin_csrf_field() ?>
  <button class="btn btn--primary" type="submit" name="op" value="download"><?= $zip ? 'Λήψη αντιγράφου (όλο το περιεχόμενο και οι εικόνες)' : 'Λήψη αντιγράφου (κείμενα και ρυθμίσεις)' ?></button>
</form>
<?php if (!$zip): ?><p class="help">Ο server δεν υποστηρίζει zip: το αντίγραφο (.json) περιέχει μόνο τα κείμενα και τις ρυθμίσεις, χωρίς τις εικόνες.</p><?php endif; ?>
<?php if ($zip && array_sum(array_map('filesize', glob(DATA_DIR . '/uploads/*') ?: [])) > 0.95 * backup_max_upload()): ?>
<div class="notice notice--info">Οι φωτογραφίες ξεπερνούν το όριο επαναφοράς (<?= e(image_size_label(backup_max_upload())) ?>): το αντίγραφο δεν θα μπορεί να ανέβει από εδώ. Κάντε πρώτα «Καθαρισμό αχρησιμοποίητων εικόνων» παρακάτω ή κρατήστε και τον φάκελο data/uploads/ μέσω FTP.</div>
<?php endif; ?>
<p class="help">Το αντίγραφο δεν περιέχει τον κωδικό διαχείρισης.</p>

<h2>Επαναφορά από αντίγραφο</h2>
<form method="post" action="<?= e(admin_url('backup.php')) ?>" enctype="multipart/form-data" class="admin-form">
  <?= admin_csrf_field() ?>
  <div class="field">
    <label for="f-backup">Αρχείο αντιγράφου (<?= $zip ? '.zip ή .json' : '.json' ?>)</label>
    <input type="file" id="f-backup" name="backup" accept="<?= $zip ? '.zip,.json,application/zip,application/json' : '.json,application/json' ?>" required aria-describedby="f-backup-help">
    <p class="help" id="f-backup-help">Αντικαθιστά το περιεχόμενο με αυτό του αντιγράφου. Η τωρινή κατάσταση κάθε ενότητας κρατιέται ως νέα έκδοση, οπότε η επαναφορά αναιρείται από τη λίστα παρακάτω. Ο κωδικός διαχείρισης δεν αλλάζει. Μέγιστο μέγεθος αρχείου: <?= e(image_size_label(backup_max_upload())) ?>.</p>
  </div>
  <div class="form-actions"><button class="btn btn--primary" type="submit" name="op" value="upload" data-confirm="Επαναφορά όλου του περιεχομένου από το αντίγραφο;">Επαναφορά από αντίγραφο</button></div>
</form>

<h2>Προηγούμενες εκδόσεις</h2>
<p class="help">Κάθε αποθήκευση κρατά αυτόματα τις <?= STORE_HISTORY_KEEP ?> προηγούμενες εκδόσεις κάθε ενότητας. Η επαναφορά δεν σβήνει τίποτα: η τωρινή κατάσταση κρατιέται ως νέα έκδοση.</p>
<?php foreach (ADMIN_STORE_LABELS as $name => $label): $history = store_history($name); ?>
<h3><?= e($label) ?></h3>
<?php if (!$history): ?><p class="help">Δεν υπάρχουν προηγούμενες εκδόσεις.</p><?php else: ?>
<table class="table"><tbody>
  <?php foreach ($history as $h): ?>
  <tr>
    <td>Έκδοση πριν από την αποθήκευση της <?= e(date('d/m/Y H:i:s', $h['saved_at'])) ?></td>
    <td><?= e(number_format($h['bytes'] / 1024, 1, ',', '.')) ?> KB</td>
    <td><form method="post" action="<?= e(admin_url('backup.php')) ?>"><?= admin_csrf_field() ?><input type="hidden" name="name" value="<?= e($name) ?>"><input type="hidden" name="id" value="<?= e($h['id']) ?>">
      <button class="btn btn--ghost btn--small" type="submit" name="op" value="restore" data-confirm="Επαναφορά αυτής της έκδοσης για «<?= e($label) ?>»;">Επαναφορά</button></form></td>
  </tr>
  <?php endforeach; ?>
</tbody></table>
<?php endif; endforeach; ?>

<h2>Εικόνες</h2>
<form method="post" action="<?= e(admin_url('backup.php')) ?>"><?= admin_csrf_field() ?>
  <p class="help">Διαγράφει μόνο εικόνες που δεν χρησιμοποιούνται ούτε στο τωρινό περιεχόμενο ούτε σε καμία αποθηκευμένη έκδοση.</p>
  <button class="btn btn--ghost" type="submit" name="op" value="gc" data-confirm="Διαγραφή αχρησιμοποίητων εικόνων;">Καθαρισμός αχρησιμοποίητων εικόνων</button>
</form>
<?php admin_footer();
