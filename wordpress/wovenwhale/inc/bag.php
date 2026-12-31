<?php
/** Bag panel, coupons, delivery and payment rules, checkout fields. */
defined( 'ABSPATH' ) || exit;

/* ---------- store rules ---------- */
define( 'WW_ONLINE_OFF', (float) ww_v( 'rules', 'money', 'online' ) ); // percent off when the customer pays online
define( 'WW_COD_FEE', (float) ww_v( 'rules', 'money', 'cod' ) );        // added for cash on delivery, on top of any delivery charge
define( 'WW_ONLINE_MAX', (float) ww_v( 'rules', 'money', 'onmax' ) );   // and never more than this
function ww_online_off( $n ) { $d = round( $n * WW_ONLINE_OFF / 100 ); return WW_ONLINE_MAX > 0 ? min( $d, WW_ONLINE_MAX ) : $d; }
function ww_online( $n ) { return round( $n - ww_online_off( $n ) ); }
/** The coupons shown to customers: code => [percent, minimum, only these products]. Both come from the coupon in Marketing > Coupons. */
function ww_coupons() {
	static $r = null; if ( null !== $r ) return $r; $r = array();
	foreach ( explode( ',', ww_v( 'rules', 'money', 'codes' ) ) as $k ) { $k = wc_format_coupon_code( trim( $k ) ); if ( '' === $k ) continue; $c = new WC_Coupon( $k ); if ( ! $c->get_id() || 'publish' !== $c->get_status() || 'percent' !== $c->get_discount_type() || ( $c->get_date_expires() && $c->get_date_expires()->getTimestamp() < time() ) || ( $c->get_usage_limit() && $c->get_usage_count() >= $c->get_usage_limit() ) ) continue; $r[ $k ] = array( (float) $c->get_amount(), (float) $c->get_minimum_amount(), array_map( 'intval', $c->get_product_ids() ) ); }
	uasort( $r, fn( $a, $b ) => $a[1] <=> $b[1] ); return $r;
}

/** What a coupon takes off this bag. A coupon for some products counts only those. */
function ww_cp_save( $c, $s ) {
	if ( $s['now'] <= 0 || $s['now'] < $c[1] ) return 0; $n = $s['now'];
	if ( $c[2] ) { $n = 0; foreach ( WC()->cart->get_cart() as $it ) if ( in_array( (int) $it['product_id'], $c[2], true ) || in_array( (int) $it['variation_id'], $c[2], true ) ) $n += (float) wc_get_price_to_display( $it['data'] ) * $it['quantity']; }
	return round( $n * $c[0] / 100 );
}
/** A coupon made for this product, if there is one: [code, percent]. */
function ww_cp_for( $id ) { foreach ( ww_coupons() as $k => $c ) if ( in_array( (int) $id, $c[2], true ) ) return array( strtoupper( $k ), (int) $c[0] ); return null; }
function ww_cp_names( $c ) { return 'Only on: ' . implode( ', ', array_map( fn( $i ) => html_entity_decode( get_the_title( $i ) ), array_slice( $c[2], 0, 6 ) ) ); }

function ww_gateways() { return WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : array(); }
/** The payment choice so far. Online first, because it saves the customer money. */
function ww_method() {
	if ( ww_fr_bag() ) return 'fastrr'; // paid online, unless the customer picks cash on delivery inside Fastrr
	$g = ww_gateways(); $m = WC()->session ? (string) WC()->session->get( 'chosen_payment_method' ) : '';
	if ( $m && isset( $g[ $m ] ) && ( 'cod' !== $m || WC()->session->get( 'ww_cod' ) ) ) return $m;
	foreach ( $g as $id => $x ) if ( 'cod' !== $id ) return $id;
	return (string) array_key_first( $g );
}
function ww_set_method( $m ) {
	WC()->session->set( 'chosen_payment_method', $m ); WC()->session->set( 'ww_cod', 'cod' === $m );
}
add_action( 'woocommerce_checkout_update_order_review', function ( $data ) {
	parse_str( $data, $d ); if ( ! empty( $d['payment_method'] ) ) ww_set_method( wc_clean( $d['payment_method'] ) );
}, 1 );
add_action( 'woocommerce_checkout_process', function () { if ( ! empty( $_POST['payment_method'] ) ) ww_set_method( wc_clean( wp_unslash( $_POST['payment_method'] ) ) ); }, 1 ); // phpcs:ignore

