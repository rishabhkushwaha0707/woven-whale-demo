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
function ww_warm_start() {
	wp_clear_scheduled_hook( 'ww_warm' ); update_option( 'ww_warm_at', 0, false ); update_option( 'ww_warm_gen', wp_rand(), false ); wp_schedule_single_event( time() + 45, 'ww_warm' );
}
add_action( 'litespeed_purged_all', 'ww_warm_start' ); add_action( 'litespeed_purged_all_lscache', 'ww_warm_start' );
add_action( 'ww_warm', function () {
	if ( get_transient( 'ww_warm_lock' ) ) { wp_schedule_single_event( time() + 60, 'ww_warm' ); return; }
	set_transient( 'ww_warm_lock', 1, 90 ); $u = ww_warm_urls(); $at = (int) get_option( 'ww_warm_at', 0 ); $t = microtime( true ); $g = (string) get_option( 'ww_warm_gen' );
	for ( ; $at < count( $u ) && microtime( true ) - $t < 20; $at++ ) $res = wp_remote_get( $u[ $at ], array( 'timeout' => 12, 'user-agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Mobile Safari/537.36 WovenWhaleWarm', 'headers' => array( 'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8', 'Accept-Encoding' => 'br, gzip' ) ) );
	wp_cache_delete( 'ww_warm_gen', 'options' ); if ( (string) get_option( 'ww_warm_gen' ) !== $g ) $at = 0; // cleared again meanwhile: start over
	delete_transient( 'ww_warm_lock' ); update_option( 'ww_warm_at', $at, false );
	update_option( 'ww_warm_log', array( 't' => time(), 'at' => $at, 'n' => count( $u ), 'last' => isset( $res ) ? ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res ) . ' ' . wp_remote_retrieve_header( $res, 'x-litespeed-cache' ) ) : '' ), false );
	if ( $at < count( $u ) && ! wp_next_scheduled( 'ww_warm' ) ) wp_schedule_single_event( time() + 10, 'ww_warm' );
} );
/* One line on Woven Whale > Start here. */
function ww_warm_card() {
	$l = get_option( 'ww_warm_log' ); $w = wp_next_scheduled( 'ww_warm' );
	echo '<div class="card"><h2>Fast pages</h2><p>After every change the shop prepares its pages again, so customers do not wait. ' . ( is_array( $l ) ? esc_html( sprintf( '%d of %d pages ready, %s ago. Last answer: %s.', $w ? (int) get_option( 'ww_warm_at', 0 ) : $l['at'], $l['n'], human_time_diff( $l['t'] ), $l['last'] ) ) : 'Not run yet.' ) . ( $w ? ' Working on it now.' : '' ) . '</p><p>You are signed in, so you always see a freshly built page. It is slower than what customers get. To see the real speed, open the shop in a private window.</p></div>';
}
