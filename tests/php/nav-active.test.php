<?php
/**
 * Tests for webSyS/includes/nav-active.php (active section in the main nav).
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/nav-active.php';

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

check('active item gets class and aria-current', 'class="nav-link active" aria-current="page"', sys_nav_link_attrs('blog', 'blog'));
check('other item is plain', 'class="nav-link"', sys_nav_link_attrs('inicio', 'blog'));
check('no active section leaves all plain', 'class="nav-link"', sys_nav_link_attrs('inicio', null));
check('unknown section is plain', 'class="nav-link"', sys_nav_link_attrs('datacenter', 'otra'));

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
