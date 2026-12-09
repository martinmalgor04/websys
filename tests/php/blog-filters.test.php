<?php
/**
 * Tests for blog filters and search (webSyS/includes/blog/filters.php).
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/blog/wp-client.php';
require __DIR__ . '/../../webSyS/includes/blog/filters.php';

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

// --- search text -----------------------------------------------------------
check('query: trims and collapses spaces', 'factura electrónica', blog_sanitize_query("  factura   electrónica \n"));
check('query: empty is null', null, blog_sanitize_query('   '));
check('query: missing is null', null, blog_sanitize_query(null));
check('query: non-string is null', null, blog_sanitize_query(['x']));
check('query: strips tags', 'hola', blog_sanitize_query('<b>hola</b>'));
check('query: capped at 100 chars', 100, mb_strlen(blog_sanitize_query(str_repeat('ñ', 150)), 'UTF-8'));

// --- filters from request --------------------------------------------------
check(
    'filters: reads and sanitizes request',
    ['categoria' => 'tips-de-tango', 'etiqueta' => null, 'q' => 'stock', 'pagina' => 2],
    blog_filters_from_request(['categoria' => 'tips-de-tango', 'etiqueta' => 'Mal Slug', 'q' => ' stock ', 'pagina' => '2'])
);
check(
    'filters: defaults',
    ['categoria' => null, 'etiqueta' => null, 'q' => null, 'pagina' => 1],
    blog_filters_from_request([])
);

// --- list url --------------------------------------------------------------
check('url: plain', 'blog', blog_list_url([]));
check('url: page 1 omitted', 'blog', blog_list_url(['pagina' => 1]));
check('url: category + page', 'blog?categoria=tips-de-tango&pagina=2', blog_list_url(['categoria' => 'tips-de-tango', 'pagina' => 2]));
check('url: search encoded', 'blog?q=factura+electr%C3%B3nica', blog_list_url(['q' => 'factura electrónica']));
check('url: drops nulls', 'blog?etiqueta=delta', blog_list_url(['categoria' => null, 'etiqueta' => 'delta', 'q' => null]));

// --- term lookup -----------------------------------------------------------
$terms = [
    ['id' => 2, 'name' => 'Tips de Tango', 'slug' => 'tips-de-tango', 'count' => 3],
    ['id' => 4, 'name' => 'Impuestos y normativa', 'slug' => 'impuestos-y-normativa', 'count' => 0],
];
check('term: found by slug', ['id' => 2, 'name' => 'Tips de Tango', 'slug' => 'tips-de-tango', 'count' => 3], blog_find_term($terms, 'tips-de-tango'));
check('term: unknown slug', null, blog_find_term($terms, 'otra'));
check('term: null slug', null, blog_find_term($terms, null));
check('term: only with posts', ['tips-de-tango'], array_column(blog_terms_with_posts($terms), 'slug'));
check(
    'term: decodes entities in names',
    'Gestión & negocio',
    blog_terms_with_posts([['id' => 5, 'name' => 'Gesti&oacute;n &amp; negocio', 'slug' => 'g', 'count' => 1]])[0]['name']
);

check(
    'term: decode names keeps empty terms',
    ['Impuestos & normativa'],
    array_column(blog_decode_term_names([['id' => 4, 'name' => 'Impuestos &amp; normativa', 'slug' => 'i', 'count' => 0]]), 'name')
);

// --- api query -------------------------------------------------------------
check(
    'api query: all filters',
    ['per_page' => 9, 'page' => 2, '_embed' => 'author,wp:featuredmedia,wp:term', 'categories' => 2, 'tags' => 8, 'search' => 'stock'],
    blog_posts_query(2, 2, 8, 'stock')
);
check(
    'api query: none',
    ['per_page' => 9, 'page' => 1, '_embed' => 'author,wp:featuredmedia,wp:term'],
    blog_posts_query(1, null, null, null)
);

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
