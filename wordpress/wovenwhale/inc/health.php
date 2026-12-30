<?php
/** wp-admin > Woven Whale > Website health: every day's numbers, before and after the new design. */
defined( 'ABSPATH' ) || exit;
const WW_H_LAUNCH = '2026-12-30'; const WW_H_BASE = 28; const WW_H_FROM = '2026-11-01';

function ww_h_get() { return array_replace( array( 'd' => array(), 'v' => array(), 'p' => array(), 'c' => array(), 'at' => 0, 'err' => '' ), (array) get_option( 'ww_health', array() ) ); }
function ww_h_day( $off = 0, $from = null ) { return ( new DateTimeImmutable( $from ?? 'now', wp_timezone() ) )->modify( ( $off >= 0 ? '+' : '' ) . $off . ' days' )->format( 'Y-m-d' ); }

/** A Site Kit report, asked for as the person who connected Google. */
function ww_h_kit( $path, $args ) {
	$me = get_current_user_id(); $s = (array) get_option( 'googlesitekit_analytics-4_settings', array() ); $u = (int) ( $s['ownerID'] ?? 0 );
	if ( ! $u || ! defined( 'GOOGLESITEKIT_VERSION' ) ) return new WP_Error( 'off', 'Site Kit by Google is not active or not connected.' );
	wp_set_current_user( $u ); $q = new WP_REST_Request( 'GET', '/google-site-kit/v1/modules/' . $path ); $q->set_query_params( $args );
	try { $r = rest_do_request( $q ); } catch ( Throwable $e ) { $r = new WP_Error( 'fail', $e->getMessage() ); }
	wp_set_current_user( $me );
	if ( is_wp_error( $r ) ) return $r; $d = json_decode( wp_json_encode( $r->get_data() ), true );
	return $r->is_error() ? new WP_Error( (string) ( $d['code'] ?? 'fail' ), (string) ( $d['message'] ?? 'No answer from Google.' ) ) : $d;
}
/** Google Analytics rows as array( dimensions..., numbers... ). */
function ww_h_ga( $from, $to, $dims, $mets, $more = array() ) {
	$n = fn( $l ) => array_map( fn( $x ) => array( 'name' => $x ), $l );
	$r = ww_h_kit( 'analytics-4/data/report', array( 'startDate' => $from, 'endDate' => $to, 'dimensions' => $n( $dims ), 'metrics' => $n( $mets ) ) + $more ); if ( is_wp_error( $r ) ) return $r;
	return array_map( fn( $x ) => array_merge( array_column( $x['dimensionValues'] ?? array(), 'value' ), array_map( 'floatval', array_column( $x['metricValues'] ?? array(), 'value' ) ) ), (array) ( $r[0]['rows'] ?? $r['rows'] ?? array() ) );
}
/** Orders placed on the website. Orders typed in from the sheet are left out. */
function ww_h_orders( &$h, $from ) {
	$tz = wp_timezone(); $t = ( new DateTimeImmutable( $from, $tz ) )->getTimestamp(); $new = array();
	for ( $x = $from; $x <= ww_h_day(); $x = ww_h_day( 1, $x ) ) $new[ $x ] = array( 'o' => 0, 'r' => 0, 'cod' => 0, 'can' => 0 );
	for ( $p = 1; $p < 60; $p++ ) {
		$l = wc_get_orders( array( 'type' => 'shop_order', 'limit' => 200, 'paged' => $p, 'date_created' => '>=' . $t, 'orderby' => 'ID', 'order' => 'ASC' ) );
		foreach ( $l as $o ) {
			$c = $o->get_date_created(); if ( ! $c || 'rest-api' === $o->get_created_via() || $o->has_status( array( 'failed', 'pending', 'checkout-draft' ) ) ) continue;
			$k = $c->setTimezone( $tz )->format( 'Y-m-d' ); if ( ! isset( $new[ $k ] ) ) continue;
			if ( $o->has_status( 'cancelled' ) ) { $new[ $k ]['can']++; continue; }
			$new[ $k ]['o']++; $new[ $k ]['r'] += (float) $o->get_total(); if ( preg_match( '/cash|cod/i', $o->get_payment_method() . ' ' . $o->get_payment_method_title() ) ) $new[ $k ]['cod']++;
		}
		if ( count( $l ) < 200 ) break;
	}
	foreach ( $new as $k => $v ) $h['d'][ $k ] = $v + ( $h['d'][ $k ] ?? array() );
}
function ww_h_run( $all = false ) {
	if ( get_transient( 'ww_h_lock' ) ) return; set_transient( 'ww_h_lock', 1, 4 * MINUTE_IN_SECONDS );
	$h = ww_h_get(); $to = ww_h_day(); $all = $all || empty( $h['full'] ); $h['err'] = '';
	ww_h_orders( $h, $all ? WW_H_FROM : ww_h_day( -35 ) );
	$from = $all ? WW_H_FROM : ww_h_day( -4 ); $dt = fn( $s ) => substr( $s, 0, 4 ) . '-' . substr( $s, 4, 2 ) . '-' . substr( $s, 6, 2 );
	$put = function ( $day, $a ) use ( &$h ) { $h['d'][ $day ] = $a + ( $h['d'][ $day ] ?? array() ); };
	$r = ww_h_ga( $from, $to, array( 'date' ), array( 'activeUsers', 'newUsers', 'sessions', 'engagedSessions', 'screenPageViews', 'userEngagementDuration' ) );
	if ( is_wp_error( $r ) ) $h['err'] = $r->get_error_message();
	else {
		foreach ( $r as $x ) $put( $dt( $x[0] ), array( 'u' => $x[1], 'nu' => $x[2], 's' => $x[3], 'es' => $x[4], 'pv' => $x[5], 't' => $x[6], 'ms' => 0, 'iv' => 0, 'ac' => 0 ) );
		$r = ww_h_ga( $from, $to, array( 'date', 'eventName' ), array( 'totalUsers' ), array( 'dimensionFilters' => array( 'eventName' => array( 'view_item', 'add_to_cart' ) ) ) );
		if ( ! is_wp_error( $r ) ) foreach ( $r as $x ) $put( $dt( $x[0] ), array( 'view_item' === $x[1] ? 'iv' : 'ac' => $x[2] ) );
		$r = ww_h_ga( $from, $to, array( 'date', 'deviceCategory' ), array( 'sessions' ), array( 'dimensionFilters' => array( 'deviceCategory' => 'mobile' ) ) );
		if ( ! is_wp_error( $r ) ) foreach ( $r as $x ) $put( $dt( $x[0] ), array( 'ms' => $x[2] ) );
		$r = ww_h_kit( 'search-console/data/searchanalytics', array( 'startDate' => $all ? WW_H_FROM : ww_h_day( -8 ), 'endDate' => $to, 'dimensions' => 'date', 'limit' => 500 ) );
		if ( ! is_wp_error( $r ) ) foreach ( (array) $r as $x ) if ( ! empty( $x['keys'][0] ) ) $put( $x['keys'][0], array( 'gc' => (float) $x['clicks'], 'gi' => (float) $x['impressions'], 'gp' => (float) $x['position'] ) );
		$yd = ww_h_day( -1 ); $sp = array( 'b' => array( ww_h_day( -WW_H_BASE, WW_H_LAUNCH ), ww_h_day( -1, WW_H_LAUNCH ) ) ); if ( $yd >= WW_H_LAUNCH ) $sp['a'] = array( max( WW_H_LAUNCH, ww_h_day( -7 ) ), $yd );
		foreach ( $sp as $k => $w ) {
			if ( 'b' === $k && ! empty( $h['p']['b'] ) && ! $all ) continue; $n = 1 + ( strtotime( $w[1] ) - strtotime( $w[0] ) ) / DAY_IN_SECONDS;
			$r = ww_h_ga( $w[0], $w[1], array( 'pagePath' ), array( 'screenPageViews', 'activeUsers' ), array( 'limit' => 250, 'orderby' => array( array( 'metric' => array( 'metricName' => 'screenPageViews' ), 'desc' => true ) ) ) );
			if ( ! is_wp_error( $r ) ) { $h['p'][ $k ] = array(); foreach ( $r as $x ) $h['p'][ $k ][ mb_substr( $x[0], 0, 120 ) ] = round( $x[1] / $n, 1 ); }
			$r = ww_h_ga( $w[0], $w[1], array( 'sessionDefaultChannelGrouping' ), array( 'sessions', 'engagedSessions', 'addToCarts' ) );
			if ( ! is_wp_error( $r ) ) { $h['c'][ $k ] = array(); foreach ( $r as $x ) $h['c'][ $k ][ $x[0] ] = array( round( $x[1] / $n, 1 ), $x[1] ? round( 100 * $x[2] / $x[1] ) : 0 ); }
		}
		$h['full'] = 1;
	}
	ksort( $h['d'] ); $h['at'] = time(); $n = ww_h_get(); $h['v'] = $n['v']; update_option( 'ww_health', $h, false ); delete_transient( 'ww_h_lock' );
}
/** Google's speed test of the homepage on a phone, once a day. */
function ww_h_speed() {
	$r = ww_h_kit( 'pagespeed-insights/data/pagespeed', array( 'strategy' => 'mobile', 'url' => home_url( '/' ) ) ); if ( is_wp_error( $r ) ) return;
	$m = $r['loadingExperience']['metrics'] ?? array(); if ( ! empty( $r['loadingExperience']['origin_fallback'] ) || ! $m ) $m = $r['originLoadingExperience']['metrics'] ?? $m; $g = fn( $k ) => $m[ $k ]['percentile'] ?? null; $cl = $g( 'CUMULATIVE_LAYOUT_SHIFT_SCORE' );
	$s = $r['lighthouseResult']['categories']['performance']['score'] ?? null; $h = ww_h_get();
	$h['v'][ ww_h_day() ] = array_filter( array( 'sc' => null === $s ? null : round( 100 * $s ), 'lcp' => $g( 'LARGEST_CONTENTFUL_PAINT_MS' ), 'inp' => $g( 'INTERACTION_TO_NEXT_PAINT' ), 'cls' => null === $cl ? null : $cl / 100 ), fn( $x ) => null !== $x ); update_option( 'ww_health', $h, false );
}
add_filter( 'cron_schedules', fn( $s ) => $s + array( 'ww6h' => array( 'interval' => 6 * HOUR_IN_SECONDS, 'display' => 'Every 6 hours' ) ) ); // phpcs:ignore
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ww_h_cron' ) ) wp_schedule_event( ( new DateTimeImmutable( 'today 06:40', wp_timezone() ) )->getTimestamp(), 'ww6h', 'ww_h_cron' );
	if ( ! wp_next_scheduled( 'ww_h_speed' ) ) wp_schedule_event( ( new DateTimeImmutable( 'today 06:55', wp_timezone() ) )->getTimestamp(), 'daily', 'ww_h_speed' );
} );
add_action( 'ww_h_cron', fn() => ww_h_run() ); add_action( 'ww_h_speed', 'ww_h_speed' );

