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
 *      Everything else is only dropped, 50 a tick, and rebuilds when somebody
 *      opens it: smaller categories, articles, second pages, products. When
 *      that list is through it runs once more in another order, and pages and
 *      categories are requested after it.
 *
 * Every address is dropped twice, because a whole tick's purge can be lost: of
 * the refresh of 30 Dec 2026 one was, 4 pages and 25 products. Twice in a row
 * did not help the products on 31 Dec: 25 of them were lost again, 19 the same.
 * Whether one address spoils the purge it is sent with, or two ticks failed,
 * cannot be seen from outside. In another order, an hour later and among other
 * addresses, either costs at most a few.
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
 *         left), again (of main, dropped once, last tick), warm (dropped
 *         twice, to be requested now), pages (what the second round requests),
 *         later (those of them dropped, waiting to be requested), second
 *         (how long 'rest' is when the second round starts).
 * $build: returns array(main, rest), called once per release.
 * Returns array(new state, addresses or ids to drop, addresses to request).
 */
function af_rr_step($state, $stamp, $build) {
    $s = array_merge(array('seen' => '', 'done' => '', 'main' => array(), 'rest' => array(), 'again' => array(), 'pages' => array(), 'later' => array(), 'second' => 0, 'warm' => array()), is_array($state) ? $state : array());
    $warm = array_merge($s['warm'], array_splice($s['later'], 0, 2));
    $s['warm'] = array();
    if ($s['seen'] !== $stamp) {            // new, or still changing: look again next tick
        $s['seen'] = $stamp;
        return array($s, array(), $warm);
    }
    unset($s['products']);                  // the name of 'rest' in the first version
    if ($s['done'] !== $stamp) {
        list($s['main'], $rest) = call_user_func($build);
        $pages = array_values(array_filter($s['main'], 'is_int'));
        $twice = af_rr_spread(array_merge($rest, $pages));
        $s['later'] = array();
        $s['second'] = count($twice);
        $s['pages'] = array_merge($pages, array_values(array_filter($rest, function ($u) {
            return is_string($u) && strpos($u, '/page/') === false;
        })));
        // Filled up to whole ticks, so the second round never shares one with the first.
        $s['rest']  = array_merge(array_pad($rest, (int) ceil(count($rest) / 50) * 50, ''), $twice);
        $s['again'] = array();
        $s['done'] = $stamp;
    }
    $main = $s['warm'] = $s['again'];
    // taken out before $s is returned, or the lists never get shorter
    $s['again'] = array_splice($s['main'], 0, 4);
    $second = count($s['rest']) <= $s['second'];
    $rest = array_filter(array_splice($s['rest'], 0, 50));
    // The second round drops pages and categories once more, and their next visitor
    // would wait while the server builds them (seen on 2 Jan 2027). They are
    // requested here instead, two a tick: this server is slow.
    if ($second) $s['later'] = array_merge($s['later'], array_values(array_intersect($s['pages'], $rest)));
    return array($s, array_values(array_unique(array_merge($main, $s['again'], $rest), SORT_REGULAR)), $warm);
}

/** The same list in another order: neighbours end up far apart. */
function af_rr_spread($list) {
    $out = array();
    $n = count($list);
    $step = max(1, (int) ceil($n / 50));
    for ($c = 0; $c < $step; $c++) for ($i = $c; $i < $n; $i += $step) $out[] = $list[$i];
    return $out;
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
