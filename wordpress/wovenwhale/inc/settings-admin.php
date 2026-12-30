<?php
/** wp-admin > Woven Whale: one screen for each part of the website. */
defined( 'ABSPATH' ) || exit;
const WW_CAP = 'manage_woocommerce';

add_action( 'admin_menu', function () {
	add_menu_page( 'Woven Whale', 'Woven Whale', WW_CAP, 'ww', 'ww_start', 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M2 4h16v2H2zm0 5h16v2H2zm0 5h16v2H2zM5 2h2v16H5zm4 0h2v16H9zm4 0h2v16h-2z"/></svg>' ), 3 );
	add_submenu_page( 'ww', 'Start here', 'Start here', WW_CAP, 'ww', 'ww_start' );
	foreach ( ww_schema() as $k => $t ) add_submenu_page( 'ww', $t[0], $t[0], WW_CAP, "ww-$k", fn() => ww_screen( $k ) );
	add_submenu_page( 'ww', 'Email list', 'Email list', WW_CAP, 'ww-news', 'ww_news_screen' );
	add_submenu_page( 'ww', 'Copy to another website', 'Copy to another website', 'manage_options', 'ww-move', 'ww_move_screen' );
}, 9 );
/* A shortcut in the black bar at the top. */
add_action( 'admin_bar_menu', function ( $b ) { if ( current_user_can( WW_CAP ) && ! is_admin() ) $b->add_node( array( 'id' => 'ww', 'title' => 'Edit this website', 'href' => admin_url( 'admin.php?page=' . ( is_front_page() ? 'ww-home' : ( is_product() ? 'ww-product' : 'ww' ) ) ) ) ); }, 80 );

function ww_start() {
	$a = fn( $l, $u ) => '<a href="' . esc_url( admin_url( $u ) ) . '">' . esc_html( $l ) . '</a>';
	$pg = fn( $s, $l ) => ( $p = get_page_by_path( $s ) ) ? $a( $l, "post.php?post={$p->ID}&action=edit" ) : esc_html( $l );
	$r = array(
		'How the website looks' => array( 'Banners, homepage sections and photos' => $a( 'Homepage', 'admin.php?page=ww-home' ), 'The moving bar at the top, festival dates' => $a( 'Top bar', 'admin.php?page=ww-bar' ), 'Logo, menus, search' => $a( 'Header and menu', 'admin.php?page=ww-header' ), 'Links at the bottom' => $a( 'Footer', 'admin.php?page=ww-footer' ), 'Colours and fonts' => $a( 'Colours and fonts', 'admin.php?page=ww-look' ), 'Button names, labels and messages' => $a( 'Small words', 'admin.php?page=ww-words' ) ),
		'Products' => array( 'Name, price, photos, sizes, stock' => $a( 'Products', 'edit.php?post_type=product' ), 'Fabric, care, size chart, craft story of one product' => 'Open the product, box “Woven Whale details”', 'Words and boxes that are the same on every product page' => $a( 'Product page', 'admin.php?page=ww-product' ), 'Crafts, colours, price groups in the filter' => $a( 'Shop and categories', 'admin.php?page=ww-shop' ), 'Reviews' => $a( 'Reviews', 'edit.php?post_type=product&page=product-reviews' ) ),
		'Money and orders' => array( 'Online discount, cash on delivery fee, exchange days, reasons' => $a( 'Money, delivery and orders', 'admin.php?page=ww-rules' ), 'Free delivery and delivery charge' => $a( 'Shipping', 'admin.php?page=wc-settings&tab=shipping' ), 'Coupons' => $a( 'Coupons', 'edit.php?post_type=shop_coupon' ), 'Orders' => $a( 'Orders', 'admin.php?page=wc-orders' ), 'Exchange, return and refund requests' => $a( 'Customer requests', 'admin.php?page=ww-requests' ), 'Razorpay and cash on delivery on or off' => $a( 'Payments', 'admin.php?page=wc-settings&tab=checkout' ), 'Emails customers get' => $a( 'Emails', 'admin.php?page=wc-settings&tab=email' ) ),
		'Pages' => array( 'Story' => $pg( 'our-story', 'Our story' ) . ', ' . $pg( 'about-us', 'About us' ), 'Craft pages' => implode( ', ', array_map( fn( $c ) => $pg( trim( $c['story'], '/' ), $c['label'] ), array_filter( ww_v( 'shop', 'cats', 'rows' ), fn( $c ) => $c['story'] ) ) ), 'Help' => $pg( 'questions', 'Questions and answers' ) . ', ' . $pg( 'contact-us', 'Contact us' ), 'Policies' => $pg( 'shipping-policy', 'Shipping' ) . ', ' . $pg( 'return-exchange-policy', 'Exchange' ) . ', ' . $pg( 'privacy-policy', 'Privacy' ) . ', ' . $pg( 'terms-and-conditions', 'Terms' ), 'A new page' => $a( 'Add a page', 'post-new.php?post_type=page' ), 'Phone, WhatsApp, email, address' => $a( 'Contact details', 'admin.php?page=ww-contact' ) ),
		'Google and people' => array( 'Visitors, orders and speed, before and after' => $a( 'Website health', 'admin.php?page=ww-health' ), 'Picture and words when a link is shared' => $a( 'Link previews', 'admin.php?page=ww-share' ), 'Google title and description' => 'Open the page or product, box “Yoast SEO”', 'Messages from the contact form' => $a( 'Enquiries', 'admin.php?page=ww-enq' ), 'Emails from the footer sign-up' => $a( 'Email list', 'admin.php?page=ww-news' ), 'Customers and team logins' => $a( 'Users', 'users.php' ) ),
	);
	echo '<div class="wrap"><h1>Woven Whale: where to change what</h1><p style="font-size:14px">Everything on the website can be changed from these places. No code is needed.</p><div class="wwg">';
	foreach ( $r as $h => $x ) { echo '<div class="card"><h2>' . esc_html( $h ) . '</h2><table>'; foreach ( $x as $l => $v ) echo '<tr><td>' . esc_html( $l ) . '</td><td>' . wp_kses_post( $v ) . '</td></tr>'; echo '</table></div>'; }
	ww_old_card(); ww_sizes_card(); ww_light_card(); ww_warm_card();
	echo '</div></div><style>.wwg{display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:16px;max-width:1300px}.wwg .card{max-width:none;margin:0}.wwg td{padding:7px 12px 7px 0;vertical-align:top;border-top:1px solid #eee;width:50%}.wwg table{width:100%;border-collapse:collapse}</style>';
}

/* ---------- saving ---------- */
function ww_clean( $f, $v ) {
	switch ( $f['t'] ) {
		case 'rows':
			$o = array(); foreach ( array_slice( array_values( (array) $v ), 0, $f['max'] ?? 60 ) as $r ) { $x = array(); foreach ( $f['f'] as $k => $g ) $x[ $k ] = ww_clean( $g, $r[ $k ] ?? '' ); if ( array_key_exists( 'key', $x ) && '' === $x['key'] ) $x['key'] = str_replace( '-', '_', sanitize_title( $x['label'] ) ); if ( ! empty( $f['fix'] ) || array_filter( array_diff_key( $x, array_filter( $f['f'], fn( $g ) => in_array( $g['t'], array( 'color', 'select', 'bool', 'icon', 'key' ), true ) ) ), 'strlen' ) ) $o[] = $x; } return $o;
		case 'bool': return $v ? '1' : '';
		case 'num': $n = (float) preg_replace( '/[^\d.]/', '', (string) $v ); return min( $f['max'] ?? 9999, max( $f['min'] ?? 0, $n ) ) + 0;
		case 'color': return strtolower( sanitize_hex_color( $v ) ?: $f['d'] );
		case 'select': return isset( $f['o'][ $v ] ) ? $v : $f['d'];
		case 'icon': return isset( WW_ICONS[ $v ] ) ? $v : 'tick';
		case 'cols': return implode( ',', array_intersect( array_keys( ww_colours() ), is_array( $v ) ? $v : explode( ',', (string) $v ) ) );
		case 'products': return implode( ',', array_filter( array_map( 'absint', is_array( $v ) ? $v : explode( ',', (string) $v ) ) ) );
		case 'product': return preg_match( '/^[a-z0-9-]*$/', (string) $v ) ? (string) $v : '';
		case 'img': case 'video': return preg_match( '/^(a:[\w-]+|\d+)$/', (string) $v ) ? (string) $v : '';
		case 'date': return preg_match( '/^\d{4}-\d\d-\d\d$/', (string) $v ) ? $v : '';
		case 'key': return sanitize_key( $v );
		case 'link': $v = trim( sanitize_text_field( $v ) ); if ( preg_match( '#^(mailto:|tel:|\#|https://wa\.me/\{wa\})#', $v ) ) return $v; $v = str_replace( array( untrailingslashit( home_url() ), 'https://wovenwhale.com' ), '', $v ); return '' === $v || preg_match( '#^https?://#', $v ) ? esc_url_raw( $v ) : '/' . ltrim( $v, '/' );
		case 'area': return trim( str_replace( "\r", '', sanitize_textarea_field( $v ) ) );
	}
	return trim( sanitize_text_field( $v ) );
}
/** Keeps only what is different from the present text of the theme. $base is the screen as it was opened: what was not touched there stays as it is saved now, so an old open screen cannot undo newer changes. */
function ww_store( $tab, $in, $base = null ) {
	$o = (array) get_option( 'ww_set', array() ); $was = $o[ $tab ] ?? array(); $o[ $tab ] = array(); list( $word, $woff ) = 'home' === $tab ? ww_home_order() : array( array(), array() );
	foreach ( ww_schema()[ $tab ][2] as $s => $x ) foreach ( $x[2] as $k => $f ) { $v = ww_clean( $f, $in[ $s ][ $k ] ?? '' ); if ( null !== $base && wp_json_encode( $v ) === wp_json_encode( ww_clean( $f, $base[ $s ][ $k ] ?? '' ) ) ) { if ( isset( $was[ $s ] ) && array_key_exists( $k, $was[ $s ] ) ) $o[ $tab ][ $s ][ $k ] = $was[ $s ][ $k ]; continue; } if ( 'words' === $tab && '' === $v ) continue; if ( wp_json_encode( $v ) !== wp_json_encode( ww_clean( $f, $f['d'] ) ) ) $o[ $tab ][ $s ][ $k ] = $v; } // phpcs:ignore
	if ( 'home' === $tab ) { $all = array_keys( ww_schema()['home'][2] ); $ord = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['_order'] ?? array() ) ), $all ) ); $o['home']['_order'] = null !== $base && array_values( (array) ( $base['_order'] ?? array() ) ) === array_values( (array) ( $in['_order'] ?? array() ) ) ? $word : array_merge( $ord, array_diff( $all, $ord ) ); $o['home']['_off'] = array_values( array_filter( $all, function ( $s ) use ( $in, $base, $woff ) { $n = ! empty( $in['_on'][ $s ] ); return null !== $base && ! empty( $base['_on'][ $s ] ) === $n ? in_array( $s, $woff, true ) : ! $n; } ) ); }
	update_option( 'ww_set', array_filter( $o ) ); ww_fresh(); return $o;
}
function ww_fresh() { $GLOBALS['ww_set_new'] = 1; ww_s( 'contact', 'c' ); WC_Cache_Helper::get_transient_version( 'product', true ); do_action( 'litespeed_purge_all' ); }
function ww_home_order() { $o = (array) get_option( 'ww_set', array() ); $all = array_keys( ww_schema()['home'][2] ); $r = array_values( array_intersect( $o['home']['_order'] ?? array(), $all ) ); return array( array_merge( $r, array_diff( $all, $r ) ), $o['home']['_off'] ?? array( 'touch', 'quote', 'own1', 'own2' ) ); }
/** A craft with no page gets one. */
function ww_craft_pages() {
	$o = (array) get_option( 'ww_set', array() ); $made = array(); if ( empty( $o['shop']['cats']['rows'] ) ) return $made;
	foreach ( $o['shop']['cats']['rows'] as $i => $r ) if ( '' === $r['url'] && $r['label'] ) { $slug = sanitize_title( $r['label'] ); $p = get_page_by_path( $slug ); $id = $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $r['label'], 'post_name' => $slug ) ); if ( $id && ! is_wp_error( $id ) ) { $o['shop']['cats']['rows'][ $i ]['url'] = '/' . trim( get_page_uri( $id ), '/' ) . '/'; $made[] = $r['label']; } }
	if ( $made ) { update_option( 'ww_set', $o ); ww_fresh(); } return $made;
}

