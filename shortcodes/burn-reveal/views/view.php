<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Burn Reveal — frontend render.
 *
 * Plain headings, photos and buttons that read as a stack of full-screen scenes. burn-reveal.js turns them
 * into the fire; without it (no WebGL, reduced motion, no JavaScript) the stack is what people get.
 *
 * @var array $atts
 */

$scenes = array();
foreach ( (array) ( $atts['scenes'] ?? array() ) as $s ) {
	if ( ! is_array( $s ) ) {
		continue;
	}
	$id       = (int) ( $s['image']['attachment_id'] ?? 0 );
	$src      = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
	$s['src'] = '' !== $src ? $src : (string) ( $s['image']['url'] ?? '' );
	$s['alt'] = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
	$scenes[] = $s;
}
if ( ! $scenes ) {
	if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
		echo '<div class="sc-burn__empty">' . esc_html__( 'Burn Reveal: add a scene to see it.', 'fw' ) . '</div>';
	}
	return;
}

$scroll = 'pointer' !== ( $atts['play'] ?? 'scroll' ) && count( $scenes ) > 1;
$length = max( 60, min( 250, (int) ( $atts['length'] ?? 130 ) ) );
$yes    = function ( $k ) use ( $atts ) {
	return 'no' !== ( $atts[ $k ] ?? 'yes' ) ? '1' : '0';
};
$color  = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( $atts['color'] ?? '', '' ) : '';
$first  = 'h1' === ( $atts['title_tag'] ?? 'h2' ) ? 'h1' : 'h2';
$class  = 'sc-burn' . ( $scroll ? ' sc-burn--scroll' : '' );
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

printf(
	'<div%s class="%s" data-play="%s" data-pointer="%s" data-embers="%s" data-ignite="%s" style="--burn-n:%d;--burn-len:%d%s">',
	$extra, // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	esc_attr( $class ),
	$scroll ? 'scroll' : 'pointer',
	esc_attr( $yes( 'pointer' ) ),
	esc_attr( $yes( 'embers' ) ),
	esc_attr( $yes( 'ignite' ) ),
	count( $scenes ) - 1,
	$length, // phpcs:ignore WordPress.Security.EscapeOutput -- int
	$color ? ';--burn-color:' . esc_attr( $color ) : ''
);
echo '<div class="sc-burn__stage"><canvas class="sc-burn__fire" aria-hidden="true"></canvas>';
foreach ( $scenes as $i => $s ) {
	$tag   = 0 === $i ? $first : 'h2';
	$title = wp_kses( (string) ( $s['title'] ?? '' ), array( 'br' => array() ) );
	echo '<div class="sc-burn__scene' . ( '' === $s['src'] ? ' sc-burn__scene--coal' : '' ) . '">';
	if ( '' !== $s['src'] ) {
		echo '<img class="sc-burn__photo" src="' . esc_url( $s['src'] ) . '" alt="' . esc_attr( $s['alt'] ) . '" decoding="async"' . ( 0 === $i ? '' : ' fetchpriority="low"' ) . '>';
	}
	echo '<div class="sc-burn__text">';
	if ( '' !== $title ) {
		echo "<$tag class=\"sc-burn__title\">$title</$tag>"; // phpcs:ignore WordPress.Security.EscapeOutput -- kses above
	}
	$more = '';
	if ( '' !== trim( (string) ( $s['text'] ?? '' ) ) ) {
		$more .= wpautop( wp_kses_post( $s['text'] ) );
	}
	if ( '' !== trim( (string) ( $s['btn_text'] ?? '' ) ) ) {
		$more .= '<a class="btn btn-primary btn-lg" href="' . esc_url( (string) ( $s['btn_link'] ?? '' ) ) . '">' . esc_html( $s['btn_text'] ) . '</a>';
	}
	if ( '' !== $more ) {
		echo '<div class="sc-burn__more">' . $more . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	}
	echo '</div></div>';
}
if ( $scroll ) {
	echo '<span class="sc-burn__fuse" aria-hidden="true"></span>';
}
echo '</div></div>';
