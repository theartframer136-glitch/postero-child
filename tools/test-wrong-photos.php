<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/wrong-photos.php with WordPress stubbed:
 *     php tools/test-wrong-photos.php
 */
define('ABSPATH', '/nowhere/');
function add_filter($t, $f) { $GLOBALS['f'] = $f; }
require __DIR__ . '/../inc/wrong-photos.php';
class P { public $i; function __construct($i) { $this->i = $i; } function get_id() { return $this->i; } function get_image_id() { return '15540'; } }
$pass = 0; $fail = 0;
function same($l, $g, $w) { global $pass, $fail; $g === $w ? $pass++ : $fail++; echo ($g === $w ? '  OK    ' : '  FAIL  ') . $l . "\n"; }
same('all wrong: the main photo stands in', $f(array('33030', 33031, 33032, 33033, 33034), new P(15546)), array(15540));
same('a photo added later is kept', $f(array(33030, 40000), new P(15546)), array(40000));
same('no photos: none', $f(array(), new P(15546)), array());
same('the same photos on another product stay', $f(array(33030, 33031), new P(14617)), array(33030, 33031));
same('no product: unchanged', $f(array(33030)), array(33030));
foreach (af_wrong_photos() as $id => $w) same("list $id is ids", $w === array_filter($w, 'is_int') && $w !== array(), true);
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
