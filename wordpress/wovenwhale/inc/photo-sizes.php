<?php
/** Woven Whale > Start here: makes the small copies that some product photos never got. Never changes or removes a photo. */
defined( 'ABSPATH' ) || exit;
function ww_photo_ids() {
	$o = array();
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'type' => array( 'simple', 'variable' ) ) ) as $p ) {
		$o[] = (int) $p->get_image_id(); foreach ( $p->get_gallery_image_ids() as $i ) $o[] = (int) $i;
		if ( $p->is_type( 'variable' ) ) foreach ( $p->get_children() as $c ) $o[] = (int) get_post_thumbnail_id( $c );
	}
	return array_values( array_unique( array_filter( $o ) ) );
}
function ww_sizes_batch( $at, $sec = 8 ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$ids = ww_photo_ids(); $n = count( $ids ); $at = max( 0, (int) $at ); $t = microtime( true ); $made = 0; $bad = array();
	for ( ; $at < $n && microtime( true ) - $t < $sec; $at++ ) {
		$id = $ids[ $at ]; if ( ! wp_attachment_is_image( $id ) || ! is_file( (string) get_attached_file( $id ) ) ) { $bad[] = $id; continue; }
		if ( ! wp_get_missing_image_subsizes( $id ) ) continue;
		$had = count( wp_get_attachment_metadata( $id )['sizes'] ?? array() ); $r = wp_update_image_subsizes( $id );
		if ( is_wp_error( $r ) ) $bad[] = $id; elseif ( count( $r['sizes'] ?? array() ) > $had ) $made++;
	}
	if ( $at >= $n ) do_action( 'litespeed_purge_all' );
	return array( 'at' => $at, 'n' => $n, 'made' => $made, 'bad' => $bad );
}
add_action( 'wp_ajax_ww_sizes', function () {
	check_ajax_referer( 'ww_sizes' ); if ( ! current_user_can( 'upload_files' ) || ! current_user_can( WW_CAP ) ) wp_send_json_error( null, 403 );
	wp_send_json_success( ww_sizes_batch( $_POST['at'] ?? 0 ) ); // phpcs:ignore
} );
/* A new size asked for by the theme: the copies are made in the background, a few at a time, after the theme is switched on or updated. */
const WW_SIZES = 2;
add_action( 'init', function () { if ( (int) get_option( 'ww_sizes_v' ) !== WW_SIZES && ! wp_next_scheduled( 'ww_sizes_cron' ) ) wp_schedule_single_event( time() + 30, 'ww_sizes_cron' ); } );
add_action( 'ww_sizes_cron', function () {
	if ( get_transient( 'ww_sizes_lock' ) ) return; set_transient( 'ww_sizes_lock', 1, 5 * MINUTE_IN_SECONDS );
	$r = ww_sizes_batch( (int) get_option( 'ww_sizes_at', 0 ), 20 ); delete_transient( 'ww_sizes_lock' );
	if ( $r['at'] >= $r['n'] ) { update_option( 'ww_sizes_v', WW_SIZES ); delete_option( 'ww_sizes_at' ); } else { update_option( 'ww_sizes_at', $r['at'], false ); wp_schedule_single_event( time() + 20, 'ww_sizes_cron' ); }
} );
function ww_sizes_card() {
	echo '<div class="card"><h2>Photos load slowly?</h2><p>Phones should get a small copy of each product photo. Some photos never got one. This makes the missing copies. It does not change or remove any photo.</p><p><button type="button" class="button" id="wwsz" data-n="' . esc_attr( wp_create_nonce( 'ww_sizes' ) ) . '">Make missing photo sizes</button> <span id="wwszo" role="status"></span></p></div>';
	?><script>document.getElementById('wwsz').onclick=async function(){const b=this,o=document.getElementById('wwszo');b.disabled=true;let at=0,made=0,bad=[];try{for(;;){const f=new FormData();f.append('action','ww_sizes');f.append('_ajax_nonce',b.dataset.n);f.append('at',at);const r=await(await fetch(ajaxurl,{method:'POST',body:f})).json();if(!r.success)throw 0;at=r.data.at;made+=r.data.made;bad=bad.concat(r.data.bad);o.textContent='Checked '+at+' of '+r.data.n+' photos';if(at>=r.data.n)break}o.textContent='Done. '+at+' photos checked, '+made+' got new sizes.'+(bad.length?' Not possible for photo number '+bad.join(', ')+'.':'')}catch(e){o.textContent='It stopped after '+at+' photos. Press the button again.'}b.disabled=false}</script><?php
}
