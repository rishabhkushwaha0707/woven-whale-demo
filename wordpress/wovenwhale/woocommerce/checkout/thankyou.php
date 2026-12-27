<?php
/** @version 8.1.0 */
defined( 'ABSPATH' ) || exit; ?>
<div id="pay" class="pg woocommerce-order"><div><div class="kg0 one"><?php if ( $order ) : do_action( 'woocommerce_before_thankyou', $order->get_id() );
	$fail = $order->has_status( 'failed' ); ?>
<section class="tl k3c"><i class="<?php echo $fail ? 'bad3' : 'good3'; ?>"><?php echo $fail ? '!' : ww_icon( 'M5 12.5l4.500 4.500L19 7.500' ); ?></i>
<?php if ( $fail ) : ?><h1>Payment did not go through</h1><p>Your order is saved. If money left your account, your bank sends it back in a few working days.</p><a class="go" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">Try again</a>
<?php else : ?><h1>Thank you, <?php echo esc_html( $order->get_billing_first_name() ); ?></h1><p>Your order is placed. We send updates to +91 <?php echo esc_html( $order->get_billing_phone() ); ?>.</p><?php if ( $order->get_meta( '_ww_account' ) ) echo '<p>We emailed ' . esc_html( $order->get_billing_email() ) . ' a link to set your password. After that, this order is in your account.</p>'; ?>
<div class="big3 kth"><?php foreach ( array_slice( $order->get_items(), 0, 4 ) as $it ) { $p = $it->get_product(); if ( $p ) echo $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); } ?></div>
<div class="k3d"><p><span>Order number</span><b><?php echo esc_html( $order->get_order_number() ); ?></b></p><p><span><?php echo 'cod' === $order->get_payment_method() ? 'To pay on delivery' : 'Paid online'; ?></span><b><?php echo ww_rs( $order->get_total() ); ?></b></p><p><span>Delivery to</span><b><?php echo esc_html( $order->get_billing_city() . ' ' . $order->get_billing_postcode() ); ?></b></p></div>
<ol class="k3s"><li class="on"><b>Order placed</b><small>Today</small></li><li><b>Packed and sent</b><small>In 1 to 2 working days</small></li><li><b>Delivered</b><small>Tracking link comes by SMS, WhatsApp or email</small></li></ol>
<a class="go" href="<?php echo ww_url( 'men' ); ?>">Continue shopping</a><a class="line" href="https://wa.me/918977717201?text=<?php echo rawurlencode( 'Hi, I have a question about order ' . $order->get_order_number() . '.' ); ?>">Ask us on WhatsApp</a><?php endif; ?></section>
<?php if ( ! $fail ) do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); do_action( 'woocommerce_thankyou', $order->get_id() ); else : ?><section class="tl k3c"><h1>Thank you</h1><p>Your order has been received.</p></section><?php endif; ?></div></div></div>
