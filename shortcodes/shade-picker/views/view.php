<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Shade Picker — frontend render.
 *
 * Prints the real photo, every shade's name, text and button, and the colour buttons. shade-picker.js recolours the
 * photo on a canvas over it; without WebGL the photo and the plain list of shades remain.
 *
 * @var array $atts
 */

$pic = function ( $v ) {
	$v   = is_array( $v ) ? $v : array();
	$id  = (int) ( $v['attachment_id'] ?? 0 );
	$src = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	return array(
		'id'  => $src ? $id : 0,
		'src' => $src ? (string) $src[0] : (string) ( $v['url'] ?? '' ),
		'w'   => $src ? (int) $src[1] : 0,
		'h'   => $src ? (int) $src[2] : 0,
	);
};
$css = function ( $v ) {
	return function_exists( 'sc_color_to_css' ) ? (string) sc_color_to_css( $v, '' ) : ( is_string( $v ) ? $v : '' );
};
$num = function ( $k, $default, $min, $max ) use ( $atts ) {
	$v = $atts[ $k ] ?? $default;
	return max( $min, min( $max, is_numeric( $v ) ? (float) $v : $default ) );
};

$shades = array_values( array_filter( (array) ( $atts['shades'] ?? array() ), 'is_array' ) );
$photo  = $pic( $atts['image'] ?? array() );
$mask   = $pic( $atts['mask'] ?? array() );
if ( '' === $photo['src'] || ! $shades ) {
	if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
		echo '<div class="sc-shade__empty">' . esc_html__( 'Shade Picker: add a photo, a mask and some shades to see it.', 'fw' ) . '</div>';
	}
	return;
}

$photo2 = $pic( $atts['image2'] ?? array() );
$mask2  = $pic( $atts['mask2'] ?? array() );
$clip   = '';
if ( '' !== $photo2['src'] && ! empty( $atts['clip'] ) && is_array( $atts['clip'] ) ) {
	$clip = ! empty( $atts['clip']['attachment_id'] ) ? (string) wp_get_attachment_url( (int) $atts['clip']['attachment_id'] ) : '';
	$clip = '' !== $clip ? $clip : (string) ( $atts['clip']['url'] ?? '' );
}
$w      = $photo['w'] ? $photo['w'] : 1600;
$h      = $photo['h'] ? $photo['h'] : 900;
$over   = 'beside' !== ( $atts['layout'] ?? 'over' );
$start  = (int) $num( 'start', 1, 1, count( $shades ) ) - 1;
$tag    = (string) ( $atts['name_tag'] ?? 'h2' );
$tag    = in_array( $tag, array( 'h1', 'h2', 'h3', 'p' ), true ) ? $tag : 'h2';

// "left, top, width, height" in % of the photo.
$spots = array();
foreach ( $shades as $i => $s ) {
	if ( preg_match_all( '/\d+(?:\.\d+)?/', (string) ( $s['spot'] ?? '' ), $m ) && 4 === count( $m[0] ) ) {
		$spots[ $i ] = $m[0];
	}
}

$pw  = $num( 'phone_w', 70, 30, 100 ) / 100;
$cfg = array(
	'over'   => $over,
	'ratio'  => $h / $w,
	'mask'   => $mask['src'],
	'image2' => $photo2['src'],
	'set2'   => $photo2['id'] ? (string) wp_get_attachment_image_srcset( $photo2['id'], 'full' ) : '',
	'mask2'  => $mask2['src'],
	'clip'   => $clip,
	'clipTo' => is_numeric( $atts['clip_to'] ?? '' ) ? (float) $atts['clip_to'] : 0,
	'back'   => is_numeric( $atts['clip_back'] ?? '' ) ? (float) $atts['clip_back'] : 0,
	'src'    => $css( $atts['source'] ?? '' ),
	'srcBg'  => $css( $atts['source_bg'] ?? '' ),
	'start'  => $start,
	'fx'     => $num( 'focus_x', 50, 0, 100 ) / 100,
	'fm'     => $num( 'focus_m', $num( 'focus_x', 50, 0, 100 ), 0, 100 ) / 100,
	'fy'     => $num( 'focus_y', 50, 0, 100 ) / 100,
	'pw'     => $pw,
	// The slice of the photo shown on a phone never runs past its edges.
	'px'     => max( $pw / 2, min( 1 - $pw / 2, $num( 'phone_x', 50, 0, 100 ) / 100 ) ),
	'speed'  => (int) $num( 'speed', 850, 200, 2000 ),
	'field'  => (string) ( $atts['field'] ?? '' ),
	'shades' => array(),
);
foreach ( $shades as $s ) {
	$cfg['shades'][] = array(
		'name'  => wp_strip_all_tags( (string) ( $s['name'] ?? '' ) ),
		'color' => $css( $s['color'] ?? '' ),
		'bg'    => $css( $s['bg'] ?? '' ),
		'ink'   => $css( $s['ink'] ?? '' ),
	);
}

$valign = (string) ( $atts['valign'] ?? 'middle' );
$class  = 'sc-shade sc-shade--' . ( $over ? 'over' : 'beside' )
	. ( $over && 'no' !== ( $atts['fill'] ?? 'yes' ) ? ' sc-shade--fill' : '' )
	. ' sc-shade--' . ( 'left' === ( $atts['side'] ?? '' ) ? 'left' : 'right' )
	. ' sc-shade--' . ( in_array( $valign, array( 'top', 'bottom' ), true ) ? $valign : 'middle' )
	. ( $spots && 'always' !== ( $atts['swatches'] ?? 'auto' ) ? ' sc-shade--spots' : '' );
