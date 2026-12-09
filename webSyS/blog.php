<?php
/**
 * Blog SyS: listado (/blog, /blog?pagina=N) y post (/blog/{slug}).
 * El contenido vive en el WordPress headless; ver includes/blog/wp-client.php.
 */

header('Content-Type: text/html; charset=utf-8');

require_once(__DIR__ . '/config/config.php');
require_once(__DIR__ . '/includes/functions.php');
require_once(__DIR__ . '/includes/security-init.php');
initSecurity();

require_once(__DIR__ . '/includes/blog/wp-client.php');

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$rawSlug = $_GET['slug'] ?? null;
$post = null;
$listing = null;
$cmsDown = false;

if ($rawSlug !== null && $rawSlug !== '') {
    $slug = blog_sanitize_slug($rawSlug);
    if ($slug !== null) {
        try {
            $post = blog_get_post($slug);
        } catch (RuntimeException $ex) {
            $cmsDown = true;
        }
    }
    if ($post === null && !$cmsDown) {
        http_response_code(404);
        include __DIR__ . '/404.php';
        return;
    }
} else {
    $page = blog_sanitize_page($_GET['pagina'] ?? null);
    $listing = blog_get_posts($page);
    $cmsDown = $listing === null;
}

if ($cmsDown) {
    http_response_code(503);
    header('Retry-After: 300');
}

