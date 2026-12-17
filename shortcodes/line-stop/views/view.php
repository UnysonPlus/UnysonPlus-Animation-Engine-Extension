<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Line Stop — frontend render: the space the shape takes, with the shape itself as a still drawing. The
 * Scroll Line's script hides the drawing and draws it as part of the one line; without the script (or without
 * a Scroll Line on the page) the drawing shows.
 *
 * @var array $atts
 */

require_once dirname( __DIR__ ) . '/shapes.php';

$shapes = upw_line_stop_shapes();
$shape  = (string) ( $atts['shape'] ?? 'heart' );
$kind   = 'shape';
$h      = 400;
if ( 'line' === $shape ) {
	$kind = 'line';
	$h    = 10;
	$d    = 'M0 5L400 5';
} elseif ( 'pulse' === $shape ) {
	$kind = 'pulse';
	$h    = 40;
	$d    = 'M0 32L8 32L12 26L16 32L21 32L24 36L30 1L37 39L41 32L400 32';
} elseif ( 'custom' === $shape ) {
	$kind = 'custom';
	// Path data only: commands, numbers and separators.
	$d = trim( preg_replace( '/[^MmLlHhVvCcSsQqTtAaZz0-9eE+\-.,\s]/', '', (string) ( $atts['path'] ?? '' ) ) );
	if ( '' === $d ) {
		if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
			echo '<div class="sc-lstop__empty">' . esc_html__( 'Line Stop: paste the path of your own shape.', 'fw' ) . '</div>';
		}
		return;
	}
} else {
	$s = isset( $shapes[ $shape ] ) ? $shapes[ $shape ] : $shapes['heart'];
	$h = (int) $s[1];
	$d = $s[2];
}

$target = trim( (string) ( $atts['target'] ?? '' ) );
$align  = in_array( $atts['align'] ?? 'center', array( 'left', 'center', 'right' ), true ) ? $atts['align'] : 'center';
$size   = max( 0, min( 1200, (int) ( $atts['size'] ?? 0 ) ) );

$atts['css_class'] = trim( 'sc-lstop sc-lstop--' . $kind . ' sc-lstop--' . $align . ( '' !== $target ? ' sc-lstop--away' : '' ) . ' ' . (string) ( $atts['css_class'] ?? '' ) );
$wrap              = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']     = ( $size ? '--ls-size:' . $size . 'px;' : '' )
	. '--ls-phone:' . max( 20, min( 100, (int) ( $atts['size_phone'] ?? 80 ) ) ) . '%;' . ( $wrap['style'] ?? '' );
$wrap['data-stop'] = wp_json_encode( array(
	'kind'   => $kind,
	'flip'   => 'yes' === ( $atts['flip'] ?? 'no' ),
	'enter'  => 'edge' === ( $atts['enter'] ?? 'auto' ) ? 'edge' : 'auto',
	'leave'  => 'edge' === ( $atts['leave'] ?? 'auto' ) ? 'edge' : 'auto',
	'target' => $target,
) );
$wrap['aria-hidden'] = 'true';
if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
	$wrap['class'] .= ' is-still';
}
$flip = 'yes' === ( $atts['flip'] ?? 'no' ) ? ' style="transform:scaleX(-1)"' : '';
?>
<div <?php echo fw_attr_to_html( $wrap ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the helper ?>><noscript><style>.sc-lstop__art{visibility:visible!important}</style></noscript><svg class="sc-lstop__art" viewBox="0 0 400 <?php echo (int) $h; ?>"<?php echo 'line' === $kind || 'pulse' === $kind ? ' preserveAspectRatio="none"' : ''; ?><?php echo $flip; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text ?>><path d="<?php echo esc_attr( $d ); ?>" vector-effect="non-scaling-stroke"/></svg></div>
