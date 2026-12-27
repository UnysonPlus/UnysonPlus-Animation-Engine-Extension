<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** @var array $atts */

if ( ! function_exists( 'sc_get' ) ) {
	function sc_get( $path, $atts, $default = '' ) {
		if ( function_exists( 'fw_akg' ) ) {
			$v = fw_akg( $path, $atts, null );
			if ( $v !== null ) {
				return $v;
			}
		}
		return $default;
	}
}

if ( ! function_exists( 'sc_webgl_object_render' ) ) {
	/** Renders the WebGL Object shortcode, resolving the style preset, image URL, and HEX colors for the Three.js config. */
	function sc_webgl_object_render( $atts ) {
		$preset      = sc_get( 'style_preset/preset', $atts, 'glass' );
		$preset_opts = sc_get( 'style_preset/' . $preset, $atts, array() );
		if ( ! is_array( $preset_opts ) ) {
			$preset_opts = array();
		}

		// Image Distortion shader: resolve the uploaded image to a URL the JS can load
		// (the `upload` option stores an array with a 'url'). Mirrors poster handling.
		if ( in_array( $preset, array( 'image_distort', 'image_particles' ), true ) && isset( $preset_opts['image'] ) && is_array( $preset_opts['image'] ) ) {
			$preset_opts['imageUrl'] = ! empty( $preset_opts['image']['url'] ) ? esc_url_raw( $preset_opts['image']['url'] ) : '';
		}

		// Image effects (Fluid / Ripple / Halftone image): a picture and/or a video. The picture's alt text
		// labels the element, and the picture doubles as the still fallback (no WebGL) when no poster is set.
		$fx_alt  = '';
		$fx_img  = '';
		$is_fx   = in_array( $preset, array( 'image_fluid', 'image_smear', 'image_ripple', 'image_halftone' ), true );
		if ( $is_fx ) {
			$img = isset( $preset_opts['image'] ) && is_array( $preset_opts['image'] ) ? $preset_opts['image'] : array();
			$vid = isset( $preset_opts['video'] ) && is_array( $preset_opts['video'] ) ? $preset_opts['video'] : array();
			$fx_img = ! empty( $img['url'] ) ? esc_url_raw( $img['url'] ) : '';
			$preset_opts['imageUrl'] = $fx_img;
			$preset_opts['videoUrl'] = ! empty( $vid['url'] ) ? esc_url_raw( $vid['url'] ) : '';
			if ( ! empty( $img['attachment_id'] ) ) {
				$fx_alt = trim( (string) get_post_meta( (int) $img['attachment_id'], '_wp_attachment_image_alt', true ) );
			}
			unset( $preset_opts['image'], $preset_opts['video'] );
		}

		// Image Transition shader + Image Tunnel scene: resolve the multi-upload list to a plain array of
		// URLs the JS loads (cross-fades, or lines the tunnel).
		if ( in_array( $preset, array( 'image_transition', 'image_tunnel', 'gallery_dolly', 'product_orbit' ), true ) && isset( $preset_opts['images'] ) && is_array( $preset_opts['images'] ) ) {
			$urls = array();
			foreach ( $preset_opts['images'] as $img ) {
				if ( is_array( $img ) && ! empty( $img['url'] ) ) { $urls[] = esc_url_raw( $img['url'] ); }
			}
			$preset_opts['imageUrls'] = $urls;
		}

		// Product Orbit with a 3D model: hand the JS the model's address plus where to fetch the glTF loader
		// (loaded only when a model is set) and the Draco decoder Model Viewer already ships.
		if ( $preset === 'product_orbit' ) {
			$model = isset( $preset_opts['model'] ) && is_array( $preset_opts['model'] ) ? $preset_opts['model'] : array();
			unset( $preset_opts['model'] );
			if ( ! empty( $model['url'] ) ) {
				$ae_ext = fw_ext( 'animation-engine' );
				$preset_opts['modelUrl'] = esc_url_raw( $model['url'] );
				if ( $ae_ext ) {
					$preset_opts['gltfLoader'] = esc_url_raw( $ae_ext->get_declared_URI( '/shortcodes/webgl-object/static/js/vendor/webgl-gltf.min.js' ) . '?ver=' . $ae_ext->manifest->get_version() );
					/** Filters the folder (ending in /) holding draco_wasm_wrapper.js + draco_decoder.wasm for WebGL Object's Product Orbit model. */
					$preset_opts['draco'] = esc_url_raw( apply_filters( 'fw_shortcode_webgl_draco_location', $ae_ext->get_declared_URI( '/shortcodes/model-viewer/static/js/vendor/draco/' ) ) );
				}
			}
		}

		// Colors use the preset selector (predefined-colors-color-picker-compact).
		// Resolve to a HEX — Three.js / the data-config can't read a CSS var — falling
		// back to the defaults. Legacy plain-string saves pass straight through.
		$color_a = function_exists( 'sc_color_to_css' )
			? sc_color_to_css( sc_get( 'color_a', $atts, '' ), '#6aa6ff', true )
			: (string) sc_get( 'color_a', $atts, '#6aa6ff' );
		$color_b = function_exists( 'sc_color_to_css' )
			? sc_color_to_css( sc_get( 'color_b', $atts, '' ), '#b388ff', true )
			: (string) sc_get( 'color_b', $atts, '#b388ff' );
		$background = (string) sc_get( 'background', $atts, 'gradient' );
		$bg_color   = function_exists( 'sc_color_to_css' )
			? sc_color_to_css( sc_get( 'bg_color', $atts, '' ), '#0b0f1a', true )
			: (string) sc_get( 'bg_color', $atts, '#0b0f1a' );
		// Placement is a multi-picker: placement/mode + (inline) placement/inline/height.
		$display_mode = sc_get( 'placement/mode', $atts, 'inline' ) === 'background' ? 'background' : 'inline';

		$config = array(
			'preset'          => (string) $preset,
			'presetOpts'      => $preset_opts,
			'scale'           => (float) sc_get( 'scale', $atts, 1 ),
			'colorA'          => $color_a,
			'colorB'          => $color_b,
			'background'      => $background,
			'bgColor'         => $bg_color,
			'autoRotate'      => (float) sc_get( 'auto_rotate', $atts, 0.3 ),
			'noiseAmount'     => (float) sc_get( 'noise_amount', $atts, 0.45 ),
			'noiseSpeed'      => (float) sc_get( 'noise_speed', $atts, 0.5 ),
			'scrollLink'      => sc_get( 'scroll_link', $atts, 'yes' ) === 'yes',
			'pointerFollow'   => sc_get( 'pointer_follow', $atts, 'yes' ) === 'yes',
			'pointerStrength' => (float) sc_get( 'pointer_strength', $atts, 0.5 ),
			'parallax'        => (float) sc_get( 'parallax', $atts, 0.3 ),
			'quality'         => (string) sc_get( 'quality', $atts, 'auto' ),
			'dprCap'          => (float) sc_get( 'dpr_cap', $atts, 2 ),
		);

		$poster     = sc_get( 'poster', $atts, array() );
		$poster_url = ( is_array( $poster ) && ! empty( $poster['url'] ) ) ? $poster['url'] : '';
		if ( $poster_url === '' && $is_fx && $fx_img !== '' ) {
			$poster_url = $fx_img;
		}

		// Height lives under the inline placement. In background mode it's unused —
		// the parent Section's Min Height sizes the canvas.
		$height = trim( (string) sc_get( 'placement/inline/height', $atts, '520' ) );

		// Inline CSS vars: height + palette (also a CSS gradient fallback before JS / without WebGL).
		$style = '';
		if ( $display_mode !== 'background' && $height !== '' && is_numeric( $height ) ) {
			$style .= '--webgl-h:' . (int) $height . 'px;';
		}
		$style .= '--webgl-a:' . esc_attr( $color_a ) . ';--webgl-b:' . esc_attr( $color_b ) . ';';
		if ( $background === 'solid' ) {
			$style .= '--webgl-bg:' . esc_attr( $bg_color ) . ';';
		}

		$classes = array(
			'fw-webgl',
			'fw-webgl--' . sanitize_html_class( $preset ),
			'fw-webgl--bg-' . sanitize_html_class( $background ),
		);
		if ( $display_mode === 'background' ) {
			$classes[] = 'fw-webgl--background';
		}

		// Wrapper attributes (Advanced-tab id/class + animations) via the shared helper.
		if ( function_exists( 'sc_build_wrapper_attr' ) ) {
			$atts['base_class']       = 'webgl';
			$atts['unique_id_prefix'] = 'webgl-';
			$atts['css_class']        = trim( implode( ' ', $classes ) . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
			$attr = sc_build_wrapper_attr( $atts );
		} else {
			$attr = array( 'class' => implode( ' ', $classes ) );
		}

		$attr['style'] = ( isset( $attr['style'] ) && $attr['style'] !== '' ? rtrim( $attr['style'], ';' ) . ';' : '' ) . $style;
		$attr['data-webgl']  = '1';
		if ( $display_mode === 'background' ) {
			$attr['data-webgl-bg'] = '1';
		}
		$attr['data-config'] = wp_json_encode( $config );
		if ( $is_fx && $fx_alt !== '' ) {
			$attr['role']       = 'img';
			$attr['aria-label'] = $fx_alt;
		}

		$html  = '<div ' . fw_attr_to_html( $attr ) . '>';
		$html .= '<div class="fw-webgl__canvas" aria-hidden="true"></div>';
		if ( $poster_url !== '' ) {
			$html .= '<img class="fw-webgl__poster" src="' . esc_url( $poster_url ) . '" alt="" loading="lazy" />';
		}
		$html .= '</div>';

		return $html;
	}
}

echo sc_webgl_object_render( $atts );
