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

	$logo = '';
	if ( $s['logo'] !== '' ) {
		$logo = '<img class="upw-pl-logo" src="' . esc_url( $s['logo'] ) . '" alt="" />';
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

	echo '<div class="upw-preloader upw-pl--' . esc_attr( $style ) . '" style="' . esc_attr( $vars ) . '" role="status" aria-label="' . esc_attr__( 'Loading', 'fw' ) . '">'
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
