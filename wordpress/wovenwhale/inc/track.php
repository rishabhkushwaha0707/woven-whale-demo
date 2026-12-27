<?php
/** Shop events for GA4 and Google Ads. Each event is sent once. Purchases come from Fastrr, or from Site Kit on our own checkout. Meta and Engage 360 listen by themselves. */
defined( 'ABSPATH' ) || exit;
function ww_ga_item( $p, $q = 1 ) {
	$id = $p->get_parent_id() ?: $p->get_id(); $t = get_the_terms( $id, 'product_cat' );
	$i = array( 'item_id' => (string) $id, 'item_name' => html_entity_decode( get_the_title( $id ) ), 'price' => (float) wc_get_price_to_display( $p ), 'quantity' => (int) $q );
	if ( $t && ! is_wp_error( $t ) ) $i['item_category'] = html_entity_decode( $t[0]->name ); if ( $p->is_type( 'variation' ) ) $i['item_variant'] = ww_var_label( $p );
	return $i;
}
/* What was just added travels back with WooCommerce's own answer. */
add_action( 'woocommerce_add_to_cart', function ( $k, $pid, $q, $vid ) { if ( ! wp_doing_ajax() && ! defined( 'WC_DOING_AJAX' ) ) return; $p = wc_get_product( $vid ?: $pid ); if ( $p ) $GLOBALS['ww_added'] = ww_ga_item( $p, $q ) + array( 'vid' => $vid ?: $pid ); }, 20, 4 );
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) { if ( ! empty( $GLOBALS['ww_added'] ) ) $f['ww-added'] = wp_json_encode( $GLOBALS['ww_added'] ); return $f; } );
add_action( 'wp_footer', function () {
	$d = array( 'cur' => get_woocommerce_currency() );
	if ( is_product() && ( $p = wc_get_product( get_queried_object_id() ) ) ) $d['item'] = ww_ga_item( $p );
	elseif ( ww_is_list() ) $d['list'] = is_shop() ? 'Shop' : ( is_search() ? 'Search' : ( is_tax() ? single_term_title( '', false ) : get_the_title( get_queried_object_id() ) ) );
	echo '<script type="application/json" id="ww-ga">' . wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>'; // phpcs:ignore
}, 5 );