/* 5% off online payment, on what is left after any coupon. */
add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
	if ( is_admin() && ! wp_doing_ajax() ) return;
	$m = ww_method(); if ( ! $m || 'cod' === $m || WW_ONLINE_OFF <= 0 ) return;
	$sum = $cart->get_cart_contents_total() + $cart->get_cart_contents_tax();
	if ( $sum > 0 ) { $d = ww_online_off( $sum ); $cart->add_fee( 'Paid online' . ( $d < round( $sum * WW_ONLINE_OFF / 100 ) ? ', extra discount' : ', ' . WW_ONLINE_OFF . '% off' ), -$d, false ); }
}, 5 );
/* Cash on delivery fee. Skipped if a plugin has already added one. */
add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
	if ( ( is_admin() && ! wp_doing_ajax() ) || 'cod' !== ww_method() || $cart->is_empty() || WW_COD_FEE <= 0 ) return;
	foreach ( $cart->get_fees() as $f ) if ( $f->amount > 0 && preg_match( '/cod|cash/i', $f->name ) ) return;
	$cart->add_fee( 'Cash on delivery fee', WW_COD_FEE, false );
}, 9999 );
/* Whole rupees everywhere, so a coupon never leaves paise on the bill. */
/** Whole rupees only for shoppers. wp-admin, apps (Fastrr, Shiprocket, Engage 360) and background jobs keep the store's own setting, so order totals and refunds stay exact to the paisa. */
add_filter( 'wc_get_price_decimals', function ( $d ) {
	if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || str_contains( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/' . rest_get_url_prefix() . '/' ) || isset( $_GET['rest_route'] ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) return $d; // phpcs:ignore
	if ( is_admin() && ( ! wp_doing_ajax() || str_contains( (string) ( $_SERVER['HTTP_REFERER'] ?? '' ), '/wp-admin/' ) ) ) return $d;
	return 0;
}, 99 );
/* When delivery is free, do not also offer the paid one. */
add_filter( 'woocommerce_package_rates', function ( $r ) {
	$f = array_filter( $r, fn( $x ) => 'free_shipping' === $x->get_method_id() );
	return $f ?: $r;
}, 100 );

/* ---------- bag ---------- */
function ww_cart_urlish( $p ) { return $p->is_type( 'variation' ) ? get_permalink( $p->get_parent_id() ) : $p->get_permalink(); }
function ww_line_label( $it ) {
	$o = array();
	foreach ( (array) ( $it['variation'] ?? array() ) as $k => $v ) {
		if ( '' === $v ) continue; $c = false !== stripos( $k, 'colo' );
		$o[] = $c ? ucwords( str_replace( '-', ' ', $v ) ) : 'Size ' . ww_size( $v );
	}
	return implode( ', ', $o );
}
/** Amounts for the price table, all tax included. */
function ww_sums() {
	$c = WC()->cart; $mrp = $now = 0;
	foreach ( $c->get_cart() as $it ) { $p = $it['data']; $q = $it['quantity']; $n = (float) wc_get_price_to_display( $p ); $now += $n * $q; $mrp += max( $n, (float) wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ?: $p->get_price() ) ) ) * $q; }
	$cp = array_sum( $c->get_coupon_discount_totals() ) + array_sum( $c->get_coupon_discount_tax_totals() );
	$fees = array(); foreach ( $c->get_fees() as $f ) $fees[ $f->name ] = (float) $f->total + (float) $f->tax;
	return array( 'n' => $c->get_cart_contents_count(), 'mrp' => $mrp, 'now' => $now, 'cp' => $cp, 'fees' => $fees, 'ship' => (float) $c->get_shipping_total() + (float) $c->get_shipping_tax(), 'tot' => (float) $c->get_total( 'edit' ) );
}
function ww_price_rows( $s, $view = false ) {
	$r = fn( $l, $v, $g = '' ) => '<p class="t"><span>' . $l . '</span><span' . ( $g ? ' class="gd"' : '' ) . '>' . $v . '</span></p>';
	$h = $r( 'Total MRP', ww_rs( $s['mrp'] ) );
	if ( $s['mrp'] > $s['now'] ) $h .= $r( 'Discount on MRP', '−' . ww_rs( $s['mrp'] - $s['now'] ), 1 );
	$codes = array_map( 'strtoupper', WC()->cart->get_applied_coupons() );
	if ( $s['cp'] > 0 ) $h .= $r( 'Coupon ' . esc_html( implode( ', ', $codes ) ), '−' . ww_rs( $s['cp'] ), 1 );
	elseif ( $view ) $h .= '<p class="t"><span>Coupon discount</span><button type="button" data-open="off">View coupons</button></p>';
	foreach ( $s['fees'] as $l => $v ) $h .= $r( esc_html( $l ), ( $v < 0 ? '−' : '' ) . ww_rs( abs( $v ) ), $v < 0 );
	return $h . $r( 'Delivery', $s['ship'] > 0 ? ww_rs( $s['ship'] ) : 'Free', $s['ship'] <= 0 ) . '<p class="t big"><span>Total</span><span>' . ww_rs( $s['tot'] ) . '</span></p>';
}
function ww_saved( $s ) { return max( 0, round( $s['mrp'] - $s['now'] + $s['cp'] - array_sum( array_filter( $s['fees'], fn( $v ) => $v < 0 ) ) ) ); }

