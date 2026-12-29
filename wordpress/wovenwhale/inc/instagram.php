<?php
/**
 * Latest Instagram posts on the homepage.
 * The Instagram Feed plugin (Smash Balloon) holds the login. The theme asks Instagram for the newest posts every 15 minutes, keeps small
 * copies of the photos on this website and shows those. So the page loads nothing from Instagram, and if Instagram is down the last posts stay.
 */
defined( 'ABSPATH' ) || exit;

function ww_ig() { return array_merge( array( 'posts' => array(), 'hide' => array(), 'ok' => 0, 'try' => 0, 'err' => '', 'user' => '' ), (array) get_option( 'ww_ig', array() ) ); }
function ww_ig_save( $n ) { update_option( 'ww_ig', array_merge( ww_ig(), $n ), false ); }
/** The account that is connected in the Instagram Feed plugin. */
function ww_ig_account() {
	$c = 'SB_Instagram_Connected_Account'; $e = 'SB_Instagram_Data_Encryption';
	$c = class_exists( $c ) ? $c : 'InstagramFeed\\' . $c; $e = class_exists( $e ) ? $e : 'InstagramFeed\\' . $e;
	if ( ! class_exists( $c ) || ! method_exists( $c, 'get_all_connected_accounts' ) ) return null;
	try { $all = array_values( (array) $c::get_all_connected_accounts() ); } catch ( \Throwable $t ) { return null; }
	if ( ! $all ) return null; $a = $all[0]; $h = strtolower( trim( (string) wp_parse_url( ww_v( 'contact', 'c', 'insta' ), PHP_URL_PATH ), '/' ) );
	foreach ( $all as $x ) if ( $h && strtolower( $x['username'] ?? '' ) === $h ) $a = $x;
	$t = (string) ( $a['access_token'] ?? '' ); if ( class_exists( $e ) ) { try { $en = new $e(); $d = method_exists( $en, 'maybe_decrypt' ) ? $en->maybe_decrypt( $t ) : $en->decrypt( $t ); if ( is_string( $d ) && '' !== $d ) $t = $d; } catch ( \Throwable $x ) { $t = ''; } }
	return preg_match( '/^[A-Za-z0-9._|-]{20,}$/', $t ) ? array( 'id' => preg_replace( '/\D/', '', (string) $a['user_id'] ), 'user' => (string) $a['username'], 'type' => (string) ( $a['type'] ?? '' ), 'tok' => $t ) : null;
}
function ww_ig_get( $url ) {
	$r = wp_safe_remote_get( $url, array( 'timeout' => 15 ) ); if ( is_wp_error( $r ) ) return array( 'error' => array( 'message' => $r->get_error_message() ) );
	$j = json_decode( wp_remote_retrieve_body( $r ), true ); return is_array( $j ) ? $j : array( 'error' => array( 'message' => 'Instagram gave no answer.' ) );
}
/** A login lasts 60 days. The theme renews its own copy every week, so it does not run out. */
function ww_ig_token( $a ) {
	if ( ! in_array( $a['type'], array( 'personal', 'basic' ), true ) ) return $a['tok'];
	$k = (array) get_option( 'ww_ig_tok', array() ); $src = md5( $a['tok'] );
	if ( ( $k['src'] ?? '' ) !== $src ) { $k = array( 'src' => $src, 'tok' => $a['tok'], 't' => time() ); update_option( 'ww_ig_tok', $k, false ); }
	if ( time() - $k['t'] > WEEK_IN_SECONDS ) { $j = ww_ig_get( 'https://graph.instagram.com/refresh_access_token?grant_type=ig_refresh_token&access_token=' . rawurlencode( $k['tok'] ) ); if ( ! empty( $j['access_token'] ) ) { $k['tok'] = $j['access_token']; $k['t'] = time(); } else $k['t'] += DAY_IN_SECONDS; update_option( 'ww_ig_tok', $k, false ); }
	return $k['tok'];
}
/** A small copy of the photo in uploads/ww-instagram. */
function ww_ig_photo( $id, $url ) {
	$u = wp_upload_dir( null, false ); $d = $u['basedir'] . '/ww-instagram'; $f = "$d/$id.webp"; if ( is_file( $f ) ) return true;
	if ( ! preg_match( '#^https://[\w.-]+\.(cdninstagram\.com|fbcdn\.net)/#', $url ) || ! wp_mkdir_p( $d ) ) return false;
	require_once ABSPATH . 'wp-admin/includes/file.php'; $t = download_url( $url, 20 ); if ( is_wp_error( $t ) ) return false;
	$e = @getimagesize( $t ) ? wp_get_image_editor( $t ) : null; $ok = false;
	if ( $e && ! is_wp_error( $e ) ) { $e->resize( 480, 600, true ); $e->set_quality( 74 ); $s = $e->save( $f, 'image/webp' ); $ok = ! is_wp_error( $s ); }
	wp_delete_file( $t ); return $ok;
}
function ww_ig_sync() {
	if ( get_transient( 'ww_ig_lock' ) ) return; set_transient( 'ww_ig_lock', 1, 2 * MINUTE_IN_SECONDS );
	$a = ww_ig_account(); $s = ww_ig(); $end = function ( $n ) { ww_ig_save( $n + array( 'try' => time() ) ); delete_transient( 'ww_ig_lock' ); };
	if ( ! $a || ! $a['id'] ) return $end( array( 'err' => 'No Instagram account is connected.' ) );
	$h = in_array( $a['type'], array( 'personal', 'basic' ), true ) ? 'graph.instagram.com' : 'graph.facebook.com';
	$j = ww_ig_get( "https://$h/{$a['id']}/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink,timestamp,children%7Bmedia_url,thumbnail_url%7D&limit=24&access_token=" . rawurlencode( ww_ig_token( $a ) ) );
	if ( empty( $j['data'] ) || ! is_array( $j['data'] ) ) return $end( array( 'err' => sanitize_text_field( preg_replace( '/access_token=\S+/', '', (string) ( $j['error']['message'] ?? 'Instagram sent no posts.' ) ) ) ) );
	$P = array();
	foreach ( $j['data'] as $m ) {
		$id = preg_replace( '/\D/', '', (string) ( $m['id'] ?? '' ) ); $link = (string) ( $m['permalink'] ?? '' ); $v = 'VIDEO' === ( $m['media_type'] ?? '' );
		$img = $v ? ( $m['thumbnail_url'] ?? '' ) : ( $m['media_url'] ?? $m['thumbnail_url'] ?? $m['children']['data'][0]['media_url'] ?? '' );
		if ( ! $id || ! $img || ! preg_match( '#^https://(www\.)?instagram\.com/#', $link ) || ! ww_ig_photo( $id, $img ) ) continue;
		$P[] = array( 'id' => $id, 'u' => $link, 'v' => $v, 'c' => wp_html_excerpt( trim( preg_replace( '/\s+/', ' ', sanitize_text_field( preg_replace( '/#\S+/u', '', (string) ( $m['caption'] ?? '' ) ) ) ) ), 110, '…' ), 't' => (int) strtotime( (string) ( $m['timestamp'] ?? '' ) ) );
		if ( count( $P ) >= 18 ) break;
	}
	if ( ! $P ) return $end( array( 'err' => 'The photos could not be copied.' ) );
	$new = $P !== $s['posts']; $end( array( 'posts' => $P, 'ok' => time(), 'err' => '', 'user' => $a['user'] ) );
	$u = wp_upload_dir( null, false ); $keep = array_column( $P, 'id' ); foreach ( (array) glob( $u['basedir'] . '/ww-instagram/*.webp' ) as $f ) if ( ! in_array( basename( $f, '.webp' ), $keep, true ) ) wp_delete_file( $f );
	if ( $new ) ww_ig_purge();
}
function ww_ig_purge() { do_action( 'litespeed_purge_url', home_url( '/' ) ); do_action( 'litespeed_purge_frontpage' ); }
add_filter( 'cron_schedules', fn( $s ) => $s + array( 'ww15' => array( 'interval' => 900, 'display' => 'Every 15 minutes' ) ) );
add_action( 'ww_ig_cron', 'ww_ig_sync' );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'ww_ig_cron' ) ) wp_schedule_event( time() + 60, 'ww15', 'ww_ig_cron' ); } );
add_action( 'switch_theme', fn() => wp_clear_scheduled_hook( 'ww_ig_cron' ) );

