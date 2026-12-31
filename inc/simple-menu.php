<?php
/**
 * A shorter main menu and top bar (audit report of 29 Dec 2026).
 *
 * On since 31 Dec 2026. To go back to the old menu set AF_SIMPLE_MENU to false
 * below; an address ending ?af_menu=new then still shows this one, never cached
 * and not for search engines.
 *
 * The menu has 86 links, 30 of them to categories with no products, and the
 * bar above it ten things. This draws six headings instead, for the desktop
 * menu and the phone's slide-out one alike. A category with no products is
 * left out and appears by itself once it has one. The menu saved in WordPress
 * is not touched, so turning this off brings the old one back whole.
 *
 * About, email, Facebook and Instagram leave the top bar; About and email are
 * in the footer already, the two others and the brochure are added there.
 */
if (!defined('ABSPATH')) exit;
if (!defined('AF_SIMPLE_MENU')) define('AF_SIMPLE_MENU', true);

/** heading => array(category slug => label); a string is an address of its own. */
function af_menu_plan() {
    return array(
        'Spiritual Art' => array(
            'radha-krishna' => 'Radha Krishna', 'lord-shiva' => 'Lord Shiva', 'lakshmi-ganesha' => 'Lakshmi Ganesha',
            'tirupati-balaji' => 'Tirupati Balaji', 'lord-rama' => 'Lord Rama', 'pichwai-art' => 'Pichwai Art',
            'swaminarayan' => 'Swaminarayan', 'hindu-deities' => 'All Hindu Deities', 'buddha' => 'Buddha',
            'sikh-art' => 'Sikh Art', 'christian-art' => 'Christian Art',
        ),
        'Wall Art' => array(
            'abstract-art' => 'Abstract Art', 'wildlife' => 'Wildlife', 'landscapes' => 'Landscapes', 'still-life' => 'Still Life',
            'indian-culture' => 'Indian Culture', 'seven-horses' => 'Seven Horses', 'vaastu-art' => 'Vaastu Art',
            'travel-art' => 'Travel Art', 'living-room' => 'Living Room', 'kids-room' => 'Kids Room',
            'from-artists' => 'From Artists', 'digital-canvas-prints' => 'All Canvas Prints',
        ),
        'Frames' => array(
            'wooden-frames' => 'Wooden Frames', 'premium-aluminium-frames' => 'Aluminium Frames', 'diy-floating-frames' => 'DIY Floating Frames',
            'canvas-stretcher-bars' => 'Stretcher Bars', 'diy-canvas-stretcher-bars' => 'DIY Stretcher Bars', 'rolled-canvas' => 'Rolled Canvas',
            'framed-white-canvas' => 'Framed White Canvas', 'stands' => 'Stands', 'art-accessories' => 'All Frames & Supplies',
        ),
        'Custom Prints' => array(
            'personalised-prints' => 'Personalised Prints', 'corporate-printing' => 'Corporate Printing', 'banners-signage' => 'Banners & Signage',
            'digital-downloads-2' => 'Digital Downloads', 'gifts' => 'Gifts', 'gold-foiled-uv' => 'Embossed Prints',
        ),
        'Try It on Your Wall' => home_url('/try-on-wall/'),
        'Deals'               => array('deals-discounts' => ''),
    );
}

/** The plan with addresses: heading => address, or heading => array(label => address). */
function af_menu_resolve($plan) {
    $slugs = array();
    foreach ($plan as $p) if (is_array($p)) $slugs = array_merge($slugs, array_map('strval', array_keys($p)));
    $terms = get_terms(array('taxonomy' => 'product_cat', 'slug' => $slugs, 'hide_empty' => false));
    $url   = array();
    foreach (is_array($terms) ? $terms : array() as $t) {
        $u = $t->count > 0 ? get_term_link($t) : '';
        if (is_string($u) && $u !== '') $url[$t->slug] = $u;
    }
    $out = array();
    foreach ($plan as $head => $p) {
        if (is_string($p)) { $out[$head] = $p; continue; }
        $kids = array();
        foreach ($p as $slug => $label) if (isset($url[$slug])) $kids[$label] = $url[$slug];
        if ($kids) $out[$head] = isset($kids['']) ? $kids[''] : $kids;
    }
    return $out;
}

/** The list items, in the markup of the phone's menu (hfe) or of the desktop one. */
function af_menu_items($menu, $hfe) {
    $li = function ($label, $url, $kids, $top) use ($hfe) {
        $t = esc_html($label); $u = esc_url($url); $k = $kids !== '';
        if (!$hfe) {
            return '<li class="menu-item' . ($k ? ' menu-item-has-children' : '') . '"><a href="' . $u . '"><span class="menu-title">' . $t . '</span></a>'
                . ($k ? '<ul class="sub-menu">' . $kids . '</ul>' : '') . '</li>';
        }
        $a = '<a href="' . $u . '" class="' . ($top ? 'hfe-menu-item' : 'hfe-sub-menu-item') . '">' . $t
            . ($k ? '<span class="hfe-menu-toggle sub-arrow hfe-menu-child-0"><i class="fa"></i></span>' : '') . '</a>';
        return '<li class="menu-item' . ($k ? ' menu-item-has-children' : '') . ($top ? ' parent' : '') . ($k ? ' hfe-has-submenu' : '') . ' hfe-creative-menu">'
            . ($k ? '<div class="hfe-has-submenu-container" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false">' . $a . '</div><ul class="sub-menu">' . $kids . '</ul>' : $a) . '</li>';
    };
    $out = '';
    foreach ($menu as $head => $p) {
        $kids = '';
        if (is_array($p)) foreach ($p as $label => $url) $kids .= $li($label, $url, '', false);
        $out .= $li($head, is_array($p) ? '#' : $p, $kids, true);
    }
    return $out;
}

