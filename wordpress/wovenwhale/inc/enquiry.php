<?php
/** Enquiry form [ww_enquiry]: saved under Woven Whale > Enquiries and sent to the shop's email. */
defined( 'ABSPATH' ) || exit;

add_action( 'init', fn() => register_post_type( 'ww_enq', array( 'label' => 'Enquiries', 'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'exclude_from_search' => true, 'can_export' => false, 'supports' => array( 'title', 'editor' ) ) ) );

/** Array( saved, message for the visitor, which box is wrong ). */
function ww_enq_run() {
	$g = fn( $k, $n ) => mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, $n ); // phpcs:ignore
	$one = fn( $t ) => trim( preg_replace( '/\s+/', ' ', $t ) );
	$s = ww_s( 'contact', 'enq' ); $ok = array( true, ww_t( $s['done'] ), '' );
	if ( '' !== $g( 'site', 50 ) ) return $ok; // Only robots fill in the hidden box.
	$name = $one( $g( 'enm', 60 ) ); $to = $one( $g( 'eto', 100 ) ); $no = preg_replace( '/\D/', '', $g( 'eno', 12 ) ); $msg = $g( 'emsg', 2000 );
	$about = $one( $g( 'eab', 80 ) ); if ( ! in_array( $about, ww_lines( $s['topics'] ), true ) ) $about = '';
	if ( mb_strlen( $name ) < 2 ) return array( false, 'Please write your name.', 'enm' );
	$mail = is_email( $to ) ? $to : ''; $ph = $mail ? '' : preg_replace( '/\D/', '', $to );
	if ( ! $mail && ( str_contains( $to, '@' ) || strlen( $ph ) < 10 || strlen( $ph ) > 15 ) ) return array( false, 'Please check the mobile number or email, so we can answer you.', 'eto' );
	if ( mb_strlen( $msg ) < 5 ) return array( false, 'Please write your message.', 'emsg' );
	if ( preg_match_all( '#https?://|\[url#i', $msg ) > 2 ) return array( false, 'Please send at most two links.', 'emsg' );
	$k = 'ww_enq_' . md5( WC_Geolocation::get_ip_address() . wp_salt() ); $c = (int) get_transient( $k ); $d = 'ww_enq_d' . gmdate( 'Ymd' ); $n = (int) get_transient( $d );
	if ( $c >= 5 || $n >= 300 ) return array( false, 'Too many messages right now. Please try later, or ask us on WhatsApp.', '' );
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'ww_enq', 'post_status' => 'private', 'post_title' => $name, 'post_content' => $msg, 'post_author' => 0 ) ), true );
	if ( is_wp_error( $id ) || ! $id ) return array( false, 'That did not work. Please try again, or ask us on WhatsApp.', '' );
	foreach ( array( 'mail' => $mail, 'phone' => $ph, 'about' => $about, 'order' => $no ) as $m => $v ) if ( '' !== $v ) update_post_meta( $id, "_ww_$m", $v );
	set_transient( $k, $c + 1, 15 * MINUTE_IN_SECONDS ); set_transient( $d, $n + 1, DAY_IN_SECONDS );
	$box = is_email( $s['mail'] ) ? $s['mail'] : ww_v( 'contact', 'c', 'email' );
	$b = "Name: $name\n" . ( $mail ? "Email: $mail" : "Mobile: $ph" ) . "\n" . ( $about ? "About: $about\n" : '' ) . ( $no ? "Order: $no\n" : '' ) . "\n$msg\n\n---\nAll enquiries: " . admin_url( 'admin.php?page=ww-enq' );
	$sent = wp_mail( $box, wp_specialchars_decode( 'Website enquiry' . ( $about ? ": $about" : '' ) . " ($name)" ), $b, $mail ? array( "Reply-To: $mail" ) : array() );
	update_post_meta( $id, '_ww_sent', $sent ? 1 : 0 );
	return $ok;
}
add_action( 'wc_ajax_ww_enq', function () { nocache_headers(); $r = ww_enq_run(); wp_send_json( array( 'ok' => $r[0], 'h' => $r[1], 'at' => $r[2] ) ); } );

add_shortcode( 'ww_enquiry', function () {
	if ( is_admin() ) return '';
	$s = ww_s( 'contact', 'enq' ); $r = isset( $_POST['emsg'] ) ? ww_enq_run() : null; // phpcs:ignore
	$old = fn( $k ) => $r && ! $r[0] ? esc_attr( mb_substr( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ), 0, 2000 ) ) : ''; // phpcs:ignore
	$o = ''; foreach ( ww_lines( $s['topics'] ) as $t ) $o .= '<option' . ( $old( 'eab' ) === esc_attr( $t ) ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>';
	$h = '<section class="enq" id="write"><div class="enh"><h2>' . ww_it( $s['title'] ) . '</h2><p>' . ww_t( $s['text'] ) . '</p></div>';
	$done = '<div class="end" tabindex="-1"' . ( $r && $r[0] ? '' : ' hidden' ) . '>' . ww_icon( 'M5 12.500l4.500 4.500L19 7.500' ) . '<h3>' . ww_t( $s['thanks'] ) . '</h3><p>' . ww_t( $s['done'] ) . '</p></div>';
	if ( $r && $r[0] ) return $h . $done . '</section>';
	return $h . '<form id="enq" method="post" action="' . esc_url( get_permalink() ) . '#write">'
		. '<p><label for="enm">Your name</label><input id="enm" name="enm" autocomplete="name" required maxlength="60" value="' . $old( 'enm' ) . '"></p>'
		. '<p><label for="eto">Mobile number or email</label><input id="eto" name="eto" autocomplete="email" autocapitalize="off" required maxlength="100" value="' . $old( 'eto' ) . '"></p>'
		. ( $o ? '<p><label for="eab">What is it about?</label><select id="eab" name="eab">' . $o . '</select></p>' : '' )
		. '<p><label for="eno">Order number <small>if you have one</small></label><input id="eno" name="eno" inputmode="numeric" autocomplete="off" maxlength="12" value="' . $old( 'eno' ) . '"></p>'
		. '<p class="w"><label for="emsg">Your message</label><textarea id="emsg" name="emsg" rows="5" required maxlength="2000">' . $old( 'emsg' ) . '</textarea></p>'
		. '<input name="site" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>'
		. '<p id="ene" class="w" role="alert">' . ( $r ? esc_html( $r[1] ) : '' ) . '</p>'
		. '<div class="w enb"><button class="go" type="submit">' . ww_t( $s['btn'] ) . '</button><small>We use your details only to answer you. <a href="' . ww_url( 'privacy-policy' ) . '">Privacy policy</a></small></div></form>' . $done . '</section>';
} );

