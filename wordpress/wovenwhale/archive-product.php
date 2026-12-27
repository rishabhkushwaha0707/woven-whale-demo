<?php
/** Shop and category pages (standard WooCommerce until the listing design goes in). */
defined( 'ABSPATH' ) || exit;
get_header();
echo '<main id="info"><div class="wp">'; woocommerce_content(); echo '</div></main>';
get_footer();
