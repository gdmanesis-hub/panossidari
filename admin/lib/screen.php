<?php
/** One schema form per screen: used by rooms.php, pages.php and gallery.php. */

/**
 * Stores $data. Writes only when it differs from what is stored, so an unchanged save adds no history version.
 * With $key only that part of the store is replaced. Returns whether it wrote.
 */
function store_save(string $store, array $data, ?string $key = null): bool
{
    $all = store_read($store);
    $new = $key === null ? $data : array_replace($all, [$key => $data]); // keeps the key order
    if ($new === $all) {
        return false;
    }
    store_write($store, $new);
    return true;
}

/**
 * @param array $s title, active (nav key), store, key (part of the store, or null), fields, prefix, self (admin script
 *                 with query), view (public path), tabs [key => [script, label]] with the current key in 'key'
 */
function admin_schema_screen(array $s): void
{
    $all = store_read($s['store']);
    $stored = $s['key'] === null ? $all : ($all[$s['key']] ?? []);
    $data = $stored;
    if (admin_is_post()) {
        $data = schema_form_submit($s['fields'], $s['prefix'], $stored);
        if (isset(form_errors()[SCHEMA_END_FIELD])) {
            admin_flash(form_errors()[SCHEMA_END_FIELD], 'error');
        }
        if (!form_has_errors()) {
            try {
                $changed = store_save($s['store'], $data, $s['key']);
            } catch (StoreException $e) {
                form_discard_uploads();
                throw $e;
            }
            admin_flash($changed ? 'Αποθηκεύτηκε.' : 'Δεν υπήρξαν αλλαγές.');
            admin_redirect($s['self']);
        }
        form_discard_uploads();
    }
    admin_header($s['title'], $s['active']);
    if (!empty($s['tabs'])) {
        echo '<nav class="tabs" aria-label="' . e($s['title']) . '">';
        foreach ($s['tabs'] as $k => [$script, $label]) {
            echo '<a href="' . e(admin_url($script)) . '"' . ($k === $s['key'] ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
        }
        echo '</nav>';
    }
    echo '<p><a href="' . e(url($s['view'])) . '" target="_blank" rel="noopener">Προβολή στον ιστότοπο ↗</a></p>';
    echo form_open(true, admin_url($s['self'])) . schema_render($s['fields'], $data, $s['prefix']) . schema_end_marker($stored) . form_close();
    admin_footer();
}
