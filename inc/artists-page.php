<?php
/**
 * The Artists page waits until there is art on it (31 Dec 2026).
 *
 * /artists/ introduces two artists, and neither has a single artwork in the
 * shop. While that is so, the page and its profiles go to the shop, and what
 * leads there is left out: the home page's "Discover Original Art by Artists"
 * (heading, banner, category button), the footer link, the card and the count
 * on the About page (inc/about-page.php), the addresses in the sitemap.
 *
 * Nothing is deleted. All of it is back by itself as soon as Direct from
 * Artists, or an artist's category under it, has one published product.
 */
if (!defined('ABSPATH')) exit;

/** Whether an artist has something for sale. */
function af_artists_ready() {
    static $ready = null;
    if ($ready !== null) return $ready;
    if (!function_exists('af_term_has_products')) return $ready = true;   // cannot tell: leave everything as it was
    foreach (array('direct-from-artists', 'from-artists') as $slug) {
        if (af_term_has_products(get_term_by('slug', $slug, 'product_cat'))) return $ready = true;
    }
    return $ready = false;
}

/** /artists/ or a profile under it, whatever comes before (a full address or a path). */
function af_artists_is_url($url) {
    return (bool) preg_match('~^/artists(/[^/]+)?/?$~', (string) parse_url((string) $url, PHP_URL_PATH));
}

function af_artists_strip_footer($html) {
    $at = strripos($html, '<footer');
    if ($at === false) return $html;
    $new = preg_replace('~<li\b[^>]*class="elementor-icon-list-item"[^>]*>\s*<a\b[^>]*href="[^"]*/artists/"[^>]*>\s*<span class="elementor-icon-list-text">[^<]*</span>\s*</a>\s*</li>~', '', substr($html, $at));
    return is_string($new) ? substr($html, 0, $at) . $new : $html;
}

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_customize_preview()) return;
    if (af_artists_ready()) return;
    if (af_artists_is_url($_SERVER['REQUEST_URI'] ?? '')) {
        // 302 and not kept: the page is coming back.
        do_action('litespeed_control_set_nocache', 'artists page hidden');
        nocache_headers();
        wp_safe_redirect(wc_get_page_permalink('shop'), 302, 'The Art Framer');
        exit;
    }
    ob_start(function ($html) {
        return is_string($html) && $html !== '' ? af_artists_strip_footer($html) : $html;
    });
}, -91);

add_action('wp_head', function () {
    if (!is_front_page() || af_artists_ready()) return;
    echo '<style id="af-artists-hidden">.elementor-element-1078153,.elementor-element-d897369,.elementor-element-3ce3e3a,.top-cat-btn[data-cat="direct-from-artists"]{display:none!important}</style>' . "\n";
}, 99);

add_filter('rank_math/sitemap/entry', function ($url) {
    if (!is_array($url) || empty($url['loc']) || !af_artists_is_url($url['loc'])) return $url;
    return af_artists_ready() ? $url : false;
}, 20);
