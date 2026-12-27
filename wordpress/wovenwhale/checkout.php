<?php
/** Checkout and order-placed pages: no menu, nothing to wander off to. */
defined( 'ABSPATH' ) || exit;
get_header(); ?>
<main id="info"><?php while ( have_posts() ) { the_post(); the_content(); } ?></main>
<?php get_footer();
