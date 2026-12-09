<?php
/**
 * Cliente del blog: lee el WordPress headless (cms.serviciosysistemas.com.ar)
 * por la API REST pública y cachea las respuestas en disco.
 *
 * Solo lectura y solo contenido publicado: no usa credenciales.
 * Si el CMS no responde se sirve la última copia en caché (aunque esté vencida).
 */

if (!defined('BLOG_CMS_URL')) {
    define('BLOG_CMS_URL', 'https://cms.serviciosysistemas.com.ar');
}
if (!defined('BLOG_CACHE_TTL')) {
    define('BLOG_CACHE_TTL', 300); // segundos
}
if (!defined('BLOG_PER_PAGE')) {
    define('BLOG_PER_PAGE', 9);
}

const BLOG_MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
    'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

function blog_sanitize_slug(?string $slug): ?string
{
    $slug = trim((string) $slug, '/');
    return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) && strlen($slug) <= 200 ? $slug : null;
}

function blog_sanitize_page($page): int
{
    if (!is_string($page) || !ctype_digit($page) || (int) $page < 1) {
        return 1;
    }
    return min((int) $page, 1000);
}

function blog_api_url(string $base, string $endpoint, array $query): string
{
    $url = rtrim($base, '/') . '/wp-json/wp/v2/' . $endpoint;
    return $query ? $url . '?' . http_build_query($query) : $url;
}

function blog_format_date(string $iso): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $iso, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return '';
    }
    return (int) $m[3] . ' de ' . BLOG_MONTHS[(int) $m[2] - 1] . ' de ' . $m[1];
}

function blog_plain_text(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text));
}

/** Recorta a $max caracteres (no bytes), en el último espacio, con "…". */
function blog_truncate(string $text, int $max): string
{
    if (mb_strlen($text, 'UTF-8') <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max, 'UTF-8');
    $space = mb_strrpos($cut, ' ', 0, 'UTF-8');
    if ($space !== false) {
        $cut = mb_substr($cut, 0, $space, 'UTF-8');
    }
    return rtrim($cut, " ,.;:-") . '…';
}

/**
 * Quita <script>, <style>, atributos on* y URLs javascript: del HTML del post.
 * WordPress ya filtra lo que escriben Autores y Colaboradores; esto es una
 * segunda barrera por si un administrador pega algo peligroso.
 */
function blog_clean_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="blog-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $xpath = new DOMXPath($doc);
    foreach (iterator_to_array($xpath->query('//script|//style|//object|//embed')) as $node) {
        $node->parentNode->removeChild($node);
    }
    foreach (iterator_to_array($xpath->query('//@*')) as $attr) {
        $name = strtolower($attr->nodeName);
        $isUrl = in_array($name, ['href', 'src', 'action', 'formaction', 'xlink:href'], true);
        if (strpos($name, 'on') === 0 || ($isUrl && preg_match('/^\s*(javascript|vbscript|data):/i', $attr->nodeValue))) {
            $attr->ownerElement->removeAttributeNode($attr);
        }
    }

    $root = $doc->getElementById('blog-root') ?: $xpath->query('//div[@id="blog-root"]')->item(0);
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

