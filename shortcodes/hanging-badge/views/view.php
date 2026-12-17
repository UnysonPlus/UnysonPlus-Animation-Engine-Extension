<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Hanging Badge — frontend render. Both sides are real text in the page; without the script they stand next to
 * each other, with it hanging-badge.js makes one card of them and hangs it up.
 *
 * @var array $atts
 */

require_once __DIR__ . '/parts.php';

$text  = function ( $key ) use ( $atts ) {
	return trim( (string) ( $atts[ $key ] ?? '' ) );
};
$lines = function ( $value ) {
	return nl2br( esc_html( trim( (string) $value ) ), false );
};

$name      = $text( 'name' );
$back_name = '' !== $text( 'back_name' ) ? $text( 'back_name' ) : $name;
$rows      = array_filter(
	is_array( $atts['rows'] ?? null ) ? $atts['rows'] : array(),
	function ( $r ) {
		return is_array( $r ) && '' !== trim( ( $r['label'] ?? '' ) . ( $r['value'] ?? '' ) );
	}
);

$w  = array( upw_hang_num( $atts, 'width', 350, 160, 560 ), upw_hang_num( $atts, 'width_tablet', 300, 140, 460 ), upw_hang_num( $atts, 'width_phone', 236, 120, 320 ) );
$h  = array( upw_hang_num( $atts, 'height', 0, 0, 1200 ), upw_hang_num( $atts, 'height_phone', 0, 0, 900 ) );
$ns = upw_hang_num( $atts, 'name_size', 0, 0, 60 );

// 0 = as large as fits: a guess by the number of letters, corrected by the script once the font is there.
$guess = function ( $s ) {
	$n = function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
	return round( min( 46, 87 / max( 1, $n * .66 ) ), 1 );
};

$style = sprintf( '--hb-w3:%spx;--hb-w2:%spx;--hb-w1:%spx;', $w[0], $w[1], $w[2] );
if ( $h[0] ) {
	$style .= '--hb-h3:' . $h[0] . 'px;';
}
if ( $h[1] ) {
	$style .= '--hb-h1:' . $h[1] . 'px;';
}
$style .= '--hb-name:' . ( $ns ? $ns : $guess( $name ) ) . ';--hb-name-back:' . ( $ns ? $ns : $guess( $back_name ) ) . ';';
$style .= upw_hang_surface( '--hb-f', $atts['front_color'] ?? '', $atts['front_image'] ?? '', $atts['front_blend'] ?? 'overlay' );
$style .= upw_hang_surface( '--hb-b', $atts['back_color'] ?? '', $atts['back_image'] ?? '', $atts['back_blend'] ?? 'overlay' );
$style .= upw_hang_surface( '--hb-p', $atts['photo_bg'] ?? '', $atts['photo_bg_image'] ?? '', 'normal' );
foreach ( array( 'front_ink' => '--hb-f-ink', 'back_ink' => '--hb-b-ink', 'hole_color' => '--hg-hole', 'strap_color' => '--hg-strap', 'strap_ink' => '--hg-ink' ) as $key => $var ) {
	$c = upw_hang_color( $atts[ $key ] ?? '' );
	if ( '' !== $c ) {
		$style .= $var . ':' . $c . ';';
	}
}

$turn = '' !== $text( 'turn_label' ) ? $text( 'turn_label' ) : __( 'Turn the badge over', 'fw' );
$back = '' !== $text( 'back_label' ) ? $text( 'back_label' ) : __( 'Back to the front', 'fw' );
$pos  = in_array( $atts['button_pos'] ?? 'center', array( 'left', 'right' ), true ) ? $atts['button_pos'] : 'center';
$tab  = in_array( $atts['button_pos_tablet'] ?? '', array( 'left', 'center', 'right' ), true ) ? $atts['button_pos_tablet'] : $pos;

$data = array(
	'w'     => $w,
	'place' => upw_hang_num( $atts, 'place', 50, 10, 90 ) / 100,
	'strap' => $text( 'strap_text' ),
	'name'  => $ns,
	'turn'  => $turn,
	'back'  => $back,
);
if ( 'yes' === ( $atts['scroll_turn'] ?? 'no' ) ) {
	$data['at']  = upw_hang_num( $atts, 'scroll_at', 50, 10, 300 ) / 100;
	$data['min'] = upw_hang_num( $atts, 'scroll_min', 861, 0, 1400 );
}

$img   = '';
$photo = is_array( $atts['photo'] ?? null ) ? $atts['photo'] : array();
$alt   = ! empty( $photo['alt'] ) ? $photo['alt'] : '';
if ( ! empty( $photo['attachment_id'] ) ) {
	$alt = $alt ? $alt : trim( (string) get_post_meta( (int) $photo['attachment_id'], '_wp_attachment_image_alt', true ) );
	$img = wp_get_attachment_image( (int) $photo['attachment_id'], 'large', false, array( 'alt' => $alt ? $alt : $name, 'loading' => 'eager', 'sizes' => $w[0] . 'px', 'draggable' => 'false' ) );
}
if ( ! $img && ! empty( $photo['url'] ) ) {
	$img = '<img src="' . esc_url( $photo['url'] ) . '" alt="' . esc_attr( $alt ? $alt : $name ) . '" draggable="false">';
}

$atts['css_class'] = trim( 'sc-hang sc-hang--badge sc-hang--btn-' . $pos . ' sc-hang--tab-' . $tab . ' ' . (string) ( $atts['css_class'] ?? '' ) );
$wrap              = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']     = $style . ( $wrap['style'] ?? '' );
$wrap['data-hang'] = wp_json_encode( $data );
$left              = $text( 'left' );
$right             = $text( 'right' );
// phpcs:disable WordPress.Security.EscapeOutput -- every value below is escaped where it is made.
?>
<div <?php echo fw_attr_to_html( $wrap ); ?>>
	<div class="sc-hang__stage">
		<svg class="sc-hang__straps" aria-hidden="true" focusable="false"></svg>
		<div class="sc-hang__wall" aria-hidden="true"></div>
		<div class="sc-hang__body">
			<div class="sc-hang__card">
				<div class="sc-hang__side sc-hang__side--front">
					<div class="sc-hang__photo"><?php echo $img; ?></div>
					<?php if ( '' !== $name ) : ?><div class="sc-hang__name"><span><?php echo esc_html( $name ); ?></span></div><?php endif; ?>
					<?php if ( '' !== $left . $right ) : ?><div class="sc-hang__role"><span><?php echo $lines( $left ); ?></span><span><?php echo $lines( $right ); ?></span></div><?php endif; ?>
				</div>
				<div class="sc-hang__side sc-hang__side--back">
					<?php if ( '' !== $back_name ) : ?><div class="sc-hang__name"><span><?php echo esc_html( $back_name ); ?></span></div><?php endif; ?>
					<div class="sc-hang__info">
						<?php if ( '' !== $text( 'back_line' ) ) : ?><p><?php echo esc_html( $text( 'back_line' ) ); ?></p><?php endif; ?>
						<?php if ( $rows ) : ?><dl><?php foreach ( $rows as $r ) : ?><div><dt><?php echo esc_html( $r['label'] ?? '' ); ?></dt><dd><?php echo $lines( $r['value'] ?? '' ); ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
					</div>
				</div>
			</div>
			<svg class="sc-hang__metal" viewBox="0 0 64 78" aria-hidden="true" focusable="false"></svg>
		</div>
	</div>
	<button type="button" class="sc-hang__turn"><?php echo esc_html( $turn ); ?></button>
</div><?php echo upw_hang_boot(); ?>
