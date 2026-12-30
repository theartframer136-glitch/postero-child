<?php
/**
 * Home page: the first banner starts downloading straight away.
 *
 * The banner at the top of the home page is an Elementor slideshow. Its
 * pictures are CSS backgrounds written into Elementor's per-page stylesheet,
 * so the browser only learns the first banner exists after it has fetched and
 * read that stylesheet — one of ~80 on the page. Meanwhile WordPress, which
 * cannot see CSS backgrounds, marks the first <img> it prints as the page's
 * most important picture (fetchpriority="high"): on the home page that is the
 * "Try it on your wall" picture further down, which on most screens is not
 * shown at all. Measured 24 Oct 2026 (tools/diag-home-hero.php,
 * check-page-html.yml): the banner is the biggest thing above the fold and is
 * among the last pictures to start.
 *
 * So the first slide of each slideshow is announced in <head> with
 * <link rel="preload" fetchpriority="high">, limited by a media query to the
 * screens where that slideshow is shown (there is one for phones, one for
 * tablet and up), and WordPress's guess is withdrawn on that page. The files
 * are the very same ones the slideshow already uses — same URL, same pixels —
 * only fetched first. Read from Elementor's own data, so a banner the owner
 * changes in the editor is followed without touching this file.
 *
 * Its size is set in <head> too (af_hero_css, 30 Dec 2026, from the audit
 * report of 29 Dec), so the whole picture shows and nothing moves later.
 */
if (!defined('ABSPATH')) exit;

/**
 * Elementor's devices as ranges of screen width, from its active breakpoints
 * ($bps: device => max width). Desktop is everything above the largest one
 * below widescreen; widescreen, when active, starts at its own value.
 */
function af_hero_device_ranges($bps) {
    $order = array('mobile', 'mobile_extra', 'tablet', 'tablet_extra', 'laptop');
    $ranges = array();
    $lo = 0;
    foreach ($order as $d) {
        if (!isset($bps[$d])) continue;
        $ranges[$d] = array($lo, (int) $bps[$d]);
        $lo = (int) $bps[$d] + 1;
    }
    if (isset($bps['widescreen'])) {
        $ranges['desktop'] = array($lo, (int) $bps['widescreen'] - 1);
        $ranges['widescreen'] = array((int) $bps['widescreen'], 0);
    } else {
        $ranges['desktop'] = array($lo, 0);
    }
    return $ranges; // 0 as the upper end means "and wider"
}

/** The screens left showing once $hidden devices are hidden, as a media query ('' = none, 'all' = every screen). */
function af_hero_media($ranges, $hidden) {
    $parts = array();
    $open = null;
    foreach ($ranges as $d => $r) {
        if (in_array($d, $hidden, true)) {
            if ($open) { $parts[] = $open; $open = null; }
            continue;
        }
        $open = $open ? array($open[0], $r[1]) : $r;
    }
    if ($open) $parts[] = $open;
    $q = array();
    foreach ($parts as $p) {
        if ($p[0] <= 0 && $p[1] === 0) return 'all';
        if ($p[0] <= 0) $q[] = "(max-width: {$p[1]}px)";
        elseif ($p[1] === 0) $q[] = "(min-width: {$p[0]}px)";
        else $q[] = "(min-width: {$p[0]}px) and (max-width: {$p[1]}px)";
    }
    return implode(', ', $q);
}

/**
 * First slide of every slideshow in Elementor page data, with the screens it
 * shows on. A widget is hidden on a device when it, or anything it sits in,
 * is set to hide there. Returns list of array(url, media).
 */
function af_hero_first_slides($elements, $ranges, $hidden = array()) {
    $out = array();
    foreach ((array) $elements as $el) {
        if (!is_array($el)) continue;
        $s = isset($el['settings']) && is_array($el['settings']) ? $el['settings'] : array();
        $h = $hidden;
        foreach (array_keys($ranges) as $d) {
            if (!empty($s['hide_' . $d])) $h[] = $d;
        }
        if (isset($el['widgetType']) && $el['widgetType'] === 'slides' && !empty($s['slides'][0]['background_image']['url'])) {
            $media = af_hero_media($ranges, $h);
            if ($media !== '') $out[] = array((string) $s['slides'][0]['background_image']['url'], $media);
        }
        if (!empty($el['elements'])) {
            $out = array_merge($out, af_hero_first_slides($el['elements'], $ranges, $h));
        }
    }
    return $out;
}

/** The preload tags for the front page, remembered until the page is saved again. */
function af_hero_preloads() {
    static $done = null;
    if ($done !== null) return $done;
    $done = array();
    $front = (int) get_option('page_on_front');
    if (!$front) return $done;
    $key = 'af_hero_preload_' . $front . '_' . md5((string) get_post_field('post_modified_gmt', $front));
    $hit = get_transient($key);
    if (is_array($hit)) return $done = $hit;

    $raw = get_post_meta($front, '_elementor_data', true);
    $data = is_string($raw) ? json_decode($raw, true) : $raw;
    $bps = array('mobile' => 767, 'tablet' => 1024);
    if (class_exists('\Elementor\Plugin') && isset(\Elementor\Plugin::$instance->breakpoints)) {
        $bps = array();
        foreach (\Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $name => $bp) {
            $bps[$name] = (int) $bp->get_value();
        }
    }
    if (is_array($data)) {
        // Two slideshows for the same screens would both be shown; only the
        // first one on the page is the banner at the top.
        $seen = array();
        foreach (af_hero_first_slides($data, af_hero_device_ranges($bps)) as $p) {
            if (isset($seen[$p[1]])) continue;
            $seen[$p[1]] = true;
            $done[] = $p;
        }
    }
    set_transient($key, $done, WEEK_IN_SECONDS);
    return $done;
}

