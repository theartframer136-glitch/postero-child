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
 *
 *   5. LINKS THAT GO STRAIGHT THERE. The home page's two "More like this"
 *      buttons: the one under Corporate Signages led to the whole shop (it is
 *      saved with the theme vendor's demo address), now to Corporate Printing;
 *      the one under Trending Today led to /Shop, now to /shop/. About, Login
 *      and Sign Up in the header are saved as ?page_id= addresses, each a
 *      redirect on every page; they are printed as the page's own address.
 *
 *   6. NO ARCHIVES LIST IN THE BLOG SIDEBAR. Date archives are switched off, so
 *      each month in it only led to the home page.
 *
 *   7. PRODUCT PICTURES SAY WHAT THEY SHOW. The home page's product rows are
 *      printed with no alt text, so Google and screen readers got a link with
 *      nothing in it. The picture takes the name the card gives the product;
 *      the second one, shown on hover, is marked as decoration, so the name is
 *      not read out twice.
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

/* --------------------------------------------------------- 5. links */

/** Point one Elementor button, found by its element id, at $url in the same tab. */
function af_a12_button_link($html, $id, $url) {
    if ((string) $url === '') return $html;
    $re = '~(\bdata-id=["\']' . preg_quote($id, '~') . '["\'][^>]*>(?:\s|<div\b[^>]*>)*)(<a\b[^>]*>)~i';
    return preg_replace_callback($re, function ($m) use ($url) {
        $a = preg_replace('~\s(?:target|rel)=(["\'])[^"\']*\1~i', '', $m[2]);
        return $m[1] . preg_replace_callback('~\bhref=(["\'])[^"\']*\1~i', function () use ($url) {
            return 'href="' . esc_url($url) . '"';
        }, $a, 1);
    }, $html, 1);
}

/** Links saved as <this site>/?page_id=N => the page's address, from $resolve(N) ('' = leave it). */
function af_a12_page_id_links($html, $home, $resolve) {
    $re = '~(<a\b[^>]*\bhref=)(["\'])(?:' . preg_quote(rtrim((string) $home, '/'), '~') . ')?/?\?page_id=(\d+)\2~i';
    return preg_replace_callback($re, function ($m) use ($resolve) {
        $url = (string) call_user_func($resolve, (int) $m[3]);
        return $url === '' ? $m[0] : $m[1] . $m[2] . esc_url($url) . $m[2];
    }, $html);
}

/** The header's email address opened the About page: a link that shows an address writes to it. */
function af_a12_email_links($html) {
    $re = '~<a\b[^>]*\bhref=(["\'])https?://[^"\']*\1[^>]*>(?:(?!</a>).)*?</a>~is';
    return preg_replace_callback($re, function ($m) {
        $text = trim(strip_tags(preg_replace('~<(svg|style|script)\b.*?</\1>~is', '', $m[0])));
        if (!preg_match('~^[\w.+-]+@[\w-]+(?:\.[\w-]+)+$~', $text)) return $m[0];
        return preg_replace('~\bhref=(["\'])[^"\']*\1~i', 'href="mailto:' . $text . '"', $m[0], 1);
    }, $html);
}

function af_a12_page_url($id) {
    return get_post_type($id) === 'page' && get_post_status($id) === 'publish' ? (string) get_permalink($id) : '';
}

function af_a12_category_url($slug) {
    $url = get_term_link($slug, 'product_cat');
    return is_wp_error($url) ? '' : (string) $url;
}

/* ------------------------------------------------ 6. blog archives */

/** A sidebar block that is an Archives list, with or without its heading; nothing else in it. */
function af_a12_is_archives_block($content) {
    if (!is_string($content) || strpos($content, '<!-- wp:archives') === false) return false;
    preg_match_all('~<!-- wp:([a-z0-9/-]+)~i', $content, $m);
    return !array_diff($m[1], array('archives', 'group', 'heading'));
}
add_filter('widget_display_callback', function ($instance, $widget = null) {
    if (!is_array($instance)) return $instance;
    if ($widget instanceof WP_Widget && $widget->id_base === 'archives') return false;
    return af_a12_is_archives_block(isset($instance['content']) ? $instance['content'] : '') ? false : $instance;
}, 10, 2);

/* ---------------------------------------------------- 7. picture alt text */

/** "Golden Faces Canvas Wall Art 3x4 Feet – Floating Frame – Premium…" => "Golden Faces Canvas Wall Art 3x4 Feet" */
function af_a12_short_name($title) {
    $t = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $first = trim(preg_split('~\s\|\s|\s[–—]\s(?=Floating Frame|Premium)~u', $t)[0]);
    return $first !== '' ? $first : $t;
}

function af_a12_picture_alts($html) {
    // the name each product link carries as text, in the card's title
    if (!preg_match_all('~class="(?:trending-title|product-title)"[^>]*>\s*<a\b[^>]*\bhref="([^"]+)"[^>]*>([^<]+)</a>~', $html, $m, PREG_SET_ORDER)) return $html;
    $names = array();
    foreach ($m as $t) if (!isset($names[$t[1]])) $names[$t[1]] = af_a12_short_name($t[2]);
    return preg_replace_callback('~(<a\b[^>]*\bhref="([^"]+)"[^>]*>\s*)((?:<img\b[^>]*>\s*)+)(?=</a>)~', function ($a) use ($names) {
        $name = $names[$a[2]] ?? '';
        if ($name === '') return $a[0];
        $n = 0;
        return $a[1] . preg_replace_callback('~<img\b[^>]*>~', function ($i) use ($name, &$n) {
            $first = $n++ === 0;
            if (preg_match('~\salt\s*=~i', $i[0])) return $i[0];
            return '<img alt="' . ($first ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : '') . '"' . substr($i[0], 4);
        }, $a[3]);
    }, $html);
}

/* ------------------------------------------------------- the page */

function af_a12_filter_page($html) {
    if (!is_string($html) || $html === '') return $html;
    try {
        $out = $html;
        if (strpos($out, 'rating-count') !== false) $out = af_a12_drop_zero_counts($out);
        if (is_string($out) && strpos($out, 'digital-download-btn') !== false) {
            $out = af_a12_drop_digital_buttons($out, 'af_a12_not_sold_as_file');
        }
        if (is_string($out) && strpos($out, '?page_id=') !== false) {
            $out = af_a12_page_id_links($out, home_url(), 'af_a12_page_url');
        }
        if (is_string($out) && strpos($out, 'elementor-icon-list-text') !== false) $out = af_a12_email_links($out);
        if (is_string($out) && strpos($out, '1798b94') !== false) {
            $out = af_a12_button_link($out, '1798b94', af_a12_category_url('corporate-printing'));
        }
        if (is_string($out) && strpos($out, '11d09ec') !== false) {
            $out = af_a12_button_link($out, '11d09ec', (string) wc_get_page_permalink('shop'));
        }
        if (is_string($out) && (strpos($out, 'trending-title') !== false || strpos($out, 'new-product-card') !== false)) {
            $out = af_a12_picture_alts($out);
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