function ww_bag() {
	WC()->cart->calculate_totals(); $c = WC()->cart; $x = ww_index();
	$back = '<button type="button" class="ic" data-x aria-label="Back">' . ww_icon( 'M15 5l-7 7 7 7' ) . '</button>';
	ob_start(); ?>
<div id="bagin"><header class="pgh"><?php echo $back; ?><h2 id="bag-t">Bag</h2><?php if ( ! $c->is_empty() ) : ?><p class="steps2"><span class="on">Bag</span><i></i><span>Address and payment</span></p><?php endif; ?><button type="button" class="ic hh" data-open="wish" aria-label="Wishlist"><?php echo ww_icon( WW_HEART ); ?></button></header>
<?php if ( $c->is_empty() ) : ?><div class="pgg"><div class="pgm"><div id="empty"><svg class="whale" viewBox="0 0 1000 1142" aria-hidden="true"><use href="#whale"></use></svg><h3><?php echo ww_t( ww_v( 'rules', 'bag', 'title' ) ); ?></h3><p><?php echo ww_t( ww_v( 'rules', 'bag', 'text' ) ); ?></p><nav class="emc" aria-label="Shop by cloth"><?php $ec = 0; foreach ( ww_crafts() as $q => $cc ) { if ( $ec > 3 ) break; $i = null; foreach ( $x as $y ) if ( $y['c'] === $q && $y['in'] ) { $i = $y; break; } if ( $i && ++$ec ) printf( '<a href="%s">%s<b>%s</b></a>', ww_link( $cc[2] ), wp_get_attachment_image( $i['i'], 'woocommerce_thumbnail', false, array( 'alt' => '' ) ), esc_html( $cc[0] ) ); } ?></nav><a class="go" href="<?php echo ww_url( 'men' ); ?>">See all products</a><button type="button" class="lk" data-open="wish">Open your wishlist</button></div></div></div></div><?php return ob_get_clean(); endif;
	$s = ww_sums(); $sv = ww_saved( $s ); $m = ww_method(); $g = ww_gateways(); $on = array_key_first( array_filter( $g, fn( $k ) => 'cod' !== $k, ARRAY_FILTER_USE_KEY ) );
	$svb = $sv ? '<p class="sv">' . ww_icon( 'M20 12l-8 8-8-8V4h8z M8 8h.01' ) . '<span>You’re saving <strong>' . ww_rs( $sv ) . '</strong> on this order</span></p>' : ''; ?>
<div class="pgg"><div class="pgm"><?php echo $svb; ?><ul id="lines"><?php foreach ( $c->get_cart() as $key => $it ) :
		$p = $it['data']; $n = (float) wc_get_price_to_display( $p ); $r = (float) wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ?: $p->get_price() ) ); $pid = $it['product_id'];
		$max = $p->managing_stock() && ! $p->backorders_allowed() ? (int) $p->get_stock_quantity() : 10; $max = max( $it['quantity'], min( 10, $max ) );
		$par = wc_get_product( $pid ); $col = ''; foreach ( (array) $it['variation'] as $k => $v ) if ( false !== stripos( $k, 'colo' ) ) $col = $v;
		$z = $it['variation_id'] ? array_filter( ww_sizes( $par ), fn( $q ) => ( $q['in'] || $q['id'] === $it['variation_id'] ) && $q['c'] === $col ) : array(); $nm = $par->get_name(); ?>
