<?php
/**
 * Header Footer Code Manager -> theme code.
 *
 * The plugin held one active snippet on the live site (read 3 Oct 2026):
 * #1 "Google Analytics", the GA4 tag G-F3PB80TT6Y, in the head of every page
 * on every device. Printed exactly as the plugin printed it (its comment
 * markers, the snippet as stored with Windows line endings, in wp_head, not
 * in feeds). Since 30 Dec 2026 it waits until the visitor allows Analytics:
 * see af_tracking_waits() in inc/cookie-consent.php.
 *
 * Only while the plugin is off.
 */
if (!defined('ABSPATH')) exit;
if (class_exists('NNR_HFCM')) return;

// inc/analytics.php sends the shop's ecommerce events to this same tag when
// no ID is saved in its own setting, so page views are not counted twice.
define('AF_HFCM_GA4_ID', 'G-F3PB80TT6Y');

add_action('wp_head', function () {
    if (is_feed()) return;
    // The tag is added by script rather than as a static <script src>, so the
    // automated visitors af_bot_signal_js() describes (87% of GA4's "users" on
    // 16 Oct) never load it. gtag() always exists, so the ecommerce events
    // inc/analytics.php reports can be called either way; for a bot they go
    // nowhere.
    $bot = function_exists('af_bot_signal_js') ? af_bot_signal_js()
         : 'navigator.webdriver||(screen.width==800&&screen.height==600)||(screen.width==1280&&screen.height==1200)';
    // Google Consent Mode v2: Analytics allowed but Marketing not means no ad
    // cookies, and a later change of mind is passed on.
    $waits = function_exists('af_tracking_waits') && af_tracking_waits();
    $mode = $waits ? "var afm=function(c){var a=c.marketing?'granted':'denied';return{analytics_storage:c.analytics?'granted':'denied',ad_storage:a,ad_user_data:a,ad_personalization:a}};"
        . "gtag('consent','default',afm(afc));document.addEventListener('af-consent',function(e){gtag('consent','update',afm(e.detail))});" : '';
    $js = 'window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){dataLayer.push(arguments);};' . $mode
        . 'if(!(' . $bot . ')){var afg=document.createElement("script");afg.async=true;afg.src="https://www.googletagmanager.com/gtag/js?id=G-F3PB80TT6Y";document.head.appendChild(afg);'
        . "gtag('js',new Date());gtag('config','G-F3PB80TT6Y');}";
    echo "<!-- HFCM by 99 Robots - Snippet # 1: Google Analytics -->\n"
        . '<!-- Google tag (gtag.js) -->' . "\n"
        . '<script>' . ($waits ? af_when_allowed('analytics', $js) : $js) . '</script>'
        . "\n<!-- /end HFCM by 99 Robots -->\n";
});
