<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * The home page's sale countdown (functions.php, 12b) shows only for a real
 * end date. The block is taken out of functions.php and run on its own:
 *     php tools/test-clearance-countdown.php
 */
$src = file_get_contents(__DIR__ . '/../functions.php');
$at  = strpos($src, '// ── 12b. Clearance countdown timer');
$end = strpos($src, "<?php }, 10004);", $at);
$run = null; $opt = '';
function add_action($t, $f) { $GLOBALS['run'] = $f; }
function is_front_page() { return true; }
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function get_option() { return $GLOBALS['opt']; }
function esc_attr($s) { return $s; }
eval(substr($src, $at, $end - $at) . '<?php });');
$out = function ($o) use (&$opt, &$run) { $opt = $o; ob_start(); $run(); return ob_get_clean(); };

$pass = 0; $fail = 0;
function ok($l, $c) { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? '  OK    ' : '  FAIL  ') . $l . "\n"; }
ok('no date: nothing printed', trim($out('')) === '');
ok('a date that has passed: nothing', trim($out('2020-01-01 10:00')) === '');
ok('not a date: nothing', trim($out('soon')) === '');
$d = (new DateTime('+3 days', wp_timezone()))->format('Y-m-d H:i'); $h = $out($d);
ok('a real date: shown, ending then', strpos($h, 'data-end="' . (date_create($d, wp_timezone())->getTimestamp() * 1000) . '"') !== false);
ok('it does not start again', strpos($h, '86400000;') === false && strpos($h, 'bar.remove()') !== false);
ok('no claim of limited stock', stripos($h, 'limited stock') === false);
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
