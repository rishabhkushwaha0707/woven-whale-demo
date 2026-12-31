<?php
/** Fastrr checkout (Shiprocket). The bag and Buy now open Fastrr. Our own checkout page stays as the spare, for when Fastrr is off, down or the visitor is outside India. */
defined( 'ABSPATH' ) || exit;
function ww_fastrr() {
	static $r = null; if ( null !== $r ) return $r;
	$o = (array) get_option( 'fastrr_checkout_option_name', array() );
	return $r = (bool) ww_v( 'rules', 'money', 'fastrr' ) && function_exists( 'load_cart_data' ) && ! empty( $o['integration_id'] ) && 'no' !== ( $o['fastrr_enable_in_prod_mode'] ?? '' );
}
/** Prices in the bag are the Fastrr ones, except on our own checkout page. */
function ww_fr_bag() { return ww_fastrr() && ! is_checkout(); }
add_action( 'wp', function () {
	/* Fastrr's script for its own product button. That button is not in this design, and without it the script stops with an error. */
	remove_action( 'wp_footer', 'load_product_page_script', 10 );
	if ( ! ww_fastrr() ) return;
	add_action( 'wp_footer', function () { $o = (array) get_option( 'fastrr_checkout_option_name', array() ); echo '<input type="hidden" id="fastrr-ga-measurement-id" value="' . esc_attr( $o['fastrr_checkout_ga_measurement_id'] ?? '' ) . '">'; }, 1 );
} );
/** One line in the form Fastrr's own code uses. */
function ww_fr_line( $p, $q, $var = array(), $data = array() ) {
	$x = new stdClass(); if ( ! empty( $_COOKIE['WIGZO_LEARNER_ID'] ) ) $x->order_cookie = sanitize_text_field( wp_unslash( $_COOKIE['WIGZO_LEARNER_ID'] ) ); // links the order to the Engage 360 visitor
	foreach ( (array) $var as $k => $v ) $x->$k = $v;
	$par = $p->get_parent_id() ?: $p->get_id(); $c = wp_get_post_terms( $par, 'product_cat', array( 'fields' => 'ids' ) );
	return array( 'getId' => $par, 'sku' => $p->get_sku(), 'img' => (string) wp_get_attachment_image_url( $p->get_image_id(), 'full' ), 'get_title' => $p->get_name() . ( ( $sd = ww_ship_day( $p->get_id() ) ) ? ' (dispatch ' . ww_day( $sd, 'j M' ) . ')' : '' ), 'quantity' => $q, 'variation_id' => $p->is_type( 'variation' ) ? $p->get_id() : 0, 'original_price' => $p->get_regular_price(), 'price' => $p->get_price() ?: null, 'category' => is_array( $c ) ? implode( ',', $c ) : '', 'custom_attributes' => $x );
}
/** The same coupon, as it is written in Fastrr. */
function ww_fr_code( $c ) { $c = strtoupper( trim( $c ) ); foreach ( explode( ',', ww_v( 'rules', 'money', 'frc' ) ) as $x ) { $x = array_map( 'trim', explode( '=', $x, 2 ) ); if ( isset( $x[1] ) && '' !== $x[1] && strtoupper( $x[0] ) === $c ) return $x[1]; } return $c; }
add_action( 'wc_ajax_ww_fr', function () {
	$one = absint( $_POST['only'] ?? 0 ); $i = array(); $bad = array(); $code = ''; // phpcs:ignore
	if ( ! ww_fastrr() ) wp_send_json( array( 'own' => 1 ) );
	if ( $one ) { $p = wc_get_product( $one ); if ( $p && $p->is_purchasable() && $p->is_in_stock() && ! $p->is_type( 'variable' ) ) $i[] = ww_fr_line( $p, 1, $p->is_type( 'variation' ) ? $p->get_variation_attributes() : array() ); else $bad[] = $p ? $p->get_name() : 'This product'; }
	else {
		foreach ( WC()->cart->get_cart() as $k => $it ) { $p = $it['data']; if ( ! $p->is_in_stock() || ! $p->has_enough_stock( $it['quantity'] ) ) $bad[] = $p->get_name(); else $i[ $k ] = ww_fr_line( $p, $it['quantity'], $it['variation'] ); }
		$code = ww_fr_code( (string) ( WC()->cart->get_applied_coupons()[0] ?? '' ) );
	}
	if ( $bad ) wp_send_json( array( 'msg' => $bad[0] . ' has just sold out in that size or number.' ) );
	wp_send_json( array( 'items' => $i, 'code' => $code ) );
} );
/** The two totals, so the bag shows what Fastrr will charge. */
function ww_fr_pay( $s ) {
	$left = $s['now'] - $s['cp']; $off = ww_online_off( $left ); $ship = $s['ship'];
	return '<section class="tl"><h3>What you pay</h3><div class="pay frp"><div><b>Pay online</b><strong>' . ww_rs( $left - $off + $ship ) . '</strong>' . ( $off > 0 ? '<span>' . ww_rs( $off ) . ' off, included</span>' : '' ) . '</div><div><b>Cash on delivery</b><strong>' . ww_rs( $left + WW_COD_FEE + $ship ) . '</strong><small>' . ( WW_COD_FEE > 0 ? ww_rs( WW_COD_FEE ) . ' fee, included' : 'No extra fee' ) . '</small></div></div><p class="soft frn">You choose on the next step.</p></section>';
}
