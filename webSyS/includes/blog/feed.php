<?php
/**
 * RSS del blog, entradas del sitemap y links para compartir.
 * Requiere includes/blog/wp-client.php.
 *
 * Las fechas de WordPress (`date`, `modified`) vienen en la hora del sitio
 * (Argentina) sin zona horaria; acá se les agrega.
 */

const BLOG_TZ = 'America/Argentina/Buenos_Aires';

function blog_datetime(string $local): ?DateTimeImmutable
{
    if ($local === '') {
        return null;
    }
    try {
        return new DateTimeImmutable($local, new DateTimeZone(BLOG_TZ));
    } catch (Exception $e) {
        return null;
    }
}

function blog_rss_xml(array $posts, string $siteUrl, string $title, string $description): string
{
    $x = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $blogUrl = rtrim($siteUrl, '/') . '/blog';

    $lastBuild = isset($posts[0]) ? blog_datetime($posts[0]['modified'] ?? $posts[0]['date']) : null;

    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n<channel>\n"
        . '<title>' . $x($title) . "</title>\n"
        . '<link>' . $x($blogUrl) . "</link>\n"
        . '<description>' . $x($description) . "</description>\n"
        . "<language>es-AR</language>\n"
        . '<atom:link href="' . $x($blogUrl . '/feed') . '" rel="self" type="application/rss+xml"/>' . "\n";
    if ($lastBuild) {
        $out .= '<lastBuildDate>' . $lastBuild->format(DATE_RSS) . "</lastBuildDate>\n";
    }

    foreach ($posts as $post) {
        $link = rtrim($siteUrl, '/') . $post['url'];
        $out .= "<item>\n"
            . '<title>' . $x($post['title']) . "</title>\n"
            . '<link>' . $x($link) . "</link>\n"
            . '<guid isPermaLink="true">' . $x($link) . "</guid>\n";
        if ($date = blog_datetime($post['date'])) {
            $out .= '<pubDate>' . $date->format(DATE_RSS) . "</pubDate>\n";
        }
        foreach ($post['categories'] ?? [] as $cat) {
            $out .= '<category>' . $x($cat['name']) . "</category>\n";
        }
        $out .= '<description>' . $x($post['excerpt']) . "</description>\n";
        if (!empty($post['image'])) {
            $out .= '<enclosure url="' . $x($post['image']) . '" type="image/jpeg" length="0"/>' . "\n";
        }
        $out .= "</item>\n";
    }
    return $out . "</channel>\n</rss>\n";
}

/** URLs del blog para el sitemap: el listado y cada post, con su última modificación. */
function blog_sitemap_entries(array $posts, string $siteUrl): array
{
    $base = rtrim($siteUrl, '/');
    $fmt = fn($local) => ($d = blog_datetime((string) $local)) ? $d->format('c') : null;
    $entries = [['loc' => $base . '/blog', 'lastmod' => isset($posts[0]) ? $fmt($posts[0]['modified']) : null]];
    foreach ($posts as $post) {
        $entries[] = ['loc' => $base . $post['url'], 'lastmod' => $fmt($post['modified'])];
    }
    return $entries;
}

/** Links para compartir un post en redes. */
function blog_share_links(string $url, string $title): array
{
    $u = rawurlencode($url);
    $t = rawurlencode($title);
    return [
        'whatsapp' => 'https://wa.me/?text=' . rawurlencode($title . ' ' . $url),
        'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u,
        'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
        'x' => 'https://x.com/intent/post?text=' . $t . '&url=' . $u,
    ];
}
