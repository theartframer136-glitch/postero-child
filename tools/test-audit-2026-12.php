<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests the pure parts of inc/audit-2026-12.php with WordPress stubbed:
 *     php tools/test-audit-2026-12.php
 */
define('ABSPATH', '/nowhere/');
function add_action() {} function add_filter() {}
function esc_url($u) { return htmlspecialchars((string) $u, ENT_QUOTES); }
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

echo "\n=== picture alt text ===\n";
$card = function ($in, $t = 'Sun &amp; Moon Wall Art 3&#215;4 Feet – Floating Frame – Premium') { return '<a href="https://x.us/product/sun/">' . $in . '</a><h3 class="trending-title"> <a href="https://x.us/product/sun/"> ' . $t . '</a></h3>'; };
same('the name on the first, decoration on the second', af_a12_picture_alts($card('<img class="main-img" src="a.jpg"><img class="hover-img" src="b.jpg">')),
    $card('<img alt="Sun &amp; Moon Wall Art 3×4 Feet" class="main-img" src="a.jpg"><img alt="" class="hover-img" src="b.jpg">'));
same('an alt already there is kept', af_a12_picture_alts($card('<img alt="Mine" src="a.jpg">')), $card('<img alt="Mine" src="a.jpg">'));
same('a quote in the name cannot break out', af_a12_picture_alts($card('<img src="a.jpg">', '24&quot; Sun')), $card('<img alt="24&quot; Sun" src="a.jpg">', '24&quot; Sun'));
$else = '<a href="https://x.us/product/moon/"><img src="a.jpg"></a>';
same('a product with no title on the page is left', af_a12_picture_alts($card('') . $else), $card('') . $else);

echo "\n=== links ===\n";
$b = function ($a) { return '<div class="elementor-element" data-id="1798b94" data-widget_type="button.default">' . "\n\t<div class=\"elementor-widget-container\">\n<a " . $a . '><span>More like this</span></a></div></div><a href="/next/">n</a>'; };
same('the button goes to the category, in the same tab',
    af_a12_button_link($b('class="x" href="https://demo2wpopal.b-cdn.net/postero/shop/" target="_blank" rel="noopener"'), '1798b94', 'https://x.us/c/'), $b('class="x" href="https://x.us/c/"'));
same('no category: unchanged', af_a12_button_link($b('href="/a/"'), '1798b94', ''), $b('href="/a/"'));
same('another button: unchanged', af_a12_button_link($b('href="/a/"'), '11d09ec', 'https://x.us/c/'), $b('href="/a/"'));
$res = function ($id) { return $id === 146 ? 'https://x.us/about/' : ''; };
same('?page_id= becomes the page address', af_a12_page_id_links('<a class="m" href="https://x.us/?page_id=146">About</a>', 'https://x.us', $res), '<a class="m" href="https://x.us/about/">About</a>');
same('also when saved without the site name', af_a12_page_id_links("<a href='/?page_id=146'>", 'https://x.us/', $res), "<a href='https://x.us/about/'>");
foreach (array('<a href="https://x.us/?page_id=9">', '<a href="https://other.us/?page_id=146">', '<link rel="shortlink" href="https://x.us/?page_id=146">', '<a href="https://x.us/?page_id=146&preview=1">') as $l)
    same("left alone: $l", af_a12_page_id_links($l, 'https://x.us', $res), $l);

echo "\n=== archives ===\n";
same('heading + archives', af_a12_is_archives_block('<!-- wp:group --><div><!-- wp:heading --><h2>Archives</h2><!-- /wp:heading --><!-- wp:archives /--></div><!-- /wp:group -->'), true);
same('categories stay', af_a12_is_archives_block('<!-- wp:group --><!-- wp:categories /--><!-- /wp:group -->'), false);
same('a block that also holds something else stays', af_a12_is_archives_block('<!-- wp:archives /--><!-- wp:search /-->'), false);

// an email address links to itself, everything else is left alone
same('the header address opened the About page', af_a12_email_links('<a href="https://x.us/about/"><span class="i"><svg><path/></svg></span><span>shop@x.us</span></a>'), '<a href="mailto:shop@x.us"><span class="i"><svg><path/></svg></span><span>shop@x.us</span></a>');
same('a link with other words stays', af_a12_email_links('<a href="https://x.us/about/">Write to shop@x.us</a>'), '<a href="https://x.us/about/">Write to shop@x.us</a>');
same('mailto and tel stay', af_a12_email_links('<a href="mailto:a@x.us">a@x.us</a><a href="tel:+1">+1</a>'), '<a href="mailto:a@x.us">a@x.us</a><a href="tel:+1">+1</a>');

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
