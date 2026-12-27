<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Preloader module: front-end enqueue + overlay markup.
 *
 * Enqueues the runtime (front end only, when enabled) and prints the overlay at wp_body_open so it
 * covers content from the first paint. Depends on the helpers (settings / enabled / inner markup).
 *
 * NOTE: uses UPW_PRELOADER_DIR (defined in preloader.php) — NOT __DIR__ — for filemtime
 * cache-busting, because this file lives in includes/ but the static assets are at the module root.
 */

/* 2) Enqueue the runtime (front end only, when enabled). */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() || ! upw_preloader_enabled() ) {
		return;
	}
	$ext = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
	if ( ! $ext ) {
		return;
	}
	$base = $ext->get_declared_URI( '/modules/preloader' );
	$ver  = $ext->manifest->get_version();
	$dir  = UPW_PRELOADER_DIR;
	$fver = function ( $rel ) use ( $dir, $ver ) { $abs = $dir . $rel; return file_exists( $abs ) ? $ver . '.' . filemtime( $abs ) : $ver; };

	wp_enqueue_style( 'upw-preloader', $base . '/static/css/preloader.css', array(), $fver( '/static/css/preloader.css' ) );
	wp_enqueue_script( 'upw-preloader', $base . '/static/js/preloader.js', array(), $fver( '/static/js/preloader.js' ), true );

	$s   = upw_preloader_settings();
	$cfg = array(
		'style'      => $s['style'],
		'minDisplay' => max( 0, $s['min'] ),
		'fadeOut'    => max( 0.1, $s['fade'] ),
		'handoff'    => ( $s['handoff'] && 'custom' !== $s['style'] ),
		'handoffDur' => min( 2, max( 0.3, $s['handoff_dur'] ) ),
		'handoffTo'  => $s['handoff_target'],
	);
	// Animated logo: how it plays, and the player it needs (only that one; loaded by the runtime itself).
	if ( in_array( $s['logo_kind'], array( 'svg', 'video', 'lottie', 'rive' ), true ) ) {
		$cfg['logo'] = array(
			'kind'  => $s['logo_kind'],
			'loop'  => $s['logo_loop'],
			'wait'  => $s['logo_wait'],
			'len'   => min( 3, max( 0.3, $s['logo_len'] ) ),
			'still' => '' !== $s['logo_still'],
		);
		$libs = function_exists( 'fw_get_framework_directory_uri' ) ? fw_get_framework_directory_uri( '/static/libs' ) : '';
		$fwv  = function_exists( 'fw' ) ? fw()->manifest->get_version() : $ver;
		if ( 'lottie' === $s['logo_kind'] ) {
			$cfg['logo']['player'] = $libs . '/lottie/lottie.min.js?ver=' . $fwv;
		} elseif ( 'rive' === $s['logo_kind'] ) {
			$cfg['logo']['player'] = $libs . '/rive/rive.js?ver=' . $fwv;
			$cfg['logo']['wasm']   = $libs . '/rive/rive.wasm';
		}
	}
	// A logo reveal: the runtime waits for it before the flight (and runs it on a header text logo when no logo is set).
	if ( 'none' !== $s['logo_reveal'] && ( '' === $s['logo_kind'] || 'image' === $s['logo_kind'] ) && 'custom' !== $s['style'] ) {
		$cfg['reveal'] = array( 'mode' => $s['logo_reveal'], 'from' => $s['logo_reveal_from'], 'len' => min( 3, max( 0.3, $s['logo_len'] ) ) );
	}
	wp_add_inline_script( 'upw-preloader', 'window.upwPreloaderCfg=' . wp_json_encode( $cfg ) . ';', 'before' );

	// Custom (code) style — inject the admin-authored CSS + JS. CSS rides the overlay stylesheet; JS is
	// appended AFTER preloader.js so window.upwPreloaderDone() (which it exposes) is already defined.
	if ( 'custom' === $s['style'] ) {
		$css = function_exists( 'upw_preloader_style_opt' ) ? (string) upw_preloader_style_opt( 'css', '' ) : '';
		$js  = function_exists( 'upw_preloader_style_opt' ) ? (string) upw_preloader_style_opt( 'js', '' ) : '';
		if ( '' !== trim( $css ) ) { wp_add_inline_style( 'upw-preloader', $css ); }
		if ( '' !== trim( $js ) )  { wp_add_inline_script( 'upw-preloader', $js ); }
	}
}, 20 );