$blogUrl = SITE_URL . '/blog';
if ($post) {
    $titleTag = $post['title'] . ' | Blog - ' . SITE_NAME;
    $description = blog_truncate($post['excerpt'], 160);
    $canonical = SITE_URL . $post['url'];
} else {
    $titleTag = 'Blog - ' . SITE_NAME;
    $description = 'Tips de Tango, novedades, impuestos y casos de clientes de Servicios y Sistemas, distribuidor de Tango Software en el NEA.';
    $canonical = $blogUrl . (isset($page) && $page > 1 ? '?pagina=' . $page : '');
}
$ogImage = ($post['image'] ?? null) ?: SITE_URL . '/assets/img/sharing/serviciosysistemas_.jpg';
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <base href="/">
        <title><?= $e($titleTag) ?></title>
        <meta name="description" content="<?= $e($description) ?>">
        <?php if ($cmsDown): ?>
        <meta name="robots" content="noindex">
        <?php else: ?>
        <link rel="canonical" href="<?= $e($canonical) ?>">
        <?php endif; ?>
        <meta property="og:type" content="<?= $post ? 'article' : 'website' ?>">
        <meta property="og:title" content="<?= $e($post['title'] ?? 'Blog de Servicios y Sistemas') ?>">
        <meta property="og:description" content="<?= $e($description) ?>">
        <meta property="og:url" content="<?= $e($canonical) ?>">
        <meta property="og:image" content="<?= $e($ogImage) ?>">
        <meta property="og:site_name" content="<?= $e(SITE_NAME) ?>">
        <meta property="og:locale" content="es_AR">
        <meta name="twitter:card" content="summary_large_image">
        <?php if ($post): ?>
        <meta property="article:published_time" content="<?= $e($post['date']) ?>">
        <script type="application/ld+json"><?= json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post['title'],
            'description' => $description,
            'datePublished' => $post['date'],
            'image' => $ogImage,
            'author' => ['@type' => 'Organization', 'name' => SITE_NAME],
            'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => SITE_URL],
            'mainEntityOfPage' => $canonical,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
        <?php endif; ?>
        <?php include(__DIR__ . '/includes/link.php'); ?>
        <link rel="stylesheet" href="assets/css/blog.css?v=<?= @filemtime(__DIR__ . '/assets/css/blog.css') ?>">
    </head>

    <body>
        <?php $nav_active = 'blog'; ?>
        <?php include(__DIR__ . '/includes/nav.php'); ?>

        <main class="main-content" id="main-content">

            <section class="position-relative text-white overflow-hidden cult-mesh-bg cult-mesh-bg--blue cult-page-header">
                <div class="cult-hero-grid" aria-hidden="true"></div>
                <div class="container position-relative py-9 py-lg-11" style="z-index:2;">
                    <div class="col-lg-9 mx-auto text-center">
                        <?php if ($post): ?>
                            <a href="blog" class="cult-eyebrow cult-eyebrow--light mb-4 d-inline-flex text-white text-decoration-none">
                                <i class="bx bx-left-arrow-alt" aria-hidden="true"></i> Blog
                            </a>
                            <h1 class="cult-display mb-4"><?= $e($post['title']) ?></h1>
                            <p class="blog-meta mb-0">
                                <?php foreach ($post['categories'] as $cat): ?>
                                    <span class="blog-chip blog-chip--light"><?= $e($cat['name']) ?></span>
                                <?php endforeach; ?>
                                <time datetime="<?= $e($post['date']) ?>"><?= $e($post['date_label']) ?></time>
                            </p>
                        <?php else: ?>
                            <span class="cult-eyebrow cult-eyebrow--light mb-4 d-inline-flex">
                                <i class="bx bx-news" aria-hidden="true"></i> Blog
                            </span>
                            <h1 class="cult-display cult-display--hero mb-4">Ideas para <span class="cult-shimmer-text--bright">gestionar mejor</span></h1>
                            <p class="lead mx-auto mb-0" style="max-width:38rem;opacity:.85;">
                                Tips de Tango, novedades, impuestos y casos reales de empresas del NEA.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="py-7 py-lg-9 bg-body">
                <div class="container">
                <?php if ($cmsDown): ?>
                    <div class="blog-empty text-center mx-auto">
                        <i class="bx bx-wifi-off display-5 text-muted" aria-hidden="true"></i>
                        <h2 class="h4 mt-3">El blog no está disponible en este momento</h2>
                        <p class="text-muted">Probá de nuevo en unos minutos.</p>
                    </div>

                <?php elseif ($post): ?>
                    <article class="blog-article mx-auto">
                        <?php if ($post['image']): ?>
                            <img class="blog-article__cover" src="<?= $e($post['image']) ?>" alt="<?= $e($post['image_alt']) ?>">
                        <?php endif; ?>
                        <div class="blog-content">
                            <?= $post['content'] /* HTML del CMS, filtrado por blog_clean_html() */ ?>
                        </div>
                        <?php if ($post['tags']): ?>
                            <p class="blog-tags">
                                <?php foreach ($post['tags'] as $tag): ?>
                                    <span class="blog-chip">#<?= $e($tag['name']) ?></span>
                                <?php endforeach; ?>
                            </p>
                        <?php endif; ?>
                        <p class="mt-5"><a href="blog" class="btn btn-outline-primary"><i class="bx bx-left-arrow-alt me-1"></i>Volver al blog</a></p>
                    </article>

                <?php elseif (!$listing['posts']): ?>
                    <div class="blog-empty text-center mx-auto">
                        <h2 class="h4">Muy pronto vas a encontrar acá nuestras primeras notas</h2>
                    </div>

                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($listing['posts'] as $item): ?>
                            <div class="col-md-6 col-lg-4">
                                <article class="blog-card h-100">
                                    <a href="<?= $e(ltrim($item['url'], '/')) ?>" class="blog-card__link">
                                        <div class="blog-card__media">
                                            <?php if ($item['image']): ?>
                                                <img src="<?= $e($item['image']) ?>" alt="<?= $e($item['image_alt']) ?>" loading="lazy">
                                            <?php else: ?>
                                                <i class="bx bx-news" aria-hidden="true"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="blog-card__body">
                                            <p class="blog-card__meta">
                                                <?php if ($item['categories']): ?>
                                                    <span class="blog-chip"><?= $e($item['categories'][0]['name']) ?></span>
                                                <?php endif; ?>
                                                <time datetime="<?= $e($item['date']) ?>"><?= $e($item['date_label']) ?></time>
                                            </p>
                                            <h2 class="blog-card__title"><?= $e($item['title']) ?></h2>
                                            <p class="blog-card__excerpt"><?= $e(blog_truncate($item['excerpt'], 160)) ?></p>
                                        </div>
                                    </a>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($listing['total_pages'] > 1): ?>
                        <nav class="blog-pager" aria-label="Páginas del blog">
                            <?php if ($page > 1): ?>
                                <a class="btn btn-outline-primary" href="blog<?= $page > 2 ? '?pagina=' . ($page - 1) : '' ?>">← Más recientes</a>
                            <?php endif; ?>
                            <span class="text-muted">Página <?= $page ?> de <?= (int) $listing['total_pages'] ?></span>
                            <?php if ($page < $listing['total_pages']): ?>
                                <a class="btn btn-outline-primary" href="blog?pagina=<?= $page + 1 ?>">Anteriores →</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
            </section>

        </main>

        <?php include(__DIR__ . '/includes/footer.php'); ?>
        <?php include(__DIR__ . '/includes/script.php'); ?>
    </body>
</html>