/** The posts to show, newest first, without the hidden ones. */
function ww_ig_posts( $n ) { $s = ww_ig(); return array_slice( array_values( array_filter( $s['posts'], fn( $p ) => ! in_array( $p['id'], $s['hide'], true ) ) ), 0, $n ); }
function ww_ig_src( $id ) { $u = wp_upload_dir( null, false ); return set_url_scheme( $u['baseurl'] . "/ww-instagram/$id.webp" ); }

add_action( 'admin_menu', fn() => add_submenu_page( 'ww', 'Instagram', 'Instagram', WW_CAP, 'ww-ig', 'ww_ig_screen' ), 15 );
function ww_ig_screen() {
	$msg = '';
	if ( isset( $_POST['ww_ig'] ) && check_admin_referer( 'ww_ig' ) && current_user_can( WW_CAP ) ) {
		if ( 'sync' === $_POST['ww_ig'] ) { delete_transient( 'ww_ig_lock' ); ww_ig_sync(); $e = ww_ig()['err']; $msg = $e ? 'That did not work: ' . $e : 'Done. The newest posts are on the homepage.'; }
		else { ww_ig_save( array( 'hide' => array_values( array_filter( array_map( fn( $x ) => preg_replace( '/\D/', '', $x ), (array) ( $_POST['hide'] ?? array() ) ) ) ) ) ); ww_ig_purge(); $msg = 'Saved.'; } // phpcs:ignore
	}
	$s = ww_ig(); $a = ww_ig_account(); $when = fn( $t ) => $t ? human_time_diff( $t ) . ' ago' : 'never';
	echo '<div class="wrap wws"><h1>Instagram</h1>' . ( $msg ? '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>' : '' );
	echo '<p><b>' . ( $a ? 'Connected: @' . esc_html( $a['user'] ) : 'Not connected.' ) . '</b> Last sync: ' . esc_html( $when( $s['ok'] ) ) . '.' . ( $s['err'] && $a ? ' Last try, ' . esc_html( $when( $s['try'] ) ) . ': <span style="color:#a3321c">' . esc_html( $s['err'] ) . '</span>' : '' ) . '</p>';
	if ( ! $a || $s['err'] ) echo '<p>To connect: open <a href="' . esc_url( admin_url( 'admin.php?page=sbi-settings' ) ) . '">Instagram Feed, Settings</a>, press <b>Add Source</b>, choose <b>Business</b> or <b>Personal</b>, and sign in to Instagram. Then come back here and press Sync now.</p>';
	echo '<p>New posts come by themselves every 15 minutes. Until an account is connected, the homepage shows the photos you picked under <a href="' . esc_url( admin_url( 'admin.php?page=ww-home' ) ) . '">Homepage</a>.</p><form method="post">'; wp_nonce_field( 'ww_ig' ); echo '<p><button class="button button-primary" name="ww_ig" value="sync">Sync now</button></p>';
	if ( $s['posts'] ) { echo '<h2>Posts</h2><p>Tick a post to keep it off the homepage, for example an old offer.</p><div style="display:flex;flex-wrap:wrap;gap:12px">'; foreach ( $s['posts'] as $p ) printf( '<label style="width:130px"><img src="%s" width="130" height="162" style="object-fit:cover;border-radius:8px;display:block" alt=""><input type="checkbox" name="hide[]" value="%s"%s> Hide<br><small>%s</small></label>', esc_url( ww_ig_src( $p['id'] ) ), esc_attr( $p['id'] ), checked( in_array( $p['id'], $s['hide'], true ), true, false ), esc_html( $p['t'] ? wp_date( 'j M Y', $p['t'] ) : '' ) ); echo '</div><p><button class="button" name="ww_ig" value="hide">Save</button></p>'; }
	echo '</form></div>';
}
