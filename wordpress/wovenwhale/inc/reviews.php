<?php
/** Real reviews only, and the form to write one. */
defined( 'ABSPATH' ) || exit;
global $product; $n = (int) $product->get_review_count(); $avg = (float) $product->get_average_rating();
$star = ww_icon( 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z' ); $ok = ww_icon( 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12.3l2.8 2.8L16 9.6' );
$list = $n ? get_comments( array( 'post_id' => $product->get_id(), 'status' => 'approve', 'type' => 'review', 'number' => 50 ) ) : array();
$card = function ( $c ) use ( $star, $ok ) {
	$r = (int) get_comment_meta( $c->comment_ID, 'rating', true ); $v = wc_review_is_from_verified_owner( $c->comment_ID );
	return '<article class="rc"><div class="rh">' . ( $r ? '<span class="st">' . $r . $star . '</span>' : '' ) . '<span class="soft">' . esc_html( get_comment_date( 'j M Y', $c ) ) . '</span></div><p class="rt">' . nl2br( esc_html( $c->comment_content ) ) . '</p><p class="rn">' . ( $v ? $ok : '' ) . esc_html( $c->comment_author ) . ( $v ? ', bought this' : '' ) . '</p></article>';
};
$own = 'yes' === get_option( 'woocommerce_review_rating_verification_required' ); $may = comments_open() && ( ! $own || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ); ?>
<section class="b" id="reviews"><h2><?php echo ww_it( ww_v( 'product', 'words', 'rev' ) ); ?></h2><div id="rv"><?php if ( $list ) : ?><div class="rs"><span class="st"><?php echo esc_html( number_format( $avg, 1 ) ) . $star; ?></span><span class="rp"><?php echo $n . ( 1 === $n ? ' review' : ' reviews' ); ?></span></div><div class="rcs" tabindex="0" role="region" aria-label="Customer reviews"><?php foreach ( $list as $c ) echo $card( $c ); // phpcs:ignore ?></div>
<?php else : ?><p class="soft" style="margin-top:8px">No reviews yet. Bought this one? Yours can be the first.</p><?php endif;
if ( $may ) : ?><details class="rwf"><summary>Write a review</summary><?php
	$fd = fn( $id, $l, $a ) => '<div class="fd"><input id="' . $id . '" name="' . $id . '" placeholder=" " ' . $a . '><label for="' . $id . '">' . $l . '</label></div>';
	comment_form( array( 'title_reply' => '', 'title_reply_to' => '', 'title_reply_before' => '', 'title_reply_after' => '', 'comment_notes_before' => '', 'logged_in_as' => '', 'label_submit' => 'Send review', 'class_submit' => 'go', 'submit_field' => '<p>%1$s %2$s</p>',
		'fields' => array( 'author' => $fd( 'author', 'Your name', 'required autocomplete="name"' ), 'email' => $fd( 'email', 'Email, never shown', 'type="email" required autocomplete="email"' ), 'cookies' => '' ),
		'comment_field' => '<fieldset class="rst"><legend>Your rating</legend>' . implode( '', array_map( fn( $k ) => '<input type="radio" name="rating" id="r' . $k . '" value="' . $k . '" required><label for="r' . $k . '" title="' . $k . ' of 5"><span class="vh">' . $k . ' of 5</span>' . $star . '</label>', array( 5, 4, 3, 2, 1 ) ) ) . '</fieldset><textarea name="comment" id="comment" rows="4" required aria-label="Your review" placeholder="How does it fit and feel?"></textarea>' ) );
	?><p class="ag">We check every review before it shows here.</p></details><?php elseif ( comments_open() ) : ?><p class="ag">Only people who bought this can write a review. <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Sign in</a> to write yours.</p><?php endif; ?></div></section>
