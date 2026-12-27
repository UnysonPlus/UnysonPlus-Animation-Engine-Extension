<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Scrollytelling module: runtime.
 *
 * Injects the Scrollytelling control into the Section's and the Flexbox's Animations tab (inside the animation-stack
 * organizer, like Sticky Card Stack / Scroll Loop), stamps the data-attributes onto its
 * wrapper, forces a wrapper when it's the only setting, and registers the on-demand asset layout.
 *
 * NOTE: uses UPW_SCROLLYTELLING_DIR (defined in scrollytelling.php) — NOT __DIR__ — for the
 * asset-loader path, because this file lives in includes/ while the static assets are at the
 * module root.
 */

/* 1) Inject into the Section's and the Flexbox's Animations tab only, inside the animation-stack organizer. */
add_filter( 'fw_shortcode_get_options', function ( $options, $tag = '' ) {
	if ( ! in_array( $tag, upw_anim_layout_tags(), true ) || ! is_array( $options ) || ! function_exists( 'sc_get_scrollytelling_fields' ) || ! upw_scrollytelling_enabled() ) {
		return $options;
	}
	if ( ! isset( $options['tab_animation']['options'] ) || ! is_array( $options['tab_animation']['options'] ) ) {
		return $options;
	}
	$tab =& $options['tab_animation']['options'];
	if ( isset( $tab['animation_stack']['options'] ) && is_array( $tab['animation_stack']['options'] ) ) {
		$tab['animation_stack']['options'] = array_merge( $tab['animation_stack']['options'], sc_get_scrollytelling_fields() );
	} else {
		$tab = array_merge( $tab, sc_get_scrollytelling_fields() );
	}
	unset( $tab );
	return $options;
}, 10, 2 );

