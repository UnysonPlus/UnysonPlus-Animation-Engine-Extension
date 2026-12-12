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

if ( ! function_exists( 'sc_image_trail_render' ) ) {
	/** Renders the Image Trail element: an empty picture layer plus its settings as JSON for image-trail.js. */
	function sc_image_trail_render( $atts ) {
		$num = function ( $path, $default, $min, $max ) use ( $atts ) {
			$v = sc_get( $path, $atts, $default );
			return max( $min, min( $max, is_numeric( $v ) ? (float) $v : (float) $default ) );
		};
		$one = function ( $path, array $allowed ) use ( $atts ) {
			$v = (string) sc_get( $path, $atts, $allowed[0] );
			return in_array( $v, $allowed, true ) ? $v : $allowed[0];
		};

		$size = $num( 'img_size', 200, 60, 420 );
		$urls = array();
		foreach ( (array) sc_get( 'images', $atts, array() ) as $img ) {
			if ( ! is_array( $img ) ) { continue; }
			$src = ! empty( $img['attachment_id'] ) ? wp_get_attachment_image_url( (int) $img['attachment_id'], $size > 160 ? 'medium_large' : 'medium' ) : '';
			if ( ! $src && ! empty( $img['url'] ) ) { $src = $img['url']; }
			if ( $src ) { $urls[] = esc_url_raw( $src ); }
		}

		$config = array(
			'images'  => array_slice( $urls, 0, 30 ),
			'style'   => $one( 'style', array( 'pop', 'fade', 'drift', 'fall', 'spin', 'wipe' ) ),
			'spacing' => $num( 'spacing_px', 90, 30, 300 ),
			'stay'    => $num( 'stay', 1.2, 0.4, 4 ),
			'lean'    => $num( 'lean', 8, 0, 30 ),
			'auto'    => $one( 'auto', array( 'touch', 'always', 'never' ) ),
		);

		$section = sc_get( 'placement/mode', $atts, 'inline' ) === 'section';
		$shape   = $one( 'shape', array( 'original', 'square', 'portrait', 'landscape', 'circle' ) );
		$classes = 'sc-itrail sc-itrail--' . $shape . ' sc-itrail--' . $one( 'layer', array( 'behind', 'front' ) ) . ( $section ? ' sc-itrail--section' : '' );
		$classes .= sc_get( 'shadow', $atts, 'yes' ) !== 'no' ? ' sc-itrail--shadow' : '';

		$style = '--itrail-w:' . $size . 'px;--itrail-r:' . $num( 'radius', 10, 0, 60 ) . 'px;';
		$opacity = $num( 'opacity', 100, 10, 100 );
		if ( $opacity < 100 ) { $style .= '--itrail-o:' . ( $opacity / 100 ) . ';'; }
		if ( ! $section ) {
			$style .= '--itrail-h:' . max( 120, (int) sc_get( 'placement/inline/height', $atts, 520 ) ) . 'px;';
			$radius = (int) sc_get( 'placement/inline/rounded', $atts, 0 );
			if ( $radius > 0 ) { $style .= 'border-radius:' . $radius . 'px;'; }
		}
		if ( function_exists( 'sc_color_to_css' ) ) {
			if ( sc_get( 'background/mode', $atts, 'none' ) === 'color' ) {
				$style .= 'background:' . sc_color_to_css( sc_get( 'background/color/color', $atts, '' ), '#111614' ) . ';';
			}
			$ink = sc_color_to_css( sc_get( 'text_color', $atts, '' ), '' );
			if ( $ink !== '' ) { $style .= '--itrail-ink:' . $ink . ';'; }
		}

		if ( function_exists( 'sc_build_wrapper_attr' ) ) {
			$atts['base_class']       = 'image-trail';
			$atts['unique_id_prefix'] = 'image-trail-';
			$atts['css_class']        = trim( $classes . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
			$attr                     = sc_build_wrapper_attr( $atts );
		} else {
			$attr = array( 'class' => $classes );
		}
		$attr['style']            = ( ! empty( $attr['style'] ) ? rtrim( $attr['style'], ';' ) . ';' : '' ) . $style;
		$attr['data-image-trail'] = wp_json_encode( $config );

		$text = $section ? '' : trim( wp_strip_all_tags( (string) sc_get( 'text', $atts, '' ) ) );
		$tag  = $one( 'tag', array( 'h2', 'h1', 'h3', 'p' ) );

		return '<div ' . fw_attr_to_html( $attr ) . '>'
			. '<div class="sc-itrail__layer" aria-hidden="true"></div>'
			. ( $text !== '' ? '<' . $tag . ' class="sc-itrail__text">' . nl2br( esc_html( $text ) ) . '</' . $tag . '>' : '' )
			. '</div>';
	}
}

echo sc_image_trail_render( $atts ); // phpcs:ignore -- all output escaped above
