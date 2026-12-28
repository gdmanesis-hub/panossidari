<?php
/**
 * End-to-end checks over HTTP, on a throw-away copy of the site with its own data/ (see tests/e2e.sh).
 *   php tests/e2e.php <base url of the copy> <folder of the copy>
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
[$BASE, $ROOT] = array_slice($argv, 1, 2) + [null, null];
if (!$BASE || !$ROOT || !str_contains($ROOT, 'e2e-sandbox-')) {
    fwrite(STDERR, "Use tests/e2e.sh\n");
    exit(2);
}
$TMP = "$ROOT/.e2e-tmp";
@mkdir($TMP);
$JAR = "$TMP/cookies.txt";
$PASSWORD = 'E2e-secret-pass-123';
$pass = $fail = 0;

function check(bool $ok, string $what): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $what . "\n";
}

/** $path is relative to the site root; an array $post with a CURLFile is sent as multipart. */
function req(string $path, array|string|null $post = null, bool $cookies = true): array
{
    global $BASE, $JAR;
    $ch = curl_init("$BASE/$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 60, CURLOPT_PATH_AS_IS => true]
        + ($cookies ? [CURLOPT_COOKIEJAR => $JAR, CURLOPT_COOKIEFILE => $JAR] : [])
        + ($post !== null ? [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post] : []));
    $raw = (string) curl_exec($ch);
    $size = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $r = ['code' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE), 'head' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
    curl_close($ch);
    $r['loc'] = preg_match('/^Location:\s*(\S+)/mi', $r['head'], $m) ? $m[1] : '';
    return $r;
}
function csrf(string $html): string
{
    return preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : '';
}

/** [name => value] of the first form with class admin-form, as a browser without JS submits it. */
function form_values(string $html): array
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
    $xp = new DOMXPath($doc);
    $out = [];
    foreach ($xp->query('(//form[contains(@class,"admin-form")])[1]//*[self::input or self::textarea or self::select][@name]') as $el) {
        $type = strtolower($el->getAttribute('type'));
        if (in_array($type, ['file', 'submit'], true) || ($type === 'checkbox' && !$el->hasAttribute('checked'))) {
            continue;
        }
        $out[$el->getAttribute('name')] = match ($el->nodeName) {
            'textarea' => str_replace("\n", "\r\n", $el->textContent),
            'select' => $xp->evaluate('string(.//option[@selected]/@value)', $el),
            default => $el->getAttribute('value'),
        };
    }
    return $out;
}

/** Opens an admin screen, changes fields of its form and saves it. */
function save(string $screen, array $changes, array $files = []): array
{
    $values = array_merge(form_values(req("admin/$screen")['body']), $changes, ['op' => 'save']);
    return req("admin/$screen", $files ? $values + $files : http_build_query($values));
}
function photo(string $name, int $w, int $h): CURLFile
{
    global $TMP;
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 40, 120, 200));
    imagejpeg($im, "$TMP/$name");
    return new CURLFile("$TMP/$name", 'image/jpeg', $name);
}

echo "== first request seeds data/, internal files stay private\n";
check(!is_dir("$ROOT/data") && req('index.php')['code'] === 200 && is_file("$ROOT/data/settings.json"), 'first page view creates data/');
foreach (['data/SETUP-CODE.txt', 'DATA/settings.json', 'data/', 'includes/config.php', 'Includes/config.php', 'tools/snapshot.php', 'tests/run.php',
    'docs/', 'admin/lib/auth.php', 'Admin/Lib/auth.php', 'admin/.user.ini', 'data/uploads/', 'media/../data/settings.json'] as $p) {
    check(in_array(req($p)['code'], [403, 404], true), "blocked: /$p");
}

