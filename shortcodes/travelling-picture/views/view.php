<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** @var array $atts */

$get = function ( $k, $d = '' ) use ( $atts ) { return isset( $atts[ $k ] ) && '' !== $atts[ $k ] ? $atts[ $k ] : $d; };
$num = function ( $k, $d, $min, $max ) use ( $get ) { return max( $min, min( $max, (float) $get( $k, $d ) ) ); };

$problem = '';
$zip     = function ( $key ) use ( $get, &$problem ) {
	$file = (array) $get( $key, array() );
	$id   = isset( $file['attachment_id'] ) ? (int) $file['attachment_id'] : 0;
	if ( ! $id || ! function_exists( 'upw_frame_zip_frames' ) ) { return array(); }
	$urls = upw_frame_zip_frames( $id );
	if ( is_wp_error( $urls ) ) { $problem = $urls->get_error_message(); return array(); }
	return $urls;
};
$frames = $zip( 'frames_zip' );
$n      = count( $frames );

// A picture's place in the film, 0 to 1: "57" (the first is 1) or "25%".
$share = function ( $v, $empty ) use ( $n ) {
	$v = trim( str_replace( ',', '.', (string) $v ) );
	if ( '' === $v || ! is_numeric( rtrim( $v, "% \t" ) ) ) { return $empty; }
	$s = '%' === substr( $v, -1 ) ? (float) $v / 100 : ( $n > 1 ? ( (float) $v - 1 ) / ( $n - 1 ) : 0 );
	return round( max( 0, min( 1, $s ) ), 5 );
};

$stops = array();
foreach ( (array) $get( 'stops', array() ) as $s ) {
	if ( ! is_array( $s ) ) { continue; }
	$val = function ( $k, $d ) use ( $s ) {
		$v = isset( $s[ $k ] ) ? str_replace( array( ',', '%' ), array( '.', '' ), trim( (string) $s[ $k ] ) ) : '';
		return is_numeric( $v ) ? round( (float) $v / 100, 4 ) : $d;
	};
	$d       = array( $val( 'x', 0.5 ), $val( 'y', 0.5 ), $val( 'size', 1 ) );
	$stops[] = array(
		's' => isset( $s['section'] ) ? trim( (string) $s['section'] ) : '',
		'a' => $val( 'at', 0 ),
		'n' => isset( $s['nudge'] ) ? (float) $s['nudge'] : 0,
		'f' => $share( isset( $s['picture'] ) ? $s['picture'] : '', 0 ),
		'd' => $d,
		'p' => array( $val( 'x_phone', $d[0] ), $val( 'y_phone', $d[1] ), $val( 'size_phone', $d[2] ) ),
		'o' => isset( $s['on'] ) && in_array( $s['on'], array( 'desktop', 'phone' ), true ) ? $s['on'] : 'all',
	);
}

if ( ! $frames || ! $stops ) {
	if ( fw_is_editor_context() ) {
		$say = $problem ? $problem : ( $frames ? __( 'Travelling Picture: add its stops on the Stops tab.', 'fw' ) : __( 'Travelling Picture: add a zip of pictures.', 'fw' ) );
		echo '<div class="sc-travel__empty" style="padding:1rem;text-align:center;color:#888;border:1px dashed #ccd;">' . esc_html( $say ) . '</div>';
	}
	return;
}

$arrive  = $zip( 'arrive_zip' );
$from    = $num( 'arrive_from', 100, 0, 100 ) / 100;
$arrives = $arrive || $from < 1;

$rgb   = array( 255, 244, 230 );
$color = (string) $get( 'steam_color', '#fff4e6' );
if ( preg_match( '/^#([0-9a-f]{6})$/i', $color, $m ) ) {
	$rgb = array_map( 'hexdec', str_split( $m[1], 2 ) );
} elseif ( preg_match( '/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i', $color, $m ) ) {
	$rgb = array( (int) $m[1], (int) $m[2], (int) $m[3] );
}

$cfg = array(
	'frames'  => $frames,
	'phone'   => $zip( 'phone_zip' ),
	'arrive'  => $arrive,
	'arriveP' => $arrive ? $zip( 'arrive_phone_zip' ) : array(),
	'arrives' => $arrives,
	'from'    => $from,
	'time'    => $num( 'arrive_time', 1.75, 0.3, 6 ),
	'stops'   => $stops,
	'smooth'  => 'no' !== $get( 'smooth', 'yes' ),
	'bob'     => $num( 'bob', 6, 0, 40 ),
	'steam'   => 'yes' === $get( 'steam', 'no' ) ? array(
		'until' => $share( $get( 'steam_until' ), 9 ),
		'rgb'   => implode( ',', $rgb ),
		'y'     => $num( 'steam_y', 20, -50, 60 ) / 100,
		'w'     => $num( 'steam_width', 26, 4, 90 ) / 100,
	) : false,
	'alt'     => (string) $get( 'alt' ),
);

$atts['css_class'] = trim( 'sc-travel ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
$wrap = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['data-travel'] = wp_json_encode( $cfg );

// Without JavaScript: the first picture, in its first place, on the first screen.
$first = $stops[0]['d'];
$still = 'left:' . ( $first[0] * 100 ) . '%;top:' . ( $first[1] * 100 ) . 'vh;height:min(' . round( $first[2] * 72, 1 ) . 'vw,' . round( $first[2] * 106, 1 ) . 'vh)';
echo '<div ' . fw_attr_to_html( $wrap ) . '>'
	. '<noscript><img class="sc-travel__still" src="' . esc_url( $frames[0] ) . '" alt="' . esc_attr( $cfg['alt'] ) . '" style="' . esc_attr( $still ) . '"></noscript>'
	. '</div>';
if ( $arrives ) {
	echo upw_arrival_script(); // words that wait for the arrival can hide from the very first paint
}
