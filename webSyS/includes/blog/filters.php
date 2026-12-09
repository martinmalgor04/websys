<?php
/**
 * Filtros del blog: categoría (?categoria=), etiqueta (?etiqueta=), búsqueda (?q=)
 * y página (?pagina=). Requiere includes/blog/wp-client.php.
 */

const BLOG_QUERY_MAX = 100;

function blog_sanitize_query($q): ?string
{
    if (!is_string($q)) {
        return null;
    }
    $q = trim(preg_replace('/\s+/u', ' ', strip_tags($q)) ?? '');
    return $q === '' ? null : mb_substr($q, 0, BLOG_QUERY_MAX, 'UTF-8');
}

function blog_filters_from_request(array $get): array
{
    $slug = fn($v) => is_string($v) ? blog_sanitize_slug($v) : null;
    return [
        'categoria' => $slug($get['categoria'] ?? null),
        'etiqueta' => $slug($get['etiqueta'] ?? null),
        'q' => blog_sanitize_query($get['q'] ?? null),
        'pagina' => blog_sanitize_page($get['pagina'] ?? null),
    ];
}

/** URL relativa del listado con los filtros dados (sin nulos ni página 1). */
function blog_list_url(array $filters): string
{
    $params = [];
    foreach (['categoria', 'etiqueta', 'q', 'pagina'] as $key) {
        $value = $filters[$key] ?? null;
        if ($value === null || $value === '' || ($key === 'pagina' && (int) $value <= 1)) {
            continue;
        }
        $params[$key] = $value;
    }
    return $params ? 'blog?' . http_build_query($params) : 'blog';
}

function blog_find_term(array $terms, ?string $slug): ?array
{
    if ($slug === null) {
        return null;
    }
    foreach ($terms as $term) {
        if (($term['slug'] ?? null) === $slug) {
            return $term;
        }
    }
    return null;
}

/** Todos los términos, con el nombre decodificado (WordPress manda entidades HTML). */
function blog_decode_term_names(array $terms): array
{
    return array_map(function ($term) {
        $term['name'] = html_entity_decode((string) ($term['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $term;
    }, $terms);
}

/** Términos con al menos un post publicado, con el nombre decodificado. */
function blog_terms_with_posts(array $terms): array
{
    return array_values(array_filter(
        blog_decode_term_names($terms),
        fn($term) => (int) ($term['count'] ?? 0) > 0
    ));
}

function blog_posts_query(int $page, ?int $categoryId, ?int $tagId, ?string $search): array
{
    $query = ['per_page' => BLOG_PER_PAGE, 'page' => $page, '_embed' => 'author,wp:featuredmedia,wp:term'];
    if ($categoryId !== null) {
        $query['categories'] = $categoryId;
    }
    if ($tagId !== null) {
        $query['tags'] = $tagId;
    }
    if ($search !== null) {
        $query['search'] = $search;
    }
    return $query;
}

/** Categorías o etiquetas del CMS ('categories' | 'tags'), o [] si no responde. */
function blog_get_terms(string $taxonomy): array
{
    $res = blog_fetch(blog_api_url(BLOG_CMS_URL, $taxonomy, [
        'per_page' => 100,
        '_fields' => 'id,name,slug,count',
        'orderby' => 'count',
        'order' => 'desc',
    ]));
    return $res['data'] ?? [];
}
