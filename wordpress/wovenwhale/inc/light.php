<?php
/** Lighter copies of the product photos (WebP), made from the original next to the normal copies. The photos themselves are never changed or removed. Switch: Woven Whale > Shop and categories. */
defined( 'ABSPATH' ) || exit;
const WW_LIGHT_Q = 84; // quality of the light copies: lower, and fine zari stripes fade
const WW_LIGHT_V = 3;  // a higher number makes them all again

/* ---------- showing them ---------- */
function ww_light_on() { static $o = null; return $o ??= (bool) ww_v( 'shop', 'list', 'light' ); }
/** The light copy of one photo address, if there is one. */
function ww_light_url( $u, $id ) {
	$m = get_post_meta( $id, '_ww_light', true ); if ( ! is_array( $m ) || empty( $m['f'] ) ) return $u;
	$b = wp_basename( $u ); return isset( $m['f'][ $b ] ) ? substr( $u, 0, -strlen( $b ) ) . $m['f'][ $b ] : $u;
}
/* Only in the shop pages themselves: Google, Facebook, emails and wp-admin keep the normal photos. */
function ww_light_here() { return ! is_admin() && did_action( 'template_redirect' ) && ! is_feed() && ! doing_action( 'wpseo_head' ) && ! wp_doing_cron() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ww_light_on(); }
add_filter( 'wp_get_attachment_image_src', function ( $i, $id ) { if ( is_array( $i ) && ! empty( $i[0] ) && ww_light_here() ) $i[0] = ww_light_url( $i[0], $id ); return $i; }, 20, 2 );
add_filter( 'wp_calculate_image_srcset', function ( $s, $z, $u, $m, $id ) { if ( is_array( $s ) && ww_light_here() ) foreach ( $s as $k => $x ) $s[ $k ]['url'] = ww_light_url( $x['url'], $id ); return $s; }, 20, 5 );

