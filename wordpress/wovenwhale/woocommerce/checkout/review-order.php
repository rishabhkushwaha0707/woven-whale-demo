<?php
/** @version 5.2.0 */
defined( 'ABSPATH' ) || exit; ?>
<div id="kpd" class="shop_table woocommerce-checkout-review-order-table"><?php foreach ( WC()->cart->get_cart() as $it ) { $p = $it['data']; $l = ww_line_label( $it ); printf( '<div class="kit">%s<span><b>%s</b><small>%s</small></span><span>%s</span></div>', $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ), esc_html( wc_get_product( $it['product_id'] )->get_name() ), esc_html( ( $l ? $l . ', ' : '' ) . 'quantity ' . $it['quantity'] ), ww_rs( wc_get_price_to_display( $p ) * $it['quantity'] ) ); } echo ww_price_rows( ww_sums() ); ?><p class="soft">Prices include all taxes.</p></div>
