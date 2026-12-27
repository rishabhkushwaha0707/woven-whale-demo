<?php
/** Snippets (WPCode) written for the old Flatsome design. They are switched off when this theme starts, and on again if the old theme comes back. Nothing is deleted. */
defined( 'ABSPATH' ) || exit;
const WW_OLD_CODE = array(
	10474 => 'GA4 sections and select_item. This theme sends it', 10475 => 'GA4 view_item, view_item_list, add_to_cart. This theme sends it', 10476 => 'GA4 add_to_cart, second copy. This theme sends it',
	10456 => 'Old product page parts', 10457 => 'Old product page design', 10458 => 'Old offers box', 10459 => 'Old offers box design', 10460 => 'Old cross-sell', 10461 => 'Old cross-sell design', 9942 => 'Old size guide', 9943 => 'Old size guide design',
	9387 => 'Old bag message', 9388 => 'Old bag message design', 11060 => 'Old coupon note', 10537 => 'Old quantity box design', 10464 => 'Hides the old short description', 11584 => 'Old photo loading fix', 11599 => 'Old banner loading fix', 11577 => 'Ultimate Member files. This theme leaves them out',
);
const WW_KEEP_CODE = array( 11626 => 'Loads Fastrr only where needed', 11237 => 'Meta pixel starts faster', 11127 => 'Hides PHP notices from customers', 9467 => 'Bulk orders from your Google Sheet' );
function ww_old_status() { global $wpdb; $r = array(); foreach ( $wpdb->get_results( "SELECT ID, post_title, post_status FROM $wpdb->posts WHERE post_type='wpcode' AND ID IN (" . implode( ',', array_map( 'intval', array_merge( array_keys( WW_OLD_CODE ), array_keys( WW_KEEP_CODE ) ) ) ) . ')' ) as $x ) $r[ (int) $x->ID ] = $x; return $r; } // phpcs:ignore
function ww_old_set( $ids, $to ) {
	global $wpdb; $n = 0; foreach ( $ids as $id ) { $n += (int) $wpdb->update( $wpdb->posts, array( 'post_status' => $to ), array( 'ID' => (int) $id, 'post_type' => 'wpcode' ) ); clean_post_cache( (int) $id ); } // phpcs:ignore
	if ( function_exists( 'wpcode' ) && isset( wpcode()->cache ) && method_exists( wpcode()->cache, 'cache_all_loaded_snippets' ) ) wpcode()->cache->cache_all_loaded_snippets();
	do_action( 'litespeed_purge_all' ); return $n;
}
function ww_old_off() { $on = array(); foreach ( ww_old_status() as $id => $x ) if ( isset( WW_OLD_CODE[ $id ] ) && 'publish' === $x->post_status ) $on[] = $id; if ( ! $on ) return 0; update_option( 'ww_old_code', array_values( array_unique( array_merge( (array) get_option( 'ww_old_code', array() ), $on ) ) ), false ); return ww_old_set( $on, 'draft' ); }
function ww_old_on() { $ids = (array) get_option( 'ww_old_code', array() ); if ( ! $ids ) return 0; $n = ww_old_set( $ids, 'publish' ); delete_option( 'ww_old_code' ); return $n; }
add_action( 'after_switch_theme', 'ww_old_off' );
add_action( 'switch_theme', 'ww_old_on' );
function ww_old_card() {
	if ( isset( $_POST['ww_oc'] ) && check_admin_referer( 'ww_oc' ) && current_user_can( 'manage_options' ) ) { 'off' === $_POST['ww_oc'] ? ww_old_off() : ww_old_on(); }
	$s = ww_old_status(); if ( ! $s ) return; $on = array_filter( $s, fn( $x ) => isset( WW_OLD_CODE[ (int) $x->ID ] ) && 'publish' === $x->post_status );
	echo '<div class="card" id="ww-oc"><h2>Old code snippets</h2><p>These were written for the old design. They go off by themselves when this theme starts, and on again if you go back to the old theme. Nothing is deleted.</p><p><b>' . ( $on ? count( $on ) . ' old snippets are still on.' : 'All old snippets are off.' ) . '</b></p>';
	if ( current_user_can( 'manage_options' ) ) { echo '<form method="post" action="#ww-oc">'; wp_nonce_field( 'ww_oc' ); echo $on ? '<button class="button button-primary" name="ww_oc" value="off">Switch the old ones off</button>' : ( get_option( 'ww_old_code' ) ? '<button class="button" name="ww_oc" value="on">Switch them on again</button>' : '' ); echo '</form>'; }
	echo '<details style="margin-top:12px"><summary>See the list</summary><table>'; foreach ( WW_KEEP_CODE + WW_OLD_CODE as $id => $w ) if ( isset( $s[ $id ] ) ) echo '<tr><td>' . esc_html( $w ) . '</td><td>' . ( isset( WW_KEEP_CODE[ $id ] ) ? 'Keep' : 'Not needed' ) . ', now ' . ( 'publish' === $s[ $id ]->post_status ? 'on' : 'off' ) . '</td></tr>'; echo '</table></details></div>';
}
