<?php
/** After buying: cancel, change size or piece, ask for an exchange or return. */
defined( 'ABSPATH' ) || exit;

function ww_mine( $o ) { return $o && is_user_logged_in() && (int) $o->get_customer_id() === get_current_user_id(); }
/** Nothing has left the workshop yet. */
function ww_after( $k ) { return ww_v( 'rules', 'after', $k ); }
function ww_can_cancel( $o ) { return ww_after( 'cancel' ) && $o->has_status( array( 'pending', 'on-hold', 'processing', 'failed' ) ) && (float) $o->get_total_refunded() <= 0; }
function ww_can_change( $o ) { return ww_after( 'swap' ) && $o->has_status( array( 'on-hold', 'processing' ) ) && (float) $o->get_total_refunded() <= 0; }
/** Delivered, as far as the shop knows. */
function ww_delivered( $o ) { return $o->has_status( array( 'completed', 'received' ) ); }
/** Policy: ask within 3 days of delivery. The team marks orders late at times, so the form stays open longer (Woven Whale > Money, delivery and orders); the team checks the date. */
function ww_can_ask( $o ) {
	if ( ! ww_delivered( $o ) || $o->get_meta( '_ww_req' ) ) return false;
	$d = (int) $o->get_meta( '_ww_delivered' ) ?: ( $o->get_date_completed() ? $o->get_date_completed()->getTimestamp() : 0 );
	return $d && $d > time() - ( max( 1, (int) ww_after( 'open' ) ) + ( 'del' === ww_after( 'comp' ) ? 0 : 7 ) ) * DAY_IN_SECONDS;
}
foreach ( array( 'completed', 'received' ) as $ww_s ) add_action( "woocommerce_order_status_$ww_s", function ( $id, $o ) { if ( ! $o->get_meta( '_ww_delivered' ) || 'received' === $o->get_status() ) { $o->update_meta_data( '_ww_delivered', time() ); $o->save(); } }, 10, 2 );
const WW_REQ = array( 'new' => 'We got your request', 'ok' => 'Approved', 'pickup' => 'Pickup booked', 'done' => 'Finished', 'no' => 'Not approved' );
/** Reasons, from the settings. */
function ww_why() { return array_filter( array( 'exchange' => ww_after( 'ex' ) ? ww_lines( ww_after( 'whyex' ) ) : array(), 'return' => ww_after( 'ret' ) ? ww_lines( ww_after( 'whyret' ) ) : array() ) ); }

/** Tell the shop by email. */
function ww_tell( $o, $sub, $text ) {
	$m = WC()->mailer(); $to = isset( $m->emails['WC_Email_New_Order'] ) ? $m->emails['WC_Email_New_Order']->get_recipient() : get_option( 'admin_email' );
	$m->send( $to, $sub, $m->wrap_message( $sub, wpautop( esc_html( $text ) ) . '<p><a href="' . esc_url( $o->get_edit_order_url() ) . '">Open order ' . esc_html( $o->get_order_number() ) . '</a></p>' ) );
}
function ww_item_unit( $it ) { return $it->get_quantity() ? round( ( (float) $it->get_subtotal() + (float) $it->get_subtotal_tax() ) / $it->get_quantity(), 2 ) : 0; }
function ww_item_name( $it ) { return html_entity_decode( $it->get_product_id() ? get_the_title( $it->get_product_id() ) : $it->get_name() ); }
function ww_var_label( $p ) { $a = array(); if ( $p && $p->is_type( 'variation' ) ) foreach ( $p->get_attributes() as $k => $v ) if ( $v ) $a[] = false !== stripos( $k, 'colo' ) ? ucwords( str_replace( '-', ' ', $v ) ) : ww_size( $v ); return implode( ', ', $a ); }
/** Can this item become product $p? Same product: any size at the same price today. Another product: only at the price already paid. */
function ww_swap_ok( $it, $p ) {
	$old = $it->get_product(); if ( ! $p || ! $p->is_purchasable() || ! $p->is_in_stock() || ! $p->has_enough_stock( $it->get_quantity() ) || $p->is_type( 'variable' ) || 'publish' !== get_post_status( $p->get_parent_id() ?: $p->get_id() ) ) return false;
	if ( $old && $p->get_id() === $old->get_id() ) return false;
	$same = (int) ( $p->get_parent_id() ?: $p->get_id() ) === (int) $it->get_product_id();
	return abs( (float) wc_get_price_to_display( $p ) - ( $same && $old ? (float) wc_get_price_to_display( $old ) : ww_item_unit( $it ) ) ) < .01;
}
/** Put another piece in the same line. The amount paid does not change. */
function ww_swap( $o, $it, $p ) {
	$old = $it->get_product(); $q = $it->get_quantity(); $from = ww_item_name( $it ) . ' ' . ww_var_label( $old ); $red = (float) $it->get_meta( '_reduced_stock', true );
	if ( $p->managing_stock() && $red ) { $n = wc_update_product_stock( $p, $q, 'decrease' ); if ( false === $n || is_wp_error( $n ) ) return ''; if ( $n < 0 && ! $p->backorders_allowed() ) { wc_update_product_stock( $p, $q, 'increase' ); return ''; } }
	if ( $red && $old && $old->managing_stock() ) wc_update_product_stock( $old, $red, 'increase' );
	if ( $old ) foreach ( array_keys( $old->get_attributes() ) as $k ) $it->delete_meta_data( $k );
	$it->set_product( $p ); ww_ship_mark( $it, $p->get_id() );
	if ( $red && $p->managing_stock() ) $it->update_meta_data( '_reduced_stock', $q ); elseif ( $red ) $it->delete_meta_data( '_reduced_stock' );
	$it->save();
	return trim( $from ) . ' → ' . trim( ww_item_name( $it ) . ' ' . ww_var_label( $p ) );
}

