<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

// Passes on a Strap uses these files too (its static.php loads this one).
$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/hanging-badge' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/hanging-badge.js';
$css_path = __DIR__ . '/static/css/hanging-badge.css';

wp_enqueue_style( 'fw-shortcode-hanging-badge', $base . '/static/css/hanging-badge.css', array(), $version . '.' . filemtime( $css_path ) );
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
wp_enqueue_script( 'fw-shortcode-hanging-badge', $base . '/static/js/hanging-badge.js', $raf_dep, $version . '.' . filemtime( $js_path ), true );

if ( ! defined( 'UPW_HANGING_READY' ) ) {
	define( 'UPW_HANGING_READY', true );
	$cfg = array(
		'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
	);
	wp_add_inline_script( 'fw-shortcode-hanging-badge', 'window.upwHangCfg=' . wp_json_encode( $cfg ) . ';', 'before' );

	// The straps and the live states are made by the script, so the Asset Optimizer never sees them in the page.
	add_filter(
		'fw:ext:asset-optimizer:protected_classes',
		function ( $classes ) {
			$classes[] = 'sc-hang';
			return $classes;
		}
	);
}
