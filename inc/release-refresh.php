<?php
/**
 * After a release, renew the saved pages a few at a time.
 *
 * Measured 30 Dec 2026: PR 458 was on the server a minute after its merge, but
 * visitors still got the home page LiteSpeed had saved the day before. Nothing
 * dropped it, and a saved page can live for a week.
 *
 * Clearing the whole cache is not the answer: it leaves every page cold at
 * once, and this host answers 508 while it rebuilds (see inc/cache-warm.php).
 * So this rides on the warmer's five-minute tick:
 *
 *   1. The theme's own files are hashed. A new hash must be the same on two
 *      ticks running, so a half-finished pull is never taken for a release and
 *      PHP has restarted by the time pages are rebuilt.
 *   2. Then the queue: home, shop, categories, pages and articles, four a tick,
 *      each requested again on the NEXT tick (a purge sent from cron may only
 *      take effect with the next request). Products are only dropped, 25 a
 *      tick, and rebuild when somebody opens them.
 *
 * Contents are hashed, not dates: a pull that rewrites unchanged files must
 * not start a refresh every five minutes.
 *
 * Turned off together with the warmer: update_option('af_warm_enabled', 'no').
 */

if (!defined('ABSPATH')) exit;

/** One hash for the theme files that shape a page. */
function af_rr_stamp($dir) {
    $files = array($dir . '/functions.php', $dir . '/style.css');
    foreach (array('/inc/*.php', '/inc/ports/*.php', '/inc/ports/snippets/*.php', '/assets/css/*.css', '/assets/js/*.js', '/assets/af/*') as $g) {
        $files = array_merge($files, (array) glob($dir . $g));
    }
    $h = '';
    foreach ($files as $f) if (is_file($f)) $h .= basename($f) . md5_file($f);
    return md5($h);
}

/**
 * One tick, as a plain function of what was stored.
 *
 * $state: seen (last hash), done (hash refreshed), main and products (what is
 *         left), warm (dropped last tick, to be requested now).
 * $build: returns array(main, products), called once per release.
 * Returns array(new state, addresses or ids to drop, addresses to request).
 */
function af_rr_step($state, $stamp, $build) {
    $s = array_merge(array('seen' => '', 'done' => '', 'main' => array(), 'products' => array(), 'warm' => array()), is_array($state) ? $state : array());
    $warm = $s['warm'];
    $s['warm'] = array();
    if ($s['seen'] !== $stamp) {            // new, or still changing: look again next tick
        $s['seen'] = $stamp;
        return array($s, array(), $warm);
    }
    if ($s['done'] !== $stamp) {
        list($s['main'], $s['products']) = call_user_func($build);
        $s['done'] = $stamp;
    }
    $drop = array_splice($s['main'], 0, 4);
    $s['warm'] = $drop;
    $products = array_splice($s['products'], 0, 25);   // before $s is returned, or the list never gets shorter
    return array($s, array_merge($drop, $products), $warm);
}

/** Addresses in the order visitors arrive; pages, articles and products as ids. */
function af_rr_queue() {
    $main = function_exists('af_warm_urls') ? af_warm_urls() : array(home_url('/'));
    $skip = array((int) get_option('page_on_front'));   // home is first already
    if (function_exists('wc_get_page_id')) {
        foreach (array('shop', 'cart', 'checkout', 'myaccount') as $p) $skip[] = (int) wc_get_page_id($p);
    }
    $ids = function ($types) {
        return array_map('intval', get_posts(array(
            'post_type' => $types, 'post_status' => 'publish', 'numberposts' => 1500,
            'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC', 'no_found_rows' => true,
        )));
    };
    return array(array_merge($main, array_values(array_diff($ids(array('page', 'post')), $skip))), $ids('product'));
}

function af_rr_url($item) {
    return is_int($item) ? (string) get_permalink($item) : (string) $item;
}

add_action('af_warm_tick', function () {
    if (!function_exists('af_warm_enabled') || !af_warm_enabled()) return;
    $old = get_option('af_release_refresh', array());
    list($new, $drop, $warm) = af_rr_step($old, af_rr_stamp(get_stylesheet_directory()), 'af_rr_queue');
    if ($new === $old) return;
    // Stored first: whatever happens below, no tick repeats itself for ever.
    update_option('af_release_refresh', $new, false);
    foreach ($warm as $w) if (($u = af_rr_url($w)) !== '') af_warm_request($u);
    foreach ($drop as $d) if (($u = af_rr_url($d)) !== '') do_action('litespeed_purge_url', $u);
}, 5);
