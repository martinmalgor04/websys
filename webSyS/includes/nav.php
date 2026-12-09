<?php
require_once __DIR__ . '/nav-active.php';
$nav_active = $nav_active ?? null;
?>
<header class="header-transparent sticky-fixed">
      <nav class="navbar navbar-expand-lg fixed-top navbar-light navbar-link-white">
        <div class="navbar-fixed-bg position-absolute"></div>
			<div class="container position-relative z-1">
					  <a class="navbar-brand" href="index.php" style="width:360px;max-width:60vw;">
						<picture>
							<source srcset="assets/img/logo/sys_logo.webp" type="image/webp">
							<img src="assets/img/logo/sys_logo.png" alt="Logo - Servicios y Sistemas" style="width:100%;height:auto;display:block;" class="navbar-brand-sticky" width="720" height="87" fetchpriority="high" decoding="async">
						</picture>
						<picture>
							<source srcset="assets/img/logo/sys_logo_w.webp" type="image/webp">
							<img src="assets/img/logo/sys_logo_w.png" alt="Logo - Servicios y Sistemas" style="width:100%;height:auto;display:block;" class="navbar-brand-transparent" width="720" height="87" fetchpriority="high" decoding="async">
						</picture>
					  </a>
                    <div class="d-flex align-items-center navbar-no-collapse-items order-lg-last">
                        <button class="navbar-toggler order-last" type="button" data-bs-toggle="collapse"
                            data-bs-target="#mainNavbarTheme" aria-controls="mainNavbarTheme" aria-expanded="false"
                            aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon">
                                <i></i>
                            </span>
                        </button>
                        <div class="nav-item me-3 ms-lg-4 me-lg-0 d-none d-lg-flex">
                            <a href="<?= SUPPORT_URL ?>" target="_blank" class="btn btn-danger btn-sm rounded-pill">Soporte</a>
                        </div>
                    </div>
                    <div class="collapse navbar-collapse" id="mainNavbarTheme">
                        <ul class="navbar-nav ms-auto">
                          <li class="nav-item ">
                            <a <?= sys_nav_link_attrs('inicio', $nav_active) ?> href="index.php" role="button">Inicio</a>
                          </li>
						  <li class="nav-item ">
                            <a class="nav-link" href="index.php#product" role="button">Productos</a>
                          </li>
						  <li class="nav-item ">
                            <a <?= sys_nav_link_attrs('datacenter', $nav_active) ?> href="datacenter.php" role="button">Datacenter</a>
                          </li>
						  <li class="nav-item ">
                            <a <?= sys_nav_link_attrs('gestion-it', $nav_active) ?> href="gestion-it.php" role="button">Gestión IT</a>
                          </li>
						  <li class="nav-item ">
                            <a <?= sys_nav_link_attrs('blog', $nav_active) ?> href="blog" role="button">Blog</a>
                          </li>
						  <li class="nav-item ">
                            <a href="<?= ECOMMERCE_URL ?>" target="_blank" class="nav-link"><span class="btn btn-success btn-sm text-white">E-commerce</span></a>
                          </li>
                          <li class="nav-item d-lg-none">
                            <a href="<?= SUPPORT_URL ?>" target="_blank" class="btn btn-danger btn-sm rounded-pill d-inline-block px-4">Soporte</a>
                          </li>
                        </ul>
                    </div>
                </div>
            </nav>
    </header>