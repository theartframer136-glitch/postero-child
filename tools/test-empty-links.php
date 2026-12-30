<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/empty-links.php with WordPress stubbed:
 *     php tools/test-empty-links.php
 */
define('ABSPATH', '/nowhere/');
function add_action() {}
$n = 0; $T = array();
foreach (array('prints' => array(0, 3), 'gifts' => array(0, 0), 'corporate-gifts' => array(2, 0), 'home' => array(0, 0), 'cafe' => array(4, 1), 'custom' => array(0, 7), 'portraits' => array(6, 0)) as $s => $a) $T[] = (object) array('term_id' => ++$n, 'slug' => $s, 'parent' => $a[0], 'count' => $a[1]);
function get_terms() { return $GLOBALS['T']; }
require __DIR__ . '/../inc/empty-links.php';
$pass = 0; $fail = 0;
function ok($l, $c) { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? '  OK    ' : '  FAIL  ') . $l . "\n"; }

$empty = af_empty_cats();
ok('empty: no products there or below', array_keys($empty) === array('gifts', 'corporate-gifts', 'portraits'));
$c = 'https://x.us/product-category/';
$f = function ($u, $t) { return '<li class="elementor-icon-list-item"> <a href="' . $u . '"><span class="elementor-icon-list-text">' . $t . '</span> </a></li>'; };
$side = '<ul><li class="cat-item cat-item-1"><a href="' . $c . 'prints/">Prints</a></li>'
    . '<li class="cat-item cat-item-2 cat-parent"><a href="' . $c . 'gifts/">Gifts</a><ul class=\'children\'><li class="cat-item cat-item-3"><a href="' . $c . 'gifts/corporate-gifts/">Corporate Gifts</a></li></ul></li>'
    . '<li class="cat-item cat-item-6 cat-parent"><a href="' . $c . 'custom/">Custom</a><ul class=\'children\'><li class="cat-item cat-item-7"><a href="' . $c . 'custom/portraits/">Portraits</a></li></ul></li></ul>';
$btn  = '<a class="taf-btn" href="/artists/">Profile</a> <a class="taf-btn-alt" href="/product-category/gifts/">Shop Artworks</a>';
$foot = '<footer>' . $f($c . 'prints/', 'Prints') . $f($c . 'gifts/corporate-gifts/', 'Corporate Gifts') . $f($c . 'home/', 'Home') . $f('https://x.us/gifts/', 'A page') . '</footer>';
$text = '<p>See <a href="' . $c . 'gifts/">gifts</a>.</p>';

$out = af_empty_links_strip($side . $btn . $text . $foot, $empty, false);
ok('footer: only the empty one goes', strpos($out, $f($c . 'prints/', 'Prints') . $f($c . 'home/', 'Home') . $f('https://x.us/gifts/', 'A page')) !== false);
ok('a shop button to nothing goes, the other stays', strpos($out, 'Shop Artworks') === false && strpos($out, '>Profile</a>') !== false);
ok('side list and text are left', strpos($out, $side) === 0 && strpos($out, $text) !== false);
ok('with the short menu the side list is trimmed too', strpos(af_empty_links_strip($side, $empty, true), '<ul><li class="cat-item cat-item-1"><a href="' . $c . 'prints/">Prints</a></li><li class="cat-item cat-item-6"><a href="' . $c . 'custom/">Custom</a></li></ul>') === 0);
ok('nothing empty: unchanged', af_empty_links_strip($side . $foot, array(), true) === $side . $foot);
ok('the staff note on the Artists page goes', af_empty_links_strip('<p class="taf-lead">This list updates automatically — every artist.</p><p class="taf-lead">Hello</p>', array(), false) === '<p class="taf-lead">Hello</p>');
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