<li class="tl"><a href="<?php echo esc_url( ww_cart_urlish( $p ) ); ?>"><?php echo $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); ?></a><div><b><?php echo esc_html( $nm ); ?></b><?php if ( $col ) echo '<small class="soft">' . esc_html( ucwords( str_replace( '-', ' ', $col ) ) ) . '</small>'; ?><p class="pr"><strong><?php echo ww_rs( $n ); ?></strong><?php if ( $r > $n ) echo ' <s>' . ww_rs( $r ) . '</s> <em>' . round( 100 - $n / $r * 100 ) . '% off</em>'; ?></p><div class="sel"><?php if ( $z ) : ?><label>Size<select data-bz="<?php echo esc_attr( $key ); ?>"><?php foreach ( $z as $q ) printf( '<option value="%d"%s>%s</option>', $q['id'], selected( $q['id'], $it['variation_id'], false ), esc_html( $q['s'] ) ); ?></select></label><?php endif; ?><label>Qty<select data-bq="<?php echo esc_attr( $key ); ?>"><?php for ( $k = 1; $k <= $max; $k++ ) echo '<option' . selected( $k, $it['quantity'], false ) . ">$k</option>"; ?></select></label></div><?php if ( $sd = ww_ship_day( $it['variation_id'] ?: $pid ) ) echo '<p class="rsd">Being restocked. Dispatch on <b>' . esc_html( ww_day( $sd ) ) . '</b></p>'; ?></div><p class="ac"><button type="button" data-mv="<?php echo esc_attr( $key ); ?>" data-id="<?php echo (int) $pid; ?>">Move to wishlist</button><button type="button" data-rm="<?php echo esc_attr( $key ); ?>">Remove</button></p></li><?php endforeach; ?></ul><?php if ( count( $c->get_cart() ) > 1 && $sd = ww_bag_day() ) echo '<p class="rsdb">' . ww_it( ww_soon( $sd, 'soonbag' ), '<b>' ) . '</p>'; // phpcs:ignore ?>
<?php $in = array_column( $c->get_cart(), 'product_id' ); $ws = ww_s( 'product', 'wear' ); $wp = $ws['bag'] ? ww_product_by( $ws['pid'] ) : null; $t = $wp ? ( $x[ $wp->get_id() ] ?? null ) : null; $wz = $t ? ww_wear_sizes( $wp ) : array();
	if ( $t && $wz && ! in_array( $t['id'], $in, true ) ) : ?><section class="tl" id="ups" aria-label="<?php echo esc_attr( ww_tok( $ws['title'] ) ); ?>"><h3><?php echo ww_t( $ws['title'] ); ?></h3><div class="up"><?php echo wp_get_attachment_image( $t['i'], 'woocommerce_thumbnail', false, array( 'alt' => '' ) ); ?><div><b><?php echo esc_html( $t['n'] ); ?></b><p class="pr"><strong><?php echo ww_rs( $t['p'] ); ?></strong><?php if ( $t['o'] ) echo ' <s>' . ww_rs( $t['m'] ) . '</s> <em>' . $t['o'] . '% off</em>'; ?></p><div class="sel"><label><?php echo is_numeric( $wz[0]['s'] ) ? 'Waist' : 'Size'; ?><select id="uw"><?php foreach ( $wz as $q ) echo '<option value="' . (int) $q['id'] . '">' . esc_html( $q['s'] ) . '</option>'; ?></select></label><button type="button" id="ua">Add</button></div></div></div></section><?php endif; ?></div>
