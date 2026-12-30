<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/hindi-off.php with WordPress stubbed:
 *     php tools/test-hindi-off.php
 */
define('ABSPATH', '/nowhere/');
$F = array(); $ADMIN = false;
function add_action($t, $f) {} function add_filter($t, $f) { $GLOBALS['F'][$t] = $f; }
function is_admin() { return $GLOBALS['ADMIN']; }
require __DIR__ . '/../inc/hindi-off.php';

$pass = 0; $fail = 0;
function same($label, $got, $want) { global $pass, $fail;
    if ($got === $want) { $pass++; echo "  OK    $label\n"; }
    else { $fail++; echo "  FAIL  $label\n        got  " . var_export($got, true) . "\n        want " . var_export($want, true) . "\n"; } }

echo "=== where a Hindi address goes ===\n";
foreach (array(
    '/hi/product/lord-ganesha-canvas-wall-art/' => '/product/lord-ganesha-canvas-wall-art/',
    '/hi/product-category/hindu-deities/page/2/' => '/product-category/hindu-deities/page/2/',
    '/hi/' => '/', '/hi' => '/', '/HI/shop/' => '/shop/', '/hi?a=1' => '/?a=1',
    '/shop/?lang=hi' => '/shop/',
    '/hi/shop/?lang=hi&utm_source=x' => '/shop/?utm_source=x',
    '/?p=5&lang=hi' => '/?p=5',
    '/hi/hi/shop/' => '/shop/',
) as $from => $to) same("$from -> $to", af_hindi_english_path($from), $to);

echo "\n=== left alone ===\n";
foreach (array('/', '/shop/', '/history/', '/hi-res-prints/', '/product/hi/', '/shop/?lang=en', '/?s=lang=hi', '/shop/?xlang=hi') as $u)
    same($u, af_hindi_english_path($u), '');

echo "\n=== safe, and never twice ===\n";
same('cannot lead to another site', af_hindi_english_path('/hi//evil.test/x'), '/evil.test/x');
same('nor with backslashes', af_hindi_english_path('/hi/\\evil.test'), '/evil.test');
same('nor with leading slashes', af_hindi_english_path('//evil.test/?lang=hi'), '/evil.test/');
foreach (array('/hi/hi/shop/?lang=hi&lang=hi', '/hi//hi/', '/hi/?lang=hi') as $u)
    same("$u: the target is not redirected again", af_hindi_english_path(af_hindi_english_path($u)), '');

echo "\n=== settings and switcher ===\n";
$saved = array('viewable_languages' => 'hi,en', 'enable_detect_redirect' => 1, 'default_language' => 'en');
$o = $F['option_transposh_options']($saved);
same('storefront: English only', $o['viewable_languages'], 'en');
same('storefront: nobody is redirected by language', $o['enable_detect_redirect'], 0);
same('storefront: other settings kept', $o['default_language'], 'en');
same('the switcher prints nothing', $F['pre_do_shortcode_tag'](false, 'lsft_custom_dropdown_names'), '');
same('other shortcodes run', $F['pre_do_shortcode_tag'](false, 'products'), false);
$ADMIN = true;
same('wp-admin sees the saved settings', $F['option_transposh_options']($saved), $saved);

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
