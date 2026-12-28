<?php
/**
 * The 'photos' field type: a list of {image, alt?} rows (order, replace, remove: as any schema list) plus one file
 * input that takes several new photos at once. Field options: 'alt' (each photo has a description), 'required', 'max'.
 * Use it only at the top level of a schema: photos_drop_discarded() looks there.
 */
const PHOTOS_MAX_NEW = 10;  // per save; PHP itself silently drops files after max_file_uploads (20)
const PHOTOS_MAX = 60;

function photos_fields(array $f): array
{
    $fields = [sf('image', 'image', 'Φωτογραφία', ['required' => true])];
    if (!empty($f['alt'])) {
        $fields[] = sf('alt', 'text', 'Περιγραφή στα αγγλικά (προαιρετική)', ['max' => 150]);
    }
    return $fields;
}

/** Row fields of a 'list', 'group' or 'photos' field. */
function schema_row_fields(array $f): array
{
    return $f['type'] === 'photos' ? photos_fields($f) : $f['fields'];
}

function photos_render(array $f, array $items, string $path): string
{
    $list = ['fields' => photos_fields($f), 'item_label' => 'Φωτογραφία', 'no_blank' => true] + $f;
    $new = "$path.new";
    $o = ['help' => 'Έως ' . PHOTOS_MAX_NEW . ' φωτογραφίες τη φορά, JPG, PNG ή WebP έως ' . image_size_label(image_max_bytes())
        . ' η καθεμία. Μπαίνουν στο τέλος· αλλάξτε τη σειρά μετά την αποθήκευση.'
        . (form_has_errors() ? ' Η αποθήκευση απέτυχε: επιλέξτε ξανά τις νέες φωτογραφίες.' : '')];
    $input = '<input type="file" id="' . form_id($new) . '" name="' . e(form_upload_name($new)) . '[]" multiple accept="image/jpeg,image/png,image/webp">';
    // The input stays outside the repeater fieldset: admin.js re-appends the rows at the end of that fieldset
    return '<div class="photos">' . schema_render_items($list, $items, $path, true) . '</div>'
        . field_wrap($new, 'Προσθήκη φωτογραφιών', $input, $o, 'photos-new');
}

/** Posted rows (as schema_read_list() returns them) followed by one row per newly uploaded photo. */
function photos_read(array $f, string $path, array $old): array
{
    $rows = schema_read_list(['fields' => photos_fields($f)], $path, $old);
    $files = array_values(array_filter(uploaded_files(form_upload_name("$path.new")), fn ($x) => (int) $x['error'] !== UPLOAD_ERR_NO_FILE));
    $kept = count(array_filter($rows, fn ($r) => empty($r['__remove'])));
    $max = (int) ($f['max'] ?? PHOTOS_MAX);
    if (count($files) > PHOTOS_MAX_NEW) {
        form_error("$path.new", 'Έως ' . PHOTOS_MAX_NEW . ' φωτογραφίες τη φορά.');
        return $rows;
    }
    if ($kept + count($files) > $max) {
        form_error("$path.new", "Έως $max φωτογραφίες συνολικά.");
        return $rows;
    }
    if (!empty($f['required']) && $kept + count($files) === 0) {
        form_error("$path.new", 'Χρειάζεται τουλάχιστον μία φωτογραφία.');
    }
    if ($files) {
        @set_time_limit(300); // decoding and resizing several phone photos
    }
    foreach ($files as $file) {
        try {
            $rows[] = ['image' => image_store_upload($file)] + (empty($f['alt']) ? [] : ['alt' => '']) + ['__order' => null, '__remove' => false];
        } catch (ImageException $e) {
            form_error("$path.new", '«' . mb_substr(mb_scrub((string) $file['name']), 0, 80) . '»: ' . $e->getMessage());
        }
    }
    return $rows;
}

/**
 * After a rejected save: rows added by this request's uploads are dropped, because form_discard_uploads() deletes
 * their files. They were appended last, so the remaining rows still line up with the stored ones.
 */
function photos_drop_discarded(array $fields, array $data): array
{
    $new = array_diff($GLOBALS['__uploadedRefs'] ?? [], array_keys($GLOBALS['__replacedImages'] ?? []));
    foreach ($fields as $f) {
        if ($f['type'] === 'photos' && is_array($data[$f['key']] ?? null)) {
            $data[$f['key']] = array_values(array_filter($data[$f['key']], fn ($r) => !in_array($r['image'] ?? '', $new, true)));
        }
    }
    return $data;
}
