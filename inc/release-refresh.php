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
 *   2. Then two queues side by side. Home, shop, the ordinary pages and the
 *      main categories: four a tick, each requested again on the tick after
 *      its second drop.
 *      Everything else is only dropped, 25 a tick, and rebuilds when somebody
 *      opens it: smaller categories, articles, second pages, products.
 *
 * Every address is dropped on two ticks running. Of the refresh of 30 Dec 2026
 * one whole tick was lost, 4 pages and the 25 products with them: a purge sent
 * from cron waits for the next request to carry it, and that can fail.
 *
 * The first version took its categories from af_warm_urls(), which is a short
 * list on purpose: 34 smaller categories and every /page/2/ kept their old copy.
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
 * $state: seen (last hash), done (hash refreshed), main and rest (what is
 *         left), again (dropped once, last tick), warm (dropped twice, to be
 *         requested now).
 * $build: returns array(main, rest), called once per release.
 * Returns array(new state, addresses or ids to drop, addresses to request).
 */
function af_rr_step($state, $stamp, $build) {
    $s = array_merge(array('seen' => '', 'done' => '', 'main' => array(), 'rest' => array(), 'again' => array(array(), array()), 'warm' => array()), is_array($state) ? $state : array());
    $warm = $s['warm'];
    $s['warm'] = array();
    if ($s['seen'] !== $stamp) {            // new, or still changing: look again next tick
        $s['seen'] = $stamp;
        return array($s, array(), $warm);
    }
    unset($s['products']);                  // the name of 'rest' in the first version
    if ($s['done'] !== $stamp) {
        list($s['main'], $s['rest']) = call_user_func($build);
        $s['done'] = $stamp;
    }
    list($main, $rest) = $s['again'];
    $s['warm'] = $main;
    // taken out before $s is returned, or the lists never get shorter
    $s['again'] = array(array_splice($s['main'], 0, 4), array_splice($s['rest'], 0, 25));
    return array($s, array_merge($main, $s['again'][0], $rest, $s['again'][1]), $warm);
}

/** The second and later pages of a list, e.g. /shop/page/2/. */
function af_rr_paged($url, $products, $per_page) {
    $out = array();
    if ($url === '' || strpos($url, '?') !== false) return $out;
    for ($i = 2, $n = (int) ceil($products / max(1, $per_page)); $i <= $n; $i++) $out[] = trailingslashit($url) . 'page/' . $i . '/';
    return $out;
}

/** Two lists: renewed at once, and only dropped. Pages, articles and products as ids. */
function af_rr_queue() {
    $entrances = function_exists('af_warm_urls') ? af_warm_urls() : array(home_url('/'));
    $skip = array((int) get_option('page_on_front'));   // home is first already
    $shop = 0;
    if (function_exists('wc_get_page_id')) {
        $shop = (int) wc_get_page_id('shop');
        foreach (array('shop', 'cart', 'checkout', 'myaccount') as $p) $skip[] = (int) wc_get_page_id($p);
    }
    $ids = function ($type, $more = array()) {
        return array_map('intval', get_posts($more + array(
            'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1500,
            'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC', 'no_found_rows' => true,
        )));
    };
    $main = array_merge(array_slice($entrances, 0, 2), array_values(array_diff($ids('page'), $skip)), array_slice($entrances, 2));

    $products = $ids('product');
    $per = (int) apply_filters('loop_shop_per_page', 12);
    $lists = array();
    $paged = $shop > 0 ? af_rr_paged((string) get_permalink($shop), count($products), $per) : array();
    foreach (array('product_cat', 'category') as $tax) {
        $terms = get_terms(array('taxonomy' => $tax, 'hide_empty' => false));
        if (!is_array($terms)) continue;
        foreach ($terms as $t) {
            $u = get_term_link($t);
            if (!is_string($u) || $u === '') continue;
            $lists[] = $u;
            if ($tax !== 'product_cat') continue;
            $in = $ids('product', array('tax_query' => array(array('taxonomy' => $tax, 'terms' => (int) $t->term_id))));
            $paged = array_merge($paged, af_rr_paged($u, count($in), $per));
        }
    }
    return array($main, array_merge(array_values(array_diff($lists, $entrances)), $ids('post'), $paged, $products));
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
