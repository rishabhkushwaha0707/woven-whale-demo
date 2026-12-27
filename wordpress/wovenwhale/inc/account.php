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
	return array( 'dashboard' => 'Overview', 'orders' => 'Orders', 'edit-address' => 'Address', 'edit-account' => 'Your details', 'customer-logout' => 'Sign out' );
}, 99 );
add_filter( 'woocommerce_login_redirect', 'ww_after_login', 99 );
add_filter( 'woocommerce_registration_redirect', 'ww_after_login', 99 );
function ww_after_login( $to ) { return 'checkout' === ( $_POST['ww_back'] ?? '' ) ? wc_get_checkout_url() : wc_get_page_permalink( 'myaccount' ); } // phpcs:ignore
add_action( 'woocommerce_register_form', function () { echo '<p class="ag">We email you a link to set your password.</p>'; } );
add_filter( 'show_admin_bar', fn( $s ) => current_user_can( 'edit_posts' ) ? $s : false );

function ww_status( $o ) {
	$n = wc_get_order_status_name( $o->get_status() );
	return array( 'pending' => 'Payment not finished', 'processing' => 'Being packed', 'on-hold' => 'Waiting for payment', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded', 'failed' => 'Payment failed' )[ $o->get_status() ] ?? $n;
}
function ww_order_card( $o ) {
	$im = ''; $names = array();
	foreach ( $o->get_items() as $it ) { $p = $it->get_product(); if ( $p && count( $names ) < 4 ) $im .= $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); $names[] = $it->get_name(); }
	return '<a class="tl awo" href="' . esc_url( $o->get_view_order_url() ) . '"><span class="kth">' . $im . '</span><span><b>' . esc_html( ww_status( $o ) ) . '</b><small>' . esc_html( $names[0] ?? '' ) . ( count( $names ) > 1 ? ' and ' . ( count( $names ) - 1 ) . ' more' : '' ) . '</small><small>Order ' . esc_html( $o->get_order_number() ) . ', ' . esc_html( wc_format_datetime( $o->get_date_created(), 'j M Y' ) ) . ', ' . ww_rs( $o->get_total() ) . '</small></span>' . ww_icon( 'M9 5l7 7-7 7' ) . '</a>';
}
