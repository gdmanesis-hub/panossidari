<?php
/** Shared by the admin tests: loads the admin libraries and posts schema forms as a browser would. */
foreach (['includes/store', 'includes/sanitize', 'includes/helpers', 'tools/migrate-lib', 'admin/lib/images', 'admin/lib/form', 'admin/lib/schema-form',
    'admin/lib/photos', 'admin/lib/schemas', 'admin/lib/settings', 'admin/lib/screen', 'admin/lib/backup'] as $_f) {
    require_once ROOT_DIR . "/$_f.php";
}

function seed_fixture(): array
{
    migrate_seed();
    store_cache_clear();
    $GLOBALS['formErrors'] = [];
    $GLOBALS['__uploadedRefs'] = [];
    $GLOBALS['__replacedImages'] = [];
    return migrate_seed_data();
}

/** What a browser without JS submits for the controls in $html, as PHP parses it. */
function posted(string $html): array
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?><form>' . $html . '</form>');
    $xp = new DOMXPath($doc);
    $pairs = [];
    foreach ($xp->query('//*[self::input or self::textarea or self::select][@name]') as $el) {
        $type = strtolower($el->getAttribute('type'));
        if (in_array($type, ['file', 'submit'], true) || ($type === 'checkbox' && !$el->hasAttribute('checked'))) {
            continue;
        }
        $v = $el->getAttribute('value');
        if ($el->nodeName === 'textarea') {
            $v = str_replace("\n", "\r\n", $el->textContent);
        } elseif ($el->nodeName === 'select') {
            $v = $xp->evaluate('string(.//option[@selected]/@value)', $el);
        }
        $pairs[] = rawurlencode($el->getAttribute('name')) . '=' . rawurlencode($v);
    }
    parse_str(implode('&', $pairs), $post);
    return $post;
}

/** Renders $data, lets $edit change the POST, submits it and returns [data, errors]. */
function submit_form(array $fields, array $data, ?callable $edit = null): array
{
    $GLOBALS['formErrors'] = [];
    $post = posted(schema_render($fields, $data, 'x') . schema_end_marker($data));
    $_POST = $edit ? $edit($post) : $post;
    $_FILES = [];
    try {
        return [schema_form_submit($fields, 'x', $data), form_errors()];
    } finally {
        $_POST = [];
        $GLOBALS['formErrors'] = [];
    }
}
