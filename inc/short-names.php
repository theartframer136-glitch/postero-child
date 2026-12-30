<?php
/**
 * Short product names where shoppers read them (audit report of 29 Dec 2026).
 *
 * 356 of the shop's 482 products end in the same fifteen words: "– Floating
 * Frame – Premium Digital Canvas Print – Living Room & Home Spiritual Wall
 * Décor". On cards the name was cut off, and what it is and what it is not
 * looked alike. The name now stops before that tail in the product page's
 * heading, its "You're viewing" bar and every product card.
 *
 * Only what is printed changes. The saved names stay, and with them the title
 * Google shows, links, the cart, orders, emails, feeds and structured data.
 * Undo with add_filter('af_short_names', '__return_false').
 */
if (!defined('ABSPATH')) exit;

/** Name text as printed => without its tail. Names with another ending, or nothing before it, are returned as they came. */
function af_short_name($text) {
    $dash = '(?:–|—|&#8211;|&#8212;|&ndash;|&mdash;)';
    $new  = preg_replace('~(?<=\S)\s+(?:' . $dash . '\s+(?=Floating Frame\s+' . $dash . '\s|Premium Digital\s)|\|\s).*$~su', '', $text, 1);
    return is_string($new) && trim($new) !== '' ? $new . (preg_match('~\s$~', $text) ? ' ' : '') : $text;
}

function af_short_names_html($html) {
    if (!is_string($html) || $html === '') return $html;
    $new = preg_replace_callback(
        '~(<h1\b[^>]*\bclass="[^"]*\bproduct_title\b[^"]*"[^>]*>'
        . '|<(?:h[2-6]|div|p)\b[^>]*\bclass="[^"]*(?:woocommerce-loop-product__title|\btrending-title\b|\bproduct-title\b)[^"]*"[^>]*>\s*(?:<a\b[^>]*>)?'
        . '|<span\b[^>]*\bclass="[^"]*add-to-cart__content-title[^"]*"[^>]*>[^<]*<strong\b[^>]*>)([^<]+)~',
        function ($m) { return $m[1] . af_short_name($m[2]); },
        $html
    );
    return is_string($new) ? $new : $html;
}

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_customize_preview()) return;
    if (apply_filters('af_short_names', true)) ob_start('af_short_names_html');
}, -94);

// The home page's tabs load their cards by admin-ajax.
foreach (array('wp_ajax_', 'wp_ajax_nopriv_') as $af_short_p) {
    add_action($af_short_p . 'load_products', function () {
        if (apply_filters('af_short_names', true)) ob_start('af_short_names_html');
    }, 0);
}
