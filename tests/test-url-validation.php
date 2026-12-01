<?php
/**
 * Standalone regression tests for SLR_Redirector URL validation.
 *
 * Run with: php tests/test-url-validation.php
 */

define('ABSPATH', __DIR__ . '/');

if (!function_exists('wp_parse_url')) {
    function wp_parse_url($url) {
        return parse_url($url);
    }
}

if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url) {
        return is_string($url) ? $url : '';
    }
}

require_once __DIR__ . '/../includes/class-slr-redirector.php';

$reflection = new ReflectionClass('SLR_Redirector');
$redirector = $reflection->newInstanceWithoutConstructor();
$method = $reflection->getMethod('is_valid_http_url');
$method->setAccessible(true);

$cases = [
    'https URL' => ['https://example.com/page', true],
    'http URL with port and path' => ['http://example.com:8080/catalog/item', true],
    'external HTTPS URL' => ['https://external.example.org/translated-page', true],
    'FTP URL' => ['ftp://example.com/file', false],
    'JavaScript URL' => ['javascript:alert(1)', false],
    'protocol-relative URL' => ['//example.com/page', false],
    'relative URL' => ['/translated-page', false],
    'URL without host' => ['https:///page', false],
    'URL with username' => ['https://user@example.com/page', false],
    'URL with password' => ['https://user:secret@example.com/page', false],
    'empty URL' => ['', false],
    'null value' => [null, false],
    'non-string value' => [123, false],
];

$failures = 0;

foreach ($cases as $label => $case) {
    $actual = $method->invoke($redirector, $case[0]);
    $expected = $case[1];

    if ($actual !== $expected) {
        $failures++;
        fwrite(STDERR, "FAIL: {$label} (expected " . ($expected ? 'true' : 'false') . ", got " . ($actual ? 'true' : 'false') . ")\n");
        continue;
    }

    echo "PASS: {$label}\n";
}

if ($failures > 0) {
    fwrite(STDERR, "{$failures} URL validation test(s) failed.\n");
    exit(1);
}

echo count($cases) . " URL validation tests passed.\n";