<div class="pgs" id="sum"><?php echo ww_coupon_box( $s ); if ( ww_fr_bag() ) : echo ww_fr_pay( $s ); elseif ( $on && isset( $g['cod'] ) ) : ?>
<section class="tl"><h3>Payment</h3><div class="pay" role="group" aria-label="Payment"><button type="button" data-pm="<?php echo esc_attr( $on ); ?>" aria-pressed="<?php echo 'cod' !== $m ? 'true' : 'false'; ?>"><b>Pay online</b><?php if ( WW_ONLINE_OFF > 0 ) echo '<span>Save ' . ww_rs( ww_online_off( $s['now'] - $s['cp'] ) ) . '</span>'; ?></button><button type="button" data-pm="cod" aria-pressed="<?php echo 'cod' === $m ? 'true' : 'false'; ?>"><b>Cash on delivery</b><?php echo WW_COD_FEE > 0 ? ww_rs( WW_COD_FEE ) . ' fee' : 'No extra fee'; ?></button></div></section><?php endif; ?>
<section class="tl" id="pd"><h3>Price details (<?php echo (int) $s['n'] . ( 1 === $s['n'] ? ' item' : ' items' ); ?>)</h3><?php echo ww_price_rows( $s, true ); ?></section>
<?php if ( $ln = ww_v( 'rules', 'bag', 'line' ) ) echo '<p class="soft fine">' . ww_t( $ln ) . '</p>'; // phpcs:ignore ?>
<div class="pgf"><p><strong><?php echo ww_rs( $s['tot'] ); ?></strong><span id="sav"><?php echo (int) $s['n'] . ( 1 === $s['n'] ? ' item' : ' items' ); ?></span></p><a class="go" data-pay href="<?php echo esc_url( wc_get_checkout_url() ); ?>">Continue</a></div></div></div></div>
	<?php return ob_get_clean();
}
/** One coupon as a ticket: ready, applied, or how much more is needed. */
function ww_ticket( $k, $c, $s, $best = false ) {
	$on = in_array( $k, WC()->cart->get_applied_coupons(), true ); $sv = ww_cp_save( $c, $s ); $ok = $sv > 0;
	$t = $on ? 'You save ' . ww_rs( $s['cp'] ) : ( $ok ? 'Save ' . ww_rs( $sv ) . ' on this bag' : ( $c[2] ? esc_html( ww_cp_names( $c ) ) : ( $s['now'] > 0 ? 'Add ' . ww_rs( $c[1] - $s['now'] ) . ' more to use it' : 'On bags above ' . ww_rs( $c[1] ) ) ) );
	return '<div class="cpt' . ( $on ? ' cpt-in' : ( $ok ? ' cpt-ok' : ' cpt-no' ) ) . '"><div class="cptl"><b>' . (int) $c[0] . '%</b><span>off</span></div><div class="cptr"><div><b>' . strtoupper( $k ) . ( $best && ! $on ? '<i>Best for you</i>' : '' ) . '</b><small>' . $t . '</small>' . ( ! $on && ! $ok && ! $c[2] && $s['now'] > 0 ? '<u><s style="width:' . min( 100, (int) round( $s['now'] / $c[1] * 100 ) ) . '%"></s></u>' : '' ) . '</div>'
		. ( $on ? '<button type="button" data-cr="' . esc_attr( $k ) . '">Remove</button>' : ( $ok ? '<button type="button" class="f" data-ca="' . esc_attr( $k ) . '">Apply</button>' : '' ) ) . '</div></div>';
}
function ww_ticket_pick( $s ) { $b = $n = null; $m = 0; foreach ( ww_coupons() as $k => $c ) { $v = ww_cp_save( $c, $s ); if ( $v > 0 && $v >= $m ) { $m = $v; $b = $k; } elseif ( ! $v && ! $c[2] && ! $n ) $n = $k; } return array( $b, $n ); }
function ww_coupon_box( $s ) {
	$all = ww_coupons(); list( $b, $n ) = ww_ticket_pick( $s ); $ap = array_values( array_intersect( WC()->cart->get_applied_coupons(), array_keys( $all ) ) ); $k = $ap[0] ?? ( $b ?: $n );
	$other = array_diff( WC()->cart->get_applied_coupons(), array_keys( $all ) ); $h = '';
	if ( $other ) { $o = reset( $other ); $h = '<div class="cpt cpt-in"><div class="cptl"><b>' . ww_icon( 'M5 12.5l4.5 4.5L19 7.5' ) . '</b></div><div class="cptr"><div><b>' . esc_html( strtoupper( $o ) ) . '</b><small>You save ' . ww_rs( $s['cp'] ) . '</small></div><button type="button" data-cr="' . esc_attr( $o ) . '">Remove</button></div></div>'; } elseif ( $k ) $h = ww_ticket( $k, $all[ $k ], $s, $k === $b );
	if ( $n && $n !== $k ) $h .= '<p class="cptn">Add ' . ww_rs( $all[ $n ][1] - $s['now'] ) . ' more for ' . (int) $all[ $n ][0] . '% off with ' . strtoupper( $n ) . '</p>';
	return '<section id="cpb" aria-live="polite"><div class="sh"><h3>Coupons and offers</h3><button type="button" data-open="off">View all</button></div>' . $h . '</section>';
}
/** The list inside the offers panel. It is redrawn for the bag each time the panel opens. */
function ww_offer_list() {
	$s = WC()->cart ? ww_sums() : array( 'now' => 0, 'cp' => 0 ); list( $b ) = ww_ticket_pick( $s ); $h = '';
	foreach ( array_reverse( ww_coupons(), true ) as $k => $c ) $h .= ww_ticket( $k, $c, $s, $k === $b );
	return '<div id="ofl">' . $h . '</div>';
}
function ww_offers() { ?>
<dialog id="off" aria-labelledby="off-t"><div><div class="grab"></div><div class="dh"><h2 id="off-t"><span class="fw">Offers</span> and coupons</h2><button type="button" class="ic" data-x aria-label="Close"><?php echo ww_icon( 'M6 6l12 12M18 6L6 18' ); ?></button></div>
<form class="pin" id="ocf"><input id="ocode" placeholder="Type a coupon code" aria-label="Coupon code" autocapitalize="characters" autocomplete="off"><button>Apply</button></form><p id="oe" role="alert"></p><?php echo ww_offer_list(); // phpcs:ignore ?><?php if ( WW_ONLINE_OFF > 0 ) : ?><div class="cpto"><?php echo ww_icon( 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12.3l2.8 2.8L16 9.6' ); ?><p><b><?php echo WW_ONLINE_OFF; ?>% off when you pay online</b><small>Taken off by itself, on top of your coupon.<?php if ( WW_ONLINE_MAX > 0 ) echo ' Up to ' . ww_rs( WW_ONLINE_MAX ) . '.'; ?></small></p></div><?php endif; ?><p class="soft cptf">One coupon per order.</p></div></dialog>
<?php }

