<?php
/** @version 4.4.0 */
defined( 'ABSPATH' ) || exit;
$o = wc_get_orders( array( 'customer' => get_current_user_id(), 'limit' => 3 ) );
echo '<h2>Recent orders</h2>'; foreach ( $o as $x ) echo ww_order_card( $x ); // phpcs:ignore
if ( ! $o ) echo '<div class="tl hole"><p>No orders yet. When you buy, your orders show here.</p><a class="both" href="' . ww_url( 'men' ) . '">Start shopping</a></div>'; // phpcs:ignore
else echo '<p><a class="lk" href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">See all orders</a></p>'; ?>
<div class="aw2"><a class="tl" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>"><b>Saved address</b><small><?php $c = WC()->customer; echo esc_html( $c->get_billing_city() ? $c->get_billing_address_1() . ', ' . $c->get_billing_city() . ' ' . $c->get_billing_postcode() : 'None yet' ); ?></small></a><button type="button" class="tl" data-open="wish"><b>Wishlist</b><small>Shirts you saved</small></button><a class="tl" href="https://wa.me/918977717201"><b>Help</b><small>Chat on WhatsApp</small></a></div>
<?php do_action( 'woocommerce_account_dashboard' );