echo "== setup and login\n";
foreach (['index', 'rooms', 'pages', 'gallery', 'settings', 'backup'] as $s) {
    $r = req("admin/$s.php");
    check($r['code'] === 303 && str_contains($r['loc'], 'login.php'), "$s.php needs a login");
}
$setup = fn (string $code) => req('admin/login.php', ['csrf' => csrf(req('admin/login.php')['body']), 'code' => $code, 'password' => $PASSWORD, 'password2' => $PASSWORD]);
check($setup('WRONGWRONG22')['code'] === 200 && !is_file("$ROOT/data/admin.json"), 'wrong setup code refused');
check($setup(trim((string) file_get_contents("$ROOT/data/SETUP-CODE.txt")))['code'] === 303 && !is_file("$ROOT/data/SETUP-CODE.txt"), 'right setup code sets the password');
check(req('admin/rooms.php', ['op' => 'save'])['code'] === 403, 'a POST without a token is refused');

echo "== every screen: an unchanged save changes nothing\n";
foreach (['rooms.php?room=studio', 'rooms.php?room=apt-ground', 'rooms.php?room=apt-floor', 'pages.php?page=home', 'pages.php?page=about',
    'pages.php?page=explore', 'pages.php?page=services', 'pages.php?page=reviews', 'gallery.php', 'settings.php'] as $s) {
    $r = save($s, []);
    check($r['code'] === 303 && str_contains(req("admin/$s")['body'], 'Δεν υπήρξαν αλλαγές.'), $s);
}
check(!glob("$ROOT/data/_history/*/*.json"), 'no history versions were written');

echo "== edits show on the site\n";
save('rooms.php?room=studio', ['r[name]' => 'Sea <b>Studio</b>', 'r[price]' => '95,5', 'r[guests]' => '3']);
$home = req('index.php')['body'];
check(str_contains($home, '95.5€ / Night') && str_contains($home, 'Sea &lt;b&gt;Studio&lt;/b&gt;') && !str_contains($home, 'Sea <b>'), 'name (escaped) and price on the home page');
$booking = req('booking.php')['body'];
check(str_contains($booking, 'data-guests="3"') && str_contains($booking, 'Studio&lt;/b&gt; (up to 3 guests)'), 'name and guest limit in the booking form');
check(str_contains(req('studio.php')['body'], '1-3 Persons'), 'persons on the room page');
$in = date('Y-m-d', time() + 30 * 86400);
$out = date('Y-m-d', time() + 33 * 86400);
$r = req('booking-mail.php', ['room' => 'studio', 'checkin' => $in, 'checkout' => $out, 'adults' => '4', 'children' => '0', 'name' => 'A', 'email' => 'a@example.com', 'phone' => '1']);
check($r['code'] === 422 && str_contains($r['body'], 'takes up to 3 guests'), 'booking handler uses the new limit');
$r = save('rooms.php?room=studio', ['r[price]' => 'abc']);
check($r['code'] === 200 && str_contains($r['body'], 'has-error') && str_contains(req('index.php')['body'], '95.5€'), 'an invalid price is refused, the old one stays');
save('pages.php?page=home', ['p[intro][html]' => '<p>New <strong>text</strong><script>alert(1)</script></p>']);
$home = req('index.php')['body'];
check(str_contains($home, '<p>New <strong>text</strong></p>') && !str_contains($home, 'alert(1)'), 'home text is saved without scripts');
save('pages.php?page=reviews', ['p[items][3][text]' => 'Lovely', 'p[items][3][name]' => 'Anna']);
check(str_contains(req('about.php')['body'], '<h6>Anna</h6>'), 'a new review shows up');
save('settings.php', ['s[contact][email]' => 'new@example.com', 's[seo][index][title]' => 'New title']);
$home = req('index.php')['body'];
check(str_contains($home, 'mailto:new@example.com') && !str_contains($home, 'katerinaaptssidari.com') && str_contains($home, '<title>New title</title>'), 'email and page title');

