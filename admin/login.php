<?php
require __DIR__ . '/lib/bootstrap.php';

$next = (string) ($_GET['next'] ?? 'index.php');
if (!preg_match('/^[a-z0-9-]+\.php(\?[\w=&%.\-]*)?$/i', $next)) {
    $next = 'index.php'; // only same-folder admin scripts: no open redirect
}
$setup = !admin_has_password();
if ($setup) {
    migrate_seed(); // fallback: normally the first public request seeds; makes sure a setup code exists
} elseif (admin_logged_in()) {
    admin_redirect($next);
}

$errors = [];
if (admin_is_post()) {
    admin_require_csrf();
    if ($setup) {
        $errors = admin_setup((string) ($_POST['code'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? ''));
        if (!$errors) {
            admin_flash('Ο κωδικός ορίστηκε. Καλώς ήρθατε!');
            admin_redirect('index.php');
        }
    } elseif (admin_login((string) ($_POST['password'] ?? ''))) {
        admin_redirect($next);
    } else {
        $errors['password'] = admin_locked()
            ? 'Πολλές αποτυχημένες προσπάθειες. Δοκιμάστε ξανά σε 15 λεπτά.'
            : 'Λάθος κωδικός.';
    }
}
foreach ($errors as $field => $message) {
    form_error($field, $message);
}

admin_header($setup ? 'Πρώτη ρύθμιση' : 'Σύνδεση', '', false);
?>
<form method="post" class="admin-form admin-form--narrow" action="<?= e(admin_url('login.php?next=' . rawurlencode($next))) ?>">
  <?= admin_csrf_field() ?>
  <?php if ($setup): ?>
  <p>Ορίστε τον κωδικό διαχείρισης. Ο <strong>κωδικός εγκατάστασης</strong> βρίσκεται στο αρχείο <code>data/SETUP-CODE.txt</code> στον server (μέσω FTP ή του file manager του hosting).</p>
  <?= f_text('code', 'Κωδικός εγκατάστασης', '', ['required' => true, 'autocomplete' => 'off']) ?>
  <?= f_text('password', 'Νέος κωδικός (τουλάχιστον ' . ADMIN_MIN_PASSWORD . ' χαρακτήρες)', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <?= f_text('password2', 'Επανάληψη κωδικού', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <button class="btn btn--primary" type="submit">Ορισμός κωδικού</button>
  <?php else: ?>
  <?= f_text('password', 'Κωδικός', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
  <button class="btn btn--primary" type="submit">Σύνδεση</button>
  <?php endif; ?>
</form>
<?php admin_footer();
