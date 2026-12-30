<?php
/**
 * Less to download on every page, with nothing looking different (audit report
 * of 29 Dec 2026, "Speed").
 *
 * Measured live on 30 Dec, a phone opening one product page: 8.2 MB, of which
 * 6.6 MB was pictures.
 *
 *   1. GALLERY PICTURES. All five were fetched at 1200px for a space 263px
 *      wide, because WordPress describes them as filling the screen. They now
 *      say how wide they are shown, so the browser picks a size that is still
 *      sharp there. The ones behind the first are marked lazy: they no longer
 *      compete with the picture being looked at, and all come as soon as the
 *      visitor touches or points at the gallery.
 *   2. ZOOM PICTURE. WooCommerce fetches the full-size file for its zoom while
 *      the page loads, whether or not anyone zooms. It is now fetched on the
 *      first zoom.
 *   3. HOVER PICTURE ON CARDS. Each card's second picture shows when a mouse is
 *      over it. A touch screen has no mouse, and fetched them all the same.
 *      And the related products' slider, near the foot of the product page, had
 *      its script (Swiper 8, preloadImages) fetch every picture in it at once,
 *      two PNGs of 2.5 MB among them; they now come when scrolled to.
 *   4. THE THEME'S STYLESHEET came twice: as 'postero-style' from the parent
 *      theme and as 'postero-parent' from this one, the same file.
 *   5. INSTRUMENT SANS came from Google as four to six files (about 140 KB),
 *      by way of three stylesheets that held up the page. It is now one 29 KB
 *      file from this site holding every weight from 400 to 700, and a second
 *      for italics, fetched only where there are any. Checked: the same letters
 *      and the same line measures as Google's files (SIL Open Font License,
 *      assets/fonts/instrument-sans-OFL.txt).
 *   6. THE HOME PAGE'S CATEGORY TABS arrive by admin-ajax, each picture marked
 *      as filling the screen: 16 of them took about 5 MB on a phone, for cards
 *      276px wide, half of them the mouse-over pictures a phone never shows.
 *      They now say how wide a card is, offer nothing above 800px (sharp on a
 *      phone at three pixels per point), and phones are not sent the mouse-over ones.
 */
if (!defined('ABSPATH')) exit;

/* ------------------------------------------------ 1. gallery pictures */

/**
 * One gallery picture's HTML. The space is the screen less 130px of margins and
 * thumbnails up to 1023px, and at most 630px beside the product details.
 */
function af_speed_gallery_image($html) {
    if (!is_string($html) || strpos($html, 'woocommerce-product-gallery__image') === false) return $html;
    $out = preg_replace('~(\sdata-thumb-sizes=)"[^"]*"~', '$1"90px"', $html);
    $out = preg_replace_callback('~<img\b[^>]*>~i', function ($m) {
        $img = $m[0];
        if (strpos($img, ' srcset=') !== false) {
            $img = preg_replace('~(\ssizes=)"[^"]*"~', '$1"(max-width: 1023px) calc(100vw - 130px), 630px"', $img);
        }
        $main = strpos($img, 'wp-post-image') !== false;
        if (!$main && strpos($img, ' loading=') === false) $img = '<img loading="lazy"' . substr($img, 4);
        return $img;
    }, (string) $out);
    return is_string($out) && $out !== '' ? $out : $html;
}
// After the watermark (20), which rewrites the same attributes.
add_filter('woocommerce_single_product_image_thumbnail_html', 'af_speed_gallery_image', 30);

/* ------------------------------------------- 1 and 2. on the page */

add_action('wp_footer', function () {
    if (!function_exists('is_product') || !is_product()) return;
    ?>
<script id="af-gallery-speed">
(function(){
  var $ = window.jQuery; if (!$) return;
  var G = '.woocommerce-product-gallery';

  // The waiting pictures, as soon as the visitor turns to the gallery.
  function fetchAll(e){
    var g = e.target.closest && e.target.closest(G); if (!g) return;
    g.querySelectorAll('img[loading="lazy"]').forEach(function(i){ i.loading = 'eager'; });
  }
  ['pointerover','touchstart','focusin'].forEach(function(n){ document.addEventListener(n, fetchAll, {passive:true}); });

  // Before the sliders are built (this runs ahead of the theme's own ready code).
  $(function(){
    if (window.Swiper && window.Swiper.extendDefaults) window.Swiper.extendDefaults({ preloadImages: false });
  });

  // The zoom: set up on the first hover (mouse) or tap (touch), then carried
  // straight on, so that first one zooms too.
  $(document.body).on('wc-product-gallery-before-init', G, function(){
    var zoom = $.fn.zoom; if (!zoom || zoom.afLater) return;
    var later = function(o){
      return this.each(function(){
        var el = this, $el = $(el), first = o && o.on === 'click' ? 'click' : 'mouseenter', at = null;
        if (!$el.closest(G).length || (o && o.on && o.on !== 'click' && o.on !== 'mouseover')) { zoom.call($el, o); return; }
        $el.off('.afzoom');
        $el.on('mousemove.afzoom', function(e){ at = e; });
        $el.on('zoom.destroy.afzoom', function(){ $el.off('.afzoom'); });
        $el.on(first + '.afzoom', function(e){
          var done = o && o.callback, tapped = first === 'click';
          at = e; $el.off(first + '.afzoom');
          zoom.call($el, $.extend({}, o, { callback: function(){
            if (typeof done === 'function') done.call(this);
            var p = at; $el.off('.afzoom');
            if (tapped || $el.is(':hover')) $el.trigger($.Event(first, { pageX: p.pageX, pageY: p.pageY }));
          }}));
          if (tapped) return false;
        });
      });
    };
    later.afLater = true; later.defaults = zoom.defaults;
    $.fn.zoom = later;
  });
})();
</script>
    <?php
}, 5);

