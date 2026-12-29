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
	$cats = array( '' => 'None' ); foreach ( ww_crafts() as $k => $c ) $cats[ $k ] = $c[0]; $cols = array( '' => 'None' ) + array_map( fn( $c ) => $c[0], ww_colours() );
	$ck = fn( $n, $l, $v ) => '<p><label><input type="checkbox" name="ww[' . $n . ']" value="1"' . checked( (bool) $v, true, false ) . '> ' . $l . '</label></p>'; $sz = implode( "\n", array_map( fn( $r ) => implode( ' | ', $r ), $i['sizes'] ?? array() ) );
	$ws = array( '' => 'The usual one (Woven Whale > Product page)' ); foreach ( ww_all_products() as $q ) if ( $q[0] !== $post->ID ) $ws[ $q[1] ] = $q[2];
	echo '<p>These words show on the product page. Leave a box empty to hide that part.</p><div style="display:flex;gap:24px;flex-wrap:wrap">' . $row( 'Craft', $sel( 'cat', $cats, $t[0] ) ) . $row( 'Type', $sel( 'kind', array( 'shirt' => 'Shirt', 'kurta' => 'Kurta', 'trouser' => 'Trousers' ), $t[1] ) ) . $row( 'Colour, for the filter', $sel( 'col', $cols, $t[2] ) ) . '</div>' // phpcs:ignore
		. $row( 'Short name on the shop page', $txt( 'short', $i['short'] ?? '' ) ) . $row( 'Small line under it', $txt( 'sub', $i['sub'] ?? '' ), 'like: Ikat shirt' ) . $row( 'About this product', $area( 'desc', $i['desc'] ?? '' ) ) . $row( 'Details', $area( 'spec', implode( "\n", array_map( fn( $r ) => $r[0] . ': ' . $r[1], $i['spec'] ?? array() ) ), 7 ), 'one per line, like: Fabric: 100% cotton' ) . $row( 'Care', $txt( 'care', $i['care'] ?? '' ) ) . $row( 'Good to know, above the buy buttons', $txt( 'know', $i['know'] ?? '' ), 'like: Semi-sheer cloth, wear a vest inside. Empty: zari products show the usual zari note' ) // phpcs:ignore
		. $row( 'Craft line above the name', $txt( 'tag', $i['tag'] ?? '' ) ) . $row( 'Craft heading', $txt( 'h', $i['h'] ?? '' ) ) . $row( 'Craft text', $area( 't', $i['t'] ?? '' ) ) . $row( 'Check it yourself', $txt( 'c', $i['c'] ?? '' ) ) // phpcs:ignore
		. $row( 'Size chart', $area( 'sizes_t', $sz, 7 ), 'one row per line, like: Size | Chest | Length. The first line is the heading. Empty: no size chart' ) . $row( 'Note under the size chart', $txt( 'note', $i['note'] ?? '' ) ) . $ck( 'wear', 'Suggest another product in “Wear it with”', $i['wear'] ?? 0 ) . $row( 'Which product', $sel( 'wearid', $ws, $i['wearid'] ?? '' ) ) . $ck( 'nocraft', 'Hide the craft story on this product', $i['nocraft'] ?? 0 ) . $ck( 'nofilm', 'Hide the workshop films on this product', $i['nofilm'] ?? 0 ); // phpcs:ignore
}
add_action( 'save_post_product', function ( $id ) {
	if ( ! isset( $_POST['ww_info_n'], $_POST['ww'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ww_info_n'] ), 'ww_info' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) return;
	$w = array_map( 'sanitize_textarea_field', wp_unslash( (array) $_POST['ww'] ) ); // phpcs:ignore
	$spec = array(); foreach ( preg_split( '/\R/', $w['spec'] ?? '' ) as $l ) if ( str_contains( $l, ':' ) ) { list( $a, $b ) = explode( ':', $l, 2 ); if ( trim( $a ) && trim( $b ) ) $spec[] = array( trim( $a ), trim( $b ) ); }
	$w['spec'] = $spec; $w['sizes'] = array(); foreach ( preg_split( '/\R/', $w['sizes_t'] ?? '' ) as $l ) if ( str_contains( $l, '|' ) ) $w['sizes'][] = array_map( 'trim', explode( '|', $l ) ); foreach ( array( 'wear', 'nocraft', 'nofilm' ) as $k ) $w[ $k ] = empty( $w[ $k ] ) ? 0 : 1; unset( $w['sizes_t'] ); update_post_meta( $id, '_ww_info', $w ); WC_Cache_Helper::get_transient_version( 'product', true );
}, 20 );