/* Buttons, and numbers put in by hand while Google is not connected. */
add_action( 'admin_post_ww_health', function () {
	check_admin_referer( 'ww_health' ); if ( ! current_user_can( WW_CAP ) ) wp_die( 'Not allowed.' ); $do = sanitize_key( $_POST['do'] ?? '' );
	if ( 'csv' === $do ) {
		nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'Content-Disposition: attachment; filename=website-health.csv' );
		$k = array( 'u' => 'visitors', 'nu' => 'new visitors', 's' => 'visits', 'es' => 'engaged visits', 'pv' => 'page views', 't' => 'seconds', 'ms' => 'phone visits', 'iv' => 'saw a product', 'ac' => 'added to bag', 'o' => 'orders', 'r' => 'sales', 'cod' => 'cash on delivery', 'can' => 'cancelled', 'gc' => 'Google clicks', 'gi' => 'Google impressions' );
		echo 'date,' . implode( ',', $k ) . "\n"; foreach ( ww_h_get()['d'] as $d => $r ) echo $d . ',' . implode( ',', array_map( fn( $x ) => isset( $r[ $x ] ) ? round( (float) $r[ $x ], 2 ) : '', array_keys( $k ) ) ) . "\n"; exit; // phpcs:ignore
	}
	if ( 'seed' === $do ) {
		$j = json_decode( wp_unslash( $_POST['data'] ?? '' ), true ); $h = ww_h_get(); $n = 0; // phpcs:ignore
		foreach ( array( 'd' => array( 'u', 'nu', 's', 'es', 'pv', 't', 'ms', 'iv', 'ac' ), 'v' => array( 'sc', 'lcp', 'inp', 'cls' ) ) as $w => $ok ) foreach ( (array) ( $j[ $w ] ?? array() ) as $d => $r ) if ( preg_match( '/^\d{4}-\d\d-\d\d$/', (string) $d ) && is_array( $r ) ) { $h[ $w ][ $d ] = array_map( 'floatval', array_intersect_key( $r, array_flip( $ok ) ) ) + ( $h[ $w ][ $d ] ?? array() ); $n++; }
		ksort( $h['d'] ); ksort( $h['v'] ); update_option( 'ww_health', $h, false ); wp_send_json( array( 'n' => $n ) );
	}
	delete_transient( 'ww_h_lock' ); ww_h_run( 'all' === $do ); if ( ! isset( ww_h_get()['v'][ ww_h_day() ] ) ) wp_schedule_single_event( time() + 5, 'ww_h_speed' );
	wp_safe_redirect( admin_url( 'admin.php?page=ww-health' ) ); exit;
} );

