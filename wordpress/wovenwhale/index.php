<?php
/** Pages, bag, checkout and account until each gets its own design. */
defined( 'ABSPATH' ) || exit;
get_header();
echo '<main id="info"><div class="wp">';
if ( have_posts() ) {
	while ( have_posts() ) { the_post();
		if ( is_singular() ) { the_title( '<h1>', '</h1>' ); the_content(); }
		else printf( '<h2><a href="%s">%s</a></h2>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
	}
	the_posts_pagination();
} else echo '<h1>Nothing here</h1><p>Try the search at the top.</p>';
echo '</div></main>';
get_footer();
