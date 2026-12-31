<?php
/** Account: one sign-in page, orders, addresses, wishlist. */
defined( 'ABSPATH' ) || exit;

/* Old membership pages lead to the one account page. */
add_action( 'template_redirect', function () {
	$a = (int) wc_get_page_id( 'myaccount' ); if ( $a < 1 ) return;
	$old = array( 'login', 'register', 'user', 'members', 'password-reset', 'my-account' );
	$p = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); $first = explode( '/', $p )[0]; // phpcs:ignore
	if ( in_array( $first, $old, true ) && get_post_field( 'post_name', $a ) !== $first && ! is_page( $a ) ) { wp_safe_redirect( get_permalink( $a ) ); exit; }
}, 1 );
add_filter( 'woocommerce_account_menu_items', function () {
	return array( 'dashboard' => 'Overview', 'orders' => 'Orders', 'edit-address' => 'Address', 'edit-account' => 'Profile', 'customer-logout' => 'Sign out' );
}, 99 );
add_filter( 'woocommerce_login_redirect', 'ww_after_login', 99 );
add_filter( 'woocommerce_registration_redirect', 'ww_after_login', 99 );
function ww_after_login( $to ) { return 'checkout' === ( $_POST['ww_back'] ?? '' ) ? wc_get_checkout_url() : wc_get_page_permalink( 'myaccount' ); } // phpcs:ignore
add_action( 'woocommerce_register_form', function () { echo '<p class="ag">We email you a link to set your password.</p>'; } );
add_filter( 'show_admin_bar', fn( $s ) => current_user_can( 'edit_posts' ) ? $s : false );

function ww_status( $o ) {
	$n = wc_get_order_status_name( $o->get_status() );
	return array( 'pending' => 'Payment not finished', 'processing' => 'Being packed', 'on-hold' => 'Waiting for payment', 'completed' => 'del' === ww_v( 'rules', 'after', 'comp' ) ? 'Delivered' : 'On the way', 'shipped' => 'On the way', 'received' => 'Delivered', 'rto' => 'Came back to us', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded', 'failed' => 'Payment failed' )[ $o->get_status() ] ?? $n;
}
function ww_order_card( $o ) {
	$im = ''; $names = array();
	foreach ( $o->get_items() as $it ) { $p = $it->get_product(); if ( $p && count( $names ) < 4 ) $im .= $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); $names[] = $it->get_product_id() ? html_entity_decode( get_the_title( $it->get_product_id() ) ) : $it->get_name(); }
	return '<a class="tl awo" href="' . esc_url( $o->get_view_order_url() ) . '"><span class="kth">' . $im . '</span><span><b>' . esc_html( ww_status( $o ) ) . '</b><small>' . esc_html( $names[0] ?? '' ) . ( count( $names ) > 1 ? ' and ' . ( count( $names ) - 1 ) . ' more' : '' ) . '</small><small>Order ' . esc_html( $o->get_order_number() ) . ', ' . esc_html( wc_format_datetime( $o->get_date_created(), 'j M Y' ) ) . ', ' . ww_rs( $o->get_total() ) . '</small></span>' . ww_icon( 'M9 5l7 7-7 7' ) . '</a>';
}