/* ---------- drawing ---------- */
function ww_field( $n, $f, $v, $id ) {
	$h = ! empty( $f['h'] ) ? '<p class="description">' . esc_html( $f['h'] ) . '</p>' : ''; $N = esc_attr( $n ); $I = esc_attr( $id ); $V = is_array( $v ) ? '' : esc_attr( $v );
	switch ( $f['t'] ) {
		case 'area': $i = "<textarea id=\"$I\" name=\"$N\" rows=\"" . max( 2, min( 8, substr_count( (string) $v, "\n" ) + 2 ) ) . '">' . esc_textarea( $v ) . '</textarea>'; break;
		case 'num': $i = "<input type=\"number\" id=\"$I\" name=\"$N\" value=\"$V\" min=\"" . (int) ( $f['min'] ?? 0 ) . '" max="' . (int) ( $f['max'] ?? 9999 ) . '" class="s">'; break;
		case 'bool': return "<div class=\"f fb\"><input type=\"hidden\" name=\"$N\" value=\"\"><label><input type=\"checkbox\" id=\"$I\" name=\"$N\" value=\"1\"" . checked( (bool) $v, true, false ) . '> ' . esc_html( $f['l'] ) . "</label>$h</div>";
		case 'color': $i = "<input type=\"color\" id=\"$I\" name=\"$N\" value=\"" . esc_attr( strtolower( $v ?: ( $f['d'] ?: '#ffffff' ) ) ) . '">'; break;
		case 'date': $i = "<input type=\"date\" id=\"$I\" name=\"$N\" value=\"$V\" class=\"s\">"; break;
		case 'key': return "<input type=\"hidden\" name=\"$N\" value=\"$V\">";
		case 'link': $i = "<input type=\"text\" id=\"$I\" name=\"$N\" value=\"$V\" list=\"ww-links\" placeholder=\"Choose a page or paste a link\">"; break;
		case 'select': case 'icon': $o = 'icon' === $f['t'] ? array_map( fn( $x ) => $x[0], WW_ICONS ) : $f['o']; $i = "<select id=\"$I\" name=\"$N\">"; foreach ( $o as $k => $l ) $i .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $k, (string) $v, false ) . '>' . esc_html( $l ) . '</option>'; $i .= '</select>'; break;
		case 'cols': $i = '<span class="ck">'; foreach ( ww_colours() as $k => $c ) $i .= "<label><input type=\"checkbox\" name=\"{$N}[]\" value=\"" . esc_attr( $k ) . '"' . checked( in_array( $k, explode( ',', (string) $v ), true ), true, false ) . '> ' . esc_html( $c[0] ) . '</label>'; $i .= '</span>'; break;
		case 'product': $i = "<select id=\"$I\" name=\"$N\"><option value=\"\">None</option>"; foreach ( ww_all_products() as $p ) $i .= '<option value="' . esc_attr( $p[1] ) . '"' . selected( (string) $v === $p[1] || (string) $v === (string) $p[0], true, false ) . '>' . esc_html( $p[2] ) . '</option>'; $i .= '</select>'; break;
		case 'products': $w = array_map( 'intval', explode( ',', (string) $v ) ); $i = "<select id=\"$I\" name=\"{$N}[]\" multiple size=\"6\">"; $by = array_column( ww_all_products(), null, 0 ); foreach ( $w as $x ) if ( isset( $by[ $x ] ) ) { $i .= "<option value=\"$x\" selected>" . esc_html( $by[ $x ][2] ) . '</option>'; unset( $by[ $x ] ); } foreach ( $by as $p ) $i .= '<option value="' . (int) $p[0] . '">' . esc_html( $p[2] ) . '</option>'; $i .= '</select><p class="description">Hold Ctrl (Cmd on a Mac) to choose more than one.' . ( empty( $f['h'] ) ? ' Used only with “Products I choose below”.' : '' ) . '</p>'; break;
		case 'img': case 'video': $u = 'img' === $f['t'] ? ( ww_im( $v, 'thumbnail' )[0] ?? '' ) : ( $v ? basename( (string) wp_get_attachment_url( (int) $v ) ) : '' );
			$i = "<span class=\"im\" data-t=\"{$f['t']}\"><input type=\"hidden\" id=\"$I\" name=\"$N\" value=\"$V\">" . ( 'img' === $f['t'] ? '<img src="' . esc_url( $u ) . '" alt=""' . ( $u ? '' : ' hidden' ) . '>' : '<em>' . esc_html( $u ) . '</em>' ) . '<button type="button" class="button pk">' . ( 'img' === $f['t'] ? 'Choose photo' : 'Choose film' ) . '</button> <button type="button" class="button-link rmv"' . ( $v ? '' : ' hidden' ) . '>Remove</button></span>'; break;
		case 'rows':
			$row = function ( $r, $k ) use ( $n, $id, $f ) { $t = $r['label'] ?? $r['a'] ?? $r['text'] ?? ''; if ( isset( $r['occ'] ) ) $t = WW_SCENES[ $r['occ'] ] . ( $r['a'] ? ', ' . $r['a'] : '' ); if ( isset( $r['k'], $r['c'] ) ) $t = trim( "{$r['a']} {$r['b']} {$r['c']}" ); $h = esc_html( $t ?: 'New ' . $f['one'] ); if ( 'page' === $f['one'] && isset( $r['url'], $r['title'], $r['img'] ) && '' !== $r['url'] ) { $u = trim( (string) wp_parse_url( $r['url'], PHP_URL_PATH ), '/' ); $m = $r['img'] ? ww_im( $r['img'], 'medium' ) : null; $h = ( $m ? '<img src="' . esc_url( $m[0] ) . '" alt="" loading="lazy">' : '' ) . '<b>' . esc_html( array( '' => 'Homepage', 'men' => 'Shop all', 'questions' => 'Questions and answers', 'return-exchange-policy' => 'Exchange and returns', 'zari-shirts-kurtas' => 'Zari shirts and kurtas' )[ $u ] ?? ucfirst( str_replace( '-', ' ', basename( $u ) ) ) ) . '</b><small>' . esc_html( ( '' === $u ? 'wovenwhale.com' : "/$u/" ) . '  ·  ' . $r['title'] ) . '</small>'; } $x = '<details class="r"><summary><span' . ( str_starts_with( $h, '<' ) ? ' class="pg"' : '' ) . '>' . $h . '</span>' . ( empty( $f['fix'] ) ? '<i><button type="button" class="button up" aria-label="Move up">↑</button><button type="button" class="button dn" aria-label="Move down">↓</button><button type="button" class="button rm" aria-label="Delete">✕</button></i>' : '' ) . '</summary><div>'; foreach ( $f['f'] as $q => $g ) $x .= ww_field( "{$n}[$k][$q]", $g, $r[ $q ] ?? $g['d'], "$id-$k-$q" ); return $x . '</div></details>'; };
			$i = '<div class="rs" data-max="' . (int) ( $f['max'] ?? 60 ) . '" data-one="' . esc_attr( $f['one'] ) . '"><div class="rl">'; foreach ( (array) $v as $k => $r ) $i .= $row( $r, $k );
			return '<div class="f fr"><b>' . esc_html( $f['l'] ) . "</b>$h$i</div>" . ( empty( $f['fix'] ) ? '<template>' . $row( array_map( fn( $g ) => $g['d'], $f['f'] ), '__k__' ) . '</template><button type="button" class="button ad">Add a ' . esc_html( $f['one'] ) . '</button>' : '' ) . '</div></div>';
		default: $i = "<input type=\"text\" id=\"$I\" name=\"$N\" value=\"$V\">";
	}
	return '<div class="f"><label for="' . $I . '">' . esc_html( $f['l'] ) . "</label><div>$i$h</div></div>";
}
function ww_all_products() { static $r = null; if ( null === $r ) { $r = array(); foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) $r[] = array( $p->ID, $p->post_name, html_entity_decode( $p->post_title ) ); } return $r; }

