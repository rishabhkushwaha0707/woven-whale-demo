<?php
/** Woven Whale theme. */
defined( 'ABSPATH' ) || exit;
define( 'WW_VER', '0.3.9' );
define( 'WW_DIR', get_template_directory() );
define( 'WW_URI', esc_url( get_template_directory_uri() ) );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array( 'single_image_width' => 1200, 'thumbnail_image_width' => 640 ) );
} );

/* Without WooCommerce the templates cannot run, so say so instead of crashing. */
if ( ! class_exists( 'WooCommerce' ) ) {
	add_action( 'template_redirect', function () { wp_die( 'The Woven Whale theme needs the WooCommerce plugin.' ); } );
	return;
}

/** The store strips "?ver=" from file addresses and browsers keep files for 30 days. So the version is part of the path. */
function ww_asset( $f ) { $v = '/assets/v' . WW_VER . "/$f"; return WW_URI . ( is_file( WW_DIR . $v ) ? $v : "/assets/$f" ); }
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'ww-fonts', 'https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=Instrument+Serif:ital@1&family=Outfit:wght@300..600&display=swap', array(), null );
	wp_enqueue_style( 'ww', ww_asset( 'ww.css' ), array(), filemtime( WW_DIR . '/assets/ww.css' ) );
	wp_enqueue_script( 'ww', ww_asset( 'ww.js' ), array( 'jquery' ), filemtime( WW_DIR . '/assets/ww.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'ww', 'WW', array( 'ajax' => WC_AJAX::get_endpoint( '%%endpoint%%' ), 'cart' => wc_get_cart_url(), 'shop' => home_url( '/men/' ), 'checkout' => wc_get_checkout_url() ) );
	wp_enqueue_script( 'wc-cart-fragments' );
	if ( is_front_page() ) wp_enqueue_script( 'ww-bar', ww_asset( 'bar.js' ), array(), filemtime( WW_DIR . '/assets/bar.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	foreach ( array( 'wc-blocks-style', 'selectWoo', 'select2' ) as $h ) wp_dequeue_style( $h );
}, 20 );
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/* The design uses body.home / .shop / .page to pick a layout. Match it to WordPress. */
add_filter( 'body_class', function ( $c ) {
	$c = array_diff( $c, array( 'home', 'page', 'shop' ) );
	if ( is_front_page() ) $c[] = 'home'; elseif ( ww_is_list() ) $c[] = 'shop'; elseif ( ! is_product() ) $c[] = 'page';
	if ( is_checkout() ) $c[] = 'ww-co';
	return $c;
}, 99 );

function ww_url( $path ) { return esc_url( home_url( '/' . trim( $path, '/' ) . '/' ) ); }
function ww_count() {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span id="count">' . ( $n ? (int) $n : '' ) . '</span>';
}
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) { $f['#count'] = ww_count(); return $f; } );

function ww_rs( $n ) { return '₹' . number_format_i18n( (float) $n, fmod( (float) $n, 1 ) ? 2 : 0 ); }
function ww_icon( $d ) { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . esc_attr( $d ) . '"/></svg>'; }

/** Fabric, care and craft words for a product, from inc/products.json. New products get none and fall back to their own WooCommerce text. */
function ww_info( $slug, $id = 0 ) {
	static $all = null;
	if ( null === $all ) $all = json_decode( file_get_contents( WW_DIR . '/inc/products.json' ), true );
	/* Words typed in the product's "Woven Whale details" box win. */
	static $own = array();
	if ( ! isset( $own[ $slug ] ) ) { if ( ! $id ) { $p = get_page_by_path( $slug, OBJECT, 'product' ); $id = $p ? $p->ID : 0; } $m = $id ? get_post_meta( $id, '_ww_info', true ) : ''; $own[ $slug ] = is_array( $m ) ? $m : array(); }
	return array_merge( $all[ $slug ] ?? array(), $own[ $slug ] );
}

/** One label for "large", "L" and "l". */
function ww_size( $v ) {
	$m = array( 'small' => 'S', 'medium' => 'M', 'large' => 'L', 'x-large' => 'XL', 'extra-large' => 'XL', 'xx-large' => 'XXL', '2xl' => 'XXL' );
	$k = strtolower( trim( $v ) );
	return $m[ $k ] ?? ( strlen( $k ) <= 4 ? strtoupper( $k ) : $v );
}

/** Pages for one colour (Black Linen Trousers) sell the matching colour of the main product (Linen Trousers). */
function ww_colour_parent( WC_Product $p ) {
	foreach ( array( '-linen-trousers' => 'natural-ivory-linen-trousers', '-linen-shirt' => 'sky-blue-linen-shirt' ) as $end => $main ) {
		$slug = $p->get_slug();
		if ( ! str_ends_with( $slug, $end ) || $slug === $main ) continue;
		$post = get_page_by_path( $main, OBJECT, 'product' );
		if ( $post ) return array( wc_get_product( $post ), substr( $slug, 0, -strlen( $end ) ) );
	}
	return null;
}

