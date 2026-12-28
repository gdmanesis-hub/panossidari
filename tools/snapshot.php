<?php
/**
 * Proves that a template change did not change the pages.
 *   php tools/snapshot.php save <dir> [base url]     fetch and normalise every public page
 *   php tools/snapshot.php compare <dirA> <dirB>     exit 1 with an excerpt when a page differs
 * Ignored: cache busters, comments, white space around tags, entity spelling, and the two markup changes made on
 * purpose when the content moved to the admin (body data-email, class="mb-30" on paragraphs).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
const SNAP_PAGES = ['index', 'about', 'studio', 'apt-ground', 'apt-floor', 'gallery', 'contact', 'booking', 'dp'];
[$cmd, $a, $b] = array_pad(array_slice($argv, 1), 3, null);

function snap_normalise(string $html): string
{
    $html = (string) preg_replace(['/\?v=\d+/', '/<!--.*?-->/s', '/<body data-email="[^"]*">/', '/<p class="mb-30">/'], ['', '', '<body>', '<p>'], $html);
    $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string) preg_replace(['/\s*(<[^>]+>)\s*/u', '/\s+/u', '/></'], ['$1', ' ', ">\n<"], $html));
}

if ($cmd === 'save' && $a) {
    $base = rtrim($b ?? 'http://localhost/panos', '/');
    @mkdir($a, 0777, true);
    $bad = 0;
    foreach (SNAP_PAGES as $page) {
        $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 20]]);
        $body = (string) @file_get_contents("$base/$page.php", false, $ctx);
        $status = (int) (explode(' ', $http_response_header[0] ?? '')[1] ?? 0);
        file_put_contents("$a/$page.html", snap_normalise($body));
        $bad += $status === 200 ? 0 : 1;
        echo "$status  $page\n";
    }
    exit($bad ? 1 : 0);
}
if ($cmd === 'compare' && $a && $b) {
    $bad = 0;
    foreach (SNAP_PAGES as $page) {
        $x = explode("\n", (string) @file_get_contents("$a/$page.html"));
        $y = explode("\n", (string) @file_get_contents("$b/$page.html"));
        if ($x === $y && $x !== ['']) {
            echo "same  $page\n";
            continue;
        }
        $bad++;
        $i = 0;
        while (isset($x[$i], $y[$i]) && $x[$i] === $y[$i]) {
            $i++;
        }
        echo "DIFF  $page\n  before: " . implode(' ', array_slice($x, $i, 3)) . "\n  after:  " . implode(' ', array_slice($y, $i, 3)) . "\n";
    }
    echo $bad ? "$bad page(s) differ\n" : 'All ' . count(SNAP_PAGES) . " pages identical\n";
    exit($bad ? 1 : 0);
}
fwrite(STDERR, "usage: php tools/snapshot.php save <dir> [base url] | compare <dirA> <dirB>\n");
exit(2);