function ww_screen( $tab ) {
	list( $title, $help, $secs ) = ww_schema()[ $tab ]; $home = 'home' === $tab;
	if ( isset( $_POST['ww_do'] ) && check_admin_referer( "ww_$tab" ) && current_user_can( WW_CAP ) ) {
		if ( 'reset' === $_POST['ww_do'] ) { $o = (array) get_option( 'ww_set', array() ); unset( $o[ $tab ] ); update_option( 'ww_set', $o ); ww_fresh(); echo '<div class="notice notice-success"><p>This screen is back to the original texts and photos.</p></div>'; }
		else { $in = json_decode( wp_unslash( $_POST['ww_json'] ?? '' ), true ); // phpcs:ignore
			$bs = json_decode( wp_unslash( $_POST['ww_base'] ?? '' ), true ); // phpcs:ignore
			if ( ! is_array( $in ) || ! is_array( $bs ) ) echo '<div class="notice notice-error"><p>Nothing was saved, because this screen was opened before the last update. It is fresh now: please make your change again.</p></div>';
			else { ww_store( $tab, $in, $bs ); $m = 'shop' === $tab ? ww_craft_pages() : array(); echo '<div class="notice notice-success"><p>Saved. <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">See the website</a>' . ( $m ? '. New page made for: ' . esc_html( implode( ', ', $m ) ) : '' ) . '</p></div>'; } }
	}
	wp_enqueue_media(); $ord = array_keys( $secs ); $off = array(); if ( $home ) list( $ord, $off ) = ww_home_order();
	echo '<div class="wrap wws"><h1>' . esc_html( $title ) . '</h1>' . ( $help ? '<p>' . esc_html( $help ) . '</p>' : '' ) . ( 'words' === $tab ? '' : '<p class="description">Put stars around words for italic: *word*. These fill in by themselves: {free} free delivery from, {cod} COD fee, {online} online discount, {days} exchange days, {pack} time to send, {refund} refund time, {phone}, {email}, {address}, {hours}, {year}.</p>' ) . '<form method="post" id="wwf">';
	wp_nonce_field( "ww_$tab" ); echo '<input type="hidden" name="ww_json"><input type="hidden" name="ww_base"><input type="hidden" name="ww_do" value="save">';
	foreach ( $ord as $s ) { $x = $secs[ $s ]; $v = ww_s( $tab, $s );
		echo '<details class="sec"' . ( 1 === count( $secs ) ? ' open' : '' ) . ' id="s-' . esc_attr( $s ) . '"><summary><b>' . esc_html( $x[0] ) . '</b>' . ( $home ? '<i><label><input type="checkbox" data-n="_on[' . esc_attr( $s ) . ']" name="_on[' . esc_attr( $s ) . ']" value="1"' . checked( ! in_array( $s, $off, true ), true, false ) . '> Show</label><input type="hidden" name="_order[]" value="' . esc_attr( $s ) . '"><button type="button" class="button up" aria-label="Move up">↑</button><button type="button" class="button dn" aria-label="Move down">↓</button></i>' : '' ) . '</summary><div>' . ( $x[1] ? '<p class="description">' . esc_html( $x[1] ) . '</p>' : '' );
		foreach ( $x[2] as $k => $f ) echo ww_field( "{$s}[$k]", $f, $v[ $k ], "$s-$k" ); echo '</div></details>'; } // phpcs:ignore
	echo '<p class="sv"><button class="button button-primary button-hero">Save</button> <button type="button" class="button-link rst">Go back to the original texts and photos of this screen</button></p></form><datalist id="ww-links">';
	foreach ( ww_cats() as $c ) if ( $c[2] ) echo '<option value="' . esc_attr( $c[2] ) . '">' . esc_html( $c[0] ) . '</option>'; foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $p ) echo '<option value="' . esc_attr( '/' . trim( get_page_uri( $p ), '/' ) . '/' ) . '">' . esc_html( $p->post_title ) . '</option>'; foreach ( ww_all_products() as $p ) echo '<option value="' . esc_attr( str_replace( home_url(), '', get_permalink( $p[0] ) ) ) . '">' . esc_html( $p[2] ) . '</option>'; ?>