/* 2) Stamp the scrollytelling data-attributes onto the section wrapper. */
add_filter( 'sc_build_wrapper_attr', function ( $attr, $atts ) {
	if ( ! upw_scrollytelling_enabled() ) {
		return $attr;
	}
	$s    = ( isset( $atts['scrollytelling'] ) && is_array( $atts['scrollytelling'] ) ) ? $atts['scrollytelling'] : array();
	$mode = isset( $s['mode'] ) ? (string) $s['mode'] : 'off';
	if ( ! in_array( $mode, upw_scrollytelling_style_keys(), true ) ) {
		return $attr;
	}
	$o = ( isset( $s[ $mode ] ) && is_array( $s[ $mode ] ) ) ? $s[ $mode ] : array();

	$side = ( isset( $o['pin_side'] ) && in_array( $o['pin_side'], array( 'left', 'right', 'top' ), true ) ) ? $o['pin_side'] : 'left';
	$prog = ( isset( $o['progress'] ) && in_array( $o['progress'], array( 'dots', 'bar', 'menu', 'none' ), true ) ) ? $o['progress'] : 'dots';

	$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
	$attr['class'] = esc_attr( trim( $cls . ' upw-story' ) );

	$attr['data-story-style']     = esc_attr( $mode );
	$attr['data-story-side']      = esc_attr( $side );
	$attr['data-story-h']         = esc_attr( (string) max( 40, min( 100, (int) ( $o['media_height'] ?? 100 ) ) ) );
	$attr['data-story-top']       = esc_attr( (string) max( 0, min( 300, (int) ( $o['pin_offset'] ?? 0 ) ) ) );
	$attr['data-story-at']        = esc_attr( (string) max( 10, min( 90, (int) ( $o['activate_at'] ?? 50 ) ) ) );
	$attr['data-story-trans']     = esc_attr( (string) max( 0.1, min( 2, (float) ( $o['transition'] ?? 0.6 ) ) ) );
	$attr['data-story-intensity'] = esc_attr( (string) max( 0, min( 1, (float) ( $o['intensity'] ?? 0.5 ) ) ) );
	$attr['data-story-progress']  = esc_attr( $prog );

	// Full-screen Stage layout: every column is a scene; optional scrubbed backdrop behind them.
	$layout = ( isset( $o['layout'] ) && $o['layout'] === 'stage' ) ? 'stage' : 'panel';
	$attr['data-story-layout'] = esc_attr( $layout );
	if ( $layout !== 'stage' && $prog === 'menu' ) {
		$attr['data-story-progress'] = 'dots'; // the menu names scenes, which only a Stage has
	}
	if ( $layout === 'stage' ) {
		// Scene menu: one name per line (an empty line keeps the scene's own heading).
		if ( $prog === 'menu' ) {
			$names = array_map( function ( $n ) { return trim( wp_strip_all_tags( $n ) ); }, preg_split( '/\r\n|\r|\n/', (string) ( $o['scene_names'] ?? '' ) ) );
			$attr['data-story-menu'] = base64_encode( wp_json_encode( array(
				'label'  => __( 'Scenes', 'fw' ),
				/* translators: %d: the number of a scene without a name or a heading. */
				'scene'  => __( 'Scene %d', 'fw' ),
				'names'  => $names,
				'colour' => function_exists( 'upw_interactions_colour' ) ? upw_interactions_colour( $o['menu_colour'] ?? '' ) : '',
				'all'    => ( isset( $o['menu_phone_all'] ) && 'yes' === $o['menu_phone_all'] ),
			) ) );
		}
		$attr['data-story-scenelen'] = esc_attr( (string) max( 0.5, min( 3, (float) ( $o['scene_length'] ?? 1 ) ) ) );
		// Exit hand-off — fade the pinned stage into the Section background near the end.
		if ( isset( $o['exit'] ) && $o['exit'] === 'fade' ) {
			$attr['data-story-exit']    = 'fade';
			$attr['data-story-exit-at'] = esc_attr( (string) ( max( 50, min( 95, (int) ( $o['exit_at'] ?? 78 ) ) ) / 100 ) );
		}
		$b   = ( isset( $o['backdrop'] ) && is_array( $o['backdrop'] ) ) ? $o['backdrop'] : array();
		$src = isset( $b['source'] ) ? (string) $b['source'] : 'none';
		if ( in_array( $src, array( 'frames', 'sequence', 'video', 'image' ), true ) ) {
			$bo  = ( isset( $b[ $src ] ) && is_array( $b[ $src ] ) ) ? $b[ $src ] : array();
			$url = function ( $v ) { // upload value -> url string
				if ( is_array( $v ) && isset( $v['url'] ) ) { return (string) $v['url']; }
				return is_string( $v ) ? $v : '';
			};
			$cfg = array( 'type' => $src, 'fit' => ( isset( $bo['fit'] ) && $bo['fit'] === 'contain' ) ? 'contain' : 'cover' );
			if ( $src === 'frames' ) {
				// Media-Library frames (multi-upload) — the user-replaceable default.
				$cfg['type']   = 'sequence';
				$cfg['frames'] = array();
				if ( isset( $bo['frames'] ) && is_array( $bo['frames'] ) ) {
					foreach ( $bo['frames'] as $f ) {
						$u = is_array( $f ) && isset( $f['url'] ) ? (string) $f['url'] : '';
						if ( $u !== '' ) { $cfg['frames'][] = $u; }
					}
				}
			} elseif ( $src === 'sequence' ) {
				$cfg['pattern'] = isset( $bo['url_pattern'] ) ? (string) $bo['url_pattern'] : '';
				$cfg['count']   = max( 2, (int) ( $bo['count'] ?? 120 ) );
				$cfg['start']   = max( 0, (int) ( $bo['start'] ?? 0 ) );
				$cfg['pad']     = max( 0, min( 8, (int) ( $bo['pad'] ?? 0 ) ) );
			} elseif ( $src === 'video' ) {
				$cfg['url'] = $url( $bo['video_file'] ?? '' );
				if ( $cfg['url'] === '' ) { $cfg['url'] = isset( $bo['video_url'] ) ? (string) $bo['video_url'] : ''; }
			} else {
				$cfg['url'] = $url( $bo['image'] ?? '' );
			}
			$has_media = ( $src === 'frames' )
				? count( $cfg['frames'] ) >= 2
				: ( ( $src === 'sequence' ) ? $cfg['pattern'] !== '' : $cfg['url'] !== '' );
			if ( $has_media ) {
				if ( $cfg['type'] === 'sequence' ) {
					upw_anim_frames_handle( 'scrollytelling' ); // the shared loader for picture sequences
					// A lighter set for phones. A zip that cannot be read is simply not used: phones then get the main frames.
					$phone_id = isset( $bo['phone_frames']['attachment_id'] ) ? (int) $bo['phone_frames']['attachment_id'] : 0;
					$phone    = $phone_id ? upw_frame_zip_frames( $phone_id ) : array();
					if ( is_array( $phone ) && count( $phone ) >= 2 ) {
						$cfg['phone'] = $phone;
						// Unpacked frames all have their own names: find the run of copies of the last one at the end
						// (the film's rest), so elements that act "at the last picture" act through all of it.
						$dir   = upw_frame_zip_dir( $phone_id );
						$path  = function ( $u ) use ( $dir ) { return $dir['path'] . '/' . basename( (string) wp_parse_url( $u, PHP_URL_PATH ) ); };
						$last  = $path( end( $phone ) );
						$hash  = is_file( $last ) ? md5_file( $last ) : '';
						$rest  = count( $phone ) - 1;
						while ( $hash && $rest > 0 && is_file( $path( $phone[ $rest - 1 ] ) ) && filesize( $path( $phone[ $rest - 1 ] ) ) === filesize( $last ) && md5_file( $path( $phone[ $rest - 1 ] ) ) === $hash ) {
							$rest--;
						}
						if ( $rest < count( $phone ) - 1 ) {
							$cfg['phoneRest'] = $rest;
						}
					}
				}
				// base64 — quote-free, so it survives the wrapper printer's own escaping.
				$attr['data-story-backdrop'] = base64_encode( wp_json_encode( $cfg ) );
				// A backdrop is almost always photographic/dark — so scene copy defaults to a
				// legible light treatment (white + soft shadow + a low bottom scrim). This is a
				// DEFAULT only: any explicit per-element colour option still wins. Authors who set
				// a light backdrop can override the scene text colour as usual.
				$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
				$attr['class'] = esc_attr( trim( $cls . ' upw-story--has-backdrop' ) );
				// Backdrop Motion: pan / dolly the backdrop by story progress (the camera-glide illusion).
				$bm = isset( $o['backdrop_motion'] ) ? (string) $o['backdrop_motion'] : 'none';
				if ( in_array( $bm, array( 'pan', 'dolly', 'pan_dolly' ), true ) ) {
					$bdir = isset( $o['motion_direction'] ) ? (string) $o['motion_direction'] : 'left';
					if ( ! in_array( $bdir, array( 'left', 'right', 'up', 'down' ), true ) ) { $bdir = 'left'; }
					$attr['data-story-bd-motion']    = esc_attr( $bm );
					$attr['data-story-bd-dir']       = esc_attr( $bdir );
					$attr['data-story-bd-intensity'] = esc_attr( (string) max( 0, min( 100, (int) ( $o['motion_intensity'] ?? 50 ) ) ) );
				}
			}
		}
	}

	// Mist: the pictures, the point the cloud starts from, its colour and length.
	if ( 'mist' === $mode ) {
		$pics = function ( $list ) {
			$out = array();
			foreach ( is_array( $list ) ? $list : array() as $f ) {
				$u = is_array( $f ) && isset( $f['url'] ) ? (string) $f['url'] : '';
				if ( '' === $u && is_array( $f ) && ! empty( $f['attachment_id'] ) ) { $u = (string) wp_get_attachment_url( (int) $f['attachment_id'] ); }
				if ( '' !== $u ) { $out[] = esc_url_raw( $u ); }
			}
			return $out;
		};
		$pct  = function ( $v, $d ) { return max( 0, min( 100, (float) ( null === $v || '' === $v ? $d : $v ) ) ) / 100; };
		$mist = array(
			'pics'   => $pics( $o['mist_pictures'] ?? array() ),
			'phone'  => $pics( $o['mist_pictures_phone'] ?? array() ),
			'x'      => $pct( $o['mist_x'] ?? null, 50 ),
			'y'      => $pct( $o['mist_y'] ?? null, 50 ),
			'px'     => $pct( $o['mist_x_phone'] ?? null, 50 ),
			'py'     => $pct( $o['mist_y_phone'] ?? null, 50 ),
			'colour' => function_exists( 'upw_interactions_colour' ) ? upw_interactions_colour( $o['mist_colour'] ?? '' ) : (string) ( $o['mist_colour'] ?? '' ),
			'dur'    => max( 0.6, min( 3, (float) ( $o['mist_duration'] ?? 1.7 ) ) ),
		);
		$attr['data-story-mist'] = base64_encode( wp_json_encode( $mist ) );
		if ( $layout === 'stage' && $mist['pics'] ) {
			// Photographs behind the scenes: the same light text treatment as a backdrop.
			$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
			$attr['class'] = esc_attr( trim( $cls . ' upw-story--has-backdrop' ) );
		}
	}

	// Pixel Wipe: the square size, colour and how ragged the front is.
	if ( 'pixel_wipe' === $mode ) {
		$attr['data-story-pxw-size'] = esc_attr( (string) max( 8, min( 120, (int) ( $o['pxw_size'] ?? 32 ) ) ) );
		$attr['data-story-pxw-rag']  = esc_attr( (string) max( 0, min( 100, (int) ( $o['pxw_ragged'] ?? 50 ) ) ) );
		$col = function_exists( 'upw_interactions_colour' ) ? upw_interactions_colour( $o['pxw_colour'] ?? '' ) : trim( (string) ( $o['pxw_colour'] ?? '' ) );
		if ( '' !== $col && preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9.,\s%]+\)|var\(--[a-z0-9_-]+\))$/i', $col ) ) {
			$attr['data-story-pxw-colour'] = esc_attr( $col );
		}
	}

	// Directional styles: stamp the chosen direction (only when not the style default).
	$dir = isset( $o['direction'] ) ? (string) $o['direction'] : 'auto';
	if ( in_array( $mode, upw_scrollytelling_directional(), true ) && in_array( $dir, array( 'up', 'down', 'left', 'right' ), true ) ) {
		$attr['data-story-dir'] = esc_attr( $dir );
	}

	// On-demand assets: record this style so ONLY its partials load with the core + base.
	if ( function_exists( 'upw_anim_use_asset' ) ) {
		upw_anim_use_asset( 'scrollytelling', $mode );
	}
	return $attr;
}, 24, 2 );

