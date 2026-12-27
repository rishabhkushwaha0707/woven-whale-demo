<?php
/** Profile: picture or sticker, details, account menu. */
defined( 'ABSPATH' ) || exit;

/** name => [background, drawing]. Drawn for Woven Whale. */
function ww_stickers() {
	return array(
		'whale'  => array( '#DCE6EC', '<g transform="translate(14 11) scale(.036)" fill="#1B2A57" color="#1B2A57"><use href="#whale" width="1000" height="1142"/></g>' ),
		'ikat'   => array( '#B4502B', '<path d="M32 8l7 9-3 4 9 11-9 11 3 4-7 9-7-9 3-4-9-11 9-11-3-4z" fill="#F6E6C8"/><path d="M32 21l7 11-7 11-7-11z" fill="#2F4A6B"/><path d="M32 27l3 5-3 5-3-5z" fill="#F6E6C8"/>' ),
		'lotus'  => array( '#F3D9D4', '<path d="M32 14c7 8 8 20 0 30-8-10-7-22 0-30z" fill="#A3333D"/><path d="M16 22c9 2 15 10 16 22-11-2-17-10-16-22zM48 22c-9 2-15 10-16 22 11-2 17-10 16-22z" fill="#C9606A"/><path d="M9 34c9-1 18 2 23 10-10 4-19 0-23-10zM55 34c-9-1-18 2-23 10 10 4 19 0 23-10z" fill="#DE8F8F"/>' ),
		'sun'    => array( '#F2C765', '<g stroke="#8A4A12" stroke-width="3.500" stroke-linecap="round"><path d="M32 9v6M32 49v6M9 32h6M49 32h6M15.700 15.700l4.300 4.300M44 44l4.300 4.300M15.700 48.300L20 44M44 20l4.300-4.300"/></g><circle cx="32" cy="32" r="11" fill="#B4502B"/><path d="M27.500 34c2 3 7 3 9 0" stroke="#F6E6C8" stroke-width="2" fill="none" stroke-linecap="round"/>' ),
		'leaf'   => array( '#DDE3CB', '<path d="M48 13C25 13 14 25 17 47c22 3 34-10 31-34z" fill="#4F5D2F"/><path d="M14 51c7-13 15-21 26-29M25 36v-9M32 29v-8M27 35h9M34 28h8" stroke="#DDE3CB" stroke-width="2.200" fill="none" stroke-linecap="round"/>' ),
		'spool'  => array( '#E9E1CF', '<rect x="17" y="11" width="30" height="8" rx="3" fill="#6B3F2A"/><rect x="17" y="45" width="30" height="8" rx="3" fill="#6B3F2A"/><path d="M21 19h22v26H21z" fill="#2F4A6B"/><path d="M21 25l22-4M21 31l22-4M21 37l22-4M21 43l22-4" stroke="#B9CBDD" stroke-width="2"/>' ),
		'button' => array( '#2F4A3A', '<circle cx="32" cy="32" r="19" fill="#F6E6C8"/><circle cx="32" cy="32" r="14" fill="none" stroke="#C7A96B" stroke-width="2"/><g fill="#2F4A3A"><circle cx="27.500" cy="27.500" r="2.600"/><circle cx="36.500" cy="27.500" r="2.600"/><circle cx="27.500" cy="36.500" r="2.600"/><circle cx="36.500" cy="36.500" r="2.600"/></g><path d="M27.500 27.500l9 9M36.500 27.500l-9 9" stroke="#A3333D" stroke-width="2"/>' ),
		'kite'   => array( '#CFE3E6', '<path d="M32 8l15 19-15 19-15-19z" fill="#A3333D"/><path d="M32 8v38l15-19z" fill="#D9822B"/><path d="M17 27h30M32 8v38" stroke="#fff" stroke-width="1.600"/><path d="M32 46c-5 4 5 6 0 11" stroke="#1D1B16" stroke-width="2" fill="none" stroke-linecap="round"/>' ),
		'moon'   => array( '#1B2A57', '<path d="M41 43A17 17 0 1 1 33 13a14 14 0 0 0 8 30z" fill="#F2D58A"/><g fill="#fff"><circle cx="45" cy="18" r="1.800"/><circle cx="50" cy="30" r="1.300"/><circle cx="41" cy="27" r="1.300"/></g>' ),
		'shirt'  => array( '#F0E2D0', '<path d="M24 13l-13 7 5 11 5-2v24h22V29l5 2 5-11-13-7-8 6z" fill="#4F5D2F"/><path d="M24 13l8 6 8-6-3 11-5-5-5 5z" fill="#DDE3CB"/><path d="M32 24v29" stroke="#DDE3CB" stroke-width="1.600"/><g fill="#DDE3CB"><circle cx="34.500" cy="32" r="1.100"/><circle cx="34.500" cy="39" r="1.100"/><circle cx="34.500" cy="46" r="1.100"/></g>' ),
	);
}
function ww_sticker( $k ) { $s = ww_stickers()[ $k ] ?? null; return $s ? '<svg class="avs" viewBox="0 0 64 64" aria-hidden="true" style="background:' . $s[0] . '">' . $s[1] . '</svg>' : ''; }
function ww_av_dir() { $u = wp_upload_dir( null, false ); return array( $u['basedir'] . '/ww-people', $u['baseurl'] . '/ww-people' ); }
/** The customer's picture: photo, sticker, or first letter. */
function ww_avatar( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $v = (string) get_user_meta( $uid, '_ww_av', true );
	if ( str_starts_with( $v, 'u:' ) ) { $f = basename( substr( $v, 2 ) ); list( $d, $w ) = ww_av_dir(); if ( is_file( "$d/$f" ) ) return '<img class="avs" src="' . esc_url( set_url_scheme( "$w/$f" ) ) . '" alt="" width="320" height="320" data-no-lazy="1">'; }
	if ( str_starts_with( $v, 's:' ) && ( $s = ww_sticker( substr( $v, 2 ) ) ) ) return $s;
	return '<i class="avs avl" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( ww_first_name( $uid ), 0, 1 ) ) ) . '</i>';
}
function ww_first_name( $uid = 0 ) {
	$u = get_userdata( $uid ?: get_current_user_id() ); if ( ! $u ) return '';
	$n = $u->first_name ?: get_user_meta( $u->ID, 'billing_first_name', true ) ?: $u->display_name;
	return is_email( $n ) || preg_match( '/^\+?\d{8,}$/', $n ) ? 'Friend' : trim( $n );
}
function ww_phone10( $p ) { $p = preg_replace( '/\D/', '', (string) $p ); return strlen( $p ) > 10 ? substr( $p, -10 ) : $p; }