/* One request for every bag action. Adding is WooCommerce's own request. */
add_action( 'wc_ajax_ww_bag', function () {
	$op = wc_clean( wp_unslash( $_POST['op'] ?? '' ) ); $k = wc_clean( wp_unslash( $_POST['key'] ?? '' ) ); $v = wc_clean( wp_unslash( $_POST['val'] ?? '' ) ); // phpcs:ignore
	$c = WC()->cart; $msg = ''; $ok = true; $it = $k ? $c->get_cart_item( $k ) : array();
	if ( 'qty' === $op && $it ) { $c->set_quantity( $k, max( 0, min( 10, (int) $v ) ) ); }
	elseif ( 'rm' === $op && $it ) $c->remove_cart_item( $k );
	elseif ( 'size' === $op && $it ) {
		$n = wc_get_product( (int) $v );
		if ( $n && $n->is_type( 'variation' ) && $n->get_parent_id() === $it['product_id'] && $n->is_in_stock() ) {
			$q = $n->managing_stock() ? min( $it['quantity'], max( 1, (int) $n->get_stock_quantity() ) ) : $it['quantity'];
			if ( $c->add_to_cart( $it['product_id'], $q, $n->get_id(), $n->get_variation_attributes() ) ) $c->remove_cart_item( $k ); else { $ok = false; $msg = 'That size could not be added.'; }
		}
	} elseif ( 'pay' === $op ) { if ( isset( ww_gateways()[ $v ] ) ) ww_set_method( $v ); }
	elseif ( 'coupon' === $op && '' !== $v ) {
		$ok = $c->apply_coupon( wc_format_coupon_code( $v ) ); $n = wc_get_notices( $ok ? 'success' : 'error' ); $msg = $ok ? strtoupper( $v ) . ' applied' : wp_strip_all_tags( html_entity_decode( $n[0]['notice'] ?? 'This code did not work.' ) ); if ( ! $ok && ww_fr_bag() && ! wc_get_coupon_id_by_code( $v ) ) $msg = 'We cannot check this code here. Please type it on the payment step.';
	} elseif ( 'nocoupon' === $op ) $c->remove_coupon( $v );
	wc_clear_notices(); $h = ww_bag();
	wp_send_json( array( 'html' => $h, 'offers' => ww_offer_list(), 'count' => $c->get_cart_contents_count(), 'ok' => $ok, 'msg' => $msg ) );
} );
/* A second coupon replaces the first instead of failing. */
add_action( 'woocommerce_applied_coupon', function ( $code ) { foreach ( WC()->cart->get_applied_coupons() as $c ) if ( $c !== $code && isset( ww_coupons()[ $c ] ) ) WC()->cart->remove_coupon( $c ); }, 1 );

