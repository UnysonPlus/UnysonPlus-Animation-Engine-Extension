<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Scroll Reveal module: runtime.
 *
 * Emits the chosen reveal onto the element wrapper (via `sc_build_wrapper_attr`): the clip-wipe
 * directions get `sc-clip-reveal sc-clip--<mode>` + `--cr-*` CSS vars; the "Pixelate In" style
 * gets `sc-pixel-reveal` + `data-px-*` attrs. Forces a wrapper when a reveal is the only setting,
 * and registers the module's on-demand asset layout with the shared loader.
 *
 * NOTE: uses UPW_SCROLL_REVEAL_DIR (defined in scroll-reveal.php) — NOT __DIR__ — for the
 * asset-loader path, because this file lives in includes/ while the static assets are at the
 * module root.
 */

$upw_sr_clip_modes = array(
	'left', 'right', 'up', 'down', 'iris', 'diagonal',
	'diag_tr', 'diag_bl', 'diag_br',           // corner diagonals
	'split_h', 'split_v', 'box', 'rounded',    // split / centre-out (inset)
	'diamond', 'ellipse', 'corner_iris', 'chevron', 'triangle', // shape irises (clip-path)
	'blinds', 'bars',                          // strip reveals (mask-image)
);
$upw_sr_mask_modes = array( 'scan', 'cloud', 'soft' ); // 12f edge reveals, drawn by the shared runtime
$upw_sr_all_modes  = array_merge( $upw_sr_clip_modes, array( 'pixelate', 'dissolve', 'pixel_wipe', 'pointer' ), $upw_sr_mask_modes );

if ( ! function_exists( 'upw_sr_num' ) ) :
	/** A trimmed decimal for a data attribute (0.70 → "0.7"). */
	function upw_sr_num( $v ) {
		return rtrim( rtrim( number_format( (float) $v, 3, '.', '' ), '0' ), '.' );
	}
endif;

if ( ! function_exists( 'upw_sr_add_class' ) ) :
	function upw_sr_add_class( $attr, $cls ) {
		$c             = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
		$attr['class'] = esc_attr( trim( $c . ' ' . $cls ) );
		return $attr;
	}
endif;

