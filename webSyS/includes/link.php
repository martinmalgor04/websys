		<!-- Favicon -->
		<link rel="icon" href="favicon.ico" type="image/x-icon">
        
        <?php
        // Los CSS se cachean 7 días (.htaccess): versionar por fecha de modificación.
        $sysCssVer = static function ($path) {
            $file = __DIR__ . '/../' . $path;
            return file_exists($file) ? @filemtime($file) : time();
        };
        ?>
		<!-- Box Icons -->
        <link rel="preload" href="assets/fonts/boxicons/css/boxicons.min.css?v=<?= $sysCssVer('assets/fonts/boxicons/css/boxicons.min.css') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link rel="stylesheet" href="assets/fonts/boxicons/css/boxicons.min.css?v=<?= $sysCssVer('assets/fonts/boxicons/css/boxicons.min.css') ?>">
        </noscript>
        <link rel="preload" href="assets/fonts/boxicons/fonts/boxicons.woff2" as="font" type="font/woff2" crossorigin>
        
		<!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Hanken+Grotesk:ital,wght@0,200..700;1,400&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Hanken+Grotesk:ital,wght@0,200..700;1,400&display=swap" rel="stylesheet">
        </noscript>
        
		<!-- Swiper Slider - CDN -->
        <link rel="preload" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css">
        </noscript>
        
        <!-- Main CSS -->
        <link href="assets/css/sys_style.min.css?v=<?= $sysCssVer('assets/css/sys_style.min.css') ?>" rel="stylesheet">
        <link rel="preload" href="assets/css/modules/dark-mode.css?v=<?= $sysCssVer('assets/css/modules/dark-mode.css') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link href="assets/css/modules/dark-mode.css?v=<?= $sysCssVer('assets/css/modules/dark-mode.css') ?>" rel="stylesheet">
        </noscript>
        
        <!-- Product card styling -->
        <link rel="preload" href="assets/css/product-cards.css?v=<?= $sysCssVer('assets/css/product-cards.css') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link href="assets/css/product-cards.css?v=<?= $sysCssVer('assets/css/product-cards.css') ?>" rel="stylesheet">
        </noscript>

        <!-- Cult UI styles (efectos shimmer, neumorph, marquee, FAB, animated counters) -->
        <?php $cultVer = file_exists(__DIR__ . '/../assets/css/cult.css') ? @filemtime(__DIR__ . '/../assets/css/cult.css') : time(); ?>
        <link rel="preload" href="assets/css/cult.css?v=<?= $cultVer ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link href="assets/css/cult.css?v=<?= $cultVer ?>" rel="stylesheet">
        </noscript>

        <!-- motion-components: web components con spring physics (progressive enhancement) -->
        <script type="module" src="https://unpkg.com/motion-components@latest" crossorigin></script>

		<!-- AOS Animations - CDN (no crítico para first paint) -->
        <link rel="preconnect" href="https://unpkg.com" crossorigin>
        <link rel="preload" href="https://unpkg.com/aos@2.3.1/dist/aos.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
        </noscript>

        <!-- LCP hero image preload -->
        <?php require_once __DIR__ . '/superweek-config.php'; ?>
        <?php if ($tswActive): ?>
        <link rel="preload" href="assets/superweek/banner_web.webp" as="image" type="image/webp" fetchpriority="high">
        <?php else: ?>
        <link rel="preload" href="assets/img/slider/1.webp" as="image" type="image/webp" fetchpriority="high">
        <?php endif; ?>
        
        <!-- Script inline para aplicar tema inmediatamente -->
        <script>
            (function() {
                'use strict';
                
                // Función para obtener el tema del sistema
                const getSystemTheme = () => {
                    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                };
                
                // Aplicar tema inmediatamente
                const theme = getSystemTheme();
                document.documentElement.setAttribute('data-bs-theme', theme);
                document.documentElement.style.colorScheme = theme;
                

                
                // Asegurar que el body tenga las clases correctas
                if (theme === 'dark') {
                    document.documentElement.classList.add('dark-mode');
                } else {
                    document.documentElement.classList.add('light-mode');
                }
                
            })();
        </script>