<?php
/** Google and sharing: fills gaps only. What you type in the Yoast SEO box always wins. */
defined( 'ABSPATH' ) || exit;
function ww_short( $t, $n = 155 ) { $t = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '/<!--.*?-->|\[[^\]]*\]/s', ' ', ww_tok( str_replace( array( '</h1>', '</h2>', '</p>' ), array( '. ', '. ', ' ' ), $t ) ) ) ) ) ) ); $t = str_replace( array( '?.', '..' ), array( '?', '.' ), $t ); return mb_strlen( $t ) <= $n ? $t : rtrim( mb_substr( $t, 0, mb_strrpos( mb_substr( $t, 0, $n ), ' ' ) ), ' ,.' ) . '…'; }
function ww_desc( $d = '' ) {
	if ( trim( (string) $d ) ) return $d;
	if ( is_front_page() ) return 'Handwoven and handcrafted shirts and kurtas for men in ikat, jamdani, zari, kalamkari and linen. Made in India. Free delivery from ' . ww_tok( '{free}' ) . '.';
	if ( is_product() ) { $i = ww_info( get_post_field( 'post_name' ), get_the_ID() ); return ww_short( ( $i['desc'] ?? '' ) ?: get_the_excerpt() ?: get_the_title() . ' by Woven Whale. Made in India.' ); }
	if ( ww_is_list() && ! is_search() ) { $l = ww_list_page(); $n = $l && $l[0] ? ( ww_cats()[ $l[0] ][0] ?? '' ) : ( is_tax() ? single_term_title( '', false ) : ( is_shop() ? 'Shirts, kurtas and trousers' : get_the_title( get_queried_object_id() ) ) ); $n = trim( html_entity_decode( (string) $n, ENT_QUOTES, 'UTF-8' ) ); if ( '' === $n || preg_match( '/^(uncategori[sz]ed|men|men.?s clothing|shop.*|sale|clearance)$/iu', $n ) ) $n = 'Shirts, kurtas and trousers'; $n = ucfirst( $n ) . ( preg_match( '/\b(men|mens|men.s)\b/iu', $n ) ? '' : ' for men' );
		return ww_short( $n . ' by Woven Whale. Indian cloth, made into clothes for every day. Free delivery from ' . ww_tok( '{free}' ) . ', cash on delivery, exchange within ' . ww_tok( '{days}' ) . ' days.' ); }
	if ( is_page() && ! is_cart() && ! is_checkout() && ! is_account_page() ) return ww_short( get_post_field( 'post_content', get_queried_object_id() ) );
	return $d;
}
add_filter( 'wpseo_metadesc', 'ww_desc', 20 ); add_filter( 'wpseo_opengraph_desc', 'ww_desc', 20 );
/* A photo when a link to the homepage or a list is shared on WhatsApp. */
add_action( 'wpseo_add_opengraph_images', function ( $c ) {
	if ( ! is_front_page() && ! ww_is_list() ) return; if ( method_exists( $c, 'has_images' ) && $c->has_images() ) return;
	$l = ww_list_page(); $x = ww_pick( $l && $l[0] ? fn( $p ) => ww_in_cat( $p, $l[0] ) : null, 'sales', 1 ); if ( $x && ( $u = wp_get_attachment_image_url( $x[0]['i'], 'large' ) ) ) $c->add_image( $u );
} );
/* Pages with the names of team members help only attackers. */
add_action( 'template_redirect', function () { if ( is_author() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; } }, 1 );
/* The page is called “Checkout 1” in wp-admin; customers see “Checkout”. */
add_filter( 'wpseo_title', fn( $t ) => is_checkout() ? preg_replace( '/^Checkout \d+/', 'Checkout', $t ) : $t );
