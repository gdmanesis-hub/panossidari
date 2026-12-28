<?php
/**
 * Schema-driven forms. A field is ['key', 'type', 'label', 'required'?, 'max'?, 'help'?, 'counter'?, 'rows'?,
 *   'fields' (object/group/list), 'count' (group), 'id_prefix' (list), 'item_label', 'options' (select), 'default'].
 * Types: text, textarea, url, number ('min'/'max' = range, stored as float or null), rich, image, checkbox, select,
 *   object, group (fixed count), list (variable), photos (see lib/photos.php).
 *
 * List rows come back from schema_read() in POSTED order, each carrying the transient markers __order and __remove,
 * so an error re-render lines row i up with stored row i again on the next submit. schema_finalize() (only once
 * there are no errors) sorts, drops removed rows and strips the markers. schema_form_submit() does both steps.
 *
 * schema_read() starts from the stored data and overwrites only the schema's keys, so key order, unknown keys
 * (ids…) and value types survive: posting a form back unchanged reads back data identical to what is stored.
 */

/**
 * Hidden field rendered last in a schema form, holding a fingerprint of the stored data. Missing: PHP dropped fields
 * (max_input_vars). Different: the content was saved from another tab since, and list rows no longer line up.
 */
const SCHEMA_END_FIELD = '__end';
/** Upper bound on posted rows per list (protects against huge injected arrays). */
const SCHEMA_MAX_ROWS = 200;

function schema_path(string $prefix, string $key): string
{
    return $prefix === '' ? $key : "$prefix.$key";
}

function schema_fingerprint(array $stored): string
{
    return md5((string) json_encode($stored));
}

/** $stored: the data in the store, also when the form shows rejected input. */
function schema_end_marker(array $stored): string
{
    return '<input type="hidden" name="' . SCHEMA_END_FIELD . '" value="' . schema_fingerprint($stored) . '">';
}

/**
 * One submit of a schema form: nothing is read from a cut-short or outdated POST (the stored data is returned with an error on
 * SCHEMA_END_FIELD); otherwise the posted data, finalised when there are no errors and left with row markers
 * (for the re-render) when there are.
 */
function schema_form_submit(array $fields, string $prefix, array $stored): array
{
    $marker = post_str(SCHEMA_END_FIELD, 40);
    if ($marker !== schema_fingerprint($stored)) {
        form_error(SCHEMA_END_FIELD, $marker === ''
            ? 'Η φόρμα δεν στάλθηκε ολόκληρη και δεν αποθηκεύτηκε. Δοκιμάστε ξανά.'
            : 'Το περιεχόμενο άλλαξε στο μεταξύ (π.χ. από άλλη καρτέλα) και οι αλλαγές σας δεν αποθηκεύτηκαν. Εμφανίζεται η τωρινή έκδοση: κάντε τις αλλαγές ξανά.');
        return $stored;
    }
    $data = schema_read($fields, $prefix, $stored);
    // On errors this request's uploads are discarded: show the images they replaced again
    return form_has_errors() ? form_restore_replaced_images(photos_drop_discarded($fields, $data)) : schema_finalize($fields, $data);
}

