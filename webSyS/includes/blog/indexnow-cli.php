<?php
/**
 * Avisa a IndexNow (Bing, Yandex, Seznam…) que hay URLs nuevas o modificadas.
 *
 *   php indexnow-cli.php --since=2            # notas creadas o editadas en las últimas 2 horas (para cron)
 *   php indexnow-cli.php --latest             # las últimas 10 notas del blog + /blog
 *   php indexnow-cli.php URL [URL...]         # URLs puntuales
 *   php indexnow-cli.php --dry-run --latest   # muestra el payload sin enviarlo
 *
 * Cron en cPanel (cada hora; la ventana de 2 h cubre un cron que se atrasa):
 *   0 * * * * /usr/local/bin/php /home/USUARIO/public_html/includes/blog/indexnow-cli.php --since=2 >/dev/null 2>&1
 * Vive en includes/ porque el .htaccess bloquea ese directorio desde la web y porque
 * el deploy solo publica webSyS/. Además corta si no se lo invoca por CLI.
 *
 * La clave es pública por diseño: vive en webSyS/<clave>.txt y se sirve en la raíz del sitio.
 * Google no usa IndexNow (lee el sitemap); esto acelera Bing y los buscadores que lo comparten.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2); // webSyS/
require __DIR__ . '/wp-client.php';
require __DIR__ . '/feed.php';
require __DIR__ . '/seo.php';

const SITE = 'https://serviciosysistemas.com.ar';

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$args = array_values(array_diff($args, ['--dry-run']));
$since = null;
foreach ($args as $i => $arg) {
    if (preg_match('/^--since=(\d+)$/', $arg, $m) && (int) $m[1] > 0) {
        $since = (int) $m[1];
        unset($args[$i]);
    }
}
$args = array_values($args);

$keys = array_filter(
    array_map(fn($f) => basename($f, '.txt'), glob($root . '/*.txt') ?: []),
    fn($k) => $k !== 'robots' && blog_indexnow_key_valid($k)
);
if (count($keys) !== 1) {
    fwrite(STDERR, "Se esperaba exactamente una clave IndexNow en webSyS/<clave>.txt\n");
    exit(2);
}
$key = reset($keys);

if ($since !== null && !$args) {
    $listing = blog_get_posts(['per_page' => 10, 'page' => 1, '_fields' => 'slug,date,modified,title']);
    if ($listing === null) {
        fwrite(STDERR, "El CMS no respondió\n");
        exit(1);
    }
    $changed = blog_posts_modified_since($listing['posts'], $since * 3600, time());
    if (!$changed) {
        echo "Sin cambios en las últimas $since h\n";
        exit(0);
    }
    $urls = array_column(blog_sitemap_entries($changed, SITE), 'loc');
} elseif ($args === ['--latest']) {
    $listing = blog_get_posts(['per_page' => 10, 'page' => 1, '_fields' => 'slug,date,modified,title']);
    if ($listing === null) {
        fwrite(STDERR, "El CMS no respondió\n");
        exit(1);
    }
    $urls = array_column(blog_sitemap_entries($listing['posts'], SITE), 'loc');
} else {
    $urls = array_values(array_filter($args, fn($u) => strpos($u, SITE . '/') === 0));
    if (!$urls) {
        fwrite(STDERR, "Uso: php indexnow-cli.php [--dry-run] --since=HORAS | --latest | URL...  (URLs de " . SITE . ")\n");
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
