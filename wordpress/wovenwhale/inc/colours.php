<?php
/** The same design in other colours. Each colour is its own product; the product pages lead to each other. */
defined( 'ABSPATH' ) || exit;

/** Ids of the group this product is in, itself included. */
function ww_group( $id ) {
	foreach ( (array) ww_v( 'product', 'group', 'rows' ) as $r ) { $l = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) ( $r['ids'] ?? '' ) ) ) ) ) ); if ( in_array( (int) $id, $l, true ) ) return $l; }
	return array();
}
/** Colours to show. The colour's name is what is different in the product names: "Mauve Cobalt ..." and "Mauve Salmon ..." give Cobalt and Salmon. */
function ww_siblings( $id ) {
	static $c = array(); if ( isset( $c[ $id ] ) ) return $c[ $id ]; $o = array();
	foreach ( ww_group( $id ) as $x ) { $p = wc_get_product( $x ); if ( $p && 'publish' === $p->get_status() && 'hidden' !== $p->get_catalog_visibility() ) $o[ $x ] = $p; }
	if ( count( $o ) < 2 || ! isset( $o[ $id ] ) ) return $c[ $id ] = array();
	$w = array_map( fn( $p ) => preg_split( '/\s+/', trim( html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ) ) ), $o ); $all = array_intersect( ...array_values( array_map( fn( $l ) => array_map( 'mb_strtolower', $l ), $w ) ) ); $r = array();
	foreach ( $o as $x => $p ) { $n = implode( ' ', array_filter( $w[ $x ], fn( $t ) => ! in_array( mb_strtolower( $t ), $all, true ) ) ); $r[ $x ] = array( 'n' => $n ?: ( $p->get_attribute( 'colour' ) ?: $p->get_name() ), 'u' => $p->get_permalink(), 'im' => $p->get_image_id(), 'in' => ww_can( $p ) ); }
	return $c[ $id ] = $r;
}
function ww_swatches( $id, $word ) {
	$l = ww_siblings( $id ); if ( ! $l ) return '';
	$h = '<div class="szp cg"><div class="szh"><h2>' . ww_t( $word ) . '</h2><span class="soft" id="cgn">' . esc_html( $l[ $id ]['n'] ) . '</span></div><ul>';
	foreach ( $l as $x => $s ) { $me = $x === $id; $t = $s['n'] . ( $s['in'] ? '' : ', sold out' ); $h .= '<li><a href="' . esc_url( $s['u'] ) . '" title="' . esc_attr( $t ) . '" data-cn="' . esc_attr( $t ) . '"' . ( $me ? ' aria-current="true"' : '' ) . ( $s['in'] ? '' : ' class="out"' ) . '>' . wp_get_attachment_image( $s['im'], 'ww_card', false, array( 'alt' => $t, 'sizes' => '56px', 'loading' => 'eager' ) ) . '</a></li>'; }
	return $h . '</ul></div>';
}
/* A colour that sells out or comes back changes the pages of the others too. */
$ww_cg = function ( $id ) { $p = wc_get_product( $id ); if ( ! $p ) return; $id = $p->get_parent_id() ?: $p->get_id(); foreach ( ww_group( $id ) as $x ) if ( $x !== $id ) do_action( 'litespeed_purge_post', $x ); };
add_action( 'woocommerce_product_set_stock_status', $ww_cg ); add_action( 'woocommerce_variation_set_stock_status', $ww_cg ); add_action( 'woocommerce_update_product', $ww_cg );