/* 3) Print the overlay as early as possible so it covers content from the first paint. */
add_action( 'wp_body_open', function () {
	if ( is_admin() || ! upw_preloader_enabled() ) {
		return;
	}
	$s      = upw_preloader_settings();
	$style  = $s['style'];
	$accent = preg_replace( '/[^#0-9a-zA-Z(),.%\s-]/', '', $s['accent'] );
	$bg     = preg_replace( '/[^#0-9a-zA-Z(),.%\s-]/', '', $s['bg'] );

	$vars = '--pl-bg:' . $bg . ';--pl-accent:' . $accent . ';--pl-fade:' . rtrim( rtrim( number_format( max( 0.1, $s['fade'] ), 2, '.', '' ), '0' ), '.' ) . 's;';
	$vars .= '--pl-rev:' . rtrim( rtrim( number_format( min( 3, max( 0.3, $s['logo_len'] ) ), 2, '.', '' ), '0' ), '.' ) . 's;';

	$logo = '';
	$kind = $s['logo_kind'];
	if ( $s['logo'] !== '' ) {
		$still = '' !== $s['logo_still'] ? '<img class="upw-pl-still" src="' . esc_url( $s['logo_still'] ) . '" alt="" />' : '';
		if ( 'image' === $kind ) {
			$rev = $s['logo_reveal'];
			$svg = ( 'draw' === $rev || 'letters' === $rev ) ? upw_preloader_inline_svg( $s['logo'] ) : '';
			if ( '' !== $svg ) {
				// The shapes in the page, so the outline can draw / the letters rise from the first paint.
				$logo = preg_replace( '~^<svg\b~', '<svg data-reveal="' . esc_attr( $rev ) . '"', $svg, 1 );
			} else {
				// Draw / letters on a picture (or an SVG that cannot be read) fade in instead.
				$attr = 'none' === $rev ? '' : ' data-reveal="' . esc_attr( in_array( $rev, array( 'draw', 'letters' ), true ) ? 'fade' : $rev ) . '"'
					. ( 'wipe' === $rev ? ' data-from="' . esc_attr( $s['logo_reveal_from'] ) . '"' : '' );
				$logo = '<img class="upw-pl-logo" src="' . esc_url( $s['logo'] ) . '" alt=""' . upw_preloader_svg_img_size( $s['logo'] ) . $attr . ' />';
			}
		} elseif ( 'svg' === $kind ) {
			// An animated SVG plays inside a plain <img> (its CSS / SMIL runs; scripts never do).
			$logo = '<img class="upw-pl-logo upw-pl-logo--anim" data-kind="svg" src="' . esc_url( $s['logo'] ) . '" alt="" />';
		} elseif ( 'video' === $kind ) {
			$logo = '<span class="upw-pl-logo upw-pl-logo--anim upw-pl-logo--box" data-kind="video">' . $still
				. '<video class="upw-pl-player" src="' . esc_url( $s['logo'] ) . '" muted playsinline autoplay preload="auto"'
				. ( $s['logo_loop'] ? ' loop' : '' ) . ' aria-hidden="true" tabindex="-1"></video></span>';
		} else {
			// Lottie / Rive: an empty box the runtime fills once the player has loaded (only then).
			$logo = '<span class="upw-pl-logo upw-pl-logo--anim upw-pl-logo--box" data-kind="' . esc_attr( $kind ) . '" data-src="' . esc_url( $s['logo'] ) . '">' . $still . '</span>';
		}
	}

	if ( $style === 'custom' ) {
		// Custom (code) — the admin's own markup IS the overlay content (output verbatim, like the
		// Customizer's Additional CSS / a code snippet). The container still carries --pl-bg/--pl-accent
		// and auto-dismisses on load; the paired CSS/JS were injected in the enqueue pass above.
		$content = function_exists( 'upw_preloader_style_opt' ) ? (string) upw_preloader_style_opt( 'html', '' ) : '';
	} else {
		// Per-style animator markup.
		$inner = upw_preloader_inner( $style, $s['logo'] !== '' );

		// For curtain, the panels ARE the cover and the logo sits centred above them.
		$content = ( $style === 'curtain' )
			? $inner . '<div class="upw-pl-center">' . $logo . '</div>'
			: '<div class="upw-pl-center">' . $logo . $inner . '</div>';
	}

	echo '<div class="upw-preloader upw-pl--' . esc_attr( $style ) . '" style="' . esc_attr( $vars ) . '" aria-hidden="true">'
		. $content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built from esc_url + whitelisted markup
		. '</div>'
		// Belt: with JS disabled the runtime never dismisses the overlay — hide it so the page is
		// never permanently covered.
		. '<noscript><style>.upw-preloader{display:none!important}</style></noscript>'
		// Suspenders: this inline lock runs immediately (JS present) AND arms a standalone fail-safe so
		// that even if the external preloader.js is blocked / throws and never runs its own 8s net, the
		// overlay still clears (never a permanent black-out).
		. '<script>document.documentElement.classList.add("upw-pl-lock");'
		. '(function(){setTimeout(function(){var e=document.querySelector(".upw-preloader");'
		. 'if(e&&e.classList.contains("is-done")===false){e.classList.add("is-done");'
		. 'document.documentElement.classList.remove("upw-pl-lock");'
		. 'setTimeout(function(){if(e.parentNode){e.parentNode.removeChild(e);}},900);}},12000);})();</script>';
}, 1 );