/** Where the list opened at $at closes: the offset of its </ul>, or false. */
function af_menu_ul_end($html, $at) {
    $depth = 0;
    while (preg_match('~<(/?)ul\b~i', $html, $m, PREG_OFFSET_CAPTURE, $at)) {
        $depth += $m[1][0] === '' ? 1 : -1;
        if ($depth === 0) return $m[0][1];
        $at = $m[0][1] + 3;
    }
    return false;
}

function af_menu_apply($html, $menu, $brochure) {
    $from = strpos($html, 'id="masthead"');
    $to   = $from === false ? false : strpos($html, '</header>', $from);
    if ($to === false || count($menu) < 4) return $html;
    $head = substr($html, $from, $to - $from);
    $done = 0;
    foreach (array('~<ul\b[^>]*\bclass="hfe-nav-menu"[^>]*>~' => true, '~<nav\b[^>]*\bclass="main-navigation"[^>]*>\s*<div\b[^>]*>\s*\K<ul\b[^>]*\bclass="menu"[^>]*>~' => false) as $re => $hfe) {
        if (!preg_match_all($re, $head, $all, PREG_OFFSET_CAPTURE)) continue;
        // Every one of them: the header holds a second, never shown copy of the
        // desktop menu, and it comes first (inc/header-weight.php takes it out
        // after this). From the last to the first, so the offsets stay right.
        foreach (array_reverse($all[0]) as $m) {
            $open = $m[1] + strlen($m[0]);
            $end  = af_menu_ul_end($head, $m[1]);
            if ($end === false) continue;
            $old = substr($head, $open, $end - $open);
            if (strpos($old, '>Categories<') === false) continue;       // not the main menu
            // Staff's own link stays. The empty item stops the brochure script adding its link to the bar.
            $keep = preg_match('~<li\b[^>]*\baf-console-navitem\b.*?</li>~s', $old, $c) ? $c[0] : '';
            if (!$hfe) $keep .= '<li class="taf-broch-nav" style="display:none" aria-hidden="true"></li>';
            $head = substr($head, 0, $open) . af_menu_items($menu, $hfe) . $keep . substr($head, $end);
            $done++;
        }
    }
    if (!$done) return $html;
    // The phone menu's script marks its last row as a button: capitals, bold, smaller. Drawn like the rows above.
    $head .= '<style>@media(max-width:1024px){.hfe-nav-menu li.menu-item>a.hfe-menu-item.elementor-button{text-transform:none!important;'
        . 'font:inherit!important;letter-spacing:inherit!important}}</style>';

    // The top bar: About and the email out of their lists, the two social buttons gone.
    $social = array();
    $new = preg_replace('~<li\b[^>]*class="elementor-icon-list-item[^>]*>(?:(?!</li>).)*elementor-icon-list-text">\s*(?:About Us|[^<\s]+@[^<\s]+)\s*</span>(?:(?!</li>).)*</li>~s', '', $head);
    if (is_string($new)) $head = $new;
    $new = preg_replace_callback('~<div class="elementor-social-icons-wrapper[^>]*>(?:(?!</?div\b).)*</div>~s', function ($m) use (&$social) {
        foreach (array('Facebook', 'Instagram') as $n) if (preg_match('~href="(https://www\.' . $n . '\.com/[^"]+)"~i', $m[0], $u)) $social[$n] = $u[1];
        return '';
    }, $head);
    if (is_string($new)) $head = $new;
    $html = substr($html, 0, $from) . $head . substr($html, $to);

    // The footer takes what left: after Blogs, in that list's own markup.
    $at = strripos($html, '<footer');
    if ($at === false) return $html;
    $foot = substr($html, $at);
    $new  = preg_replace_callback('~<li\b[^>]*class="elementor-icon-list-item"[^>]*>\s*<a\b[^>]*href="[^"]*/blog/"[^>]*>\s*<span class="elementor-icon-list-text">[^<]*</span>\s*</a>\s*</li>~', function ($m) use ($social, $brochure) {
        $out = $m[0];
        foreach (($brochure !== '' ? array('Brochure' => $brochure) : array()) + $social as $label => $url) {
            $out .= '<li class="elementor-icon-list-item"><a href="' . esc_url($url) . '" target="_blank" rel="noopener"><span class="elementor-icon-list-text">' . $label . '</span></a></li>';
        }
        return $out;
    }, $foot, 1);
    return is_string($new) ? substr($html, 0, $at) . $new : $html;
}

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_customize_preview()) return;
    $try = isset($_GET['af_menu']) && $_GET['af_menu'] === 'new';
    if (!AF_SIMPLE_MENU && !$try) return;
    if ($try) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        do_action('litespeed_control_set_nocache', 'menu preview');
        nocache_headers();
        header('X-Robots-Tag: noindex');
    }
    $menu = af_menu_resolve(af_menu_plan());
    $book = function_exists('taf_brochure_url') ? html_entity_decode((string) taf_brochure_url()) : '';
    ob_start(function ($html) use ($menu, $book) {
        return is_string($html) && $html !== '' ? af_menu_apply($html, $menu, $book) : $html;
    });
}, -93);
