<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** @var array $atts */

$get = function ( $k, $d = '' ) use ( $atts ) { return isset( $atts[ $k ] ) && '' !== $atts[ $k ] ? $atts[ $k ] : $d; };

$follow = in_array( $get( 'follow' ), array( 'sequence', 'story', 'section', 'page' ), true ) ? $get( 'follow' ) : 'section';
$time   = 'time' === $get( 'format' );
$points = array();
foreach ( (array) $get( 'points', array() ) as $p ) {
	if ( ! is_array( $p ) || ! isset( $p['value'] ) ) { continue; }
	$v = trim( (string) $p['value'] );
	if ( $time ) {
		if ( ! preg_match( '/^(\d{1,2})[:.h](\d{2})$/', $v, $m ) ) { continue; }
		$n = (int) $m[1] * 60 + (int) $m[2];
	} else {
		if ( ! is_numeric( str_replace( ',', '.', $v ) ) ) { continue; }
		$n = (float) str_replace( ',', '.', $v );
	}
	$points[] = array( max( 0, min( 100, (float) ( isset( $p['at'] ) ? $p['at'] : 0 ) ) ) / 100, $n );
}
usort( $points, function ( $a, $b ) { return $a[0] < $b[0] ? -1 : ( $a[0] > $b[0] ? 1 : 0 ); } );
if ( ! $points ) {
	if ( fw_is_editor_context() ) {
		echo '<div class="sc-count__empty" style="padding:1rem;color:#888;border:1px dashed #ccd;">' . esc_html__( 'Scroll Counter: add a value (a number, or a time such as 05:50).', 'fw' ) . '</div>';
	}
	return;
}
// Decimals: as many as the values are written with.
$dec = 0;
if ( ! $time ) {
	foreach ( (array) $get( 'points', array() ) as $p ) {
		if ( is_array( $p ) && preg_match( '/[.,](\d+)$/', trim( (string) $p['value'] ), $m ) ) { $dec = max( $dec, min( 3, strlen( $m[1] ) ) ); }
	}
}
$first = $time
	? sprintf( '%02d:%02d', floor( $points[0][1] / 60 ) % 24, $points[0][1] % 60 )
	: number_format( $points[0][1], $dec, '.', '' );

$cfg = array(
	'follow' => $follow,
	'time'   => $time,
	'dec'    => $dec,
	'step'   => 'step' === $get( 'between' ),
	'points' => $points,
	'from'   => (float) $get( 'show_from', 0 ) / 100,
	'to'     => (float) $get( 'show_to', 100 ) / 100,
);
$tag   = in_array( $get( 'tag' ), array( 'div', 'p', 'h2', 'h3' ), true ) ? $get( 'tag' ) : 'div';
$size  = (int) $get( 'size', 0 );
$phone = (int) $get( 'size_phone', 0 );
$color = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( $get( 'color', '' ), '' ) : '';
$style = ( $size ? '--count-size:' . $size . ';' : '' ) . ( $phone ? '--count-size-phone:' . $phone . ';' : '' ) . ( $color ? 'color:' . $color . ';' : '' );
$fades = $cfg['from'] > 0 || $cfg['to'] < 1;

$atts['css_class'] = trim( 'sc-count' . ( $size ? ' sc-count--sized' : '' ) . ( 'no' !== $get( 'even_digits', 'yes' ) ? ' sc-count--even' : '' ) . ( $fades ? ' sc-count--fades' : '' ) . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
$wrap = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']       = $style . ( ! empty( $wrap['style'] ) ? $wrap['style'] : '' );
$wrap['data-count']  = wp_json_encode( $cfg );
if ( 'no' !== $get( 'hidden', 'yes' ) ) { $wrap['aria-hidden'] = 'true'; }

$pre = (string) $get( 'prefix' );
$suf = (string) $get( 'suffix' );
echo '<' . $tag . ' ' . fw_attr_to_html( $wrap ) . '>'
	. ( '' !== $pre ? '<span class="sc-count__pre">' . esc_html( $pre ) . '</span> ' : '' )
	. '<span class="sc-count__num">' . esc_html( $first ) . '</span>'
	. ( '' !== $suf ? ' <span class="sc-count__suf">' . esc_html( $suf ) . '</span>' : '' )
	. '</' . $tag . '>';
