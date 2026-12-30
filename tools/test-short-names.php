<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/short-names.php with WordPress stubbed:
 *     php tools/test-short-names.php
 */
define('ABSPATH', '/nowhere/');
function add_action() {}
require __DIR__ . '/../inc/short-names.php';
$pass = 0; $fail = 0;
function same($l, $g, $w) { global $pass, $fail; $g === $w ? $pass++ : $fail++; echo ($g === $w ? '  OK    ' : "  FAIL  ") . $l . ($g === $w ? '' : "\n        got  $g\n        want $w") . "\n"; }
$tail = ' – Floating Frame – Premium Digital Canvas Print – Living Room &amp; Home Spiritual Wall Décor';

same('the common tail goes', af_short_name('Sun Wall Art 3&#215;4 Feet' . $tail), 'Sun Wall Art 3&#215;4 Feet');
same('also with coded dashes', af_short_name('Sun Wall Art &#8211; Floating Frame &#8211; Premium Digital Canvas Print'), 'Sun Wall Art');
same('a size after a dash is kept', af_short_name('Horses Wall Art – 36×60 Inches – Premium Digital Print for Vastu'), 'Horses Wall Art – 36×60 Inches');
same('what follows a bar goes', af_short_name('Framed Canvas Print – Large 4 × 6 ft | Gallery-Wrapped Canvas'), 'Framed Canvas Print – Large 4 × 6 ft');
foreach (array('Premium Wooden Floating Frame for Canvas Art – Natural Oak', 'DIY Kit – Floating Frame in Gold', 'Floating Frame for Canvas', 'Plain Name') as $n) same("kept whole: $n", af_short_name($n), $n);

$h1 = '<h1 class="product_title entry-title">Sun%s</h1>'; $card = '<h3 class="woocommerce-loop-product__title"><a href="/sun-floating-frame/">Sun%s</a></h3>';
$tab = "<h3 class=\"product-title\">\n<a href=\"/sun/\">\nSun%s\n</a></h3>"; $bar = '<span class="postero-sticky-add-to-cart__content-title">You&#039;re viewing: <strong>Sun%s</strong></span>';
foreach (array('heading' => $h1, 'card' => $card, 'bar' => $bar) as $n => $t) same("$n is shortened", af_short_names_html(sprintf($t, $tail)), sprintf($t, ''));
same('a card loaded by tab is shortened', af_short_names_html(sprintf($tab, $tail)), "<h3 class=\"product-title\">\n<a href=\"/sun/\">\nSun </a></h3>");
$else = '<title>Sun' . $tail . '</title><p>Sun' . $tail . '</p><img alt="Sun' . $tail . '"><button data-product_name="Sun' . $tail . '">';
same('page title, text, alt and data are left', af_short_names_html($else), $else);
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
