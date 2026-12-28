<?php
require __DIR__ . '/lib/bootstrap.php'; // also loads schema-form.php, schemas.php and settings.php
admin_require_login();

$fields = settings_fields();
$stored = store_read('settings');
$data = $stored;
$op = post_str('op', 20);

if (admin_is_post() && $op === 'password') {
    $pw = fn (string $k) => is_string(post_value("pw.$k")) ? (string) post_value("pw.$k") : ''; // never trimmed
    $errors = admin_change_password($pw('current'), $pw('password'), $pw('password2'));
    foreach ($errors as $k => $m) {
        form_error("pw.$k", $m);
    }
    if (!$errors) {
        admin_flash('Ο κωδικός άλλαξε.');
        admin_redirect('settings.php');
    }
} elseif (admin_is_post()) {
    $data = settings_submit($stored);
    if (isset(form_errors()[SCHEMA_END_FIELD])) {
        admin_flash(form_errors()[SCHEMA_END_FIELD], 'error');
    }
    if (!form_has_errors()) {
        try {
            $changed = store_save('settings', $data);
        } catch (StoreException $e) {
            form_discard_uploads();
            throw $e;
        }
        admin_flash($changed ? 'Αποθηκεύτηκε.' : 'Δεν υπήρξαν αλλαγές.');
        admin_redirect('settings.php');
    }
    form_discard_uploads();
}

admin_header('Ρυθμίσεις', 'settings');
// form_open() announces errors of any form on the page: only the form that was submitted gets the notice
$settingsErrors = form_has_errors('s.') || isset(form_errors()[SCHEMA_END_FIELD]);
?>
<p><a href="<?= e(url('/contact.php')) ?>" target="_blank" rel="noopener">Προβολή σελίδας επικοινωνίας ↗</a></p>
<form method="post" class="admin-form" data-dirty-check novalidate>
  <?= admin_csrf_field() ?>
  <?php if ($settingsErrors): ?><div class="notice notice--error" role="alert">Η αποθήκευση δεν έγινε: διορθώστε τα πεδία με κόκκινο.</div><?php endif; ?>
  <?= schema_render($fields, $data, 's') . schema_end_marker($stored) ?>
  <div class="form-actions"><button class="btn btn--primary" type="submit" name="op" value="save">Αποθήκευση</button></div>
</form>

<h2 id="password">Αλλαγή κωδικού διαχείρισης</h2>
<form method="post" class="admin-form" action="<?= e(admin_url('settings.php#password')) ?>" novalidate>
  <?= admin_csrf_field() ?>
  <?php if (form_has_errors('pw.')): ?><div class="notice notice--error" role="alert">Ο κωδικός δεν άλλαξε: διορθώστε τα πεδία με κόκκινο.</div><?php endif; ?>
  <input type="text" name="username" value="admin" autocomplete="username" hidden>
  <?= f_text('pw.current', 'Τρέχων κωδικός', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
  <?= f_text('pw.password', 'Νέος κωδικός (τουλάχιστον ' . ADMIN_MIN_PASSWORD . ' χαρακτήρες)', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <?= f_text('pw.password2', 'Επανάληψη νέου κωδικού', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <div class="form-actions"><button class="btn btn--primary" type="submit" name="op" value="password">Αλλαγή κωδικού</button></div>
</form>
<?php admin_footer();
