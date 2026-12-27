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

if ( ! function_exists( 'sc_particle_effects_render' ) ) {
	/** Renders the Particle Effects element: a canvas layer plus its settings as JSON for particle-effects.js. */
	function sc_particle_effects_render( $atts ) {
		$effects = array( 'vortex', 'halo', 'dandelion', 'filaments', 'storm', 'embers', 'words', 'path', 'logo' );
		$effect  = (string) sc_get( 'effect/style', $atts, 'vortex' );
		if ( ! in_array( $effect, $effects, true ) ) { $effect = 'vortex'; }

		$num = function ( $path, $default, $min, $max ) use ( $atts ) {
			$v = sc_get( $path, $atts, $default );
			return max( $min, min( $max, is_numeric( $v ) ? (float) $v : (float) $default ) );
		};
		// A canvas can't read a CSS variable: presets are resolved to a hex.
		$hex = function ( $path, $default ) use ( $atts ) {
			return function_exists( 'sc_color_to_css' ) ? sc_color_to_css( sc_get( $path, $atts, '' ), $default, true ) : $default;
		};

		$scroll = (string) sc_get( 'scroll', $atts, 'none' );
		$config = array(
			'effect' => $effect,
			'amount' => $num( 'amount', 100, 20, 200 ) / 100,
			'size'   => $num( 'size', 1, 0.4, 3 ),
			'speed'  => $num( 'speed', 1, 0, 3 ),
			'colors' => array( $hex( 'color_a', '#e9fff6' ), $hex( 'color_b', '#2ad38b' ), $hex( 'color_c', '#00b295' ) ),
			'glow'   => sc_get( 'glow', $atts, 'yes' ) !== 'no',
			'scroll' => in_array( $scroll, array( 'spin', 'scatter' ), true ) ? $scroll : 'none',
		);

		$pointer = (string) sc_get( 'pointer/mode', $atts, 'push' );
		if ( in_array( $pointer, array( 'push', 'pull', 'swirl' ), true ) ) {
			$config['pointer'] = $pointer;
			$config['radius']  = $num( 'pointer/' . $pointer . '/radius', 160, 40, 400 );
		}

		$p    = 'effect/' . $effect . '/';
		$text = '';
		$logo = null;
		switch ( $effect ) {
			case 'vortex':
				$config += array( 'arms' => (int) $num( $p . 'arms', 3, 1, 8 ), 'inflow' => $num( $p . 'inflow', 0.5, 0, 1 ), 'tilt' => $num( $p . 'tilt', 58, 0, 85 ) );
				break;
			case 'halo':
				$config += array( 'thickness' => $num( $p . 'thickness', 0.4, 0.05, 1 ), 'tilt' => $num( $p . 'tilt', 62, 0, 85 ) );
				break;
			case 'dandelion':
				$config['wind'] = $num( $p . 'wind', 0.5, 0, 1 );
				$config['gust'] = sc_get( $p . 'gust', $atts, 'yes' ) !== 'no';
				$config['gustPower'] = $num( $p . 'gust_strength', 0.6, 0.2, 1 );
				break;
			case 'filaments':
				$config += array( 'strands' => (int) $num( $p . 'strands', 50, 10, 120 ), 'spread' => $num( $p . 'spread', 0.6, 0.1, 1 ) );
				break;
			case 'embers':
				$dir           = (string) sc_get( $p . 'direction', $atts, 'up' );
				$config['dir'] = in_array( $dir, array( 'up', 'down', 'left', 'right' ), true ) ? $dir : 'up';
				break;
			case 'storm':
				$urls = array();
				foreach ( (array) sc_get( $p . 'images', $atts, array() ) as $img ) {
					if ( ! is_array( $img ) ) { continue; }
					// The pictures are small on screen: the medium size is plenty, and far lighter than the original.
					$src = ! empty( $img['attachment_id'] ) ? wp_get_attachment_image_url( (int) $img['attachment_id'], 'medium' ) : '';
					if ( ! $src && ! empty( $img['url'] ) ) { $src = $img['url']; }
					if ( $src ) { $urls[] = esc_url_raw( $src ); }
				}
				$config += array( 'images' => array_slice( $urls, 0, 40 ), 'imgSize' => $num( $p . 'img_size', 130, 40, 320 ), 'radiusPx' => $num( $p . 'radius', 10, 0, 60 ) );
				break;
			case 'path':
				$shape = (string) sc_get( $p . 'shape', $atts, 'wave' );
				$trail = (string) sc_get( $p . 'trail', $atts, 'grow' );
				// Only the characters of SVG path data: nothing else from the field reaches the page.
				$d = preg_replace( '/[^MmLlHhVvCcSsQqTtAaZz0-9eE.,\-\s]/', '', (string) sc_get( $p . 'custom', $atts, '' ) );
				$config += array(
					'shape' => in_array( $shape, array( 'wave', 'zigzag', 'loops', 'straight', 'custom' ), true ) ? $shape : 'wave',
					'turns' => (int) $num( $p . 'turns', 3, 1, 8 ),
					'swing' => $num( $p . 'swing', 30, 5, 45 ) / 100,
					'd'     => substr( trim( preg_replace( '/\s+/', ' ', $d ) ), 0, 4000 ),
					'trail' => $trail === 'comet' ? 'comet' : 'grow',
					'width' => $num( $p . 'width', 18, 2, 80 ),
					'ahead' => sc_get( $p . 'ahead', $atts, 'yes' ) !== 'no',
				);
				if ( $config['shape'] === 'custom' && $config['d'] === '' ) { $config['shape'] = 'wave'; }
				break;
			case 'logo':
				$pic  = (array) sc_get( $p . 'picture', $atts, array() );
				$pid  = (int) ( $pic['attachment_id'] ?? 0 );
				$src  = $pid ? wp_get_attachment_image_url( $pid, 'large' ) : '';
				if ( ! $src && ! empty( $pic['url'] ) ) { $src = $pic['url']; }
				$alt  = trim( (string) sc_get( $p . 'alt', $atts, '' ) );
				if ( '' === $alt && $pid ) { $alt = trim( (string) get_post_meta( $pid, '_wp_attachment_image_alt', true ) ); }
				$logo = array( 'src' => $src ? esc_url_raw( $src ) : '', 'alt' => $alt );
				$config += array(
					'logo'    => $logo['src'],
					'fit'     => $num( $p . 'fit', 70, 30, 95 ) / 100,
					'own'     => sc_get( $p . 'colours', $atts, 'own' ) !== 'theme',
				);
				break;
			case 'words':
				$text   = trim( wp_strip_all_tags( (string) sc_get( $p . 'text', $atts, __( 'Hello', 'fw' ) ) ) );
				$weight = (string) sc_get( $p . 'weight', $atts, '800' );
				if ( $text === '' ) { $text = __( 'Hello', 'fw' ); }
				$config += array( 'text' => $text, 'weight' => in_array( $weight, array( '400', '600', '800' ), true ) ? $weight : '800' );
				break;
		}

		$section = sc_get( 'placement/mode', $atts, 'inline' ) === 'section';
		$style   = '--ptcl-ink:' . $config['colors'][1] . ';';
		if ( ! $section ) {
			$style .= '--ptcl-h:' . max( 120, (int) sc_get( 'placement/inline/height', $atts, 520 ) ) . 'px;';
			$radius = (int) sc_get( 'placement/inline/rounded', $atts, 0 );
			if ( $radius > 0 ) { $style .= 'border-radius:' . $radius . 'px;'; }
		}
		if ( sc_get( 'background/mode', $atts, 'color' ) !== 'none' ) {
			$bg     = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( sc_get( 'background/color/color', $atts, '' ), '#07130f' ) : '#07130f';
			$style .= 'background:' . $bg . ';';
		}

		$classes = 'sc-ptcl sc-ptcl--' . $effect . ( $section ? ' sc-ptcl--section' : '' );
		if ( function_exists( 'sc_build_wrapper_attr' ) ) {
			$atts['base_class']       = 'particle-effects';
			$atts['unique_id_prefix'] = 'particles-';
			$atts['css_class']        = trim( $classes . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
			$attr                     = sc_build_wrapper_attr( $atts );
		} else {
			$attr = array( 'class' => $classes );
		}
		$attr['style']          = ( ! empty( $attr['style'] ) ? rtrim( $attr['style'], ';' ) . ';' : '' ) . $style;
		$attr['data-particles'] = wp_json_encode( $config );

		return '<div ' . fw_attr_to_html( $attr ) . '>'
			. '<canvas class="sc-ptcl__canvas" aria-hidden="true"></canvas>'
			// The words as real text: for screen readers, search engines, and a page without JavaScript.
			. ( $text !== '' ? '<span class="sc-ptcl__text">' . nl2br( esc_html( $text ) ) . '</span>' : '' )
			// The logo as a real picture: for screen readers, and shown as it is without JavaScript.
			. ( $logo && $logo['src'] !== '' ? '<img class="sc-ptcl__logo" src="' . esc_url( $logo['src'] ) . '" alt="' . esc_attr( $logo['alt'] ) . '" style="--ptcl-fit:' . esc_attr( (string) round( $config['fit'] * 100 ) ) . '%" decoding="async">' : '' )
			. '</div>';
	}
}

echo sc_particle_effects_render( $atts ); // phpcs:ignore -- all output escaped above