echo "== photos\n";
$r = save('gallery.php', [], ['upload__g__items__new[0]' => photo('one.jpg', 2000, 1200), 'upload__g__items__new[1]' => photo('two.jpg', 500, 400)]);
$items = json_decode((string) file_get_contents("$ROOT/data/gallery.json"), true)['items'];
$id = substr($items[16]['image'] ?? '', 6, 16);
check($r['code'] === 303 && count($items) === 18 && strlen($id) === 16, 'two photos uploaded in one save');
$page = req('gallery.php')['body'];
check(str_contains($page, "href=\"media/$id.webp\"") && str_contains($page, "src=\"media/$id-t.webp\" width=\"800\" height=\"480\""), 'gallery links the photo and shows its thumbnail');
foreach (["$id.jpg", "$id.webp", "$id-t.webp"] as $f) {
    $r = req("media/$f");
    check($r['code'] === 200 && str_contains($r['head'], 'image/'), "served: /media/$f");
}
file_put_contents("$TMP/fake.jpg", '<?php echo 1;');
$before = count(glob("$ROOT/data/uploads/*"));
$r = save('gallery.php', [], ['upload__g__items__new[0]' => photo('three.jpg', 900, 600), 'upload__g__items__new[1]' => new CURLFile("$TMP/fake.jpg", 'image/jpeg', 'fake.jpg')]);
check($r['code'] === 200 && str_contains($r['body'], 'fake.jpg') && count(glob("$ROOT/data/uploads/*")) === $before, 'one bad file: nothing is stored, the message names it');
check(substr_count($r['body'], '[__order]"') === 18, 'the form still shows the 18 stored photos');
save('gallery.php', ['g[items][0][__order]' => '99', 'g[items][1][__remove]' => '1']);
$after = json_decode((string) file_get_contents("$ROOT/data/gallery.json"), true)['items'];
check(count($after) === 17 && end($after) === $items[0], 'reorder and remove');

$old = form_values(req('admin/gallery.php')['body']);
save('gallery.php', ['g[items][0][alt]' => 'Newer']);
$r = req('admin/gallery.php', http_build_query($old + ['op' => 'save']));
check($r['code'] === 200 && str_contains($r['body'], 'άλλη καρτέλα') && str_contains((string) file_get_contents("$ROOT/data/gallery.json"), 'Newer'), 'a form from an older tab is refused');

echo "== analytics\n";
check(!str_contains(req('index.php')['body'], 'consent.js'), 'no banner without an id');
save('settings.php', ['s[ga4_id]' => 'G-TEST12345']);
$home = req('index.php')['body'];
check(str_contains($home, 'data-ga="G-TEST12345"') && str_contains($home, 'data-consent-reset') && !str_contains($home, 'googletagmanager'), 'with an id: banner, and nothing from Google in the page');

echo "== backup\n";
$r = req('admin/backup.php', ['csrf' => csrf(req('admin/backup.php')['body']), 'op' => 'download']);
check($r['code'] === 200 && str_contains($r['head'], 'katerinas-backup-') && !str_contains($r['body'], 'password_hash'), 'download');
file_put_contents("$TMP/backup.bin", $r['body']);
save('rooms.php?room=studio', ['r[name]' => 'Changed again']);
req('admin/backup.php', ['csrf' => csrf(req('admin/backup.php')['body']), 'op' => 'upload', 'backup' => new CURLFile("$TMP/backup.bin", 'application/octet-stream', 'b')]);
check(str_contains(req('index.php')['body'], 'Sea &lt;b&gt;Studio'), 'restore brings the content back');

echo "== logout\n";
req('admin/logout.php', ['csrf' => csrf(req('admin/index.php')['body'])]);
check(req('admin/index.php')['code'] === 303, 'logged out');
$r = req('admin/login.php', ['csrf' => csrf(req('admin/login.php')['body']), 'password' => 'wrong-password']);
check($r['code'] === 200 && str_contains($r['body'], 'Λάθος κωδικός.'), 'wrong password refused');
check(req('admin/login.php', ['csrf' => csrf($r['body']), 'password' => $PASSWORD])['code'] === 303, 'right password accepted');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
