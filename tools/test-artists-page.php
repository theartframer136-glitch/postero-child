<?php
// php tools/test-artists-page.php
define('ABSPATH', '/x/');
$H = array(); $sold = array();
function add_action($h, $f, $p = 10) { global $H; $H[$h] = $f; }
function add_filter($h, $f, $p = 10) { global $H; $H[$h] = $f; }
function get_term_by($a, $slug, $t) { return (object) array('slug' => $slug); }
function af_term_has_products($t) { global $sold; return in_array($t->slug, $sold, true); }
function is_front_page() { return true; }
require __DIR__ . '/../inc/artists-page.php';
$pass = $fail = 0; function ok($n, $c) { global $pass, $fail; if ($c) $pass++; else { $fail++; echo "FAIL $n\n"; } }

ok('no artworks: not ready', af_artists_ready() === false);
ok('its addresses', af_artists_is_url('/artists/') && af_artists_is_url('/artists?x=1') && af_artists_is_url('https://x.us/artists/a-b/'));
ok('not others', !af_artists_is_url('/product-category/from-artists/') && !af_artists_is_url('/all-artists/') && !af_artists_is_url('/artists/a/b/') && !af_artists_is_url('/'));
$li = function ($u, $t) { return '<li class="elementor-icon-list-item"> <a href="' . $u . '"><span class="elementor-icon-list-text">' . $t . '</span> </a></li>'; };
$page = '<p><a href="/artists/">x</a></p><footer><ul>' . $li('/about/', 'About') . $li('/artists/', 'Artists &amp; Creators') . $li('/faqs/', 'FAQs') . '</ul></footer>';
ok('only the footer link goes', af_artists_strip_footer($page) === '<p><a href="/artists/">x</a></p><footer><ul>' . $li('/about/', 'About') . $li('/faqs/', 'FAQs') . '</ul></footer>');
ok('no footer: unchanged', af_artists_strip_footer('<p>a</p>') === '<p>a</p>');
ob_start(); $H['wp_head'](); $css = ob_get_clean();
ok('the home section is hidden', strpos($css, '1078153') && strpos($css, 'd897369') && strpos($css, '3ce3e3a'));
$map = $H['rank_math/sitemap/entry'];
ok('out of the sitemap', $map(array('loc' => 'https://x.us/artists/')) === false && $map(array('loc' => 'https://x.us/about/')) === array('loc' => 'https://x.us/about/') && $map(false) === false);

// with one artwork, in a process of its own: the answer is kept per request
{
    exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('define("ABSPATH","/x/");function add_action($h,$f){global $H;$H[$h]=$f;}function add_filter($h,$f){global $H;$H[$h]=$f;}function get_term_by($a,$s,$t){return $s;}function af_term_has_products($t){return $t==="from-artists";}function is_front_page(){return true;}require "' . __DIR__ . '/../inc/artists-page.php";$H["wp_head"]();echo af_artists_ready()?"ready":"not";echo $H["rank_math/sitemap/entry"](array("loc"=>"https://x.us/artists/"))["loc"];'), $o);
    ok('one artwork brings everything back', implode('', $o) === 'readyhttps://x.us/artists/');
}
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
