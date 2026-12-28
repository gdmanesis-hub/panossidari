<?php
/**
 * Whitelist sanitiser for rich text from the admin editor (and the migration).
 * Output only ever contains: p, br, strong, em, h3, ul, ol, li, a[href][rel][target].
 * Unknown elements are unwrapped (text kept); script-like elements are dropped with their content.
 * The output is built from scratch (never re-serialised from the DOM), so no foreign attribute can survive.
 */
const SANITIZE_DROP = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math',
    'head', 'title', 'meta', 'link', 'textarea', 'select', 'button', 'input', 'form', 'img', 'video', 'audio'];
const SANITIZE_INLINE = ['strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em'];
const SANITIZE_BLOCK = ['p' => 'p', 'div' => 'p', 'li' => 'p', 'h1' => 'h3', 'h2' => 'h3', 'h3' => 'h3', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'];
const SANITIZE_LISTS = ['ul', 'ol'];
const SANITIZE_MAX_LENGTH = 20000;

function sanitize_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $body = $doc->getElementsByTagName('body')->item(0);
    if ($body === null) {
        return '';
    }
    $out = sanitize_blocks($body);
    return (string) preg_replace('#<(p|h3)>(\s|<br>)*</\1>#u', '', $out);
}

function sanitize_text(string $s): string
{
    return htmlspecialchars($s, ENT_NOQUOTES | ENT_HTML5, 'UTF-8');
}

function sanitize_href(string $href): ?string
{
    if (preg_match('/[\x00-\x20\\\\]/', $href)) {
        return null; // control chars, spaces and backslashes: browsers normalise "/\evil.com" to "//evil.com"
    }
    if (preg_match('#^/(?![/\\\\])[A-Za-z0-9\-._~%!$&\'()*+,;=:@/?\#]*$#', $href) || preg_match('#^https?://[^\s/?\#]+[^\s]*$#i', $href)) {
        return $href;
    }
    return null;
}

function sanitize_has_block_child(DOMNode $node): bool
{
    foreach ($node->childNodes as $c) {
        if ($c instanceof DOMElement) {
            $t = strtolower($c->nodeName);
            if (isset(SANITIZE_BLOCK[$t]) || in_array($t, SANITIZE_LISTS, true)) {
                return true;
            }
        }
    }
    return false;
}

/** Block-level rendering: stray inline content is grouped into <p>. */
function sanitize_blocks(DOMNode $parent): string
{
    $out = '';
    $inline = '';
    $flush = function () use (&$out, &$inline): void {
        $trimmed = trim($inline);
        if (trim(str_replace('<br>', '', $trimmed)) !== '') {
            $out .= '<p>' . $trimmed . '</p>';
        }
        $inline = '';
    };
    foreach ($parent->childNodes as $node) {
        if ($node instanceof DOMText) {
            $inline .= sanitize_text($node->nodeValue);
            continue;
        }
        if (!$node instanceof DOMElement) {
            continue;
        }
        $tag = strtolower($node->nodeName);
        if (in_array($tag, SANITIZE_DROP, true)) {
            continue;
        }
        if (in_array($tag, SANITIZE_LISTS, true)) {
            $flush();
            $out .= sanitize_list($node, $tag);
        } elseif (isset(SANITIZE_BLOCK[$tag])) {
            $flush();
            if (sanitize_has_block_child($node)) {
                $out .= sanitize_blocks($node);
            } else {
                $t = SANITIZE_BLOCK[$tag];
                $inner = trim(sanitize_inline($node));
                if ($inner !== '') {
                    $out .= "<$t>$inner</$t>";
                }
            }
        } elseif (sanitize_has_block_child($node)) {
            $flush();
            $out .= sanitize_blocks($node);
        } else {
            $inline .= sanitize_inline_node($node);
        }
    }
    $flush();
    return $out;
}

function sanitize_list(DOMElement $list, string $tag): string
{
    $items = sanitize_list_items($list);
    return $items === '' ? '' : "<$tag>$items</$tag>";
}

function sanitize_list_items(DOMElement $list): string
{
    $items = '';
    foreach ($list->childNodes as $c) {
        if ($c instanceof DOMElement && strtolower($c->nodeName) === 'li') {
            $inner = trim(sanitize_inline($c));
            if ($inner !== '') {
                $items .= "<li>$inner</li>";
            }
        } elseif ($c instanceof DOMElement && in_array(strtolower($c->nodeName), SANITIZE_LISTS, true)) {
            $items .= sanitize_list_items($c); // a list directly inside a list: merge its items
        } elseif ($c instanceof DOMText && trim($c->nodeValue) !== '') {
            $items .= '<li>' . sanitize_text(trim($c->nodeValue)) . '</li>';
        }
    }
    return $items;
}

function sanitize_inline(DOMNode $parent): string
{
    $out = '';
    foreach ($parent->childNodes as $c) {
        $out .= sanitize_inline_node($c);
    }
    return $out;
}

function sanitize_inline_node(DOMNode $node): string
{
    if ($node instanceof DOMText) {
        return sanitize_text($node->nodeValue);
    }
    if (!$node instanceof DOMElement) {
        return '';
    }
    $tag = strtolower($node->nodeName);
    if (in_array($tag, SANITIZE_DROP, true)) {
        return '';
    }
    if ($tag === 'br') {
        return '<br>';
    }
    if (isset(SANITIZE_INLINE[$tag])) {
        $t = SANITIZE_INLINE[$tag];
        $inner = sanitize_inline($node);
        return trim($inner) === '' ? $inner : "<$t>$inner</$t>";
    }
    if ($tag === 'a') {
        $inner = sanitize_inline($node);
        $href = sanitize_href($node->getAttribute('href'));
        if ($href === null || trim($inner) === '') {
            return $inner;
        }
        $ext = preg_match('#^https?://#i', $href) ? ' rel="noopener" target="_blank"' : '';
        return '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"' . $ext . '>' . $inner . '</a>';
    }
    return sanitize_inline($node); // unknown or block element in inline context: unwrap
}