/* 3) Force a wrapper when a section's ONLY non-default setting is scrollytelling. */
add_filter( 'sc_needs_wrapper', function ( $needs, $atts ) {
	if ( $needs || ! upw_scrollytelling_enabled() ) {
		return $needs;
	}
	$s = ( isset( $atts['scrollytelling'] ) && is_array( $atts['scrollytelling'] ) ) ? $atts['scrollytelling'] : array();
	return ( isset( $s['mode'] ) && in_array( $s['mode'], upw_scrollytelling_style_keys(), true ) );
}, 10, 2 );

/* 3b) A Stage is set up before the first paint. The core script is deferred, and until it ran the scenes were
 *     ordinary columns: moving them into the pinned stage made the browser draw the first scene a second time,
 *     which it reports as a later "largest paint" for the same headline or picture. A small inline script right
 *     after the host does the layout part at once (static/js/stage-early.js); the core then finds the stage. */
add_filter( 'do_shortcode_tag', function ( $output, $tag = '' ) {
	if ( ! is_string( $output ) || false === strpos( $output, 'data-story-layout="stage"' ) || ! upw_scrollytelling_enabled() ) {
		return $output;
	}
	// Only the host's own output: its first tag carries the attribute (a wrapper around a host does not).
	if ( ! preg_match( '#^\s*<[a-z][a-z0-9]*\b[^>]*\bdata-story-layout="stage"#i', $output ) ) {
		return $output;
	}
	if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
		return $output;
	}
	/** @param bool $early Whether the Stage layout is set up by an inline script before the first paint. */
	if ( ! apply_filters( 'upw_scrollytelling_early_stage', true ) ) {
		return $output;
	}
	static $js = null;
	if ( null === $js ) {
		$js   = '';
		$file = UPW_SCROLLYTELLING_DIR . '/static/js/stage-early.min.js';
		$raw  = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		if ( '' !== $raw && false === strpos( $raw, '</' ) ) {
			$reduce = ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' );
			$mobile = ( function_exists( 'upw_anim_engine_setting' ) && upw_anim_engine_setting( 'disable_on_mobile', 'no' ) === 'yes' );
			$js     = str_replace( array( '__REDUCE__', '__MOBILE__' ), array( $reduce ? 'true' : 'false', $mobile ? 'true' : 'false' ), trim( $raw ) );
		}
	}
	return '' === $js ? $output : rtrim( $output ) . '<script data-upw-story-early>' . $js . '</script>';
}, 20, 2 );