add_action( 'template_redirect', function () {
	if ( empty( $_POST['ww_do'] ) || empty( $_POST['ww_order'] ) ) return; // phpcs:ignore
	$id = absint( $_POST['ww_order'] ); $o = wc_get_order( $id ); $do = sanitize_key( $_POST['ww_do'] ); // phpcs:ignore
	$g = fn( $k ) => sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ); // phpcs:ignore
	$back = function ( $m, $t = 'success' ) use ( $o ) { wc_add_notice( $m, $t ); wp_safe_redirect( ww_mine( $o ) ? $o->get_view_order_url() : wc_get_page_permalink( 'myaccount' ) ); exit; };
	if ( ! $o || ! ww_mine( $o ) || ! wp_verify_nonce( $g( '_wwn' ), "ww_order_$id" ) ) $back( 'Please open the order again and retry.', 'error' );
	$no = $o->get_order_number();
	if ( 'cancel' === $do ) {
		if ( ! ww_can_cancel( $o ) ) $back( 'This order can no longer be cancelled here. Please message us on WhatsApp.', 'error' );
		$paid = $o->get_date_paid() && 'cod' !== $o->get_payment_method() && $o->get_total() > 0; $why = $g( 'why' );
		if ( $paid ) $o->update_meta_data( '_ww_refund_due', $o->get_total() );
		$o->update_status( 'cancelled', 'Cancelled by the customer' . ( $why ? ": $why." : '.' ) . ( $paid ? ' Paid online: refund needed.' : '' ) );
		if ( $paid ) ww_tell( $o, "Refund needed: order $no was cancelled", "The customer cancelled order $no before it was sent. They paid " . ww_rs( $o->get_total() ) . " online. Open the order and press Refund. We tell customers " . ww_tok( '{refund}' ) . '.' . ( $why ? " Reason: $why." : '' ) );
		$back( 'Your order is cancelled.' . ( $paid ? ' Your money comes back in ' . ww_tok( '{refund}' ) . '.' : '' ) );
	}
	if ( 'swap' === $do ) {
		$it = $o->get_item( absint( $_POST['item'] ?? 0 ) ); $p = wc_get_product( absint( $_POST['v'] ?? 0 ) ); // phpcs:ignore
		if ( ! ww_can_change( $o ) ) $back( 'This order is already on its way to you, so it cannot be changed. Please message us on WhatsApp.', 'error' );
		if ( ! $it instanceof WC_Order_Item_Product || (int) $it->get_order_id() !== $id || ! ww_swap_ok( $it, $p ) ) $back( 'That one has just sold out, or cannot be swapped. Your order has not changed.', 'error' );
		$t = ww_swap( $o, $it, $p ); if ( ! $t ) $back( 'That one has just sold out. Your order has not changed.', 'error' );
		$o = wc_get_order( $id ); $o->add_order_note( "Order changed: $t.", 1, false );
		ww_tell( $o, "Order $no changed before packing", "The customer changed order $no. $t. Quantity {$it->get_quantity()}. The amount paid is the same. Please pack the new piece." );
		$back( 'Done. Your order is changed. The amount stays the same.' );
	}
	if ( 'ask' === $do ) {
		$ty = $g( 'type' ); $why = $g( 'why' ); $in = array(); $ids = array();
		if ( ! ww_can_ask( $o ) || ! isset( ww_why()[ $ty ] ) ) $back( 'We cannot take this request here. Please message us on WhatsApp.', 'error' );
		if ( ! in_array( $why, ww_why()[ $ty ], true ) ) $back( 'Please choose a reason.', 'error' );
		foreach ( array_map( 'absint', (array) ( $_POST['items'] ?? array() ) ) as $i ) { $it = $o->get_item( $i ); if ( $it instanceof WC_Order_Item_Product && (int) $it->get_order_id() === $id && ( $ids[] = $i ) ) $in[] = trim( ww_item_name( $it ) . ' ' . ww_var_label( $it->get_product() ) ) . ( 'exchange' === $ty && ( $w = sanitize_text_field( wp_unslash( $_POST['want'][ $i ] ?? '' ) ) ) ? " (wants $w)" : '' ); } // phpcs:ignore
		if ( ! $in ) $back( 'Please choose at least one item.', 'error' );
		$r = array( 'type' => $ty, 'items' => $in, 'ids' => $ids, 'why' => $why, 'more' => mb_substr( sanitize_textarea_field( wp_unslash( $_POST['more'] ?? '' ) ), 0, 600 ), 'at' => time() ); // phpcs:ignore
		$o->update_meta_data( '_ww_req', $r ); $o->update_meta_data( '_ww_req_st', 'new' ); $o->save();
		$t = ucfirst( $ty ) . ' asked for: ' . implode( '; ', $in ) . ". Reason: $why." . ( $r['more'] ? " Note: {$r['more']}" : '' ); $o->add_order_note( $t, 0, false );
		ww_tell( $o, ucfirst( $ty ) . " request: order $no", "$t Reply to the customer, then set the request status inside the order." );
		$back( 'We got your request. Our team will contact you about the next step.' );
	}
}, 8 );