foreach ( preg_split( '/\s+/', (string) ( $atts['css_class'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
	$class .= ' ' . sanitize_html_class( $c );
}

// Let the wrapper filters stamp their data (the Live Editor's item id, among others).
$extra = '';
foreach ( (array) apply_filters( 'sc_build_wrapper_attr', array(), $atts ) as $k => $v ) {
	if ( ! in_array( $k, array( 'class', 'style' ), true ) && is_scalar( $v ) && preg_match( '/^[a-z][a-z0-9_-]*$/i', (string) $k ) ) {
		$extra .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
	}
}

$style = '--shade-h:' . $num( 'height', 100, 50, 100 )
	. ';--shade-tw:' . $num( 'text_w', 28, 15, 50 )
	. ';--shade-ratio:' . round( $h / $w, 5 )
	. ';--shade-fx:' . ( $cfg['fx'] * 100 ) . '%'
	. ';--shade-fm:' . ( $cfg['fm'] * 100 ) . '%'
	. ';--shade-fy:' . ( $cfg['fy'] * 100 ) . '%'
	. ';--shade-pw:' . $cfg['pw']
	. ';--shade-px:' . $cfg['px'];
if ( $over && '' !== $cfg['shades'][ $start ]['bg'] ) {
	$style .= ';--shade-bg:' . $cfg['shades'][ $start ]['bg'];
}
$sizes = $over ? '(max-aspect-ratio: 1/1) ' . round( 100 / $pw ) . 'vw, 100vw' : '(max-width: 767px) 100vw, 60vw';

echo '<div' . $extra . ' class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '" data-shade="' . esc_attr( wp_json_encode( $cfg ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput -- $extra escaped above

echo '<div class="sc-shade__media"><div class="sc-shade__crop">';
if ( $photo['id'] ) {
	echo wp_get_attachment_image( $photo['id'], 'full', false, array( 'class' => 'sc-shade__photo', 'sizes' => $sizes, 'decoding' => 'async' ) );
} else {
	echo '<img class="sc-shade__photo" src="' . esc_url( $photo['src'] ) . '" alt="" decoding="async">';
}
echo '</div><canvas class="sc-shade__canvas" aria-hidden="true"></canvas>';
if ( $spots ) {
	echo '<div class="sc-shade__spots" hidden>';
	foreach ( $spots as $i => $p ) {
		printf(
			'<button type="button" class="sc-shade__spot" data-i="%d" aria-label="%s" style="left:%s%%;top:%s%%;width:%s%%;height:%s%%">%s</button>',
			(int) $i,
			esc_attr( $cfg['shades'][ $i ]['name'] ),
			esc_attr( $p[0] ),
			esc_attr( $p[1] ),
			esc_attr( $p[2] ),
			esc_attr( $p[3] ),
			'no' !== ( $atts['labels'] ?? 'yes' ) ? '<span aria-hidden="true">' . esc_html( $cfg['shades'][ $i ]['name'] ) . '</span>' : ''
		);
	}
	echo '</div>';
}
echo '</div>';

echo '<div class="sc-shade__info"><div class="sc-shade__cards">';
foreach ( $shades as $i => $s ) {
	$t = $i === $start ? $tag : 'p';
	echo '<div class="sc-shade__card' . ( $i === $start ? ' is-on' : '' ) . '"' . ( '' !== $cfg['shades'][ $i ]['color'] ? ' style="' . esc_attr( '--c:' . $cfg['shades'][ $i ]['color'] ) . '"' : '' ) . '>';
	echo "<$t class=\"sc-shade__name\"><span>" . esc_html( $cfg['shades'][ $i ]['name'] ) . "</span></$t>"; // phpcs:ignore WordPress.Security.EscapeOutput -- $t is whitelisted
	if ( '' !== trim( (string) ( $s['text'] ?? '' ) ) ) {
		echo '<div class="sc-shade__text">' . wpautop( wp_kses_post( $s['text'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- kses
	}
	if ( '' !== trim( (string) ( $s['btn_text'] ?? '' ) ) ) {
		echo '<a class="btn btn-primary sc-shade__buy" href="' . esc_url( (string) ( $s['btn_link'] ?? '' ) ) . '">' . esc_html( $s['btn_text'] ) . '</a>';
	}
	echo '</div>';
}
echo '</div>';

echo '<div class="sc-shade__swatches" role="group" aria-label="' . esc_attr__( 'Shades', 'fw' ) . '">';
foreach ( $cfg['shades'] as $i => $s ) {
	printf(
		'<button type="button" class="sc-shade__swatch" data-i="%d" aria-pressed="%s" aria-label="%s" title="%s"%s></button>',
		(int) $i,
		$i === $start ? 'true' : 'false',
		esc_attr( $s['name'] ),
		esc_attr( $s['name'] ),
		'' !== $s['color'] ? ' style="' . esc_attr( '--c:' . $s['color'] ) . '"' : ''
	);
}
echo '</div>';

if ( '' !== $photo2['src'] ) {
	$go   = trim( (string) ( $atts['go_text'] ?? '' ) );
	$back = trim( (string) ( $atts['back_text'] ?? '' ) );
	printf(
		'<button type="button" class="btn btn-primary sc-shade__toggle" data-go="%1$s" data-back="%2$s" hidden>%1$s</button>',
		esc_attr( '' !== $go ? $go : __( 'Try it on', 'fw' ) ),
		esc_attr( '' !== $back ? $back : __( 'Back', 'fw' ) )
	);
}
echo '<span class="sc-shade__say" aria-live="polite"></span></div></div>';
