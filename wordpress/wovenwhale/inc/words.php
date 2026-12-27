<?php
/** Woven Whale > Small words: button names, labels and messages. Untouched words cost nothing: the page is only read when a word was changed. */
defined( 'ABSPATH' ) || exit;
function ww_word_groups() { static $g = null; return $g ??= (array) json_decode( (string) file_get_contents( WW_DIR . '/inc/words.json' ), true ); }
function ww_word_key( $t ) { return 'w' . substr( md5( $t ), 0, 10 ); }
/** The screen, built from the list. */
function ww_words_tab() {
	$s = array( 'any' => array( 'Any other words', 'For words that are not in the lists below. Type them exactly as they show on the website. Use # for a part that changes, like a number or a name.', array( 'rows' => ww_f( 'rows', 'Words to change', array(), array( 'one' => 'word', 'max' => 80, 'f' => array( 'label' => ww_f( 'text', 'Words on the website now' ), 'to' => ww_f( 'text', 'Show this instead' ) ) ) ) ) ) );
	foreach ( ww_word_groups() as $g ) { $f = array(); foreach ( $g[2] as $t ) $f[ ww_word_key( $t ) ] = ww_f( 'text', $t, $t ); $s[ $g[0] ] = array( $g[1], '', $f ); }
	return array( 'Small words', 'Button names, labels and messages. A word changes everywhere it shows. Keep every # where a number, size or date goes. Leave a box empty to go back to the original word.', $s );
}
/** Only changed words: [ exact => new ], [ pattern => new ]. */
function ww_word_map() {
	static $m = null; if ( null !== $m ) return $m; $m = array( array(), array() ); $o = (array) get_option( 'ww_set', array() ); if ( empty( $o['words'] ) ) return $m; $p = array();
	foreach ( ww_word_groups() as $g ) foreach ( $g[2] as $t ) { $n = trim( (string) ( $o['words'][ $g[0] ][ ww_word_key( $t ) ] ?? '' ) ); if ( '' !== $n && $n !== $t ) $p[ $t ] = $n; }
	foreach ( (array) ( $o['words']['any']['rows'] ?? array() ) as $r ) if ( '' !== trim( $r['label'] ?? '' ) && '' !== trim( $r['to'] ?? '' ) ) $p[ trim( $r['label'] ) ] = trim( $r['to'] );
	foreach ( $p as $a => $b ) { if ( ! str_contains( $a, '#' ) ) $m[0][ $a ] = $b; elseif ( strlen( trim( str_replace( '#', '', $a ) ) ) > 1 ) $m[1][ '/^' . str_replace( '\#', '(.{1,60}?)', preg_quote( $a, '/' ) ) . '$/u' ] = $b; }
	return $m;
}
function ww_word( $t ) {
	list( $e, $p ) = ww_word_map(); if ( isset( $e[ $t ] ) ) return $e[ $t ];
	foreach ( $p as $r => $b ) if ( preg_match( $r, $t, $x ) ) { $i = 0; return preg_replace_callback( '/#/', function () use ( $x, &$i ) { return $x[ ++$i ] ?? ''; }, $b ); }
	return null;
}
function ww_word_swap( $raw, $json ) {
	$t = $json ? json_decode( '"' . $raw . '"' ) : $raw; if ( ! is_string( $t ) ) return $raw; $t = html_entity_decode( $t, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( ! preg_match( '/^([\s\x{a0}]*)(.*?)([\s\x{a0}]*)$/su', $t, $x ) || '' === $x[2] ) return $raw; $n = ww_word( $x[2] ); if ( null === $n ) return $raw;
	$n = $x[1] . esc_html( $n ) . $x[3]; return $json ? substr( wp_json_encode( $n ), 1, -1 ) : $n;
}
function ww_words_out( $h ) {
	if ( '' === $h || strlen( $h ) > 6000000 ) return $h; $c = ltrim( substr( $h, 0, 50 ) ); $json = '' !== $c && in_array( $c[0], array( '{', '[' ), true ); if ( ! $json && '<' !== ( $c[0] ?? '' ) ) return $h;
	$do = function ( $s ) use ( $json ) {
		$r = preg_replace_callback( '/>([^<>]{1,400})</u', fn( $m ) => '>' . ww_word_swap( $m[1], $json ) . '<', $s ); if ( null === $r ) return $s;
		$q = $json ? '\\\\"' : '"'; $r2 = preg_replace_callback( '/( (?:placeholder|aria-label|data-order_button_text)=' . $q . ')([^"\\\\<>]{1,300})(' . $q . ')/u', fn( $m ) => $m[1] . ww_word_swap( $m[2], $json ) . $m[3], $r ); return $r2 ?? $r;
	};
	if ( $json ) return $do( $h );
	$parts = preg_split( '#(<script\b.*?</script>|<style\b.*?</style>|<textarea\b.*?</textarea>)#is', $h, -1, PREG_SPLIT_DELIM_CAPTURE ); if ( ! $parts ) return $h;
	foreach ( $parts as $i => $s ) if ( 0 === $i % 2 ) $parts[ $i ] = $do( $s ); return implode( '', $parts );
}
add_action( 'template_redirect', function () { if ( is_feed() || is_robots() || is_customize_preview() ) return; $m = ww_word_map(); if ( $m[0] || $m[1] ) ob_start( 'ww_words_out' ); }, -5 );
/** Words that the browser writes: a copy of the script with the new words, kept in uploads. */
function ww_js_url() {
	$m = ww_word_map(); $plain = ww_asset( 'ww.js' ); if ( ! $m[0] && ! $m[1] ) return $plain;
	$src = WW_DIR . '/assets/ww.js'; $u = wp_upload_dir( null, false ); $n = '/ww-words/ww-' . md5( WW_VER . filemtime( $src ) . wp_json_encode( $m ) ) . '.js'; if ( is_file( $u['basedir'] . $n ) ) return set_url_scheme( $u['baseurl'] . $n );
	$js = (string) file_get_contents( $src ); $safe = fn( $t ) => str_replace( array( '\\', "'", '"', '`', '$', '<', '>' ), array( '', '’', '”', '’', '', '', '' ), $t );
	foreach ( $m[0] as $a => $b ) { $r = preg_replace_callback( '/(?<=[\'`>])' . preg_quote( $a, '/' ) . '(\s?)(?=[\'`<]|\$\{)/u', fn( $x ) => $safe( $b ) . $x[1], $js ); if ( null !== $r ) $js = $r; }
	foreach ( ww_word_groups() as $g ) foreach ( $g[2] as $t ) if ( str_contains( $t, '#' ) ) { $rx = '/^' . str_replace( '\#', '(.{1,60}?)', preg_quote( $t, '/' ) ) . '$/u'; if ( ! isset( $m[1][ $rx ] ) ) continue; $b = $m[1][ $rx ];
		$r = preg_replace_callback( '/(?<=[\'`>])' . str_replace( '\#', '(\$\{(?:[^{}]|\{[^{}]*\})*\})', preg_quote( $t, '/' ) ) . '(?=[`<])/u', function ( $x ) use ( $b, $safe ) { $i = 0; return preg_replace_callback( '/#/', function () use ( $x, &$i ) { return $x[ ++$i ] ?? ''; }, $safe( $b ) ); }, $js ); if ( null !== $r ) $js = $r; }
	if ( ! wp_mkdir_p( $u['basedir'] . '/ww-words' ) ) return $plain; foreach ( glob( $u['basedir'] . '/ww-words/ww-*.js' ) ?: array() as $f ) if ( filemtime( $f ) < time() - 30 * DAY_IN_SECONDS ) wp_delete_file( $f );
	return false === file_put_contents( $u['basedir'] . $n, $js ) ? $plain : set_url_scheme( $u['baseurl'] . $n ); // phpcs:ignore
}