/**
 * The banner's box, sized before its script runs.
 *
 * Desktop slideshow (80f8de4): its pictures are 1600x719 with the headline
 * painted into them, in a box fixed at 743px tall. On any screen narrower than
 * 1654px that box is taller than the picture's shape, so "cover" cut both
 * sides off: "Frame Your Moments" read "rame Your Moments". The height now
 * follows the width; from 1654px up it is 743px as before.
 *
 * Phone slideshow (0971963): it sat in a 90px column until a script widened it
 * seconds later, pushing the page down (layout shift 0.35 of the 0.43
 * measured at 390px). It is full width from the first paint, 414x896 like its
 * pictures, and the 926px box around it no longer leaves a white band.
 *
 * 769 to 880px, a tablet held upright: that script stops at 768px, so the
 * phone slideshow stayed a 90px strip, 1300px tall. The desktop one is shown.
 */
function af_hero_css() {
    return '@media (min-width:769px){html body .elementor-element-80f8de4 .swiper-slide{height:min(743px,44.94vw)!important}}'
        . '@media (min-width:769px) and (max-width:880px){html body .elementor-element.elementor-element-ded3cf9{display:flex!important}'
        . 'html body .elementor-element.elementor-element-810fb7a{display:none!important}}'
        . '@media (max-width:768px){html body .elementor-element.elementor-element-810fb7a{min-height:0!important}'
        . 'html body .elementor-element.elementor-element-0971963{width:100vw!important;max-width:100vw!important;margin-left:calc(50% - 50vw)!important}'
        . 'html body .elementor-element-0971963 .swiper-slide{width:100vw!important;min-width:100vw!important;height:216.43vw!important}}'
        . af_hero_arrows_css();
}

/**
 * The arrows beside the words, not on them (30 Dec 2026). They were 70px wide
 * pills halfway down, over the headline of three phone slides and the text of
 * most desktop ones. Small and round they fit in the margin; on phones they sit
 * at 40%, the one height where none of the six pictures has any words.
 */
function af_hero_arrows_css() {
    $d = 'html body .elementor-element-80f8de4 .elementor-swiper-button';
    $p = 'html body .elementor-element-0971963 .elementor-swiper-button';
    return "$d,$p{width:32px!important;height:32px!important;min-width:0!important;padding:0!important;border-radius:50%!important;display:flex!important;align-items:center;justify-content:center}"
        . "$d-prev,$p-prev{left:4px!important}$d-next,$p-next{right:4px!important}"
        . "@media (max-width:768px){{$p}{width:44px!important;height:44px!important;top:40%!important}$p-next{right:10px!important}}";
}

/** Elementor changes slideshow at 880px; af_hero_css moves that to 768px, so the preload follows. */
function af_hero_split_at_768($media) {
    return str_replace(array('(max-width: 880px)', '(min-width: 881px)'), array('(max-width: 768px)', '(min-width: 769px)'), $media);
}

function af_hero_is_home() {
    return !is_admin() && is_front_page() && !is_paged();
}

add_action('wp_head', function () {
    if (!af_hero_is_home()) return;
    echo '<style id="af-hero-css">' . af_hero_css() . "</style>\n";
    foreach (af_hero_preloads() as $p) {
        $m = af_hero_split_at_768($p[1]);
        $media = $m === 'all' ? '' : ' media="' . esc_attr($m) . '"';
        echo '<link rel="preload" as="image" href="' . esc_url($p[0]) . '" fetchpriority="high"' . $media . ">\n";
    }
}, 1);

// With the banner announced, WordPress's own guess would only compete with it.
// Taken out of the finished page rather than at the point WordPress adds it:
// Elementor can serve a widget's HTML from its element cache, which no
// WordPress image filter sees (measured 24 Oct 2026 — the attribute filter
// alone left the "Try it on your wall" picture marked high).
function af_hero_drop_img_priority($html) {
    return preg_replace_callback('~<img\b[^>]*>~i', function ($m) {
        return preg_replace('~\s+fetchpriority\s*=\s*(["\']?)high\1~i', '', $m[0]);
    }, $html);
}

/**
 * The moving strip of offers (functions.php, af-ticker) is printed in the
 * footer and its script carries it up under the header, which pushed the whole
 * page down a few seconds in. It is put there in the page itself; the script
 * then finds it in place. $html is returned as it came when either end of the
 * move is not found.
 */
function af_hero_ticker_up($html) {
    // Other attributes may stand before the id: the cache plugin adds its own.
    $at = function ($tag, $id, $after = 0) use ($html) {
        return preg_match('~<' . $tag . '\b[^>]*\bid="' . $id . '"~', $html, $m, PREG_OFFSET_CAPTURE, $after) ? $m[0][1] : false;
    };
    $from = $at('style', 'af-ticker-css');
    $to   = $from === false ? false : $at('script', 'af-ticker-js', $from);
    $head = $at('header', 'masthead');
    $end  = $head === false ? false : strpos($html, '</header>', $head);
    if ($to === false || $end === false || $end > $from) return $html;
    $end += strlen('</header>');
    return substr($html, 0, $end) . substr($html, $from, $to - $from) . substr($html, $end, $from - $end) . substr($html, $to);
}

add_action('template_redirect', function () {
    if (!af_hero_is_home() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)) return;
    $banner = (bool) af_hero_preloads();
    ob_start(function ($html) use ($banner) {
        if (!is_string($html)) return $html;
        if ($banner && stripos($html, 'fetchpriority') !== false) $html = af_hero_drop_img_priority($html) ?? $html;
        return af_hero_ticker_up($html);
    });
}, -98);