/** Sorts list rows by __order (stable), drops rows marked __remove and strips the markers, at every depth. */
function schema_finalize(array $fields, array $data): array
{
    foreach ($fields as $f) {
        $k = $f['key'];
        if (!isset($data[$k]) || !is_array($data[$k])) {
            continue;
        }
        switch ($f['type']) {
            case 'object':
                $data[$k] = schema_finalize($f['fields'], $data[$k]);
                break;
            case 'group':
                $data[$k] = array_map(fn ($it) => is_array($it) ? schema_finalize($f['fields'], $it) : $it, $data[$k]);
                break;
            case 'list':
            case 'photos':
                $rows = [];
                foreach (array_values($data[$k]) as $i => $it) {
                    if (!is_array($it) || !empty($it['__remove'])) {
                        continue;
                    }
                    $order = $it['__order'] ?? null;
                    unset($it['__order'], $it['__remove']);
                    $rows[] = [is_int($order) ? $order : PHP_INT_MAX, $i, schema_finalize(schema_row_fields($f), $it)];
                }
                usort($rows, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
                $data[$k] = array_column($rows, 2);
                break;
        }
    }
    return $data;
}

function schema_render(array $fields, array $data, string $prefix): string
{
    $html = '';
    foreach ($fields as $f) {
        $path = schema_path($prefix, $f['key']);
        $value = $data[$f['key']] ?? null;
        $html .= match ($f['type']) {
            'text' => f_text($path, $f['label'], (string) ($value ?? ''), $f),
            'url' => f_text($path, $f['label'], (string) ($value ?? ''), ['type' => 'url', 'placeholder' => 'https://'] + $f),
            'number' => f_text($path, $f['label'], schema_number_text($value), ['inputmode' => 'decimal'] + array_diff_key($f, ['min' => 1, 'max' => 1, 'type' => 1])),
            'textarea' => f_textarea($path, $f['label'], (string) ($value ?? ''), $f),
            // Never echo unsanitised HTML into the editor, also on error re-renders
            'rich' => f_rich($path, $f['label'], sanitize_html((string) ($value ?? '')), $f),
            'select' => f_select($path, $f['label'], $f['options'], is_string($value) ? $value : null, ['placeholder' => '— Επιλέξτε —'] + $f),
            'image' => f_image($path, $f['label'], is_string($value) ? $value : '', ['help' => schema_image_help($f)] + $f),
            'checkbox' => f_checkbox($path, $f['label'], $value === null ? (bool) ($f['default'] ?? false) : (bool) $value, $f),
            'object' => '<fieldset class="group"><legend>' . e($f['label']) . '</legend>' . schema_render($f['fields'], (array) $value, $path) . '</fieldset>',
            'group' => schema_render_items($f, array_slice(array_values((array) $value), 0, $f['count']), $path, false),
            'list' => schema_render_items($f, array_values((array) $value), $path, true),
            'photos' => photos_render($f, array_values((array) $value), $path),
        };
    }
    return $html;
}

/** Field help plus the accepted formats and the real upload limit of this server. */
function schema_image_help(array $f): string
{
    $limits = 'JPG, PNG ή WebP έως ' . image_size_label(image_max_bytes()) . '. Η εικόνα προσαρμόζεται αυτόματα.';
    if (form_has_errors()) {
        $limits .= ' Αν η αποθήκευση απέτυχε, επιλέξτε ξανά τη νέα εικόνα.';
    }
    return !empty($f['help']) ? $f['help'] . ' ' . $limits : $limits;
}

function schema_render_items(array $f, array $items, string $path, bool $variable): string
{
    $html = '<fieldset class="group"' . ($variable ? ' data-repeater' : '') . '><legend>' . e($f['label']) . '</legend>'
        . (!empty($f['help']) ? '<p class="help">' . e($f['help']) . '</p>' : '');
    if ($variable && empty($f['no_blank'])) {
        $items[] = null; // one blank row for adding
    }
    foreach ($items as $i => $item) {
        $blank = $item === null;
        $html .= '<div class="item' . ($blank ? ' item--new' : '') . '"' . ($variable ? ($blank ? ' data-item-new' : ' data-item') : '') . '><p class="item__title">'
            . ($blank ? 'Νέο στοιχείο (συμπληρώστε για προσθήκη)' : e(($f['item_label'] ?? 'Στοιχείο') . ' ' . ($i + 1))) . '</p>'
            . schema_render($f['fields'], (array) $item, "$path.$i");
        if ($variable && !$blank) {
            // After a rejected save the row still carries the order and removal that were chosen
            // (an invalid order comes back empty: it sorts last, as it did)
            $order = array_key_exists('__order', $item) ? (is_int($item['__order']) ? (string) $item['__order'] : '') : (string) ($i + 1);
            $html .= '<div class="item__controls" data-item-controls>'
                . f_text("$path.$i.__order", 'Σειρά', $order, ['type' => 'number', 'inputmode' => 'numeric'])
                . f_checkbox("$path.$i.__remove", 'Διαγραφή', !empty($item['__remove'])) . '</div>';
        }
        $html .= '</div>';
    }
    return $html . '</fieldset>';
}

/** Posted text: no NUL bytes, LF line breaks (browsers send CRLF), trimmed, at most $max characters. */
function schema_post_text(string $path, int $max): string
{
    $v = post_value($path);
    return is_string($v) ? mb_substr(trim(str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $v)), 0, $max) : '';
}

