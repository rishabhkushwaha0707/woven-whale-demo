<?php
/* Woven Whale staging guard. Copied to mu-plugins by the plugin of the same name.
   Does nothing unless the site is exactly newdesign.wovenwhale.com, so it is harmless if staging is ever published. */
defined( 'ABSPATH' ) || exit;
/* Decide from the database's own address, not the visitor's request, so scheduled jobs are covered too. */
if ( 'newdesign.wovenwhale.com' !== wp_parse_url( (string) get_option( 'home' ), PHP_URL_HOST ) ) return;
define( 'WW_STAGING', true );
/* Old plugins print PHP warnings on the page. Hide them here; they still go to the log. */
@ini_set( 'display_errors', '0' );

/* Switches, under Settings > Staging switches. Messages only ever reach the team's own addresses and numbers. */
function ww_stg() {
	static $o = null;
	if ( null === $o ) $o = array_merge( array( 'mail' => 1, 'sms' => 1, 'pay' => 1, 'ads' => 1, 'shop' => 1, 'to' => 'wovenwhaleclothing@gmail.com', 'ph' => '8977717201' ), (array) get_option( 'ww_staging', array() ) );
	return $o;
}
function ww_stg_list( $k ) { return array_values( array_filter( array_map( fn( $x ) => 'ph' === $k ? substr( preg_replace( '/\D/', '', $x ), -10 ) : strtolower( trim( $x ) ), explode( ',', ww_stg()[ $k ] ) ) ) ); }

