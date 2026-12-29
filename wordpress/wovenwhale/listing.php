<?php
/** Shop, categories, search. All cards are in the page; filters and sorting run in the browser. */
defined( 'ABSPATH' ) || exit;
$cat = ''; $sort = 'rec'; $title = ww_tok( ww_v( 'shop', 'list', 'title' ) ); $only = null; $lp = ww_list_page();
if ( $lp ) { $cat = $lp[0]; $sort = $lp[1] ?: 'rec'; if ( $cat ) $title = ww_cats()[ $cat ][0]; elseif ( ! in_array( get_post_field( 'post_name' ), array( 'men', 'shop', 'shop-full-width' ), true ) ) $title = get_the_title( get_queried_object_id() ); }
elseif ( is_search() ) {
	$q = trim( get_search_query( false ) ); $title = 'Results for “' . $q . '”'; $only = array_keys( array_filter( ww_index(), fn( $x ) => ww_match( $q, $x ) ) );
} elseif ( is_product_taxonomy() ) {
	$t = get_queried_object(); $title = html_entity_decode( $t->name );
	$map = WW_CAT_MAP;
	if ( 'product_cat' === $t->taxonomy && isset( $map[ $t->slug ] ) && ( '' === $map[ $t->slug ] || isset( ww_cats()[ $map[ $t->slug ] ] ) ) ) { $cat = $map[ $t->slug ]; $title = $cat ? ww_cats()[ $cat ][0] : ww_tok( ww_v( 'shop', 'list', 'title' ) ); }
	elseif ( 'new-arrivals' === $t->slug ) $sort = 'new';
	else $only = get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => $t->taxonomy, 'terms' => $t->term_id ) ) ) ); // phpcs:ignore
}
$gc = sanitize_key( $_GET['craft'] ?? '' ); if ( $gc && isset( ww_cats()[ $gc ] ) && ! is_search() ) { $cat = $gc; $title = ww_cats()[ $gc ][0]; } // phpcs:ignore
$all = ww_index(); if ( null !== $only ) $all = array_intersect_key( $all, array_flip( $only ) );
/* Order and choice by hand, else automatic (inc/order.php). */
$ok = is_search() ? '' : ( $cat ? "c-$cat" : ( $lp ? ( in_array( get_post_field( 'post_name' ), array( 'shop', 'shop-full-width' ), true ) ? 'men' : get_post_field( 'post_name' ) ) : ( isset( $t ) && null !== $only ? 't-' . $t->slug : ( 'new' === $sort ? 'new-arrivals' : 'men' ) ) ) );
$hl = $ok ? ww_hand_list( $ok ) : null; $rest = 'men' !== $ok && null === $only ? ww_hand_list( 'men' ) : null;
if ( $hl && in_array( $cat, array( 'shirt', 'kurta' ), true ) ) { /* the All button still opens the whole shop */
	$more = array_diff_key( $rest ?? ww_auto_order( $all, 'rec' ), $hl ); foreach ( $hl as $i => $x ) $hl[ $i ]['k'] = $cat; foreach ( $more as $i => $x ) if ( $x['k'] === $cat ) $more[ $i ]['k'] = '-'; $all = $hl + $more;
} elseif ( $hl ) { $all = $hl; $sort = 'rec'; if ( $cat ) { $only = array_keys( $hl ); $cat = ''; } }
elseif ( $rest && in_array( $cat, array( 'shirt', 'kurta' ), true ) ) $all = $rest + ww_auto_order( array_filter( array_diff_key( $all, $rest ), fn( $x ) => $x['k'] === $cat ), 'rec' );
else $all = ww_auto_order( $all, 'rec' );
$w = '<svg class="whale" viewBox="0 0 1000 1142" aria-hidden="true"><use href="#whale"></use></svg>';
/* A page for one type is the shop with that type chosen. */
$kind = in_array( $cat, array( 'shirt', 'kurta' ), true ) ? $cat : ''; if ( $kind ) $cat = '';
$in = array_filter( $all, fn( $x ) => ww_in_cat( $x, $cat ) ); $kn = array(); foreach ( array( 'shirt', 'kurta' ) as $k ) if ( array_filter( $in, fn( $x ) => $x['k'] === $k ) ) $kn[] = $k;
$zs = array(); foreach ( $in as $x ) foreach ( $x['z'] as $z ) if ( $z[2] && strlen( $z[1] ) < 5 ) $zs[ $z[1] ] = 1;
$zo = array_flip( array( 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL', '5XL' ) ); $zs = array_map( 'strval', array_keys( $zs ) ); usort( $zs, fn( $a, $b ) => ( $zo[ $a ] ?? 99 ) <=> ( $zo[ $b ] ?? 99 ) ?: strcmp( $a, $b ) );
$base = null === $only && '' === $cat; $ar = ww_icon( 'M6 9l6 6 6-6' ); get_header(); $wd = explode( ' ', $title, 2 );
$kl = array( '' => 'All', 'shirt' => ww_cats()['shirt'][0] ?? 'Shirts', 'kurta' => ww_cats()['kurta'][0] ?? 'Kurtas' );
?>
<main id="shop" data-cat="<?php echo esc_attr( $cat ); ?>" data-kind="<?php echo esc_attr( $kind ); ?>" data-sort="<?php echo esc_attr( $sort ); ?>"<?php if ( $base ) printf( ' data-all="%s"', esc_attr( ww_tok( ww_v( 'shop', 'list', 'title' ) ) ) ); ?>><header class="lh"><div><h1 id="lt"><span class="fw"><?php echo esc_html( $wd[0] ); ?></span> <?php echo esc_html( $wd[1] ?? '' ); ?></h1><p class="lcnt" id="lc" role="status"><?php echo count( $kind ? array_filter( $in, fn( $x ) => $x['k'] === $kind ) : $in ); ?> products</p></div></header>
<div class="ltb"><?php if ( count( $kn ) > 1 ) : ?><div class="lkd" role="group" aria-label="Shirts or kurtas"><?php foreach ( $kl as $k => $l ) printf( '<button type="button" data-k0="%s" aria-pressed="%s">%s</button>', esc_attr( $k ), $k === $kind ? 'true' : 'false', esc_html( $l ) ); ?></div><?php endif; ?><div class="lsl"><?php if ( $zs ) : ?><label><span>Size</span><span class="slb"><b class="slv" aria-hidden="true">All</b><select id="lsz"><option value="">All</option><?php foreach ( $zs as $z ) echo '<option>' . esc_html( $z ) . '</option>'; ?></select><?php echo $ar; ?></span></label><?php endif; ?><label class="lso"><span>Sort</span><span class="slb"><b class="slv" aria-hidden="true">Featured</b><select id="lsr"><?php foreach ( array( 'rec' => 'Featured', 'best' => 'Best selling', 'new' => 'New in', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'off' => 'Biggest discount' ) as $k => $l ) printf( '<option value="%s"%s>%s</option>', $k, selected( $k, $sort, false ), $l ); ?></select><?php echo $ar; ?></span></label></div></div>
<div id="lap"></div><div class="lg" id="lg"><?php $n = 0; foreach ( $all as $x ) echo ww_lcard( $x, $n++ ); // phpcs:ignore ?></div>
<div id="lnone" class="tl hole"<?php echo $all ? ' hidden' : ''; ?>><?php echo $w; ?><p><?php echo ww_t( ww_v( 'shop', 'list', 'none' ) ); ?></p><a class="both" href="<?php echo ww_url( 'men' ); ?>">See all products</a></div>
<div id="lmore"><p id="lseen" class="soft"></p><div class="pgb"><i></i></div><button type="button" class="buy">Show more</button></div></main>
<?php get_footer();
