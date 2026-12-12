<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Correct the wording of the "Shipping Throughout the USA" pop-up (the one that
 * opens from the homepage feature boxes on phones). It lives in an Elementor
 * HTML widget, so it is in the database, not the theme. It said:
 *
 *   "Enjoy fast, safe, and reliable delivery with guaranteed on-time service."
 *   "Shipping Available In: New Jersey, Pennsylvania, Philadelphia"
 *   "We Deliver Across the USA, Including: Delaware, Pennsylvania, Maryland, ..."
 *
 * which promises on-time delivery, lists a city as a state, and contradicts
 * "delivered anywhere in the USA". Owner approved the fix, 12 Dec 2026. The
 * paragraph and both lists become the site's standard shipping sentence
 * (af_shipping_copy()['blurb']), the same words as the desktop box.
 *
 * Writes with $wpdb->update (not wp_update_post, which runs kses under WP-CLI
 * and strips builder markup; see tools/restore-shipping-copy.php). Each post
 * changed keeps a one-time backup of its original Elementor data in the meta
 * key _af_popup_backup_20261212, so the change can be undone by hand.
 *
 * Define AF_POPUP_DRY as true before including this file to preview only.
 * Idempotent: a second run reports 0 changed.
 *
 * Run: wp eval-file tools/fix-shipping-popup.php --allow-root
 */
if (!defined('ABSPATH')) { fwrite(STDERR, "Run via wp eval-file\n"); exit(1); }
global $wpdb;

$dry   = defined('AF_POPUP_DRY') && AF_POPUP_DRY;
$blurb = function_exists('af_shipping_copy') && !empty(af_shipping_copy()['blurb'])
       ? af_shipping_copy()['blurb']
       : 'Delivered anywhere in the USA — shipping cost is shown at checkout before you pay.';
$new   = '<p>' . esc_html($blurb) . '</p>';
$rx    = '~<p>\s*Enjoy fast, safe,? and reliable delivery with guaranteed on-time service\.?\s*</p>.*?We Deliver Across the USA, Including:.*?</ul>~su';

if (!function_exists('af_popup_walk')) {
function af_popup_walk(&$node, $rx, $new, &$hits) {
    if (is_array($node)) {
        foreach ($node as &$v) af_popup_walk($v, $rx, $new, $hits);
        unset($v);
    } elseif (is_string($node) && strpos($node, 'guaranteed on-time') !== false) {
        $out = preg_replace($rx, $new, $node, -1, $n);
        if ($n && $out !== null) { $node = $out; $hits += $n; }
    }
}
}

$rows = $wpdb->get_results(
    "SELECT pm.meta_id, pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm
       JOIN {$wpdb->posts} p ON p.ID = pm.post_id
      WHERE pm.meta_key = '_elementor_data' AND p.post_type <> 'revision'
        AND pm.meta_value LIKE '%guaranteed on-time%'");
echo ($dry ? '[preview] ' : '') . 'Elementor designs with the old pop-up wording: ' . count($rows) . "\n";

$changed = 0;
foreach ($rows as $row) {
    $data = json_decode($row->meta_value, true);
    if (!is_array($data)) { echo "  #{$row->post_id}: Elementor data is not valid JSON, left alone\n"; continue; }
    $hits = 0;
    af_popup_walk($data, $rx, $new, $hits);
    if (!$hits) { echo "  #{$row->post_id} " . get_the_title($row->post_id) . ": wording found but not in the expected shape, left alone\n"; continue; }
    echo "  #{$row->post_id} " . get_the_title($row->post_id) . ": $hits pop-up(s) " . ($dry ? 'would be' : '') . " corrected\n";
    if ($dry) continue;
    if (!metadata_exists('post', $row->post_id, '_af_popup_backup_20261212')) {
        add_post_meta($row->post_id, '_af_popup_backup_20261212', wp_slash($row->meta_value), true);
    }
    $wpdb->update($wpdb->postmeta, array('meta_value' => wp_json_encode($data)), array('meta_id' => $row->meta_id));
    delete_post_meta($row->post_id, '_elementor_element_cache');
    delete_post_meta($row->post_id, '_elementor_css');
    clean_post_cache($row->post_id);
    $changed++;
}

if ($changed) {
    if (class_exists('\Elementor\Plugin')) { try { \Elementor\Plugin::$instance->files_manager->clear_cache(); } catch (\Throwable $e) {} }
    do_action('litespeed_purge_all');
    echo "Elementor CSS and page cache cleared\n";
}
$left = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
      WHERE pm.meta_key = '_elementor_data' AND p.post_type <> 'revision' AND pm.meta_value LIKE '%guaranteed on-time%'");
echo ($dry ? '[preview] ' : '') . "changed: $changed | designs still saying 'guaranteed on-time': $left\n";
