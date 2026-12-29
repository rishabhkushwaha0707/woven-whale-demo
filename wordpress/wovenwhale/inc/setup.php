<?php
/** Woven Whale > Set up pages: puts the story, craft, help and policy pages in place. Runs only when the button is pressed. */
defined( 'ABSPATH' ) || exit;
const WW_PAGES = array( 'story' => 'our-story', 'about' => 'about-us', 'ikat' => 'craft-ikat', 'jamdani' => 'craft-jamdani', 'kalamkari' => 'craft-kalamkari', 'zari' => 'craft-zari', 'linen' => 'craft-linen', 'cotton' => 'craft-cotton', 'shipping' => 'shipping-policy', 'exchange' => 'return-exchange-policy', 'contact' => 'contact-us', 'faq' => 'questions', 'privacy' => 'privacy-policy', 'terms' => 'terms-and-conditions', 'track' => 'track-order' );
function ww_page_html( $k ) {
	static $pg = null; if ( ! $pg ) $pg = json_decode( file_get_contents( WW_DIR . '/inc/pages.json' ), true );
	return str_replace( array( '%IMG%', '%HOME%' ), array( WW_URI . '/assets/img', untrailingslashit( home_url() ) ), $pg[ $k ][1] );
}
function ww_setup( $only = null ) {
		$pg = json_decode( file_get_contents( WW_DIR . '/inc/pages.json' ), true ); $done = array();
		foreach ( WW_PAGES as $k => $slug ) { if ( null !== $only && ! in_array( $k, $only, true ) ) continue;
			$p = get_page_by_path( $slug ); $d = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pg[ $k ][0], 'post_name' => $slug, 'post_content' => wp_slash( ww_page_html( $k ) ) );
			if ( $p ) { if ( ! get_post_meta( $p->ID, '_ww_before', true ) ) update_post_meta( $p->ID, '_ww_before', wp_slash( $p->post_content ) ); $d['ID'] = $p->ID; wp_update_post( $d ); update_post_meta( $p->ID, '_wp_page_template', 'default' ); } else wp_insert_post( $d );
			$done[] = $slug;
		}
		/* A proper address for the account page. */
		$a = (int) get_option( 'woocommerce_myaccount_page_id' ); $ap = $a ? get_post( $a ) : null;
		if ( ! $ap || 'publish' !== $ap->post_status || ! has_shortcode( $ap->post_content, 'woocommerce_my_account' ) ) {
			$e = get_page_by_path( 'account' ); $a = $e ? $e->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Your account', 'post_name' => 'account', 'post_content' => '[woocommerce_my_account]' ) );
			update_option( 'woocommerce_myaccount_page_id', $a );
		}
		if ( $pv = get_page_by_path( 'privacy-policy' ) ) update_option( 'wp_page_for_privacy_policy', $pv->ID );
		flush_rewrite_rules(); do_action( 'litespeed_purge_all' );
		return array( $done, $a );
}
add_action( 'admin_menu', function () { add_submenu_page( 'ww', 'Set up pages', 'Set up pages', 'manage_options', 'woven-whale', function () {
	if ( isset( $_POST['ww_go'] ) && check_admin_referer( 'ww_setup' ) ) {
		list( $done, $a ) = ww_setup( array_values( array_intersect( array_keys( WW_PAGES ), array_map( 'sanitize_key', (array) ( $_POST['pg'] ?? array() ) ) ) ) );
		echo '<div class="notice notice-success"><p>Pages are in place: ' . esc_html( $done ? implode( ', ', $done ) : 'none ticked' ) . '. Account page: ' . esc_html( get_permalink( $a ) ) . '</p></div>';
	}
	echo '<div class="wrap"><h1>Set up pages</h1><p>This puts the ' . count( WW_PAGES ) . ' story, craft, help and policy pages in place, and gives the account page its address. The old text of each page is kept.</p><p><b>On a new website, run it once with all pages ticked.</b> Later, tick only the pages you want to put back to the original text. Your own edits to the ticked pages are replaced.</p><form method="post" onsubmit="return confirm(\'This replaces the text of the ticked pages with the original text. Continue?\')">'; wp_nonce_field( 'ww_setup' ); $T = json_decode( file_get_contents( WW_DIR . '/inc/pages.json' ), true ); foreach ( WW_PAGES as $k => $slug ) printf( '<p style="margin:4px 0"><label><input type="checkbox" name="pg[]" value="%s"%s> %s</label></p>', esc_attr( $k ), get_page_by_path( $slug ) ? '' : ' checked', esc_html( $T[ $k ][0] ) ); submit_button( 'Set up pages', 'primary', 'ww_go' ); echo '</form></div>';
} ); }, 20 );
