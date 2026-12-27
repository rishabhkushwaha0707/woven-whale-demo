<?php
/** What you can change yourself: product details, homepage banners, email list. */
defined( 'ABSPATH' ) || exit;

/* ---------- product: "Woven Whale details" box ---------- */
add_action( 'add_meta_boxes_product', function () { add_meta_box( 'ww-info', 'Woven Whale details', 'ww_info_box', 'product', 'normal', 'high' ); } );
function ww_info_box( $post ) {
	$i = ww_info( $post->post_name, $post->ID ); $p = wc_get_product( $post->ID ); $t = $p ? ww_tags( $p ) : array( '', 'shirt', '' ); wp_nonce_field( 'ww_info', 'ww_info_n' );
	$row = fn( $l, $f, $h = '' ) => '<p><label><b>' . $l . '</b>' . ( $h ? ' <span class="description">' . $h . '</span>' : '' ) . '<br>' . $f . '</label></p>';
	$sel = function ( $n, $o, $v ) { $h = "<select name=\"ww[$n]\">"; foreach ( $o as $k => $l ) $h .= '<option value="' . esc_attr( $k ) . '"' . selected( $k, $v, false ) . '>' . esc_html( $l ) . '</option>'; return $h . '</select>'; };
	$txt = fn( $n, $v ) => '<input class="widefat" name="ww[' . $n . ']" value="' . esc_attr( $v ) . '">'; $area = fn( $n, $v, $r = 3 ) => "<textarea class=\"widefat\" rows=\"$r\" name=\"ww[$n]\">" . esc_textarea( $v ) . '</textarea>';
	$cats = array( '' => 'None' ); foreach ( WW_CATS as $k => $c ) if ( ! in_array( $k, array( 'shirt', 'kurta', 'trouser', 'sale' ), true ) ) $cats[ $k ] = $c[0];
	echo '<p>These words show on the product page. Leave a box empty to hide that part.</p><div style="display:flex;gap:24px;flex-wrap:wrap">' . $row( 'Craft', $sel( 'cat', $cats, $t[0] ) ) . $row( 'Type', $sel( 'kind', array( 'shirt' => 'Shirt', 'kurta' => 'Kurta', 'trouser' => 'Trousers' ), $t[1] ) ) . $row( 'Colour, for the filter', $sel( 'col', array( '' => 'None', 'blue' => 'Blue', 'green' => 'Green', 'red' => 'Red', 'pink' => 'Pink', 'brown' => 'Brown', 'black' => 'Black', 'grey' => 'Grey', 'beige' => 'Beige', 'white' => 'White' ), $t[2] ) ) . '</div>' // phpcs:ignore
		. $row( 'Short name on the shop page', $txt( 'short', $i['short'] ?? '' ) ) . $row( 'Small line under it', $txt( 'sub', $i['sub'] ?? '' ), 'like: Ikat shirt' ) . $row( 'About this product', $area( 'desc', $i['desc'] ?? '' ) ) . $row( 'Details', $area( 'spec', implode( "\n", array_map( fn( $r ) => $r[0] . ': ' . $r[1], $i['spec'] ?? array() ) ), 7 ), 'one per line, like: Fabric: 100% cotton' ) . $row( 'Care', $txt( 'care', $i['care'] ?? '' ) ) // phpcs:ignore
		. $row( 'Craft line above the name', $txt( 'tag', $i['tag'] ?? '' ) ) . $row( 'Craft heading', $txt( 'h', $i['h'] ?? '' ) ) . $row( 'Craft text', $area( 't', $i['t'] ?? '' ) ) . $row( 'Check it yourself', $txt( 'c', $i['c'] ?? '' ) ); // phpcs:ignore
}
add_action( 'save_post_product', function ( $id ) {
	if ( ! isset( $_POST['ww_info_n'], $_POST['ww'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ww_info_n'] ), 'ww_info' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) return;
	$w = array_map( 'sanitize_textarea_field', wp_unslash( (array) $_POST['ww'] ) ); // phpcs:ignore
	$spec = array(); foreach ( preg_split( '/\R/', $w['spec'] ?? '' ) as $l ) if ( str_contains( $l, ':' ) ) { list( $a, $b ) = explode( ':', $l, 2 ); if ( trim( $a ) && trim( $b ) ) $spec[] = array( trim( $a ), trim( $b ) ); }
	$w['spec'] = $spec; update_post_meta( $id, '_ww_info', $w ); WC_Cache_Helper::get_transient_version( 'product', true );
}, 20 );

/* ---------- Appearance > Woven Whale: banners and email list ---------- */
add_action( 'admin_menu', function () {
	add_theme_page( 'Homepage banners', 'Homepage banners', 'manage_woocommerce', 'ww-banners', function () {
		if ( isset( $_POST['ww_b'] ) && check_admin_referer( 'ww_b' ) ) {
			$n = array(); foreach ( (array) wp_unslash( $_POST['ww_b'] ) as $k => $b ) foreach ( array( 'k', 'a', 'b', 'c', 'cap', 'btn' ) as $f ) $n[ (int) $k ][ $f ] = sanitize_text_field( $b[ $f ] ?? '' ); // phpcs:ignore
			foreach ( (array) wp_unslash( $_POST['ww_b'] ) as $k => $b ) foreach ( array( 'url', 'img', 'dot' ) as $f ) $n[ (int) $k ][ $f ] = esc_url_raw( $b[ $f ] ?? '' ); // phpcs:ignore
			update_option( 'ww_banners', $n ); do_action( 'litespeed_purge_all' ); echo '<div class="notice notice-success"><p>Saved. The homepage shows the new banners now.</p></div>';
		}
		wp_enqueue_media(); $L = array( 'k' => 'Small line on top', 'a' => 'Big text, line 1', 'b' => 'Big text, line 2', 'c' => 'Last word, in italic', 'cap' => 'Words beside the round cloth photo', 'btn' => 'Button', 'url' => 'Button opens this page', 'img' => 'Photo of the person, background removed (PNG or WebP). Empty keeps the present one', 'dot' => 'Round cloth photo. Empty keeps the present one' );
		echo '<div class="wrap"><h1>Homepage banners</h1><form method="post">'; wp_nonce_field( 'ww_b' );
		foreach ( ww_banners() as $k => $b ) { echo '<h2>Banner ' . ( $k + 1 ) . '</h2><table class="form-table">'; foreach ( $L as $f => $l ) printf( '<tr><th><label for="b%1$d%2$s">%3$s</label></th><td><input class="large-text" id="b%1$d%2$s" name="ww_b[%1$d][%2$s]" value="%4$s">%5$s</td></tr>', (int) $k, esc_attr( $f ), esc_html( $l ), esc_attr( 'img' === $f || 'dot' === $f ? ( get_option( 'ww_banners' )[ $k ][ $f ] ?? '' ) : $b[ $f ] ), in_array( $f, array( 'img', 'dot' ), true ) ? '<button type="button" class="button wwpick">Choose photo</button>' : '' ); echo '</table>'; }
		submit_button( 'Save banners' ); echo '</form></div><script>document.addEventListener("click",e=>{if(!e.target.classList.contains("wwpick"))return;const i=e.target.previousElementSibling,f=wp.media({multiple:false,library:{type:"image"}});f.on("select",()=>i.value=f.state().get("selection").first().toJSON().url);f.open()})</script>';
	} );
	add_theme_page( 'Email list', 'Email list', 'manage_woocommerce', 'ww-news', function () {
		$l = (array) get_option( 'ww_news', array() ); echo '<div class="wrap"><h1>Email list</h1><p>' . count( $l ) . ' people signed up in the footer.</p><textarea class="large-text code" rows="16" readonly onclick="this.select()">email,date' . "\n"; foreach ( $l as $e => $d ) echo esc_textarea( "$e,$d\n" ); echo '</textarea><p>Copy this into Mailchimp when you want to send an email.</p></div>';
	} );
}, 11 );