/* ---------- making them ---------- */
/** What visitors download now: the cache plugin may already have its own light version next to the photo. */
function ww_light_now( $f ) { $a = (int) filesize( $f ); foreach ( array( '.webp', '.avif' ) as $x ) if ( is_file( $f . $x ) && ( $b = (int) filesize( $f . $x ) ) ) $a = min( $a, $b ); return $a; }
function ww_light_make( $id ) {
	$file = (string) get_attached_file( $id ); $meta = wp_get_attachment_metadata( $id ); if ( ! is_file( $file ) || empty( $meta['sizes'] ) ) return false;
	$dir = dirname( $file ) . '/'; $done = $drop = array(); $old = get_post_meta( $id, '_ww_light', true ); if ( is_array( $old ) ) foreach ( $old['f'] ?? array() as $o ) wp_delete_file( $dir . wp_basename( $o ) ); $was = 0; $now = 0;
	$q = fn() => WW_LIGHT_Q; add_filter( 'wp_editor_set_quality', $q, 99 );
	/* The original is opened once: biggest copy first, each smaller one from the one before. Cropped copies are made from a fresh one. */
	$z0 = array( (int) ( $meta['width'] ?? 0 ), (int) ( $meta['height'] ?? 0 ) ); $L = array(); $C = array();
	foreach ( $meta['sizes'] as $s ) { $n = $s['file']; if ( isset( $L[ $n ] ) || isset( $C[ $n ] ) || $s['width'] < 280 || $s['width'] > 1300 || ! is_file( $dir . $n ) || ww_light_now( $dir . $n ) < .14 * $s['width'] * $s['height'] ) continue; /* already light: leave it */ if ( $z0[1] && abs( $z0[0] / $z0[1] - $s['width'] / $s['height'] ) <= .01 ) $L[ $n ] = $s; else $C[ $n ] = $s; }
	uasort( $L, fn( $x, $y ) => $y['width'] <=> $x['width'] ); $e = null;
	foreach ( $L + $C as $n => $s ) {
		$crop = isset( $C[ $n ] ); if ( ! $e || $crop ) { $e = wp_get_image_editor( $file ); if ( is_wp_error( $e ) ) { $e = null; break; } $e->set_quality( WW_LIGHT_Q ); }
		$to = preg_replace( '/\.(\w+)$/', '-$1', $n ) . '.light.webp'; $z = $e->get_size();
		if ( ( $z['width'] !== (int) $s['width'] || $z['height'] !== (int) $s['height'] ) && is_wp_error( $e->resize( $s['width'], $s['height'], $crop ) ) ) { $e = null; continue; }
		$r = $e->save( $dir . $to, 'image/webp' ); if ( is_wp_error( $r ) || ! is_file( $r['path'] ) ) { $e = null; continue; }
		$a = ww_light_now( $dir . $n ); $b = filesize( $r['path'] ); if ( $b > $a * .8 || abs( (int) $r['width'] - (int) $s['width'] ) > 1 ) { $drop[] = $r['path']; continue; }
		$done[ $n ] = wp_basename( $r['path'] ); $was += $a; $now += $b;
	}
	unset( $e ); array_map( 'wp_delete_file', $drop );
	remove_filter( 'wp_editor_set_quality', $q, 99 ); update_post_meta( $id, '_ww_light', array( 'v' => WW_LIGHT_V, 'f' => $done, 'was' => $was, 'now' => $now, 'm' => filemtime( $file ) ) ); return true;
}
function ww_light_todo() {
	$r = array(); $ids = ww_photo_ids(); update_meta_cache( 'post', $ids );
	foreach ( $ids as $id ) { $m = get_post_meta( $id, '_ww_light', true ); if ( ! is_array( $m ) || WW_LIGHT_V !== (int) ( $m['v'] ?? 0 ) ) $r[] = $id; }
	return $r;
}
add_action( 'ww_light_cron', function () {
	if ( get_transient( 'ww_light_lock' ) ) return; set_transient( 'ww_light_lock', 1, 4 * MINUTE_IN_SECONDS ); require_once ABSPATH . 'wp-admin/includes/image.php';
	$t = microtime( true ); $todo = ww_light_todo(); $n = count( $todo );
	while ( $todo && microtime( true ) - $t < 20 ) { $id = array_shift( $todo ); if ( ! ww_light_make( $id ) ) update_post_meta( $id, '_ww_light', array( 'v' => WW_LIGHT_V, 'f' => array() ) ); }
	delete_transient( 'ww_light_lock' ); if ( $todo ) wp_schedule_single_event( time() + 5, 'ww_light_cron' ); else { update_option( 'ww_light_v', WW_LIGHT_V ); if ( $n ) do_action( 'litespeed_purge_all' ); }
} );
add_action( 'init', function () { if ( (int) get_option( 'ww_light_v' ) !== WW_LIGHT_V && (int) get_option( 'ww_sizes_v' ) === WW_SIZES && ! wp_next_scheduled( 'ww_light_cron' ) ) wp_schedule_single_event( time() + 20, 'ww_light_cron' ); } );
/* New or changed products and photos. */
$ww_light_new = function () { if ( ! wp_next_scheduled( 'ww_light_cron' ) ) wp_schedule_single_event( time() + 90, 'ww_light_cron' ); };
add_action( 'woocommerce_new_product', $ww_light_new ); add_action( 'woocommerce_update_product', $ww_light_new );
add_filter( 'wp_generate_attachment_metadata', function ( $m, $id ) { delete_post_meta( $id, '_ww_light' ); return $m; }, 10, 2 );
add_action( 'delete_attachment', function ( $id ) { $m = get_post_meta( $id, '_ww_light', true ); $f = (string) get_attached_file( $id ); if ( is_array( $m ) && $f ) foreach ( $m['f'] ?? array() as $n ) wp_delete_file( dirname( $f ) . '/' . wp_basename( $n ) ); } );
/** One card on Woven Whale > Start here. */
function ww_light_card() {
	$ids = ww_photo_ids(); update_meta_cache( 'post', $ids ); $w = $k = $d = 0; foreach ( $ids as $i ) { $m = get_post_meta( $i, '_ww_light', true ); if ( is_array( $m ) ) { $d++; $w += $m['was'] ?? 0; $k += $m['now'] ?? 0; } }
	echo '<div class="card"><h2>Lighter photos</h2><p>' . esc_html( sprintf( '%d of %d product photos have light copies%s. They are %s. Your own photos are never changed.', $d, count( $ids ), $w ? ', ' . round( 100 - 100 * $k / $w ) . '% smaller' : '', ww_light_on() ? 'on' : 'off' ) ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=ww-shop' ) ) . '">Switch on or off</a></p></div>';
}
