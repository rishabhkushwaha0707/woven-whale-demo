<?php
/** Opening an old order link: confirm the email first. @version 7.8.0 */
defined( 'ABSPATH' ) || exit; ?>
<div id="pay" class="pg"><div><header class="pgh"><a class="ic" href="<?php echo ww_url( 'men' ); ?>" aria-label="Back to the shop"><?php echo ww_icon( 'M15 5l-7 7 7 7' ); ?></a><h1 id="pay-t">Your order</h1><span class="lock"><?php echo ww_icon( 'M6 11h12v9H6zM8.500 11V8a3.500 3.500 0 0 1 7 0v3' ); ?><span>Secure</span></span></header>
<div class="kg0 one"><form name="checkout" method="post" class="tl vm woocommerce-verify-email" action="<?php echo esc_url( $verify_url ); ?>"><?php wp_nonce_field( 'wc_verify_email', 'check_submission' ); ?>
<h2>Is this your order?</h2><p class="soft" style="margin:6px 0 16px">To keep it private, type the email you used for this order.</p><?php if ( $failed_submission ) echo '<p class="er" role="alert" style="display:block;margin:0 0 12px">That email does not match this order. Please try again.</p>'; ?>
<label for="email">Email</label><input type="email" name="email" id="email" autocomplete="email" required><button type="submit" class="go" name="verify" value="1">Show my order</button><p class="ac0"><a class="lk" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Or sign in</a></p></form></div></div></div>
