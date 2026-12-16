<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** @var array $atts */

if ( ! function_exists( 'sc_get' ) ) {
	function sc_get( $path, $atts, $default = '' ) {
		if ( function_exists( 'fw_akg' ) ) {
			$v = fw_akg( $path, $atts, null );
			if ( $v !== null ) { return $v; }
		}
		return $default;
	}
}

/** Resolve the ordered list of frame URLs from either source. */
if ( ! function_exists( 'sc_seq_frames' ) ) {
	function sc_seq_frames( $atts ) {
		$source = sc_get( 'frames_source/source', $atts, 'upload' );
		$urls   = array();

		if ( $source === 'pattern' ) {
			$pattern = trim( (string) sc_get( 'frames_source/pattern/url_pattern', $atts, '' ) );
			$count   = (int) sc_get( 'frames_source/pattern/count', $atts, 0 );
			$start   = (int) sc_get( 'frames_source/pattern/start', $atts, 1 );
			$pad     = (int) sc_get( 'frames_source/pattern/pad', $atts, 0 );
			if ( $pattern !== '' && strpos( $pattern, '%d' ) !== false && $count > 0 && $count <= 2000 ) {
				for ( $i = 0; $i < $count; $i++ ) {
					$n   = $start + $i;
					$num = $pad > 0 ? str_pad( (string) $n, $pad, '0', STR_PAD_LEFT ) : (string) $n;
					$urls[] = esc_url_raw( str_replace( '%d', $num, $pattern ) );
				}
			}
		} elseif ( $source === 'zip' ) {
			$zip    = (array) sc_get( 'frames_source/zip/file', $atts, array() );
			$zip_id = isset( $zip['attachment_id'] ) ? (int) $zip['attachment_id'] : 0;
			if ( ! $zip_id || ! function_exists( 'upw_frame_zip_frames' ) ) { return array(); }
			return upw_frame_zip_frames( $zip_id ); // URLs, or a WP_Error saying what is wrong with the zip
		} else {
			$frames = sc_get( 'frames_source/upload/frames', $atts, array() );
			if ( is_array( $frames ) ) {
				foreach ( $frames as $img ) {
					if ( ! is_array( $img ) ) { continue; }
					$url = '';
					$id  = isset( $img['attachment_id'] ) ? (int) $img['attachment_id'] : 0;
					if ( $id ) {
						$src = wp_get_attachment_image_src( $id, 'full' );
						if ( $src && ! empty( $src[0] ) ) { $url = $src[0]; }
					}
					if ( $url === '' && ! empty( $img['url'] ) ) { $url = $img['url']; }
					if ( $url !== '' ) { $urls[] = esc_url_raw( $url ); }
				}
			}
		}
		return array_values( array_filter( $urls ) );
	}
}

$frames = sc_seq_frames( $atts );

$mode   = (string) sc_get( 'mode', $atts, 'pin' );
if ( ! in_array( $mode, array( 'pin', 'inview', 'auto', 'drag' ), true ) ) { $mode = 'pin'; }
$fit    = sc_get( 'fit', $atts, 'cover' ) === 'contain' ? 'contain' : 'cover';
$dir    = sc_get( 'direction', $atts, 'forward' ) === 'reverse' ? 'reverse' : 'forward';
$pinlen = max( 1, min( 6, (int) sc_get( 'pin_length', $atts, 2 ) ) );
$height = max( 160, (int) sc_get( 'height', $atts, 520 ) );
$bg     = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( sc_get( 'bg', $atts, '' ), '#0b0f1a' ) : '#0b0f1a';

$problem = '';
if ( is_wp_error( $frames ) ) {
	$problem = $frames->get_error_message();
	$frames  = array();
}
if ( empty( $frames ) ) {
	if ( fw_is_editor_context() ) {
		echo '<div class="sc-seq__empty" style="padding:2rem;text-align:center;color:#888;border:1px dashed #ccd;border-radius:8px;">'
			. esc_html( $problem !== '' ? $problem : __( 'Image Sequence — add frames (a zip, uploads or a URL pattern) to preview.', 'fw' ) ) . '</div>';
	}
	return;
}