/** The "Need a change?" box on the order page. */
function ww_order_actions( $o ) {
	$id = $o->get_id(); $h = '<input type="hidden" name="ww_order" value="' . $id . '">' . wp_nonce_field( "ww_order_$id", '_wwn', true, false ); $go = 'M9 5l7 7-7 7';
	$row = fn( $d, $ic, $b, $s, $on ) => printf( '<button type="button" class="rw" %s>%s<span><b>%s</b><small>%s</small></span>%s</button>', $on ? 'data-open="' . esc_attr( $d ) . '"' : 'disabled', ww_icon( $ic ), esc_html( $b ), esc_html( $s ), $on ? ww_icon( $go ) : '' ); // phpcs:ignore
	$dh = fn( $t ) => '<div class="grab"></div><div class="dh"><h2>' . esc_html( $t ) . '</h2><button type="button" class="ic" data-x aria-label="Close">' . ww_icon( 'M6 6l12 12M18 6L6 18' ) . '</button></div>';
	$dead = $o->has_status( array( 'cancelled', 'refunded', 'failed', 'rto' ) ); $r = $o->get_meta( '_ww_req' );
	if ( $dead ) { $due = (float) $o->get_meta( '_ww_refund_due' ); $done = (float) $o->get_total_refunded(); if ( $due > 0 ) echo '<section class="tl rq"><b>' . ( $done > 0 ? 'Refund sent: ' . ww_rs( $done ) : 'Refund on the way: ' . ww_rs( $due ) ) . '</b><p class="soft">Money takes ' . ww_tok( '{refund}' ) . ' to reach your account.</p></section>'; return; } // phpcs:ignore
	if ( is_array( $r ) ) { $s = $o->get_meta( '_ww_req_st' ) ?: 'new'; echo '<section class="tl rq"><b>' . esc_html( ucfirst( $r['type'] ) . ': ' . ( WW_REQ[ $s ] ?? '' ) ) . '</b><p class="soft">' . esc_html( implode( '; ', $r['items'] ) . '. Asked on ' . wp_date( 'j M', $r['at'] ) . '.' ) . '</p></section>'; }
	$chg = ww_can_change( $o ); $can = ww_can_cancel( $o ); $ask = ww_can_ask( $o ); $dl = ww_delivered( $o );
	if ( $dl && ! $ask && ! $chg && ! $can ) return;
	echo '<section class="tl acts"><h2>Need a change?</h2>';
	$wy = ww_why();
	if ( ! $dl ) {
		if ( ww_after( 'swap' ) ) $row( 'osw', 'M4 8h13l-3-3M20 16H7l3 3', 'Change size or product', $chg ? 'Free, until we pack it' : ( $o->needs_payment() ? 'Open after payment' : 'Closed, your order has been sent' ), $chg );
		if ( ww_after( 'cancel' ) ) $row( 'ocn', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM9 9l6 6M15 9l-6 6', 'Cancel order', $can ? 'Free, until we send it' : 'Closed, your order has been sent', $can );
	}
	if ( isset( $wy['exchange'] ) ) $row( 'oex', 'M5 9a7.500 7.500 0 0 1 13-2l2 2M20 4v5h-5M19 15a7.500 7.500 0 0 1-13 2l-2-2M4 20v-5h5', 'Exchange', $ask ? ww_tok( 'Within {days} days of delivery' ) : ww_tok( 'Opens after delivery, for {days} days' ), $ask );
	if ( isset( $wy['return'] ) ) $row( 'ort', 'M9 14l-5-5 5-5M4 9h10a6 6 0 0 1 0 12h-3', 'Return', $ask ? 'For wrong, damaged or faulty items' : 'Opens after delivery, for wrong or damaged items', $ask );
	echo '</section>';
	if ( $can ) {
		$paid = $o->get_date_paid() && 'cod' !== $o->get_payment_method();
		echo '<dialog id="ocn" class="osd"><form method="post">' . $dh( 'Cancel this order?' ) . $h . '<p class="soft">' . ( $paid ? 'Your ' . ww_rs( $o->get_total() ) . ' comes back in ' . ww_tok( '{refund}' ) . '.' : 'You have not paid anything for this order.' ) . '</p><fieldset class="why"><legend>Why? <small>Optional</small></legend>'; // phpcs:ignore
		foreach ( ww_lines( ww_after( 'why' ) ) as $w ) echo '<label><input type="radio" name="why" value="' . esc_attr( $w ) . '"><span>' . esc_html( $w ) . '</span></label>';
		echo '</fieldset><button class="go" name="ww_do" value="cancel">Yes, cancel order</button><button type="button" class="line" data-x>Keep my order</button></form></dialog>';
	}
	if ( $chg ) {
		$its = $o->get_items(); echo '<dialog id="osw" class="osd osw"><div>' . $dh( 'Change your order' ); // phpcs:ignore
		foreach ( $its as $iid => $it ) {
			$old = $it->get_product(); $par = wc_get_product( $it->get_product_id() ); $u = ww_item_unit( $it ); $q = $it->get_quantity();
			$box = function ( $list, $key, $hide, $lab ) use ( $it ) { $x = ''; foreach ( $list as $z ) { $p = wc_get_product( $z['id'] ); if ( ! $p ) continue; $me = $it->get_variation_id() === $z['id']; $ok = ! $me && ww_swap_ok( $it, $p ); $x .= '<label' . ( $me ? ' class="me"' : '' ) . '><input type="radio" name="v" value="' . (int) $z['id'] . '"' . ( $ok ? '' : ' disabled' ) . '><span>' . esc_html( ( ! empty( $z['c'] ) ? ucwords( str_replace( '-', ' ', $z['c'] ) ) . ' ' : '' ) . $z['s'] ) . ( ! empty( $z['dd'] ) && $ok ? '<small>' . esc_html( 'Dispatch ' . $z['dd'] ) . '</small>' : '' ) . '</span></label>'; } return $x ? '<fieldset class="szs" data-for="' . esc_attr( $key ) . '"' . ( $hide ? ' hidden' : '' ) . '><legend>' . esc_html( $lab ) . '</legend>' . $x . '</fieldset>' : ''; };
			echo '<details class="osi"' . ( 1 === count( $its ) ? ' open' : '' ) . '><summary>' . ( $old ? $old->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : '' ) . '<span><b>' . esc_html( ww_item_name( $it ) ) . '</b><small>' . esc_html( trim( ( ww_var_label( $old ) ? 'Size ' . ww_var_label( $old ) . ', ' : '' ) . "quantity $q" ) ) . '</small></span>' . ww_icon( 'M6 9l6 6 6-6' ) . '</summary><form method="post">' . $h . '<input type="hidden" name="item" value="' . (int) $iid . '">'; // phpcs:ignore
			if ( $par && $par->is_type( 'variable' ) ) echo $box( ww_sizes( $par ), 'own', false, 'Choose a new size' ); // phpcs:ignore
			$tiles = ''; $sz = '';
			foreach ( ww_index() as $x ) { if ( ! $x['in'] || (int) $x['id'] === (int) $it->get_product_id() || abs( $x['p'] - $u ) > .01 ) continue; if ( ! $x['z'] ) continue; $b = ''; foreach ( $x['z'] as $z ) $b .= '<label><input type="radio" name="v" value="' . (int) $z[0] . '"' . ( $z[2] ? '' : ' disabled' ) . '><span>' . esc_html( trim( ucwords( str_replace( '-', ' ', $z[3] ) ) . ' ' . $z[1] ) ) . '</span></label>'; $b = '<fieldset class="szs" data-for="' . (int) $x['id'] . '" hidden><legend>' . esc_html( 'Size for ' . html_entity_decode( $x['short'] ) ) . '</legend>' . $b . '</fieldset>';  $sz .= $b; $tiles .= '<button type="button" data-sw="' . (int) $x['id'] . '" aria-pressed="false">' . wp_get_attachment_image( $x['i'], 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '<span>' . esc_html( html_entity_decode( $x['short'] ) ) . '</span></button>'; }
			if ( $tiles ) echo '<p class="swh"><b>Or swap for another at ' . ww_rs( $u ) . '</b><small>Want one at a different price? Cancel this order and buy that one.</small></p><div class="swt">' . $tiles . '</div>' . $sz; // phpcs:ignore
			else echo '<p class="soft">Want a different product? Cancel this order and buy that one.</p>';
			echo '<button class="go" name="ww_do" value="swap" disabled>Save this change</button></form></details>';
		}
		echo '</div></dialog>';
	}
	if ( $ask ) foreach ( array_intersect_key( array( 'exchange' => 'oex', 'return' => 'ort' ), $wy ) as $ty => $did ) {
		echo '<dialog id="' . $did . '" class="osd"><form method="post">' . $dh( ucfirst( $ty ) ) . $h . '<input type="hidden" name="type" value="' . $ty . '"><p class="soft">' . ww_t( ww_after( 'exchange' === $ty ? 'nex' : 'nret' ) ) . '</p><fieldset class="its"><legend>Which item?</legend>'; // phpcs:ignore
		$one = 1 === count( $o->get_items() );
		foreach ( $o->get_items() as $iid => $it ) {
			$p = $it->get_product(); $par = wc_get_product( $it->get_product_id() );
			echo '<div class="itr"><label><input type="checkbox" name="items[]" value="' . (int) $iid . '"' . checked( $one, true, false ) . '>' . ( $p ? $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : '' ) . '<span><b>' . esc_html( ww_item_name( $it ) ) . '</b><small>' . esc_html( ww_var_label( $p ) ? 'Size ' . ww_var_label( $p ) : '' ) . '</small></span></label>'; // phpcs:ignore
			if ( 'exchange' === $ty && $par && $par->is_type( 'variable' ) ) { echo '<select name="want[' . (int) $iid . ']" aria-label="New size"><option value="">New size</option>'; foreach ( ww_sizes( $par ) as $z ) if ( $z['in'] && $z['id'] !== $it->get_variation_id() ) echo '<option value="size ' . esc_attr( trim( $z['c'] . ' ' . $z['s'] ) ) . '">' . esc_html( trim( ucwords( str_replace( '-', ' ', $z['c'] ) ) . ' ' . $z['s'] ) ) . '</option>'; echo '</select>'; }
			echo '</div>';
		}
		echo '</fieldset><fieldset class="why"><legend>Reason</legend>'; foreach ( ww_why()[ $ty ] as $w ) echo '<label><input type="radio" name="why" required value="' . esc_attr( $w ) . '"><span>' . esc_html( $w ) . '</span></label>';
		echo '</fieldset><label class="mor">Tell us more <small>Optional</small><textarea name="more" rows="3" maxlength="600"></textarea></label><button class="go" name="ww_do" value="ask">Send request</button></form></dialog>';
	}
}

/* ---------- for the team, in wp-admin ---------- */
add_action( 'add_meta_boxes', function ( $sc, $p = null ) {
	if ( ! in_array( $sc, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) return;
	$o = $p instanceof WC_Order ? $p : wc_get_order( $p->ID ?? 0 ); if ( ! $o || ! is_array( $o->get_meta( '_ww_req' ) ) ) return;
	add_meta_box( 'ww_req', 'Exchange or return request', function () use ( $o ) {
		$r = $o->get_meta( '_ww_req' ); wp_nonce_field( 'ww_req', '_ww_req_n' );
		echo '<p><b>' . esc_html( ucfirst( $r['type'] ) ) . '</b><br>' . esc_html( implode( '; ', $r['items'] ) ) . '<br>Reason: ' . esc_html( $r['why'] ) . ( $r['more'] ? '<br>' . esc_html( $r['more'] ) : '' ) . '<br>Asked: ' . esc_html( wp_date( 'j M Y, H:i', $r['at'] ) ) . '</p><p><label>Status shown to the customer<br><select name="ww_req_st">';
		foreach ( WW_REQ as $k => $l ) printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $o->get_meta( '_ww_req_st' ), $k, false ), esc_html( $l ) ); echo '</select></label></p><p>Press Update on the order to save.</p>';
	}, $sc, 'side', 'high' );
}, 10, 2 );
add_action( 'woocommerce_process_shop_order_meta', function ( $id ) {
	if ( ! isset( $_POST['ww_req_st'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ww_req_n'] ?? '' ) ), 'ww_req' ) || ! current_user_can( 'edit_shop_orders' ) ) return;
	$o = wc_get_order( $id ); $s = sanitize_key( $_POST['ww_req_st'] ); if ( ! $o || ! isset( WW_REQ[ $s ] ) || $o->get_meta( '_ww_req_st' ) === $s ) return;
	$r = $o->get_meta( '_ww_req' ); $o->update_meta_data( '_ww_req_st', $s ); $o->save(); $o->add_order_note( ucfirst( $r['type'] ) . ' request: ' . WW_REQ[ $s ] . '.', 1, true ); do_action( 'ww_req_status', $o, $s, $r );
}, 60 );
add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Customer requests', 'Customer requests', 'edit_shop_orders', 'ww-requests', function () {
		echo '<div class="wrap"><h1>Customer requests</h1><p>Exchange and return requests, and cancelled orders that still need a refund.</p><table class="widefat striped"><thead><tr><th>Order</th><th>What</th><th>Details</th><th>Status</th></tr></thead><tbody>'; $n = 0;
		foreach ( wc_get_orders( array( 'limit' => 100, 'meta_key' => '_ww_refund_due', 'meta_compare' => 'EXISTS', 'status' => 'cancelled' ) ) as $o ) { if ( (float) $o->get_total_refunded() > 0 || ! $o->get_meta( '_ww_refund_due' ) ) continue; $n++; printf( '<tr><td><a href="%s">%s</a></td><td><b>Refund needed</b></td><td>%s</td><td>Cancelled by customer</td></tr>', esc_url( $o->get_edit_order_url() ), esc_html( $o->get_order_number() ), esc_html( ww_rs( $o->get_total() ) ) ); }
		foreach ( wc_get_orders( array( 'limit' => 100, 'meta_key' => '_ww_req', 'meta_compare' => 'EXISTS' ) ) as $o ) { $r = $o->get_meta( '_ww_req' ); if ( ! is_array( $r ) ) continue; $n++; printf( '<tr><td><a href="%s">%s</a></td><td><b>%s</b></td><td>%s<br>%s</td><td>%s</td></tr>', esc_url( $o->get_edit_order_url() ), esc_html( $o->get_order_number() ), esc_html( ucfirst( $r['type'] ) ), esc_html( implode( '; ', $r['items'] ) ), esc_html( $r['why'] ), esc_html( WW_REQ[ $o->get_meta( '_ww_req_st' ) ] ?? '' ) ); }
		echo ( $n ? '' : '<tr><td colspan="4">Nothing waiting.</td></tr>' ) . '</tbody></table></div>';
	} );
}, 60 );
