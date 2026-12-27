<?php
/** Product index, cards, listing pages, search, wishlist. */
defined( 'ABSPATH' ) || exit;

/** Craft, kind and colour. The 67 launch products come from products.json; newer ones are read from their categories and name. */
function ww_tags( WC_Product $p ) {
	$i = ww_info( $p->get_slug(), $p->get_id() );
	if ( isset( $i['cat'], $i['kind'], $i['col'] ) ) return array( $i['cat'], $i['kind'], $i['col'], $i['short'] ?? '', $i['sub'] ?? '' );
	$slugs = wp_get_post_terms( $p->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	$t = strtolower( $p->get_name() . ' ' . implode( ' ', is_array( $slugs ) ? $slugs : array() ) );
	$cat = '';
	foreach ( array( 'zari' => 'zari', 'ikat' => 'ikat', 'jamdani' => 'jamdani', 'kalamkari' => 'kalamkari', 'linen' => 'linen', 'print' => 'print', 'cotton' => 'hand', 'handloom' => 'hand' ) as $w => $c ) if ( str_contains( $t, $w ) ) { $cat = $c; break; }
	$kind = str_contains( $t, 'kurt' ) ? 'kurta' : ( preg_match( '/trouser|pant/', $t ) ? 'trouser' : 'shirt' );
	$col = '';
	foreach ( array( 'blue' => 'blue|indigo|sky|navy', 'green' => 'green|olive|sage|mint', 'red' => 'red|wine|maroon|ruby|crimson|merlot', 'pink' => 'pink|rose|peach', 'brown' => 'brown|cocoa|mocha|toffee', 'black' => 'black|onyx', 'grey' => 'grey|charcoal|ash', 'beige' => 'beige|sand|mustard|taupe', 'white' => 'white|ivory|cream' ) as $c => $re ) if ( preg_match( "/$re/", $t ) ) { $col = $c; break; }
	return array( $cat, $kind, $col, '', '' );
}

/** Everything the cards need, for every visible product. Rebuilt only when a product or its stock changes. */
function ww_index() {
	static $x = null;
	if ( null !== $x ) return $x;
	$key = 'ww_index_' . WW_VER; $ver = WC_Cache_Helper::get_transient_version( 'product' );
	$c = get_transient( $key );
	if ( is_array( $c ) && ( $c['v'] ?? '' ) === $ver ) return $x = $c['x'];
	$x = array(); $new = get_term_by( 'slug', 'new-arrivals', 'product_cat' );
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) ) as $p ) {
		if ( ! in_array( $p->get_catalog_visibility(), array( 'visible', 'catalog', 'search' ), true ) ) continue;
		list( $n, $m, $o ) = ww_prices( $p );
		if ( $n <= 0 ) continue;
		list( $cat, $kind, $col, $short, $sub ) = ww_tags( $p );
		$g = $p->get_gallery_image_ids(); $d = $p->get_date_created();
		$x[ $p->get_id() ] = array(
			'id' => $p->get_id(), 'slug' => $p->get_slug(), 'n' => $p->get_name(), 'u' => $p->get_permalink(), 'p' => $n, 'm' => $m, 'o' => $o, 'in' => ww_can( $p ),
			'i' => (int) $p->get_image_id(), 'i2' => (int) ( $g[0] ?? 0 ), 'c' => $cat, 'k' => $kind, 'col' => $col, 'short' => $short ?: $p->get_name(), 'sub' => $sub ?: ucfirst( trim( ( WW_CATS[ $cat ][0] ?? '' ) . ' ' . $kind ) ),
			'd' => $d ? $d->getTimestamp() : 0, 's' => (int) $p->get_total_sales(), 'nw' => $d && $d->getTimestamp() > time() - 60 * DAY_IN_SECONDS, 'sale' => has_term( 'sale', 'product_cat', $p->get_id() ),
			'r' => $p->get_review_count() ? array( round( (float) $p->get_average_rating(), 1 ), $p->get_review_count() ) : null,
			'z' => array_map( fn( $z ) => array( $z['id'], $z['s'], $z['in'] ? 1 : 0, $z['c'] ), ww_sizes( $p ) ),
		);
	}
	set_transient( $key, array( 'v' => $ver, 'x' => $x ), DAY_IN_SECONDS );
	return $x;
}

