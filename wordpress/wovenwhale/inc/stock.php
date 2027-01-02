<?php
/** Stock: one number (WooCommerce), every change written down, pieces on the way back, and orders of other shops such as Myntra. */
defined( 'ABSPATH' ) || exit;
const WW_SHOPS = array( 'myntra' => 'Myntra', 'amazon' => 'Amazon', 'aaharyas' => 'Aaharyas', 'naar' => 'Naar', 'other' => 'Other' );
const WW_GONE = array( 'shipped', 'completed', 'received', 'rto' );

function ww_st_t( $n ) { global $wpdb; return $wpdb->prefix . "ww_st_$n"; }
/** Tables: log (every change), back (pieces on the way back), line (order lines of other shops). */
function ww_st_install() {
	if ( '1' === get_option( 'ww_st_db' ) ) return; global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . ww_st_t( 'log' ) . " (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, at datetime NOT NULL, pid bigint(20) unsigned NOT NULL, d int(11) NOT NULL, q int(11) NOT NULL, why varchar(190) NOT NULL DEFAULT '', who varchar(60) NOT NULL DEFAULT '', PRIMARY KEY  (id), KEY pid (pid), KEY at (at)) $c;" );
	dbDelta( 'CREATE TABLE ' . ww_st_t( 'back' ) . " (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, k varchar(100) NOT NULL, shop varchar(20) NOT NULL, ref varchar(60) NOT NULL DEFAULT '', pid bigint(20) unsigned NOT NULL, q int(11) NOT NULL DEFAULT 1, why varchar(190) NOT NULL DEFAULT '', at datetime NOT NULL, st varchar(10) NOT NULL DEFAULT 'wait', done datetime NULL, PRIMARY KEY  (id), UNIQUE KEY k (k), KEY st (st)) $c;" );
	dbDelta( 'CREATE TABLE ' . ww_st_t( 'line' ) . " (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, k varchar(100) NOT NULL, shop varchar(20) NOT NULL, ref varchar(60) NOT NULL DEFAULT '', pid bigint(20) unsigned NOT NULL, q int(11) NOT NULL DEFAULT 1, st varchar(10) NOT NULL DEFAULT 'sold', made datetime NULL, at datetime NOT NULL, PRIMARY KEY  (id), UNIQUE KEY k (k), KEY shop (shop)) $c;" );
	if ( ! get_option( 'ww_st_from' ) ) update_option( 'ww_st_from', 'wovenwhale.com' === wp_parse_url( home_url(), PHP_URL_HOST ) ? '2027-01-02 19:23:00' : current_time( 'Y-m-d H:i:s' ), false );
	foreach ( wc_get_orders( array( 'status' => 'shipped', 'limit' => 300 ) ) as $o ) if ( $o instanceof WC_Order && ! $o->get_meta( '_ww_out' ) ) { $o->update_meta_data( '_ww_out', time() ); $o->save_meta_data(); }
	ww_st_last( true ); update_option( 'ww_st_db', '1' );
}
add_action( 'admin_init', 'ww_st_install' );
function ww_st_on() { return '1' === get_option( 'ww_st_db' ); }
/** Everything that is sold and counted: id => array( name, size, sku, quantity ). */
function ww_st_all() {
	static $r = null; if ( null !== $r ) return $r; $r = array();
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'private', 'draft' ), 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		if ( $p->is_type( 'variable' ) ) { foreach ( $p->get_children() as $i ) { $v = wc_get_product( $i ); if ( $v && true === $v->get_manage_stock() ) $r[ $i ] = array( $p->get_name(), ww_var_label( $v ), (string) $v->get_sku( 'edit' ), (int) $v->get_stock_quantity(), $p->get_id(), $p->get_status() ); } }
		elseif ( $p->managing_stock() ) $r[ $p->get_id() ] = array( $p->get_name(), '', (string) $p->get_sku(), (int) $p->get_stock_quantity(), $p->get_id(), $p->get_status() );
	}
	return $r;
}
function ww_st_last( $fresh = false ) { $m = get_option( 'ww_st_last' ); if ( $fresh || ! is_array( $m ) ) { $m = array_map( fn( $x ) => $x[3], ww_st_all() ); update_option( 'ww_st_last', $m, false ); } return $m; }
function ww_st_name( $id ) { $p = wc_get_product( $id ); return $p ? html_entity_decode( trim( get_the_title( $p->get_parent_id() ?: $p->get_id() ) . ' ' . ww_var_label( $p ) ) ) : "Product $id"; }