</datalist></div>
<style>.wws{max-width:980px}.wws>p{font-size:14px}.sec,.r{background:#fff;border:1px solid #c3c4c7;border-radius:6px;margin:0 0 10px}.wws summary{display:flex;align-items:center;gap:10px;padding:12px 14px;cursor:pointer;font-size:14px;list-style:none;min-height:30px}.wws summary:before{content:"›";font-size:20px;line-height:1;transition:rotate .15s;width:10px}.wws details[open]>summary:before{rotate:90deg}.wws summary i{margin-left:auto;font-style:normal;display:flex;gap:4px;align-items:center}.wws summary i label{margin-right:10px}.wws summary span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.wws summary .pg{display:grid;grid-template-columns:auto minmax(0,1fr);column-gap:14px;align-items:center}.pg img{grid-row:1/3;width:96px;height:50px;object-fit:cover;border-radius:4px}.pg b{font-size:15px;align-self:end}.pg small{color:#646970;font-size:12.5px;align-self:start;overflow:hidden;text-overflow:ellipsis}.sec>div{padding:4px 16px 16px}.r>div{padding:0 14px 12px}.r{background:#f9f9f9}.f{display:grid;grid-template-columns:200px minmax(0,1fr);gap:6px 16px;padding:9px 0;align-items:start}.f>label,.fr>b{font-weight:600;padding-top:6px}.fb,.fr{display:block}.fr>b{display:block;margin-bottom:8px}.f input[type=text],.f textarea,.f select{width:100%;max-width:none}.f .s{width:160px}.f input[type=color]{width:60px;height:34px;padding:2px}.im{display:flex;align-items:center;gap:10px}.im img{width:70px;height:84px;object-fit:contain;background:#eee;border-radius:4px}.im img[hidden]{display:none}.ck label{display:inline-block;margin:5px 14px 5px 0}.sv{position:sticky;bottom:0;background:#f0f0f1;padding:12px 0;z-index:5}.rst{margin-left:14px}@media(max-width:782px){.f{grid-template-columns:1fr}}</style>
<script>(()=>{const F=document.getElementById('wwf');let dirty=false,n=1000;
const T=e=>e.target;F.addEventListener('input',()=>dirty=true);addEventListener('beforeunload',e=>{if(dirty)e.preventDefault()});
F.addEventListener('click',e=>{const b=T(e).closest('button,summary label');if(!b)return;if(b.tagName==='LABEL')return;if(b.type!=='submit')e.preventDefault();const d=b.closest('details');
 if(b.classList.contains('up')&&d.previousElementSibling?.tagName==='DETAILS'){d.previousElementSibling.before(d);dirty=true;b.focus()}
 else if(b.classList.contains('dn')&&d.nextElementSibling?.tagName==='DETAILS'){d.nextElementSibling.after(d);dirty=true;b.focus()}
 else if(b.classList.contains('rm')){if(!b.dataset.s){b.dataset.s=1;b.textContent='Delete?';setTimeout(()=>{delete b.dataset.s;b.textContent='✕'},3000)}else{d.remove();dirty=true}}
 else if(b.classList.contains('ad')){const R=b.closest('.rs'),L=R.querySelector('.rl');if(L.children.length>=+R.dataset.max){alert('You can have '+R.dataset.max+' at most.');return}const t=document.createElement('div');t.innerHTML=R.querySelector('template').innerHTML.replaceAll('__k__',n++);const x=t.firstElementChild;x.open=true;L.append(x);x.querySelector('input[type=text]')?.focus();dirty=true}
 else if(b.classList.contains('pk')){const w=b.closest('.im'),v=w.dataset.t==='video',f=wp.media({multiple:false,library:{type:v?'video':'image'}});f.on('select',()=>{const a=f.state().get('selection').first().toJSON();w.querySelector('input').value=a.id;const g=w.querySelector('img');if(g){g.src=(a.sizes?.thumbnail||a.sizes?.full||a).url;g.hidden=false}else w.querySelector('em').textContent=a.filename;w.querySelector('.rmv').hidden=false;dirty=true});f.open()}
 else if(b.classList.contains('rmv')){const w=b.closest('.im');w.querySelector('input').value='';const g=w.querySelector('img');if(g){g.hidden=true;g.src=''}else w.querySelector('em').textContent='';b.hidden=true;dirty=true}
 else if(b.classList.contains('rst')&&confirm('Go back to the original texts and photos of this screen? Your changes here will be lost.')){dirty=false;F.elements.ww_do.value='reset';F.submit()}});
const ser=()=>{const o={};let k=0;const put=(p,v)=>{let q=o;p.forEach((x,i)=>{if(i===p.length-1){if(x==='')q[k++]=v;else q[x]=v}else q=q[x]??={}})};
 const rank=new Map;F.querySelectorAll('.rl').forEach(L=>[...L.children].forEach((d,i)=>rank.set(d,i)));
 for(const el of F.elements){if(!el.name||el.closest('template')||['ww_json','ww_base','ww_do','_wpnonce','_wp_http_referer'].includes(el.name)||(el.type==='checkbox'&&!el.checked))continue;let p=el.name.replace(/\]/g,'').split('[');const d=el.closest('.r');if(d&&p.length>3)p[2]=String(rank.get(d));if(el.multiple){[...el.selectedOptions].forEach(s=>put(p,s.value));continue}put(p,el.value)}
 return JSON.stringify(o)},base=ser();
F.addEventListener('submit',e=>{e.preventDefault();F.elements.ww_json.value=ser();F.elements.ww_base.value=base;dirty=false;HTMLFormElement.prototype.submit.call(F)});
if(location.hash)document.querySelector(location.hash)?.setAttribute('open','')})()</script>
	<?php
}
function ww_news_screen() { $l = (array) get_option( 'ww_news', array() ); echo '<div class="wrap"><h1>Email list</h1><p>' . count( $l ) . ' people signed up in the footer.</p><textarea class="large-text code" rows="16" readonly onclick="this.select()">email,date' . "\n"; foreach ( $l as $e => $d ) echo esc_textarea( "$e,$d\n" ); echo '</textarea><p>Copy this into Mailchimp when you want to send an email.</p></div>'; }

