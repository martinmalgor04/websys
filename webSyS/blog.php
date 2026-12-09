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
require_once(__DIR__ . '/includes/blog/filters.php');
require_once(__DIR__ . '/includes/blog/feed.php');
require_once(__DIR__ . '/includes/blog/seo.php');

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
    $filters = blog_filters_from_request($_GET);
    $page = $filters['pagina'];
    $allCategories = blog_get_terms('categories');
    $allTags = blog_get_terms('tags');
    $categories = blog_terms_with_posts($allCategories); // solo para los chips
    $activeCategory = blog_find_term(blog_decode_term_names($allCategories), $filters['categoria']);
    $activeTag = blog_find_term(blog_decode_term_names($allTags), $filters['etiqueta']);

    // Un filtro con slug desconocido es una URL rota: 404 (salvo que el CMS esté caído).
    // Una categoría existente sin notas muestra el listado vacío.
    if (($filters['categoria'] && !$activeCategory && $allCategories) || ($filters['etiqueta'] && !$activeTag && $allTags)) {
        http_response_code(404);
        include __DIR__ . '/404.php';
        return;
    }

    $listing = blog_get_posts(blog_posts_query(
        $page,
        $activeCategory['id'] ?? null,
        $activeTag['id'] ?? null,
        $filters['q']
    ));
    // WordPress responde 400 a una página fuera de rango: tratarla como inexistente.
    if ($listing === null && $page > 1) {
        http_response_code(404);
        include __DIR__ . '/404.php';
        return;
    }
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
    $section = $activeCategory['name'] ?? (isset($activeTag) && $activeTag ? '#' . $activeTag['name'] : null);
    $titleTag = ($section ? $section . ' | ' : '') . 'Blog - ' . SITE_NAME;
    $description = 'Tips de Tango, novedades, impuestos y casos de clientes de Servicios y Sistemas, distribuidor de Tango Software en el NEA.';
    // Las búsquedas no se indexan; categorías y etiquetas sí, con su propia URL canónica.
    $isSearch = !empty($filters['q']);
    $canonical = SITE_URL . '/' . blog_list_url($isSearch ? [] : $filters);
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
        <?php if ($cmsDown || !empty($isSearch)): ?>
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
        <link rel="alternate" type="application/rss+xml" title="Blog de <?= $e(SITE_NAME) ?>" href="<?= $e(SITE_URL) ?>/blog/feed">
        <?php
        $jsonLd = fn($data) => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        if ($post):
            $article = blog_article_schema(['excerpt' => $description] + $post, $canonical, $ogImage, SITE_NAME, SITE_URL);
        ?>
        <meta property="article:published_time" content="<?= $e($article['datePublished'] ?? '') ?>">
        <meta property="article:modified_time" content="<?= $e($article['dateModified'] ?? '') ?>">
        <?php if (!empty($post['image_width'])): ?>
        <meta property="og:image:width" content="<?= (int) $post['image_width'] ?>">
        <meta property="og:image:height" content="<?= (int) $post['image_height'] ?>">
        <?php endif; ?>
        <script type="application/ld+json"><?= $jsonLd($article) ?></script>
        <script type="application/ld+json"><?= $jsonLd(blog_breadcrumb_schema(SITE_URL, $post['categories'][0] ?? null, $post['title'], $canonical)) ?></script>
        <?php elseif (!$cmsDown): ?>
        <script type="application/ld+json"><?= $jsonLd(blog_breadcrumb_schema(SITE_URL, $activeCategory ?? null, null, null)) ?></script>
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
                                    <a class="blog-chip blog-chip--light" href="<?= $e(blog_list_url(['categoria' => $cat['slug']])) ?>"><?= $e($cat['name']) ?></a>
                                <?php endforeach; ?>
                                <time datetime="<?= $e($post['date']) ?>"><?= $e($post['date_label']) ?></time>
                            </p>
                            <?php if ($post['author'] !== ''): ?>
                                <p class="blog-byline mt-3 mb-0">
                                    <?php if ($post['author_avatar'] !== ''): ?>
                                        <img class="blog-byline__avatar" src="<?= $e($post['author_avatar']) ?>" alt="" width="40" height="40" loading="lazy">
                                    <?php endif; ?>
                                    <span>Por
                                        <?php if ($post['author_url'] !== ''): ?>
                                            <a href="<?= $e($post['author_url']) ?>" rel="author noopener" target="_blank"><?= $e($post['author']) ?></a>
                                        <?php else: ?>
                                            <?= $e($post['author']) ?>
                                        <?php endif; ?>
                                    </span>
                                </p>
                            <?php endif; ?>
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
                            <img class="blog-article__cover" src="<?= $e($post['image']) ?>" alt="<?= $e($post['image_alt']) ?>"<?= $post['image_width'] ? ' width="' . (int) $post['image_width'] . '" height="' . (int) $post['image_height'] . '"' : '' ?> fetchpriority="high">
                        <?php endif; ?>
                        <div class="blog-content">
                            <?= $post['content'] /* HTML del CMS, filtrado por blog_clean_html() */ ?>
                        </div>
                        <?php if ($post['tags']): ?>
                            <p class="blog-tags">
                                <?php foreach ($post['tags'] as $tag): ?>
                                    <a class="blog-chip" href="<?= $e(blog_list_url(['etiqueta' => $tag['slug']])) ?>">#<?= $e($tag['name']) ?></a>
                                <?php endforeach; ?>
                            </p>
                        <?php endif; ?>
                        <?php $share = blog_share_links($canonical, $post['title']); ?>
                        <div class="blog-share" aria-label="Compartir esta nota">
                            <span class="blog-share__label">Compartir</span>
                            <a class="blog-share__btn" href="<?= $e($share['whatsapp']) ?>" target="_blank" rel="noopener" aria-label="Compartir por WhatsApp"><i class="bx bxl-whatsapp" aria-hidden="true"></i></a>
                            <a class="blog-share__btn" href="<?= $e($share['linkedin']) ?>" target="_blank" rel="noopener" aria-label="Compartir en LinkedIn"><i class="bx bxl-linkedin" aria-hidden="true"></i></a>
                            <a class="blog-share__btn" href="<?= $e($share['facebook']) ?>" target="_blank" rel="noopener" aria-label="Compartir en Facebook"><i class="bx bxl-facebook" aria-hidden="true"></i></a>
                            <a class="blog-share__btn" href="<?= $e($share['x']) ?>" target="_blank" rel="noopener" aria-label="Compartir en X"><i class="bx bxl-twitter" aria-hidden="true"></i></a>
                            <button type="button" class="blog-share__btn" data-copy-url="<?= $e($canonical) ?>" aria-label="Copiar link"><i class="bx bx-link" aria-hidden="true"></i></button>
                            <span class="blog-share__copied" role="status" aria-live="polite"></span>
                        </div>
                        <script>
                            document.querySelectorAll('[data-copy-url]').forEach(function (btn) {
                                btn.addEventListener('click', function () {
                                    var status = btn.parentNode.querySelector('.blog-share__copied');
                                    if (!navigator.clipboard) { window.prompt('Copiá el link:', btn.dataset.copyUrl); return; }
                                    navigator.clipboard.writeText(btn.dataset.copyUrl).then(function () {
                                        status.textContent = 'Link copiado';
                                        setTimeout(function () { status.textContent = ''; }, 2500);
                                    });
                                });
                            });
                        </script>
                        <p class="mt-5"><a href="blog" class="btn btn-outline-primary"><i class="bx bx-left-arrow-alt me-1"></i>Volver al blog</a></p>
                    </article>

                    <?php $related = blog_get_related($post); ?>
                    <?php if ($related): ?>
                        <aside class="blog-related" aria-labelledby="blog-related-title">
                            <h2 id="blog-related-title" class="h4 mb-4">Seguí leyendo</h2>
                            <div class="row g-4">
                                <?php foreach ($related as $item): ?>
                                    <div class="col-md-4">
                                        <a class="blog-related__item" href="<?= $e(ltrim($item['url'], '/')) ?>">
                                            <?php if ($item['image']): ?>
                                                <img src="<?= $e($item['image']) ?>" alt="" loading="lazy" decoding="async"<?= $item['image_width'] ? ' width="' . (int) $item['image_width'] . '" height="' . (int) $item['image_height'] . '"' : '' ?>>
                                            <?php endif; ?>
                                            <span class="blog-related__title"><?= $e($item['title']) ?></span>
                                            <span class="blog-related__date"><?= $e($item['date_label']) ?></span>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </aside>
                    <?php endif; ?>

                <?php else: ?>
                    <?php $isFiltered = $activeCategory || $activeTag || $filters['q']; ?>
                    <div class="blog-toolbar">
                        <form class="blog-search" action="blog" method="get" role="search">
                            <?php if ($activeCategory): ?><input type="hidden" name="categoria" value="<?= $e($activeCategory['slug']) ?>"><?php endif; ?>
                            <?php if ($activeTag): ?><input type="hidden" name="etiqueta" value="<?= $e($activeTag['slug']) ?>"><?php endif; ?>
                            <label class="visually-hidden" for="blog-q">Buscar en el blog</label>
                            <i class="bx bx-search" aria-hidden="true"></i>
                            <input id="blog-q" type="search" name="q" maxlength="100" placeholder="Buscar notas…" value="<?= $e($filters['q'] ?? '') ?>">
                        </form>
                        <?php if ($categories): ?>
                            <nav class="blog-cats" aria-label="Categorías del blog">
                                <a class="blog-chip blog-chip--filter<?= $activeCategory ? '' : ' is-active' ?>" href="<?= $e(blog_list_url(['q' => $filters['q']])) ?>">Todas</a>
                                <?php foreach ($categories as $cat): ?>
                                    <a class="blog-chip blog-chip--filter<?= ($activeCategory['slug'] ?? null) === $cat['slug'] ? ' is-active' : '' ?>"
                                       href="<?= $e(blog_list_url(['categoria' => $cat['slug'], 'q' => $filters['q']])) ?>"><?= $e($cat['name']) ?></a>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>
                    </div>

                    <?php if ($isFiltered): ?>
                        <p class="blog-filter-summary">
                            <?php if ($filters['q']): ?>Resultados para <strong>“<?= $e($filters['q']) ?>”</strong><?php endif; ?>
                            <?php if ($activeTag): ?><?= $filters['q'] ? ' · ' : '' ?>Etiqueta <strong>#<?= $e($activeTag['name']) ?></strong><?php endif; ?>
                            <?php if ($activeCategory && !$filters['q'] && !$activeTag): ?>Categoría <strong><?= $e($activeCategory['name']) ?></strong><?php endif; ?>
                            · <a href="blog">Ver todas las notas</a>
                        </p>
                    <?php endif; ?>

                    <?php if (!$listing['posts']): ?>
                    <div class="blog-empty text-center mx-auto">
                        <?php if ($isFiltered): ?>
                            <h2 class="h4">No encontramos notas con ese criterio</h2>
                            <p class="text-muted">Probá con otras palabras o <a href="blog">mirá todas las notas</a>.</p>
                        <?php else: ?>
                            <h2 class="h4">Muy pronto vas a encontrar acá nuestras primeras notas</h2>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($listing['posts'] as $item): ?>
                            <div class="col-md-6 col-lg-4">
                                <article class="blog-card h-100">
                                    <a href="<?= $e(ltrim($item['url'], '/')) ?>" class="blog-card__link">
                                        <div class="blog-card__media">
                                            <?php if ($item['image']): ?>
                                                <img src="<?= $e($item['image']) ?>" alt="<?= $e($item['image_alt']) ?>" loading="lazy" decoding="async"<?= $item['image_width'] ? ' width="' . (int) $item['image_width'] . '" height="' . (int) $item['image_height'] . '"' : '' ?>>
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
                                                <?php if ($item['author'] !== ''): ?>· <?= $e($item['author']) ?><?php endif; ?>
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
                                <a class="btn btn-outline-primary" href="<?= $e(blog_list_url(['pagina' => $page - 1] + $filters)) ?>">← Más recientes</a>
                            <?php endif; ?>
                            <span class="text-muted">Página <?= $page ?> de <?= (int) $listing['total_pages'] ?></span>
                            <?php if ($page < $listing['total_pages']): ?>
                                <a class="btn btn-outline-primary" href="<?= $e(blog_list_url(['pagina' => $page + 1] + $filters)) ?>">Anteriores →</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
            </section>

        </main>

        <?php include(__DIR__ . '/includes/footer.php'); ?>
        <?php include(__DIR__ . '/includes/script.php'); ?>
    </body>
</html>
