<?php
/** @version 3.5.0 */
defined( 'ABSPATH' ) || exit;
$p = ww_phone10( get_user_meta( get_current_user_id(), 'billing_phone', true ) ); ?>
<div class="aw"><header class="awh"><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>" aria-label="Change your picture"><?php echo ww_avatar(); // phpcs:ignore ?><u><?php echo ww_icon( 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4' ); ?></u></a><div><h1><span class="fw">Hello,</span> <?php echo esc_html( ww_first_name() ); ?></h1><?php if ( $p ) echo '<p>+91 ' . esc_html( $p ) . '</p>'; ?></div></header><?php do_action( 'woocommerce_account_navigation' ); ?><div class="awc woocommerce-MyAccount-content"><?php do_action( 'woocommerce_account_content' ); ?></div></div>
