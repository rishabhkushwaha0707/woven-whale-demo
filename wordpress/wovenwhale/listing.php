<?php
/** Shop, categories, search. All cards are in the page; filters and sorting run in the browser. */
defined( 'ABSPATH' ) || exit;
$cat = ''; $sort = 'rec'; $title = ww_tok( ww_v( 'shop', 'list', 'title' ) ); $only = null; $lp = ww_list_page();
if ( $lp ) { $cat = $lp[0]; $sort = $lp[1] ?: 'rec'; if ( $cat ) $title = ww_cats()[ $cat ][0]; elseif ( ! in_array( get_post_field( 'post_name' ), array( 'men', 'shop', 'shop-full-width' ), true ) ) $title = get_the_title( get_queried_object_id() ); }
elseif ( is_search() ) {
	$q = trim( get_search_query( false ) ); $title = 'Results for “' . $q . '”'; $only = array_keys( array_filter( ww_index(), fn( $x ) => ww_match( $q, $x ) ) );
} elseif ( is_product_taxonomy() ) {
	$t = get_queried_object(); $title = html_entity_decode( $t->name );
	$map = array( 'kurthas' => 'kurta', 'kurtas' => 'kurta', 'sale' => 'sale', 'ikat' => 'ikat', 'jamdani' => 'jamdani', 'kalamkari' => 'kalamkari', 'zari-shirts' => 'zari', 'printed-shirt' => 'print', 'linen-pants' => 'trouser', 'trousers' => 'trouser', 'linen-shirts' => 'linen', 'shirts' => 'shirt', 'men' => '', 'mens-clothing' => '' );
	if ( 'product_cat' === $t->taxonomy && isset( $map[ $t->slug ] ) && ( '' === $map[ $t->slug ] || isset( ww_cats()[ $map[ $t->slug ] ] ) ) ) { $cat = $map[ $t->slug ]; $title = $cat ? ww_cats()[ $cat ][0] : ww_tok( ww_v( 'shop', 'list', 'title' ) ); }
	elseif ( 'new-arrivals' === $t->slug ) $sort = 'new';
	else $only = get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => $t->taxonomy, 'terms' => $t->term_id ) ) ) ); // phpcs:ignore
}
$gc = sanitize_key( $_GET['craft'] ?? '' ); if ( $gc && isset( ww_cats()[ $gc ] ) && ! is_search() ) { $cat = $gc; $title = ww_cats()[ $gc ][0]; } // phpcs:ignore
$all = ww_index(); if ( null !== $only ) $all = array_intersect_key( $all, array_flip( $only ) );
/* Recommended: in stock first, then a mix of what sells and what is new. */
$now = time();
uasort( $all, fn( $a, $b ) => array( $b['in'], $b['s'] + max( 0, 60 - ( $now - $b['d'] ) / DAY_IN_SECONDS ) ) <=> array( $a['in'], $a['s'] + max( 0, 60 - ( $now - $a['d'] ) / DAY_IN_SECONDS ) ) );
$cnt = fn( $c ) => count( array_filter( $all, fn( $x ) => ww_in_cat( $x, $c ) ) );
$w = '<svg class="whale" viewBox="0 0 1000 1142" aria-hidden="true"><use href="#whale"></use></svg>';
$tick = '<i class="tk">' . ww_icon( 'M5 12.5l4.5 4.5L19 7.5' ) . '</i>'; $xb = '<button class="ic" data-x aria-label="Close">' . ww_icon( 'M6 6l12 12M18 6L6 18' ) . '</button>';
$is = ww_icon( 'M7 4v16M3.5 16.5L7 20l3.5-3.5M17 20V4M13.5 7.5L17 4l3.5 3.5' ); $if = ww_icon( 'M4 7h9M17 7h3M15 4.5v5M4 17h3M11 17h9M9 14.5v5' );
$zs = $zw = array(); foreach ( $all as $x ) foreach ( $x['z'] as $z ) if ( is_numeric( $z[1] ) ) $zw[ $z[1] ] = 1; elseif ( strlen( $z[1] ) < 5 ) $zs[ $z[1] ] = 1;
$zo = array_flip( array( 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL', '5XL' ) ); $zs = array_keys( $zs ); usort( $zs, fn( $a, $b ) => ( $zo[ $a ] ?? 99 ) <=> ( $zo[ $b ] ?? 99 ) ); $zw = array_keys( $zw ); sort( $zw );
$cut = array_values( array_filter( array_map( 'absint', explode( ',', ww_v( 'shop', 'list', 'prices' ) ) ) ) ); sort( $cut ); $prs = array(); if ( $cut ) { $prs[ '0-' . ( $cut[0] - 1 ) ] = 'Below ' . ww_rs( $cut[0] ); foreach ( $cut as $k => $v ) if ( isset( $cut[ $k + 1 ] ) ) $prs[ $v . '-' . ( $cut[ $k + 1 ] - 1 ) ] = ww_rs( $v ) . ' to ' . ww_rs( $cut[ $k + 1 ] - 1 ); $prs[ end( $cut ) . '-9999999' ] = ww_rs( end( $cut ) ) . ' and above'; }
get_header(); $wd = explode( ' ', $title, 2 );
?>
<main id="shop" data-cat="<?php echo esc_attr( $cat ); ?>" data-sort="<?php echo esc_attr( $sort ); ?>"><header class="lh"><div><h1 id="lt"><span class="fw"><?php echo esc_html( $wd[0] ); ?></span> <?php echo esc_html( $wd[1] ?? '' ); ?></h1><p class="lcnt" id="lc" role="status"><?php echo $cnt( $cat ); ?> products</p></div><div class="lb2"><button type="button" data-open="srt"><?php echo $is; ?><span class="so1">Recommended</span></button><button type="button" data-open="flt"><?php echo $if; ?>Filter<span class="fc"></span></button></div></header>
<?php if ( null === $only ) : ?><div class="cr0" id="lcat" role="group" aria-label="Browse by craft and type"><a href="<?php echo ww_url( 'men' ); ?>" data-cat=""<?php echo $cat ? '' : ' aria-current="page"'; ?>><i><?php echo $w; ?></i><span><b>All</b></span></a><?php foreach ( ww_cats() as $k => $c ) if ( $c[1] ) printf( '<a href="%s" data-cat="%s"%s><i>%s</i><span><b>%s</b></span></a>', ww_link( $c[2] ), esc_attr( $k ), $k === $cat ? ' aria-current="page"' : '', ww_img( $c[1], 'loading="lazy" data-one', '', 'thumbnail' ), esc_html( $c[0] ) ); // phpcs:ignore  ?></div><?php endif; ?>
<div class="qs" id="lqs" role="group" aria-label="Quick filters"><span>Size</span><?php foreach ( $zs as $z ) echo "<button type=\"button\" data-f=\"size\" data-v=\"$z\" aria-pressed=\"false\">$z</button>"; ?></div>
<div id="lap"></div><div class="lg" id="lg"><?php $n = 0; foreach ( $all as $x ) echo ww_lcard( $x, $n++ ); // phpcs:ignore ?></div>
<div id="lnone" class="tl hole"<?php echo $all ? ' hidden' : ''; ?>><?php echo $w; ?><p><?php echo ww_t( ww_v( 'shop', 'list', 'none' ) ); ?></p><a class="both" href="<?php echo ww_url( 'men' ); ?>">See all products</a></div>
<div id="lmore"><p id="lseen" class="soft"></p><div class="pgb"><i></i></div><button type="button" class="buy">Show more</button></div></main>
<div class="bar sb2"><button type="button" data-open="srt"><?php echo $is; ?>Sort</button><button type="button" data-open="flt"><?php echo $if; ?>Filter<span class="fc"></span></button></div>
<dialog id="flt" aria-labelledby="flt-t"><div><div class="grab"></div><div class="dh"><h2 id="flt-t">Filter</h2><?php echo $xb; ?></div><div id="fb"><div id="ft" role="group" aria-label="Filter by"><?php foreach ( array( 'cat' => 'Craft and type', 'size' => 'Size', 'waist' => 'Waist', 'col' => 'Colour', 'pr' => 'Price', 'stock' => 'Stock' ) as $k => $l ) printf( '<button type="button" data-ft="%s" aria-pressed="%s">%s</button>', $k, 'cat' === $k ? 'true' : 'false', $l ); ?></div><div id="fp"><?php
$row = fn( $f, $v, $l, $pic = '', $c = null ) => sprintf( '<button type="button" data-f="%s" data-v="%s" aria-pressed="false">%s<span>%s%s</span>%s</button>', $f, esc_attr( $v ), $pic, esc_html( $l ), null === $c ? '' : '<small>' . (int) $c . '</small>', $tick );
echo '<div class="fr" data-fp="cat">' . $row( 'cat', '', 'All products', "<span class=\"wh\">$w</span>", count( $all ) ); foreach ( ww_cats() as $k => $c ) echo $row( 'cat', $k, $c[0], $c[1] ? ww_img( $c[1], 'loading="lazy" data-one', '', 'thumbnail' ) : "<span class=\"wh\">$w</span>", $cnt( $k ) ); echo '</div><div class="fr" data-fp="size" hidden>'; foreach ( $zs as $z ) echo $row( 'size', $z, $z ); echo '</div><div class="fr" data-fp="waist" hidden>'; foreach ( $zw as $z ) echo $row( 'size', $z, $z );
echo '</div><div class="fr" data-fp="col" hidden>'; foreach ( ww_colours() as $k => $h ) echo $row( 'col', $k, $h[0], '<span class="cd" style="background:' . esc_attr( $h[1] ) . '"></span>', count( array_filter( $all, fn( $x ) => $x['col'] === $k ) ) );
echo '</div><div class="fr" data-fp="pr" hidden>'; foreach ( $prs as $k => $l ) echo $row( 'pr', $k, $l ); echo '</div><div class="fr" data-fp="stock" hidden>' . $row( 'stock', '1', 'In stock only' ) . '</div>'; ?></div></div><div class="ff"><button type="button" class="buy" id="fx">Clear all</button><button type="button" class="go" id="fs">Show products</button></div></div></dialog>
<dialog id="srt" aria-labelledby="srt-t"><div><div class="grab"></div><div class="dh"><h2 id="srt-t"><span class="fw">Sort</span> by</h2><?php echo $xb; ?></div><div id="sb1" role="group" aria-label="Sort by"><?php foreach ( array( 'rec' => 'Recommended', 'best' => 'Best selling', 'new' => 'New in', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'off' => 'Biggest discount' ) as $k => $l ) printf( '<button type="button" data-so="%s" aria-pressed="%s">%s%s</button>', $k, $k === $sort ? 'true' : 'false', $l, ww_icon( 'M5 12.5l4.5 4.5L19 7.5' ) ); ?></div></div></dialog>
<?php get_footer();
