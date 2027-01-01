<?php
/**
 * Security::sanitizeHtml regression tests.
 *
 * Covers entity/control-char encoded dangerous URI schemes that a raw
 * "javascript:" text match misses (browsers entity-decode attribute
 * values before navigating) and script/iframe contents leaking as text.
 *
 * Run: php tests/test_security_sanitize_html.php
 */

require_once __DIR__ . '/../app/Core/Security.php';

use App\Core\Security;

$passed = 0;
$failed = 0;

function assertSanitize(bool $condition, string $name): void
{
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] $name\n";
        $passed++;
    } else {
        echo " [FAIL] $name\n";
        $failed++;
    }
}

// Entity-encoded scheme: browsers decode &#106; to "j" in the attribute.
$out = Security::sanitizeHtml('<a href="&#106;avascript:alert(1)">click</a>');
assertSanitize(str_contains($out, 'href="#"') && !str_contains($out, 'avascript'), 'entity-encoded javascript: href is neutralized');

// Hex entity for a tab inside the scheme: browsers ignore it in URLs.
$out = Security::sanitizeHtml('<a href="jav&#x09;ascript:alert(1)">click</a>');
assertSanitize(str_contains($out, 'href="#"'), 'tab-entity javascript: href is neutralized');

// Plain and mixed-case schemes, single-quoted and unquoted values.
$out = Security::sanitizeHtml("<a href='JaVaScRiPt:alert(1)'>click</a>");
assertSanitize(str_contains($out, "href='#'"), 'mixed-case javascript: href is neutralized');

$out = Security::sanitizeHtml('<a href=javascript:alert(1)>click</a>');
assertSanitize(str_contains($out, 'href="#"'), 'unquoted javascript: href is neutralized');

// formaction is a navigation target too.
$out = Security::sanitizeHtml('<form><button formaction="&#106;avascript:alert(1)">go</button></form>');
assertSanitize(!str_contains($out, 'avascript'), 'entity-encoded javascript: formaction is neutralized');

// data:text/html and vbscript: schemes.
$out = Security::sanitizeHtml('<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>');
assertSanitize(str_contains($out, 'href="#"'), 'data:text/html href is neutralized');

$out = Security::sanitizeHtml('<a href="vbscript:msgbox(1)">x</a>');
assertSanitize(str_contains($out, 'href="#"'), 'vbscript: href is neutralized');

// Script/iframe contents must not survive as visible text.
$out = Security::sanitizeHtml('<script>alert(1)</script>Hello<iframe src="https://example.com">fallback</iframe> World');
assertSanitize(!str_contains($out, 'alert(1)') && !str_contains($out, 'fallback') && str_contains($out, 'Hello') && str_contains($out, 'World'), 'script/iframe contents are removed, surrounding text kept');

// Event handlers still stripped.
$out = Security::sanitizeHtml('<img src="x.png" onerror="alert(1)">');
assertSanitize(!str_contains($out, 'onerror'), 'inline onerror handler is stripped');

// Safe URLs and markup are preserved untouched.
$safe = '<p>See <a href="https://example.com/path?a=1&amp;b=2">site</a> '
    . '<a href="/local/page">local</a> <a href="mailto:hi@example.com">mail</a> '
    . '<img src="data:image/png;base64,iVBORw0KGgo=" alt="dot"></p>';
assertSanitize(Security::sanitizeHtml($safe) === $safe, 'safe https/local/mailto/data-image URLs are preserved');

echo "\nTests Finished: $passed Passed, $failed Failed\n";
exit($failed > 0 ? 1 : 0);