/* -------------------------------------------------- 3. hover picture */

// Some home page cards fade their main picture out on hover, and a tap counts as
// one: with no second picture behind it, the main one has to stay.
add_action('wp_head', function () {
    echo '<style id="af-touch-cards">@media (hover:none){.product-block .product-img-wrap .product-image.second-image{display:none!important}'
        . '.trending-card:hover .main-img{opacity:1!important}}</style>' . "\n";
}, 99);

/* ------------------------------------------------ 6. category tabs */

/**
 * The tabs' card pictures, told how wide they are shown. The widths are those
 * of the page's other rows (af_home_card_sizes, inc/markup-fixes.php). A card
 * is square and its picture fills it cropped, so a wide picture needs to be
 * wider than the card by its own shape.
 *
 * $phone: leave out the mouse-over pictures. CSS cannot keep them from being
 * fetched, a script writes "display:block !important" onto each. Decided here in
 * PHP because this reply is made for one visitor and never kept in a cache.
 */
function af_speed_tab_cards($html, $phone = false) {
    if (!is_string($html) || strpos($html, 'main-img') === false) return $html;
    if ($phone) $html = preg_replace('~(<img\b[^>]*\bclass="main-img"[^>]*>\s*)<img\b[^>]*\bclass="hover-img"[^>]*>~i', '$1', $html) ?? $html;
    $out = preg_replace_callback('~<img\b[^>]*\bclass="(?:main|hover)-img"[^>]*>~i', function ($m) {
        $img = $m[0];
        if (!preg_match('~\swidth="(\d+)"~', $img, $w) || !preg_match('~\sheight="(\d+)"~', $img, $h) || !(int) $h[1]
            || !preg_match('~\ssizes="[^"]*100vw[^"]*"~', $img) || !preg_match('~\ssrcset="([^"]*)"~', $img, $set)) return $img;
        $wide = max(1, (int) $w[1] / (int) $h[1]);
        $keep = array();
        foreach (explode(',', $set[1]) as $c) {
            if (preg_match('~\s(\d+)w\s*$~', $c, $p) && (int) $p[1] <= ceil(800 * $wide)) $keep[] = trim($c);
        }
        if (count($keep) < 2) return $img;
        $sizes = sprintf('(max-width: 767px) %dvw, (max-width: 1199px) %dvw, %dpx', ceil(92 * $wide), ceil(45 * $wide), ceil(360 * $wide));
        $img = str_replace($set[0], ' srcset="' . implode(', ', $keep) . '"', $img);
        return preg_replace('~\ssizes="[^"]*"~', ' sizes="' . $sizes . '"', $img, 1);
    }, $html);
    return is_string($out) && $out !== '' ? $out : $html;
}
foreach (array('wp_ajax_', 'wp_ajax_nopriv_') as $af_speed_p) {
    add_action($af_speed_p . 'load_products', function () {
        $phone = wp_is_mobile();
        ob_start(function ($html) use ($phone) { return af_speed_tab_cards($html, $phone); });
    }, 0);
}

/* ------------------------------------------- 4. the same file twice */

/**
 * The later copy stays: with the same rules in it, it already decided every
 * one of them, so taking the earlier copy out changes nothing.
 */
add_filter('style_loader_tag', function ($tag, $handle) {
    $later = array('postero-style' => 'postero-parent', 'postero-child' => 'postero-child-style');
    if (!isset($later[$handle]) || is_admin() || !wp_style_is($later[$handle], 'enqueued')) return $tag;
    $s = wp_styles()->registered;
    if (!isset($s[$handle], $s[$later[$handle]])) return $tag;
    $file = function ($h) use ($s) { return strtok((string) $s[$h]->src, '?'); };
    return $file($handle) !== '' && $file($handle) === $file($later[$handle]) ? '' : $tag;
}, 10, 2);

/* ------------------------------------------------ 5. Instrument Sans */

function af_speed_font_url($italic = false) {
    return get_stylesheet_directory_uri() . '/assets/fonts/instrument-sans-latin' . ($italic ? '-italic' : '') . '.woff2';
}

/** Whether a stylesheet address asks Google for Instrument Sans and no other font. */
function af_speed_only_instrument($src) {
    $src = rawurldecode((string) $src);
    return strpos($src, 'fonts.googleapis.com') !== false && substr_count($src, 'family=') === 1
        && strpos($src, '|') === false && (bool) preg_match('~family=Instrument[+ ]Sans(?=[:&]|$)~', $src);
}

// The parent theme's 'postero-fonts' and Elementor's 'elementor-gf-instrumentsans'.
// Elementor's may be a copy it keeps on this site, so that one goes by its name.
add_filter('style_loader_tag', function ($tag, $handle, $href = '') {
    if (is_admin()) return $tag;
    return $handle === 'elementor-gf-instrumentsans' || af_speed_only_instrument($href) ? '' : $tag;
}, 10, 3);

add_action('wp_head', function () {
    echo '<link rel="preload" href="' . esc_url(af_speed_font_url()) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 2);

function af_speed_font_css($url, $italic) {
    $css = '';
    foreach (array('normal' => $url, 'italic' => $italic) as $style => $u) {
        $css .= "@font-face{font-family:'Instrument Sans';font-style:$style;font-weight:400 700;font-display:swap;"
            . "src:url($u) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,"
            . "U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}";
    }
    return $css;
}
add_action('wp_head', function () {
    echo '<style id="af-font" data-no-optimize="1">' . af_speed_font_css(esc_url(af_speed_font_url()), esc_url(af_speed_font_url(true))) . '</style>' . "\n";
}, 3);