/** New data for $fields from $_POST/$_FILES; errors via form_error(). Keys not in the schema (ids…) survive from $old. */
function schema_read(array $fields, string $prefix, array $old = []): array
{
    $out = $old;
    foreach ($fields as $f) {
        $path = schema_path($prefix, $f['key']);
        $required = !empty($f['required']);
        $prev = $old[$f['key']] ?? null;
        switch ($f['type']) {
            case 'text':
            case 'textarea':
                $v = schema_post_text($path, (int) ($f['max'] ?? 1000));
                if ($required && $v === '') form_error($path, 'Υποχρεωτικό πεδίο.');
                $out[$f['key']] = $v;
                break;
            case 'url':
                $v = schema_post_text($path, 500);
                if ($v !== '' && !preg_match('#^https?://[^\s/?\#]+[^\s]*$#i', $v)) form_error($path, 'Η διεύθυνση πρέπει να ξεκινά με http:// ή https://');
                if ($required && $v === '') form_error($path, 'Υποχρεωτικό πεδίο.');
                $out[$f['key']] = $v;
                break;
            case 'number':
                $out[$f['key']] = schema_read_number($f, $path, $prev);
                break;
            case 'rich':
                $raw = post_value($path);
                $v = sanitize_html(is_string($raw) ? str_replace(["\r\n", "\r"], "\n", $raw) : '');
                if (mb_strlen($v) > SANITIZE_MAX_LENGTH) form_error($path, 'Το κείμενο είναι πολύ μεγάλο.');
                if ($required && $v === '') form_error($path, 'Υποχρεωτικό πεδίο.');
                $out[$f['key']] = $v;
                break;
            case 'select':
                $v = post_str($path, 100);
                if ($v !== '' && !isset($f['options'][$v])) {
                    form_error($path, 'Μη έγκυρη επιλογή.');
                    $v = '';
                } elseif ($required && $v === '') {
                    form_error($path, 'Επιλέξτε μία τιμή.');
                }
                $out[$f['key']] = $v;
                break;
            case 'image':
                $out[$f['key']] = form_read_image($path, $required);
                break;
            case 'checkbox':
                $out[$f['key']] = post_bool($path);
                break;
            case 'object':
            case 'group':
            case 'list':
            case 'photos':
                // A cut or tampered POST must not silently empty stored content
                if (!is_array(post_value($path)) && !empty($prev)) {
                    form_error($path, 'Τα δεδομένα της φόρμας δεν είναι έγκυρα. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.');
                    break;
                }
                if ($f['type'] === 'object') {
                    $out[$f['key']] = schema_read($f['fields'], $path, (array) $prev);
                } elseif ($f['type'] === 'list') {
                    $out[$f['key']] = schema_read_list($f, $path, array_values((array) $prev));
                } elseif ($f['type'] === 'photos') {
                    $out[$f['key']] = photos_read($f, $path, array_values((array) $prev));
                } else {
                    $oldItems = array_values((array) $prev);
                    $items = [];
                    for ($i = 0; $i < $f['count']; $i++) {
                        $items[] = schema_read($f['fields'], "$path.$i", (array) ($oldItems[$i] ?? []));
                    }
                    $out[$f['key']] = $items;
                }
                break;
        }
    }
    return $out;
}

/** A stored number as typed in the form: plain decimal notation (never 1.0E-5), no trailing zeros. */
function schema_number_text(mixed $value): string
{
    if (is_int($value) || is_float($value)) {
        return rtrim(rtrim(number_format((float) $value, 8, '.', ''), '0'), '.');
    }
    return is_string($value) ? $value : '';
}

/**
 * A decimal such as a map coordinate: float rounded to 7 places (about 1 cm), or null when empty. An unchanged value
 * keeps the stored one (and its type: an int stays an int). Invalid input is kept as typed, with an error, for the re-render.
 */
