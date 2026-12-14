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

if ( ! function_exists( 'sc_explore_scene_render' ) ) {
	/** A file URL from a text field and/or a media pick (the pick wins). */
	function sc_explore_scene_file( $url, $pick ) {
		if ( is_array( $pick ) && ! empty( $pick['attachment_id'] ) ) {
			$u = wp_get_attachment_url( (int) $pick['attachment_id'] );
			if ( $u ) { return esc_url_raw( $u ); }
		}
		if ( is_array( $pick ) && ! empty( $pick['url'] ) ) { return esc_url_raw( $pick['url'] ); }
		return trim( (string) $url ) !== '' ? esc_url_raw( trim( (string) $url ) ) : '';
	}

	/** Renders the Explorable Scene: a stage (poster, loading bar, caption, label, card), the stop buttons and its settings as JSON. */
	function sc_explore_scene_render( $atts ) {
		$num = function ( $path, $default, $min, $max ) use ( $atts ) {
			$v = sc_get( $path, $atts, $default );
			return max( $min, min( $max, is_numeric( $v ) ? (float) $v : (float) $default ) );
		};
		$one = function ( $path, array $allowed ) use ( $atts ) {
			$v = (string) sc_get( $path, $atts, $allowed[0] );
			return in_array( $v, $allowed, true ) ? $v : $allowed[0];
		};
		$color = function ( $path, $fallback ) use ( $atts ) {
			return function_exists( 'sc_color_to_css' ) ? sc_color_to_css( sc_get( $path, $atts, '' ), $fallback ) : $fallback;
		};

		$model = sc_explore_scene_file( sc_get( 'model_url', $atts, '' ), sc_get( 'model_file', $atts, array() ) );
		if ( $model === '' ) {
			return current_user_can( 'edit_posts' ) ? '<div class="sc-xscene-empty">' . esc_html__( 'Explorable Scene: add a scene file (.glb) in the Model tab.', 'fw' ) . '</div>' : '';
		}

		$stops = array();
		foreach ( (array) sc_get( 'stops', $atts, array() ) as $s ) {
			$cam = isset( $s['camera'] ) ? trim( wp_strip_all_tags( (string) $s['camera'] ) ) : '';
			if ( $cam === '' ) { continue; }
			$stops[] = array(
				'camera'  => $cam,
				'label'   => isset( $s['label'] ) ? trim( wp_strip_all_tags( (string) $s['label'] ) ) : '',
				'caption' => isset( $s['caption'] ) ? trim( wp_strip_all_tags( (string) $s['caption'] ) ) : '',
			);
		}

		$parts = array();
		foreach ( (array) sc_get( 'parts', $atts, array() ) as $p ) {
			$name = isset( $p['name'] ) ? trim( wp_strip_all_tags( (string) $p['name'] ) ) : '';
			if ( $name === '' ) { continue; }
			$action = isset( $p['action'] ) && in_array( $p['action'], array( 'view', 'stop', 'card', 'link', 'event', 'none' ), true ) ? $p['action'] : 'view';
			$img    = '';
			if ( ! empty( $p['img']['attachment_id'] ) ) {
				$img = (string) wp_get_attachment_image_url( (int) $p['img']['attachment_id'], 'medium_large' );
			} elseif ( ! empty( $p['img']['url'] ) ) {
				$img = $p['img']['url'];
			}
			$parts[] = array(
				'name'   => $name,
				'label'  => isset( $p['label'] ) ? wp_strip_all_tags( (string) $p['label'] ) : '',
				'action' => $action,
				'look'   => isset( $p['look'] ) ? trim( wp_strip_all_tags( (string) $p['look'] ) ) : '',
				'eye'    => isset( $p['eye'] ) && is_numeric( $p['eye'] ) ? max( 0.2, min( 3, (float) $p['eye'] ) ) : 1.15,
				'stop'   => isset( $p['stop'] ) ? trim( wp_strip_all_tags( (string) $p['stop'] ) ) : '',
				'title'  => isset( $p['title'] ) ? wp_strip_all_tags( (string) $p['title'] ) : '',
				'text'   => isset( $p['text'] ) ? wp_kses_post( wpautop( (string) $p['text'] ) ) : '',
				'img'    => $img ? esc_url_raw( $img ) : '',
				'url'    => isset( $p['url'] ) ? esc_url_raw( (string) $p['url'] ) : '',
				'blank'  => isset( $p['blank'] ) && $p['blank'] === 'yes',
				'event'  => isset( $p['event'] ) ? sanitize_key( (string) $p['event'] ) : '',
			);
		}

		$screens = array();
		foreach ( (array) sc_get( 'screens', $atts, array() ) as $s ) {
			$name  = isset( $s['name'] ) ? trim( wp_strip_all_tags( (string) $s['name'] ) ) : '';
			$video = sc_explore_scene_file( isset( $s['video_url'] ) ? $s['video_url'] : '', isset( $s['video_file'] ) ? $s['video_file'] : array() );
			if ( $name === '' || $video === '' ) { continue; }
			$screens[] = array(
				'name'  => $name,
				'video' => $video,
				'loop'  => ! isset( $s['loop'] ) || $s['loop'] !== 'no',
				'click' => ! isset( $s['click'] ) || $s['click'] !== 'no',
			);
		}

		$drive = $one( 'drive', array( 'buttons', 'scroll' ) );
		$bg    = $color( 'bg', '#0b0d12' );
		$config = array(
			'model'      => $model,
			'phoneModel' => trim( (string) sc_get( 'phone_model', $atts, '' ) ) !== '' ? esc_url_raw( trim( (string) sc_get( 'phone_model', $atts, '' ) ) ) : '',
			'alt'        => trim( wp_strip_all_tags( (string) sc_get( 'alt', $atts, '' ) ) ),
			'stops'      => $stops,
			'drive'      => $drive,
			'flight'     => $num( 'flight', 1.6, 0, 4 ),
			'lookAround' => $num( 'look_around', 20, 0, 60 ),
			'parts'      => $parts,
			'hover'      => $color( 'hover', '#ffd27a' ),
			'screens'    => $screens,
			'lighting'   => $one( 'lighting', array( 'auto', 'baked', 'studio' ) ),
			'light'      => $num( 'light', 1, 0, 3 ),
			'exposure'   => $num( 'exposure', 1, 0.3, 2.5 ),
			'bg'         => $bg,
			'debug'      => sc_get( 'debug', $atts, 'no' ) === 'yes',
		);

		$buttons = $one( 'buttons', array( 'bottom', 'top', 'hidden' ) );
		$classes = 'sc-xscene sc-xscene--' . $drive . ' sc-xscene--buttons-' . $buttons;
		$style   = '--xscene-h:' . (int) $num( 'height', 620, 280, 1200 ) . 'px;--xscene-ph:' . (int) $num( 'phone_height', 480, 240, 900 ) . 'px;'
			. '--xscene-r:' . (int) $num( 'rounded', 12, 0, 40 ) . 'px;--xscene-bg:' . $bg . ';--xscene-ink:' . $color( 'text_color', '#ffffff' ) . ';';
		if ( $drive === 'scroll' ) {
			$style .= '--xscene-run:' . round( 100 + max( 0, count( $stops ) - 1 ) * 100 * $num( 'travel', 1, 0.5, 3 ) ) . 'vh;';
		}

		if ( function_exists( 'sc_build_wrapper_attr' ) ) {
			$atts['base_class']       = 'explore-scene';
			$atts['unique_id_prefix'] = 'explore-scene-';
			$atts['css_class']        = trim( $classes . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
			$attr                     = sc_build_wrapper_attr( $atts );
		} else {
			$attr = array( 'class' => $classes );
		}
		if ( empty( $attr['id'] ) ) { $attr['id'] = 'explore-scene-' . substr( md5( $model . wp_json_encode( $stops ) ), 0, 8 ); }
		$attr['style']              = ( ! empty( $attr['style'] ) ? rtrim( $attr['style'], ';' ) . ';' : '' ) . $style;
		$attr['data-explore-scene'] = wp_json_encode( $config );

		$poster = sc_get( 'poster', $atts, array() );
		$poster_url = '';
		if ( is_array( $poster ) && ! empty( $poster['attachment_id'] ) ) {
			$poster_url = (string) wp_get_attachment_image_url( (int) $poster['attachment_id'], 'large' );
		} elseif ( is_array( $poster ) && ! empty( $poster['url'] ) ) {
			$poster_url = $poster['url'];
		}

		$alt = $config['alt'];
		$nav = '';
		if ( $buttons !== 'hidden' && count( $stops ) > 1 ) {
			$nav .= '<div class="sc-xscene__stops" role="group" aria-label="' . esc_attr__( 'Places in this scene', 'fw' ) . '">';
			foreach ( $stops as $i => $s ) {
				$nav .= '<button type="button" class="sc-xscene__stop' . ( $i === 0 ? ' is-active' : '' ) . '" data-stop="' . esc_attr( $s['camera'] ) . '" aria-pressed="' . ( $i === 0 ? 'true' : 'false' ) . '">' . esc_html( $s['label'] !== '' ? $s['label'] : $s['camera'] ) . '</button>';
			}
			$nav .= '</div>';
		}
		// Keyboard / screen-reader route to the clickable objects that are named in full.
		$list = '';
		if ( sc_get( 'list', $atts, 'yes' ) !== 'no' ) {
			foreach ( $parts as $i => $p ) {
				if ( $p['action'] === 'none' || substr( $p['name'], -1 ) === '*' ) { continue; }
				$label = trim( str_replace( '{name}', $p['name'], $p['label'] !== '' ? $p['label'] : ( $p['title'] !== '' ? $p['title'] : $p['name'] ) ) );
				$list .= '<button type="button" class="sc-xscene__part-btn" data-part-index="' . (int) $i . '" data-part-name="' . esc_attr( $p['name'] ) . '">' . esc_html( $label ) . '</button>';
			}
			if ( $list !== '' ) { $list = '<div class="sc-xscene__parts" role="group" aria-label="' . esc_attr__( 'Things to look at', 'fw' ) . '">' . $list . '</div>'; }
		}
		// The stops as words: what search engines and visitors without 3D read.
		$words = '';
		foreach ( $stops as $s ) {
			if ( $s['caption'] !== '' ) { $words .= '<li><strong>' . esc_html( $s['label'] !== '' ? $s['label'] : $s['camera'] ) . '</strong>: ' . esc_html( $s['caption'] ) . '</li>'; }
		}

		return '<div ' . fw_attr_to_html( $attr ) . '>'
			. '<div class="sc-xscene__stage">'
			. ( $poster_url ? '<img class="sc-xscene__poster" src="' . esc_url( $poster_url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">' : '' )
			. '<div class="sc-xscene__bar" aria-hidden="true"><i></i></div>'
			. '<p class="sc-xscene__caption" aria-live="polite"' . ( isset( $stops[0] ) && $stops[0]['caption'] !== '' ? '>' . esc_html( $stops[0]['caption'] ) : ' hidden>' ) . '</p>'
			. '<div class="sc-xscene__label" hidden></div>'
			. '<div class="sc-xscene__card" role="dialog" aria-label="' . esc_attr__( 'Details', 'fw' ) . '" hidden><button type="button" class="sc-xscene__card-close" aria-label="' . esc_attr__( 'Close', 'fw' ) . '">&times;</button><p class="sc-xscene__card-title" role="heading" aria-level="3"></p><div class="sc-xscene__card-text"></div></div>'
			. $nav . $list
			. '</div>'
			. ( $alt !== '' || $words !== '' ? '<div class="sc-xscene__words">' . ( $alt !== '' ? '<p>' . esc_html( $alt ) . '</p>' : '' ) . ( $words !== '' ? '<ul>' . $words . '</ul>' : '' ) . '</div>' : '' )
			. '</div>';
	}
}

echo sc_explore_scene_render( $atts ); // phpcs:ignore -- all output escaped above
