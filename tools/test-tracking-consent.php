<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Google Analytics and the Meta pixel wait for the cookie choice
 * (inc/cookie-consent.php), with WordPress stubbed:
 *     php tools/test-tracking-consent.php
 * "head" as an argument prints the head scripts; "head off" with waiting off.
 */
define('ABSPATH', '/nowhere/');
$off = in_array('off', $argv, true);
if ($off) define('AF_TRACKING_WAITS', false);
$HOOKS = array();
function add_action($t, $f, $p = 10) { global $HOOKS; $HOOKS[$t][$p][] = $f; }
function add_filter() {}
function get_option($k, $d = '') { return $k === 'af_meta_pixel_id' ? '123456789012345' : $d; }
function is_admin() { return false; } function is_feed() { return false; }
function wp_json_encode($v) { return json_encode($v); }
function get_woocommerce_currency() { return 'USD'; }
foreach (array('cookie-consent', 'analytics', 'ports/hfcm', 'meta-pixel') as $m) require __DIR__ . "/../inc/$m.php";
ob_start(); ksort($HOOKS['wp_head']);
foreach ($HOOKS['wp_head'] as $fs) foreach ($fs as $f) $f();
$head = ob_get_clean();
if (in_array('head', $argv, true)) { echo $head; exit; }

$pass = 0; $fail = 0;
function ok($label, $c) { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? '  OK    ' : '  FAIL  ') . $label . "\n"; }
preg_match_all('~<script>(.*?)</script>~s', $head, $m); $s = $m[1];
ok('four scripts: the gate, the tag, its events, the pixel', count($s) === 4);
ok('the gate comes first', strpos($s[0], 'window.afAllow=') === 0);
ok('the Google tag waits for analytics', strpos($s[1], 'window.afAllow&&afAllow("analytics",function(afc){') === 0);
ok('so do its shop events', strpos($s[2], 'window.afAllow&&afAllow("analytics",function(afc){') === 0);
ok('the pixel waits for marketing', strpos($s[3], 'window.afAllow&&afAllow("marketing",function(afc){') === 0);
ok('consent mode is set before the tag is configured', strpos($s[1], "'consent','default'") < strpos($s[1], "'config'"));
$was = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' head off');
ok('switched off: no gate, no consent mode, as before', strpos($was, 'afAllow') === false && strpos($was, "'consent'") === false && strpos($was, 'fbevents.js') !== false && strpos($was, 'G-F3PB80TT6Y') !== false);
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
