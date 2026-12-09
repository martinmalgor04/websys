<?php
/**
 * Tests for cultWebpCandidate() in webSyS/includes/components/cult-modules-detailed.php:
 * it should find a sibling .webp for a jpg/png module image, but only when one
 * actually exists on disk, so renderCultModulesDetailed() can serve it via <picture>
 * without every caller having to know which images were converted.
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/components/cult-modules-detailed.php';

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

$fixtureDir = sys_get_temp_dir() . '/cult-webp-fixture-' . getmypid();
mkdir($fixtureDir . '/img', 0777, true);
touch($fixtureDir . '/img/with-webp.jpg');
touch($fixtureDir . '/img/with-webp.webp');
touch($fixtureDir . '/img/no-webp.png');

check(
    'finds a sibling .webp for a jpg that has one',
    'img/with-webp.webp',
    cultWebpCandidate('img/with-webp.jpg', $fixtureDir)
);
check(
    'returns null when no sibling .webp exists',
    null,
    cultWebpCandidate('img/no-webp.png', $fixtureDir)
);
check(
    'returns null for an image that is already .webp',
    null,
    cultWebpCandidate('img/with-webp.webp', $fixtureDir)
);

unlink($fixtureDir . '/img/with-webp.jpg');
unlink($fixtureDir . '/img/with-webp.webp');
unlink($fixtureDir . '/img/no-webp.png');
rmdir($fixtureDir . '/img');
rmdir($fixtureDir);

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
