<?php
/** Sizes that are sold before they are in the warehouse. Each size can carry the day it is sent; the shopper sees it before paying, and the order keeps it. After that day it switches off by itself. */
defined( 'ABSPATH' ) || exit;
const WW_SHIP_META = 'Dispatch date';

/** The day (Y-m-d) this size is sent, or '' when it is sent as usual. */
function ww_ship_day( $id ) { $d = (string) get_post_meta( (int) $id, '_ww_ship', true ); return preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) && $d >= current_time( 'Y-m-d' ) ? $d : ''; }
/** Wed, 6 January */
function ww_day( $d, $f = 'D, j F' ) { return $d ? gmdate( $f, strtotime( "$d 12:00:00 UTC" ) ) : ''; }
/** The sentence for one size. */
function ww_soon( $d, $k = 'soon' ) { return $d ? ww_tok( str_replace( '{date}', ww_day( $d ), (string) ww_v( 'product', 'words', $k ) ) ) : ''; }
/** The latest day among the pieces in the bag. */
function ww_bag_day() { $m = ''; if ( WC()->cart ) foreach ( WC()->cart->get_cart() as $it ) $m = max( $m, ww_ship_day( $it['variation_id'] ?: $it['product_id'] ) ); return $m; }
/** The latest day promised in an order. */
function ww_order_day( $o ) { $m = ''; foreach ( $o->get_items() as $it ) $m = max( $m, (string) $it->get_meta( '_ww_ship', true ) ); return $m; }
/** "In 1 to 2 working days", or the promised day. */
function ww_order_when( $o ) { $d = ww_order_day( $o ); return $d ? 'On ' . ww_day( $d ) : 'In 1 to 2 working days'; }

/** Every order line keeps the day, however the order came in: Fastrr, our own checkout or by hand. */
function ww_ship_mark( $it, $id ) {
	$d = ww_ship_day( $id );
	if ( $d ) { $it->update_meta_data( WW_SHIP_META, ww_day( $d, 'D, j F Y' ) ); $it->update_meta_data( '_ww_ship', $d ); } else { $it->delete_meta_data( WW_SHIP_META ); $it->delete_meta_data( '_ww_ship' ); }
	return $d;
}
add_action( 'woocommerce_new_order_item', function ( $iid, $it ) {
	if ( ! $it instanceof WC_Order_Item_Product || $it->get_meta( '_ww_ship', true ) ) return;
	if ( ww_ship_day( $it->get_variation_id() ?: $it->get_product_id() ) && ww_ship_mark( $it, $it->get_variation_id() ?: $it->get_product_id() ) ) $it->save_meta_data();
}, 10, 2 );
add_filter( 'woocommerce_hidden_order_itemmeta', fn( $a ) => array_merge( (array) $a, array( '_ww_ship' ) ) );

/** The orders list shows it, so nobody looks for the parcel too early. */
foreach ( array( 'woocommerce_shop_order_list_table_custom_column', 'manage_shop_order_posts_custom_column' ) as $ww_h ) add_action( $ww_h, function ( $c, $o ) {
	if ( 'order_number' !== $c ) return; $o = $o instanceof WC_Order ? $o : wc_get_order( $o ); if ( ! $o || ! $o->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) return;
	if ( $d = ww_order_day( $o ) ) echo '<br><mark style="background:#fdf0cf;padding:2px 6px;border-radius:4px">Restock, dispatch ' . esc_html( ww_day( $d, 'j M' ) ) . '</mark>';
}, 20, 2 );

/* ---------- one box on every size in the product's Variations tab ---------- */
add_action( 'woocommerce_variation_options_inventory', function ( $n, $data, $v ) {
	echo '<p class="form-row form-row-full"><label>Being restocked: dispatch date</label><input type="date" name="ww_ship[' . (int) $n . ']" value="' . esc_attr( get_post_meta( $v->ID, '_ww_ship', true ) ) . '" style="width:180px"> <span class="description">Shoppers see this day before they pay. Set the stock to the pieces you will really get. Empty: dispatched as usual.</span></p>';
}, 10, 3 );
add_action( 'woocommerce_save_product_variation', function ( $id, $n ) {
	if ( ! isset( $_POST['ww_ship'][ $n ] ) || ! current_user_can( 'edit_post', $id ) ) return; // phpcs:ignore
	$d = sanitize_text_field( wp_unslash( $_POST['ww_ship'][ $n ] ) ); ww_ship_set( $id, $d ); // phpcs:ignore
}, 10, 2 );
function ww_ship_set( $id, $d ) {
	$d = preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) ? $d : ''; if ( $d === (string) get_post_meta( $id, '_ww_ship', true ) ) return;
	if ( $d ) update_post_meta( $id, '_ww_ship', $d ); else delete_post_meta( $id, '_ww_ship' );
	if ( $d && ! wp_next_scheduled( 'ww_ship_over', array( $d ) ) ) wp_schedule_single_event( (int) get_gmt_from_date( gmdate( 'Y-m-d', strtotime( "$d +1 day" ) ) . ' 00:02:00', 'U' ), 'ww_ship_over', array( $d ) );
	ww_ship_fresh();
}
/** Saved pages and lists are made new, on a change and on the day after. */
function ww_ship_fresh() { WC_Cache_Helper::get_transient_version( 'product', true ); do_action( 'litespeed_purge_all' ); }
add_action( 'ww_ship_over', 'ww_ship_fresh' );
