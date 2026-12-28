<?php
/** Shared template helpers. Image refs: "media/<id>.jpg" = an upload in data/uploads, anything else = a file under img/. */

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function url(string $path = '/'): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

function is_upload(string $ref): bool
{
    return str_starts_with($ref, 'media/');
}

/** Filesystem path of an image ref. */
function image_file(string $ref): string
{
    return str_starts_with($ref, 'media/') ? DATA_DIR . '/uploads/' . substr($ref, 6) : ROOT_DIR . '/img/' . $ref;
}

/** The ref to serve for $ref: its 800px thumbnail when asked for and present, else the WebP twin of an upload, else $ref. */
function photo_ref(string $ref, bool $thumb = false): string
{
    if (str_starts_with($ref, 'media/')) {
        $id = substr($ref, 0, -4);
        $options = $thumb ? ["$id-t.webp", "$id.webp"] : ["$id.webp"];
    } else {
        $options = $thumb ? ['thumbs/' . str_replace('/', '-', (string) preg_replace('/\.\w+$/', '.webp', $ref))] : [];
    }
    foreach ($options as $o) {
        if (is_file(image_file($o))) {
            return $o;
        }
    }
    return $ref;
}

/** Relative URL for the public pages (they all live in the site root): "img/…" or "media/…". */
function photo_src(string $ref, bool $thumb = false): string
{
    $ref = photo_ref($ref, $thumb);
    return str_starts_with($ref, 'media/') ? $ref : 'img/' . $ref;
}

/** width="…" height="…" of the file photo_src() points to, or '' when it cannot be read. */
function photo_size(string $ref, bool $thumb = false): string
{
    $s = @getimagesize(image_file(photo_ref($ref, $thumb)));
    return $s ? 'width="' . $s[0] . '" height="' . $s[1] . '"' : '';
}

/** Absolute-path URL of a preview, for the admin screens. */
function image_url(string $ref): string
{
    return url('/' . photo_src($ref, true));
}

/** The phone-size version of a page banner (img/slider/small/), or the banner itself when there is none. */
function banner_small(string $src): string
{
    $small = 'img/slider/small/' . basename($src);
    return is_file(ROOT_DIR . "/$small") ? $small : $src;
}

/** style="…" value of a page banner: css/style.css picks the small photo on phones. Full paths, as CSS reads them from css/. */
function banner_style(string $src): string
{
    return "--banner: url('" . url($src) . "'); --banner-small: url('" . url(banner_small($src)) . "')";
}

/** 80 → "80", 85.5 → "85.5" */
function price_text(int|float|string|null $v): string
{
    return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
}

/** "1 Person", "1-4 Persons" */
function persons_text(int $guests): string
{
    return $guests > 1 ? "1-$guests Persons" : '1 Person';
}

/** Stored rich text (already sanitised) with a class on its paragraphs, as the theme's styles expect. */
function rich(string $html, string $class = ''): string
{
    return $class === '' ? $html : str_replace('<p>', '<p class="' . e($class) . '">', $html);
}

/** Non-empty lines of a multi-line text field. */
function text_lines(string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", $text)), fn ($l) => $l !== ''));
}

/** The email as shown on the pages: info[at]example.com */
function email_shown(): string
{
    return str_replace('@', '[at]', CONTACT_EMAIL);
}

/** Renders includes/parts/<name>.php with $vars plus the content it needs. */
function part(string $name, array $vars = []): void
{
    global $rooms, $pages;
    extract($vars, EXTR_SKIP);
    include ROOT_DIR . "/includes/parts/$name.php";
}
