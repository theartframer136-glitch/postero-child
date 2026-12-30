<?php
/**
 * Room photos that show a different painting from the one on sale.
 *
 * The audit report of 29 Dec 2026 called three pairs of products duplicates and
 * advised merging them. Their pictures say otherwise: all six are different
 * paintings. Two of them carried another product's room photos, added in
 * August, so a buyer could expect the wrong picture. The main photo of every
 * product with a second photo was then compared with it (30 Dec, 385
 * products): only these two did not match.
 *
 * The photos are left out where the shop shows them. The products and the
 * media library are not changed; removing a line here brings its photos back.
 * To give a product new room photos, add them to it in wp-admin as usual.
 */
if (!defined('ABSPATH')) exit;

/** product id => the photos to leave out */
function af_wrong_photos() {
    return array(
        15546 => array(33030, 33031, 33032, 33033, 33034),  // RK-010041-5030 Krishna's face; photos of RK-010033-3050
        7811  => array(33070, 33071, 33072, 33073, 33074),  // RK-010003-3040 Radha and Krishna, faces; photos of RK-010027-5030
        15135 => array(15133),                                // RK-010027-5030: the painting hangs sideways
    );
}

add_filter('woocommerce_product_get_gallery_image_ids', function ($ids, $product = null) {
    $wrong = is_object($product) ? (af_wrong_photos()[$product->get_id()] ?? array()) : array();
    if (!$wrong || !is_array($ids)) return $ids;
    $keep = array_values(array_diff(array_map('intval', $ids), $wrong));
    // With no second photo the main one is shown again, as on the shop's other
    // one-photo products: the cards need a picture for the hover.
    return $keep || !$ids ? $keep : array_filter(array((int) $product->get_image_id()));
}, 20, 2);
