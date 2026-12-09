<?php
/**
 * Avisa a IndexNow (Bing, Yandex, Seznam…) que hay URLs nuevas o modificadas.
 *
 *   php scripts/indexnow.php --latest            # las últimas 10 notas del blog + /blog
 *   php scripts/indexnow.php URL [URL...]        # URLs puntuales
 *   php scripts/indexnow.php --dry-run --latest  # muestra el payload sin enviarlo
 *
 * La clave es pública por diseño: vive en webSyS/<clave>.txt y se sirve en la raíz del sitio.
 * Google no usa IndexNow (lee el sitemap); esto acelera Bing y los buscadores que lo comparten.
 */

$root = dirname(__DIR__);
require $root . '/webSyS/includes/blog/wp-client.php';
require $root . '/webSyS/includes/blog/feed.php';
require $root . '/webSyS/includes/blog/seo.php';

const SITE = 'https://serviciosysistemas.com.ar';

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$args = array_values(array_diff($args, ['--dry-run']));

$keys = array_filter(
    array_map(fn($f) => basename($f, '.txt'), glob($root . '/webSyS/*.txt') ?: []),
    fn($k) => $k !== 'robots' && blog_indexnow_key_valid($k)
);
if (count($keys) !== 1) {
    fwrite(STDERR, "Se esperaba exactamente una clave IndexNow en webSyS/<clave>.txt\n");
    exit(2);
}
$key = reset($keys);

if ($args === ['--latest']) {
    $listing = blog_get_posts(['per_page' => 10, 'page' => 1, '_fields' => 'slug,date,modified,title']);
    if ($listing === null) {
        fwrite(STDERR, "El CMS no respondió\n");
        exit(1);
    }
    $urls = array_column(blog_sitemap_entries($listing['posts'], SITE), 'loc');
} else {
    $urls = array_values(array_filter($args, fn($u) => strpos($u, SITE . '/') === 0));
    if (!$urls) {
        fwrite(STDERR, "Uso: php scripts/indexnow.php [--dry-run] --latest | URL...  (URLs de " . SITE . ")\n");
        exit(2);
    }
}

$payload = json_encode(blog_indexnow_payload(SITE, $key, $urls), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if ($dryRun) {
    echo $payload, "\n";
    exit(0);
}

$ch = curl_init('https://api.indexnow.org/indexnow');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$body = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

// 200 = recibido, 202 = recibido y la clave se valida después.
echo "IndexNow respondió $status para " . count($urls) . " URL(s)\n";
if ($status !== 200 && $status !== 202) {
    echo $body, "\n";
    exit(1);
}
