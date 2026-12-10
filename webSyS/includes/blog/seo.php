<?php
/**
 * SEO del blog: datos estructurados (BlogPosting, BreadcrumbList),
 * notas relacionadas e IndexNow. Requiere wp-client.php y feed.php.
 */

function blog_iso_date(string $local): ?string
{
    $d = blog_datetime($local);
    return $d ? $d->format('c') : null;
}

function blog_breadcrumb_schema(string $siteUrl, ?array $category, ?string $postTitle, ?string $postUrl): array
{
    $base = rtrim($siteUrl, '/');
    $items = [['Inicio', $base . '/'], ['Blog', $base . '/blog']];
    if ($category) {
        $items[] = [$category['name'], $base . '/blog?categoria=' . rawurlencode($category['slug'])];
    }
    if ($postTitle !== null && $postUrl !== null) {
        $items[] = [$postTitle, $postUrl];
    }
    $list = [];
    foreach ($items as $i => [$name, $url]) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

/**
 * BlogPosting. El autor es una Person (con su perfil en sameAs) si el usuario de
 * WordPress tiene cargado el campo "Web" en su perfil; si no, la empresa.
 */
function blog_article_schema(array $post, string $canonical, string $image, string $siteName, string $siteUrl): array
{
    $org = ['@type' => 'Organization', 'name' => $siteName, 'url' => $siteUrl];
    $author = ($post['author_url'] ?? '') !== '' && ($post['author'] ?? '') !== ''
        ? ['@type' => 'Person', 'name' => $post['author'], 'sameAs' => $post['author_url']]
        : $org;
    $imageData = !empty($post['image_width']) && ($post['image'] ?? null) === $image
        ? ['@type' => 'ImageObject', 'url' => $image, 'width' => $post['image_width'], 'height' => $post['image_height']]
        : $image;

    return array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post['title'],
        'description' => $post['excerpt'] ?? '',
        'datePublished' => blog_iso_date($post['date'] ?? ''),
        'dateModified' => blog_iso_date($post['modified'] ?? ''),
        'image' => $imageData,
        'author' => $author,
        'publisher' => $org + ['logo' => ['@type' => 'ImageObject', 'url' => rtrim($siteUrl, '/') . '/assets/img/logo/sys_logo.png']],
        'mainEntityOfPage' => $canonical,
        'inLanguage' => 'es-AR',
        'articleSection' => $post['categories'][0]['name'] ?? null,
        'keywords' => $post['tags'] ?? [] ? implode(', ', array_column($post['tags'], 'name')) : null,
    ], fn($v) => $v !== null && $v !== '');
}

function blog_related_query(int $postId, ?int $categoryId): array
{
    $query = ['per_page' => 3, 'exclude' => $postId];
    if ($categoryId !== null) {
        $query['categories'] = $categoryId;
    }
    return $query + ['_embed' => 'wp:featuredmedia,wp:term'];
}

/** Hasta 3 notas de la misma categoría (o las últimas si no hay). */
function blog_get_related(array $post): array
{
    $categoryId = null;
    if (!empty($post['categories'][0]['slug'])) {
        $res = blog_fetch(blog_api_url(BLOG_CMS_URL, 'categories', ['slug' => $post['categories'][0]['slug'], '_fields' => 'id']));
        $categoryId = isset($res['data'][0]['id']) ? (int) $res['data'][0]['id'] : null;
    }
    $res = blog_get_posts(blog_related_query((int) $post['id'], $categoryId));
    if ($categoryId !== null && empty($res['posts'])) {
        $res = blog_get_posts(blog_related_query((int) $post['id'], null));
    }
    return $res['posts'] ?? [];
}

// --- IndexNow (Bing, Yandex, Seznam…) ----------------------------------------

function blog_indexnow_key_valid(string $key): bool
{
    return (bool) preg_match('/^[A-Za-z0-9-]{8,128}\z/', $key);
}

function blog_indexnow_payload(string $siteUrl, string $key, array $urls): array
{
    $base = rtrim($siteUrl, '/');
    return [
        'host' => parse_url($base, PHP_URL_HOST),
        'key' => $key,
        'keyLocation' => $base . '/' . $key . '.txt',
        'urlList' => array_values($urls),
    ];
}

/** Posts cuya fecha de modificación cae dentro de los últimos $seconds (para avisar a IndexNow desde cron). */
function blog_posts_modified_since(array $posts, int $seconds, int $now): array
{
    return array_values(array_filter($posts, function ($post) use ($seconds, $now) {
        $d = blog_datetime((string) ($post['modified'] ?? ''));
        return $d !== null && $d->getTimestamp() >= $now - $seconds;
    }));
}
