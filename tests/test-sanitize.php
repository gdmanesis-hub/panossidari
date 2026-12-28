<?php
require_once ROOT_DIR . '/includes/sanitize.php';

$cases = [
    'allowed markup survives' => ['<p>Hi <strong>b</strong> <em>i</em></p><h3>T</h3><ul><li>1</li><li>2</li></ul>', '<p>Hi <strong>b</strong> <em>i</em></p><h3>T</h3><ul><li>1</li><li>2</li></ul>'],
    'ordered lists survive'   => ['<ol><li>a</li></ol>', '<ol><li>a</li></ol>'],
    'bare text gets a p'      => ['hello', '<p>hello</p>'],
    'b/i mapped'              => ['<b>x</b><i>y</i>', '<p><strong>x</strong><em>y</em></p>'],
    'divs become p'           => ['<div>a</div><div>b</div>', '<p>a</p><p>b</p>'],
    'any heading becomes h3'  => ['<h1>A</h1><h2>B</h2>', '<h3>A</h3><h3>B</h3>'],
    'empty blocks removed'    => ['<p></p><p> </p><p><br></p>', ''],
    'script dropped'          => ['<p>a<script>alert(1)</script></p>', '<p>a</p>'],
    'style dropped'           => ['<style>p{}</style><p>a</p>', '<p>a</p>'],
    'img dropped'             => ['<img src=x onerror=alert(1)>', ''],
    'svg dropped'             => ['<svg><script>alert(1)</script></svg><p>ok</p>', '<p>ok</p>'],
    'attributes removed'      => ['<p style="color:red" onclick="x()" class="c">x</p>', '<p>x</p>'],
    'javascript href dropped' => ['<a href="javascript:alert(1)">x</a>', '<p>x</p>'],
    'encoded js href dropped' => ['<a href="&#106;avascript:alert(1)">x</a>', '<p>x</p>'],
    'protocol-relative drop'  => ['<a href="//evil.example">x</a>', '<p>x</p>'],
    'data href dropped'       => ['<a href="data:text/html,x">x</a>', '<p>x</p>'],
    'relative link kept'      => ['<a href="/proion/x">x</a>', '<p><a href="/proion/x">x</a></p>'],
    'external link hardened'  => ['<a href="https://x.gr/?a=1&b=2" onclick="y">x</a>', '<p><a href="https://x.gr/?a=1&amp;b=2" rel="noopener" target="_blank">x</a></p>'],
    'greek + entities'        => ['<p>Ταμειακή &amp; ζυγαριά &lt;3</p>', '<p>Ταμειακή &amp; ζυγαριά &lt;3</p>'],
    'unknown tags unwrapped'  => ['<p><span><font>x</font></span></p>', '<p>x</p>'],
    'div wrapping a list'     => ['<div><ul><li>a</li></ul></div>', '<ul><li>a</li></ul>'],
    'nested list flattened'   => ['<ul><li>a<ul><li>b</li></ul></li></ul>', '<ul><li>ab</li></ul>'],
    'backslash relative dropped' => ['<a href="/\evil.com">x</a>', '<p>x</p>'],
    'tab relative dropped'    => ["<a href=\"/	/evil.com\">x</a>", '<p>x</p>'],
    'newline relative dropped' => ["<a href=\"/
/evil.com\">x</a>", '<p>x</p>'],
    'br kept inside p'        => ['<p>a<br>b</p>', '<p>a<br>b</p>'],
];
foreach ($cases as $name => [$in, $out]) {
    test("sanitize: $name", fn () => assert_eq($out, sanitize_html($in)));
}

test('sanitize: output is idempotent', function () {
    $once = sanitize_html('<div>x <b>y</b></div><ul><li><a href="https://a.gr">l</a></li></ul>');
    assert_eq($once, sanitize_html($once));
});

test('sanitize: output never contains attributes other than href/rel/target', function () {
    $out = sanitize_html('<p onmouseover=alert(1) id=x><a href="https://a.gr" title="t" style="s">x</a></p>');
    assert_not_contains('onmouseover', $out);
    assert_not_contains('title=', $out);
    assert_not_contains('style=', $out);
    assert_not_contains('id=', $out);
});
