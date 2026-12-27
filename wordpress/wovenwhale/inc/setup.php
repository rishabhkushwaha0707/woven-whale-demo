<?php
/** Appearance > Woven Whale: puts the story, craft, help and policy pages in place. Runs only when the button is pressed. */
defined( 'ABSPATH' ) || exit;
const WW_PAGES = array( 'story' => 'our-story', 'about' => 'about-us', 'ikat' => 'craft-ikat', 'jamdani' => 'craft-jamdani', 'kalamkari' => 'craft-kalamkari', 'zari' => 'craft-zari', 'linen' => 'craft-linen', 'cotton' => 'craft-cotton', 'shipping' => 'shipping-policy', 'exchange' => 'return-exchange-policy', 'contact' => 'contact-us', 'faq' => 'questions', 'privacy' => 'privacy-policy', 'terms' => 'terms-and-conditions' );
function ww_page_html( $k ) {
	static $pg = null; if ( ! $pg ) $pg = json_decode( file_get_contents( WW_DIR . '/inc/pages.json' ), true );
	$h = $pg[ $k ][1];
	$h = str_replace( 'https://wovenwhale.com/', home_url( '/' ), $h );
	$h = preg_replace_callback( '/href="#(\w+)"/', fn( $m ) => isset( WW_PAGES[ $m[1] ] ) ? 'href="' . home_url( '/' . WW_PAGES[ $m[1] ] . '/' ) . '"' : $m[0], $h );
	$h = preg_replace( '/((?:src|srcset|poster)=")img\//', '$1' . get_template_directory_uri() . '/assets/img/', $h );
	$h = preg_replace_callback( '/<a([^>]*?)href="[^"]*"([^>]*?) data-cg="(\w*)"/', fn( $m ) => '<a' . $m[1] . 'href="' . home_url( '/' . ( WW_CATS[ $m[3] ][2] ?? 'men' ) . '/' ) . '"' . $m[2], $h );
	$h = preg_replace( '/ data-(pg|cg)="\w*"/', '', $h );
	$h = preg_replace_callback( '/<section class="pg-s" data-rail="(\w*)">(.*?)<div class="rail"><\/div>/s', fn( $m ) => '<section class="pg-s">' . $m[2] . '[ww_products craft="' . $m[1] . '"]', $h );
	return "<!-- wp:html -->\n<div class=\"ww-page\">" . $h . "</div>\n<!-- /wp:html -->";
}
function ww_setup() {
		$pg = json_decode( file_get_contents( WW_DIR . '/inc/pages.json' ), true ); $done = array();
		foreach ( WW_PAGES as $k => $slug ) {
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
		update_option( 'wp_page_for_privacy_policy', (int) get_page_by_path( 'privacy-policy' )->ID );
		flush_rewrite_rules(); do_action( 'litespeed_purge_all' );
		return array( $done, $a );
}
add_action( 'admin_menu', function () { add_theme_page( 'Woven Whale', 'Woven Whale', 'manage_options', 'woven-whale', function () {
	if ( isset( $_POST['ww_go'] ) && check_admin_referer( 'ww_setup' ) ) {
		list( $done, $a ) = ww_setup();
		echo '<div class="notice notice-success"><p>Pages are in place: ' . esc_html( implode( ', ', $done ) ) . '. Account page: ' . esc_html( get_permalink( $a ) ) . '</p></div>';
	}
	echo '<div class="wrap"><h1>Woven Whale</h1><p>This puts the 14 story, craft, help and policy pages in place, and gives the account page its address. The old text of each page is kept.</p><p>Run it again only if you want to go back to the original texts. Your own edits to these pages would be replaced.</p><form method="post">'; wp_nonce_field( 'ww_setup' ); submit_button( 'Set up pages', 'primary', 'ww_go' ); echo '</form></div>';
} ); } );
