<?php
/**
 * Light copies of pictures that were saved without loss (audit report of
 * 29 Dec 2026, "Speed").
 *
 * WordPress makes the small sizes of a lossless WebP lossless too. On the home
 * page some twenty circles 52px wide came as 150px files of 30 to 50 KB each,
 * about 700 KB in all; the same picture at quality 82 is 6 to 7 KB. PNG photos
 * are the same story: two product pictures were 1.1 and 1.4 MB.
 *
 * For each PNG or lossless WebP that a page shows in an <img>, a WebP copy is
 * made in uploads/af-light/, in the background and a few at a time; from then
 * on pages show the copy. The original is never changed, nothing in the media
 * library or the database changes, and until the copy exists, or if it cannot
 * be made, the page shows the original. Lossy WebP and JPEG are left alone, as
 * are links to the full picture, the zoom, and pictures for search and sharing.
 *
 * A picture replaced under the same name gets a new copy (its date is newer
 * than the copy's). To undo it all: add_filter('af_light_images', '__return_false').
 */
if (!defined('ABSPATH')) exit;

const AF_LIGHT_DIR   = 'af-light';
const AF_LIGHT_MIN   = 8192;      // smaller files are left as they are
const AF_LIGHT_BATCH = 10;        // copies made per background run

/** Whether a file is worth a copy: PNG, or WebP with a lossless picture in it. */
function af_light_wants($file) {
    $size = @filesize($file);
    if (!$size || $size < AF_LIGHT_MIN || $size > 12 * 1048576) return false;
    $fh = @fopen($file, 'rb');
    if (!$fh) return false;
    $head = (string) fread($fh, 12);
    $want = false;
    if (strncmp($head, "\x89PNG\r\n\x1a\n", 8) === 0) {
        $want = true;
    } elseif (substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') {
        for ($i = 0; $i < 12; $i++) {
            $c = (string) fread($fh, 8);
            if (strlen($c) < 8) break;
            $id = substr($c, 0, 4);
            if ($id === 'VP8L') { $want = true; break; }
            if ($id === 'VP8 ' || $id === 'ANIM') break;
            $n = unpack('V', substr($c, 4))[1];
            if (fseek($fh, $n + ($n & 1), SEEK_CUR) !== 0) break;
        }
    }
    fclose($fh);
    return $want;
}

/** Make the copy. True only if it is there and at least 30% smaller. */
function af_light_make($file, $to) {
    if (!function_exists('imagewebp') || !function_exists('imagecreatefromwebp')) return false;
    if (!af_light_wants($file)) return false;
    $dim = @getimagesize($file);
    if (!$dim || $dim[0] * $dim[1] > 6000000) return false;          // about 24 MB of memory
    // The copy carries no colour profile, so only pictures in plain sRGB qualify.
    if (af_light_other_profile($file, (int) $dim[2])) return false;
    $im = $dim[2] === IMAGETYPE_PNG ? @imagecreatefrompng($file) : @imagecreatefromwebp($file);
    if (!$im) return false;
    imagepalettetotruecolor($im);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    if (!wp_mkdir_p(dirname($to))) return false;
    $tmp = $to . '.' . uniqid('', true) . '.tmp';
    $ok  = @imagewebp($im, $tmp, 82);
    unset($im);
    $n = $ok ? (int) @filesize($tmp) : 0;
    if ($n < 100 || $n > 0.7 * filesize($file) || !@rename($tmp, $to)) { @unlink($tmp); return false; }
    return true;
}

/** Whether the file names a colour profile that is not sRGB. */
function af_light_other_profile($file, $type) {
    $d = (string) @file_get_contents($file, false, null, 0, 262144);
    if ($type === IMAGETYPE_PNG) {
        $p = strpos($d, 'iCCP');
        if ($p === false) return false;
        $n    = unpack('N', substr($d, $p - 4, 4))[1];
        $body = substr($d, $p + 4, $n);
        $z    = strpos($body, "\0");
        $icc  = $z === false ? '' : substr($body, 0, $z) . (string) @gzuncompress(substr($body, $z + 2));
    } else {
        $p = strpos($d, 'ICCP');
        if ($p === false) return false;
        $icc = substr($d, $p + 8, unpack('V', substr($d, $p + 4, 4))[1]);
    }
    return stripos($icc, 'srgb') === false && stripos(str_replace("\0", '', $icc), 'srgb') === false;
}

/** uploads-relative path of a picture's copy. */
function af_light_rel($rel) {
    return AF_LIGHT_DIR . '/' . (strtolower(substr($rel, -5)) === '.webp' ? $rel : $rel . '.webp');
}

/**
 * HTML with every <img> pointed at its light copy, where there is one.
 * $lookup(relative path) answers the copy's relative path, or ''.
 */
