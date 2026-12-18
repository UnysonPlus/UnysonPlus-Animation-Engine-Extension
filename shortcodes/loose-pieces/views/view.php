<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** @var array $atts */

$get = function ( $k, $d = '' ) use ( $atts ) { return isset( $atts[ $k ] ) && '' !== $atts[ $k ] ? $atts[ $k ] : $d; };
$num = function ( $k, $d, $min, $max ) use ( $get ) { return max( $min, min( $max, (float) $get( $k, $d ) ) ); };

$sheet = (array) $get( 'sheet', array() );
$url   = ! empty( $sheet['attachment_id'] ) ? (string) wp_get_attachment_url( (int) $sheet['attachment_id'] ) : '';
if ( '' === $url && ! empty( $sheet['url'] ) ) { $url = (string) $sheet['url']; }
if ( '' === $url ) {
	if ( fw_is_editor_context() ) {
		echo '<div class="sc-loose__empty" style="padding:1rem;text-align:center;color:#888;border:1px dashed #ccd;">' . esc_html__( 'Loose Pieces: add a sheet of pieces.', 'fw' ) . '</div>';
	}
	return;
}

$places = array();
foreach ( (array) $get( 'places', array() ) as $p ) {
	if ( ! is_array( $p ) || empty( $p['section'] ) ) { continue; }
	$pct      = function ( $k, $d ) use ( $p ) { return max( 0, min( 100, (float) ( isset( $p[ $k ] ) ? $p[ $k ] : $d ) ) ) / 100; };
	$places[] = array( trim( (string) $p['section'] ), $pct( 'back', 60 ), $pct( 'front', 0 ) );
}
$avoid = trim( (string) $get( 'avoid' ) );
if ( '' === $avoid ) { $avoid = 'h2,h3,h4,p,li,dt,dd,table,form,.btn,button'; }
$burst = 'no' !== $get( 'burst', 'yes' );
$cfg   = array(
	'sheet'  => esc_url_raw( $url ),
	'cols'   => (int) $num( 'columns', 1, 1, 20 ),
	'rows'   => (int) $num( 'rows', 1, 1, 20 ),
	'kinds'  => (int) $num( 'kinds', 1, 1, 12 ),
	'burst'  => $burst,
	'bsize'  => $num( 'burst_size', 160, 40, 400 ),
	'count'  => array( (int) $num( 'back_count', 18, 0, 60 ), (int) $num( 'front_count', 6, 0, 20 ) ),
	'min'    => $num( 'back_min', 46, 10, 300 ),
	'max'    => $num( 'back_max', 108, 10, 400 ),
	'fsize'  => $num( 'front_size', 265, 40, 700 ),
	'blur'   => $num( 'front_blur', 5, 0, 15 ) / 100,
	'speed'  => $num( 'speed', 100, 0, 400 ) / 100,
	'push'   => 'no' !== $get( 'push', 'yes' ),
	'pcount' => $num( 'count_phone', 55, 0, 100 ) / 100,
	'psize'  => $num( 'size_phone', 65, 20, 100 ) / 100,
	'amount' => array( $num( 'back', 85, 0, 100 ) / 100, $num( 'front', 100, 0, 100 ) / 100 ),
	'places' => $places,
	'avoid'  => 'none' === strtolower( $avoid ) ? '' : $avoid,
	'gap'    => $num( 'avoid_gap', 46, 0, 200 ),
);

$atts['css_class'] = trim( 'sc-loose ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
$wrap = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['data-loose']  = wp_json_encode( $cfg );
$wrap['aria-hidden'] = 'true';

echo '<div ' . fw_attr_to_html( $wrap ) . '></div>';
if ( $burst ) {
	echo upw_arrival_script(); // words that wait for the arrival can hide from the very first paint
}