/* ---------- copy everything typed here to another website, such as staging to live ---------- */
function ww_walk_media( $v, $f, $do ) { if ( 'rows' === $f['t'] ) { foreach ( (array) $v as $i => $r ) foreach ( $f['f'] as $k => $g ) if ( isset( $r[ $k ] ) ) $v[ $i ][ $k ] = ww_walk_media( $r[ $k ], $g, $do ); return $v; } return in_array( $f['t'], array( 'img', 'video' ), true ) && $v && ! str_starts_with( (string) $v, 'a:' ) ? $do( $v ) : $v; }
function ww_each_media( $o, $do ) { foreach ( ww_schema() as $t => $x ) foreach ( $x[2] as $s => $y ) foreach ( $y[2] as $k => $f ) if ( isset( $o[ $t ][ $s ][ $k ] ) ) $o[ $t ][ $s ][ $k ] = ww_walk_media( $o[ $t ][ $s ][ $k ], $f, $do ); return $o; }
/** Fetches a photo of another Woven Whale website into Media, once. */
function ww_fetch( $u ) {
	$h = (string) wp_parse_url( $u, PHP_URL_HOST ); if ( ! preg_match( '/(^|\.)wovenwhale\.com$/', $h ) ) return 0;
	$have = get_posts( array( 'post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_ww_src', 'meta_value' => $u ) ); if ( $have ) return $have[0]; // phpcs:ignore
	if ( $h === wp_parse_url( home_url(), PHP_URL_HOST ) ) return attachment_url_to_postid( $u );
	require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
	$t = download_url( $u, 60 ); if ( is_wp_error( $t ) ) return 0; $id = media_handle_sideload( array( 'name' => basename( wp_parse_url( $u, PHP_URL_PATH ) ), 'tmp_name' => $t ), 0 ); if ( is_wp_error( $id ) ) { wp_delete_file( $t ); return 0; } update_post_meta( $id, '_ww_src', $u ); return $id;
}
function ww_export() {
	$o = (array) get_option( 'ww_set', array() ); $o = ww_each_media( $o, fn( $v ) => (string) wp_get_attachment_url( (int) $v ) );
	$p = array(); foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'post_status' => 'any', 'meta_key' => '_ww_info' ) ) as $x ) $p[ $x->post_name ] = get_post_meta( $x->ID, '_ww_info', true ); // phpcs:ignore
	$g = array(); foreach ( array_unique( array_merge( WW_PAGES, array_map( fn( $c ) => trim( $c['story'], '/' ), ww_v( 'shop', 'cats', 'rows' ) ) ) ) as $s ) if ( $s && ( $x = get_page_by_path( $s ) ) ) $g[ $s ] = array( $x->post_title, $x->post_content );
	return array( 'ww' => 1, 'from' => home_url(), 'version' => WW_VER, 'set' => $o, 'products' => $p, 'pages' => $g, 'order' => (array) get_option( 'ww_order', array() ) );
}
function ww_import( $j ) {
	$miss = 0; $get = function ( $u ) use ( &$miss ) { $id = ww_fetch( $u ); if ( ! $id ) $miss++; return $id ? (string) $id : ''; };
	$o = ww_each_media( (array) ( $j['set'] ?? array() ), $get ); update_option( 'ww_set_before', get_option( 'ww_set', array() ), false ); $clean = array();
	foreach ( ww_schema() as $t => $x ) foreach ( $x[2] as $s => $y ) foreach ( $y[2] as $k => $f ) if ( isset( $o[ $t ][ $s ][ $k ] ) ) { $v = $o[ $t ][ $s ][ $k ]; if ( in_array( $f['t'], array( 'cols', 'products' ), true ) ) $v = explode( ',', $v ); if ( 'rows' === $f['t'] ) foreach ( (array) $v as $i => $r ) foreach ( $f['f'] as $q => $g ) if ( 'cols' === $g['t'] && isset( $r[ $q ] ) ) $v[ $i ][ $q ] = explode( ',', $r[ $q ] ); $clean[ $t ][ $s ][ $k ] = ww_clean( $f, $v ); }
	foreach ( array( '_order', '_off' ) as $k ) if ( isset( $o['home'][ $k ] ) ) $clean['home'][ $k ] = array_map( 'sanitize_key', (array) $o['home'][ $k ] );
	$po = array(); foreach ( (array) ( $j['order'] ?? array() ) as $k => $v ) if ( ! empty( $v['s'] ) ) $po[ sanitize_title( $k ) ] = array( 's' => array_map( 'sanitize_title', (array) $v['s'] ), 'x' => array_map( 'sanitize_title', (array) ( $v['x'] ?? array() ) ), 'new' => in_array( $v['new'] ?? '', array( 'first', 'no' ), true ) ? $v['new'] : 'last' ); if ( isset( $j['order'] ) ) update_option( 'ww_order', $po );
	update_option( 'ww_set', $clean ); $np = 0; $ng = 0;
	foreach ( (array) ( $j['products'] ?? array() ) as $s => $w ) if ( is_array( $w ) && ( $p = get_page_by_path( sanitize_title( $s ), OBJECT, 'product' ) ) ) { update_post_meta( $p->ID, '_ww_info', wp_slash( map_deep( $w, 'sanitize_textarea_field' ) ) ); $np++; }
	$from = untrailingslashit( esc_url_raw( $j['from'] ?? '' ) );
	foreach ( (array) ( $j['pages'] ?? array() ) as $s => $x ) { $c = (string) $x[1]; if ( $from ) { $c = preg_replace_callback( '#' . preg_quote( $from, '#' ) . '/wp-content/uploads/[^"\s\\\\)]+#', function ( $m ) use ( $get ) { $id = $get( $m[0] ); return $id ? wp_get_attachment_url( (int) $id ) : $m[0]; }, $c ); $c = str_replace( $from, untrailingslashit( home_url() ), $c ); }
		$p = get_page_by_path( $s ); $d = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => sanitize_text_field( $x[0] ), 'post_content' => wp_slash( $c ) ); if ( $p ) { if ( ! get_post_meta( $p->ID, '_ww_before', true ) ) update_post_meta( $p->ID, '_ww_before', wp_slash( $p->post_content ) ); wp_update_post( $d + array( 'ID' => $p->ID ) ); update_post_meta( $p->ID, '_wp_page_template', 'default' ); } else wp_insert_post( $d + array( 'post_name' => $s ) ); $ng++; }
	ww_craft_pages(); ww_fresh(); return array( $np, $ng, $miss );
}
function ww_move_screen() {
	echo '<div class="wrap"><h1>Copy to another website</h1><p style="font-size:14px;max-width:720px">Use this on the day you go live. It carries everything typed on the Woven Whale screens, the “Woven Whale details” of each product, and the story, craft, help and policy pages. Photos are fetched by themselves. Orders, stock, prices and customers are never touched.</p>';
	if ( isset( $_POST['ww_in'] ) && check_admin_referer( 'ww_move' ) && current_user_can( 'manage_options' ) ) { $j = json_decode( wp_unslash( $_POST['ww_in'] ), true ); // phpcs:ignore
		if ( empty( $j['ww'] ) ) echo '<div class="notice notice-error"><p>That text is not complete. Copy all of it again. Nothing was changed.</p></div>'; else { @set_time_limit( 300 ); list( $a, $b, $c ) = ww_import( $j ); echo '<div class="notice notice-success"><p>Done: all screens, ' . (int) $a . ' products and ' . (int) $b . ' pages.' . ( $c ? ' ' . (int) $c . ' photos could not be fetched, please choose them again.' : '' ) . '</p></div>'; } } // phpcs:ignore
	echo '<h2>1. On this website: copy this text</h2><textarea class="large-text code" rows="7" readonly onclick="this.select()">' . esc_textarea( wp_json_encode( ww_export(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '</textarea><h2>2. On the other website: open this same screen and paste it here</h2><form method="post" onsubmit="return confirm(\'This replaces the texts and photos of this website with the pasted ones. Continue?\')">'; wp_nonce_field( 'ww_move' ); echo '<textarea class="large-text code" rows="7" name="ww_in" required></textarea>'; submit_button( 'Paste and replace' ); echo '</form></div>';
}