function af_light_html($html, $baseurl, $lookup) {
    $re = '~' . preg_quote(preg_replace('~^https?:~i', '', rtrim($baseurl, '/')), '~') . '/([^\s,"\'<>?]+\.(?:png|webp))(?=[\s,"\']|$)~i';
    $out = preg_replace_callback('~<img\b[^>]*>~i', function ($tag) use ($re, $lookup) {
        return preg_replace_callback('~(\s(?:src|srcset)=)(["\'])(.*?)\2~is', function ($at) use ($re, $lookup) {
            return $at[1] . $at[2] . preg_replace_callback($re, function ($m) use ($lookup) {
                $light = (string) call_user_func($lookup, $m[1]);
                return $light === '' ? $m[0] : substr($m[0], 0, -strlen($m[1])) . $light;
            }, $at[3]) . $at[2];
        }, $tag[0]);
    }, $html);
    return is_string($out) && $out !== '' ? $out : $html;
}

/** The lookup used on the site. What has no copy yet is noted for the background run. */
function af_light_lookup($rel) {
    static $dir = null, $done = null, $seen = array();
    if (isset($seen[$rel])) return $seen[$rel];
    if ($dir === null) {
        $dir  = wp_get_upload_dir()['basedir'];
        $done = (array) get_option('af_light_done', array());
    }
    $path = rawurldecode($rel);
    if (strpos($path, '..') !== false || strpos($path, AF_LIGHT_DIR . '/') === 0) return $seen[$rel] = '';
    $when = (int) @filemtime($dir . '/' . $path);
    if (!$when) return $seen[$rel] = '';
    $light = af_light_rel($path);
    if ((int) @filemtime($dir . '/' . $light) >= $when) return $seen[$rel] = af_light_rel($rel);
    // Looked at before and not worth a copy, unless the file has changed since.
    if (!isset($done[$path]) || (int) $done[$path] < $when) $GLOBALS['af_light_todo'][$path] = 1;
    return $seen[$rel] = '';
}

function af_light_filter($html) {
    if (!is_string($html) || $html === '' || stripos($html, '<img') === false) return $html;
    try {
        $GLOBALS['af_light_todo'] = array();
        $out = af_light_html($html, wp_get_upload_dir()['baseurl'], 'af_light_lookup');
        if ($GLOBALS['af_light_todo']) {
            $queue = (array) get_option('af_light_queue', array());
            $more  = array_slice($queue + $GLOBALS['af_light_todo'], 0, 600, true);
            if (count($more) !== count($queue)) update_option('af_light_queue', $more, false);
            if (!wp_next_scheduled('af_light_run')) wp_schedule_single_event(time() + 30, 'af_light_run');
        }
        return $out;
    } catch (\Throwable $e) {
        return $html;
    }
}

/** The background run: a few copies, then the rest a minute later. */
add_action('af_light_run', function () {
    if (get_transient('af_light_busy')) return;
    set_transient('af_light_busy', 1, 2 * MINUTE_IN_SECONDS);
    $queue = (array) get_option('af_light_queue', array());
    $done  = (array) get_option('af_light_done', array());
    $dir   = wp_get_upload_dir()['basedir'];
    $stop  = microtime(true) + 15;
    $n     = 0;
    foreach (array_keys($queue) as $path) {
        if ($n >= AF_LIGHT_BATCH || microtime(true) > $stop) break;
        unset($queue[$path]);
        $file = $dir . '/' . $path;
        if (strpos($path, '..') !== false || !is_file($file)) continue;
        if (isset($done[$path]) && (int) $done[$path] >= (int) filemtime($file)) continue;
        // Noted before the work: a picture that stops PHP is not tried again.
        $done[$path] = time();
        if (!af_light_wants($file)) continue;
        $n++;
        update_option('af_light_done', $done, false);
        if (af_light_make($file, $dir . '/' . af_light_rel($path))) unset($done[$path]);
    }
    update_option('af_light_done', $done, false);
    update_option('af_light_queue', $queue, false);
    delete_transient('af_light_busy');
    if ($queue) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'af_light_run');
    } elseif ($n) {
        do_action('litespeed_purge_url', home_url('/'));             // other pages follow as their cache runs out
    }
});

/** A picture deleted from the library takes its copy with it. */
add_filter('wp_delete_file', function ($file) {
    $dir = wp_get_upload_dir()['basedir'] . '/';
    if (is_string($file) && strpos($file, $dir) === 0 && preg_match('~\.(?:png|webp)$~i', $file)) {
        $copy = $dir . af_light_rel(substr($file, strlen($dir)));
        if (strpos($file, $dir . AF_LIGHT_DIR . '/') !== 0 && is_file($copy)) @unlink($copy);
    }
    return $file;
});

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_customize_preview()) return;
    if (!apply_filters('af_light_images', true)) return;
    ob_start('af_light_filter');
}, -96);

// The home page's circles and cards arrive by admin-ajax.
foreach (array('load_subcategories', 'load_products') as $af_light_a) {
    foreach (array('wp_ajax_', 'wp_ajax_nopriv_') as $af_light_p) {
        add_action($af_light_p . $af_light_a, function () {
            if (apply_filters('af_light_images', true)) ob_start('af_light_filter');
        }, 0);
    }
}
