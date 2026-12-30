<?php
/** Google and sharing: fills gaps only. What you type in the Yoast SEO box always wins. */
defined( 'ABSPATH' ) || exit;
function ww_short( $t, $n = 155 ) { $t = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '/<!--.*?-->|\[[^\]]*\]/s', ' ', ww_tok( str_replace( array( '</h1>', '</h2>', '</p>' ), array( '. ', '. ', ' ' ), $t ) ) ) ) ) ) ); $t = str_replace( array( '?.', '..' ), array( '?', '.' ), $t ); return mb_strlen( $t ) <= $n ? $t : rtrim( mb_substr( $t, 0, mb_strrpos( mb_substr( $t, 0, $n ), ' ' ) ), ' ,.' ) . '…'; }
function ww_desc( $d = '' ) {
	if ( trim( (string) $d ) ) return $d;
	if ( is_front_page() ) return 'Handwoven and handcrafted shirts and kurtas for men in ikat, jamdani, zari, kalamkari and linen. Made in India. Free delivery from ' . ww_tok( '{free}' ) . '.';
	if ( is_product() ) { $i = ww_info( get_post_field( 'post_name' ), get_the_ID() ); return ww_short( ( $i['desc'] ?? '' ) ?: get_the_excerpt() ?: get_the_title() . ' by Woven Whale. Made in India.' ); }
	if ( ww_is_list() && ! is_search() ) { $l = ww_list_page(); $n = $l && $l[0] ? ( ww_cats()[ $l[0] ][0] ?? '' ) : ( is_tax() ? single_term_title( '', false ) : ( is_shop() ? 'Shirts and kurtas' : get_the_title( get_queried_object_id() ) ) ); $n = trim( html_entity_decode( (string) $n, ENT_QUOTES, 'UTF-8' ) ); if ( '' === $n || preg_match( '/^(uncategori[sz]ed|men|men.?s clothing|shop.*|sale|clearance)$/iu', $n ) ) $n = 'Shirts and kurtas'; $n = ucfirst( $n ) . ( preg_match( '/\b(men|mens|men.s)\b/iu', $n ) ? '' : ' for men' );
		return ww_short( $n . ' by Woven Whale. Indian cloth, made into clothes for every day. Free delivery from ' . ww_tok( '{free}' ) . ', cash on delivery.' ); }
	if ( is_page() && ! is_cart() && ! is_checkout() && ! is_account_page() ) return ww_short( get_post_field( 'post_content', get_queried_object_id() ) );
	return $d;
}
add_filter( 'wpseo_metadesc', 'ww_desc', 20 ); add_filter( 'wpseo_opengraph_desc', 'ww_desc', 20 );
/** Picture and words of this page when its link is shared: array( title, text, picture address, width, height, type ). */
function ww_share() {
	static $r = null; if ( null !== $r ) return $r; $r = array(); if ( is_admin() || is_404() || is_search() ) return $r;
	$im = function ( $v ) { if ( str_starts_with( (string) $v, 'a:' ) ) { $n = basename( substr( $v, 2 ) ); if ( is_file( WW_DIR . "/assets/img/$n.jpg" ) ) return array( WW_URI . "/assets/img/$n.jpg", 1200, 630, 'image/jpeg' ); } $x = $v ? ww_im( $v, 'full' ) : null; return $x ? array( $x[0], (int) $x[1], (int) $x[2], ctype_digit( (string) $v ) ? (string) get_post_mime_type( (int) $v ) : 'image/webp' ) : null; };
	$at = fn( $u ) => trim( (string) wp_parse_url( $u, PHP_URL_PATH ), '/' ); $me = is_front_page() ? '' : $at( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ); $me = preg_replace( '#/?page/\d+$#', '', $me ); // phpcs:ignore
	$l = ww_v( 'share', 'pages', 'rows' ); if ( is_shop() ) $me = 'men'; $hit = null;
	foreach ( $l as $x ) if ( $at( $x['url'] ) === $me ) { $hit = $x; break; }
	if ( ! $hit && $me && is_page() ) foreach ( $l as $x ) if ( '' !== $at( $x['url'] ) && basename( $at( $x['url'] ) ) === basename( $me ) ) { $hit = $x; break; }
	if ( $hit ) return $r = array( ww_tok( $hit['title'] ), ww_tok( $hit['text'] ), ...( $im( $hit['img'] ) ?: $im( 'a:og_home' ) ) );
	if ( is_product() ) { $p = wc_get_product( get_queried_object_id() ); if ( ! $p ) return $r; $x = $p->get_image_id() ? ww_share_jpg( (int) $p->get_image_id() ) : null; return $r = array( html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ) . ' | Woven Whale', ww_short( ww_desc(), 110 ), ...( $x ?: $im( 'a:og_shop' ) ) ); }
	$c = ww_is_list() ? (string) ( ww_list_page()[0] ?? '' ) : ''; $o = get_queried_object(); if ( ! $c && $o instanceof WP_Term ) $c = WW_CAT_MAP[ $o->slug ] ?? ''; $k = ww_is_list() ? ( $c && is_file( WW_DIR . '/assets/img/og_' . basename( $c ) . '.jpg' ) ? $c : 'shop' ) : 'help'; $n = is_cart() ? 'Your bag' : ( is_tax() ? single_term_title( '', false ) : get_the_title( get_queried_object_id() ) );
	if ( ww_is_list() && 'shop' !== $k ) foreach ( $l as $x ) if ( "a:og_$k" === $x['img'] ) return $r = array( ww_tok( $x['title'] ), ww_tok( $x['text'] ), ...$im( $x['img'] ) );
	return $r = array( ucfirst( trim( html_entity_decode( (string) $n, ENT_QUOTES, 'UTF-8' ) ) ) . ' | Woven Whale', ww_short( ww_desc(), 110 ), ...$im( "a:og_$k" ) );
}
/** A light JPG of a product photo, made once. WhatsApp skips heavy pictures. */
function ww_share_jpg( $id ) {
	$big = fn() => ( $x = wp_get_attachment_image_src( $id, 'large' ) ) ? array( $x[0], (int) $x[1], (int) $x[2], (string) get_post_mime_type( $id ) ) : null;
	$u = wp_upload_dir(); $f = get_attached_file( $id ); if ( ! empty( $u['error'] ) || ! $f || ! is_file( $f ) ) return $big();
	$n = '/ww-share/' . $id . '-' . filemtime( $f ) . '.jpg';
	if ( ! is_file( $u['basedir'] . $n ) ) {
		$e = wp_get_image_editor( $f ); if ( is_wp_error( $e ) ) return $big(); wp_mkdir_p( $u['basedir'] . '/ww-share' ); $e->resize( 900, 1200, false ); $e->set_quality( 84 ); $x = $e->save( $u['basedir'] . $n, 'image/jpeg' ); if ( is_wp_error( $x ) || ! is_file( $u['basedir'] . $n ) ) return $big();
	}
	$z = getimagesize( $u['basedir'] . $n ); return $z ? array( $u['baseurl'] . $n, $z[0], $z[1], 'image/jpeg' ) : $big();
}
add_filter( 'wpseo_frontend_presentation', function ( $p ) {
	$s = did_action( 'wp' ) ? ww_share() : array(); if ( ! $s || empty( $s[2] ) || ! is_object( $p ) ) return $p;
	$p->open_graph_title = $p->twitter_title = $s[0]; $p->open_graph_description = $p->twitter_description = $s[1]; $p->twitter_image = $s[2]; $p->open_graph_images = array( array_filter( array( 'url' => $s[2], 'width' => $s[3], 'height' => $s[4], 'type' => $s[5] ) ) ); return $p;
}, 30 );
foreach ( array( 'opengraph_title' => 0, 'twitter_title' => 0, 'opengraph_desc' => 1, 'twitter_description' => 1, 'twitter_image' => 2 ) as $k => $n ) add_filter( "wpseo_$k", fn( $v ) => ww_share()[ $n ] ?? $v, 30 );
/* Pages with the names of team members help only attackers. */
add_action( 'template_redirect', function () { if ( is_author() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; } }, 1 );
/* The page is called “Checkout 1” in wp-admin; customers see “Checkout”. */
add_filter( 'wpseo_title', fn( $t ) => is_checkout() ? preg_replace( '/^Checkout \d+/', 'Checkout', $t ) : $t );
