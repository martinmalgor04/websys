<?php
/**
 * Marca la sección activa del menú principal.
 * Cada página define $nav_active ('inicio', 'datacenter', 'gestion-it', 'blog')
 * antes de incluir includes/nav.php.
 */

function sys_nav_link_attrs(string $section, ?string $active): string
{
    return $section === $active
        ? 'class="nav-link active" aria-current="page"'
        : 'class="nav-link"';
}
