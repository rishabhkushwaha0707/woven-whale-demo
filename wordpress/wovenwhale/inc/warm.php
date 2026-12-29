<?php
/** After the saved pages are cleared, the shop opens its main pages itself, one at a time, so that no customer has to wait for the first copy. */
defined( 'ABSPATH' ) || exit;
function ww_warm_urls() {
	$u = array( home_url( '/' ), home_url( '/men/' ), wc_get_page_permalink( 'shop' ) );
	foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => 120, 'orderby' => 'date', 'suppress_filters' => false ) ) as $p ) $u[] = get_permalink( $p );
	foreach ( get_pages() as $p ) if ( ! in_array( $p->post_name, array( 'cart', 'checkout', 'account', 'my-account', 'login', 'logout', 'register', 'wishlist', 'track-order' ), true ) ) $u[] = get_permalink( $p );
	foreach ( (array) get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $c ) { $l = is_object( $c ) ? get_term_link( $c ) : ''; if ( is_string( $l ) ) $u[] = $l; }
	return array_slice( array_values( array_unique( array_filter( $u, fn( $x ) => is_string( $x ) && 0 === strpos( $x, home_url( '/' ) ) && ! str_contains( $x, '?' ) ) ) ), 0, 150 );
}
add_action( 'litespeed_purged_all', function () {
	wp_clear_scheduled_hook( 'ww_warm' ); update_option( 'ww_warm_at', 0, false ); wp_schedule_single_event( time() + 45, 'ww_warm' );
} );
add_action( 'ww_warm', function () {
	if ( get_transient( 'ww_warm_lock' ) ) { wp_schedule_single_event( time() + 60, 'ww_warm' ); return; }
	set_transient( 'ww_warm_lock', 1, 90 ); $u = ww_warm_urls(); $at = (int) get_option( 'ww_warm_at', 0 ); $t = microtime( true );
	for ( ; $at < count( $u ) && microtime( true ) - $t < 20; $at++ ) wp_remote_get( $u[ $at ], array( 'timeout' => 12, 'user-agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Mobile Safari/537.36 WovenWhaleWarm', 'headers' => array( 'Accept' => 'text/html', 'Accept-Encoding' => 'br, gzip' ) ) );
	delete_transient( 'ww_warm_lock' ); update_option( 'ww_warm_at', $at, false );
	if ( $at < count( $u ) ) wp_schedule_single_event( time() + 10, 'ww_warm' );
} );