/* 2) Emit the reveal settings onto the element wrapper. */
add_filter( 'sc_build_wrapper_attr', function ( $attr, $atts ) use ( $upw_sr_clip_modes, $upw_sr_mask_modes ) {
	if ( ! upw_scroll_reveal_enabled() ) {
		return $attr;
	}
	$cr   = ( isset( $atts['scroll_reveal'] ) && is_array( $atts['scroll_reveal'] ) ) ? $atts['scroll_reveal'] : array();
	$mode = isset( $cr['mode'] ) ? (string) $cr['mode'] : 'none';

	// ---- Pixelate In (Canvas 2D pixel-resolve). ----
	if ( 'pixelate' === $mode ) {
		$o = ( isset( $cr['pixelate'] ) && is_array( $cr['pixelate'] ) ) ? $cr['pixelate'] : array();

		$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
		$attr['class'] = esc_attr( trim( $cls . ' sc-pixel-reveal' ) );

		$attr['data-px-coarse'] = esc_attr( max( 20, min( 200, (int) ( $o['coarseness'] ?? 100 ) ) ) );
		$attr['data-px-steps']  = esc_attr( max( 3, min( 8, (int) ( $o['steps'] ?? 5 ) ) ) );
		$attr['data-px-speed']  = esc_attr( max( 40, min( 300, (int) ( $o['speed'] ?? 80 ) ) ) );
		if ( isset( $o['replay'] ) && $o['replay'] === 'yes' ) {
			$attr['data-px-replay'] = '1';
		}

		if ( function_exists( 'upw_anim_use_asset' ) ) {
			upw_anim_use_asset( 'scroll-reveal', 'pixelate' );
		}
		return $attr;
	}

	// ---- Dissolve In (Canvas 2D random-block reveal). ----
	if ( 'dissolve' === $mode ) {
		$o = ( isset( $cr['dissolve'] ) && is_array( $cr['dissolve'] ) ) ? $cr['dissolve'] : array();

		$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
		$attr['class'] = esc_attr( trim( $cls . ' sc-dissolve-reveal' ) );

		$attr['data-dsv-block'] = esc_attr( max( 8, min( 80, (int) ( $o['block'] ?? 24 ) ) ) );
		$attr['data-dsv-speed'] = esc_attr( max( 10, min( 120, (int) ( $o['speed'] ?? 40 ) ) ) );
		if ( isset( $o['replay'] ) && $o['replay'] === 'yes' ) {
			$attr['data-dsv-replay'] = '1';
		}

		if ( function_exists( 'upw_anim_use_asset' ) ) {
			upw_anim_use_asset( 'scroll-reveal', 'dissolve' );
		}
		return $attr;
	}

	// ---- Pixel Wipe (13j: a wave of squares covers the element, then clears off it). ----
	if ( 'pixel_wipe' === $mode ) {
		$o = ( isset( $cr['pixel_wipe'] ) && is_array( $cr['pixel_wipe'] ) ) ? $cr['pixel_wipe'] : array();

		$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
		$attr['class'] = esc_attr( trim( $cls . ' sc-pxw-reveal' ) );

		$dir = isset( $o['direction'] ) ? (string) $o['direction'] : 'left';
		if ( ! in_array( $dir, array( 'left', 'right', 'up', 'down' ), true ) ) {
			$dir = 'left';
		}
		$attr['data-pxw-size'] = esc_attr( max( 8, min( 120, (int) ( $o['size'] ?? 28 ) ) ) );
		$attr['data-pxw-dir']  = esc_attr( $dir );
		$attr['data-pxw-rag']  = esc_attr( max( 0, min( 100, (int) ( $o['ragged'] ?? 50 ) ) ) );
		$attr['data-pxw-dur']  = esc_attr( max( 0.3, min( 4, round( (float) ( $o['duration'] ?? 1.2 ), 2 ) ) ) );
		$col = isset( $o['colour'] ) ? trim( (string) $o['colour'] ) : '';
		if ( $col !== '' && preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9.,\s%]+\))$/i', $col ) ) {
			$attr['data-pxw-colour'] = esc_attr( $col );
		}
		if ( isset( $o['replay'] ) && $o['replay'] === 'yes' ) {
			$attr['data-pxw-replay'] = '1';
		}

		if ( function_exists( 'upw_anim_use_asset' ) ) {
			upw_anim_use_asset( 'scroll-reveal', 'pixel_wipe' );
		}
		return $attr;
	}

	// ---- Edge reveals: Scan / Cloud cut / Soft edge (12f). The runtime builds the edge texture
	// and moves it; the wrapper only carries the settings. ----
	if ( in_array( $mode, $upw_sr_mask_modes, true ) ) {
		$o    = ( isset( $cr[ $mode ] ) && is_array( $cr[ $mode ] ) ) ? $cr[ $mode ] : array();
		$attr = upw_sr_add_class( $attr, 'sc-mask-reveal sc-mask--' . $mode );

		$dir  = isset( $o['direction'] ) && in_array( $o['direction'], array( 'up', 'down', 'left', 'right' ), true ) ? $o['direction'] : ( 'scan' === $mode ? 'down' : ( 'cloud' === $mode ? 'up' : 'right' ) );
		$dflt = array( 'scan' => 1.2, 'cloud' => 1.4, 'soft' => 0.9 );
		$attr['data-mr-dir']   = $dir;
		$attr['data-mr-dur']   = esc_attr( upw_sr_num( max( 0.3, min( 3, isset( $o['duration'] ) ? (float) $o['duration'] : $dflt[ $mode ] ) ) ) );
		$delay = isset( $o['delay'] ) ? max( 0, min( 10, (float) $o['delay'] ) ) : 0;
		if ( $delay > 0 ) {
			$attr['data-mr-delay'] = esc_attr( upw_sr_num( $delay ) );
		}
		$ease = isset( $o['easing'] ) ? (string) $o['easing'] : 'cubic-bezier(0.22, 1, 0.36, 1)';
		if ( preg_match( '/^[a-zA-Z0-9\.,\-\(\)\s]+$/', $ease ) ) {
			$attr['data-mr-ease'] = esc_attr( $ease );
		}
		if ( 'scan' === $mode ) {
			$attr['data-mr-edge'] = esc_attr( max( 20, min( 300, (int) ( $o['band'] ?? 90 ) ) ) );
			$attr['data-mr-px']   = esc_attr( max( 3, min( 30, (int) ( $o['pixel'] ?? 8 ) ) ) );
			$line = isset( $o['line'] ) ? trim( (string) $o['line'] ) : '#7df9ff';
			if ( $line !== '' && preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9\s\.,%]+\))$/', $line ) ) {
				$attr['data-mr-line'] = esc_attr( $line );
			}
		} elseif ( 'cloud' === $mode ) {
			$attr['data-mr-edge'] = esc_attr( max( 40, min( 400, (int) ( $o['edge'] ?? 200 ) ) ) );
		} else {
			$attr['data-mr-edge'] = esc_attr( max( 10, min( 400, (int) ( $o['edge'] ?? 120 ) ) ) );
		}
		if ( isset( $o['play'] ) && 'scroll' === $o['play'] ) {
			$attr['data-mr-scrub'] = '1';
		} elseif ( isset( $o['replay'] ) && $o['replay'] === 'yes' ) {
			$attr['data-mr-replay'] = '1';
		}
		if ( function_exists( 'upw_anim_use_asset' ) ) {
			upw_anim_use_asset( 'scroll-reveal', $mode );
		}
		return $attr;
	}

	// ---- Pointer reveal (12f): shown only in a circle around the pointer. ----
	if ( 'pointer' === $mode ) {
		$o    = ( isset( $cr['pointer'] ) && is_array( $cr['pointer'] ) ) ? $cr['pointer'] : array();
		$attr = upw_sr_add_class( $attr, 'sc-pointer-reveal' );
		$attr['data-pr-r']      = esc_attr( max( 40, min( 400, (int) ( $o['radius'] ?? 140 ) ) ) );
		$attr['data-pr-soft']   = esc_attr( max( 0, min( 100, (int) ( $o['soft'] ?? 40 ) ) ) );
		$attr['data-pr-follow'] = esc_attr( upw_sr_num( max( 0.05, min( 1, isset( $o['follow'] ) ? (float) $o['follow'] : 0.2 ) ) ) );
		if ( isset( $o['leave'] ) && 'stay' === $o['leave'] ) {
			$attr['data-pr-stay'] = '1';
		}
		if ( isset( $o['touch'] ) && 'finger' === $o['touch'] ) {
			$attr['data-pr-finger'] = '1';
		}
		if ( function_exists( 'upw_anim_use_asset' ) ) {
			upw_anim_use_asset( 'scroll-reveal', 'pointer' );
		}
		return $attr;
	}

	// ---- Clip-path wipe directions. ----
	if ( ! in_array( $mode, $upw_sr_clip_modes, true ) ) {
		return $attr;
	}
	$o = ( isset( $cr[ $mode ] ) && is_array( $cr[ $mode ] ) ) ? $cr[ $mode ] : array();

	$cls           = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';
	$attr['class'] = esc_attr( trim( $cls . ' sc-clip-reveal sc-clip--' . $mode ) );

	$dur   = isset( $o['duration'] ) ? (float) $o['duration'] : 0.7;
	$delay = isset( $o['delay'] ) ? (float) $o['delay'] : 0;
	$ease  = isset( $o['easing'] ) ? (string) $o['easing'] : 'cubic-bezier(0.22, 1, 0.36, 1)';

	$styles = array();
	$styles[] = '--cr-dur: ' . rtrim( rtrim( number_format( $dur, 2, '.', '' ), '0' ), '.' ) . 's';
	if ( $delay > 0 ) {
		$styles[] = '--cr-delay: ' . rtrim( rtrim( number_format( $delay, 2, '.', '' ), '0' ), '.' ) . 's';
	}
	if ( $ease && preg_match( '/^[a-zA-Z0-9\.,\-\(\)\s]+$/', $ease ) ) {
		$styles[] = '--cr-ease: ' . $ease;
	}
	$existing_style = isset( $attr['style'] ) ? trim( (string) $attr['style'] ) : '';
	$css            = implode( '; ', $styles ) . ';';
	$attr['style']  = esc_attr( $existing_style === '' ? $css : rtrim( $existing_style, '; ' ) . '; ' . $css );

	if ( isset( $o['play'] ) && 'scroll' === $o['play'] && ! in_array( $mode, array( 'blinds', 'bars' ), true ) ) {
		$attr['data-cr-scrub'] = '1'; // tied to the scroll position (12f)
	} elseif ( isset( $o['replay'] ) && $o['replay'] === 'yes' ) {
		$attr['data-cr-replay'] = '1';
	}

	// On-demand assets: record this direction so ONLY its clip CSS partial loads (+ the shared
	// base + the single scroll runtime). The runtime itself is one generic behavior.
	if ( function_exists( 'upw_anim_use_asset' ) ) {
		upw_anim_use_asset( 'scroll-reveal', $mode );
	}
	return $attr;
}, 22, 2 );