function blog_map_terms(array $groups, string $taxonomy): array
{
    $terms = [];
    foreach ($groups as $group) {
        foreach ((array) $group as $term) {
            if (($term['taxonomy'] ?? '') === $taxonomy) {
                $terms[] = ['name' => html_entity_decode($term['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'slug' => $term['slug']];
            }
        }
    }
    return $terms;
}

/** Avatar más grande que informe WordPress (avatar_urls: tamaño => URL), o '' si no hay. */
function blog_author_avatar($avatars): string
{
    if (!is_array($avatars) || !$avatars) {
        return '';
    }
    krsort($avatars, SORT_NUMERIC);
    return (string) reset($avatars);
}

function blog_map_post(array $wp): array
{
    $embedded = $wp['_embedded'] ?? [];
    $media = $embedded['wp:featuredmedia'][0] ?? [];
    $terms = $embedded['wp:term'] ?? [];
    $slug = (string) ($wp['slug'] ?? '');

    return [
        'id' => (int) ($wp['id'] ?? 0),
        'slug' => $slug,
        'url' => '/blog/' . $slug,
        'title' => blog_plain_text($wp['title']['rendered'] ?? ''),
        'excerpt' => blog_plain_text($wp['excerpt']['rendered'] ?? ''),
        'content' => blog_clean_html($wp['content']['rendered'] ?? ''),
        'date' => (string) ($wp['date'] ?? ''),
        'date_label' => blog_format_date((string) ($wp['date'] ?? '')),
        'modified' => (string) ($wp['modified'] ?? $wp['date'] ?? ''),
        'author' => (string) ($embedded['author'][0]['name'] ?? ''),
        'author_url' => (string) ($embedded['author'][0]['url'] ?? ''),
        'author_avatar' => blog_author_avatar($embedded['author'][0]['avatar_urls'] ?? []),
        'image' => $media['source_url'] ?? null,
        'image_width' => isset($media['media_details']['width']) ? (int) $media['media_details']['width'] : null,
        'image_height' => isset($media['media_details']['height']) ? (int) $media['media_details']['height'] : null,
        'image_alt' => (string) ($media['alt_text'] ?? ''),
        'categories' => blog_map_terms($terms, 'category'),
        'tags' => blog_map_terms($terms, 'post_tag'),
    ];
}

/** GET real con cURL. Devuelve ['status','body','headers'] o null si falla la red. */
function blog_http_get(string $url): ?array
{
    $headers = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT => 'SyS-Web-Blog/1.0',
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$headers) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return strlen($line);
        },
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return $body === false ? null : ['status' => $status, 'body' => $body, 'headers' => $headers];
}

function blog_cache_dir(): string
{
    return sys_get_temp_dir() . '/sys-blog-cache';
}

/**
 * Pide una URL de la API con caché en disco.
 * Devuelve ['data' => mixed, 'total_pages' => int] o null si no hay datos.
 */
function blog_fetch(string $url, ?string $cacheDir = null, ?int $ttl = null, ?callable $http = null): ?array
{
    $cacheDir = $cacheDir ?? blog_cache_dir();
    $ttl = $ttl ?? BLOG_CACHE_TTL;
    $http = $http ?? 'blog_http_get';
    $file = $cacheDir . '/' . sha1($url) . '.json';

    $cached = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    if ($cached && $ttl > 0 && filemtime($file) + $ttl > time()) {
        return $cached;
    }

    $res = $http($url);
    if ($res && $res['status'] === 200) {
        $data = json_decode($res['body'], true);
        if (is_array($data)) {
            $result = ['data' => $data, 'total_pages' => max(1, (int) ($res['headers']['x-wp-totalpages'] ?? 1))];
            if (is_dir($cacheDir) || @mkdir($cacheDir, 0700, true)) {
                @file_put_contents($file . '.tmp', json_encode($result), LOCK_EX);
                @rename($file . '.tmp', $file);
            }
            return $result;
        }
    }
    return $cached ?: null;
}

/** Listado paginado de posts publicados; $query viene de blog_posts_query(). */
function blog_get_posts(array $query): ?array
{
    $res = blog_fetch(blog_api_url(BLOG_CMS_URL, 'posts', $query));
    if ($res === null) {
        return null;
    }
    return ['posts' => array_map('blog_map_post', $res['data']), 'total_pages' => $res['total_pages']];
}

/** Un post por slug, o null si no existe. Lanza RuntimeException si el CMS no responde. */
function blog_get_post(string $slug): ?array
{
    $res = blog_fetch(blog_api_url(BLOG_CMS_URL, 'posts', [
        'slug' => $slug,
        '_embed' => 'author,wp:featuredmedia,wp:term',
    ]));
    if ($res === null) {
        throw new RuntimeException('CMS no disponible');
    }
    return isset($res['data'][0]) ? blog_map_post($res['data'][0]) : null;
}
