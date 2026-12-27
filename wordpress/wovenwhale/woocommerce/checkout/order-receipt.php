<?php
/** Behind the payment window. @version 3.2.0 */
defined( 'ABSPATH' ) || exit; ?>
<div id="pay" class="pg"><div><header class="pgh"><a class="ic" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Back to bag"><?php echo ww_icon( 'M15 5l-7 7 7 7' ); ?></a><h1 id="pay-t">Payment</h1><span class="lock"><?php echo ww_icon( 'M6 11h12v9H6zM8.500 11V8a3.500 3.500 0 0 1 7 0v3' ); ?><span>Secure</span></span></header>
<div class="kg0 one"><section class="tl rcp"><p class="rcs1">Amount to pay</p><p class="rcb"><?php echo ww_rs( $order->get_total() ); ?></p>
<div class="kth big3"><?php foreach ( array_slice( $order->get_items(), 0, 4 ) as $it ) { $p = $it->get_product(); if ( $p ) echo $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); } ?></div>
<p class="soft">Order <?php echo esc_html( $order->get_order_number() ); ?>. Choose how to pay in the window. If it does not open, use the button.</p>
<div class="rcf"><?php do_action( 'woocommerce_receipt_' . $order->get_payment_method(), $order->get_id() ); ?></div></section></div></div></div>