/* ---------- every change is written down ---------- */
function ww_st_why( $w = null ) { static $c = ''; if ( null !== $w ) $c = $w; return $c; }
function ww_st_log( $p ) {
	if ( ! ww_st_on() || ! $p->managing_stock() ) return; global $wpdb; $id = $p->get_stock_managed_by_id(); $m = ww_st_last(); $q = (int) get_post_meta( $id, '_stock', true ); $o = $m[ $id ] ?? null; if ( $o === $q ) return;
	$m[ $id ] = $q; update_option( 'ww_st_last', $m, false ); if ( null === $o ) $o = 0; $u = wp_get_current_user();
	$w = ww_st_why() ?: ( defined( 'REST_REQUEST' ) && REST_REQUEST ? 'Another app (Google Sheet or Shiprocket)' : ( wp_doing_cron() ? 'Automatic' : ( is_admin() ? 'Changed by hand in the product' : 'Website' ) ) );
	$wpdb->insert( ww_st_t( 'log' ), array( 'at' => current_time( 'mysql' ), 'pid' => $id, 'd' => $q - $o, 'q' => $q, 'why' => mb_substr( $w, 0, 190 ), 'who' => $u->exists() && current_user_can( 'edit_products' ) ? mb_substr( $u->display_name, 0, 60 ) : '' ) ); // phpcs:ignore
}
add_action( 'woocommerce_product_set_stock', 'ww_st_log' ); add_action( 'woocommerce_variation_set_stock', 'ww_st_log' );
/** Change the stock of one size by $d pieces. */
function ww_st_move( $id, $d, $why ) {
	$p = wc_get_product( $id ); if ( ! $p || ! $p->managing_stock() || ! $d ) return false; $w = ww_st_why(); ww_st_why( $why );
	$r = wc_update_product_stock( $p, abs( $d ), $d > 0 ? 'increase' : 'decrease' ); ww_st_why( $w ); return false !== $r && ! is_wp_error( $r );
}

/* ---------- website orders ---------- */
/** Has the parcel left? */
function ww_st_gone( $o ) { return (bool) $o->get_meta( '_ww_out' ) || $o->has_status( WW_GONE ) || (bool) $o->get_date_completed(); }
add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, $o ) {
	if ( ! ww_st_on() ) return;
	if ( in_array( $to, WW_GONE, true ) && ! $o->get_meta( '_ww_out' ) ) { $o->update_meta_data( '_ww_out', time() ); $o->save_meta_data(); }
	if ( 'rto' === $to ) ww_st_back_order( $o, 'RTO' );
	elseif ( 'cancelled' === $to && ww_st_gone( $o ) ) ww_st_back_order( $o, 'Cancelled after dispatch' );
	elseif ( in_array( $from, array( 'rto', 'cancelled' ), true ) && in_array( $to, array( 'shipped', 'completed', 'received' ), true ) ) { global $wpdb; foreach ( $o->get_items() as $i => $it ) $wpdb->delete( ww_st_t( 'back' ), array( 'k' => "web-$i", 'st' => 'wait' ) ); } // phpcs:ignore
}, 1, 4 );
/** Cancelled after dispatch: the piece is on the road, so the stock waits for it. */
add_filter( 'woocommerce_can_restore_order_stock', function ( $ok, $o ) { if ( $ok && ww_st_on() && ww_st_gone( $o ) ) { $o->add_order_note( 'Stock was not added back yet, because the parcel had already left. It waits in Woven Whale, Stock, Came back.' ); return false; } ww_st_why( 'Order ' . $o->get_order_number() . ' cancelled' ); return $ok; }, 20, 2 );
add_filter( 'woocommerce_can_reduce_order_stock', function ( $ok, $o ) { ww_st_why( 'Order ' . $o->get_order_number() ); return $ok; }, 20, 2 );
add_action( 'woocommerce_reduce_order_stock', fn() => ww_st_why( '' ), 99 ); add_action( 'woocommerce_restore_order_stock', fn() => ww_st_why( '' ), 99 );
add_filter( 'woocommerce_can_restock_refunded_items', function ( $ok, $o, $li ) { if ( ! $ok || ! ww_st_on() || ! ww_st_gone( $o ) ) return $ok; ww_st_back_order( $o, 'Refunded', array_filter( array_map( fn( $x ) => (int) ( $x['qty'] ?? 0 ), (array) $li ) ) ); return false; }, 20, 3 );
/** Put the pieces of an order on the "came back" list, once. $only: item id => quantity. */
function ww_st_back_order( $o, $why, $only = null ) {
	foreach ( $o->get_items() as $i => $it ) { if ( null !== $only && empty( $only[ $i ] ) ) continue; $p = $it->get_product(); if ( ! $p || ! $p->managing_stock() ) continue; ww_st_back( "web-$i", 'web', $o->get_order_number(), $p->get_stock_managed_by_id(), $only[ $i ] ?? $it->get_quantity(), $why ); }
}
function ww_st_back( $k, $shop, $ref, $pid, $q, $why ) {
	global $wpdb; $t = ww_st_t( 'back' ); $r = $wpdb->get_row( $wpdb->prepare( "SELECT id,st FROM $t WHERE k=%s", $k ) ); // phpcs:ignore
	if ( $r ) { if ( 'wait' === $r->st ) $wpdb->update( $t, array( 'why' => $why ), array( 'id' => $r->id ) ); return false; } // phpcs:ignore
	return (bool) $wpdb->insert( $t, array( 'k' => $k, 'shop' => $shop, 'ref' => (string) $ref, 'pid' => $pid, 'q' => max( 1, (int) $q ), 'why' => $why, 'at' => current_time( 'mysql' ) ) ); // phpcs:ignore
}
/** An exchange or return that the team approved. */
add_action( 'ww_req_status', function ( $o, $s, $r ) { if ( ww_st_on() && in_array( $s, array( 'ok', 'pickup', 'done' ), true ) ) ww_st_back_order( $o, ucfirst( $r['type'] ), empty( $r['ids'] ) ? null : array_map( fn( $i ) => ( $x = $o->get_item( $i ) ) ? $x->get_quantity() : 0, array_combine( $r['ids'], $r['ids'] ) ) ); }, 10, 3 );
function ww_st_waiting() { if ( ! ww_st_on() ) return 0; global $wpdb; return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ww_st_t( 'back' ) . " WHERE st='wait'" ); } // phpcs:ignore