/* 2b) Force a wrapper when an element's ONLY non-default setting is a scroll reveal. */
add_filter( 'sc_needs_wrapper', function ( $needs, $atts ) use ( $upw_sr_all_modes ) {
	if ( $needs || ! upw_scroll_reveal_enabled() ) {
		return $needs;
	}
	$cr   = ( isset( $atts['scroll_reveal'] ) && is_array( $atts['scroll_reveal'] ) ) ? $atts['scroll_reveal'] : array();
	$mode = isset( $cr['mode'] ) ? (string) $cr['mode'] : 'none';
	return in_array( $mode, $upw_sr_all_modes, true );
}, 10, 2 );

/* 3) On-demand assets — register with the shared loader. A page ships the shared base CSS + the
 *    single clip runtime + ONLY the used styles' partials: each clip direction's CSS, and (for
 *    Pixelate) its own CSS + JS (static/{css,js}/effects/pixelate.*), loaded only when used. */
if ( function_exists( 'upw_anim_register_assets' ) ) {
	$upw_sr_ext = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
	if ( $upw_sr_ext ) {
		upw_anim_register_assets( 'scroll-reveal', array(
			'path'      => UPW_SCROLL_REVEAL_DIR,
			'uri'       => $upw_sr_ext->get_declared_URI( '/modules/scroll-reveal' ),
			'ver'       => $upw_sr_ext->manifest->get_version(),
			'css_dir'   => 'static/css/effects',
			'js_dir'    => 'static/js/effects',
			'base_css'  => 'static/css/base.css',
			'base_js'   => 'static/js/scroll-reveal.js', // clip runtime; Pixelate ships its own JS partial
			'needs_raf' => true, // Phase 11: frame loops on window.upwAnimRaf, in-view on window.upwInView (static/js/upw-raf.js)
			// Directions have no JS partial (the loader only enqueues a per-style file that EXISTS);
			// 'pixelate' DOES have static/js/effects/pixelate.js, so it loads only when used.
			// Every clip/mask mode needs the shared clip runtime; pixelate & dissolve ship their own JS.
			'js_styles' => array_merge( $upw_sr_clip_modes, array( 'pixelate', 'dissolve', 'pixel_wipe', 'pointer' ), $upw_sr_mask_modes ),
			'js_cfg'    => function () {
				$cfg = array(
					'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
				);
				return 'window.upwScrollRevealCfg=' . wp_json_encode( $cfg ) . ';';
			},
		) );
	}
	unset( $upw_sr_ext );
}
