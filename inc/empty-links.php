<?php
/**
 * No links to categories with nothing in them (audit report of 29 Dec 2026,
 * found while redrawing the menu).
 *
 * Every page's footer led to three such categories, the Artists pages' "Shop
 * Artworks" buttons to more, and all of them open "This collection is empty
 * right now". A link in the footer list, or one of those buttons, is left out
 * while its category has no products and is back by itself once it has.
 *
 * The category list beside the shop mirrors the main menu, empty rows
 * included (functions.php, af_sidebar_cat_menu), so it is trimmed only where
 * the short menu is shown: see AF_SIMPLE_MENU in inc/simple-menu.php.
 */
if (!defined('ABSPATH')) exit;

/** Slugs of the categories without a product, their sub-categories' included: slug => true. */
function af_empty_cats() {
    $terms = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
    if (!is_array($terms)) return array();
    $up = $full = array();
    foreach ($terms as $t) $up[(int) $t->term_id] = (int) $t->parent;
    foreach ($terms as $t) {
        if ((int) $t->count < 1) continue;
        for ($id = (int) $t->term_id; $id && !isset($full[$id]); $id = isset($up[$id]) ? $up[$id] : 0) $full[$id] = true;
    }
    $out = array();
    foreach ($terms as $t) if (!isset($full[(int) $t->term_id])) $out[$t->slug] = true;
    return $out;
}

function af_empty_links_strip($html, $empty, $sidebar) {
    $href = '<a\b[^>]*\bhref="[^"?#]*/product-category/(?:[^"/?#]+/)*([^"/?#]+)/?"[^>]*>';
    $drop = function ($m) use ($empty) { return isset($empty[$m[1]]) ? '' : $m[0]; };
    $edit = function ($part, $re) use ($drop) { $new = preg_replace_callback($re, $drop, $part); return is_string($new) ? $new : $part; };

    // A note to the shop's staff, saved in the Artists page for everyone to read.
    $new = preg_replace('~<p class="taf-lead">This list updates automatically[^<]*</p>~', '', $html);
    if (is_string($new)) $html = $new;
    $html = $edit($html, '~\s*' . str_replace('<a\b[^>]*', '<a\b(?=[^>]*\bclass="taf-btn)[^>]*', $href) . '[^<]*</a>~');
    if ($sidebar) {
        // From the inside out: a parent goes only once nothing is left under it.
        for ($i = 0; $i < 3; $i++) {
            $html = $edit($html, '~<li class="cat-item\b[^>]*>\s*' . $href . '[^<]*</a>\s*</li>~');
            $new  = preg_replace(array('~ cat-parent("[^>]*>\s*<a\b[^>]*>[^<]*</a>)\s*<ul class=[\'"]children[\'"]>\s*</ul>~', '~<ul class=[\'"]children[\'"]>\s*</ul>~'), array('$1', ''), $html);
            if (is_string($new)) $html = $new;
        }
    }
    $at = strripos($html, '<footer');
    if ($at === false) return $html;
    return substr($html, 0, $at) . $edit(substr($html, $at), '~<li\b[^>]*class="elementor-icon-list-item"[^>]*>\s*' . $href . '\s*<span class="elementor-icon-list-text">[^<]*</span>\s*</a>\s*</li>~');
}

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_customize_preview()) return;
    $empty = af_empty_cats();
    $short = (defined('AF_SIMPLE_MENU') && AF_SIMPLE_MENU) || (isset($_GET['af_menu']) && $_GET['af_menu'] === 'new');
    ob_start(function ($html) use ($empty, $short) {
        return is_string($html) && $html !== '' ? af_empty_links_strip($html, $empty, $short) : $html;
    });
}, -92);