/** Is this mobile number already on someone else's account? */
function ww_phone_taken( $p, $uid ) {
	return (bool) get_users( array( 'exclude' => array( $uid ), 'number' => 1, 'fields' => 'ID', 'meta_query' => array( array( 'key' => 'billing_phone', 'value' => array( $p, "91$p", "+91$p", "0$p" ), 'compare' => 'IN' ) ) ) ); // phpcs:ignore
}

add_action( 'template_redirect', function () {
	if ( 'save_account_details' === ( $_POST['action'] ?? '' ) && isset( $_POST['account_first_name'] ) ) $_POST['account_display_name'] = trim( $_POST['account_first_name'] . ' ' . ( $_POST['account_last_name'] ?? '' ) ); // phpcs:ignore
}, 5 );
add_filter( 'woocommerce_save_account_details_required_fields', fn() => array( 'account_first_name' => 'First name', 'account_email' => 'Email' ), 99 );
add_action( 'woocommerce_save_account_details_errors', function ( $e, $u ) {
	if ( ! isset( $_POST['ww_phone'] ) ) return; // phpcs:ignore
	$p = ww_phone10( wp_unslash( $_POST['ww_phone'] ) ); // phpcs:ignore
	if ( ! preg_match( '/^[6-9]\d{9}$/', $p ) ) $e->add( 'phone', 'Please enter a 10-digit mobile number.' );
	elseif ( $p !== ww_phone10( get_user_meta( get_current_user_id(), 'billing_phone', true ) ) && ww_phone_taken( $p, get_current_user_id() ) ) $e->add( 'phone', 'That mobile number is already used by another account.' );
	$f = $_FILES['ww_photo'] ?? null; // phpcs:ignore
	if ( $f && UPLOAD_ERR_NO_FILE !== $f['error'] ) {
		if ( UPLOAD_ERR_OK !== $f['error'] || $f['size'] > 8 * MB_IN_BYTES ) $e->add( 'photo', 'That photo is too big. Please choose one below 8 MB.' );
		elseif ( ! in_array( wp_get_image_mime( $f['tmp_name'] ), array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) $e->add( 'photo', 'Please choose a JPG, PNG or WebP photo.' );
	}
}, 10, 2 );
add_action( 'woocommerce_save_account_details', function ( $id ) {
	if ( ! isset( $_POST['ww_phone'] ) ) return; // phpcs:ignore
	$g = fn( $k ) => sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ); // phpcs:ignore
	update_user_meta( $id, 'billing_phone', ww_phone10( $g( 'ww_phone' ) ) );
	$b = $g( 'ww_bday' ); update_user_meta( $id, '_ww_bday', preg_match( '/^\d{4}-\d\d-\d\d$/', $b ) && $b < wp_date( 'Y-m-d' ) ? $b : '' );
	foreach ( ww_profile_lists() as $k => $l ) { $v = $g( $k ); update_user_meta( $id, "_$k", in_array( $v, $l[1], true ) ? $v : '' ); }
	$old = (string) get_user_meta( $id, '_ww_av', true ); $new = $old; $f = $_FILES['ww_photo'] ?? null; $s = $g( 'ww_av' ); // phpcs:ignore
	if ( $f && UPLOAD_ERR_OK === $f['error'] && is_uploaded_file( $f['tmp_name'] ) ) {
		/* Drawn again as a small square, so hidden data such as the place it was taken is not kept. */
		list( $d ) = ww_av_dir(); wp_mkdir_p( $d ); if ( ! is_file( "$d/index.html" ) ) file_put_contents( "$d/index.html", '' ); // phpcs:ignore
		$ed = wp_get_image_editor( $f['tmp_name'] );
		if ( ! is_wp_error( $ed ) ) { if ( method_exists( $ed, 'maybe_exif_rotate' ) ) $ed->maybe_exif_rotate(); $z = $ed->get_size(); $q = min( $z['width'], $z['height'] ); $ed->crop( (int) ( ( $z['width'] - $q ) / 2 ), (int) ( ( $z['height'] - $q ) / 3 ), $q, $q, 320, 320 ); $ed->set_quality( 86 ); $r = $ed->save( $d . '/' . strtolower( wp_generate_password( 24, false ) ) . '.jpg', 'image/jpeg' ); if ( ! is_wp_error( $r ) ) $new = 'u:' . $r['file']; }
		if ( $new === $old ) wc_add_notice( 'Your details are saved, but we could not read that photo. Please try another one.', 'notice' );
	} elseif ( 'letter' === $s ) $new = '';
	elseif ( isset( ww_stickers()[ $s ] ) ) $new = "s:$s";
	if ( $new !== $old ) { update_user_meta( $id, '_ww_av', $new ); ww_av_drop( $old ); }
} );
function ww_av_drop( $v ) { if ( str_starts_with( (string) $v, 'u:' ) ) wp_delete_file( ww_av_dir()[0] . '/' . basename( substr( $v, 2 ) ) ); }
add_action( 'delete_user', fn( $id ) => ww_av_drop( get_user_meta( $id, '_ww_av', true ) ) );
/** Optional lists: field => [label, choices]. */
function ww_profile_lists() { return array( 'ww_size' => array( 'Usual shirt size', array( 'S', 'M', 'L', 'XL', 'XXL', '3XL' ) ), 'ww_waist' => array( 'Trouser waist', array( '28', '30', '32', '34', '36', '38', '40', '42' ) ), 'ww_fit' => array( 'Fit you like', array( 'Slim', 'Regular', 'Relaxed' ) ) ); }