/** Payment name in plain words, instead of the long gateway title. */
function ww_pay_name( $id, $t = '' ) { return 'cod' === $id ? 'Cash on delivery' : ( preg_match( '/razorpay|ww_test/', $id ) ? 'UPI, card or net banking' : wp_strip_all_tags( $t ) ); }
/** Items and the bill. */
function ww_order_lines( $o ) {
	echo '<section class="tl ty4"><h2>Your order</h2>';
	foreach ( $o->get_items() as $it ) {
		$p = $it->get_product(); $m = array(); $par = $it->get_product_id() ? get_the_title( $it->get_product_id() ) : '';
		if ( $p && $p->is_type( 'variation' ) ) foreach ( $p->get_attributes() as $k => $v ) if ( $v ) $m[] = false !== stripos( $k, 'colo' ) ? ucwords( str_replace( '-', ' ', $v ) ) : 'Size ' . ww_size( $v );
		$m[] = 'quantity ' . $it->get_quantity(); if ( $sd = $it->get_meta( '_ww_ship', true ) ) $m[] = 'dispatch on ' . ww_day( $sd );
		printf( '<div class="kit">%s<span><b>%s</b><small>%s</small></span><span>%s</span></div>', $p ? $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : '<i></i>', esc_html( html_entity_decode( $par ?: $it->get_name() ) ), esc_html( ucfirst( implode( ', ', array_filter( $m ) ) ) ), ww_rs( $it->get_subtotal() + $it->get_subtotal_tax() ) );
	}
	$r = fn( $l, $v, $c = '' ) => printf( '<p class="t%s"><span>%s</span><span%s>%s</span></p>', 'big' === $c ? ' big' : '', esc_html( $l ), 'gd' === $c ? ' class="gd"' : '', esc_html( html_entity_decode( $v ) ) );
	$d = (float) $o->get_discount_total() + (float) $o->get_discount_tax(); $s = (float) $o->get_shipping_total() + (float) $o->get_shipping_tax();
	$r( 'Items', ww_rs( $o->get_subtotal() ) );
	if ( $d > 0 ) $r( 'Coupon ' . strtoupper( implode( ', ', $o->get_coupon_codes() ) ), '−' . ww_rs( $d ), 'gd' );
	foreach ( $o->get_fees() as $f ) { $v = (float) $f->get_total() + (float) $f->get_total_tax(); $r( wp_strip_all_tags( $f->get_name() ), ( $v < 0 ? '−' : '' ) . ww_rs( abs( $v ) ), $v < 0 ? 'gd' : '' ); }
	$r( 'Delivery', $s > 0 ? ww_rs( $s ) : 'Free', $s > 0 ? '' : 'gd' );
	$x = (float) $o->get_total_refunded(); $r( 'Total', ww_rs( $o->get_total() ), 'big' ); if ( $x > 0 ) $r( 'Refunded', ww_rs( $x ) );
	$r( 'Payment', ww_pay_name( $o->get_payment_method(), $o->get_payment_method_title() ) );
	echo '</section>';
}
/** One address. The billing one is shown only when it is different. */
function ww_order_address( $o ) {
	$one = function ( $o, $t ) { $g = fn( $k ) => trim( (string) $o->{"get_{$t}_$k"}() ); $st = WC()->countries->get_states( 'IN' )[ $g( 'state' ) ] ?? $g( 'state' ); return array( trim( $g( 'first_name' ) . ' ' . $g( 'last_name' ) ), implode( ', ', array_filter( array( $g( 'address_1' ), $g( 'address_2' ), $g( 'city' ), $st ) ) ) . ' ' . $g( 'postcode' ), $g( 'phone' ) ); };
	$b = $one( $o, 'billing' ); $s = $o->has_shipping_address() ? $one( $o, 'shipping' ) : $b; $ph = $s[2] ?: $b[2];
	echo '<section class="tl ty5"><h2>Delivery address</h2><div>' . ww_icon( 'M12 21s7-6.300 7-11.500a7 7 0 1 0-14 0C5 14.700 12 21 12 21zM12 12a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z' ) . '<p><b>' . esc_html( $s[0] ) . '</b><span>' . esc_html( $s[1] ) . '</span><span>+91 ' . esc_html( substr( preg_replace( '/\D/', '', $ph ), -10 ) ) . '</span></p></div>';
	if ( array_slice( $b, 0, 2 ) !== array_slice( $s, 0, 2 ) ) echo '<div class="ty6"><p><b>Bill to</b><span>' . esc_html( $b[0] . ', ' . $b[1] ) . '</span></p></div>';
	echo '</section>';
}
add_action( 'init', function () { remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 ); } );
