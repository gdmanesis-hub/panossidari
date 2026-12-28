<?php
/** First line of every admin script: require __DIR__ . '/lib/bootstrap.php'; */
require_once dirname(__DIR__, 2) . '/includes/content.php';
require_once ROOT_DIR . '/includes/sanitize.php';
foreach (['auth', 'layout', 'form', 'images', 'schema-form', 'photos', 'schemas', 'settings', 'screen', 'backup'] as $_lib) {
    require_once __DIR__ . "/$_lib.php";
}

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, max-age=0');
header('Referrer-Policy: same-origin');

// content.php fell back to the in-memory seed: nothing can be saved
if ($contentSource !== 'store' || !store_writable()) {
    admin_fatal('Ο φάκελος data/ δεν είναι εγγράψιμος. Επικοινωνήστε με τον διαχειριστή του server ώστε να δοθούν δικαιώματα εγγραφής στον φάκελο data/.', 503);
}

// A failed store_write() never replaces the old file: the owner gets a clear message instead of a blank 500
set_exception_handler(function (Throwable $e): void {
    error_log('admin: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    admin_fatal($e instanceof StoreException
        ? 'Η αποθήκευση απέτυχε (πρόβλημα εγγραφής στον server). Τίποτα δεν χάθηκε από το υπάρχον περιεχόμενο. Πατήστε «Πίσω» στον browser για να επιστρέψετε στη φόρμα με τα στοιχεία σας και δοκιμάστε ξανά.'
        : 'Παρουσιάστηκε απρόσμενο σφάλμα. Πατήστε «Πίσω» στον browser και δοκιμάστε ξανά.');
});
admin_session_start();