/** cat => [name, picture, page, kicker] */
const WW_CATS = array(
	'shirt' => array( 'Shirts', '', 'men' ), 'ikat' => array( 'Ikat', 'f_ikat', 'ikat-shirts' ), 'jamdani' => array( 'Jamdani', 'f_jamdani', 'jamdani-shirts' ), 'kalamkari' => array( 'Kalamkari', 'f_kalamkari', 'kalamkari-shirts' ),
	'zari' => array( 'Zari', 'f_zari', 'zari-shirts-kurtas' ), 'hand' => array( 'Cotton', 'f_hand', 'south-cotton-shirts' ), 'linen' => array( 'Linen', 'f_linen', 'men/linen-shirts-for-men' ), 'print' => array( 'Printed', 'f_print', 'printed-shirts' ),
	'kurta' => array( 'Kurtas', 'f_kurta', 'product-category/men/kurthas' ), 'trouser' => array( 'Trousers', 'f_trouser', 'linen-pants' ), 'sale' => array( 'Clearance', '', 'product-category/sale' ),
);
function ww_in_cat( $x, $c ) {
	if ( '' === $c ) return true;
	if ( 'sale' === $c ) return $x['sale'];
	return in_array( $c, array( 'shirt', 'kurta', 'trouser' ), true ) ? $x['k'] === $c : $x['c'] === $c;
}

/** WordPress pages that show the listing, and what they start with. */
const WW_LIST_PAGES = array( 'men' => '', 'shop' => '', 'shop-full-width' => '', 'essentials' => '', 'premium-edit' => '|high', 'new-arrivals' => '|new', 'best-sellers' => '|best', 'ikat-shirts' => 'ikat', 'jamdani-shirts' => 'jamdani', 'kalamkari-shirts' => 'kalamkari', 'zari-shirts-kurtas' => 'zari', 'linen-shirts-for-men' => 'linen', 'south-cotton-shirts' => 'hand', 'printed-shirts' => 'print', 'linen-pants' => 'trouser' );
function ww_list_page() {
	if ( ! is_page() ) return null;
	$s = get_post_field( 'post_name', get_queried_object_id() );
	return isset( WW_LIST_PAGES[ $s ] ) ? explode( '|', WW_LIST_PAGES[ $s ] . '|' ) : null;
}
function ww_is_list() { return is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) || null !== ww_list_page(); }

add_filter( 'template_include', function ( $t ) {
	if ( is_front_page() ) return WW_DIR . '/front-page.php';
	if ( ww_is_list() ) return WW_DIR . '/listing.php';
	return $t;
}, 99 );

const WW_HEART = 'M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5';

