<?php
/**
 * Tests for InputValidator: multi-line contact messages must be accepted,
 * while single-line fields still reject line breaks (header injection).
 * Run: bash scripts/tests/php.sh
 */

require __DIR__ . '/../../webSyS/includes/security/validator.php';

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

$multi = "Hola, quiero consultar por Tango Gestión.\nMi teléfono es 3794 123456.\r\nGracias";

check('validateMessage accepts line breaks', true, InputValidator::validateMessage($multi));
check('validateMessage still rejects header injection', false, InputValidator::validateMessage("Hola que tal\nBCC: x@y.com"));
check('validateMessage still rejects script tags', false, InputValidator::validateMessage('Hola <iframe src=x> que tal'));

$form = InputValidator::validateContactForm([
    'nombre' => 'Ana Pérez',
    'email' => 'ana@example.com',
    'mensaje' => $multi,
]);
check('contact form with multi-line message is valid', true, $form['valid']);
check('contact form keeps the line breaks', true, isset($form['data']['mensaje']) && strpos($form['data']['mensaje'], "\n") !== false);

check('single-line field rejects line breaks', false, InputValidator::validateOptionalText("Gerente\nBCC: x@y.com", 100));
check('isSuspicious flags newline by default', true, InputValidator::isSuspicious("a\nb"));
check('isSuspicious can allow newlines', false, InputValidator::isSuspicious("a\nb", true));
check('isSuspicious with allowed newlines still flags BCC', true, InputValidator::isSuspicious("a\nBCC: x", true));

echo $failures === 0 ? "\nall passed\n" : "\n$failures failed\n";
exit($failures === 0 ? 0 : 1);
