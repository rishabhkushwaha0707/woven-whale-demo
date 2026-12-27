<?php
/** Your profile. @version 10.5.0 */
defined( 'ABSPATH' ) || exit;
$id = $user->ID; $err = isset( $_POST['ww_phone'] ); $was = fn( $k, $v ) => $err ? wp_unslash( $_POST[ $k ] ?? '' ) : $v; // phpcs:ignore
$av = (string) get_user_meta( $id, '_ww_av', true ); $m = fn( $k ) => get_user_meta( $id, $k, true );
$f = function ( $id, $l, $v, $a, $need = true, $pre = '' ) { printf( '<div class="pf"><label for="%1$s">%2$s%3$s</label><div>%4$s<input id="%1$s" name="%1$s" value="%5$s" %6$s%7$s></div></div>', esc_attr( $id ), esc_html( $l ), $need ? '' : ' <small>Optional</small>', $pre, esc_attr( $v ), $a, $need ? ' required' : '' ); }; // phpcs:ignore
do_action( 'woocommerce_before_edit_account_form' ); ?>
<form class="woocommerce-EditAccountForm edit-account pfm" action="" method="post" enctype="multipart/form-data"><?php do_action( 'woocommerce_edit_account_form_start' ); ?>
<section class="tl pfa"><h2>Your picture</h2><div class="pfb"><span id="avp"><?php echo ww_avatar( $id ); // phpcs:ignore ?></span><div><label class="line" for="ww_photo">Upload a photo</label><input type="file" id="ww_photo" name="ww_photo" accept="image/jpeg,image/png,image/webp"><p class="soft">Or pick a sticker. Only you see this.</p></div></div>
<div class="pfs" role="radiogroup" aria-label="Stickers"><?php
$opt = array( 'letter' => '<i class="avs avl">' . esc_html( mb_strtoupper( mb_substr( ww_first_name( $id ), 0, 1 ) ) ) . '</i>' ); foreach ( ww_stickers() as $k => $s ) $opt[ $k ] = ww_sticker( $k );
$now = str_starts_with( $av, 's:' ) ? substr( $av, 2 ) : ( $av ? '' : 'letter' );
foreach ( $opt as $k => $h ) printf( '<label><input type="radio" name="ww_av" value="%s"%s aria-label="%s">%s</label>', esc_attr( $k ), checked( $now, $k, false ), 'letter' === $k ? 'First letter of your name' : esc_attr( ucfirst( $k ) ), $h ); // phpcs:ignore ?></div></section>
<section class="tl"><h2>Your details</h2><div class="pfg"><?php
$f( 'account_first_name', 'First name', $was( 'account_first_name', $user->first_name ), 'autocomplete="given-name"' );
$f( 'account_last_name', 'Last name', $was( 'account_last_name', $user->last_name ), 'autocomplete="family-name"', false );
$f( 'ww_phone', 'Mobile number', ww_phone10( $was( 'ww_phone', $m( 'billing_phone' ) ) ), 'type="tel" inputmode="numeric" autocomplete="tel-national" pattern="(\+?91|0)?[\s-]?[6-9][0-9\s-]{9,11}" title="10-digit mobile number"', true, '<i class="inf" aria-hidden="true"></i><span>+91</span>' );
$f( 'account_email', 'Email', $was( 'account_email', $user->user_email ), 'type="email" autocomplete="email"' ); ?></div></section>
<section class="tl"><h2>A bit more <small>Optional</small></h2><div class="pfg"><?php $f( 'ww_bday', 'Birthday', $was( 'ww_bday', $m( '_ww_bday' ) ), 'type="date" autocomplete="bday" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"', false );
foreach ( ww_profile_lists() as $k => $l ) { printf( '<div class="pf"><label for="%1$s">%2$s <small>Optional</small></label><div><select id="%1$s" name="%1$s"><option value="">Not set</option>', esc_attr( $k ), esc_html( $l[0] ) ); foreach ( $l[1] as $o ) printf( '<option%s>%s</option>', selected( $was( $k, $m( "_$k" ) ), $o, false ), esc_html( $o ) ); echo '</select></div></div>'; } ?></div></section>
<?php do_action( 'woocommerce_edit_account_form_fields' ); ?>
<details class="tl pfw"<?php echo $err && ! empty( $_POST['password_1'] ) ? ' open' : ''; // phpcs:ignore ?>><summary>Change password</summary><div class="pfg"><?php foreach ( array( 'password_current' => array( 'Current password', 'current-password' ), 'password_1' => array( 'New password', 'new-password' ), 'password_2' => array( 'New password again', 'new-password' ) ) as $k => $l ) printf( '<div class="pf"><label for="%1$s">%2$s</label><div><input type="password" id="%1$s" name="%1$s" autocomplete="%3$s"></div></div>', $k, $l[0], $l[1] ); // phpcs:ignore ?></div><p class="soft">Signed up with OTP and never set a password? <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Set one by email</a>.</p></details>
<?php do_action( 'woocommerce_edit_account_form' ); wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?><button type="submit" class="go" name="save_account_details" value="1">Save</button><input type="hidden" name="action" value="save_account_details"><?php do_action( 'woocommerce_edit_account_form_end' ); ?></form>
<?php do_action( 'woocommerce_after_edit_account_form' );
