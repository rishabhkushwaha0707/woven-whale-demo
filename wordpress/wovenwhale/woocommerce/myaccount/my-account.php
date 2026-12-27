<?php
/** @version 3.5.0 */
defined( 'ABSPATH' ) || exit;
$u = wp_get_current_user(); ?>
<div class="aw"><h1><span class="fw">Hello,</span> <?php echo esc_html( $u->first_name ?: $u->display_name ); ?></h1><?php do_action( 'woocommerce_account_navigation' ); ?><div class="awc woocommerce-MyAccount-content"><?php do_action( 'woocommerce_account_content' ); ?></div></div>
