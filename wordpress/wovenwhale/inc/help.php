<?php
/** Help pages: the row of links [ww_help], order tracking [ww_track] and the question finder [ww_faqfind]. */
defined( 'ABSPATH' ) || exit;

const WW_HELP = array( 'track' => array( 'Track order', 'track-order' ), 'shipping' => array( 'Shipping', 'shipping-policy' ), 'exchange' => array( 'Exchange and returns', 'return-exchange-policy' ), 'faq' => array( 'Questions', 'questions' ), 'contact' => array( 'Contact', 'contact-us' ), 'privacy' => array( 'Privacy', 'privacy-policy' ), 'terms' => array( 'Terms', 'terms-and-conditions' ) );
add_shortcode( 'ww_help', function ( $a ) {
	$a = shortcode_atts( array( 'on' => '' ), $a ); $o = '';
	foreach ( WW_HELP as $k => $h ) $o .= '<a href="' . ww_url( $h[1] ) . '"' . ( $k === $a['on'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $h[0] ) . '</a>';
	return '<nav class="hnv" aria-label="Help pages"><div>' . $o . '</div></nav>';
} );
add_shortcode( 'ww_faqfind', fn() => '<form class="fqf" role="search" hidden><label class="vh" for="fqi">Find a question</label>' . ww_icon( 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM16 16l4.500 4.500' ) . '<input id="fqi" type="search" placeholder="Type a word, like size or refund" autocomplete="off"></form>' );

/** The courier's own link, which the shipping plugin stores on the order. */
function ww_track_url( $o ) {
	$u = trim( (string) $o->get_meta( 'track_url' ) );
	if ( ! $u && preg_match( '/^[A-Za-z0-9]{6,30}$/', $w = trim( (string) $o->get_meta( 'awb' ) ) ) ) $u = 'https://shiprocket.co/tracking/' . $w;
	return preg_match( '#^https://[\w.-]+\.[a-z]{2,}/\S*$#i', $u ) ? $u : '';
}
/** The order, only when the number and the phone or email belong together. */
function ww_track_find( $no, $who ) {
	$no = (int) preg_replace( '/\D/', '', $no ); $o = $no ? wc_get_order( $no ) : null; $who = strtolower( trim( $who ) );
	if ( ! $o instanceof WC_Order || $o instanceof WC_Order_Refund || $o->has_status( array( 'checkout-draft', 'trash' ) ) || '' === $who ) return null;
	if ( str_contains( $who, '@' ) ) return $o->get_billing_email() && hash_equals( strtolower( $o->get_billing_email() ), $who ) ? $o : null;
	$p = fn( $x ) => substr( preg_replace( '/\D/', '', (string) $x ), -10 ); $w = $p( $who );
	return 10 === strlen( $w ) && in_array( $w, array( $p( $o->get_billing_phone() ), $p( $o->get_shipping_phone() ) ), true ) ? $o : null;
}
/** Status, steps and products. No name, address or price. */
function ww_track_html( $o ) {
	$sent = $o->has_status( array( 'completed', 'shipped', 'received' ) ); $dead = $o->has_status( array( 'cancelled', 'refunded', 'failed', 'rto', 'pending' ) );
	$got = $o->has_status( 'del' === ww_v( 'rules', 'after', 'comp' ) ? array( 'completed', 'received' ) : 'received' ); $u = $sent ? ww_track_url( $o ) : ''; $no = $o->get_order_number();
	$h = '<section class="trr" tabindex="-1"><p class="kick">Order ' . esc_html( $no ) . '</p><h2>' . esc_html( ww_status( $o ) ) . '</h2>';
	if ( ! $dead ) $h .= '<ol class="trs"><li class="on"><b>Order placed</b><small>' . esc_html( wc_format_datetime( $o->get_date_created(), 'j M Y' ) ) . '</small></li><li' . ( $sent ? ' class="on"' : '' ) . '><b>Packed and sent</b><small>' . ( $sent ? 'Done' : ww_t( 'In {pack}' ) ) . '</small></li><li' . ( $got ? ' class="on"' : '' ) . '><b>Delivered</b>' . ( $got ? '<small>Done</small>' : '' ) . '</li></ol>';
	$n = 0; $h .= '<ul class="trv">';
	foreach ( $o->get_items() as $it ) { if ( ++$n > 6 ) break; $p = $it->get_product(); $s = $p ? ww_var_label( $p ) : ''; $h .= '<li>' . ( $p ? $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : '<i></i>' ) . '<span><b>' . esc_html( ww_item_name( $it ) ) . '</b><small>' . esc_html( implode( ', ', array_filter( array( is_array( $s ) ? implode( ', ', $s ) : $s, $it->get_quantity() > 1 ? 'quantity ' . $it->get_quantity() : '' ) ) ) ) . '</small></span></li>'; }
	$h .= '</ul><p class="awb">' . ( $u ? '<a class="go" href="' . esc_url( $u ) . '" target="_blank" rel="noopener">See where it is now</a>' : '' ) . '<a class="line" href="' . ww_wa( 'Hi, I have a question about order ' . $no . '.' ) . '">Help with this order</a></p>';
	if ( ! $sent && ! $dead ) $h .= '<p class="hn">Want to cancel it or change the size? <a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">Sign in and open the order</a>.</p>';
	if ( $sent && ! $u && ! $got ) $h .= '<p class="hn">The courier’s link is not here yet. Ask us and we will send it.</p>';
	return $h . '</section>';
}
/** At most 12 tries in 15 minutes from one place, so nobody can guess orders. */
function ww_track_run() {
	$no = sanitize_text_field( wp_unslash( $_POST['ono'] ?? '' ) ); $who = sanitize_text_field( wp_unslash( $_POST['who'] ?? '' ) ); // phpcs:ignore
	if ( ! preg_match( '/\d/', $no ) || '' === trim( $who ) ) return array( false, 'Please fill in both boxes.' );
	$k = 'ww_trk_' . md5( WC_Geolocation::get_ip_address() . wp_salt() ); $c = (int) get_transient( $k ); if ( $c >= 12 ) return array( false, 'Too many tries. Please wait 15 minutes, or ask us on WhatsApp.' );
	$o = ww_track_find( $no, $who ); if ( $o ) return array( true, ww_track_html( $o ) );
	set_transient( $k, $c + 1, 15 * MINUTE_IN_SECONDS );
	return array( false, 'We can’t find that order. Check the number, and use the mobile number or email you gave when ordering.' );
}
add_action( 'wc_ajax_ww_track', function () { nocache_headers(); $r = ww_track_run(); wp_send_json( array( 'ok' => $r[0], 'h' => $r[1] ) ); } );
add_shortcode( 'ww_track', function () {
	if ( is_admin() ) return ''; $r = isset( $_POST['ono'] ) ? ww_track_run() : null; $no = preg_replace( '/\D/', '', (string) wp_unslash( $_REQUEST['order'] ?? $_POST['ono'] ?? '' ) ); // phpcs:ignore
	return '<div class="trk"><form id="trf" method="post" action="' . esc_url( get_permalink() ) . '"><p><label for="ono">Order number</label><input id="ono" name="ono" inputmode="numeric" autocomplete="off" required maxlength="12" value="' . esc_attr( substr( $no, 0, 12 ) ) . '"></p><p><label for="who">Mobile number or email</label><input id="who" name="who" autocomplete="email" required maxlength="100"></p><button class="go" type="submit">Track</button><p id="tre" role="alert">' . ( $r && ! $r[0] ? esc_html( $r[1] ) : '' ) . '</p></form><div id="tro">' . ( $r && $r[0] ? $r[1] : '' ) . '</div></div>';
} );