$data  = ' data-seq-frames="' . esc_attr( wp_json_encode( $frames ) ) . '"';
$data .= ' data-seq-mode="' . esc_attr( $mode ) . '"';
$data .= ' data-seq-fit="' . esc_attr( $fit ) . '"';
$data .= ' data-seq-dir="' . esc_attr( $dir ) . '"';
if ( 'yes' === sc_get( 'smooth', $atts, 'no' ) && in_array( $mode, array( 'pin', 'inview' ), true ) ) {
	$data .= ' data-seq-smooth="yes"';
}
// A lighter set for phones. A zip that cannot be read is simply not used: phones then get the main frames.
$phone    = (array) sc_get( 'phone_frames', $atts, array() );
$phone_id = isset( $phone['attachment_id'] ) ? (int) $phone['attachment_id'] : 0;
if ( $phone_id && function_exists( 'upw_frame_zip_frames' ) ) {
	$phone_urls = upw_frame_zip_frames( $phone_id );
	if ( is_array( $phone_urls ) && $phone_urls ) {
		$data .= ' data-seq-phone="' . esc_attr( wp_json_encode( $phone_urls ) ) . '"';
	}
}
// The still picture: for reduced motion (the script reads the attribute) and without JavaScript.
$still = (string) sc_get( 'still_frame', $atts, '' );
if ( in_array( $still, array( 'first', 'middle', 'last' ), true ) ) {
	$data .= ' data-seq-still="' . esc_attr( $still ) . '"';
}
$still_i  = 'last' === $still ? count( $frames ) - 1 : ( 'middle' === $still ? (int) floor( ( count( $frames ) - 1 ) / 2 ) : 0 );
$still_i  = 'reverse' === $dir ? count( $frames ) - 1 - $still_i : $still_i;
$noscript = '<noscript><img class="sc-seq__still" src="' . esc_url( $frames[ $still_i ] ) . '" alt=""' . ( 'contain' === $fit ? ' style="object-fit:contain"' : '' ) . '></noscript>';
if ( 'auto' === $mode ) {
	$data .= ' data-seq-fps="' . esc_attr( (string) max( 4, min( 60, (int) sc_get( 'fps', $atts, 24 ) ) ) ) . '"';
	$data .= ' data-seq-loop="' . ( 'pingpong' === sc_get( 'loop', $atts, 'loop' ) ? 'pingpong' : 'loop' ) . '"';
}
if ( 'drag' === $mode ) {
	$data .= ' data-seq-wrap="' . ( 'no' === sc_get( 'wrap', $atts, 'yes' ) ? 'no' : 'yes' ) . '"';
	$data .= ' tabindex="0" role="img" aria-roledescription="' . esc_attr__( '360° viewer', 'fw' ) . '" aria-label="' . esc_attr__( 'Drag, swipe or use the arrow keys to turn', 'fw' ) . '"';
}

$classes = 'pin' === $mode ? 'sc-seq sc-seq--pin' : 'sc-seq sc-seq--inview' . ( 'inview' !== $mode ? ' sc-seq--' . $mode : '' );
$base_style = 'pin' === $mode ? '--seq-screens:' . ( $pinlen + 1 ) . ';' : 'height:' . $height . 'px;';
$base_style .= '--seq-bg:' . $bg . ';';
// The shared wrapper: CSS ID and class, custom CSS, position (Advanced tab) and the Effects tab.
$atts['css_class'] = trim( $classes . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
$wrap = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style'] = $base_style . ( ! empty( $wrap['style'] ) ? $wrap['style'] : '' );

if ( $mode === 'pin' ) {
	echo '<div ' . fw_attr_to_html( $wrap ) . $data . '>'
		. '<div class="sc-seq__pin"><canvas class="sc-seq__canvas"></canvas>' . $noscript . '</div>'
		. '</div>';
} else {
	echo '<div ' . fw_attr_to_html( $wrap ) . $data . '>'
		. '<canvas class="sc-seq__canvas"></canvas>' . $noscript
		. '</div>';
}
