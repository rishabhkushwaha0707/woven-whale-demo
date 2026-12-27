<?php
/** Exchange rules sheet. */
defined( 'ABSPATH' ) || exit;
$x = '<button type="button" class="ic" data-x aria-label="Close">' . ww_icon( 'M6 6l12 12M18 6L6 18' ) . '</button>'; ?>
<dialog id="exch"><div><div class="grab"></div><div class="dh"><h2>Exchange</h2><?php echo $x; // phpcs:ignore ?></div><ul class="pol"><li>Ask for an exchange within 3 days of delivery.</li><li>The shirt must be unused, unwashed and have its tags.</li><li>You pay half of the exchange courier cost.</li><li>Wrong, damaged or faulty item? Tell us within 3 days. Approved returns are usually given as store credit, and a small deduction may apply.</li></ul><p style="margin:12px 0 18px"><a href="<?php echo ww_url( 'return-exchange-policy' ); ?>">Read the full policy</a></p><a class="line" href="https://wa.me/918977717201">Ask us on WhatsApp</a></div></dialog>
