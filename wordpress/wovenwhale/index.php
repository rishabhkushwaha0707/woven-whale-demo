<?php
/** Pages, account and blog. */
defined( 'ABSPATH' ) || exit;
get_header();
$bag = is_cart(); $full = is_singular() && str_contains( get_post_field( 'post_content', get_queried_object_id() ), 'ww-page' );
if ( is_404() ) status_header( 404 );
echo '<main id="info"' . ( $bag ? ' data-openbag' : '' ) . ( is_page( 'wishlist' ) ? ' data-openwish' : '' ) . '>' . ( $full ? '' : '<div class="wp' . ( is_account_page() ? ' acc' : ' doc' ) . '">' );
if ( $bag || is_page( 'wishlist' ) ) echo '<h1>' . ( $bag ? 'Your bag' : 'Wishlist' ) . '</h1><p><button type="button" class="lk" data-open="' . ( $bag ? 'bag' : 'wish' ) . '">Open it again</button></p><p><a class="lk" href="' . ww_url( 'men' ) . '">See all products</a></p>'; // phpcs:ignore
elseif ( have_posts() ) {
	if ( is_account_page() ) wc_print_notices();
	if ( is_wc_endpoint_url( 'lost-password' ) ) echo '<h1>Reset your password</h1>';
	while ( have_posts() ) { the_post();
		if ( is_singular() ) { if ( ! $full && ! is_account_page() ) the_title( '<h1>', '</h1>' ); the_content(); }
		else printf( '<h2><a href="%s">%s</a></h2>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
	}
	the_posts_pagination();
} else echo '<h1>We could not find that page</h1><p>It may have moved. Try the search, or start here:</p><p><a class="go" href="' . ww_url( 'men' ) . '">See all products</a></p>'; // phpcs:ignore
echo ( $full ? '' : '</div>' ) . '</main>';
get_footer();
