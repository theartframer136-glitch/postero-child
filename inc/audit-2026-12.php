<?php
/**
 * Fixes from the website audit report of 29 Dec 2026, each checked against the
 * live pages on 30 Dec before anything was changed. The hero fixes from the
 * same report are in inc/home-hero.php, next to the code that already looks
 * after that banner.
 *
 *   1. NO INVENTED VISITOR COUNT. Every product said "11 people are viewing
 *      this product right now". The number came from the smart-messages
 *      shortcode [wpcsm_live_number], which picks a random figure (10 to 15
 *      here) and changes it on a timer: nobody was counted. A message built on
 *      that shortcode is no longer printed. Other smart messages are untouched.
 *
 *   2. ONE SET OF RATING BARS. The parent theme draws a rating summary whose
 *      bars are wrong (one five-star review showed 100%, 400% and 200%), and
 *      inc/review-enhancements.php draws a correct one above it. The parent's
 *      is hidden wherever ours is present.
 *
 *   3. NO EMPTY STARS. Cards for products without a review showed five grey
 *      stars and "(0)". They show nothing until there is a review.
 *
 *   4. NO "DIGITAL DOWNLOAD" ON PRINTED GOODS. The home page cards carry that
 *      button on every product, vinyl banners, stickers and stands included.
 *      It stays on artwork, which is also sold as a file, and goes from
 *      everything else.
 */
if (!defined('ABSPATH')) exit;

/* ---------------------------------------------------- 1. visitor count */

/** A smart message without its text is not printed at all. */
function af_a12_drop_live_number($message) {
    return is_string($message) && stripos($message, '[wpcsm_live_number') !== false ? '' : $message;
}
add_filter('wpcsm_message_original', 'af_a12_drop_live_number', 20);

/* ------------------------------------- 2. rating bars, 3. empty stars */

add_action('wp_head', function () {
    // A rated product's .star-rating holds a <span>; an unrated one is empty.
    echo '<style id="af-audit-2026-12">'
       . '#reviews:has(.af-revsum) .reviews-summary{display:none!important}'
       . 'html body ul.products li.product .count-review:not(:has(.star-rating span)){display:none!important}'
       . "</style>\n";
}, 30);

/** The home page cards print the bare number, with no stars beside it. */
function af_a12_drop_zero_counts($html) {
    return preg_replace('~<span class="rating-count">\s*\(0\)\s*</span>~', '', $html);
}

/* ------------------------------------------------- 4. digital button */

/**
 * Remove the card's Digital Download button from products not sold as a file.
 * $not_sold: product slugs found on the page => the slugs to remove it from.
 */
function af_a12_drop_digital_buttons($html, $not_sold) {
    $re = '~<a\b(?=[^>]*\bclass=["\'][^"\']*\bdigital-download-btn\b)[^>]*\bhref=["\'][^"\']*/product/([^/"\'?#]+)[^>]*>.*?</a>~is';
    if (!preg_match_all($re, $html, $m)) return $html;
    $drop = array_flip((array) call_user_func($not_sold, array_values(array_unique($m[1]))));
    if (!$drop) return $html;
    return preg_replace_callback($re, function ($a) use ($drop) {
        return isset($drop[$a[1]]) ? '' : $a[0];
    }, $html);
}

/** Of these product slugs, the ones that are printed goods rather than artwork. */
function af_a12_not_sold_as_file($slugs) {
    if (!function_exists('af_pricing_applies') || !function_exists('af_is_digital_download')) return array();
    $names = array_map(function ($s) { return sanitize_title(rawurldecode($s)); }, $slugs);
    $posts = get_posts(array(
        'post_type' => 'product', 'post_status' => 'publish', 'post_name__in' => $names,
        'numberposts' => count($names), 'no_found_rows' => true,
    ));
    $out = array();
    foreach ($posts as $post) {
        $p = wc_get_product($post->ID);
        if (!$p || af_is_digital_download($p) || af_pricing_applies($p)) continue;
        $i = array_search($post->post_name, $names, true);
        if ($i !== false) $out[] = $slugs[$i];
    }
    return $out;
}

function af_a12_filter_page($html) {
    if (!is_string($html) || $html === '') return $html;
    try {
        $out = $html;
        if (strpos($out, 'rating-count') !== false) $out = af_a12_drop_zero_counts($out);
        if (is_string($out) && strpos($out, 'digital-download-btn') !== false) {
            $out = af_a12_drop_digital_buttons($out, 'af_a12_not_sold_as_file');
        }
        return is_string($out) && $out !== '' ? $out : $html;
    } catch (\Throwable $e) {
        return $html;
    }
}

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback()) return;
    if (defined('DOING_AJAX') && DOING_AJAX) return;
    if (defined('REST_REQUEST') && REST_REQUEST) return;
    ob_start('af_a12_filter_page');
}, -97);
