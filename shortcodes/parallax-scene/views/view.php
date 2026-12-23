<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Parallax Scene — frontend render.
 *
 * @var array $atts
 *
 * A .fw-parallax-scene wrapper (in-flow / fixed / sticky) holding absolutely-anchored layers. Each layer
 * nests four elements so its four transform sources never fight:
 *   .fw-ps-layer  → ANCHOR (left/right/top/bottom + width + z + a static centering translate)
 *     .fw-ps-move → PARALLAX (scripts.js writes transform on scroll/pointer)
 *       .fw-ps-sway → IDLE SWAY (a CSS keyframe transform)
 *         .fw-ps-enter → ENTRANCE (a CSS transition; scripts.js adds .is-in on view)
 *           <img>
 * scripts.js drives the parallax + entrance; all state is data-attrs + CSS. Honours reduce-motion.
 */

// One of a list of choices, or the default when the value is missing or unknown.
$pick = function ( $arr, $key, array $choices, $default ) {
	$v = isset( $arr[ $key ] ) ? (string) $arr[ $key ] : $default;
	return in_array( $v, $choices, true ) ? $v : $default;
};

$layers    = ( isset( $atts['layers'] ) && is_array( $atts['layers'] ) ) ? $atts['layers'] : array();
$placement = $pick( $atts, 'placement', array( 'in_flow', 'fixed_bottom', 'sticky' ), 'in_flow' );
$height    = preg_replace( '/[^0-9a-z.%()+\-\s]/i', '', (string) ( $atts['height'] ?? '60vh' ) );
$source    = $pick( $atts, 'source', array( 'scroll', 'pointer', 'both', 'none' ), 'scroll' );
$intensity = max( 0, min( 240, (int) ( $atts['intensity'] ?? 60 ) ) );
$pass      = ( $atts['pass_clicks'] ?? 'yes' ) === 'yes';
$hold      = max( 1, min( 6, (float) ( $atts['hold'] ?? 2.5 ) ) ); // 'sticky' only: runway = viewport height × hold.

if ( ! $layers ) { return; }

$pinned = ( 'sticky' === $placement );
$vp_h   = '' !== $height ? $height : ( $pinned ? '100vh' : '60vh' );

// PINNED (Kage-style): a TALL outer runway holds a position:sticky inner viewport, so the scene pins
// full-screen and HOLDS while you scroll the runway, then releases + dissolves. Non-pinned scenes put
// the layers straight in the scene box (its height IS the scene height).
$scene_style = 'height:' . ( $pinned ? 'calc(' . $vp_h . ' * ' . rtrim( rtrim( sprintf( '%.3f', $hold ), '0' ), '.' ) . ')' : $vp_h ) . ';';
if ( $pass ) { $scene_style .= 'pointer-events:none;'; }

// Let the wrapper-attribute filters stamp their data (the Live Editor's data-fw-item-id, which makes the
// scene selectable in the editor canvas; Visitor Insights' element id). class/style stay our own.
$extra = '';
$wa    = apply_filters( 'sc_build_wrapper_attr', array(), $atts );
if ( is_array( $wa ) ) {
	foreach ( $wa as $k => $v ) {
		if ( in_array( $k, array( 'class', 'style' ), true ) || ! is_scalar( $v ) || ! preg_match( '/^[a-z][a-z0-9_-]*$/i', (string) $k ) ) { continue; }
		$extra .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
	}
}

// Words layers are real text for search engines and screen readers, so the scene is only hidden from screen
// readers when it holds nothing but pictures; otherwise each picture layer is hidden on its own.
$has_words = false;
foreach ( $layers as $L ) {
	if ( is_array( $L ) && 'text' === ( $L['kind'] ?? 'image' ) && '' !== trim( (string) ( $L['text'] ?? '' ) ) ) { $has_words = true; break; }
}

echo '<div' . $extra . ' class="fw-parallax-scene ps--' . esc_attr( $placement ) . ( $has_words ? ' ps--has-words' : '' ) . '" data-source="' . esc_attr( $source ) . '" data-intensity="' . esc_attr( (string) $intensity ) . '" style="' . esc_attr( $scene_style ) . '"' . ( $has_words ? '' : ' aria-hidden="true"' ) . '>';

if ( $pinned ) { echo '<div class="fw-ps-viewport" style="height:' . esc_attr( $vp_h ) . ';">'; }

