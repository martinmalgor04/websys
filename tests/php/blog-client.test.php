<?php
/**
 * Tests for webSyS/includes/blog/wp-client.php (headless WordPress client).
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/blog/wp-client.php';

$failures = 0;

function check(string $name, $expected, $actual): void
{
    global $failures;
    if ($expected === $actual) {
        echo "ok    $name\n";
        return;
    }
    $failures++;
    echo "FAIL  $name\n      expected: " . var_export($expected, true) . "\n      actual:   " . var_export($actual, true) . "\n";
}

// --- slug validation -------------------------------------------------------
check('slug: valid', 'cierre-de-ejercicio-2026', blog_sanitize_slug('cierre-de-ejercicio-2026'));
check('slug: trims slashes', 'hola', blog_sanitize_slug('/hola/'));
check('slug: rejects uppercase/space', null, blog_sanitize_slug('Hola Mundo'));
check('slug: rejects traversal', null, blog_sanitize_slug('../config'));
check('slug: rejects trailing newline', null, blog_sanitize_slug("hola\n"));
check('slug: rejects empty', null, blog_sanitize_slug(''));
check('slug: rejects too long', null, blog_sanitize_slug(str_repeat('a', 201)));

// --- page number -----------------------------------------------------------
check('page: default 1', 1, blog_sanitize_page(null));
check('page: numeric string', 3, blog_sanitize_page('3'));
check('page: rejects garbage', 1, blog_sanitize_page('2abc'));
check('page: rejects zero', 1, blog_sanitize_page('0'));
check('page: caps at 1000', 1000, blog_sanitize_page('99999'));

// --- api url ---------------------------------------------------------------
check(
    'api url: builds query',
    'https://cms.example.com/wp-json/wp/v2/posts?slug=hola&_embed=1',
    blog_api_url('https://cms.example.com/', 'posts', ['slug' => 'hola', '_embed' => 1])
);
check(
    'api url: no query',
    'https://cms.example.com/wp-json/wp/v2/categories',
    blog_api_url('https://cms.example.com', 'categories', [])
);

// --- date ------------------------------------------------------------------
check('date: spanish long', '7 de diciembre de 2026', blog_format_date('2026-12-07T10:30:00'));
check('date: january', '1 de enero de 2027', blog_format_date('2027-01-01T00:00:00'));
check('date: invalid', '', blog_format_date('nope'));

// --- truncate (multibyte safe) ---------------------------------------------
check('truncate: short untouched', 'Gestión', blog_truncate('Gestión', 20));
check('truncate: cuts on word with ellipsis', 'Facturación electrónica…', blog_truncate('Facturación electrónica en Tango', 26));
check('truncate: never splits a multibyte char', 'ñññ…', blog_truncate('ññññññ', 3));

// --- post mapping ----------------------------------------------------------
$wp = [
    'id' => 42,
    'slug' => 'cierre-de-ejercicio',
    'date' => '2026-12-07T10:30:00',
    'title' => ['rendered' => 'Cierre de ejercicio &#8211; paso a paso'],
    'excerpt' => ['rendered' => "<p>Todo lo que hay que revisar antes del cierre [&hellip;]</p>\n"],
    'content' => ['rendered' => '<p>Contenido</p>'],
    '_embedded' => [
        'author' => [['name' => 'Martin Malgor']],
        'wp:featuredmedia' => [[
            'source_url' => 'https://cms.example.com/wp-content/uploads/cierre.jpg',
            'alt_text' => 'Pantalla de Tango',
        ]],
        'wp:term' => [
            [['taxonomy' => 'category', 'name' => 'Tips de Tango', 'slug' => 'tips-de-tango']],
            [['taxonomy' => 'post_tag', 'name' => 'Tango Gestión', 'slug' => 'tango-gestion']],
        ],
    ],
];
$post = blog_map_post($wp);
check('map: slug', 'cierre-de-ejercicio', $post['slug']);
check('map: title decodes entities', 'Cierre de ejercicio – paso a paso', $post['title']);
check('map: excerpt is plain text', 'Todo lo que hay que revisar antes del cierre […]', $post['excerpt']);
check('map: content html kept', '<p>Contenido</p>', $post['content']);
check('map: date label', '7 de diciembre de 2026', $post['date_label']);
check('map: iso date', '2026-12-07T10:30:00', $post['date']);
check('map: author', 'Martin Malgor', $post['author']);
check('map: image', 'https://cms.example.com/wp-content/uploads/cierre.jpg', $post['image']);
check('map: image alt', 'Pantalla de Tango', $post['image_alt']);
check('map: categories', [['name' => 'Tips de Tango', 'slug' => 'tips-de-tango']], $post['categories']);
check('map: tags', [['name' => 'Tango Gestión', 'slug' => 'tango-gestion']], $post['tags']);
check('map: url', '/blog/cierre-de-ejercicio', $post['url']);

$bare = blog_map_post(['slug' => 'x', 'date' => '2026-12-07T10:30:00', 'title' => ['rendered' => 'X']]);
check('map: missing image', null, $bare['image']);
check('map: missing terms', [], $bare['categories']);
check('map: missing author', '', $bare['author']);
check('map: missing excerpt', '', $bare['excerpt']);

$scripted = blog_map_post(['slug' => 'x', 'date' => '', 'title' => ['rendered' => 'X'],
    'content' => ['rendered' => '<p>a</p><script>alert(1)</script><p onclick="x()">b</p>']]);
check('map: strips script and on* attributes', '<p>a</p><p>b</p>', $scripted['content']);

// --- cache + fetch ---------------------------------------------------------
$dir = sys_get_temp_dir() . '/blog-test-' . bin2hex(random_bytes(4));
$calls = 0;
$ok = function (string $url) use (&$calls) { $calls++; return ['status' => 200, 'body' => '[{"slug":"a"}]', 'headers' => ['x-wp-totalpages' => '3']]; };
$down = function (string $url) use (&$calls) { $calls++; return null; };

$r = blog_fetch('https://cms.example.com/wp-json/wp/v2/posts', $dir, 300, $ok);
check('fetch: decodes body', [['slug' => 'a']], $r['data']);
check('fetch: total pages header', 3, $r['total_pages']);
check('fetch: first call hits network', 1, $calls);

blog_fetch('https://cms.example.com/wp-json/wp/v2/posts', $dir, 300, $ok);
check('fetch: fresh cache skips network', 1, $calls);

$r = blog_fetch('https://cms.example.com/wp-json/wp/v2/posts', $dir, 0, $down);
check('fetch: stale cache served when CMS down', [['slug' => 'a']], $r['data']);
check('fetch: expired cache retried network', 2, $calls);

$r = blog_fetch('https://cms.example.com/wp-json/wp/v2/other', $dir, 300, $down);
check('fetch: no cache and CMS down gives null', null, $r);

$bad = function (string $url) { return ['status' => 500, 'body' => 'oops', 'headers' => []]; };
check('fetch: http error gives null', null, blog_fetch('https://cms.example.com/wp-json/wp/v2/x500', $dir, 300, $bad));

array_map('unlink', glob("$dir/*") ?: []);
@rmdir($dir);

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
