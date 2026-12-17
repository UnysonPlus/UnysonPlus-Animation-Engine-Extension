<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Passes on a Strap — frontend render: a plain list of cards. hanging-badge.js hangs them on their strap.
 *
 * @var array $atts
 */

require_once dirname( dirname( __DIR__ ) ) . '/hanging-badge/views/parts.php';

$items = array_values(
	array_filter(
		is_array( $atts['items'] ?? null ) ? $atts['items'] : array(),
		function ( $i ) {
			return is_array( $i ) && '' !== trim( ( $i['title'] ?? '' ) . ( $i['text'] ?? '' ) . ( $i['small'] ?? '' ) );
		}
	)
);
$n     = count( $items );
if ( ! $n ) {
	return;
}

$cols = array( (int) upw_hang_num( $atts, 'cols', 6, 1, 8 ), (int) upw_hang_num( $atts, 'cols_tablet', 3, 1, 6 ), (int) upw_hang_num( $atts, 'cols_phone', 2, 1, 3 ) );
$size = array(
	upw_hang_num( $atts, 'card_width', 184, 100, 360 ),
	upw_hang_num( $atts, 'card_height', 250, 100, 480 ),
	upw_hang_num( $atts, 'card_width_phone', 156, 90, 300 ),
	upw_hang_num( $atts, 'card_height_phone', 220, 90, 420 ),
);
$tag  = in_array( $atts['heading'] ?? 'h3', array( 'h2', 'h3', 'h4', 'p' ), true ) ? $atts['heading'] : 'h3';

$style  = sprintf( '--hp-w3:%spx;--hp-h3:%spx;--hp-w1:%spx;--hp-h1:%spx;', $size[0], $size[1], $size[2], $size[3] );
$style .= sprintf( '--hp-r3:%d;--hp-r2:%d;--hp-r1:%d;', ceil( $n / $cols[0] ), ceil( $n / $cols[1] ), ceil( $n / $cols[2] ) );
$style .= upw_hang_surface( '--hp', '', $atts['texture'] ?? '', $atts['texture_blend'] ?? 'overlay' );
foreach ( array( 'hole_color' => '--hg-hole', 'strap_color' => '--hg-strap', 'strap_ink' => '--hg-ink' ) as $key => $var ) {
	$c = upw_hang_color( $atts[ $key ] ?? '' );
	if ( '' !== $c ) {
		$style .= $var . ':' . $c . ';';
	}
}

$atts['css_class'] = trim( 'sc-hang sc-hang--passes ' . (string) ( $atts['css_class'] ?? '' ) );
$wrap              = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']     = $style . ( $wrap['style'] ?? '' );
$wrap['data-hang'] = wp_json_encode( array( 'cols' => $cols, 'strap' => trim( (string) ( $atts['strap_text'] ?? '' ) ) ) );
// phpcs:disable WordPress.Security.EscapeOutput -- every value below is escaped where it is made.
?>
<div <?php echo fw_attr_to_html( $wrap ); ?>>
	<div class="sc-hang__line">
		<svg class="sc-hang__straps" aria-hidden="true" focusable="false"></svg>
		<ul class="sc-hang__list" role="list">
			<?php
			foreach ( $items as $item ) :
				$bg  = upw_hang_color( $item['color'] ?? '' );
				$ink = upw_hang_color( $item['ink'] ?? '' );
				$css = ( '' !== $bg ? '--hp-bg:' . $bg . ';' : '' ) . ( '' !== $ink ? '--hp-ink:' . $ink . ';' : '' );
				?>
				<li class="sc-hang__pass"<?php echo $css ? ' style="' . esc_attr( $css ) . '"' : ''; ?>><i aria-hidden="true"></i><div class="sc-hang__tag">
					<?php if ( '' !== trim( (string) ( $item['title'] ?? '' ) ) ) : ?><<?php echo $tag; ?> class="sc-hang__title"><?php echo esc_html( $item['title'] ); ?></<?php echo $tag; ?>><?php endif; ?>
					<?php if ( '' !== trim( (string) ( $item['text'] ?? '' ) ) ) : ?><p><?php echo nl2br( esc_html( trim( $item['text'] ) ), false ); ?></p><?php endif; ?>
					<?php if ( '' !== trim( (string) ( $item['small'] ?? '' ) ) ) : ?><span><?php echo esc_html( $item['small'] ); ?></span><?php endif; ?>
				</div></li>
			<?php endforeach; ?>
		</ul>
	</div>
</div><?php echo upw_hang_boot(); ?>