function ww_sizes( WC_Product $p ) {
	static $memo = array();
	$id = $p->get_id();
	if ( isset( $memo[ $id ] ) ) return $memo[ $id ];
	$memo[ $id ] = array();
	$out = ww_read_sizes( $p );
	if ( ! $out && ( $c = ww_colour_parent( $p ) ) ) $out = array_values( array_filter( ww_read_sizes( $c[0] ), fn( $z ) => $z['c'] === $c[1] ) );
	return $memo[ $id ] = $out;
}

/** Sizes with variation id, stock and price, in wearing order. */
function ww_read_sizes( WC_Product $p ) {
	$out = array();
	if ( ! $p->is_type( 'variable' ) ) return $out;
	foreach ( $p->get_children() as $id ) {
		$v = wc_get_product( $id );
		if ( ! $v || 'publish' !== $v->get_status() || '' === $v->get_price() ) continue;
		$at = array_filter( $v->get_variation_attributes(), 'strlen' );
		if ( ! $at ) continue;
		$size = $col = '';
		foreach ( $at as $k => $x ) {
			if ( false !== stripos( $k, 'colo' ) ) $col = $x; else $size = $x;
		}
		if ( '' === $size ) { $size = $col; $col = ''; }
		$t = $col && taxonomy_exists( 'pa_colour' ) ? get_term_by( 'slug', $col, 'pa_colour' ) : null;
		$q = $v->managing_stock() ? (int) $v->get_stock_quantity() : null;
		$out[] = array( 'id' => $id, 'c' => $col, 'cn' => $t ? $t->name : ucwords( str_replace( '-', ' ', $col ) ), 'img' => $col ? (string) wp_get_attachment_image_url( $v->get_image_id(), 'woocommerce_single' ) : '', 's' => ww_size( $size ), 'in' => $v->is_in_stock(), 'q' => $q, 'p' => (float) wc_get_price_to_display( $v ), 'm' => (float) wc_get_price_to_display( $v, array( 'price' => $v->get_regular_price() ) ) );
	}
	$o = array_flip( array( 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL' ) );
	usort( $out, fn( $a, $b ) => ( $o[ $a['s'] ] ?? 50 + (int) $a['s'] ) <=> ( $o[ $b['s'] ] ?? 50 + (int) $b['s'] ) );
	return $out;
}

function ww_can( WC_Product $p ) {
	$z = ww_sizes( $p );
	return $z ? (bool) array_filter( array_column( $z, 'in' ) ) : ( (float) $p->get_price() > 0 && $p->is_in_stock() && $p->is_purchasable() && ! $p->is_type( 'variable' ) );
}

function ww_prices( WC_Product $p ) {
	$z = (float) $p->get_price() <= 0 ? ww_sizes( $p ) : array();
	if ( $z ) { $n = min( array_column( $z, 'p' ) ); $m = min( array_column( $z, 'm' ) ); return array( $n, $m, $m > $n ? (int) round( 100 - $n / $m * 100 ) : 0 ); }
	$v = $p->is_type( 'variable' );
	$now = $v ? $p->get_variation_price( 'min', true ) : wc_get_price_to_display( $p );
	$mrp = $v ? $p->get_variation_regular_price( 'min', true ) : wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) );
	return array( (float) $now, (float) $mrp, $mrp > $now ? (int) round( 100 - $now / $mrp * 100 ) : 0 );
}

/** Product cards for the two rails. */
function ww_rail( $ids ) {
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || ! $p->is_visible() || ( (float) $p->get_price() <= 0 && ! ww_sizes( $p ) ) ) continue;
		list( $n, $m, $o ) = ww_prices( $p );
		printf( '<a href="%s">%s<b>%s</b><span class="pr"><strong>%s</strong>%s</span><span class="sb">%s</span></a>', esc_url( $p->get_permalink() ), $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '(min-width:768px) 260px, 46vw' ) ), esc_html( $p->get_name() ), esc_html( ww_rs( $n ) ), $o ? ' <s>' . esc_html( ww_rs( $m ) ) . '</s> <em>' . (int) $o . '% off</em>' : '', ww_can( $p ) ? 'Select size' : 'Sold out' );
	}
}

require WW_DIR . '/inc/bag.php';
require WW_DIR . '/inc/shop.php';
require WW_DIR . '/inc/account.php';
if ( is_admin() ) { require WW_DIR . '/inc/setup.php'; require WW_DIR . '/inc/admin.php'; }

