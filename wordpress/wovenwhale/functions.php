<?php
/** Woven Whale theme. */
defined( 'ABSPATH' ) || exit;
define( 'WW_VER', '0.9.37' );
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
function ww_kind() {
	if ( is_front_page() ) return 'home'; if ( is_product() ) return 'product'; if ( is_cart() || is_checkout() || is_account_page() || is_page( 'wishlist' ) ) return 'shop2';
	return is_shop() || is_product_taxonomy() || is_search() || ww_is_list() ? 'list' : 'pages';
}
add_action( 'wp_enqueue_scripts', function () {
	if ( ww_fonts_url() ) wp_enqueue_style( 'ww-fonts', ww_fonts_url(), array(), null );
	/* The packed theme has the styles in two small files: one for every page, one for this kind of page. */
	if ( is_file( WW_DIR . '/assets/v' . WW_VER . '/ww-core.css' ) ) { wp_enqueue_style( 'ww', ww_asset( 'ww-core.css' ), array(), WW_VER ); wp_enqueue_style( 'ww-page', ww_asset( 'ww-' . ww_kind() . '.css' ), array( 'ww' ), WW_VER ); }
	else wp_enqueue_style( 'ww', ww_asset( 'ww.css' ), array(), filemtime( WW_DIR . '/assets/ww.css' ) );
	wp_enqueue_script( 'ww', ww_js_url(), array( 'jquery' ), filemtime( WW_DIR . '/assets/ww.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'ww', 'WW', array( 'ajax' => WC_AJAX::get_endpoint( '%%endpoint%%' ), 'cart' => wc_get_cart_url(), 'shop' => home_url( '/men/' ), 'checkout' => wc_get_checkout_url(), 'exch' => ww_tok( ww_v( 'rules', 'bag', 'line' ) ), 'fr' => ww_fastrr() ? ( wp_scripts()->registered['fastrr-checkout']->src ?? '' ) : '' ) );
	wp_enqueue_script( 'wc-cart-fragments' );
	if ( is_front_page() && ww_v( 'bar', 'bar', 'on' ) ) { wp_enqueue_script( 'ww-bar', ww_asset( 'bar.js' ), array(), filemtime( WW_DIR . '/assets/bar.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) ); wp_localize_script( 'ww-bar', 'WWB', ww_bar_data() ); }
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

/* Boxes in pages stay simple, without the extra wrapper WordPress adds for older themes. */
remove_filter( 'render_block_core/group', 'wp_restore_group_inner_container', 10 );
add_action( 'after_setup_theme', function () { add_theme_support( 'editor-styles' ); add_editor_style( 'assets/editor.css' ); add_theme_support( 'responsive-embeds' ); } );
function ww_url( $path ) { return esc_url( home_url( '/' . trim( $path, '/' ) . '/' ) ); }
function ww_count() {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span id="count">' . ( $n ? (int) $n : '' ) . '</span>';
}
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) { $f['#count'] = ww_count(); if ( isset( $_POST['ww_bag'] ) ) $f['ww-bag'] = wp_json_encode( array( 'html' => ww_bag(), 'count' => WC()->cart->get_cart_contents_count(), 'offers' => ww_offer_list() ) ); return $f; } );

function ww_rs( $n ) { return '₹' . number_format_i18n( (float) $n, fmod( (float) $n, 1 ) ? 2 : 0 ); }
function ww_icon( $d ) { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . esc_attr( $d ) . '"/></svg>'; }

/** What a customer should know before buying, such as a semi-sheer cloth. The product's own words, else the zari note. */
function ww_know( $p ) { $k = trim( (string) ( ww_info( $p->get_slug(), $p->get_id() )['know'] ?? '' ) ); return $k ?: ( 'zari' === ww_tags( $p )[0] ? trim( (string) ww_v( 'product', 'words', 'zari' ) ) : '' ); }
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
		$out[] = array( 'id' => $id, 'c' => $col, 'cn' => $t ? $t->name : ucwords( str_replace( '-', ' ', $col ) ), 'img' => $col ? (string) wp_get_attachment_image_url( $v->get_image_id(), 'woocommerce_single' ) : '', 's' => ww_size( $size ), 'in' => $v->is_in_stock(), 'q' => $q, 'd' => $v->is_in_stock() ? ww_soon( ww_ship_day( $id ) ) : '', 'dt' => $v->is_in_stock() ? ww_day( ww_ship_day( $id ), 'j M' ) : '', 'dd' => $v->is_in_stock() ? ww_day( ww_ship_day( $id ) ) : '', 'p' => (float) wc_get_price_to_display( $v ), 'm' => (float) wc_get_price_to_display( $v, array( 'price' => $v->get_regular_price() ) ) );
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

/** Product cards for the rails: the same card as the shop page, with Add. */
function ww_rail( $ids ) {
	$x = array_column( ww_index(), null, 'id' );
	foreach ( $ids as $id ) if ( isset( $x[ $id ] ) ) echo ww_lcard( $x[ $id ] ); // phpcs:ignore
}

require WW_DIR . '/inc/words.php';
require WW_DIR . '/inc/settings.php';
require WW_DIR . '/inc/restock.php';
require WW_DIR . '/inc/bag.php';
require WW_DIR . '/inc/shop.php';
require WW_DIR . '/inc/order.php';
require WW_DIR . '/inc/account.php';
require WW_DIR . '/inc/profile.php';
require WW_DIR . '/inc/orders.php';
require WW_DIR . '/inc/stock.php';
require WW_DIR . '/inc/help.php';
require WW_DIR . '/inc/enquiry.php';
require WW_DIR . '/inc/health.php';
require WW_DIR . '/inc/colours.php';
require WW_DIR . '/inc/instagram.php';
if ( is_admin() ) { require WW_DIR . '/inc/setup.php'; require WW_DIR . '/inc/admin.php'; }
require WW_DIR . '/inc/settings-admin.php';
require WW_DIR . '/inc/seo.php';
require WW_DIR . '/inc/photo-sizes.php';
require WW_DIR . '/inc/light.php';
require WW_DIR . '/inc/fastrr.php';
require WW_DIR . '/inc/warm.php';
require WW_DIR . '/inc/track.php';
require WW_DIR . '/inc/old-code.php';

/** What the top bar shows. */
function ww_bar_data() {
	$b = ww_s( 'bar', 'bar' ); $bold = fn( $t ) => preg_replace( '/\*([^*]+)\*/', '<b>$1</b>', ww_t( $t ) ); $m = $o = array();
	foreach ( ww_v( 'bar', 'msgs', 'rows' ) as $r ) if ( '' !== $r['text'] ) $m[] = array( 'q' === $r['kind'] ? esc_html( str_replace( '*', '', ww_tok( $r['text'] ) ) ) : $bold( $r['text'] ), 'q' === $r['kind'] ? 1 : 0, 'off' === $r['go'] ? 'cp' : ( ww_link( $r['url'] ) ?: ww_url( 'men' ) ) );
	foreach ( ww_v( 'bar', 'dates', 'rows' ) as $r ) if ( $r['a'] && $r['b'] ) { if ( $r['y'] && substr( $r['a'], 5 ) > substr( $r['b'], 5 ) ) { $o[] = array( $r['occ'], substr( $r['a'], 5 ), '12-31' ); $o[] = array( $r['occ'], '01-01', substr( $r['b'], 5 ) ); } else $o[] = array( $r['occ'], substr( $r['a'], $r['y'] ? 5 : 0 ), substr( $r['b'], $r['y'] ? 5 : 0 ) ); }
	return array( 'mode' => $b['mode'], 'sec' => max( 2, (int) $b['sec'] ), 'msgs' => $m, 'dates' => $o, 'greet' => array_map( $bold, ww_s( 'bar', 'greet' ) ), 'new' => ww_url( 'new-arrivals' ) );
}
/** The logo: the drawn one, or the picture chosen in Woven Whale > Header and menu. */
function ww_logo( $c = 'wm' ) { $v = ww_v( 'header', 'logo', 'img' ); $i = $v ? ww_im( $v, 'medium_large' ) : null; return $i ? '<img class="' . $c . ' lgi" src="' . esc_url( $i[0] ) . '" width="' . (int) $i[1] . '" height="' . (int) $i[2] . '" alt="Woven Whale" data-no-lazy="1">' : '<svg class="' . $c . '" viewBox="0 0 1000 284" role="img" aria-label="Woven Whale"><use href="#logo"></use></svg>'; }
function ww_pins( $t ) { return array_values( array_filter( array_map( fn( $x ) => preg_replace( '/\D/', '', $x ), explode( ',', $t ) ) ) ); }
/** Sizes of the product in "Wear it with", in the colour its own page starts with. */
function ww_wear_sizes( $p ) { $z = array_filter( ww_sizes( $p ), fn( $x ) => $x['in'] ); $c0 = ''; foreach ( $z as $x ) if ( $x['c'] && str_contains( $p->get_slug(), $x['c'] ) && strlen( $x['c'] ) > strlen( $c0 ) ) $c0 = $x['c']; if ( ! $c0 && $z ) $c0 = reset( $z )['c']; return array_values( array_filter( $z, fn( $x ) => $x['c'] === $c0 ) ); }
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

/* LiteSpeed must not rewrite this theme's styles or photos. Its "critical CSS" was made from the old theme, and "remove unused CSS" would take away the
   styles of menus, the bag and pop-ups. The theme already sends small files and lazy photos. Page caching and script delay stay as they are set in LiteSpeed. */
function ww_ls_off() {
	if ( is_admin() ) return;
	foreach ( array( 'optm-ucss', 'optm-css_async', 'optm-css_async_inline', 'optm-ccss_per_url', 'optm-css_comb', 'optm-css_comb_ext_inl', 'optm-css_min', 'media-lazy', 'media-placeholder_resp', 'media-placeholder_resp_async', 'media-lqip' ) as $k ) {
		do_action( 'litespeed_conf_force', $k, false );
		if ( class_exists( '\LiteSpeed\Conf' ) && is_callable( array( '\LiteSpeed\Conf', 'cls' ) ) ) { $c = \LiteSpeed\Conf::cls(); if ( method_exists( $c, 'force_option' ) ) $c->force_option( $k, false ); }
	}
}
/* Three times, because an older speed add-on switches some of them on again for product pages. */
add_action( 'init', 'ww_ls_off', 0 ); add_action( 'wp', 'ww_ls_off', PHP_INT_MAX ); add_action( 'template_redirect', 'ww_ls_off', PHP_INT_MAX );
add_filter( 'style_loader_tag', fn( $t ) => is_admin() || str_contains( $t, 'data-no-optimize' ) ? $t : preg_replace( '/<link(?=\s)/', '<link data-no-optimize="1"', $t ), 99 );
/* Style files of the form, Instagram and review plugins only on pages that use them. */
add_action( 'wp_enqueue_scripts', function () {
	$c = is_singular() ? (string) get_post_field( 'post_content', get_queried_object_id() ) : '';
	foreach ( array( '#/plugins/contact-form-7/#' => '[contact-form', '#/plugins/instagram-feed/#' => '[instagram-feed', '#/plugins/reviews-feed/#' => '[reviews-feed' ) as $re => $tag ) if ( ! str_contains( $c, $tag ) )
		foreach ( wp_styles()->queue as $h ) if ( isset( wp_styles()->registered[ $h ] ) && preg_match( $re, (string) wp_styles()->registered[ $h ]->src ) ) wp_dequeue_style( $h );
}, PHP_INT_MAX );
/* Emoji pictures: every phone and computer shows emoji without this script. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 ); remove_action( 'wp_print_styles', 'print_emoji_styles' ); remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
add_action( 'after_setup_theme', function () { add_image_size( 'ww_card', 480 ); add_image_size( 'ww_shot', 900 ); } );
/* Big product photo: very sharp phone screens get the 900 px copy, which still has more than two dots per point. A tap opens the full photo. */
/* The sizes of product photos are asked a little larger than they are shown: browsers otherwise round down to a softer copy. */
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
const WW_SHOT = '(min-width:1100px) 860px, (min-width:768px) 64vw, (min-resolution:2.5dppx) 69vw, 100vw';
/* An older speed add-on asks for a second copy of the main photo, in a size the page does not use. Only this theme's own request stays. */
add_action( 'wp_head', function () { ob_start(); }, -1000 );
add_action( 'wp_head', function () { $h = (string) ob_get_clean(); $n = preg_replace( '#<link(?=[^>]*\brel=["\']preload["\'])(?=[^>]*\bas=["\']image["\'])(?![^>]*\bdata-ww\b)[^>]*>\s*#i', '', $h ); echo null === $n ? $h : $n; }, PHP_INT_MAX ); // phpcs:ignore
/* The next page starts to load when the pointer or finger reaches a link, not only on the click. Never for the bag, checkout or account. */
add_filter( 'wp_speculation_rules_configuration', fn( $c ) => is_array( $c ) ? array( 'mode' => 'prefetch', 'eagerness' => 'moderate' ) : $c );
add_filter( 'wp_speculation_rules_href_exclude_paths', fn( $p ) => array_merge( (array) $p, array( '/cart/*', '/checkout/*', '/account/*', '/my-account/*', '/wishlist/*', '/track-order/*', '/logout/*' ) ) );
/* The browser is told about the biggest photo of the page before anything else. */
add_action( 'wp_head', function () {
	$one = function ( $u, $m = '', $set = '', $sz = '' ) { if ( $u ) echo '<link data-ww rel="preload" as="image" fetchpriority="high" href="' . esc_url( $u ) . '"' . ( $m ? ' media="' . esc_attr( $m ) . '"' : '' ) . ( $set ? ' imagesrcset="' . esc_attr( $set ) . '" imagesizes="' . esc_attr( $sz ) . '"' : '' ) . ">\n"; };
	if ( is_front_page() && ( $b = ww_banners()[0] ?? null ) && ! empty( $b['full'] ) ) { $m = ! empty( $b['fullm'] ) ? ww_im( $b['fullm'], 'full' ) : null; if ( $m ) $one( $m[0], '(max-width:767px),(max-width:1099px) and (orientation:portrait)' ); $one( ww_im( $b['full'], 'full' )[0] ?? '', $m ? '(min-width:1100px),(min-width:768px) and (orientation:landscape)' : '' ); }
	elseif ( is_front_page() && $b ) { $m = str_starts_with( $b['img'], 'a:' ) ? ww_im( $b['img'] . '_m' ) : null; if ( $m ) $one( $m[0], '(max-width:767px)' ); $one( ww_im( $b['img'] )[0] ?? '', $m ? '(min-width:768px)' : '' ); }
	elseif ( is_product() && $i = get_post_thumbnail_id( get_queried_object_id() ) ) $one( wp_get_attachment_image_url( $i, 'woocommerce_single' ), '', (string) wp_get_attachment_image_srcset( $i, 'woocommerce_single' ), WW_SHOT );
	elseif ( is_page() && preg_match_all( '#(?:%IMG%|/wovenwhale/assets/img)/(zs_loom_m|zs_loom|h_two|zp_\w+?)\.webp#', get_post_field( 'post_content', get_queried_object_id() ), $m ) ) { $i = array_slice( array_unique( $m[1] ), 0, 2 ); $x = WW_URI . '/assets/img/'; if ( 'zs_loom_m' === $i[0] ) { $one( $x . 'zs_loom_m.webp', '(max-width:767px)', "{$x}zs_loom_m-s.webp 560w, {$x}zs_loom_m.webp 768w", '95vw' ); $one( $x . 'zs_loom.webp', '(min-width:768px)' ); } else $one( "$x{$i[0]}.webp", '', "$x{$i[0]}-s.webp 560w, $x{$i[0]}.webp 1000w", '(min-width:768px) 45vw, 92vw' ); }
}, 2 );
/* Photos on the written pages: right size, small copy for phones, and only loaded when they come near. */
add_filter( 'the_content', function ( $h ) {
	if ( ! is_page() ) return $h; $n = 0;
	return preg_replace_callback( '#<img([^>]*?)src="([^"]*/wovenwhale/assets/img/)([\w-]+)\.webp"([^>]*)>#', function ( $m ) use ( &$n ) {
		static $c = array(); $f = WW_DIR . "/assets/img/{$m[3]}"; $z = $c[ $m[3] ] ??= @getimagesize( "$f.webp" ); if ( ! $z || str_contains( $m[0], 'srcset' ) ) return $m[0];
		$sm = 'c_' === substr( $m[3], 0, 2 ); $first = 0 === $n++; $a = preg_replace( '/\s(loading|decoding|width|height|fetchpriority)="[^"]*"/', '', $m[1] . $m[4] );
		$s = is_file( "$f-s.webp" ) ? ' srcset="' . "{$m[2]}{$m[3]}-s.webp 560w, {$m[2]}{$m[3]}.webp {$z[0]}w" . '" sizes="' . ( 'zs_loom' === $m[3] ? '100vw' : ( $first && $sm ? '(min-width:768px) 46vw, 58vw' : ( $sm ? '(min-width:768px) 220px, 36vw' : '(min-width:768px) 45vw, 95vw' ) ) ) . '"' : '';
		return '<img' . rtrim( $a, ' /' ) . ' src="' . "{$m[2]}{$m[3]}.webp" . '"' . $s . " width=\"{$z[0]}\" height=\"{$z[1]}\" decoding=\"async\"" . ( $first ? ' loading="eager" fetchpriority="high" data-no-lazy="1"' : ' loading="lazy"' ) . '>';
	}, $h );
}, 30 );
/* The two fonts are part of the theme: no call to Google, and the text does not jump. */
add_action( 'wp_head', function () { if ( ! ww_fonts_url() && ! in_array( ww_kind(), array( 'product', 'list' ), true ) ) foreach ( array( 'outfit', 'iserif-i' ) as $n ) echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( WW_URI . "/assets/fonts/$n.woff2" ) . "\">\n"; }, 1 );
/* jQuery does not hold back the page either. Small plugin codes that call it before it is there are remembered and run right after it has loaded. */
function ww_jq_later() { return did_action( 'template_redirect' ) && ! is_admin() && ! is_checkout() && ! is_cart() && ! is_account_page() && ! is_customize_preview() && ! wp_scripts()->get_data( 'jquery-core', 'after' ); }
add_action( 'wp_head', function () { if ( ww_jq_later() ) echo '<script data-no-optimize="1" data-no-defer="1">!function(w){if(w.jQuery)return;var q=[];function s(e){var p=new Proxy({},{get:function(_,k){if(typeof k==="symbol"||k==="then")return;return function(){e.m.push([k,arguments]);return p}}});return p}var j=function(){if(w.jQuery!==j)return w.jQuery.apply(this,arguments);var e={a:arguments,m:[]};q.push(e);return s(e)};j=new Proxy(j,{get:function(t,k){if(w.jQuery&&w.jQuery!==j)return w.jQuery[k];if(typeof k==="symbol")return t[k];if(k==="fn")return{};return function(){q.push({k:k,a:arguments,m:[]})}}});w.jQuery=j;w.addEventListener("DOMContentLoaded",function(){if(w.jQuery===j)return;q.forEach(function(e){try{var r=e.k?w.jQuery[e.k].apply(w.jQuery,e.a):w.jQuery.apply(w,e.a);e.m.forEach(function(c){r=r[c[0]].apply(r,c[1])})}catch(x){console.error(x)}});q=[]})}(window)</script>' . "\n"; }, 0 );
add_filter( 'script_loader_tag', fn( $t, $h ) => 'jquery-core' === $h && ww_jq_later() && ! preg_match( '/<script[^>]*\s(defer|async)\b/', $t ) ? preg_replace( '/<script(?=[^>]*\ssrc=)/', '<script defer', $t ) : $t, 97, 2 );
/* Measuring scripts wait until the page is drawn. They still run, in the same order. */
const WW_LATER = '#/(facebook-for-woocommerce|sourcebuster|order-attribution|jquery-migrate|wp-consent-api|meta-capi-param-builder-clientjs|click-to-chat-for-whatsapp)#';
add_filter( 'script_loader_tag', function ( $t, $h, $src ) {
	if ( is_admin() || ! did_action( 'template_redirect' ) || is_checkout() || ! preg_match( WW_LATER, $src ) || preg_match( '/<script[^>]*\s(defer|async)\b/', $t ) || wp_scripts()->get_data( $h, 'after' ) ) return $t;
	return preg_replace( '/<script(?=[^>]*\ssrc=)/', '<script defer', $t );
}, 98, 3 );
/* The WhatsApp button's own styles do not hold back the page. WordPress block styles are only for written pages. */
add_filter( 'style_loader_tag', fn( $t, $h, $u ) => ! is_admin() && ( str_contains( $u, 'click-to-chat-for-whatsapp' ) || ( str_contains( $u, 'pickrr.com/' ) && ! is_checkout() ) ) ? str_replace( array( "media='all'", 'media="all"' ), 'media="print" onload="this.media=\'all\'"', $t ) : $t, 98, 3 );
add_action( 'wp_enqueue_scripts', function () { if ( in_array( ww_kind(), array( 'home', 'list', 'product' ), true ) ) foreach ( array( 'wp-block-library', 'classic-theme-styles', 'global-styles' ) as $h ) wp_dequeue_style( $h ); }, 100 );
/* Cache plugins delay scripts and photos. The shop's own script, and the first photo on each page, must not wait. */
const WW_NOW = array( 'data-no-optimize' => '1', 'data-no-defer' => '1' );
add_filter( 'script_loader_tag', fn( $t, $h ) => in_array( $h, array( 'ww', 'ww-bar', 'jquery-core' ), true ) ? preg_replace( '/<script(?=[^>]*\ssrc=)/', '<script data-no-optimize="1" data-no-defer="1"', $t ) : $t, 99, 2 );
add_filter( 'wp_inline_script_attributes', fn( $a ) => preg_match( '/^ww(-bar)?-js/', (string) ( $a['id'] ?? '' ) ) ? $a + WW_NOW : $a );
add_filter( 'wp_get_attachment_image_attributes', function ( $a ) {
	if ( 'eager' === ( $a['loading'] ?? '' ) ) { $a['data-no-lazy'] = '1'; $a['class'] = trim( ( $a['class'] ?? '' ) . ' skip-lazy' ); }
	return $a;
}, 99 );
/* The theme decides which photo loads first. An older speed add-on marks the first photo it meets, which here is a hidden menu picture. */
add_filter( 'wp_get_attachment_image_attributes', function ( $a ) { $GLOBALS['ww_ld'] = array( $a['loading'] ?? null, $a['fetchpriority'] ?? null ); return $a; }, -PHP_INT_MAX );
add_filter( 'wp_get_attachment_image_attributes', function ( $a ) {
	if ( is_admin() || empty( $GLOBALS['ww_ld'] ) ) return $a;
	foreach ( array( 'loading', 'fetchpriority' ) as $i => $k ) if ( null === $GLOBALS['ww_ld'][ $i ] ) unset( $a[ $k ] ); else $a[ $k ] = $GLOBALS['ww_ld'][ $i ];
	if ( 'lazy' === ( $a['loading'] ?? '' ) ) unset( $a['data-no-lazy'] );
	return $a;
}, PHP_INT_MAX );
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
	if ( ! is_checkout() ) {
		/* The OTP and flag scripts are needed only where there is an OTP form: the account page. Elsewhere they only slow the page. */
		if ( ! is_account_page() ) { foreach ( wp_scripts()->queue as $h ) if ( isset( wp_scripts()->registered[ $h ] ) && preg_match( '#/sms-alert/js/(otp-sms|intlTelInput|utils|phone-number|signup|wc-product|share_cart)#', (string) wp_scripts()->registered[ $h ]->src ) ) wp_dequeue_script( $h ); foreach ( wp_styles()->queue as $h ) if ( isset( wp_styles()->registered[ $h ] ) && str_contains( (string) wp_styles()->registered[ $h ]->src, '/sms-alert/' ) ) wp_dequeue_style( $h ); foreach ( array( 'sainlinescript-handle-footer', 'sa-handle-footer' ) as $h ) wp_dequeue_script( $h ); }
		return;
	}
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
/** Engage 360 has its own sign-up pop-up. Only that pop-up is blocked: its messages and events keep working. */
add_action( 'wp_head', function () { if ( ! ww_v( 'rules', 'pop', 'eng' ) ) return; ?><style>iframe[id^="engage360_onsite"],iframe[src*="/onsitepush/"]{display:none!important}</style><script>new MutationObserver(l=>{for(const m of l)for(const n of m.addedNodes)if(n.nodeName==='IFRAME'&&/^engage360_onsite|\/onsitepush\//.test(n.id+(n.getAttribute('src')||''))){n.remove();document.body.style.removeProperty('overflow')}}).observe(document.documentElement,{childList:true,subtree:true})</script><?php }, 3 );
/** The header floats over the banner when the banner is the first thing on the homepage. */
add_filter( 'body_class', function ( $c ) { if ( is_front_page() ) { $o = (array) get_option( 'ww_set', array() ); $a = array_keys( ww_schema()['home'][2] ); $r = array_values( array_intersect( $o['home']['_order'] ?? array(), $a ) ); $r = array_merge( $r, array_diff( $a, $r ) ); $off = $o['home']['_off'] ?? array( 'touch', 'quote', 'own1', 'own2' ); $r = array_values( array_diff( $r, $off ) ); if ( 'banners' === ( $r[0] ?? '' ) && ww_banners() ) $c[] = 'ovl'; if ( ! ww_v( 'bar', 'bar', 'on' ) ) $c[] = 'nobar'; } return $c; } );
