<?php
/**
 * Product card for WooCommerce loops (shortcodes, blocks fallback).
 *
 * @version 9.4.0
 */
defined( 'ABSPATH' ) || exit;

global $product;
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}
echo '<li class="sh-loop-item" style="list-style:none">';
sh_product_card( $product );
echo '</li>';