/* wp-admin > Woven Whale > Enquiries. */
function ww_enq_new() { return count( get_posts( array( 'post_type' => 'ww_enq', 'post_status' => 'private', 'numberposts' => 99, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_ww_ok', 'compare' => 'NOT EXISTS' ) ) ) ) ); }
add_action( 'admin_menu', function () {
	$n = current_user_can( WW_CAP ) ? ww_enq_new() : 0;
	add_submenu_page( 'ww', 'Enquiries', 'Enquiries' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), WW_CAP, 'ww-enq', 'ww_enq_screen' );
}, 10 );
add_action( 'admin_post_ww_enq', function () {
	$id = absint( $_POST['id'] ?? 0 ); check_admin_referer( 'ww_enq_' . $id ); if ( ! current_user_can( WW_CAP ) || 'ww_enq' !== get_post_type( $id ) ) wp_die( 'Not allowed.' );
	$do = sanitize_key( $_POST['do'] ?? '' );
	if ( 'del' === $do ) wp_delete_post( $id, true ); elseif ( 'ok' === $do ) update_post_meta( $id, '_ww_ok', 1 ); else delete_post_meta( $id, '_ww_ok' );
	wp_safe_redirect( admin_url( 'admin.php?page=ww-enq&p=' . max( 1, absint( $_POST['p'] ?? 1 ) ) ) ); exit;
} );
function ww_enq_screen() {
	$p = max( 1, absint( $_GET['p'] ?? 1 ) ); // phpcs:ignore
	$q = new WP_Query( array( 'post_type' => 'ww_enq', 'post_status' => 'private', 'posts_per_page' => 30, 'paged' => $p ) );
	echo '<div class="wrap"><h1>Enquiries</h1><p>Messages from the form on the Contact us page. A copy goes to your email. Words, topics and the email address: <a href="' . esc_url( admin_url( 'admin.php?page=ww-contact' ) ) . '">Contact details</a>.</p><table class="widefat striped"><thead><tr><th>Date</th><th>From</th><th>About</th><th style="width:45%">Message</th><th>Status</th></tr></thead><tbody>';
	foreach ( $q->posts as $e ) {
		$m = fn( $k ) => (string) get_post_meta( $e->ID, "_ww_$k", true ); $ok = $m( 'ok' ); $ph = $m( 'phone' ); $wa = 10 === strlen( $ph ) ? "91$ph" : ltrim( $ph, '0' );
		$c = $m( 'mail' ) ? '<a href="mailto:' . esc_attr( $m( 'mail' ) ) . '">' . esc_html( $m( 'mail' ) ) . '</a>' : esc_html( $ph ) . '<br><a href="https://wa.me/' . esc_attr( $wa ) . '" target="_blank" rel="noopener">Answer on WhatsApp</a>';
		$f = fn( $do, $l, $x = '' ) => '<button class="button button-small" name="do" value="' . $do . '"' . $x . '>' . $l . '</button> ';
		printf( '<tr><td>%s</td><td><b>%s</b><br>%s</td><td>%s%s</td><td>%s</td><td>%s%s<form method="post" action="%s" style="margin-top:6px">%s<input type="hidden" name="action" value="ww_enq"><input type="hidden" name="id" value="%d"><input type="hidden" name="p" value="%d">%s%s</form></td></tr>',
			esc_html( get_the_date( 'j M Y, H:i', $e ) ), esc_html( $e->post_title ), $c, esc_html( $m( 'about' ) ), $m( 'order' ) ? '<br>Order ' . esc_html( $m( 'order' ) ) : '', nl2br( esc_html( $e->post_content ) ), $ok ? 'Answered' : '<b>New</b>', '0' === $m( 'sent' ) ? '<br><small>The email copy failed</small>' : '', // phpcs:ignore
			esc_url( admin_url( 'admin-post.php' ) ), wp_nonce_field( 'ww_enq_' . $e->ID, '_wpnonce', true, false ), (int) $e->ID, (int) $p, $ok ? $f( 'new', 'Mark as new' ) : $f( 'ok', 'Mark as answered' ), $f( 'del', 'Delete', ' onclick="return confirm(\'Delete this message for good?\')"' ) ); // phpcs:ignore
	}
	echo ( $q->posts ? '' : '<tr><td colspan="5">No messages yet.</td></tr>' ) . '</tbody></table>';
	if ( $q->max_num_pages > 1 ) echo '<p class="tablenav-pages">' . paginate_links( array( 'base' => admin_url( 'admin.php?page=ww-enq&p=%#%' ), 'format' => '', 'current' => $p, 'total' => $q->max_num_pages ) ) . '</p>'; // phpcs:ignore
	echo '</div>';
}
