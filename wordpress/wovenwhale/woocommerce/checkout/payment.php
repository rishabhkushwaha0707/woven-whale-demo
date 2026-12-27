<?php
/** @version 9.8.0 */
defined( 'ABSPATH' ) || exit;
if ( ! wp_doing_ajax() ) do_action( 'woocommerce_review_order_before_payment' );
$m = ww_method(); if ( ! empty( $available_gateways ) ) uksort( $available_gateways, fn( $a, $b ) => ( 'cod' === $a ) <=> ( 'cod' === $b ) );
$s = ww_sums(); $off = ww_online_off( $s['now'] - $s['cp'] ); ?>
<div id="payment" class="woocommerce-checkout-payment"><?php if ( WC()->cart->needs_payment() ) : ?><ul id="km" class="wc_payment_methods payment_methods methods"><?php
if ( empty( $available_gateways ) ) echo '<li>No payment method is available right now. Please message us on WhatsApp.</li>';
else foreach ( $available_gateways as $id => $g ) : $cod = 'cod' === $id; ?>
<li class="wc_payment_method payment_method_<?php echo esc_attr( $id ); ?>"><label for="payment_method_<?php echo esc_attr( $id ); ?>"><input id="payment_method_<?php echo esc_attr( $id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $id ); ?>" <?php checked( $id, $m ); ?> data-order_button_text="<?php echo esc_attr( $g->order_button_text ); ?>"><span><b><?php echo $cod ? 'Cash on delivery' : 'UPI, card or net banking'; ?></b><small><?php echo $cod ? ww_rs( WW_COD_FEE ) . ' fee. Pay when it arrives' : 'Pay online'; ?></small></span><?php if ( ! $cod ) echo '<em>Save ' . ww_rs( $off ) . '</em>'; ?></label><?php if ( ! $cod && $g->has_fields() ) : ?><div class="payment_box payment_method_<?php echo esc_attr( $id ); ?>"><?php $g->payment_fields(); ?></div><?php endif; ?></li>
<?php endforeach; ?></ul><?php endif; ?>
<div class="place-order"><?php do_action( 'woocommerce_review_order_before_submit' ); ?><button type="submit" class="go" name="woocommerce_checkout_place_order" id="place_order" value="Place order"><?php echo 'cod' === $m ? 'Place order' : 'Pay ' . ww_rs( $s['tot'] ); ?></button><?php do_action( 'woocommerce_review_order_after_submit' ); wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?></div></div>
<?php if ( ! wp_doing_ajax() ) do_action( 'woocommerce_review_order_after_payment' );