/* Not loaded here: anything that syncs with live accounts or replaces checkout. Nothing is deactivated, so no "goodbye" call reaches the live accounts. */
const WW_GUARD_ALL = array( 'sms-alert', 'woocommerce-chakra-whatsapp', 'mailchimp-for-woocommerce', 'facebook-for-woocommerce', 'google-listings-and-ads', 'google-site-kit', 'pinterest-for-woocommerce', 'pixelyoursite', 'wigzo', 'fastrr-checkout', 'gokwik-checkout-36', 'jetpack', 'insert-headers-and-footers', 'woo-razorpay', 'updraftplus' );
function ww_stg_off() {
	$s = ww_stg(); $on = array_merge( $s['sms'] ? array( 'sms-alert', 'woocommerce-chakra-whatsapp' ) : array(), $s['pay'] ? array( 'woo-razorpay' ) : array(), $s['ads'] ? array( 'facebook-for-woocommerce' ) : array(), $s['shop'] ? array( 'fastrr-checkout', 'wigzo', 'insert-headers-and-footers' ) : array() );
	return array_diff( WW_GUARD_ALL, $on );
}
add_filter( 'option_active_plugins', function ( $p ) {
	return is_array( $p ) ? array_values( array_filter( $p, fn( $f ) => ! in_array( dirname( $f ), ww_stg_off(), true ) ) ) : $p;
} );
/* If any screen saves the plugin list, put the hidden ones back so the stored list stays complete. */
add_filter( 'pre_update_option_active_plugins', function ( $new ) {
	global $wpdb;
	$old = maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM $wpdb->options WHERE option_name='active_plugins'" ) );
	foreach ( (array) $old as $f ) if ( in_array( dirname( $f ), ww_stg_off(), true ) && ! in_array( $f, $new, true ) ) $new[] = $f;
	sort( $new );
	return $new;
} );
/* Email: goes to the team only. Mail meant for anyone else is sent to the first team address, marked with who it was for. */
add_filter( 'pre_wp_mail', fn( $r ) => ww_stg()['mail'] && ww_stg_list( 'to' ) ? $r : true, PHP_INT_MAX );
add_filter( 'wp_mail', function ( $a ) {
	$ok = ww_stg_list( 'to' ); $keep = $other = array();
	foreach ( is_array( $a['to'] ) ? $a['to'] : explode( ',', (string) $a['to'] ) as $t ) {
		$m = strtolower( trim( preg_match( '/<([^>]+)>/', $t, $x ) ? $x[1] : $t ) );
		if ( in_array( $m, $ok, true ) ) $keep[] = $m; elseif ( $m ) $other[] = $m;
	}
	if ( $other && $ok ) { $keep[] = $ok[0]; $a['subject'] = '[Staging, for ' . implode( ', ', $other ) . '] ' . $a['subject']; } else $a['subject'] = '[Staging] ' . $a['subject'];
	$a['to'] = array_values( array_unique( $keep ) );
	$h = is_array( $a['headers'] ) ? $a['headers'] : preg_split( '/\r\n|\r|\n/', (string) $a['headers'] );
	$a['headers'] = array_values( array_filter( $h, fn( $l ) => ! preg_match( '/^\s*b?cc\s*:/i', $l ) ) );
	return $a;
}, PHP_INT_MAX );
/* Orders copied from the live store are never cancelled automatically here. */
add_filter( 'woocommerce_cancel_unpaid_order', fn( $c, $o ) => $o && $o->get_id() < 11984 ? false : $c, PHP_INT_MAX, 2 );
/* SMS and WhatsApp: only when every mobile number in the request is one of the team's. */
function ww_stg_msg( $host, $url, $body ) {
	if ( ! ww_stg()['sms'] || ! preg_match( '/(^|\.)(smsalert\.co\.in|chakrahq\.com)$/', $host ) ) return false;
	if ( preg_match( '#smsalert\.co\.in/api/(creditstatus|senderlist|templatelist|countrylist)\.json#', $url ) ) return true;
	$t = rawurldecode( $url . ' ' . ( is_string( $body ) ? $body : wp_json_encode( $body ) ) );
	preg_match_all( '/(?<!\d)(?:\+?91|0)?([6-9]\d{9})(?!\d)/', $t, $m );
	return $m[1] && ! array_diff( $m[1], ww_stg_list( 'ph' ) );
}
/* Razorpay: test keys only. Live keys copied from the store are hidden, and cannot be saved here. */
add_filter( 'option_woocommerce_razorpay_settings', function ( $o ) {
	if ( is_array( $o ) && ! str_starts_with( trim( (string) ( $o['key_id'] ?? '' ) ), 'rzp_test_' ) ) { $o['key_id'] = $o['key_secret'] = $o['webhook_secret'] = ''; $o['enabled'] = 'no'; }
	return $o;
}, PHP_INT_MAX );
add_action( 'plugins_loaded', function () { $k = trim( (string) ( $_POST['woocommerce_razorpay_key_id'] ?? '' ) ); if ( '' !== $k && ! str_starts_with( $k, 'rzp_test_' ) ) wp_die( 'This is the staging site. Please use Razorpay test keys, which start with rzp_test_.' ); }, -999 );
function ww_stg_rzp() { $o = get_option( 'woocommerce_razorpay_settings' ); return ww_stg()['pay'] && is_array( $o ) && ! empty( $o['key_id'] ) && ! empty( $o['key_secret'] ) && 'yes' === ( $o['enabled'] ?? '' ); }
/* Facebook pixel: its events are recorded in the page (wwEvents) and never sent, so test orders cannot reach the ad account. */
add_action( 'wp_head', function () { if ( ww_stg()['ads'] ) echo '<script data-no-optimize="1" data-no-defer="1">window.wwEvents=[];window.fbq=window._fbq=function(){wwEvents.push([].slice.call(arguments));console.info("Pixel, not sent:",arguments[0],arguments[1])};fbq.queue=[];fbq.loaded=true;fbq.version="2.0"</script>'; }, -9999 );
/* Google and Engage 360: recorded in the page (wwEvents), never sent. Engage 360's own script is not loaded here. */
add_action( 'wp_head', function () { if ( ww_stg()['shop'] ) echo '<script data-no-optimize="1" data-no-defer="1">window.wwEvents=window.wwEvents||[];window.dataLayer=window.dataLayer||[];window.gtag=function(){var a=[].slice.call(arguments);if(a[0]==="get"&&typeof a[3]==="function"){a[3]("staging");return}wwEvents.push(["google"].concat(a));console.info("Google, not sent:",a[1])};window.wigzo=function(){wwEvents.push(["engage"].concat([].slice.call(arguments)));console.info("Engage 360, not sent:",arguments[1])}</script>'; }, -9998 );
add_action( 'init', function () { remove_action( 'wp_head', 'wigzo_add_wigzo_script' ); } );
/* Fastrr knows only the live address. For the signed-in team it is told that this page belongs to the live store, so the real Fastrr window opens here. Everyone else gets this site's own checkout. */
add_action( 'wp_footer', function () { if ( ww_stg()['shop'] && current_user_can( 'edit_products' ) ) echo '<input type="hidden" id="sellerDomain" value="wovenwhale.com"><script>addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-pay],[data-buy]");if(b&&!sessionStorage.wwfr){if(!confirm("Staging: the REAL Fastrr window opens now. Look at it, then close it. If you finish the order, it becomes a real order on wovenwhale.com.")){e.preventDefault();e.stopImmediatePropagation()}else sessionStorage.wwfr=1}},true)</script>'; }, 1 );
/* No outside calls except WordPress and WooCommerce downloads. */
add_filter( 'pre_http_request', function ( $r, $a, $url ) {
	$h = (string) wp_parse_url( $url, PHP_URL_HOST );
	foreach ( array( 'newdesign.wovenwhale.com', 'wordpress.org', 'woocommerce.com', 'localhost' ) as $ok ) if ( $h === $ok || str_ends_with( $h, '.' . $ok ) ) return $r;
	if ( ww_stg_msg( $h, $url, $a['body'] ?? '' ) ) return $r;
	/* Instagram: reading posts only. */
	if ( 'GET' === strtoupper( $a['method'] ?? 'GET' ) && ( preg_match( '/(^|\.)(graph\.instagram\.com|cdninstagram\.com|fbcdn\.net|smashballoon\.com)$/', $h ) || ( 'graph.facebook.com' === $h && preg_match( '#^/(v[\d.]+/)?(me/accounts|\d+(/media)?)$#', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) ) ) return $r;
	return new WP_Error( 'ww_staging', 'Blocked on staging: ' . $h );
}, PHP_INT_MAX, 3 );
/* Hidden from Google. */
add_filter( 'pre_option_blog_public', fn() => '0' );
add_action( 'send_headers', function () { header( 'X-Robots-Tag: noindex, nofollow', true ); } );
add_filter( 'wp_robots', function ( $r ) { return array( 'noindex' => true, 'nofollow' => true ); }, PHP_INT_MAX );
add_filter( 'wpseo_robots', fn() => 'noindex, nofollow', PHP_INT_MAX );
add_action( 'admin_notices', function () {
	$s = ww_stg(); $f = fn( $b ) => $b ? 'on' : 'off';
	echo '<div class="notice notice-info"><p><b>Woven Whale staging.</b> Emails: ' . $f( $s['mail'] ) . ', team only. SMS and WhatsApp: ' . $f( $s['sms'] ) . ', team numbers only. Razorpay: ' . ( ww_stg_rzp() ? 'on, test mode' : ( $s['pay'] ? 'waiting for test keys' : 'off' ) ) . '. Facebook events: ' . ( $s['ads'] ? 'recorded, not sent' : 'off' ) . '. Fastrr and snippets: ' . $f( $s['shop'] ) . '. <a href="' . esc_url( admin_url( 'options-general.php?page=ww-staging' ) ) . '">Change</a></p></div>';
} );
add_action( 'admin_menu', function () { add_options_page( 'Staging switches', 'Staging switches', 'manage_options', 'ww-staging', function () {
	if ( isset( $_POST['ww_s'] ) && check_admin_referer( 'ww_s' ) ) {
		$p = (array) wp_unslash( $_POST['ww_s'] ); $n = array( 'to' => implode( ', ', array_filter( array_map( fn( $e ) => sanitize_email( trim( $e ) ), explode( ',', $p['to'] ?? '' ) ) ) ), 'ph' => preg_replace( '/[^\d, +]/', '', $p['ph'] ?? '' ) );
		foreach ( array( 'mail', 'sms', 'pay', 'ads', 'shop' ) as $k ) $n[ $k ] = empty( $p[ $k ] ) ? 0 : 1;
		update_option( 'ww_staging', $n ); echo '<div class="notice notice-success"><p>Saved. It works from the next page you open.</p></div>';
	} else $n = ww_stg();
	echo '<div class="wrap"><h1>Staging switches</h1><form method="post">'; wp_nonce_field( 'ww_s' );
	foreach ( array( 'mail' => 'Emails, to the team only', 'sms' => 'SMS and WhatsApp, to the team only (uses real SMS credits)', 'pay' => 'Razorpay, test keys only', 'ads' => 'Facebook events, recorded but not sent', 'shop' => 'Fastrr, code snippets, and Google and Engage 360 events (events are recorded, not sent). Do not finish a Fastrr order here: it can become a real order' ) as $k => $l ) echo '<p><label><input type="checkbox" name="ww_s[' . $k . ']" value="1"' . checked( 1, $n[ $k ], false ) . '> ' . $l . '</label></p>';
	echo '<p><label>Team emails<br><input class="large-text" name="ww_s[to]" value="' . esc_attr( $n['to'] ) . '"></label></p><p><label>Team mobile numbers, 10 digits, with commas between<br><input class="large-text" name="ww_s[ph]" value="' . esc_attr( $n['ph'] ) . '"></label></p>'; submit_button(); echo '</form></div>';
} ); } );

/* Pretend online payment until Razorpay has test keys. No money moves. */
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WC_Payment_Gateway' ) || ww_stg_rzp() ) return;
	class WW_Test_Pay extends WC_Payment_Gateway {
		public function __construct() { $this->id = 'ww_test_online'; $this->method_title = 'Test payment (staging)'; $this->title = 'UPI, card or net banking'; $this->enabled = 'yes'; $this->has_fields = true; }
		public function payment_fields() { echo 'Test site. No money moves.'; }
		public function process_payment( $id ) { $o = wc_get_order( $id ); $o->payment_complete( 'STAGING-TEST' ); WC()->cart->empty_cart(); return array( 'result' => 'success', 'redirect' => $this->get_return_url( $o ) ); }
	}
	add_filter( 'woocommerce_payment_gateways', fn( $g ) => array_merge( $g, array( 'WW_Test_Pay' ) ) );
}, 20 );
