<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Scroll Line — frontend render: the settings only. scroll-line.js finds the Line Stops on the page, works
 * out the route between them and draws it in one SVG over the content.
 *
 * @var array $atts
 */

$num = function ( $key, $default, $min, $max ) use ( $atts ) {
	$v = isset( $atts[ $key ] ) && '' !== $atts[ $key ] ? (float) $atts[ $key ] : $default;
	return max( $min, min( $max, $v ) );
};

$width = $num( 'width', 8, 1, 30 );
$data  = array(
	'width'  => array( $width, $num( 'width_tablet', 0, 0, 30 ) ?: $width, $num( 'width_phone', 5, 1, 20 ) ),
	'corner' => array( $num( 'corner', 90, 0, 200 ), $num( 'corner_phone', 32, 0, 100 ) ),
	'edge'   => array( $num( 'edge', 0, 0, 200 ), $num( 'edge_phone', 0, 0, 60 ) ),
	'begin'  => 'stop' === ( $atts['begin'] ?? 'edge' ) ? 'stop' : 'edge',
	'dot'    => 'yes' === ( $atts['dot'] ?? 'no' ),
	'intro'  => 'no' !== ( $atts['intro'] ?? 'yes' ),
	'pen'    => $num( 'pen', 56, 20, 90 ) / 100,
);

$color             = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( $atts['color'] ?? '', '' ) : '';
$atts['css_class'] = trim( 'sc-sline ' . (string) ( $atts['css_class'] ?? '' ) );
$wrap              = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']     = ( $color ? '--sl-color:' . $color . ';' : '' ) . ( $wrap['style'] ?? '' );
$wrap['data-line'] = wp_json_encode( $data );

$editor = function_exists( 'fw_is_editor_context' ) && fw_is_editor_context();
if ( $editor ) {
	$wrap['class'] .= ' is-edit';
}
?>
<div <?php echo fw_attr_to_html( $wrap ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the helper ?>><span class="sc-sline__label" aria-hidden="true"><?php esc_html_e( 'Scroll Line: joins the Line Stops on this page', 'fw' ); ?></span></div>