/** The numbers: label, group, how to work it out, unit, better when (1 higher, -1 lower, 0 neither), healthy level, what it means. */
function ww_h_list() {
	$pd = fn( $k ) => array( 'k' => array( $k ), 'f' => fn( $s, $n ) => $s[ $k ] / $n ); $ra = fn( $a, $b, $m = 100 ) => array( 'k' => array( $a, $b ), 'f' => fn( $s ) => $s[ $b ] ? $m * $s[ $a ] / $s[ $b ] : null );
	return array(
		'u' => array( 'Visitors a day', 'People', $pd( 'u' ), 'n', 1, null, 'Depends mostly on your ads.' ), 's' => array( 'Visits a day', 'People', $pd( 's' ), 'n', 1, null, 'One person can visit twice.' ),
		'nu' => array( 'New visitors', 'People', $ra( 'nu', 'u' ), '%', 0, null, 'Share of visitors who were never here before.' ), 'ms' => array( 'Visits from phones', 'People', $ra( 'ms', 's' ), '%', 0, null, 'Phone design matters most when this is high.' ),
		'pv' => array( 'Pages in one visit', 'Interest', $ra( 'pv', 's', 1 ), 'd', 1, array( 3.5, 'Fashion stores: 3.5' ), 'More means they look around.' ), 'es' => array( 'Interested visits', 'Interest', $ra( 'es', 's' ), '%', 1, null, 'Stayed over 10 seconds or opened a second page. The rest left at once.' ),
		't' => array( 'Time in one visit', 'Interest', $ra( 't', 's', 1 ), 's', 1, null, 'Seconds really spent looking.' ), 'iv' => array( 'Saw a product', 'Interest', $ra( 'iv', 'u' ), '%', 1, null, 'Share of visitors who opened a product page.' ),
		'ac' => array( 'Added to bag', 'Buying', $ra( 'ac', 'u' ), '%', 1, array( 5.4, 'Fashion stores: 5.4%' ), 'Share of visitors who put something in the bag.' ), 'co' => array( 'Orders for 100 who added to bag', 'Buying', $ra( 'o', 'ac' ), 'n', 1, array( 30, 'About 30 (70% leave the bag)' ), 'Shows how good bag and checkout are.' ),
		'cv' => array( 'Visits that end in an order', 'Buying', $ra( 'o', 's' ), '%2', 1, array( 1.3, 'Average store: 1.3%. Best fifth: 2.8%' ), 'The most important number.' ), 'o' => array( 'Orders a day', 'Buying', $pd( 'o' ), 'd', 1, null, 'Placed on the website, without cancelled ones.' ),
		'r' => array( 'Sales a day', 'Buying', $pd( 'r' ), 'rs', 1, null, 'Before returns and RTO.' ), 'aov' => array( 'Average order', 'Buying', $ra( 'r', 'o', 1 ), 'rs', 1, null, 'Money in one order.' ), 'rv' => array( 'Sales for each visit', 'Buying', $ra( 'r', 's', 1 ), 'rs', 1, null, 'Traffic and buying together.' ),
		'cod' => array( 'Cash on delivery', 'Buying', $ra( 'cod', 'o' ), '%', -1, null, 'Lower is better: fewer parcels come back.' ), 'can' => array( 'Cancelled', 'Buying', array( 'k' => array( 'can', 'o' ), 'f' => fn( $s ) => $s['can'] + $s['o'] ? 100 * $s['can'] / ( $s['can'] + $s['o'] ) : null ), '%', -1, null, 'Share of orders cancelled.' ),
		'gi' => array( 'Times seen in Google a day', 'Google search', $pd( 'gi' ), 'n', 1, null, 'Free search results, not ads.' ), 'gc' => array( 'Clicks from Google a day', 'Google search', $pd( 'gc' ), 'd', 1, null, 'Free clicks.' ), 'ct' => array( 'Google CTR', 'Google search', $ra( 'gc', 'gi' ), '%2', 1, null, 'Clicks for every 100 times seen.' ),
	);
}
function ww_h_fmt( $v, $u ) { if ( null === $v ) return '–'; return array( 'n' => number_format_i18n( $v ), 'd' => number_format_i18n( $v, 1 ), '%' => number_format_i18n( $v, $v < 10 ? 1 : 0 ) . '%', '%2' => number_format_i18n( $v, 2 ) . '%', 's' => number_format_i18n( $v ) . ' sec', 'rs' => '₹' . number_format_i18n( $v ) )[ $u ]; }
/** One number over some days. Only days that have every part of it count. */
function ww_h_val( $rows, $m ) { $s = array_fill_keys( $m['k'], 0 ); $n = 0; foreach ( $rows as $r ) { foreach ( $m['k'] as $k ) if ( ! isset( $r[ $k ] ) ) continue 2; $n++; foreach ( $m['k'] as $k ) $s[ $k ] += $r[ $k ]; } return $n ? array( $m['f']( $s, $n ), $n ) : array( null, 0 ); }