/** Homepage banners: the defaults, changed by Appearance > Homepage banners. */
function ww_banners() {
	$d = array(
		array( 'cls' => 'w-ikat', 'k' => 'The Ikat Edit', 'a' => 'Dyed first.', 'b' => 'Then', 'c' => 'woven.', 'cap' => 'The pattern is dyed into the yarn', 'btn' => 'Shop Now', 'url' => home_url( '/ikat-shirts/' ), 'cat' => 'ikat', 'alt' => 'Man in a light blue ikat shirt and sunglasses, smiling', 'p' => 'n_ikat', 'dt' => 'k_ikat', 'w' => array( 554, 1096 ) ),
		array( 'cls' => 'w-zari', 'k' => 'Festive Special', 'a' => 'For the', 'b' => 'big', 'c' => 'days.', 'cap' => 'Fine golden lines, woven in', 'btn' => 'Shop Now', 'url' => home_url( '/zari-shirts-kurtas/' ), 'cat' => 'zari', 'alt' => 'Man in a brown zari kurta and white dhoti, smiling', 'p' => 'n_zari', 'dt' => 'k_zari', 'w' => array( 502, 1131 ) ),
		array( 'cls' => 'w-jam', 'k' => 'The Jamdani Edit', 'a' => 'Small motifs,', 'b' => 'woven', 'c' => 'in.', 'cap' => 'Each motif is woven, not printed', 'btn' => 'Shop Now', 'url' => home_url( '/jamdani-shirts/' ), 'cat' => 'jamdani', 'alt' => 'Man in a dark green jamdani shirt', 'p' => 'n_van', 'dt' => 'k_jam', 'w' => array( 746, 1400 ) ),
	);
	$o = (array) get_option( 'ww_banners', array() );
	foreach ( $d as $k => $b ) { $d[ $k ]['own'] = ! empty( $o[ $k ]['img'] ); foreach ( (array) ( $o[ $k ] ?? array() ) as $f => $v ) if ( '' !== $v ) $d[ $k ][ $f ] = $v; if ( ( $o[ $k ]['url'] ?? '' ) && $o[ $k ]['url'] !== $b['url'] ) $d[ $k ]['cat'] = ''; }
	return $d;
}
/* Footer email sign-up. The list is under Appearance > Email list. */
add_action( 'wc_ajax_ww_news', function () {
	$e = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); // phpcs:ignore
	if ( ! is_email( $e ) || ! empty( $_POST['site'] ) ) wp_send_json( array( 'ok' => false ) ); // phpcs:ignore
	$l = (array) get_option( 'ww_news', array() );
	if ( ! isset( $l[ $e ] ) && count( $l ) < 20000 ) { $l[ $e ] = current_time( 'Y-m-d' ); update_option( 'ww_news', $l, false ); do_action( 'ww_subscribed', $e ); }
	wp_send_json( array( 'ok' => true ) );
} );

add_filter( 'template_include', function ( $t ) { return is_checkout() ? WW_DIR . '/checkout.php' : $t; }, 100 );

/* Pages made with the old theme's builder: show their text without the builder's codes. */
add_filter( 'the_content', function ( $h ) {
	if ( ! str_contains( $h, '[' ) ) return $h;
	return preg_replace( '#\[/?(ux_\w+|section|row|row_inner|col|col_inner|gap|button|divider|title|text|text_box|accordion|accordion-item|tabgroup|tab|featured_box|share|follow|blog_posts|scroll_to|message_box|lightbox|page_header|logo|block|map|products_pinterest_style|product_lookbook)\b[^\]]*\]#', '', $h );
}, 12 );

/* Files of plugins whose job this theme does itself. The plugins stay active; only their front-end files are left out. */
const WW_UNUSED = '#/plugins/(ultimate-member|yith-woocommerce-wishlist|woo-variation-swatches|wpc-linked-variation|product-size-chart-for-woo|fastrr-checkout)/#';
function ww_drop_unused() {
	foreach ( array( wp_styles(), wp_scripts() ) as $q )
		foreach ( $q->queue as $h ) if ( isset( $q->registered[ $h ] ) && is_string( $q->registered[ $h ]->src ) && preg_match( WW_UNUSED, $q->registered[ $h ]->src ) ) $q->dequeue( $h );
}
add_action( 'wp_enqueue_scripts', 'ww_drop_unused', PHP_INT_MAX );
add_action( 'wp_print_styles', 'ww_drop_unused', PHP_INT_MAX );
add_action( 'wp_footer', 'ww_drop_unused', 1 );
add_action( 'wp_print_footer_scripts', 'ww_drop_unused', 1 );
/* Small style patches saved in "Custom CSS & JS" were written for the old theme. */
add_filter( 'option_custom-css-js-tree', fn( $v ) => is_admin() ? $v : array() );

