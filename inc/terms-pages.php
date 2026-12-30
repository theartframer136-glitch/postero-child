<?php
/**
 * One terms page (audit report of 29 Dec 2026, "Overlapping policy pages").
 *
 * Terms & Conditions, Terms of Service and Terms of Use said overlapping
 * things. The footer already sends both of the others' names to Terms &
 * Conditions, so nothing linked to those two pages, yet Google had them, and
 * they gave a personal address (the WordPress admin's) as the contact.
 *
 *   - /terms-of-service/ and /terms-of-use/ go to /terms-conditions/ (301) and
 *     leave the sitemap. The pages stay in wp-admin.
 *   - What only they said is added to Terms & Conditions, in their own words.
 *   - "This is a starter template. Please have it reviewed by a legal
 *     professional" stood at the foot of the public page. It is not shown now.
 *     THE REVIEW ITSELF IS STILL TO BE DONE by the owner.
 *
 * Returns & Exchanges and Refund Policy stay two pages: one says how to send
 * something back, the other when the money arrives, and each links the other.
 *
 * The stored pages are not changed; removing this file undoes all of it.
 */
if (!defined('ABSPATH')) exit;

function af_terms_merged_pages() { return array('terms-of-service', 'terms-of-use'); }

add_action('template_redirect', function () {
    if (is_page(af_terms_merged_pages()) && !is_preview()) {
        wp_safe_redirect(home_url('/terms-conditions/'), 301, 'The Art Framer');
        exit;
    }
}, 1);

add_filter('rank_math/sitemap/entry', function ($url, $type = '', $object = null) {
    return $type === 'post' && is_object($object) && ($object->post_type ?? '') === 'page'
        && in_array($object->post_name ?? '', af_terms_merged_pages(), true) ? false : $url;
}, 20, 3);

/** Terms & Conditions as shown. Sections are added only while the page still has the headings they go between. */
function af_terms_content($html) {
    $html = preg_replace('~<p\b[^>]*>\s*(?:<em>)?\s*This is a starter template\..*?</p>~s', '', $html) ?? $html;
    if (!preg_match('~<h2\b[^>]*>\s*10\. Changes to These Terms~', $html, $m, PREG_OFFSET_CAPTURE)
        || !preg_match('~<h2\b[^>]*>\s*11\. Contact~', $html) || strpos($html, 'Using This Website') !== false) return $html;
    $add = '<h2>10. Digital Downloads</h2><p>Download links are personal, limited in number and time, and covered by the '
        . '<a href="/digital-download-license/">Digital Download License</a>. No refunds once a file has been downloaded, except where the file is faulty.</p>'
        . '<h2>11. Using This Website</h2><p>You may browse, search, preview art on your wall, and share links for personal, non-commercial use. '
        . 'You agree not to scrape the catalogue, probe or disrupt the service, or misuse other customers’ content. '
        . 'Watermarked or preview images may not be reproduced, printed or resold.</p>'
        . '<h2>12. Reviews &amp; Uploads</h2><p>Content you submit (reviews, photos, wall previews) must be yours to share. '
        . 'You grant us a licence to display it on this site; we may remove content that is unlawful or abusive.</p>';
    $at   = $m[0][1];
    $tail = preg_replace(array('~(<h2\b[^>]*>\s*)10\.~', '~(<h2\b[^>]*>\s*)11\.~'), array('${1}13.', '${1}14.'), substr($html, $at));
    $head = preg_replace('~(Last updated:\s*(?:</?\w+>\s*)*)\d{1,2} \w+ \d{4}~', '${1}30 December 2026', substr($html, 0, $at));
    return $head . $add . $tail;
}

add_filter('the_content', function ($html) {
    return is_string($html) && is_page('terms-conditions') ? af_terms_content($html) : $html;
}, 99);
