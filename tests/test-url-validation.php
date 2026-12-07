<?php
/**
 * Standalone regression tests for SLR_Redirector input validation.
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

if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        return is_string($key)
            ? strtolower(preg_replace('/[^a-z0-9_\\-]/', '', $key))
            : '';
    }
}

require_once __DIR__ . '/../includes/class-slr-redirector.php';

$reflection = new ReflectionClass('SLR_Redirector');
$redirector = $reflection->newInstanceWithoutConstructor();

$url_method = $reflection->getMethod('is_valid_http_url');
$url_method->setAccessible(true);

$language_method = $reflection->getMethod('is_valid_language_code');
$language_method->setAccessible(true);

$cases = [
    'https URL' => [$url_method, 'https://example.com/page', true],
    'http URL with port and path' => [$url_method, 'http://example.com:8080/catalog/item', true],
    'external HTTPS URL' => [$url_method, 'https://external.example.org/translated-page', true],
    'FTP URL' => [$url_method, 'ftp://example.com/file', false],
    'JavaScript URL' => [$url_method, 'javascript:alert(1)', false],
    'protocol-relative URL' => [$url_method, '//example.com/page', false],
    'relative URL' => [$url_method, '/translated-page', false],
    'URL without host' => [$url_method, 'https:///page', false],
    'URL with username' => [$url_method, 'https://user@example.com/page', false],
    'URL with password' => [$url_method, 'https://user:secret@example.com/page', false],
    'empty URL' => [$url_method, '', false],
    'null URL' => [$url_method, null, false],
    'non-string URL' => [$url_method, 123, false],
    'two-letter language' => [$language_method, 'es', true],
    'three-letter language' => [$language_method, 'fil', true],
    'regional language' => [$language_method, 'es-ar', true],
    'regional language with numeric region' => [$language_method, 'es-419', true],
    'uppercase language' => [$language_method, 'ES', false],
    'language with underscore' => [$language_method, 'es_AR', false],
    'language with spaces' => [$language_method, 'es ar', false],
    'language with script injection' => [$language_method, '<script>', false],
    'empty language' => [$language_method, '', false],
    'null language' => [$language_method, null, false],
    'non-string language' => [$language_method, 42, false],
];

$failures = 0;

foreach ($cases as $label => $case) {
    $actual = $case[0]->invoke($redirector, $case[1]);
    $expected = $case[2];

    if ($actual !== $expected) {
        $failures++;
        fwrite(STDERR, "FAIL: {$label} (expected " . ($expected ? 'true' : 'false') . ", got " . ($actual ? 'true' : 'false') . ")\n");
        continue;
    }

    echo "PASS: {$label}\n";
}

if ($failures > 0) {
    fwrite(STDERR, "{$failures} validation test(s) failed.\n");
    exit(1);
}

echo count($cases) . " validation tests passed.\n";

$detect_method = $reflection->getMethod('detect_language_from_url');
$detect_method->setAccessible(true);

$detection_cases = [
    'query language takes precedence over path' => ['https://example.com/fr/page?lang=en', 'en'],
    'supported language query is detected' => ['https://example.com/?lang=fr', 'fr'],
    'language path prefix is detected' => ['https://example.com/es/catalog/item', 'es'],
    'unsupported query falls back to supported path prefix' => ['https://example.com/es/page?lang=de', 'es'],
    'unsupported language is ignored' => ['https://example.com/de/page', ''],
    'array-shaped language query is ignored safely' => ['https://example.com/?lang%5B%5D=en', ''],
    'array-shaped query falls back to supported path prefix' => ['https://example.com/fr/page?lang%5B%5D=en', 'fr'],
    'empty URL returns no language' => ['', ''],
];

foreach ($detection_cases as $label => [$url, $expected]) {
    $actual = $detect_method->invoke($redirector, $url);

    if ($actual !== $expected) {
        $failures++;
        fwrite(STDERR, "FAIL: {$label} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\\n");
        continue;
    }

    echo "PASS: {$label}\\n";
}

if ($failures > 0) {
    fwrite(STDERR, "{$failures} regression test(s) failed.\\n");
    exit(1);
}

echo count($detection_cases) . " language detection tests passed.\\n";