/* Cache plugins delay scripts and photos. The shop's own script, and the first photo on each page, must not wait. */
const WW_NOW = array( 'data-no-optimize' => '1', 'data-no-defer' => '1' );
add_filter( 'script_loader_tag', fn( $t, $h ) => in_array( $h, array( 'ww', 'ww-bar', 'jquery-core' ), true ) ? preg_replace( '/<script(?=[^>]*\ssrc=)/', '<script data-no-optimize="1" data-no-defer="1"', $t ) : $t, 99, 2 );
add_filter( 'wp_inline_script_attributes', fn( $a ) => str_starts_with( (string) ( $a['id'] ?? '' ), 'ww-js' ) ? $a + WW_NOW : $a );
add_filter( 'wp_get_attachment_image_attributes', function ( $a ) {
	if ( 'eager' === ( $a['loading'] ?? '' ) ) { $a['data-no-lazy'] = '1'; $a['class'] = trim( ( $a['class'] ?? '' ) . ' skip-lazy' ); }
	return $a;
}, 99 );
/* After this theme is updated, clear LiteSpeed's saved pages so visitors get the new version at once. */
add_action( 'upgrader_process_complete', function ( $u, $d ) { if ( 'theme' === ( $d['type'] ?? '' ) ) do_action( 'litespeed_purge_all' ); }, 10, 2 );

/** Hostinger's network must not keep pages: it can hold them for 7 days, with old prices and stock. LiteSpeed still caches them on the server. Photos and files are not affected. */
add_action( 'template_redirect', function () {
	if ( headers_sent() || is_user_logged_in() || is_cart() || is_checkout() || is_account_page() || ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) ) return;
	foreach ( headers_list() as $h ) if ( 0 === stripos( $h, 'cache-control:' ) ) return;
	header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
}, 99 );

/** SMS Alert puts its own flag and code box over our mobile field at checkout. Its login and order messages are not affected. To use its checkout OTP one day, remove this. */
function ww_no_sa() {
	if ( ! is_checkout() ) return;
	foreach ( array( 'sainlinescript-handle-footer', 'sa-handle-footer', 'wccheckout_default', 'wccheckout_utils', 'sa_pv_intl-phones-lib' ) as $h ) { wp_dequeue_script( $h ); wp_deregister_script( $h ); }
	wp_dequeue_style( 'wpv_telinputcss_style' );
}
foreach ( array( 'wp_enqueue_scripts' => 9999, 'wp_footer' => 19, 'wp_print_footer_scripts' => 1 ) as $ww_h => $ww_p ) add_action( $ww_h, 'ww_no_sa', $ww_p );

/* Our forms never ask for a username or password: WooCommerce makes them and emails a link. The store setting for this was off, which stopped checkout with "Account username is a required field". */
if ( ! is_admin() || wp_doing_ajax() ) foreach ( array( 'username', 'password' ) as $ww_k ) add_filter( "pre_option_woocommerce_registration_generate_$ww_k", fn() => 'yes' );
/* "Create an account" at checkout: the order comes first, the account after it. Nothing about the account can stop an order. */
add_action( 'woocommerce_checkout_create_order', function ( $o ) {
	if ( ! empty( $_POST['ww_account'] ) && ! is_user_logged_in() && is_email( $o->get_billing_email() ) && ! email_exists( $o->get_billing_email() ) ) $o->update_meta_data( '_ww_account', 'yes' ); // phpcs:ignore
} );
foreach ( array( 'processing', 'on-hold', 'completed' ) as $ww_k ) add_action( "woocommerce_order_status_$ww_k", 'ww_account_after_order', 50 );
function ww_account_after_order( $id ) {
	$o = wc_get_order( $id ); if ( ! $o || 'yes' !== $o->get_meta( '_ww_account' ) ) return;
	$o->update_meta_data( '_ww_account', 'done' ); $o->save_meta_data();
	$m = $o->get_billing_email(); if ( ! is_email( $m ) || email_exists( $m ) ) return;
	$d = array( 'user_login' => wc_create_new_customer_username( $m ), 'user_pass' => wp_generate_password( 24 ), 'user_email' => $m, 'role' => 'customer', 'first_name' => $o->get_billing_first_name(), 'last_name' => $o->get_billing_last_name() );
	$u = wp_insert_user( $d ); if ( is_wp_error( $u ) ) return;
	foreach ( array( 'first_name', 'last_name', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone', 'email' ) as $k ) update_user_meta( $u, "billing_$k", $o->{"get_billing_$k"}() );
	WC()->mailer()->customer_new_account( $u, $d, true );
}
