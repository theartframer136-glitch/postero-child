<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/page-speed.php with WordPress stubbed:
 *     php tools/test-page-speed.php
 */
define('ABSPATH', '/nowhere/');
$F = array(); $ON = array(); $REG = array();
function add_action() {} function add_filter($t, $f) { $GLOBALS['F'][$t][] = $f; }
function is_admin() { return false; }
function wp_style_is($h) { return in_array($h, $GLOBALS['ON'], true); }
function wp_styles() { return (object) array('registered' => array_map(function ($s) { return (object) array('src' => $s); }, $GLOBALS['REG'])); }
require __DIR__ . '/../inc/page-speed.php';

$pass = 0; $fail = 0;
function same($label, $got, $want) { global $pass, $fail;
    if ($got === $want) { $pass++; echo "  OK    $label\n"; }
    else { $fail++; echo "  FAIL  $label\n        got  " . var_export($got, true) . "\n        want " . var_export($want, true) . "\n"; } }
function tag_of($handle, $href) { $t = '<link>'; foreach ($GLOBALS['F']['style_loader_tag'] as $f) $t = $f($t, $handle, $href); return $t; }

echo "=== gallery pictures ===\n";
$pic = function ($class, $sizes, $thumb, $lazy = '') {
    return '<div data-thumb="t.jpg" data-thumb-srcset="t.jpg 261w"  data-thumb-sizes="' . $thumb . '" class="woocommerce-product-gallery__image"><a href="f.jpg"><img' . $lazy . ' width="1200" src="a.jpg" class="' . $class . '" srcset="a.jpg 1200w, b.jpg 400w" sizes="' . $sizes . '" /></a></div>'; };
$new = '(max-width: 1023px) calc(100vw - 130px), 630px';
same('the main picture: real width, not lazy', af_speed_gallery_image($pic('wp-post-image', '(max-width: 1200px) 100vw, 1200px', '(max-width: 261px) 100vw, 261px')), $pic('wp-post-image', $new, '90px'));
same('the others: also lazy', af_speed_gallery_image($pic('', '(max-width: 1200px) 100vw, 1200px', '(max-width: 261px) 100vw, 261px')), $pic('', $new, '90px', ' loading="lazy"'));
$wm = '<div class="woocommerce-product-gallery__image"><img class="wp-post-image" src="preview.jpg"></div>';
same('a watermarked preview, one size only, is unchanged', af_speed_gallery_image($wm), $wm);
same('other HTML is unchanged', af_speed_gallery_image('<img sizes="1px" srcset="x">'), '<img sizes="1px" srcset="x">');

echo "\n=== the stylesheet that came twice ===\n";
$REG = array('postero-style' => 'https://x.us/themes/postero/style.css?v=1', 'postero-parent' => 'https://x.us/themes/postero/style.css');
$ON = array('postero-style', 'postero-parent');
same('the first copy goes', tag_of('postero-style', $REG['postero-style']), '');
same('the second stays', tag_of('postero-parent', $REG['postero-parent']), '<link>');
$ON = array('postero-style');
same('alone, it stays', tag_of('postero-style', $REG['postero-style']), '<link>');
$ON = array('postero-style', 'postero-parent'); $REG['postero-parent'] = 'https://x.us/themes/other/style.css';
same('a different file: both stay', tag_of('postero-style', $REG['postero-style']), '<link>');

echo "\n=== fonts ===\n";
$g = 'https://fonts.googleapis.com/css';
foreach (array("$g?family=Instrument+Sans:400,500,600&display=swap", "$g?family=Instrument%20Sans", "//fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600") as $u) same("dropped: $u", tag_of('postero-fonts', $u), '');
foreach (array("$g?family=Poppins:400", "$g?family=Instrument+Sans|Poppins", "$g?family=Instrument+Sans&family=Poppins", "$g?family=Instrument+Serif", 'https://x.us/a.css') as $u) same("kept: $u", tag_of('postero-fonts', $u), '<link>');
same("Elementor's own copy is dropped", tag_of('elementor-gf-instrumentsans', 'https://x.us/uploads/elementor/google-fonts/css/instrumentsans.css'), '');
foreach (array('', '-italic') as $i) same("the font file is there: latin$i", is_file(__DIR__ . "/../assets/fonts/instrument-sans-latin$i.woff2"), true);

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
