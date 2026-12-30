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
function get_posts($a) { return $a['post_type'] === 'product' ? range(1000, 1059) : array(75, 11, 12, 13, 14, 20, 21, 22); }
function get_permalink($i) { return "https://s/?p=$i"; }
function get_stylesheet_directory() { global $DIR; return $DIR; }
$O['page_on_front'] = 75;
require __DIR__ . '/../inc/release-refresh.php';
$ok = 0; $bad = 0; function t($n, $c) { global $ok, $bad; if ($c) { $ok++; } else { $bad++; echo "FAIL $n\n"; } }
function tick() { global $T, $P, $W; $P = $W = array(); foreach ($T as $f) $f(); }
tick(); t('first sight of a release only notes it', !$P && !$W);
tick(); t('home is dropped first', $P[0] === 'https://s/'); t('four entrances and 25 products', count($P) === 29); t('nothing requested yet', !$W);
$first = array_slice($P, 0, 4); $all = $P;
tick(); t('last tick\'s pages are requested', $W === $first); t('products are never requested', !preg_grep('~p=10\d\d~', $W)); $all = array_merge($all, $P);
for ($i = 0; $i < 5; $i++) { tick(); $all = array_merge($all, $P); }
t('everything once, nothing twice', count($all) === count(array_unique($all)) && count($all) === 3 + 3 + 60);
t('cart, checkout and account left alone', !array_intersect($all, array('https://s/?p=12', 'https://s/?p=13', 'https://s/?p=14')));
tick(); t('then quiet', !$P && !$W);
touch("$DIR/functions.php", time() - 999); clearstatcache(); tick(); tick(); t('a new date on the same file is no release', !$P);
file_put_contents("$DIR/inc/x.php", 'b'); tick(); $q = !$P; file_put_contents("$DIR/inc/x.php", 'c'); tick(); t('files still changing: wait', $q && !$P);
tick(); t('settled: refresh starts again at home', $P && $P[0] === 'https://s/');
$on = false; tick(); t('off with the warmer', !$P && !$W);
unlink("$DIR/inc/x.php"); unlink("$DIR/functions.php"); rmdir("$DIR/inc"); rmdir($DIR);
echo "\n$ok passed, $bad failed\n"; exit($bad ? 1 : 0);
