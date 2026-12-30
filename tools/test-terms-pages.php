<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/terms-pages.php with WordPress stubbed:
 *     php tools/test-terms-pages.php
 */
define('ABSPATH', '/nowhere/');
$F = array();
function add_action() {} function add_filter($t, $f) { global $F; $F[$t] = $f; }
require __DIR__ . '/../inc/terms-pages.php';
$pass = 0; $fail = 0;
function ok($label, $c) { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? '  OK    ' : '  FAIL  ') . $label . "\n"; }

$page = '<p>Last updated: 15 July 2026</p><h2>1. Products</h2><p>a</p><h2>9. Limitation of Liability</h2><p>b</p><h2>10. Changes to These Terms</h2><p>c</p><h2>11. Contact</h2><p>d</p>'
      . '<p class="taf-note">This is a starter template. Please have it reviewed by a legal professional for your jurisdiction.</p>';
$out = af_terms_content($page);
preg_match_all('~<h2>(\d+)\. ([^<]+)~', $out, $m);
ok('the template note is gone', strpos($out, 'starter template') === false);
ok('sections run in order', $m[1] === array('1', '9', '10', '11', '12', '13', '14'));
ok('Changes and Contact come last', array_slice($m[2], -2) === array('Changes to These Terms', 'Contact'));
ok('the date is new', strpos($out, 'Last updated: 30 December 2026') !== false);
ok('run twice, same result', af_terms_content($out) === $out);
$other = '<h2>Our terms</h2><p>Rewritten by a lawyer.</p>';
ok('a rewritten page is left alone', af_terms_content($other) === $other);
$s = $F['rank_math/sitemap/entry'];
$p = function ($n, $t = 'page') { return (object) array('post_type' => $t, 'post_name' => $n); };
ok('the two pages leave the sitemap', $s('u', 'post', $p('terms-of-use')) === false && $s('u', 'post', $p('terms-of-service')) === false);
ok('nothing else does', $s('u', 'post', $p('terms-conditions')) === 'u' && $s('u', 'post', $p('terms-of-use', 'product')) === 'u' && $s('u', 'term', null) === 'u');
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