foreach ( $layers as $L ) {
	if ( ! is_array( $L ) ) { continue; }
	$is_words = ( 'text' === ( $L['kind'] ?? 'image' ) );
	$url      = ( isset( $L['image']['url'] ) ) ? (string) $L['image']['url'] : '';
	$words    = trim( (string) ( $L['text'] ?? '' ) );
	if ( $is_words ? ( '' === $words ) : ( '' === $url ) ) { continue; }

	$h   = $pick( $L, 'h_anchor', array( 'left', 'center', 'right', 'stretch' ), 'center' );
	$v   = $pick( $L, 'v_anchor', array( 'bottom', 'center', 'top' ), 'bottom' );
	$ox  = (float) ( $L['offset_x'] ?? 0 );
	$oy  = (float) ( $L['offset_y'] ?? 0 );
	$w   = max( 5, min( 140, (float) ( $L['width'] ?? 40 ) ) );
	$z   = max( 0, min( 20, (int) ( $L['z'] ?? 1 ) ) );
	$op  = max( 0, min( 100, (int) ( $L['opacity'] ?? 100 ) ) );
	$flip = ( $L['flip'] ?? 'no' ) === 'yes';

	$depth    = max( 0, min( 100, (int) ( $L['depth'] ?? 30 ) ) );
	$entrance = $pick( $L, 'entrance', array( 'none', 'up', 'down', 'left', 'right', 'fade', 'scale' ), 'up' );
	$exit     = ( isset( $L['exit'] ) && in_array( $L['exit'], array( 'auto', 'none', 'up', 'down', 'left', 'right', 'fade', 'scale' ), true ) ) ? $L['exit'] : 'auto';
	// 'auto' = leave the way it entered; a layer with no entrance has nothing to reverse → no exit.
	$exit_dir = ( 'auto' === $exit ) ? $entrance : $exit;
	$delay    = max( 0, min( 2000, (int) ( $L['delay'] ?? 0 ) ) );
	$sway     = $pick( $L, 'sway', array( 'none', 'sway', 'bob', 'drift' ), 'none' );
	$sway_amt = max( 0, min( 12, (float) ( $L['sway_amt'] ?? 3 ) ) );

	// ANCHOR positioning + a static centering translate (kept off the motion elements).
	$ls  = 'z-index:' . $z . ';';
	$cx  = '0px'; $cy = '0px';
	if ( 'stretch' === $h ) { $ls .= 'left:0;right:0;width:100%;'; }
	else {
		$ls .= 'width:' . rtrim( rtrim( (string) $w, '0' ), '.' ) . '%;';
		if ( 'left' === $h )       { $ls .= 'left:' . $ox . '%;'; }
		elseif ( 'right' === $h )  { $ls .= 'right:' . ( -$ox ) . '%;'; }
		else { $ls .= 'left:calc(50% + ' . $ox . '%);'; $cx = '-50%'; }
	}
	if ( 'bottom' === $v )     { $ls .= 'bottom:' . $oy . '%;'; }
	elseif ( 'top' === $v )    { $ls .= 'top:' . $oy . '%;'; }
	else { $ls .= 'top:calc(50% + ' . $oy . '%);'; $cy = '-50%'; }
	if ( '-50%' !== $cx || '-50%' !== $cy ) { $ls .= 'transform:translate(' . $cx . ',' . $cy . ');'; }
	if ( 100 !== $op ) { $ls .= 'opacity:' . ( $op / 100 ) . ';'; }

	$sway_cls   = ( 'none' !== $sway ) ? ' ps-sway ps-sway--' . $sway : '';
	$sway_style = ( 'none' !== $sway ) ? ' style="--ps-sway:' . esc_attr( (string) $sway_amt ) . '"' : '';

	$enter_cls = 'fw-ps-enter ps-enter--' . $entrance;
	if ( 'none' !== $exit_dir ) { $enter_cls .= ' ps-exit--' . $exit_dir; }
	$exit_attr = ( 'none' === $exit_dir ) ? ' data-exit="none"' : '';

	if ( $is_words ) {
		// Sized in container units (1cqw = 1% of the scene's width), so the words keep their place between the
		// pictures, which are sized by the scene's width too. vw first, for a browser without container units.
		$tag    = $pick( $L, 'text_tag', array( 'h1', 'h2', 'h3', 'p' ), 'h2' );
		$size   = max( 2, min( 40, (float) ( $L['text_size'] ?? 12 ) ) );
		$weight = $pick( $L, 'text_weight', array( '300', '400', '500', '600', '700', '800', '900' ), '800' );
		$align  = $pick( $L, 'text_align', array( 'left', 'center', 'right' ), 'center' );
		$font   = ( 'body' === ( $L['text_font'] ?? 'heading' ) ) ? 'var(--font-body, inherit)' : 'var(--font-heading, inherit)';
		$space  = max( -10, min( 30, (float) ( $L['text_spacing'] ?? 0 ) ) ) / 100;
		$colour = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( $L['text_color'] ?? '', '' ) : '';
		$ws     = 'font-size:' . $size . 'vw;font-size:calc(' . $size . ' * 1cqw);font-weight:' . $weight . ';text-align:' . $align
			. ';font-family:' . $font . ';color:' . ( '' !== $colour ? $colour : '#fff' ) . ';'
			. ( 0.0 !== $space ? 'letter-spacing:' . $space . 'em;' : '' )
			. ( 'uppercase' === ( $L['text_case'] ?? 'none' ) ? 'text-transform:uppercase;' : '' );
		$inner  = '<' . $tag . ' class="fw-ps-words" style="' . esc_attr( $ws ) . '">' . nl2br( esc_html( $words ), false ) . '</' . $tag . '>';
	} else {
		$inner = '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async" class="' . ( $flip ? 'ps-flip' : '' ) . '">';
	}

	echo '<div class="fw-ps-layer' . ( $is_words ? ' fw-ps-layer--words' : '' ) . '" style="' . esc_attr( $ls ) . '"' . ( $has_words && ! $is_words ? ' aria-hidden="true"' : '' ) . '>'
		. '<div class="fw-ps-move" data-depth="' . esc_attr( (string) $depth ) . '">'
		. '<div class="fw-ps-sway' . esc_attr( $sway_cls ) . '"' . $sway_style . '>'
		. '<div class="' . esc_attr( $enter_cls ) . '" data-delay="' . esc_attr( (string) $delay ) . '"' . $exit_attr . '>'
		. $inner
		. '</div></div></div></div>';
}

if ( $pinned ) { echo '</div>'; } // .fw-ps-viewport

echo '</div>';
