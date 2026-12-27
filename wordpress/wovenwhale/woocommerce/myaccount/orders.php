<?php
/** @version 9.5.0 */
defined( 'ABSPATH' ) || exit;
echo '<h2>Your orders</h2>';
if ( $has_orders ) {
	foreach ( $customer_orders->orders as $o ) echo ww_order_card( wc_get_order( $o ) ); // phpcs:ignore
	if ( $customer_orders->max_num_pages > 1 ) { echo '<p class="awp">'; if ( $current_page > 1 ) printf( '<a class="lk" href="%s">Newer</a> ', esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ) ); if ( $current_page < $customer_orders->max_num_pages ) printf( '<a class="lk" href="%s">Older</a>', esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ) ); echo '</p>'; }
} else echo '<div class="tl hole"><p>No orders yet.</p><a class="both" href="' . ww_url( 'men' ) . '">Start shopping</a></div>'; // phpcs:ignore
