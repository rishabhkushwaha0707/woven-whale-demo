<?php
/** Which products stand on a page, and in which order. wp-admin > Woven Whale > Product order. Saved in the option ww_order: page => s (on the page, in order), x (not on the page), new (what happens with products added to the shop later). */
defined( 'ABSPATH' ) || exit;

/** Every page with products: key => [name, automatic sort, address]. */
function ww_order_pages() {
	$r = array( 'men' => array( 'Shop all', 'rec', '/men/' ) );
	foreach ( array( 'new-arrivals' => 'new', 'premium-edit' => 'high', 'best-sellers' => 'best', 'essentials' => 'rec' ) as $s => $o ) if ( ( $p = get_page_by_path( $s ) ) && 'publish' === $p->post_status ) $r[ $s ] = array( $p->post_title, $o, "/$s/" );
	foreach ( ww_cats() as $k => $c ) if ( $c[2] && 'trouser' !== $k ) $r[ "c-$k" ] = array( $c[0], 'rec', $c[2] );
	foreach ( (array) get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $t ) if ( is_object( $t ) && ! array_key_exists( $t->slug, WW_CAT_MAP ) && ! in_array( $t->slug, array( 'new-arrivals', 'uncategorized' ), true ) && ww_order_items( 't-' . $t->slug ) ) $r[ 't-' . $t->slug ] = array( html_entity_decode( $t->name ) . ' (category)', 'rec', (string) wp_parse_url( get_term_link( $t ), PHP_URL_PATH ) );
	$h = ww_schema()['home'][2]; foreach ( array( 'fresh', 'loved' ) as $s ) $r[ "h-$s" ] = array( 'Homepage: ' . $h[ $s ][0], 'fresh' === $s ? 'new' : 'best', '/' );
	return $r;
}
/** Products in an automatic order. Sold out ones last. */
function ww_auto_order( $x, $sort ) {
	$now = time(); $rec = fn( $p ) => $p['s'] + max( 0, 60 - ( $now - $p['d'] ) / DAY_IN_SECONDS );
	$by = array( 'new' => fn( $p ) => $p['d'], 'best' => fn( $p ) => $p['s'], 'high' => fn( $p ) => $p['p'] )[ $sort ] ?? null;
	uasort( $x, fn( $a, $b ) => ( $by ? array( $b['in'], $by( $b ), $rec( $b ) ) <=> array( $a['in'], $by( $a ), $rec( $a ) ) : array( $b['in'], $rec( $b ) ) <=> array( $a['in'], $rec( $a ) ) ) );
	return $x;
}
/** The products that belong to a page by themselves. */
function ww_order_items( $key ) {
	$x = ww_index();
	if ( str_starts_with( $key, 'c-' ) ) return array_filter( $x, fn( $p ) => ww_in_cat( $p, substr( $key, 2 ) ) );
	if ( str_starts_with( $key, 't-' ) ) return array_filter( $x, fn( $p ) => has_term( substr( $key, 2 ), 'product_cat', $p['id'] ) );
	return $x;
}
/** What was saved by hand for a page, or null. */
function ww_by_hand( $key ) { $o = (array) get_option( 'ww_order', array() ); return empty( $o[ $key ]['s'] ) ? null : $o[ $key ] + array( 'x' => array(), 'new' => 'last' ); }
/** The products of a page as saved by hand, or null when the page is automatic. */
function ww_hand_list( $key, $sort = 'new' ) {
	$h = ww_by_hand( $key ); if ( ! $h ) return null;
	$x = ww_index(); $by = array_column( $x, 'id', 'slug' ); $r = array(); foreach ( $h['s'] as $s ) if ( isset( $by[ $s ] ) ) $r[ $by[ $s ] ] = $x[ $by[ $s ] ];
	if ( ! $r ) return null; if ( 'no' === $h['new'] ) return $r;
	$known = array_flip( array_merge( $h['s'], $h['x'] ) ); $new = ww_auto_order( array_filter( ww_order_items( $key ), fn( $p ) => ! isset( $known[ $p['slug'] ] ) ), $sort );
	return 'first' === $h['new'] ? $new + $r : $r + $new;
}
/** A homepage row as saved by hand: as many products as were chosen. */
function ww_hand_row( $key ) {
	$r = ww_hand_list( $key ); if ( ! $r ) return null; $n = count( ww_by_hand( $key )['s'] );
	return array_slice( array_values( array_filter( $r, fn( $p ) => $p['in'] && $p['i'] ) ), 0, $n ) ?: null;
}
function ww_row_products( $s, $key = '' ) {
	if ( $key && ( $r = ww_hand_row( $key ) ) ) return $r;
	if ( 'pick' === $s['src'] ) { $x = ww_index(); $r = array(); foreach ( explode( ',', $s['ids'] ) as $i ) if ( isset( $x[ (int) $i ] ) ) $r[] = $x[ (int) $i ]; return $r ?: ww_pick( null, 'new', (int) $s['n'] ); }
	return ww_pick( null, 'sales' === $s['src'] ? 'sales' : 'new', max( 2, (int) $s['n'] ) );
}
/** What a homepage row shows now. */
function ww_row_shown( $s ) { return ww_row_products( ww_s( 'home', $s ), "h-$s" ); }
/** Products of a page as visitors get them. */
function ww_page_items( $key, $sort = 'rec' ) { return ww_hand_list( $key ) ?? ww_auto_order( ww_order_items( $key ), $sort ); }

