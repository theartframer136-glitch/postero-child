<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests the pure parts of inc/audit-2026-12.php with WordPress stubbed:
 *     php tools/test-audit-2026-12.php
 */
define('ABSPATH', '/nowhere/');
function add_action() {} function add_filter() {}
require __DIR__ . '/../inc/audit-2026-12.php';

$pass = 0; $fail = 0;
function same($label, $got, $want) { global $pass, $fail;
    if ($got === $want) { $pass++; echo "  OK    $label\n"; }
    else { $fail++; echo "  FAIL  $label\n        got  " . var_export($got, true) . "\n        want " . var_export($want, true) . "\n"; } }

echo "=== visitor count ===\n";
same('the random count is dropped', af_a12_drop_live_number('[wpcsm_live_number min="10" max="15"] people are viewing this product right now.'), '');
same('another message is kept', af_a12_drop_live_number('Order by [wpcsm_date]'), 'Order by [wpcsm_date]');

echo "\n=== empty counts ===\n";
same('"(0)" goes', af_a12_drop_zero_counts('<div class="rating"><span class="rating-count">(0)</span>x</div>'), '<div class="rating">x</div>');
same('"(10)" stays', af_a12_drop_zero_counts('<span class="rating-count">(10)</span>'), '<span class="rating-count">(10)</span>');

echo "\n=== digital button ===\n";
$btn = function ($s) { return '<div class="rating"><a href="https://x.us/product/' . $s . '/" class="digital-download-btn"><i class="far"></i>Digital Download</a></div>'; };
$page = $btn('vinyl-banner') . $btn('radha-krishna');
$asked = null;
$fn = function ($slugs) use (&$asked) { $asked = $slugs; return array('vinyl-banner'); };
same('goes from the banner, stays on the artwork', af_a12_drop_digital_buttons($page, $fn), '<div class="rating"></div>' . $btn('radha-krishna'));
same('each product is asked about once', $asked, array('vinyl-banner', 'radha-krishna'));
same('nothing to remove: unchanged', af_a12_drop_digital_buttons($page, function () { return array(); }), $page);
$other = '<a href="https://x.us/product/vinyl-banner/" class="title">Vinyl</a>';
same('the product\'s other links stay', af_a12_drop_digital_buttons($other, $fn), $other);
$rev = '<a class="digital-download-btn" href="https://x.us/product/vinyl-banner/">Digital Download</a>';
same('attribute order does not matter', af_a12_drop_digital_buttons($rev, $fn), '');
same('a page without either is returned as it came', af_a12_filter_page('<p>x</p>'), '<p>x</p>');

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