/** Listing card. */
function ww_lcard( $x, $n = 9 ) {
	$pr = '<strong>' . ww_rs( $x['p'] ) . '</strong>' . ( $x['o'] ? '<s>' . ww_rs( $x['m'] ) . '</s><em>' . $x['o'] . '% off</em>' : '' );
	$star = $x['r'] ? '<span class="rt0"><span class="vh">Rated </span>' . number_format( $x['r'][0], 1 ) . ww_icon( 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.200l1.100-6.200L3 9.600l6.200-.9z' ) . '<small>' . (int) $x['r'][1] . '</small></span>' : '';
	return sprintf( '<article class="lc" data-id="%d" data-c="%s" data-k="%s" data-col="%s" data-p="%s" data-o="%d" data-d="%d" data-s="%d" data-in="%d" data-sale="%d" data-z="%s"><a href="%s"><span class="im">%s%s%s</span><span class="tx"><b>%s</b><small>%s</small><span class="pr">%s</span></span></a><div class="ft"><span class="on5"><strong>%s</strong> online</span>%s</div><button type="button" class="hb" data-h="%d" aria-pressed="false" aria-label="Save %s">%s</button></article>',
		$x['id'], esc_attr( $x['c'] ), esc_attr( $x['k'] ), esc_attr( $x['col'] ), esc_attr( $x['p'] ), $x['o'], $x['d'], $x['s'], $x['in'], $x['sale'], esc_attr( wp_json_encode( $x['z'] ) ), esc_url( $x['u'] ),
		wp_get_attachment_image( $x['i'], 'woocommerce_single', false, array( 'alt' => '', 'loading' => $n < 2 ? 'eager' : 'lazy', 'sizes' => '(min-width:1100px) 300px, (min-width:768px) 32vw, 48vw' ) ),
		! $x['in'] ? '<span class="ot">Sold out</span>' : ( $x['nw'] ? '<span class="ot">New</span>' : '' ), $star, esc_html( $x['short'] ), esc_html( $x['sub'] ), $pr, ww_rs( ww_online( $x['p'] ) ),
		$x['in'] ? '<button type="button" class="qa" data-qa="' . $x['id'] . '" aria-label="Add ' . esc_attr( $x['n'] ) . ' to bag">Add</button>' : '', $x['id'], esc_attr( $x['n'] ), ww_icon( WW_HEART ) );
}

/** The hover photo loads only when a mouse reaches the card, so phones never fetch it. */
function ww_later( $h ) { return str_replace( array( ' src="', ' srcset="', ' loading="lazy"' ), array( ' data-no-lazy="1" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" data-s="', ' data-ss="', '' ), $h ); }
/** Homepage card. */
function ww_hcard( $x, $row = true, $n = 0 ) {
	$tag = 'zari' === $x['c'] ? array( 'Festive', 'bg-[#F3E3B5] text-[#6B4A12]' ) : ( $x['nw'] ? array( 'New-In', 'bg-[#23356B] text-white' ) : null );
	$img = fn( $id, $c ) => wp_get_attachment_image( $id, 'woocommerce_single', false, array( 'alt' => '', 'loading' => 'lazy', 'class' => $c, 'sizes' => '(min-width:1100px) 340px, 76vw' ) );
	$a = '<div class="relative"><a class="group block rounded-2xl bg-white transition-[box-shadow,transform] duration-500 ' . ( $row ? 'border border-[#EDEAE4] p-2 hover:-translate-y-1 hover:shadow-[0_24px_48px_-24px_rgba(29,27,22,0.25)]' : '' ) . '" href="' . esc_url( $x['u'] ) . '"><div class="relative aspect-[5/7] overflow-hidden rounded-xl bg-[#F2F0EC]">'
		. $img( $x['i'], 'absolute inset-0 size-full object-cover transition-[opacity,transform] duration-700 ease-out ' . ( $x['i2'] ? 'group-hover:scale-[1.03] group-hover:opacity-0' : '' ) )
		. ( $x['i2'] ? ww_later( $img( $x['i2'], 'ww-2nd absolute inset-0 size-full scale-[1.06] object-cover opacity-0 transition-[opacity,transform] duration-700 ease-out group-hover:scale-100 group-hover:opacity-100' ) ) : '' )
		. ( $tag ? '<span class="absolute left-0 top-3 rounded-r-md px-3 py-1.5 text-[11px] font-medium ' . $tag[1] . '">' . $tag[0] . '</span>' : '' )
		. ( $x['o'] ? '<span class="absolute bottom-3 left-3 rounded-md bg-white/90 px-2 py-1 text-[11px] font-medium text-[#9A3B1E] backdrop-blur">' . $x['o'] . '% off</span>' : '' )
		. '</div><div class="flex items-start justify-between gap-3 px-2 pb-2 pt-3.5"><div class="min-w-0"><div class="truncate text-[15px] font-medium text-[#1D1B16]">' . esc_html( $x['n'] ) . '</div><div class="mt-0.5 text-[13px] font-light text-[#6B655E]">' . esc_html( WW_CATS[ $x['c'] ][0] ?? ucfirst( $x['k'] ) ) . '</div></div><div class="shrink-0 text-right"><div class="text-[16px] font-light text-[#1D1B16]">' . ww_rs( $x['p'] ) . '</div>' . ( $x['o'] ? '<div class="text-[12px] font-light text-[#6B655E] line-through">' . ww_rs( $x['m'] ) . '</div>' : '' )
		. '</div></div></a><button type="button" data-h="' . $x['id'] . '" aria-pressed="false" aria-label="Save ' . esc_attr( $x['n'] ) . '" class="ehb absolute ' . ( $row ? 'right-5 top-5' : 'right-3 top-3' ) . ' grid size-9 place-items-center rounded-md bg-white/90 backdrop-blur transition-transform duration-200 hover:scale-110"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="size-[18px] text-[#1D1B16]"><path d="' . WW_HEART . '"/></svg></button></div>';
	return $row ? '<div class="reveal w-[76vw] shrink-0 snap-start sm:w-[44vw] md:w-[32vw] lg:w-[25vw] xl:w-[22vw] 2xl:w-[340px]" style="transition-delay:' . min( $n * 90, 360 ) . 'ms">' . $a . '</div>' : $a;
}
function ww_pick( $f, $sort, $n ) {
	$x = array_filter( ww_index(), fn( $p ) => $p['in'] && $p['i'] && ( ! $f || $f( $p ) ) );
	usort( $x, 'sales' === $sort ? fn( $a, $b ) => $b['s'] <=> $a['s'] : fn( $a, $b ) => $b['d'] <=> $a['d'] );
	return array_slice( $x, 0, $n );
}

/** [ww_products craft="ikat"] for story and craft pages. */
add_shortcode( 'ww_products', function ( $a ) {
	$a = shortcode_atts( array( 'craft' => '', 'number' => 6 ), $a ); $o = '';
	foreach ( ww_pick( fn( $p ) => ww_in_cat( $p, $a['craft'] ), 'sales', (int) $a['number'] ) as $x )
		$o .= sprintf( '<a href="%s">%s<b>%s</b><span class="pr"><strong>%s</strong>%s</span></a>', esc_url( $x['u'] ), wp_get_attachment_image( $x['i'], 'woocommerce_single', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width:768px) 260px, 46vw' ) ), esc_html( $x['n'] ), ww_rs( $x['p'] ), $x['o'] ? ' <s>' . ww_rs( $x['m'] ) . '</s>' : '' );
	return '<div class="rail">' . $o . '</div>';
} );

/* ---------- wishlist: kept on the device, and on the account once signed in ---------- */
function ww_wish_saved( $uid ) {
	$w = get_user_meta( $uid, '_ww_wish', true );
	if ( is_array( $w ) ) return array_map( 'intval', $w );
	global $wpdb; $t = $wpdb->prefix . 'yith_wcwl';
	$w = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) ? $wpdb->get_col( $wpdb->prepare( "SELECT prod_id FROM `$t` WHERE user_id=%d", $uid ) ) : array(); // phpcs:ignore
	return array_map( 'intval', $w );
}
add_action( 'wc_ajax_ww_wish', function () {
	$ids = array_filter( array_map( 'intval', explode( ',', wp_unslash( $_POST['ids'] ?? '' ) ) ) ); // phpcs:ignore
	$uid = get_current_user_id();
	if ( $uid ) {
		if ( empty( $_POST['save'] ) ) $ids = array_merge( $ids, ww_wish_saved( $uid ) ); // phpcs:ignore
		$ids = array_slice( array_values( array_unique( $ids ) ), 0, 200 ); update_user_meta( $uid, '_ww_wish', $ids );
	}
	$x = ww_index(); $h = '';
	foreach ( $ids as $id ) if ( isset( $x[ $id ] ) ) $h .= ww_lcard( $x[ $id ] );
	wp_send_json( array( 'ids' => array_values( $ids ), 'html' => $h ) );
} );

/* ---------- search ---------- */
/** All the words a product can be found by. */
function ww_words( $x ) { $c = array( 'hand' => 'cotton handloom south', 'print' => 'printed print', 'trouser' => 'trousers pants' ); return strtolower( html_entity_decode( $x['n'] . ' ' . $x['short'] . ' ' . $x['sub'] . ' ' . $x['col'] . ' ' . $x['c'] . ' ' . ( $c[ $x['c'] ] ?? '' ) . ' ' . $x['k'] . ' ' . ( $c[ $x['k'] ] ?? '' ) ) ); }
/** Same rules as the panel in ww.js: every word must match, one wrong letter is forgiven. */
function ww_match( $q, $x ) {
	$have = preg_split( '/[^a-z0-9]+/', ww_words( $x ), -1, PREG_SPLIT_NO_EMPTY ); $all = ww_words( $x );
	foreach ( ww_query( $q ) as $w ) { if ( str_contains( $all, $w ) ) continue; $ok = false; if ( strlen( $w ) > 3 ) foreach ( $have as $h ) if ( abs( strlen( $h ) - strlen( $w ) ) < 2 && levenshtein( $h, $w ) < 2 ) { $ok = true; break; } if ( ! $ok ) return false; }
	return true;
}
function ww_query( $q ) { $o = array(); foreach ( preg_split( '/[^a-z0-9]+/', strtolower( $q ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) { if ( in_array( $w, array( 'for', 'men', 'mens', 'man', 'the', 'in', 'and', 'with' ), true ) ) continue; $o[] = strlen( $w ) > 3 && str_ends_with( $w, 's' ) ? substr( $w, 0, -1 ) : $w; } return $o; }
/** Small product list for the search panel. */
add_action( 'wc_ajax_ww_find', function () {
	$o = array(); $x = ww_index(); uasort( $x, fn( $a, $b ) => array( $b['in'], $b['s'] ) <=> array( $a['in'], $a['s'] ) );
	foreach ( $x as $p ) $o[] = array( html_entity_decode( $p['short'] ), html_entity_decode( $p['sub'] ) . ( $p['in'] ? '' : ', sold out' ), ww_rs( $p['p'] ), $p['u'], (string) wp_get_attachment_image_url( $p['i'], 'woocommerce_gallery_thumbnail' ), ww_words( $p ) );
	wp_send_json( $o );
} );