add_action( 'admin_menu', fn() => add_submenu_page( 'ww', 'Product order', 'Product order', WW_CAP, 'ww-order', 'ww_order_screen' ), 14 );
add_action( 'admin_enqueue_scripts', function ( $h ) { if ( str_contains( (string) $h, 'ww-order' ) ) { wp_enqueue_script( 'jquery-ui-sortable' ); wp_enqueue_script( 'jquery-touch-punch' ); } } );

function ww_order_screen() {
	$P = ww_order_pages(); $key = sanitize_title( wp_unslash( $_GET['list'] ?? 'men' ) ); if ( ! isset( $P[ $key ] ) ) $key = 'men'; $home = str_starts_with( $key, 'h-' ); // phpcs:ignore
	$x = ww_index(); $o = (array) get_option( 'ww_order', array() );
	if ( isset( $_POST['ww_ids'] ) && check_admin_referer( "ww_order_$key" ) && current_user_can( WW_CAP ) ) {
		$auto = ! empty( $_POST['ww_auto'] ); $s = array(); foreach ( array_unique( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ww_ids'] ) ) ) ) ) as $i ) if ( isset( $x[ $i ] ) ) $s[] = $x[ $i ]['slug'];
		if ( ! $auto && ! $s ) echo '<div class="notice notice-error"><p>Not saved: a page needs at least one product.</p></div>';
		else { if ( $auto ) unset( $o[ $key ] ); else { $n = sanitize_key( $_POST['ww_new'] ?? 'last' ); $o[ $key ] = array( 's' => $s, 'x' => array_values( array_diff( array_column( $x, 'slug' ), $s ) ), 'new' => in_array( $n, array( 'first', 'last', 'no' ), true ) ? $n : 'last' ); }
			update_option( 'ww_order', $o ); do_action( 'litespeed_purge_all' ); /* the products did not change, so their list stays */ echo '<div class="notice notice-success"><p>' . ( $auto ? 'This page is automatic again.' : 'Saved.' ) . ' <a href="' . esc_url( home_url( $P[ $key ][2] ) ) . '" target="_blank">See the page</a></p></div>'; }
	}
	$h = ww_by_hand( $key );
	if ( $home ) { $on = array(); foreach ( ww_row_shown( substr( $key, 2 ) ) as $p ) $on[ $p['id'] ] = $p; } else $on = ww_page_items( $key, $P[ $key ][1] );
	$off = ww_auto_order( array_diff_key( $x, $on ), 'new' ); $new = $h['new'] ?? ( in_array( $key, array( 'men', 'new-arrivals', 'h-fresh' ), true ) ? 'first' : ( in_array( $key, array( 'premium-edit', 'h-loved' ), true ) ? 'no' : 'last' ) );
	$card = function ( $p ) { return '<li data-i="' . (int) $p['id'] . '" data-t="' . esc_attr( strtolower( $p['n'] . ' ' . $p['sub'] ) ) . '"><img src="' . esc_url( (string) wp_get_attachment_image_url( $p['i'], 'medium' ) ) . '" alt="" loading="lazy"><input type="number" min="1" inputmode="numeric" aria-label="Place of ' . esc_attr( $p['n'] ) . '" placeholder="–"><b>' . esc_html( $p['n'] ) . '</b><small>₹' . esc_html( number_format( $p['p'] ) ) . ' · ' . esc_html( $p['sub'] ) . ( $p['in'] ? '' : ' · <em>Sold out</em>' ) . '</small><button type="button" class="button rm">Remove</button><button type="button" class="button ad">Add</button></li>'; };
	echo '<div class="wrap wwo"><h1>Product order</h1><p>Choose a page. <b>Drag</b> a product to its place, or <b>type a number</b> on it. Press <b>Remove</b> to take it off this page, or <b>Add</b> to put any product on it. Then press Save. This changes only this page: the product itself, its stock and its category stay the same.</p><form method="get" class="tp"><input type="hidden" name="page" value="ww-order"><label><b>Page</b> <select name="list" data-v="' . esc_attr( $key ) . '">';
	foreach ( $P as $k => $p ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $key, false ) . '>' . esc_html( $p[0] . ( empty( $o[ $k ]['s'] ) ? '' : ' ✓ by hand' ) ) . '</option>';
	echo '</select></label> <a class="button" href="' . esc_url( home_url( $P[ $key ][2] ) ) . '" target="_blank">See this page</a> <input type="search" id="wwf" placeholder="Find a product" aria-label="Find a product"></form><form method="post" id="wwo">'; wp_nonce_field( "ww_order_$key" );
	echo '<input type="hidden" name="ww_ids"><input type="hidden" name="ww_auto"><h2>On this page <i id="n1"></i></h2><p class="soft">' . ( $h ? 'You put this page in order by hand.' : 'Automatic now: ' . esc_html( array( 'rec' => 'best sellers and new products first', 'new' => 'newest first', 'best' => 'most sold first', 'high' => 'highest price first' )[ $P[ $key ][1] ] ) . '. Once you save, your order stays until you change it.' ) . ' Sold out products always show last.</p><ul class="pl" id="mine">' . implode( '', array_map( $card, $on ) ) . '</ul>'; // phpcs:ignore
	echo '<div class="sv"><button class="button button-primary button-hero">Save</button><label>When you add a new product to the shop later <select name="ww_new">'; foreach ( array( 'first' => 'show it first', 'last' => 'show it last', 'no' => 'do not show it here' ) as $k => $l ) echo '<option value="' . $k . '"' . selected( $k, $new, false ) . ">$l</option>"; echo '</select></label>' . ( $h ? '<button type="button" class="button-link" id="wwr">Back to automatic</button>' : '' ) . '</div><h2>Not on this page <i id="n2"></i></h2><ul class="pl" id="rest">' . implode( '', array_map( $card, $off ) ) . '</ul></form></div>'; // phpcs:ignore ?>
<style>.wwo{max-width:1240px}.wwo>p,.wwo form{font-size:14px}.wwo>p{max-width:860px}.wwo .soft{color:#50575e;margin:-6px 0 10px}.tp{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin:14px 0}.tp #wwf{margin-left:auto;min-width:220px}.wwo h2 i{font-style:normal;font-weight:400;color:#646970}.pl{display:grid;grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:12px;margin:0;padding:12px;border:1px solid #c3c4c7;border-radius:8px;min-height:130px;background:#fff}#rest{background:#f6f7f7}.pl li{position:relative;margin:0;padding:7px;border:1px solid #dcdcde;border-radius:8px;background:#fff;cursor:grab;display:flex;flex-direction:column;gap:4px}.pl li[hidden]{display:none}.pl img{width:100%;aspect-ratio:4/5;object-fit:cover;object-position:50% 20%;border-radius:5px;pointer-events:none}.pl input[type=number]{position:absolute;left:12px;top:12px;width:52px;min-height:32px;padding:0 4px;text-align:center;font-size:15px;font-weight:600;border:1px solid #4e5b2b;border-radius:6px;background:#fff;-moz-appearance:textfield}.pl input::-webkit-inner-spin-button{display:none}#rest li{opacity:.86}.pl b{font-size:13px;line-height:1.3;font-weight:600}.pl small{color:#50575e;line-height:1.35}.pl em{color:#b32d2e;font-style:normal}.pl .button{margin-top:auto;min-height:34px}#mine .ad,#rest .rm{display:none}.pl .ph{border:2px dashed #4e5b2b;background:#eef0e6;visibility:visible!important;min-height:220px}.pl li.hit{outline:3px solid #4e5b2b}.wwo .sv{position:sticky;bottom:0;z-index:5;background:#f0f0f1;padding:12px 0;display:flex;gap:18px;align-items:center;flex-wrap:wrap}@media(max-width:600px){.pl{grid-template-columns:1fr 1fr;gap:8px;padding:8px}.tp #wwf{margin-left:0;width:100%}}</style>
<script>jQuery($=>{const M=document.getElementById('mine'),A=document.getElementById('rest'),F=document.getElementById('wwo'),P=document.querySelector('.tp select');let d=false;
const n=()=>{[...M.children].forEach((l,i)=>l.querySelector('input').value=i+1);[...A.children].forEach(l=>l.querySelector('input').value='');n1.textContent='('+M.children.length+')';n2.textContent='('+A.children.length+')'},ch=()=>{d=true;n()},show=l=>{l.classList.add('hit');setTimeout(()=>l.classList.remove('hit'),1200)};
const n1=document.getElementById('n1'),n2=document.getElementById('n2');n();
const put=(l,v)=>{const s=[...M.children].filter(x=>x!==l),i=Math.min(Math.max(1,v),s.length+1)-1;s[i]?s[i].before(l):M.append(l);ch();show(l)};
$('#mine,#rest').sortable({connectWith:'.pl',placeholder:'ph',cancel:'button,input',tolerance:'pointer',distance:6,update:ch});
F.addEventListener('change',e=>{if(e.target.type==='number'){const v=parseInt(e.target.value,10);v>0?put(e.target.closest('li'),v):n()}else d=true});
F.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.type==='number'){e.preventDefault();e.target.blur()}});F.addEventListener('focusin',e=>{if(e.target.type==='number')e.target.select()});
F.addEventListener('click',e=>{const b=e.target.closest('.rm,.ad');if(!b)return;const l=b.closest('li');b.classList.contains('rm')?A.prepend(l):M.append(l);ch()});
F.addEventListener('submit',()=>{d=false;F.elements.ww_ids.value=[...M.children].map(l=>l.dataset.i).join(',')});const r=document.getElementById('wwr');if(r)r.onclick=()=>{if(confirm('Go back to the automatic order? Your order for this page will be lost.')){F.elements.ww_auto.value=1;F.requestSubmit()}};
P.onchange=()=>{if(d&&!confirm('You have not saved. Leave this page anyway?')){P.value=P.dataset.v;return}d=false;P.form.submit()};P.form.addEventListener('submit',e=>{if(e.submitter||document.activeElement.id==='wwf')e.preventDefault()});
document.getElementById('wwf').oninput=e=>{const q=e.target.value.trim().toLowerCase();document.querySelectorAll('.pl li').forEach(l=>l.hidden=!!q&&!l.dataset.t.includes(q))};
addEventListener('beforeunload',e=>{if(d)e.preventDefault()})})</script><?php
}
