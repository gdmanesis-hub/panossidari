<?php
/**
 * Form helpers. Field "paths" are dotted ("home.tiles.0.title") and rendered as PHP array names
 * (home[tiles][0][title]); errors are keyed by the same path. Uploads use flat names (upload__home__tiles__0__image).
 */
$GLOBALS['formErrors'] = [];

function form_name(string $path): string
{
    $parts = explode('.', $path);
    return array_shift($parts) . implode('', array_map(fn ($k) => "[$k]", $parts));
}

function form_id(string $path): string
{
    return 'f-' . trim((string) preg_replace('/[^a-z0-9]+/i', '-', $path), '-');
}

function form_upload_name(string $path): string
{
    return 'upload__' . preg_replace('/[^a-z0-9]+/i', '__', $path);
}

function form_error(string $path, string $message): void
{
    $GLOBALS['formErrors'][$path] = $message;
}

function form_errors(): array
{
    return $GLOBALS['formErrors'];
}

function form_has_errors(string $prefix = ''): bool
{
    foreach (array_keys($GLOBALS['formErrors']) as $k) {
        if ($prefix === '' || str_starts_with($k, $prefix)) {
            return true;
        }
    }
    return false;
}

/** Delete images uploaded during a request whose save was rejected. */
function form_discard_uploads(): void
{
    foreach ($GLOBALS['__uploadedRefs'] ?? [] as $ref) {
        image_delete_files(substr($ref, 6, 16));
    }
    $GLOBALS['__uploadedRefs'] = [];
    $GLOBALS['__replacedImages'] = [];
}

/**
 * After a rejected save: every image ref that an upload of this request replaced goes back to the ref it replaced
 * (form_read_image() records them), so the re-rendered form shows - and the next submit keeps - the stored image
 * instead of an upload that form_discard_uploads() deletes. Refs are unique, so matching by value is safe.
 */
function form_restore_replaced_images(array $data): array
{
    $map = $GLOBALS['__replacedImages'] ?? [];
    if ($map) {
        array_walk_recursive($data, function (&$v) use ($map) {
            if (is_string($v) && isset($map[$v])) {
                $v = $map[$v];
            }
        });
    }
    return $data;
}

/* ---------- reading POST ---------- */

function post_value(string $path): mixed
{
    $v = $_POST;
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return null;
        }
        $v = $v[$k];
    }
    return $v;
}

function post_str(string $path, int $max = 500): string
{
    $v = post_value($path);
    return is_string($v) ? mb_substr(trim(str_replace("\0", '', $v)), 0, $max) : '';
}

function post_bool(string $path): bool
{
    $v = post_value($path);
    return is_string($v) && $v !== '' && $v !== '0';
}

