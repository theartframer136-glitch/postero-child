<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/simple-menu.php with WordPress stubbed:
 *     php tools/test-simple-menu.php
 */
define('ABSPATH', '/nowhere/');
$hook = null; $empty = array('gifts', 'gold-foiled-uv', 'from-artists');
function add_action($t, $f) { $GLOBALS['hook'] = $f; }
function home_url($p) { return 'https://x.us' . $p; }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_url($s) { return $s; }
function is_admin() { return false; } function is_feed() { return false; } function is_robots() { return false; } function is_trackback() { return false; } function is_customize_preview() { return false; }
function get_terms($a) { $o = array(); foreach ($a['slug'] as $s) $o[] = (object) array('slug' => $s, 'count' => in_array($s, $GLOBALS['empty'], true) ? 0 : 3); return $o; }
function get_term_link($t) { return 'https://x.us/c/' . $t->slug . '/'; }
require __DIR__ . '/../inc/simple-menu.php';

$pass = 0; $fail = 0;
function ok($l, $c) { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? '  OK    ' : '  FAIL  ') . $l . "\n"; }
$old  = '<li><a href="#">Categories</a><ul class="sub-menu"><li><a href="/c/gifts/">Gifts</a><ul class="sub-menu"><li>x</li></ul></li></ul></li><li><a>Old</a></li>';
$item = function ($t, $u) { return '<li class="elementor-icon-list-item elementor-inline-item"> <a href="' . $u . '"><span class="elementor-icon-list-text">' . $t . '</span> </a></li>'; };
$page = '<header id="masthead"><nav ><ul id="a" class="hfe-nav-menu">' . $old . '</ul></nav><ul>' . $item('About Us', '/about/') . $item('Login', '/login/') . '</ul><ul>' . $item('a@x.us', '/about/') . $item('+1 2', 'tel:12') . '</ul>'
    . '<div class="elementor-social-icons-wrapper elementor-grid" role="list"><span><a href="https://www.facebook.com/s"><svg></svg></a></span><span><a href="https://www.instagram.com/s/"></a></span></div>'
    . '<nav class="main-navigation"><div class="primary-navigation"><ul id="b" class="menu">' . $old . '<li class="menu-item af-console-navitem"><a href="/adm/">Admin Console</a></li></ul></div></nav></header><p>About Us</p>'
    . '<footer>' . str_replace(' elementor-inline-item', '', $item('Blogs', 'https://x.us/blog/')) . '</footer>';
$menu = af_menu_resolve(af_menu_plan());
$new  = af_menu_apply($page, $menu, 'https://x.us/b.pdf');

ok('switched on', AF_SIMPLE_MENU === true);
ok('six headings', array_keys($menu) === array('Spiritual Art', 'Wall Art', 'Frames', 'Custom Prints', 'Try It on Your Wall', 'Deals') && $menu['Deals'] === 'https://x.us/c/deals-discounts/');
ok('a category without products is left out', !isset($menu['Custom Prints']['Gifts']) && strpos($new, 'From Artists') === false);
$empty = array(); $m2 = af_menu_resolve(af_menu_plan());
ok('and appears once it has one', isset($m2['Custom Prints']['Gifts'], $m2['Wall Art']['From Artists']));
ok('both menus are redrawn', substr_count($new, 'Spiritual Art') === 2 && strpos($new, 'Categories') === false && strpos($new, '>Old<') === false);
ok('lists stay balanced', substr_count($new, '<ul') === substr_count($new, '</ul>') && substr_count($new, '<li') === substr_count($new, '</li>') && substr_count($new, '<div') === substr_count($new, '</div>'));
$bar  = '<nav class="main-navigation"><div class="primary-navigation"><ul id="z" class="menu">' . $old . '</ul></div></nav>';
$two  = af_menu_apply(str_replace('<nav class="main-navigation">', $bar . '<nav class="main-navigation">', $page), $menu, '');
ok('a hidden second desktop menu before it: both are redrawn', substr_count($two, 'Spiritual Art') === 3 && strpos($two, 'Categories') === false && substr_count($two, '<ul') === substr_count($two, '</ul>') && substr_count($two, 'Admin Console') === 1);
ok('the admin link stays', substr_count($new, 'Admin Console') === 1);
ok('top bar: login and phone stay, the rest goes', strpos($new, '/login/') && strpos($new, 'tel:12') && !strpos($new, 'a@x.us') && !strpos($new, 'href="/about/"') && !strpos($new, 'social-icons'));
ok('text elsewhere is left', strpos($new, '<p>About Us</p>') !== false);
$foot = substr($new, strpos($new, '<footer'));
ok('the footer takes brochure and social links', strpos($foot, 'b.pdf') && strpos($foot, 'facebook.com/s') && strpos($foot, 'instagram.com/s/'));
ok('no main menu on the page: unchanged', af_menu_apply('<header id="masthead"><ul class="menu"><li>a</li></ul></header>', $menu, '') === '<header id="masthead"><ul class="menu"><li>a</li></ul></header>');
ok('shop categories not found: unchanged', af_menu_apply($page, array('Try It on Your Wall' => '/t/'), '') === $page);
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
