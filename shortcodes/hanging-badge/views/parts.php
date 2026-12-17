<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** Small helpers shared by Hanging Badge and Passes on a Strap. */

if ( ! function_exists( 'upw_hang_color' ) ) {
	function upw_hang_color( $value ) {
		return function_exists( 'sc_color_to_css' ) ? (string) sc_color_to_css( $value, '' ) : ( is_string( $value ) ? $value : '' );
	}

	/** Style declarations for one surface: its colour, its tiling picture and how the two mix. */
	function upw_hang_surface( $prefix, $color, $image, $blend ) {
		$css   = '';
		$color = upw_hang_color( $color );
		$url   = is_array( $image ) && ! empty( $image['url'] ) ? esc_url_raw( $image['url'] ) : '';
		if ( '' !== $color ) {
			$css .= $prefix . '-bg:' . $color . ';';
		}
		if ( '' !== $url ) {
			$css .= $prefix . '-img:url("' . str_replace( array( '"', '\\' ), '', $url ) . '");';
			$css .= $prefix . '-mix:' . ( in_array( $blend, array( 'normal', 'multiply' ), true ) ? $blend : 'overlay' ) . ';';
		}
		return $css;
	}

	function upw_hang_num( $atts, $key, $default, $min, $max ) {
		$v = isset( $atts[ $key ] ) && '' !== $atts[ $key ] ? (float) $atts[ $key ] : $default;
		return max( $min, min( $max, $v ) );
	}

	/** Turns the live view on before the first paint, and off again if the script never comes. */
	function upw_hang_boot() {
		return '<script>(function(s){var e=s.previousElementSibling;e.classList.add("is-live");setTimeout(function(){e.classList.contains("is-ready")||e.classList.remove("is-live")},6000)})(document.currentScript)</script>';
	}
}