function ww_h_chart( $rows, $f, $unit, $name ) {
	$n = count( $rows ); if ( ! $n ) return ''; $v = array_map( $f, $rows ); $mx = max( array_filter( $v, 'is_numeric' ) ?: array( 1 ) ) ?: 1; $w = 700 / $n; $o = ''; $i = 0; $lx = null;
	foreach ( $rows as $d => $r ) { $x = $i * $w; if ( WW_H_LAUNCH === $d ) $lx = $x; $y = $v[ $d ]; if ( null !== $y ) $o .= sprintf( '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="2" fill="%s"%s><title>%s: %s</title></rect>', $x + 1.5, 150 - 128 * $y / $mx, max( 1, $w - 3 ), max( 1, 128 * $y / $mx ), $d >= WW_H_LAUNCH ? '#4d5c2b' : '#c6c8ba', ww_h_day() === $d ? ' opacity=".45"' : '', esc_html( wp_date( 'j M', strtotime( "$d 12:00" ) ) ), esc_html( ww_h_fmt( $y, $unit ) ) ); if ( 0 === $i % max( 1, (int) ceil( $n / 7 ) ) ) $o .= '<text x="' . round( $x + 2 ) . '" y="168">' . esc_html( wp_date( 'j M', strtotime( "$d 12:00" ) ) ) . '</text>'; $i++; }
	if ( null !== $lx ) $o .= '<path d="M' . round( $lx, 1 ) . ' 8V150" stroke="#a3321c" stroke-width="1.5" stroke-dasharray="4 3"/><text x="' . round( $lx - 5 ) . '" y="16" text-anchor="end" fill="#a3321c">New design</text>';
	return '<figure><figcaption><b>' . esc_html( $name ) . '</b> highest: ' . esc_html( ww_h_fmt( $mx, $unit ) ) . '</figcaption><svg viewBox="0 0 700 172" role="img" aria-label="' . esc_attr( $name ) . ' for each day">' . $o . '</svg></figure>';
}
add_action( 'admin_menu', fn() => add_submenu_page( 'ww', 'Website health', 'Website health', WW_CAP, 'ww-health', 'ww_h_screen', 1 ), 11 );
function ww_h_screen() {
	$h = ww_h_get(); $td = ww_h_day(); $L = ww_h_list(); $d = $h['d']; $b0 = ww_h_day( -WW_H_BASE, WW_H_LAUNCH );
	$in = fn( $a, $z ) => array_filter( $d, fn( $k ) => $k >= $a && $k <= $z, ARRAY_FILTER_USE_KEY );
	$B = $in( $b0, ww_h_day( -1, WW_H_LAUNCH ) ); $A = $in( max( WW_H_LAUNCH, ww_h_day( -7 ) ), ww_h_day( -1 ) ); $na = count( array_filter( $A, fn( $r ) => isset( $r['s'] ) ) ); $T = $d[ $td ] ?? array(); $live = ! $A; if ( $live ) $A = array( $td => $T );
	$btn = fn( $do, $l, $c = '' ) => '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'ww_health', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="ww_health"><button class="button ' . $c . '" name="do" value="' . $do . '">' . $l . '</button></form> ';
	echo '<style>.wwh{max-width:1180px}.wwh h2{margin:28px 0 8px}.wwh table{border-collapse:collapse;width:100%;background:#fff}.wwh .sc{overflow-x:auto;border:1px solid #dcdcde}.wwh :is(td,th){padding:9px 12px;border-bottom:1px solid #eee;text-align:right;white-space:nowrap}.wwh :is(td,th):first-child{text-align:left}.wwh td:first-child{white-space:normal;min-width:170px}.wwh td small{display:block;color:#646970}.wwh .g td{background:#f6f7f7;font-weight:600}.wwh .p{display:inline-block;padding:2px 9px;border-radius:10px;font-weight:600}.wwh .up{background:#e2f0d9;color:#2c5318}.wwh .dn{background:#fbe3dd;color:#8a2411}.wwh .eq{background:#eee;color:#50575e}.wwh .cs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:14px}.wwh .ks{display:grid;grid-template-columns:repeat(auto-fit,minmax(158px,1fr));gap:10px;margin:14px 0}.wwh .ks div{padding:13px 14px;background:#fff;border:1px solid #dcdcde}.wwh .ks b{display:block;margin:3px 0 7px;font-size:23px;line-height:1.1}.wwh .ks small{color:#646970}.wwh .ks .p{font-size:12px}.wwh figure{margin:0;padding:14px;background:#fff;border:1px solid #dcdcde}.wwh svg text{font-size:12px;fill:#646970}.wwh svg text[fill]{fill:#a3321c}.wwh .day td:first-child{white-space:nowrap;min-width:0}</style><div class="wrap wwh"><h1>Website health</h1>';
	if ( $h['err'] || empty( $h['full'] ) ) echo '<div class="notice notice-warning inline"><p><b>Google is not connected, so visitor numbers do not update.</b> ' . esc_html( $h['err'] ) . ' Orders and sales still update. Fix: open <a href="' . esc_url( admin_url( 'admin.php?page=googlesitekit-dashboard' ) ) . '">Site Kit</a>, sign in with the Google account of the shop and allow everything it asks. Then come back and press “Get the numbers now”.</p></div>';
	echo '<p>Updated ' . ( $h['at'] ? esc_html( human_time_diff( $h['at'] ) ) . ' ago' : 'never' ) . ', by itself every 6 hours. ' . $btn( 'now', 'Get the numbers now', 'button-primary' ) . $btn( 'csv', 'Download for Excel' ) . '</p>'; // phpcs:ignore
	$sig = $live ? 'Today is the first day, so “new design” shows today until now. It is not a full day yet.' : ( $na < 7 ? "Too early to judge: $na of 7 full days with the new design." : 'The last 7 full days against the 4 weeks before the new design.' );
	$cmp = function ( $k ) use ( $L, $A, $B, $live ) {
		$x = $L[ $k ]; [ $o, $no ] = ww_h_val( $B, $x[2] ); [ $n ] = ww_h_val( $A, $x[2] ); $skip = $live && array( $k ) === $x[2]['k'];
		$c = null !== $o && $o > 0 && null !== $n && ! $skip ? 100 * ( $n / $o - 1 ) : null; $cl = null === $c || ! $x[4] || abs( $c ) < 5 ? 'eq' : ( $c * $x[4] > 0 ? 'up' : 'dn' );
		return array( $o, $n, null === $c ? ( $skip && null !== $n ? '<small>day not over</small>' : '–' ) : '<span class="p ' . $cl . '">' . ( $c > 0 ? '+' : '' ) . esc_html( number_format_i18n( $c ) ) . '%</span>', $no );
	};
	$ks = '<div class="ks">'; foreach ( array( 'u', 'ac', 'cv', 'o', 'r', 'ct' ) as $k ) { [ $o, $n, $c ] = $cmp( $k ); $ks .= '<div>' . esc_html( $L[ $k ][0] ) . '<b>' . esc_html( ww_h_fmt( $n, $L[ $k ][3] ) ) . '</b>' . $c . ' <small>before: ' . esc_html( ww_h_fmt( $o, $L[ $k ][3] ) ) . '</small></div>'; } $ks .= '</div>';
	echo '<h2>Before and after</h2><p><b>' . esc_html( $sig ) . '</b> Old design: ' . esc_html( wp_date( 'j M', strtotime( "$b0 12:00" ) ) . ' to ' . wp_date( 'j M', strtotime( ww_h_day( -1, WW_H_LAUNCH ) . ' 12:00' ) ) ) . '. New design since ' . esc_html( wp_date( 'j M Y', strtotime( WW_H_LAUNCH . ' 12:00' ) ) ) . '.</p>' . $ks . '<div class="sc"><table><thead><tr><th>Number</th><th>Old design</th><th>New design</th><th>Change</th><th>Healthy level</th></tr></thead><tbody>'; $g = '';
	foreach ( $L as $k => $x ) {
		if ( $g !== $x[1] ) { $g = $x[1]; echo '<tr class="g"><td colspan="5">' . esc_html( $g ) . '</td></tr>'; }
		[ $o, $n, $c, $no ] = $cmp( $k );
		$hl = $x[5] ? esc_html( $x[5][1] ) . ( null !== $n ? '<small>' . ( $n >= $x[5][0] ? 'Reached' : 'Not yet' ) . '</small>' : '' ) : '<small>Better than before</small>'; if ( ! $x[4] ) $hl = '<small>Only to know</small>';
		printf( '<tr><td>%s<small>%s</small></td><td>%s%s</td><td><b>%s</b></td><td>%s</td><td>%s</td></tr>', esc_html( $x[0] ), esc_html( $x[6] ), esc_html( ww_h_fmt( $o, $x[3] ) ), $no && $no < WW_H_BASE ? '<small>' . (int) $no . ' days</small>' : '', esc_html( ww_h_fmt( $n, $x[3] ) ), $c, $hl ); // phpcs:ignore
	}
	$vb = array(); $va = array(); foreach ( $h['v'] as $k => $r ) if ( $k < WW_H_LAUNCH ) $vb = $r + $vb; else $va = $r + $va;
	echo '<tr class="g"><td colspan="5">Speed on phones, homepage</td></tr>';
	foreach ( array( 'sc' => array( 'Google speed score', 'Google’s own test, out of 100. It moves by several points from day to day.', fn( $v ) => round( $v ), 1, 90, '90 or more' ), 'lcp' => array( 'Main photo shows after', 'Real visitors, last 28 days, so the new design shows slowly here.', fn( $v ) => number_format_i18n( $v / 1000, 1 ) . ' sec', -1, 2500, '2.5 sec or less' ), 'inp' => array( 'Answer to a tap', 'Real visitors.', fn( $v ) => round( $v ) . ' ms', -1, 200, '200 ms or less' ), 'cls' => array( 'Page jumps while loading', 'Real visitors.', fn( $v ) => number_format_i18n( $v, 2 ), -1, .1, '0.1 or less' ) ) as $k => $x ) {
		$o = $vb[ $k ] ?? null; $n = $va[ $k ] ?? null; $c = $o && null !== $n ? 100 * ( $n / $o - 1 ) : null;
		printf( '<tr><td>%s<small>%s</small></td><td>%s</td><td><b>%s</b></td><td>%s</td><td>%s%s</td></tr>', esc_html( $x[0] ), esc_html( $x[1] ), null === $o ? '–' : esc_html( $x[2]( $o ) ), null === $n ? '–' : esc_html( $x[2]( $n ) ), null === $c ? '–' : '<span class="p ' . ( abs( $c ) < 5 ? 'eq' : ( $c * $x[3] > 0 ? 'up' : 'dn' ) ) . '">' . ( $c > 0 ? '+' : '' ) . esc_html( number_format_i18n( $c ) ) . '%</span>', esc_html( $x[5] ), null === $n ? '' : '<small>' . ( ( $x[3] > 0 ? $n >= $x[4] : $n <= $x[4] ) ? 'Reached' : 'Not yet' ) . '</small>' ); // phpcs:ignore
	}
	echo '</tbody></table></div><p class="description">Levels: Littledata (average store 1.3%, best fifth 2.8%, 3.5 pages a visit) as given by Shopify, November 2026. Added to bag 5.4% for fashion: ClickPost, October 2026. 70% leave the bag: Baymard Institute. Speed: Google Core Web Vitals. No good public numbers for handwoven menswear in India exist, so your own “before” is the fairest test.<br>Orders come from WooCommerce, visitors from Google Analytics. Visitors who refuse cookies are not counted.</p>';
	$rows = $in( ww_h_day( -34 ), $td ); $q = fn( $a, $b, $m = 100 ) => fn( $r ) => isset( $r[ $a ], $r[ $b ] ) && $r[ $b ] ? $m * $r[ $a ] / $r[ $b ] : null;
	echo '<h2>Every day</h2><div class="cs">' . ww_h_chart( $rows, fn( $r ) => $r['u'] ?? null, 'n', 'Visitors' ) . ww_h_chart( $rows, $q( 'ac', 'u' ), '%', 'Added to bag' ) . ww_h_chart( $rows, $q( 'o', 's' ), '%2', 'Visits that end in an order' ) . ww_h_chart( $rows, fn( $r ) => $r['r'] ?? null, 'rs', 'Sales' ) . '</div>'; // phpcs:ignore
	echo '<p></p><div class="sc"><table class="day"><thead><tr><th>Day</th><th>Visitors</th><th>Visits</th><th>Pages a visit</th><th>Interested</th><th>Saw a product</th><th>Added to bag</th><th>Orders</th><th>Visits to order</th><th>Sales</th><th>Average order</th><th>Google clicks</th><th>Google CTR</th></tr></thead><tbody>';
	$cell = fn( $v, $u ) => '<td>' . esc_html( ww_h_fmt( $v, $u ) ) . '</td>';
	foreach ( array_reverse( $rows, true ) as $k => $r ) echo '<tr><td>' . esc_html( wp_date( 'D j M', strtotime( "$k 12:00" ) ) ) . ( $td === $k ? ' <small>until now</small>' : ( WW_H_LAUNCH === $k ? ' <small>new design</small>' : '' ) ) . '</td>' . $cell( $r['u'] ?? null, 'n' ) . $cell( $r['s'] ?? null, 'n' ) . $cell( $q( 'pv', 's', 1 )( $r ), 'd' ) . $cell( $q( 'es', 's' )( $r ), '%' ) . $cell( $q( 'iv', 'u' )( $r ), '%' ) . $cell( $q( 'ac', 'u' )( $r ), '%' ) . $cell( $r['o'] ?? null, 'n' ) . $cell( $q( 'o', 's' )( $r ), '%2' ) . $cell( $r['r'] ?? null, 'rs' ) . $cell( $q( 'r', 'o', 1 )( $r ), 'rs' ) . $cell( $r['gc'] ?? null, 'n' ) . $cell( $q( 'gc', 'gi' )( $r ), '%2' ) . '</tr>'; // phpcs:ignore
	echo '</tbody></table></div><p class="description">Google search numbers arrive 2 to 3 days late.</p>';
	if ( ! empty( $h['p']['b'] ) ) {
		$pa = $h['p']['a'] ?? array(); $pb = $h['p']['b'];
		echo '<h2>Most opened pages</h2><div class="sc"><table><thead><tr><th>Page</th><th>Old design, a day</th><th>New design, a day</th></tr></thead><tbody>'; foreach ( array_slice( ( $pa ?: $pb ), 0, 20, true ) as $k => $v ) echo '<tr><td><a href="' . esc_url( home_url( $k ) ) . '">' . esc_html( rawurldecode( $k ) ) . '</a></td><td>' . esc_html( number_format_i18n( $pb[ $k ] ?? 0, 1 ) ) . '</td><td>' . ( $pa ? esc_html( number_format_i18n( $v, 1 ) ) : '–' ) . '</td></tr>'; echo '</tbody></table></div>';
		$ca = $h['c']['a'] ?? array(); $cb = $h['c']['b'] ?? array(); echo '<h2>Where visits come from</h2><div class="sc"><table><thead><tr><th>Source</th><th>Old design, visits a day</th><th>Interested</th><th>New design, visits a day</th><th>Interested</th></tr></thead><tbody>'; foreach ( $cb + $ca as $k => $v ) { $o = $cb[ $k ] ?? null; $n = $ca[ $k ] ?? null; echo '<tr><td>' . esc_html( $k ) . '</td><td>' . ( $o ? esc_html( $o[0] ) : '–' ) . '</td><td>' . ( $o ? esc_html( $o[1] ) . '%' : '–' ) . '</td><td>' . ( $n ? esc_html( $n[0] ) : '–' ) . '</td><td>' . ( $n ? esc_html( $n[1] ) . '%' : '–' ) . '</td></tr>'; } echo '</tbody></table></div>'; // phpcs:ignore
	}
	echo '</div>';
}