function schema_read_number(array $f, string $path, mixed $prev = null): int|float|string|null
{
    $raw = schema_post_text($path, 40);
    if ($raw === '') {
        if (!empty($f['required'])) form_error($path, 'Υποχρεωτικό πεδίο.');
        return null;
    }
    if ((is_int($prev) || is_float($prev)) && $raw === schema_number_text($prev)) {
        return $prev;
    }
    // A pasted "lat, lng" pair: separated by a semicolon, by spaces, by a comma and a space, or by a comma after a dot decimal
    if (preg_match('/^-?\d+(?:[.,]\d+)?(?:\s*;\s*|\s+|\s*,\s+)-?\d/', $raw) || preg_match('/^-?\d+\.\d+\s*,\s*-?\d/', $raw)) {
        form_error($path, 'Γράψτε μία τιμή σε κάθε πεδίο: το γεωγραφικό πλάτος και το μήκος μπαίνουν χωριστά.');
        return $raw;
    }
    if (!preg_match('/^-?\d{1,3}([.,]\d+)?$/', $raw)) {
        form_error($path, 'Γράψτε αριθμό, π.χ. 39.6345');
        return $raw;
    }
    $v = str_replace(',', '.', $raw);
    $n = round((float) $v, 7);
    if ((isset($f['min']) && $n < $f['min']) || (isset($f['max']) && $n > $f['max'])) {
        form_error($path, 'Ο αριθμός πρέπει να είναι από ' . ($f['min'] ?? '…') . ' έως ' . ($f['max'] ?? '…') . '.');
        return $raw;
    }
    if (is_int($prev) && preg_match('/^-?\d+$/', $v)) {
        return (int) $v;
    }
    return $n;
}
function schema_read_list(array $f, string $path, array $oldItems): array
{
    $posted = post_value($path);
    $indexes = is_array($posted) ? array_filter(array_keys($posted), fn ($k) => is_int($k) && $k >= 0) : [];
    sort($indexes);
    $indexes = array_slice($indexes, 0, SCHEMA_MAX_ROWS);
    $rows = [];
    foreach ($indexes as $i) {
        $isNew = $i >= count($oldItems);
        $removed = post_bool("$path.$i.__remove");
        if ($isNew && ($removed || schema_row_blank($f['fields'], "$path.$i"))) {
            continue;
        }
        if ($removed) {
            // Not read or validated (an invalid row must stay removable), no uploads stored for it
            $order = post_str("$path.$i.__order", 6);
            $rows[] = (array) $oldItems[$i] + ['__order' => preg_match('/^-?\d+$/', $order) ? (int) $order : null, '__remove' => true];
            continue;
        }
        $item = schema_read($f['fields'], "$path.$i", (array) ($isNew ? [] : $oldItems[$i]));
        if ($isNew && !empty($f['id_prefix'])) {
            $item = ['id' => $f['id_prefix'] . bin2hex(random_bytes(4))] + $item;
        }
        // Transient markers, applied by schema_finalize(). An empty order (the new row) goes last; 0 and
        // negative numbers are allowed ("put it first").
        $order = post_str("$path.$i.__order", 6);
        $item['__order'] = preg_match('/^-?\d+$/', $order) ? (int) $order : null;
        $item['__remove'] = false;
        $rows[] = $item;
    }
    return $rows;
}

/** A new row counts as blank when no text was typed and no file chosen (a picked icon alone is blank too). */
function schema_row_blank(array $fields, string $path): bool
{
    foreach ($fields as $f) {
        $p = "$path.{$f['key']}";
        switch ($f['type']) {
            case 'text': case 'textarea': case 'url': case 'rich':
                if (trim(strip_tags(post_str($p, 20000))) !== '') return false;
                break;
            case 'image':
                foreach (uploaded_files(form_upload_name($p)) as $file) {
                    if ((int) $file['error'] !== UPLOAD_ERR_NO_FILE) return false;
                }
                break;
            case 'object': case 'group': case 'list':
                if (!schema_row_blank($f['fields'], $p)) return false;
                break;
        }
    }
    return true;
}
