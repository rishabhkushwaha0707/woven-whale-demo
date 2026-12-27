<?php
/** @version 9.3.0 */
defined( 'ABSPATH' ) || exit;
$ic = array( 'dashboard' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z', 'orders' => 'M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8', 'edit-address' => 'M12 21s7-6.300 7-11.500a7 7 0 1 0-14 0C5 14.700 12 21 12 21zM12 12a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z', 'edit-account' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.500 20.500c.6-4 3.700-6 7.500-6s6.900 2 7.500 6', 'customer-logout' => 'M10 4H5v16h5M15 8l4 4-4 4M19 12H9' );
global $wp; $on = isset( $wp->query_vars['view-order'] ) ? 'orders' : ''; ?>
<nav class="acn" aria-label="Account"><?php foreach ( wc_get_account_menu_items() as $k => $l ) { $a = $on ? $on === $k : str_contains( wc_get_account_menu_item_classes( $k ), 'is-active' ); printf( '<a href="%s"%s>%s<span>%s</span></a>', esc_url( wc_get_account_endpoint_url( $k ) ), $a ? ' class="on" aria-current="page"' : '', ww_icon( $ic[ $k ] ?? 'M5 12h14' ), esc_html( $l ) ); } // phpcs:ignore ?></nav>