/* ---------- orders of other shops ---------- */
/** Reads a report. Returns rows with: line, ref, sku, q, made, st (sold, cancelled, rto, return), got (date the piece reached us). */
function ww_st_read( $file ) {
	$h = fopen( $file, 'r' ); if ( ! $h ) return array( array(), 'The file could not be opened.' ); $a = fgets( $h ); $sep = substr_count( $a, "\t" ) > substr_count( $a, ',' ) ? "\t" : ( substr_count( $a, ';' ) > substr_count( $a, ',' ) ? ';' : ',' ); rewind( $h ); // phpcs:ignore
	$hd = array_map( fn( $x ) => trim( preg_replace( '/[^a-z0-9]+/', '_', strtolower( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $x ) ) ), '_' ), (array) fgetcsv( $h, 0, $sep, '"', '' ) ); $ix = array_flip( $hd );
	$c = function ( $l, ...$n ) use ( $ix ) { foreach ( $n as $k ) if ( isset( $ix[ $k ] ) && '' !== trim( (string) ( $l[ $ix[ $k ] ] ?? '' ) ) ) return trim( (string) $l[ $ix[ $k ] ] ); return ''; };
	$has = fn( ...$n ) => (bool) array_intersect( $n, $hd ); $day = function ( $s ) { $t = $s ? strtotime( str_replace( '/', '-', $s ) ) : 0; return $t && $t > strtotime( '2020-01-01' ) ? gmdate( 'Y-m-d H:i:s', $t ) : ''; };
	if ( ! $has( 'seller_sku_code', 'seller_sku', 'sku' ) ) { fclose( $h ); return array( array(), 'This file has no Seller SKU column. Please use MDirect_Orders_Report or MDirect_Returns_Report.' ); } // phpcs:ignore
	$o = array();
	while ( false !== ( $l = fgetcsv( $h, 0, $sep, '"', '' ) ) ) {
		$sku = $c( $l, 'seller_sku_code', 'seller_sku', 'sku' ); $ln = $c( $l, 'order_line_id', 'order_item_id' ); $ref = $c( $l, 'order_group_id', 'order_id_fk', 'order_id', 'order_release_id', 'store_order_id', 'seller_order_id', 'order_number' ); if ( ! $sku || ( ! $ln && ! $ref ) ) continue;
		$s = strtoupper( $c( $l, 'status', 'order_status' ) ); $rto = $day( $c( $l, 'order_rto_date', 'rto_creation_date' ) ); $ret = $day( $c( $l, 'return_created_date', 'return_creation_date' ) ); $can = $day( $c( $l, 'cancelled_on', 'canceled_on' ) ); $shp = $day( $c( $l, 'shipped_on', 'inscanned_on' ) ); $rs = strtoupper( $c( $l, 'return_status' ) );
		$st = 'sold'; if ( $rto || 'RTO' === $s ) $st = 'rto'; elseif ( $ret || 'RETURN' === $s ) $st = 'return'; elseif ( $can || in_array( $s, array( 'F', 'IC', 'CANCELLED', 'CANCELED' ), true ) ) $st = $shp ? 'rto' : 'cancelled';
		$o[] = array( 'line' => $ln ?: "$ref-$sku", 'ref' => $ref ?: $ln, 'sku' => $sku, 'q' => max( 1, (int) $c( $l, 'quantity', 'qty' ) ), 'made' => $day( $c( $l, 'created_on', 'order_created_date', 'order_date', 'purchase_date' ) ), 'st' => $st, 'pack' => $has( 'packed_on' ) ? ( $day( $c( $l, 'packed_on' ) ) ?: 'no' ) : '', 'got' => 'DLS' === $rs ? $day( $c( $l, 'lmdo_last_modified_on', 'return_delivered_date' ) ) : '' );
	}
	fclose( $h ); return array( $o, '' ); // phpcs:ignore
}
function ww_st_skus() { static $m = null; if ( null === $m ) { $m = array(); foreach ( ww_st_all() as $i => $x ) if ( $x[2] ) $m[ strtoupper( $x[2] ) ] = $i; foreach ( (array) get_option( 'ww_st_map', array() ) as $k => $v ) $m[ $k ] = (int) $v; } return $m; }
/** What one line of a report will do. Returns array( code, sentence ). */
function ww_st_plan( $shop, $r ) {
	global $wpdb; $from = (string) get_option( 'ww_st_from' ); $pid = $r['pid'] ?? ( ww_st_skus()[ strtoupper( $r['sku'] ) ] ?? 0 ); if ( ! $pid ) return array( 'who', 'SKU not found' );
	$k = "$shop-{$r['line']}"; $old = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ww_st_t( 'line' ) . ' WHERE k=%s', $k ) ); $b = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ww_st_t( 'back' ) . ' WHERE k=%s', $k ) ); // phpcs:ignore
	$shelf = ! $old && 'sold' === $r['st'] && ! empty( $r['pack'] ) && ( 'no' === $r['pack'] || $r['pack'] >= $from ); $new = $shelf || ! $old && ( ! $r['made'] || $r['made'] >= $from || substr( $r['made'], 0, 10 ) > substr( $from, 0, 10 ) );
	if ( in_array( $r['st'], array( 'rto', 'return' ), true ) ) { if ( $b ) return array( '', 'Already on the list' ); if ( $r['got'] && $r['got'] < $from ) return array( '', 'Came back before your count' ); return array( $new ? 'soldback' : 'back', ( $new ? 'Take ' . $r['q'] . ' out, then ' : '' ) . 'wait for it to come back' ); }
	if ( 'cancelled' === $r['st'] ) return $old && 'sold' === $old->st ? array( 'undo', 'Cancelled: add ' . $old->q . ' back' ) : array( '', 'Cancelled, nothing to do' );
	if ( $old ) return array( '', 'Already counted' ); return $new ? array( 'sold', 'Take ' . $r['q'] . ' out of stock' . ( $shelf && $r['made'] < $from ? ' (it was still on your shelf when you counted)' : '' ) ) : array( '', 'Before your count, already in it' );
}
function ww_st_apply( $shop, $r ) {
	global $wpdb; $p = ww_st_plan( $shop, $r ); $c = $p[0]; if ( ! $c || 'who' === $c ) return $c; $k = "$shop-{$r['line']}"; $pid = $r['pid'] ?? ww_st_skus()[ strtoupper( $r['sku'] ) ]; $nm = WW_SHOPS[ $shop ] ?? $shop; $t = ww_st_t( 'line' );
	if ( 'sold' === $c || 'soldback' === $c ) { if ( $wpdb->insert( $t, array( 'k' => $k, 'shop' => $shop, 'ref' => $r['ref'], 'pid' => $pid, 'q' => $r['q'], 'st' => 'sold', 'made' => $r['made'] ?: current_time( 'mysql' ), 'at' => current_time( 'mysql' ) ) ) ) ww_st_move( $pid, -$r['q'], "$nm order {$r['ref']}" ); } // phpcs:ignore
	if ( 'back' === $c || 'soldback' === $c ) { ww_st_back( $k, $shop, $r['ref'], $pid, $r['q'], 'rto' === $r['st'] ? 'RTO' : 'Return' ); $wpdb->update( $t, array( 'st' => $r['st'] ), array( 'k' => $k ) ); } // phpcs:ignore
	if ( 'undo' === $c ) { $o = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE k=%s", $k ) ); if ( $o && $wpdb->update( $t, array( 'st' => 'cancelled' ), array( 'id' => $o->id, 'st' => 'sold' ) ) ) ww_st_move( $o->pid, (int) $o->q, "$nm order {$r['ref']} cancelled" ); } // phpcs:ignore
	return $c;
}

/* ---------- the screen ---------- */
add_action( 'admin_menu', function () { $n = ww_st_waiting(); add_submenu_page( 'ww', 'Stock', 'Stock' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'edit_products', 'ww-stock', 'ww_st_screen', 2 ); }, 11 );
/** Forms of the screen. Returns array( type, text ). */
function ww_st_do() {
	global $wpdb; $do = sanitize_key( $_POST['ww_st'] ?? '' ); if ( ! $do || ! check_admin_referer( 'ww_stock' ) || ! current_user_can( 'edit_products' ) ) return null; $g = fn( $k ) => sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ); // phpcs:ignore
	$B = ww_st_t( 'back' );
	if ( in_array( $do, array( 'good', 'bad', 'had' ), true ) ) {
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $B WHERE id=%d", absint( $_POST['id'] ?? 0 ) ) ); if ( ! $r || ! $wpdb->update( $B, array( 'st' => $do, 'done' => current_time( 'mysql' ) ), array( 'id' => $r->id, 'st' => 'wait' ) ) ) return array( 'error', 'This one was already done.' ); // phpcs:ignore
		$s = ( 'web' === $r->shop ? 'Order' : ( WW_SHOPS[ $r->shop ] ?? $r->shop ) . ' order' ) . " {$r->ref}"; if ( 'good' === $do ) ww_st_move( $r->pid, (int) $r->q, "$s came back ({$r->why})" );
		return array( 'success', ww_st_name( $r->pid ) . ( 'good' === $do ? ": {$r->q} added to stock." : ( 'bad' === $do ? ': marked damaged. Stock stays the same.' : ': was already in your count. Stock stays the same.' ) ) );
	}
	if ( 'file' === $do ) {
		$shop = isset( WW_SHOPS[ $g( 'shop' ) ] ) ? $g( 'shop' ) : 'myntra'; $f = $_FILES['f'] ?? null; if ( ! $f || $f['error'] || $f['size'] > 8e6 ) return array( 'error', 'Please choose the report file (CSV).' ); // phpcs:ignore
		if ( str_starts_with( (string) file_get_contents( $f['tmp_name'], false, null, 0, 4 ), 'PK' ) ) return array( 'error', 'This is an Excel file. Please save it as CSV first.' ); // phpcs:ignore
		list( $rows, $err ) = ww_st_read( $f['tmp_name'] ); if ( $err ) return array( 'error', $err ); if ( ! $rows ) return array( 'error', 'There are no orders in this file.' ); set_transient( 'ww_st_up_' . get_current_user_id(), array( $shop, $rows ), HOUR_IN_SECONDS ); return array( 'up', '' );
	}
	if ( 'map' === $do || 'apply' === $do ) {
		$u = get_transient( 'ww_st_up_' . get_current_user_id() ); if ( ! $u ) return array( 'error', 'Please choose the file again.' );
		if ( 'map' === $do ) { $m = (array) get_option( 'ww_st_map', array() ); foreach ( (array) ( $_POST['m'] ?? array() ) as $k => $v ) if ( absint( $v ) ) $m[ strtoupper( sanitize_text_field( wp_unslash( $k ) ) ) ] = absint( $v ); update_option( 'ww_st_map', $m, false ); return array( 'up', '' ); } // phpcs:ignore
		$n = array(); foreach ( $u[1] as $r ) { $c = ww_st_apply( $u[0], $r ); $n[ $c ] = ( $n[ $c ] ?? 0 ) + 1; } delete_transient( 'ww_st_up_' . get_current_user_id() );
		update_option( 'ww_st_seen_' . $u[0], current_time( 'mysql' ), false ); $s = ( $n['sold'] ?? 0 ) + ( $n['soldback'] ?? 0 ); $k = ( $n['back'] ?? 0 ) + ( $n['soldback'] ?? 0 );
		return array( 'success', "Done. New orders taken out of stock: $s. Put on the came back list: $k. Cancelled and added back: " . ( $n['undo'] ?? 0 ) . '.' . ( empty( $n['who'] ) ? '' : " Not done, SKU unknown: {$n['who']}." ) );
	}
	if ( 'hand' === $do ) {
		$id = absint( $_POST['pid'] ?? 0 ); $q = absint( $_POST['q'] ?? 0 ); $w = $g( 'why' ); $ref = $g( 'ref' ); $shop = $g( 'shop' ); if ( ! $q || $q > 500 || ! isset( ww_st_all()[ $id ] ) ) return array( 'error', 'Please choose the product and the number of pieces.' );
		if ( 'order' === $w ) { if ( ! $ref || ! isset( WW_SHOPS[ $shop ] ) ) return array( 'error', 'Please choose the shop and type the order number.' ); $r = array( 'line' => "$ref-$id", 'ref' => $ref, 'sku' => '', 'pid' => $id, 'q' => $q, 'made' => current_time( 'mysql' ), 'st' => 'sold', 'got' => '' ); return 'sold' === ww_st_apply( $shop, $r ) ? array( 'success', ww_st_name( $id ) . ": $q taken out for " . WW_SHOPS[ $shop ] . " order $ref." ) : array( 'error', 'This order is already entered.' ); }
		if ( 'back' === $w ) { ww_st_back( 'hand-' . wp_generate_password( 10, false ), isset( WW_SHOPS[ $shop ] ) ? $shop : 'web', $ref, $id, $q, 'Entered by hand' ); return array( 'success', ww_st_name( $id ) . ' is on the came back list.' ); }
		$L = array( 'new' => array( 1, 'New pieces arrived' ), 'swap' => array( -1, 'Sent as an exchange' ), 'sale' => array( -1, 'Sold offline' ), 'bad' => array( -1, 'Damaged or lost' ), 'use' => array( -1, 'Photo shoot, sample or gift' ) ); if ( ! isset( $L[ $w ] ) ) return array( 'error', 'Please choose what happened.' );
		if ( $L[ $w ][0] < 0 && ww_st_all()[ $id ][3] < $q ) return array( 'error', 'There are only ' . ww_st_all()[ $id ][3] . ' pieces of this size.' );
		ww_st_move( $id, $L[ $w ][0] * $q, $L[ $w ][1] . ( $ref ? " ($ref)" : '' ) ); return array( 'success', ww_st_name( $id ) . ': ' . ( $L[ $w ][0] > 0 ? "$q added." : "$q taken out." ) );
	}
	if ( 'count' === $do ) {
		$n = 0; $d = 0; $in = json_decode( wp_unslash( $_POST['c'] ?? '' ), true ); // phpcs:ignore
		foreach ( (array) $in as $id => $x ) { if ( ! is_array( $x ) || ! isset( ww_st_all()[ $id ] ) || ! is_numeric( $x[0] ?? '' ) || $x[0] < 0 || $x[0] > 9999 ) continue; $n++; $c = (int) $x[0] - (int) $x[1]; if ( $c ) { ww_st_move( (int) $id, $c, 'Count: ' . (int) $x[0] . ' found, ' . (int) $x[1] . ' expected' ); $d++; } }
		if ( $n && ! empty( $_POST['full'] ) ) update_option( 'ww_st_from', preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $g( 'start' ) ) ? $g( 'start' ) : current_time( 'mysql' ), false );
		return $n ? array( 'success', "$n sizes counted, $d corrected." ) : array( 'error', 'No number was typed.' );
	}
	return null;
}
function ww_st_pick( $n, $sel = 0 ) { $h = '<select name="' . esc_attr( $n ) . '" class="ss"><option value="">Choose the product and size</option>'; foreach ( ww_st_all() as $i => $x ) $h .= "<option value=\"$i\"" . selected( $sel, $i, false ) . '>' . esc_html( trim( "$x[0]  $x[1]" ) . " ($x[3] now)" ) . '</option>'; return $h . '</select>'; }
function ww_st_screen() {
	ww_st_install(); global $wpdb; $m = ww_st_do(); $tab = sanitize_key( $_GET['t'] ?? 'now' ); if ( $m && 'up' === $m[0] ) $tab = 'shops'; $U = fn( $t ) => admin_url( "admin.php?page=ww-stock&t=$t" ); // phpcs:ignore
	$A = array(); foreach ( ww_st_all() as $i => $x ) { $q = ( $z = wc_get_product( $i ) ) ? (int) $z->get_stock_quantity() : $x[3]; $x[3] = $q; $A[ $i ] = $x; } $w = ww_st_waiting(); $B = ww_st_t( 'back' ); $G = ww_st_t( 'log' ); $L = ww_st_t( 'line' );
	$T = array( 'now' => 'Stock now', 'back' => 'Came back' . ( $w ? " ($w)" : '' ), 'shops' => 'Myntra and others', 'hand' => 'Add or take out', 'count' => 'Count', 'log' => 'History' ); $nf = wp_nonce_field( 'ww_stock', '_wpnonce', true, false );
	echo '<div class="wrap wst"><h1>Stock</h1>'; if ( $m && $m[1] ) printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $m[0] ), esc_html( $m[1] ) );
	echo '<nav class="nav-tab-wrapper">'; foreach ( $T as $k => $l ) printf( '<a class="nav-tab%s" href="%s">%s</a>', $k === $tab ? ' nav-tab-active' : '', esc_url( $U( $k ) ), esc_html( $l ) ); echo '</nav>';
	$nm = fn( $i ) => isset( $A[ $i ] ) ? '<b>' . esc_html( $A[ $i ][0] ) . '</b> ' . esc_html( $A[ $i ][1] ) : esc_html( ww_st_name( $i ) ); $sh = fn( $s ) => 'web' === $s ? 'Website' : ( WW_SHOPS[ $s ] ?? $s ); $dt = fn( $d ) => esc_html( gmdate( 'j M, H:i', strtotime( "$d UTC" ) ) );
	if ( 'now' === $tab ) {
		$P = array(); foreach ( $A as $i => $x ) $P[ $x[4] ][ $i ] = $x; $road = (int) $wpdb->get_var( "SELECT SUM(q) FROM $B WHERE st='wait'" ); // phpcs:ignore
		echo '<div class="tl"><p><b>' . (int) array_sum( array_map( fn( $x ) => max( 0, $x[3] ), $A ) ) . '</b>pieces in stock</p><p><b>' . count( array_filter( $A, fn( $x ) => $x[3] > 0 && $x[3] <= 2 ) ) . '</b>sizes with only 1 or 2</p><p><b>' . count( array_filter( $A, fn( $x ) => $x[3] <= 0 ) ) . '</b>sizes sold out</p><p><b>' . $road . '</b>pieces on the way back</p></div>'; // phpcs:ignore
		echo '<p class="fl"><input type="search" id="stq" placeholder="Find a product or SKU"> <label><input type="checkbox" id="stl"> Only low or sold out</label></p><table class="widefat striped stt"><thead><tr><th>Product</th><th>Sizes</th><th>Total</th></tr></thead><tbody>';
		foreach ( $P as $pid => $v ) { $s = ''; $low = 0; $sk = ''; foreach ( $v as $x ) { $c = $x[3] <= 0 ? 'z' : ( $x[3] <= 2 ? 'l' : '' ); if ( $c ) $low = 1; $s .= "<span class=\"sz $c\">" . esc_html( $x[1] ?: 'One size' ) . " <b>$x[3]</b></span>"; $sk .= " $x[2]"; } $f = reset( $v ); printf( '<tr data-s="%s" data-l="%d"><td><a href="%s">%s</a>%s</td><td>%s</td><td><b>%d</b></td></tr>', esc_attr( strtolower( "$f[0]$sk" ) ), $low, esc_url( (string) get_edit_post_link( $pid ) ), esc_html( $f[0] ), 'publish' === $f[5] ? '' : ' <small>(not on the website)</small>', $s, array_sum( array_column( $v, 3 ) ) ); } // phpcs:ignore
		echo '</tbody></table><script>{const q=document.getElementById("stq"),l=document.getElementById("stl"),f=()=>document.querySelectorAll(".stt tbody tr").forEach(r=>r.hidden=!(r.dataset.s.includes(q.value.toLowerCase().trim())&&(!l.checked||r.dataset.l==="1")));q.oninput=l.onchange=f}</script>';
	} elseif ( 'back' === $tab ) {
		echo '<p>These parcels are coming back to you: RTO, returns, exchanges, and orders cancelled after dispatch. <b>Press a button only when you hold the piece in your hand.</b></p>'; $R = $wpdb->get_results( "SELECT * FROM $B WHERE st='wait' ORDER BY at DESC LIMIT 300" ); // phpcs:ignore
		echo '<table class="widefat striped"><thead><tr><th>Piece</th><th>From</th><th>Why</th><th>What did you find?</th></tr></thead><tbody>'; if ( ! $R ) echo '<tr><td colspan="4">Nothing is on the way back.</td></tr>';
		foreach ( $R as $r ) printf( '<tr><td>%s%s</td><td>%s %s</td><td>%s<br><small>%s</small></td><td><form method="post">%s<input type="hidden" name="id" value="%d"><button class="button button-primary" name="ww_st" value="good">Good, add to stock</button> <button class="button" name="ww_st" value="bad">Damaged</button> <button class="button-link" name="ww_st" value="had">Already in my count</button></form></td></tr>', $nm( $r->pid ), $r->q > 1 ? ' x ' . (int) $r->q : '', esc_html( $sh( $r->shop ) ), esc_html( $r->ref ), esc_html( $r->why ), $dt( $r->at ), $nf, (int) $r->id ); echo '</tbody></table>'; // phpcs:ignore
		$D = $wpdb->get_results( "SELECT * FROM $B WHERE st<>'wait' ORDER BY done DESC LIMIT 15" ); if ( $D ) { echo '<h2>Done</h2><ul class="dn">'; foreach ( $D as $r ) echo '<li>' . $nm( $r->pid ) . ', ' . esc_html( $sh( $r->shop ) . " $r->ref: " . array( 'good' => 'added to stock', 'bad' => 'damaged', 'had' => 'was in the count' )[ $r->st ] ) . ' <small>' . $dt( $r->done ) . '</small></li>'; echo '</ul>'; } // phpcs:ignore
	} elseif ( 'shops' === $tab ) {
		$u = get_transient( 'ww_st_up_' . get_current_user_id() );
		if ( $m && 'up' === $m[0] && $u ) {
			$miss = array(); $n = 0; $t = ''; $skip = array(); foreach ( $u[1] as $r ) { $p = ww_st_plan( $u[0], $r ); if ( 'who' === $p[0] ) $miss[ strtoupper( $r['sku'] ) ] = 1; if ( ! $p[0] ) { $skip[ $p[1] ] = ( $skip[ $p[1] ] ?? 0 ) + 1; continue; } $n++; $i = ww_st_skus()[ strtoupper( $r['sku'] ) ] ?? 0; $t .= '<tr><td>' . esc_html( $r['ref'] ) . '<br><small>' . ( $r['made'] ? esc_html( gmdate( 'j M', strtotime( $r['made'] . ' UTC' ) ) ) : '' ) . '</small></td><td>' . ( $i ? $nm( $i ) : esc_html( $r['sku'] ) ) . '</td><td>' . esc_html( $p[1] ) . '</td></tr>'; }
			echo '<h2>' . esc_html( $sh( $u[0] ) ) . ': please check</h2><p>' . count( $u[1] ) . ' lines in the file, ' . (int) $n . ' need something.'; foreach ( $skip as $k => $v ) echo '<br>' . esc_html( "$k: $v" ); echo '</p>';
			if ( $miss ) { echo '<form method="post" class="box"><p><b>These SKUs are not on your website.</b> Choose the right size once; I remember it.</p>' . $nf; foreach ( array_keys( $miss ) as $k ) echo '<p><label>' . esc_html( $k ) . '<br>' . ww_st_pick( "m[$k]" ) . '</label></p>'; echo '<button class="button button-primary" name="ww_st" value="map">Remember these</button></form>'; } // phpcs:ignore
			if ( $n ) echo '<table class="widefat striped"><thead><tr><th>Order</th><th>Piece</th><th>What will happen</th></tr></thead><tbody>' . $t . '</tbody></table>'; // phpcs:ignore
			echo '<form method="post"><p>' . $nf . '<button class="button button-primary button-hero" name="ww_st" value="apply">Yes, do this</button> <a href="' . esc_url( $U( 'shops' ) ) . '">Cancel</a></p></form>'; // phpcs:ignore
		} else {
			echo '<div class="box"><h2>Add a report</h2><form method="post" enctype="multipart/form-data">' . $nf . '<p><label>Shop <select name="shop">'; foreach ( WW_SHOPS as $k => $l ) echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; echo '</select></label> <input type="file" name="f" accept=".csv,.txt" required> <button class="button button-primary" name="ww_st" value="file">Check the file</button></p></form>'; // phpcs:ignore
			$se = get_option( 'ww_st_seen_myntra' ); echo '<p>Last Myntra report: <b>' . ( $se ? $dt( $se ) : 'none yet' ) . '</b></p><p><b>Where is it in Myntra?</b> Partner Portal, Reports, Operational Reports. Choose MYNTRA, MDirect, then <b>MDirect_Orders_Report</b> for new orders and <b>MDirect_Returns_Report</b> for returns and RTO. It takes a few minutes. The same file can be added again without harm: every order counts once.</p></div>'; // phpcs:ignore
			$R = $wpdb->get_results( "SELECT * FROM $L ORDER BY id DESC LIMIT 60" ); echo '<h2>Orders from other shops</h2><table class="widefat striped"><thead><tr><th>Shop</th><th>Order</th><th>Piece</th><th>Status</th></tr></thead><tbody>'; if ( ! $R ) echo '<tr><td colspan="4">None yet.</td></tr>'; foreach ( $R as $r ) echo '<tr><td>' . esc_html( $sh( $r->shop ) ) . '</td><td>' . esc_html( $r->ref ) . '<br><small>' . $dt( $r->made ) . '</small></td><td>' . $nm( $r->pid ) . ( $r->q > 1 ? ' x ' . (int) $r->q : '' ) . '</td><td>' . esc_html( array( 'sold' => 'Sold', 'cancelled' => 'Cancelled', 'rto' => 'RTO', 'return' => 'Return' )[ $r->st ] ?? $r->st ) . '</td></tr>'; echo '</tbody></table>'; // phpcs:ignore
		}
	} elseif ( 'hand' === $tab ) {
		echo '<form method="post" class="box">' . $nf . '<p><label>What happened?<br><select name="why" id="hw"><option value="order">Order from another shop (take out)</option><option value="new">New pieces arrived (add)</option><option value="swap">Sent as an exchange (take out)</option><option value="sale">Sold offline (take out)</option><option value="bad">Damaged or lost (take out)</option><option value="use">Photo shoot, sample or gift (take out)</option><option value="back">A piece is on its way back (wait for it)</option></select></label></p><p><label>Product and size<br>' . ww_st_pick( 'pid' ) . '</label></p><p><label>Pieces<br><input type="number" name="q" value="1" min="1" max="500"></label></p><p><label>Shop<br><select name="shop"><option value="">None</option>'; foreach ( WW_SHOPS as $k => $l ) echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; echo '</select></label></p><p><label>Order number or note<br><input type="text" name="ref" maxlength="50"></label></p><p><button class="button button-primary button-hero" name="ww_st" value="hand">Save</button></p></form>'; // phpcs:ignore
	} elseif ( 'count' === $tab ) {
		echo '<p>Type only what you counted. Leave a size empty if you did not count it. Orders that come in while you count are handled. Last full count: <b>' . $dt( get_option( 'ww_st_from' ) ) . '</b></p><form method="post" id="cf">' . $nf . '<input type="hidden" name="c"><input type="hidden" name="start" value="' . esc_attr( current_time( 'mysql' ) ) . '"><table class="widefat striped ct"><thead><tr><th>Product</th><th>Size</th><th>Now</th><th>Counted</th></tr></thead><tbody>'; // phpcs:ignore
		foreach ( $A as $i => $x ) printf( '<tr><td>%s</td><td>%s</td><td>%d</td><td><input type="number" min="0" max="9999" inputmode="numeric" data-i="%d" data-q="%d" aria-label="%s"></td></tr>', esc_html( $x[0] ), esc_html( $x[1] ), $x[3], $i, $x[3], esc_attr( "$x[0] $x[1]" ) );
		echo '</tbody></table><p><label><input type="checkbox" name="full" value="1"> I counted everything. Shop orders from before today are then already inside this count.</label></p><p class="sv"><button class="button button-primary button-hero" name="ww_st" value="count">Save the count</button></p></form><script>document.getElementById("cf").addEventListener("submit",e=>{const o={};e.target.querySelectorAll("[data-i]").forEach(i=>{if(i.value!=="")o[i.dataset.i]=[+i.value,+i.dataset.q]});e.target.elements.c.value=JSON.stringify(o)})</script>';
	} else {
		$R = $wpdb->get_results( "SELECT * FROM $G ORDER BY id DESC LIMIT 400" ); echo '<p>Every change since this screen started, newest first.</p><table class="widefat striped"><thead><tr><th>When</th><th>Piece</th><th>Change</th><th>Then</th><th>Why</th></tr></thead><tbody>'; if ( ! $R ) echo '<tr><td colspan="5">No change yet.</td></tr>'; // phpcs:ignore
		foreach ( $R as $r ) printf( '<tr><td>%s</td><td>%s</td><td><b class="%s">%s</b></td><td>%d</td><td>%s%s</td></tr>', $dt( $r->at ), $nm( $r->pid ), $r->d > 0 ? 'up' : 'dw', ( $r->d > 0 ? '+' : '' ) . (int) $r->d, (int) $r->q, esc_html( $r->why ), $r->who ? '<br><small>' . esc_html( $r->who ) . '</small>' : '' ); echo '</tbody></table>'; // phpcs:ignore
	}
	echo '</div><style>.wst{max-width:1080px}.wst .nav-tab-wrapper{margin:12px 0 18px}.wst td,.wst th{vertical-align:middle;font-size:14px}.tl{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.tl p{margin:0;padding:16px 18px;background:#fff;border:1px solid #dcdcde;border-radius:10px;color:#50575e}.tl b{display:block;font-size:30px;line-height:1.1;color:#1d2327;font-weight:600}.fl{margin:18px 0 10px}.fl input[type=search]{width:280px;max-width:100%}.sz{display:inline-block;margin:2px 5px 2px 0;padding:4px 10px;border-radius:6px;background:#f0f6ee}.sz.l{background:#fcefd2}.sz.z{background:#f6dfdc}.box{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:8px 20px;max-width:760px}.box select,.box input[type=text]{min-width:min(360px,100%);max-width:100%}.up{color:#1a6b3c}.dw{color:#a3301f}.ct input{width:84px}.ct tr:focus-within td{background:#f0f6fc}.wst .sv{position:sticky;bottom:0;background:#f0f0f1;padding:10px 0;margin:0}@media(max-width:782px){.tl{grid-template-columns:1fr 1fr}.wst table{display:block;overflow-x:auto}}</style>';
}
