<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/light-images.php with WordPress stubbed and pictures drawn here:
 *     php tools/test-light-images.php
 */
define('ABSPATH', '/nowhere/'); define('MINUTE_IN_SECONDS', 60);
$ROOT = sys_get_temp_dir() . '/af-light-test-' . getmypid(); $OPT = array(); $A = array(); $CRON = 0; $PURGED = 0;
mkdir($ROOT . '/2026/02', 0777, true);
function add_action($t, $f) { $GLOBALS['A'][$t] = $f; } function add_filter($t, $f) { $GLOBALS['A'][$t] = $f; }
function wp_get_upload_dir() { return array('basedir' => $GLOBALS['ROOT'], 'baseurl' => 'https://x.us/wp-content/uploads'); }
function get_option($k, $d = false) { return isset($GLOBALS['OPT'][$k]) ? $GLOBALS['OPT'][$k] : $d; }
function update_option($k, $v) { $GLOBALS['OPT'][$k] = $v; }
function get_transient() { return false; } function set_transient() {} function delete_transient() {}
function wp_next_scheduled() { return false; } function wp_schedule_single_event() { $GLOBALS['CRON']++; }
function wp_mkdir_p($d) { return is_dir($d) || mkdir($d, 0777, true); }
function do_action() { $GLOBALS['PURGED']++; } function home_url() { return 'https://x.us/'; }
require __DIR__ . '/../inc/light-images.php';

$pass = 0; $fail = 0;
function same($label, $got, $want) { global $pass, $fail;
    if ($got === $want) { $pass++; echo "  OK    $label\n"; }
    else { $fail++; echo "  FAIL  $label\n        got  " . var_export($got, true) . "\n        want " . var_export($want, true) . "\n"; } }

// A photo-like picture with a see-through corner.
mt_srand(7);
$im = imagecreatetruecolor(150, 150); imagealphablending($im, false); imagesavealpha($im, true);
for ($x = 0; $x < 150; $x++) for ($y = 0; $y < 150; $y++)
    imagesetpixel($im, $x, $y, imagecolorallocatealpha($im, min(255, $x + mt_rand(0, 40)), min(255, $y + mt_rand(0, 40)), 90 + mt_rand(0, 40), $x + $y < 40 ? 127 : 0));
$d = $ROOT . '/2026/02/';
imagepng($im, $d . 'photo.png'); imagewebp($im, $d . 'lossless-150x150.webp', IMG_WEBP_LOSSLESS); imagewebp($im, $d . 'lossy.webp', 82); imagejpeg($im, $d . 'a.jpg');
$sm = imagecreatetruecolor(9, 9); imagepng($sm, $d . 'tiny.png');

echo "=== which pictures ===\n";
foreach (array('photo.png' => true, 'lossless-150x150.webp' => true, 'lossy.webp' => false, 'tiny.png' => false, 'a.jpg' => false, 'none.png' => false) as $f => $w) same($f, af_light_wants($d . $f), $w);

echo "\n=== first page view: originals shown, copies asked for ===\n";
$u = 'https://x.us/wp-content/uploads/2026/02/';
$html = '<a href="' . $u . 'photo.png"><img src="' . $u . 'photo.png" data-large_image="' . $u . 'photo.png" srcset="' . $u . 'photo.png 800w, ' . $u . 'lossless-150x150.webp 150w, ' . $u . 'a.jpg 300w"></a>'
      . '<img src="' . $u . 'lossy.webp"><img src="https://other.us/wp-content/uploads/2026/02/photo.png"><img src="' . $u . 'gone.png"><meta content="' . $u . 'photo.png">';
same('unchanged', af_light_filter($html), $html);
same('three to look at', array_keys($OPT['af_light_queue']), array('2026/02/photo.png', '2026/02/lossless-150x150.webp', '2026/02/lossy.webp'));
same('a background run is booked', $CRON, 1);

echo "\n=== the background run ===\n";
$sum = md5_file($d . 'photo.png'); $A['af_light_run']();
$c = $ROOT . '/af-light/2026/02/';
same('both copies made', array(is_file($c . 'photo.png.webp'), is_file($c . 'lossless-150x150.webp')), array(true, true));
same('none for the lossy one', is_file($c . 'lossy.webp'), false);
same('much smaller', filesize($c . 'lossless-150x150.webp') < 0.5 * filesize($d . 'lossless-150x150.webp'), true);
$cp = imagecreatefromwebp($c . 'photo.png.webp');
same('same size in pixels', array(imagesx($cp), imagesy($cp)), array(150, 150));
same('see-through corner kept', (imagecolorat($cp, 2, 2) >> 24) & 127, 127);
same('the original is untouched', md5_file($d . 'photo.png'), $sum);
same('nothing left over', glob($c . '*.tmp'), array());
same('queue empty, home page refreshed', array($OPT['af_light_queue'], $PURGED), array(array(), 1));

echo "\n=== next page view ===\n";
// The lookup remembers its answers within one request, so ask it in a new one.
$look = function ($rel) use ($ROOT) { $l = af_light_rel($rel); return is_file("$ROOT/$l") ? $l : ''; };
$l = 'https://x.us/wp-content/uploads/af-light/2026/02/';
same('only the <img> addresses change', af_light_html($html, 'https://x.us/wp-content/uploads', $look),
    '<a href="' . $u . 'photo.png"><img src="' . $l . 'photo.png.webp" data-large_image="' . $u . 'photo.png" srcset="' . $l . 'photo.png.webp 800w, ' . $l . 'lossless-150x150.webp 150w, ' . $u . 'a.jpg 300w"></a>'
    . '<img src="' . $u . 'lossy.webp"><img src="https://other.us/wp-content/uploads/2026/02/photo.png"><img src="' . $u . 'gone.png"><meta content="' . $u . 'photo.png">');
same('the lossy one is not looked at again', isset($OPT['af_light_done']['2026/02/lossy.webp']), true);
same('no way out of the uploads folder', af_light_lookup('../../wp-config.png'), '');
$A['wp_delete_file']($d . 'photo.png');
same('deleted with its original', is_file($c . 'photo.png.webp'), false);

foreach (array_merge(glob($c . '*'), glob($d . '*')) as $f) unlink($f);
foreach (array('/af-light/2026/02', '/af-light/2026', '/af-light', '/2026/02', '/2026', '') as $f) rmdir($ROOT . $f);
printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
