<?php
/** Exchange rules sheet. */
defined( 'ABSPATH' ) || exit;
if ( ! array_filter( array_merge( (array) ww_v( 'product', 'dlv', 'rows' ), (array) ww_v( 'rules', 'pay', 'rows' ) ), fn( $r ) => 'exch' === ( $r['go'] ?? '' ) ) ) return; // Nothing opens it.
$x = '<button type="button" class="ic" data-x aria-label="Close">' . ww_icon( 'M6 6l12 12M18 6L6 18' ) . '</button>'; ?>
<dialog id="exch"><div><div class="grab"></div><div class="dh"><h2><?php echo ww_t( ww_v( 'rules', 'exch', 'title' ) ); ?></h2><?php echo $x; // phpcs:ignore ?></div><ul class="pol"><?php foreach ( ww_lines( ww_v( 'rules', 'exch', 'lines' ) ) as $l ) echo '<li>' . esc_html( $l ) . '</li>'; ?></ul><p style="margin:12px 0 18px"><a href="<?php echo ww_url( 'return-exchange-policy' ); ?>">Read the full policy</a></p><a class="line" href="<?php echo ww_wa(); ?>">Ask us on WhatsApp</a></div></dialog>