/* ---------- checkout ---------- */
add_filter( 'woocommerce_checkout_fields', function ( $f ) {
	$b = &$f['billing'];
	foreach ( array( 'billing_company' ) as $k ) unset( $b[ $k ] );
	foreach ( array( 'billing_last_name', 'billing_email', 'billing_address_2' ) as $k ) if ( isset( $b[ $k ] ) ) $b[ $k ]['required'] = false;
	$n = array( 'billing_first_name' => 'Full name', 'billing_phone' => 'Mobile number', 'billing_postcode' => 'PIN code', 'billing_city' => 'City', 'billing_state' => 'State', 'billing_address_1' => 'House and street' );
	foreach ( $n as $k => $l ) { $b[ $k ]['label'] = $l; $b[ $k ]['required'] = true; }
	unset( $f['order']['order_comments'] );
	return $f;
}, 999 );
add_filter( 'woocommerce_checkout_posted_data', function ( $d ) {
	$n = preg_split( '/\s+/', trim( $d['billing_first_name'] ?? '' ), 2 ); $d['billing_first_name'] = $n[0] ?? ''; if ( empty( $d['billing_last_name'] ) ) $d['billing_last_name'] = $n[1] ?? '';
	$p = preg_replace( '/\D/', '', $d['billing_phone'] ?? '' ); $d['billing_phone'] = strlen( $p ) > 10 ? substr( $p, -10 ) : $p; $d['billing_country'] = 'IN';
	foreach ( array( 'first_name', 'last_name', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' ) as $k ) $d[ "shipping_$k" ] = $d[ "billing_$k" ] ?? '';
	return $d;
} );
add_action( 'woocommerce_after_checkout_validation', function ( $d, $e ) {
	if ( ! preg_match( '/^[6-9]\d{9}$/', $d['billing_phone'] ?? '' ) && ! $e->get_error_data( 'billing_phone_required' ) ) $e->add( 'phone', 'Please enter a 10-digit mobile number.', array( 'id' => 'billing_phone' ) );
}, 10, 2 );
add_filter( 'woocommerce_update_order_review_fragments', function ( $f ) {
	$s = ww_sums(); $sv = ww_saved( $s );
	$f['#ktt'] = '<strong id="ktt">' . ww_rs( $s['tot'] ) . '</strong>'; $f['#kts'] = '<span id="kts">' . ( $sv ? 'You save ' . ww_rs( $sv ) : (int) $s['n'] . ' items' ) . '</span>'; $f['#kq'] = '<b id="kq">' . (int) $s['n'] . ( 1 === $s['n'] ? ' item, ' : ' items, ' ) . ww_rs( $s['tot'] ) . '</b>';
	return $f;
} );
add_filter( 'woocommerce_order_button_text', fn() => 'Place order' );
/* Longer sign-in so past buyers stay signed in. */
add_filter( 'auth_cookie_expiration', fn( $t, $u, $r ) => $r ? 90 * DAY_IN_SECONDS : $t, 10, 3 );
/* Orders placed as a guest join the account with the same email, but only once the person has opened the password link sent to that email. Signing up or an OTP alone does not prove the email is theirs. */
add_action( 'woocommerce_customer_reset_password', function ( $u ) { if ( ! empty( $_POST['reset_key'] ) && ! empty( $_POST['wc_reset_password'] ) ) { update_user_meta( $u->ID, '_ww_mail_ok', strtolower( $u->user_email ) ); wc_update_new_customer_past_orders( $u->ID ); } } ); // phpcs:ignore
add_action( 'wp_login', function ( $l, $u ) { if ( get_user_meta( $u->ID, '_ww_mail_ok', true ) === strtolower( $u->user_email ) ) wc_update_new_customer_past_orders( $u->ID ); }, 10, 2 );
/* Customers can cancel until the order is sent. */
add_filter( 'woocommerce_valid_order_statuses_for_cancel', fn( $s ) => array_unique( array_merge( $s, array( 'pending', 'on-hold', 'processing', 'failed' ) ) ) );

/* Coupons and sign-in have their own places in this design. */
add_action( 'init', function () { remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 ); remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 ); } );
