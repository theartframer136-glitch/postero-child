<?php
// php tools/test-release-refresh.php
define('ABSPATH', '/x/'); $T = array();
function add_action($h, $f, $p = 10) { global $T; if ($h === 'af_warm_tick') $T[] = $f; }
$O = array(); $P = array(); $W = array(); $on = true; $DIR = sys_get_temp_dir() . '/af-rr-' . getmypid(); @mkdir("$DIR/inc", 0700, true);
file_put_contents("$DIR/functions.php", 'a');
function get_option($k, $d = false) { global $O; return $O[$k] ?? $d; }
function update_option($k, $v, $a = null) { global $O; $O[$k] = $v; }
function do_action($h, $u) { global $P; if ($h === 'litespeed_purge_url') $P[] = $u; else throw new Exception("unexpected $h"); }
function af_warm_request($u) { global $W; $W[] = $u; }
function af_warm_enabled() { global $on; return $on; }
function af_warm_urls() { return array('https://s/', 'https://s/shop/', 'https://s/c1/'); }
function home_url($p) { return "https://s$p"; }
function wc_get_page_id($p) { return array('shop' => 11, 'cart' => 12, 'checkout' => 13, 'myaccount' => 14)[$p]; }
function get_posts($a) {
    if (!empty($a['tax_query'])) return $a['tax_query'][0]['terms'] === 2 ? range(1000, 1024) : array(1000);   // c2 has 25 products
    return array('product' => range(1000, 1059), 'page' => array(75, 11, 12, 13, 14, 20, 21), 'post' => array(22))[$a['post_type']];
}
function get_terms($a) { return array_map(function ($i) { return (object) array('term_id' => $i); }, $a['taxonomy'] === 'category' ? array(9) : array(1, 2, 3)); }
function get_term_link($t) { return "https://s/c{$t->term_id}/"; }
function apply_filters($h, $v) { return $v; }
function trailingslashit($u) { return rtrim($u, '/') . '/'; }
function get_permalink($i) { return $i === 11 ? 'https://s/shop/' : "https://s/?p=$i"; }
function get_stylesheet_directory() { global $DIR; return $DIR; }
$O['page_on_front'] = 75;
require __DIR__ . '/../inc/release-refresh.php';
$ok = 0; $bad = 0; function t($n, $c) { global $ok, $bad; if ($c) { $ok++; } else { $bad++; echo "FAIL $n\n"; } }
function tick() { global $T, $P, $W; $P = $W = array(); foreach ($T as $f) $f(); }
tick(); t('first sight of a release only notes it', !$P && !$W);
tick(); t('home is dropped first', $P[0] === 'https://s/'); t('four renewed and 50 dropped', count($P) === 54); t('nothing requested yet', !$W);
$first = array_slice($P, 0, 4); $one = $P; $all = $P;
tick(); t('the first four again on the next tick', !array_diff($first, $P)); t('not requested before the second drop', !$W); $all = array_merge($all, $P);
tick(); t('then the pages are requested', $W === $first); t('products are never requested', !preg_grep('~p=10\d\d~', $W)); $all = array_merge($all, $P);
$late = array(); for ($i = 0; $i < 6; $i++) { tick(); $all = array_merge($all, $P); $late[] = $W; }
$late = array_merge($late, array_map(function () { global $W; tick(); return $W; }, array(1, 2, 3)));
t('after the second round pages and categories are requested', !array_diff(array('https://s/?p=20', 'https://s/?p=21', 'https://s/c2/', 'https://s/c3/', 'https://s/c9/'), array_merge(...$late)));
t('two a tick, and no product or second page', max(array_map('count', array_slice($late, 2))) <= 2 && !preg_grep('~p=10|p=22|/page/~', array_merge(...$late)));
// Many pages, few products: the second round starts while the first list is still going.
$st = array(); $dropped = $asked = array(); $many = function () { return array(array_merge(array('h', 's'), range(1, 90)), array_merge(array('c1', 'c2', 'c1/page/2/'), range(500, 560))); };
for ($i = 0; $i < 90; $i++) { list($st, $d, $w) = af_rr_step($st, 'x', $many); foreach ($d as $x) $dropped[$x] = $i; foreach ($w as $x) $asked[$x] = $i; }
$lost = array_filter(array_merge(array('h', 's', 'c1', 'c2'), range(1, 90)), function ($x) use ($dropped, $asked) { return !isset($asked[$x]) || $asked[$x] <= $dropped[$x]; });
t('every page and category is requested after its last drop, overlap or not', !$lost); if ($lost) echo '  ' . implode(' ', $lost) . "\n";
$n = array_count_values($all); $all = array_keys($n);
t('everything at least twice', min($n) === 2 && count($n) === 3 + 2 + 3 + 1 + 6 + 60);
t('only the ordinary pages a third time', array_keys($n, 3) === array('https://s/?p=20', 'https://s/?p=21') && max($n) === 3);
$l = range(0, 699); $m = af_rr_spread($l); $worst = 0;
foreach (array_chunk($l, 50) as $x) foreach (array_chunk($m, 50) as $y) $worst = max($worst, count(array_intersect($x, $y)));
t('the second order holds everything, and two lost ticks share at most 4', array_sum($m) === array_sum($l) && count(array_unique($m)) === 700 && $worst <= 4);
t('ordinary pages before the categories', array_slice($all, 0, 4) === array('https://s/', 'https://s/shop/', 'https://s/?p=20', 'https://s/?p=21'));
t('the smaller categories too', !array_diff(array('https://s/c1/', 'https://s/c2/', 'https://s/c3/', 'https://s/c9/'), $all));
t('second pages: 60 in the shop, 25 in c2', array_values(preg_grep('~/page/~', $all)) === array('https://s/shop/page/2/', 'https://s/shop/page/3/', 'https://s/shop/page/4/', 'https://s/shop/page/5/', 'https://s/c2/page/2/', 'https://s/c2/page/3/'));
t('no pages of an address with a question mark', af_rr_paged('https://s/?cat=2', 99, 12) === array());
t('cart, checkout and account left alone', !array_intersect($all, array('https://s/?p=12', 'https://s/?p=13', 'https://s/?p=14')));
tick(); tick(); t('then quiet', !$P && !$W); $was = $O['af_release_refresh']; tick(); t('and nothing more is stored', $O['af_release_refresh'] === $was);
touch("$DIR/functions.php", time() - 999); clearstatcache(); tick(); tick(); t('a new date on the same file is no release', !$P);
file_put_contents("$DIR/inc/x.php", 'b'); tick(); $q = !$P; file_put_contents("$DIR/inc/x.php", 'c'); tick(); t('files still changing: wait', $q && !$P);
tick(); t('settled: refresh starts again at home', $P && $P[0] === 'https://s/');
$on = false; tick(); t('off with the warmer', !$P && !$W);
unlink("$DIR/inc/x.php"); unlink("$DIR/functions.php"); rmdir("$DIR/inc"); rmdir($DIR);
echo "\n$ok passed, $bad failed\n"; exit($bad ? 1 : 0);
