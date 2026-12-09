<?php
/**
 * RSS del blog: /blog/feed. Últimas 20 notas publicadas en el CMS.
 */

require_once(__DIR__ . '/config/config.php');
require_once(__DIR__ . '/includes/blog/wp-client.php');
require_once(__DIR__ . '/includes/blog/filters.php');
require_once(__DIR__ . '/includes/blog/feed.php');

$listing = blog_get_posts(['per_page' => 20, 'page' => 1, '_embed' => 'author,wp:featuredmedia,wp:term']);

if ($listing === null) {
    http_response_code(503);
    header('Retry-After: 300');
    header('Content-Type: text/plain; charset=utf-8');
    echo "El blog no está disponible en este momento.\n";
    return;
}

header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=600');
echo blog_rss_xml(
    $listing['posts'],
    SITE_URL,
    'Blog de ' . SITE_NAME,
    'Tips de Tango, novedades, impuestos y casos de clientes de Servicios y Sistemas, distribuidor de Tango Software en el NEA.'
);
