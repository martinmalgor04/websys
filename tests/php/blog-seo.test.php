<?php
/**
 * Tests for blog SEO helpers (webSyS/includes/blog/seo.php).
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/blog/wp-client.php';
require __DIR__ . '/../../webSyS/includes/blog/feed.php';
require __DIR__ . '/../../webSyS/includes/blog/seo.php';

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

// --- mapping additions -----------------------------------------------------
$wp = [
    'id' => 9, 'slug' => 'ia', 'date' => '2026-12-09T11:00:00', 'modified' => '2026-12-09T12:00:00',
    'title' => ['rendered' => 'IA'],
    '_embedded' => [
        'author' => [['name' => 'Martin Malgor', 'url' => 'https://www.linkedin.com/in/ejemplo']],
        'wp:featuredmedia' => [['source_url' => 'https://cms.example.com/i.jpg', 'media_details' => ['width' => 1200, 'height' => 630]]],
    ],
];
$post = blog_map_post($wp);
check('map: id', 9, $post['id']);
check('map: author url', 'https://www.linkedin.com/in/ejemplo', $post['author_url']);
check('map: image size', [1200, 630], [$post['image_width'], $post['image_height']]);
$bare = blog_map_post(['slug' => 'x', 'date' => '', 'title' => ['rendered' => 'X']]);
check('map: no id', 0, $bare['id']);
check('map: no author url', '', $bare['author_url']);
check('map: no image size', [null, null], [$bare['image_width'], $bare['image_height']]);

// --- breadcrumb ------------------------------------------------------------
$crumbs = blog_breadcrumb_schema('https://example.com', ['name' => 'Novedades', 'slug' => 'novedades'], 'IA', 'https://example.com/blog/ia');
check('breadcrumb: type', 'BreadcrumbList', $crumbs['@type']);
check('breadcrumb: names', ['Inicio', 'Blog', 'Novedades', 'IA'], array_column($crumbs['itemListElement'], 'name'));
check('breadcrumb: positions', [1, 2, 3, 4], array_column($crumbs['itemListElement'], 'position'));
check('breadcrumb: category url', 'https://example.com/blog?categoria=novedades', $crumbs['itemListElement'][2]['item']);
check('breadcrumb: last item', 'https://example.com/blog/ia', $crumbs['itemListElement'][3]['item']);
check(
    'breadcrumb: listing only',
    ['Inicio', 'Blog'],
    array_column(blog_breadcrumb_schema('https://example.com', null, null, null)['itemListElement'], 'name')
);

// --- article ---------------------------------------------------------------
$post['title'] = 'IA en Tango';
$post['excerpt'] = 'Resumen';
$article = blog_article_schema($post, 'https://example.com/blog/ia', 'https://cms.example.com/i.jpg', 'SyS', 'https://example.com');
check('article: type', 'BlogPosting', $article['@type']);
check('article: modified with timezone', '2026-12-09T12:00:00-03:00', $article['dateModified']);
check('article: published with timezone', '2026-12-09T11:00:00-03:00', $article['datePublished']);
check('article: person author with sameAs', ['@type' => 'Person', 'name' => 'Martin Malgor', 'sameAs' => 'https://www.linkedin.com/in/ejemplo'], $article['author']);
check('article: image object', ['@type' => 'ImageObject', 'url' => 'https://cms.example.com/i.jpg', 'width' => 1200, 'height' => 630], $article['image']);
check('article: language', 'es-AR', $article['inLanguage']);

$org = blog_article_schema($bare + ['title' => 'X'], 'https://example.com/blog/x', 'https://example.com/og.jpg', 'SyS', 'https://example.com');
check('article: organization author without profile url', ['@type' => 'Organization', 'name' => 'SyS', 'url' => 'https://example.com'], $org['author']);
check('article: plain image url without size', 'https://example.com/og.jpg', $org['image']);

// --- related posts query ---------------------------------------------------
check(
    'related: same category, excluding current',
    ['per_page' => 3, 'exclude' => 9, 'categories' => 1, '_embed' => 'wp:featuredmedia,wp:term'],
    blog_related_query(9, 1)
);
check('related: no category', ['per_page' => 3, 'exclude' => 9, '_embed' => 'wp:featuredmedia,wp:term'], blog_related_query(9, null));

// --- IndexNow --------------------------------------------------------------
check(
    'indexnow: payload',
    ['host' => 'example.com', 'key' => 'abc123', 'keyLocation' => 'https://example.com/abc123.txt', 'urlList' => ['https://example.com/blog/ia']],
    blog_indexnow_payload('https://example.com', 'abc123', ['https://example.com/blog/ia'])
);
check('indexnow: key format ok', true, blog_indexnow_key_valid('0123456789abcdef0123456789abcdef'));
check('indexnow: key too short', false, blog_indexnow_key_valid('abc'));
check('indexnow: key bad chars', false, blog_indexnow_key_valid(str_repeat('z', 31) . '/'));

// IndexNow: solo notas tocadas dentro de la ventana (para correr desde cron)
$now = (new DateTimeImmutable('2026-12-09 12:00:00', new DateTimeZone(BLOG_TZ)))->getTimestamp();
$posts = [
    ['slug' => 'nueva', 'url' => '/blog/nueva', 'modified' => '2026-12-09T11:30:00'],
    ['slug' => 'borde', 'url' => '/blog/borde', 'modified' => '2026-12-09T10:00:00'],
    ['slug' => 'vieja', 'url' => '/blog/vieja', 'modified' => '2026-12-08T09:00:00'],
    ['slug' => 'rota', 'url' => '/blog/rota', 'modified' => ''],
];
check('since: keeps recent posts incl. the window edge', ['nueva', 'borde'], array_column(blog_posts_modified_since($posts, 2 * 3600, $now), 'slug'));
check('since: nothing changed', [], blog_posts_modified_since($posts, 60, $now + 5 * 3600));

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
