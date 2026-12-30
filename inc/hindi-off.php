<?php
/**
 * The shop is in English only (audit report of 29 Dec 2026).
 *
 * The header offered Hindi on every page, but /hi/product/... and
 * /hi/product-category/... answered 404 (544 such links in the audit's crawl)
 * and other /hi/ addresses went back to English by two redirects. So:
 *
 *   - the switcher is not printed: its [lsft_*] shortcodes, three of them in
 *     the header template, give nothing, and its menu item is off;
 *   - an old Hindi address, /hi/... or ?lang=hi, goes to the same English page
 *     in one permanent redirect, before the translation code sees it;
 *   - on the storefront the translation code is told that English is the only
 *     language, so it can neither build a Hindi link nor send a visitor to one.
 *
 * The translation code itself (inc/ports/transposh.php) stays loaded, and its
 * settings and saved translations are not touched; wp-admin still shows them.
 *
 * TO BRING HINDI BACK: add define('AF_HINDI', true); to wp-config.php, then
 * save Settings > Permalinks once. The /hi/ 404s would then need fixing first.
 *
 * Loaded by inc/plugin-ports.php before the two ports, because they read their
 * settings as they load.
 */
if (!defined('ABSPATH')) exit;
if (defined('AF_HINDI') && AF_HINDI) return;

/**
 * The English address for a Hindi request path, or '' if it is not one.
 * Always a path on this site: extra leading slashes are dropped, since
 * "//host/" in a Location header would lead to another site.
 */
function af_hindi_english_path($uri) {
    $parts = explode('?', (string) $uri, 2);
    $path  = '/' . ltrim(str_replace('\\', '/', $parts[0]), '/');
    $query = isset($parts[1]) ? $parts[1] : '';
    $found = false;
    if (preg_match('~^/hi(?:/|$)~i', $path)) {
        $found = true;
        $path  = '/' . ltrim(substr($path, 3), '/');
    }
    $keep = array();
    foreach ($query === '' ? array() : explode('&', $query) as $arg) {
        if (strcasecmp($arg, 'lang=hi') === 0) { $found = true; continue; }
        $keep[] = $arg;
    }
    if (!$found) return '';
    // "/hi/hi/x": one redirect, not two
    while (preg_match('~^/hi(?:/|$)~i', $path)) $path = '/' . ltrim(substr($path, 3), '/');
    return preg_replace('~[\r\n]~', '', $path . ($keep ? '?' . implode('&', $keep) : ''));
}

/** Translation settings for the storefront: English only, nobody sent elsewhere. */
function af_hindi_storefront_options($o) {
    if (!is_array($o)) return $o;
    if (is_admin() || (defined('WP_CLI') && WP_CLI)) return $o;   // where they are edited and saved
    $o['viewable_languages'] = 'en';
    $o['enable_detect_redirect'] = $o['enable_geoip_redirect'] = $o['widget_allow_set_deflang'] = 0;
    return $o;
}
add_filter('option_transposh_options', 'af_hindi_storefront_options');

add_filter('option_cfxlsft_options', function ($o) {
    if (is_array($o) && !is_admin()) $o['automode'] = '';
    return $o;
});

add_filter('pre_do_shortcode_tag', function ($out, $tag) {
    return strpos((string) $tag, 'lsft_') === 0 && !is_admin() ? '' : $out;
}, 10, 2);

add_action('wp_enqueue_scripts', function () {
    foreach (array('cfx-language-switcher-for-transposh', 'cfx-language-switcher-for-transposh-lsft') as $h) {
        wp_dequeue_style($h);
        wp_dequeue_script($h);
    }
}, 100);

// Ahead of the translation code's own init (0), which starts on the page.
add_action('init', function () {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) return;
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
    if ($method !== 'GET' && $method !== 'HEAD') return;
    $to = af_hindi_english_path(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');
    if ($to === '') return;
    // header(), not wp_redirect(): the translation code rewrites wp_redirect() addresses.
    header('X-Redirect-By: af-hindi-off');
    header('Location: ' . rtrim(home_url(), '/') . $to, true, 301);
    exit;
}, -10);
