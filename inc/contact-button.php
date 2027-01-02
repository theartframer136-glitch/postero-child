<?php
/**
 * One floating contact button (audit report of 29 Dec 2026, "Six floating
 * widgets at once": they covered pictures, prices and Add to cart on phones).
 *
 *   - WhatsApp is the one that stays, on every screen. Phones had no WhatsApp
 *     button at all, only the chat.
 *   - The chat assistant's button is not printed. Its answers, its log in
 *     wp-admin and its code (inc/chatbot.php) are untouched.
 *   - The floating wishlist heart goes: the header and the phones' bottom bar
 *     both have one. So does the truck, whose page, Track Your Order, had no
 *     other link in the header or footer: the footer's Customer Service list
 *     has it now.
 *   - The footer's "Live Chat" opened the contact page; it opens WhatsApp.
 *
 * TO BRING THE CHAT BACK in place of WhatsApp: define('AF_CONTACT_BUTTON',
 * 'chat'); in wp-config.php, and clear the page cache.
 */
if (!defined('ABSPATH')) exit;

/** 'whatsapp' or 'chat'. */
function af_contact_button() {
    return defined('AF_CONTACT_BUTTON') && AF_CONTACT_BUTTON === 'chat' ? 'chat' : 'whatsapp';
}

add_action('wp_footer', function () {
    if (is_admin() || af_contact_button() !== 'whatsapp') return;
    ?>
    <style id="af-contact-button">
    /* assets/af/mobile-responsive.css hides the panel at this width, from when it
       held four buttons. Now it is one, in the corner the chat had. */
    @media (max-width:781px){
      html body .af-quickpanel{display:flex !important;right:auto;left:10px;bottom:calc(76px + env(safe-area-inset-bottom,0px));}
      html body .af-quickpanel .af-qp-top{display:none;}
      html body .af-quickpanel .af-qp-wa{width:46px;height:46px;}
      /* above the product page's own Add to cart bar */
      html body.single-product .af-quickpanel{bottom:calc(166px + env(safe-area-inset-bottom,0px));}
      /* the cookie notice is answered first */
      html.af-ck-open body .af-quickpanel{visibility:hidden;}
    }
    /* The button's layer is above the whole header, so it lay over the last links
       of the open phone menu. It is back when the menu closes. */
    html body:has(.hfe-flyout-show) .af-quickpanel{visibility:hidden;}
    </style>
    <?php
}, 21);

/** The footer's Customer Service list: Track Your Order after Shipping, and Live Chat on WhatsApp. */
function af_contact_footer($html, $whatsapp) {
    $at = strripos($html, '<footer');
    if ($at === false) return $html;
    $foot = substr($html, $at);
    $li   = '~<li\b[^>]*class="elementor-icon-list-item"[^>]*>\s*<a\b[^>]*href="[^"]*';
    // The address also stands in scripts at the foot of the page: only a list link counts.
    if (!preg_match($li . '/track-your-order/"~', $foot)) {
        $new = preg_replace_callback($li . '/shipping-delivery/"[^>]*>.*?</li>~s', function ($m) {
            return $m[0] . str_replace('/shipping-delivery/', '/track-your-order/',
                preg_replace('~(elementor-icon-list-text">)[^<]*~', '$1Track Your Order', $m[0]));
        }, $foot, 1);
        if (is_string($new)) $foot = $new;
    }
    if ($whatsapp !== '') {
        $new = preg_replace('~<a\b[^>]*href="[^"]*/contact/"[^>]*>(\s*<span class="elementor-icon-list-text">)Live Chat(?=</span>)~',
            '<a href="' . $whatsapp . '" target="_blank" rel="noopener">$1Chat on WhatsApp', $foot, 1);
        if (is_string($new)) $foot = $new;
    }
    return substr($html, 0, $at) . $foot;
}

add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_customize_preview()) return;
    ob_start(function ($html) {
        if (!is_string($html) || $html === '') return $html;
        return af_contact_footer($html, af_contact_button() === 'whatsapp' ? 'https://wa.me/16104707280' : '');
    });
}, -95);