/* 4) On-demand assets — the shared core + base CSS always ship when used; each style adds ONLY its
 *    own CSS partial (the 6 CSS-driven styles) and/or JS partial (parallax + pixelate). */
if ( function_exists( 'upw_anim_register_assets' ) ) {
	$upw_story_ext = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
	if ( $upw_story_ext ) {
		upw_anim_register_assets( 'scrollytelling', array(
			'path'      => UPW_SCROLLYTELLING_DIR,
			'uri'       => $upw_story_ext->get_declared_URI( '/modules/scrollytelling' ),
			'ver'       => $upw_story_ext->manifest->get_version(),
			'css_dir'   => 'static/css/effects',
			'js_dir'    => 'static/js/effects',
			'base_css'  => 'static/css/base.css',
			'base_js'   => 'static/js/scrollytelling-core.js',
			'needs_raf' => true, // rides the shared frame scheduler (window.upwAnimRaf) + shared helpers
			// Only 'parallax' + 'pixelate' ship a JS partial; the loader skips absent files, so the
			// CSS-driven styles pull no JS. Listing all keys keeps it future-proof.
			'js_styles' => upw_scrollytelling_style_keys(),
			'js_cfg'    => function () {
				$cfg = array(
					'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
					'disableMobile' => ( function_exists( 'upw_anim_engine_setting' ) && upw_anim_engine_setting( 'disable_on_mobile', 'no' ) === 'yes' ),
				);
				return 'window.upwStoryCfg=' . wp_json_encode( $cfg ) . ';';
			},
		) );
	}
	unset( $upw_story_ext );
}
