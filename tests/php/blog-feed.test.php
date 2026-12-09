<?php
/**
 * Tests for RSS, sitemap entries and share links (webSyS/includes/blog/feed.php).
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/blog/wp-client.php';
require __DIR__ . '/../../webSyS/includes/blog/feed.php';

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

// --- modified date in mapping ---------------------------------------------
$mapped = blog_map_post(['slug' => 'a', 'date' => '2026-12-01T10:00:00', 'modified' => '2026-12-05T08:00:00', 'title' => ['rendered' => 'A']]);
check('map: modified', '2026-12-05T08:00:00', $mapped['modified']);
check('map: modified falls back to date', '2026-12-01T10:00:00', blog_map_post(['slug' => 'a', 'date' => '2026-12-01T10:00:00', 'title' => ['rendered' => 'A']])['modified']);

$posts = [
    ['slug' => 'ia-tango', 'url' => '/blog/ia-tango', 'title' => 'IA & Tango <nuevo>', 'excerpt' => 'Resumen con ñ',
     'date' => '2026-12-09T11:14:53', 'modified' => '2026-12-09T12:00:00', 'image' => 'https://cms.example.com/i.jpg',
     'categories' => [['name' => 'Novedades', 'slug' => 'novedades']]],
    ['slug' => 'otro', 'url' => '/blog/otro', 'title' => 'Otro', 'excerpt' => '',
     'date' => '2026-11-01T09:00:00', 'modified' => '2026-11-01T09:00:00', 'image' => null, 'categories' => []],
];

// --- RSS -------------------------------------------------------------------
$xml = blog_rss_xml($posts, 'https://example.com', 'Blog SyS', 'Notas de SyS');
$doc = simplexml_load_string($xml);
check('rss: valid xml', true, $doc !== false);
check('rss: channel title', 'Blog SyS', (string) $doc->channel->title);
check('rss: channel link', 'https://example.com/blog', (string) $doc->channel->link);
check('rss: language', 'es-AR', (string) $doc->channel->language);
check('rss: item count', 2, count($doc->channel->item));
check('rss: item title escaped', 'IA & Tango <nuevo>', (string) $doc->channel->item[0]->title);
check('rss: item link', 'https://example.com/blog/ia-tango', (string) $doc->channel->item[0]->link);
check('rss: guid', 'https://example.com/blog/ia-tango', (string) $doc->channel->item[0]->guid);
check('rss: pubDate RFC 2822 in Argentina time', 'Wed, 09 Dec 2026 11:14:53 -0300', (string) $doc->channel->item[0]->pubDate);
check('rss: category', 'Novedades', (string) $doc->channel->item[0]->category);
check('rss: description', 'Resumen con ñ', (string) $doc->channel->item[0]->description);
check('rss: enclosure for image', 'https://cms.example.com/i.jpg', (string) $doc->channel->item[0]->enclosure['url']);
check('rss: no enclosure without image', 0, count($doc->channel->item[1]->enclosure));
check('rss: empty feed still valid', true, simplexml_load_string(blog_rss_xml([], 'https://example.com', 'B', 'D')) !== false);

// --- sitemap entries -------------------------------------------------------
check(
    'sitemap: blog index + posts',
    [
        ['loc' => 'https://example.com/blog', 'lastmod' => '2026-12-09T12:00:00-03:00'],
        ['loc' => 'https://example.com/blog/ia-tango', 'lastmod' => '2026-12-09T12:00:00-03:00'],
        ['loc' => 'https://example.com/blog/otro', 'lastmod' => '2026-11-01T09:00:00-03:00'],
    ],
    blog_sitemap_entries($posts, 'https://example.com')
);
check('sitemap: no posts gives only index', [['loc' => 'https://example.com/blog', 'lastmod' => null]], blog_sitemap_entries([], 'https://example.com'));

// --- share links -----------------------------------------------------------
$links = blog_share_links('https://example.com/blog/ia-tango', 'IA & Tango');
check('share: networks', ['whatsapp', 'linkedin', 'facebook', 'x'], array_keys($links));
check('share: whatsapp', 'https://wa.me/?text=IA%20%26%20Tango%20https%3A%2F%2Fexample.com%2Fblog%2Fia-tango', $links['whatsapp']);
check('share: linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fexample.com%2Fblog%2Fia-tango', $links['linkedin']);
check('share: facebook', 'https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fexample.com%2Fblog%2Fia-tango', $links['facebook']);
check('share: x', 'https://x.com/intent/post?text=IA%20%26%20Tango&url=https%3A%2F%2Fexample.com%2Fblog%2Fia-tango', $links['x']);

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
