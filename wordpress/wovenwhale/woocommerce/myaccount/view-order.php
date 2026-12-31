<?php
/** @version 10.6.0 */
defined( 'ABSPATH' ) || exit;
$notes = $order->get_customer_order_notes(); $sent = $order->has_status( array( 'completed', 'shipped', 'received' ) ); $dead = $order->has_status( array( 'cancelled', 'refunded', 'failed', 'rto' ) ); ?>
<div class="vo"><p class="vob"><a class="lk" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">All orders</a></p><h2>Order <?php echo esc_html( $order->get_order_number() ); ?></h2>
<section class="tl"><p><b><?php echo esc_html( ww_status( $order ) ); ?></b></p><?php if ( ! $dead ) : ?><ol class="k3s"><li class="on"><b>Order placed</b><small><?php echo esc_html( wc_format_datetime( $order->get_date_created(), 'j M Y' ) ); ?></small></li><li<?php echo $sent ? ' class="on"' : ''; ?>><b>Packed and dispatched</b><small><?php echo $sent ? 'Done' : esc_html( ww_order_when( $order ) ); ?></small></li><li<?php echo $order->has_status( 'del' === ww_v( 'rules', 'after', 'comp' ) ? array( 'completed', 'received' ) : 'received' ) ? ' class="on"' : ''; ?>><b>Delivered</b></li></ol><?php endif; ?>
<?php foreach ( $notes as $n ) printf( '<div class="awn"><small>%s</small>%s</div>', esc_html( date_i18n( 'j M Y', strtotime( $n->comment_date ) ) ), wp_kses_post( wpautop( make_clickable( $n->comment_content ) ) ) ); ?>
<p class="awb"><?php if ( $order->needs_payment() ) printf( '<a class="go" href="%s">Pay now</a>', esc_url( $order->get_checkout_payment_url() ) ); if ( $sent && $tu = ww_track_url( $order ) ) printf( '<a class="go" href="%s" target="_blank" rel="noopener">See where it is now</a>', esc_url( $tu ) ); ?><a class="line" href="<?php echo ww_wa( 'Hi, I have a question about order ' . $order->get_order_number() . '.' ); ?>">Help with this order</a></p></section>
<?php ww_order_actions( $order ); ww_order_lines( $order ); ww_order_address( $order ); ?>
</div>
<?php do_action( 'woocommerce_after_order_details', $order );