/** Normalise $_FILES[$name] (single or multiple) into a list of single-file arrays. */
function uploaded_files(string $name): array
{
    $f = $_FILES[$name] ?? null;
    if (!is_array($f) || !isset($f['error'])) {
        return [];
    }
    if (!is_array($f['error'])) {
        return [$f];
    }
    $out = [];
    foreach (array_keys($f['error']) as $i) {
        $out[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/* ---------- rendering ---------- */

function field_wrap(string $path, string $label, string $control, array $o, string $extraClass = ''): string
{
    $err = form_errors()[$path] ?? null;
    $id = form_id($path);
    return '<div class="field' . ($extraClass ? " $extraClass" : '') . ($err ? ' has-error' : '') . '">'
        . ($label !== '' ? '<label for="' . $id . '">' . e($label) . (!empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>' : '')
        . $control
        . (!empty($o['help']) ? '<p class="help" id="' . $id . '-help">' . e($o['help']) . '</p>' : '')
        . ($err ? '<p class="error" id="' . $id . '-err">' . e($err) . '</p>' : '')
        . '</div>';
}

function field_attrs(string $path, array $o): string
{
    $id = form_id($path);
    $err = isset(form_errors()[$path]);
    $described = array_filter([!empty($o['help']) ? "$id-help" : null, $err ? "$id-err" : null]);
    return ' id="' . $id . '" name="' . e(form_name($path)) . '"'
        . (!empty($o['required']) ? ' required' : '')
        . ($described ? ' aria-describedby="' . implode(' ', $described) . '"' : '')
        . ($err ? ' aria-invalid="true"' : '');
}

function f_text(string $path, string $label, ?string $value, array $o = []): string
{
    $extra = (isset($o['max']) ? ' maxlength="' . (int) $o['max'] . '"' : '')
        . (isset($o['counter']) ? ' data-counter="' . e($o['counter']) . '"' : '')
        . (isset($o['autocomplete']) ? ' autocomplete="' . e($o['autocomplete']) . '"' : '')
        . (isset($o['inputmode']) ? ' inputmode="' . e($o['inputmode']) . '"' : '')
        . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '');
    $type = $o['type'] ?? 'text';
    return field_wrap($path, $label, '<input type="' . e($type) . '"' . field_attrs($path, $o) . ' value="' . e($value ?? '') . '"' . $extra . '>', $o);
}

function f_textarea(string $path, string $label, ?string $value, array $o = []): string
{
    $extra = (isset($o['max']) ? ' maxlength="' . (int) $o['max'] . '"' : '')
        . (isset($o['counter']) ? ' data-counter="' . e($o['counter']) . '"' : '');
    return field_wrap($path, $label, '<textarea rows="' . (int) ($o['rows'] ?? 3) . '"' . field_attrs($path, $o) . $extra . '>' . e($value ?? '') . '</textarea>', $o);
}

/** Rich text: a textarea that editor.js upgrades to the 4-button editor (plain HTML textarea without JS). */
function f_rich(string $path, string $label, ?string $html, array $o = []): string
{
    return field_wrap($path, $label, '<textarea rows="8" data-rich' . field_attrs($path, $o) . '>' . e($html ?? '') . '</textarea>', $o);
}

function f_select(string $path, string $label, array $options, ?string $selected, array $o = []): string
{
    $html = '<select' . field_attrs($path, $o) . (isset($o['data']) ? ' ' . $o['data'] : '') . '>';
    if (array_key_exists('placeholder', $o)) {
        $html .= '<option value="">' . e($o['placeholder']) . '</option>';
    }
    foreach ($options as $v => $l) {
        $html .= '<option value="' . e((string) $v) . '"' . ((string) $v === (string) $selected ? ' selected' : '') . '>' . e($l) . '</option>';
    }
    return field_wrap($path, $label, $html . '</select>', $o);
}

function f_checkbox(string $path, string $label, bool $checked, array $o = []): string
{
    $err = form_errors()[$path] ?? null;
    return '<div class="field field--check' . ($err ? ' has-error' : '') . '"><label>'
        . '<input type="hidden" name="' . e(form_name($path)) . '" value="0">'
        . '<input type="checkbox" id="' . form_id($path) . '" name="' . e(form_name($path)) . '" value="1"' . ($checked ? ' checked' : '') . '> '
        . e($label) . '</label>' . ($err ? '<p class="error">' . e($err) . '</p>' : '') . '</div>';
}

/** Current image (thumbnail + optional remove) and a file input. The hidden ref keeps the current value. */
function f_image(string $path, string $label, ?string $ref, array $o = []): string
{
    $ref = (string) $ref;
    $control = '<div class="image-field">'
        . ($ref !== '' && is_file(image_file($ref)) ? '<img src="' . e(image_url($ref)) . '" alt="">' : '')
        . '<input type="hidden" name="' . e(form_name($path)) . '" value="' . e($ref) . '">'
        . '<input type="file" id="' . form_id($path) . '" name="' . e(form_upload_name($path)) . '" accept="image/jpeg,image/png,image/webp">'
        . '</div>';
    $html = field_wrap($path, $label, $control, $o + ['help' => $o['help'] ?? 'JPG, PNG ή WebP έως ' . image_size_label(image_max_bytes()) . '. Η εικόνα προσαρμόζεται αυτόματα.']);
    if ($ref !== '' && empty($o['required'])) {
        $html .= f_checkbox($path . '__remove', 'Αφαίρεση εικόνας', false);
    }
    return $html;
}

function form_open(bool $multipart = false, string $action = ''): string
{
    return '<form method="post" class="admin-form" data-dirty-check' . ($multipart ? ' enctype="multipart/form-data"' : '')
        . ($action !== '' ? ' action="' . e($action) . '"' : '') . ' novalidate>' . admin_csrf_field()
        . (form_has_errors() ? '<div class="notice notice--error" role="alert">Η αποθήκευση δεν έγινε: διορθώστε τα πεδία με κόκκινο.</div>' : '');
}

function form_close(string $submit = 'Αποθήκευση', string $extra = ''): string
{
    return '<div class="form-actions"><button class="btn btn--primary" type="submit" name="op" value="save">' . e($submit) . '</button>' . $extra . '</div></form>';
}

/* ---------- reading special fields ---------- */

/** Reads a f_image() field: a new upload wins, then "remove", then the current ref. */
function form_read_image(string $path, bool $required): string
{
    $current = post_str($path, 200);
    if ($current !== '' && !preg_match(IMAGE_REF_RE, $current)) {
        $current = '';
    }
    if ($current !== '' && !is_file(image_file($current))) {
        $current = '';
    }
    $files = uploaded_files(form_upload_name($path));
    $file = $files[0] ?? null;
    if ($file && (int) $file['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $ref = image_store_upload($file);
            $GLOBALS['__replacedImages'][$ref] = $current; // for form_restore_replaced_images()
            return $ref;
        } catch (ImageException $e) {
            form_error($path, $e->getMessage());
            return $current;
        }
    }
    if (post_bool($path . '__remove')) {
        $current = '';
    }
    if ($required && $current === '') {
        form_error($path, 'Απαιτείται εικόνα.');
    }
    return $current;
}
