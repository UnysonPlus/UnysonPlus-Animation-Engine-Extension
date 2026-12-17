<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

// Line Stop uses these files too (its static.php loads this one).
$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/scroll-line' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/scroll-line.js';
$css_path = __DIR__ . '/static/css/scroll-line.css';

wp_enqueue_style( 'fw-shortcode-scroll-line', $base . '/static/css/scroll-line.css', array(), $version . '.' . filemtime( $css_path ) );
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
wp_enqueue_script( 'fw-shortcode-scroll-line', $base . '/static/js/scroll-line.js', $raf_dep, $version . '.' . filemtime( $js_path ), true );

if ( ! defined( 'UPW_SCROLL_LINE_READY' ) ) {
	define( 'UPW_SCROLL_LINE_READY', true );
	$cfg = array(
		'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
	);
	wp_add_inline_script( 'fw-shortcode-scroll-line', 'window.upwScrollLineCfg=' . wp_json_encode( $cfg ) . ';', 'before' );

	// The drawn line and its states are made by the script, so the Asset Optimizer never sees them in the page.
	add_filter(
		'fw:ext:asset-optimizer:protected_classes',
		function ( $classes ) {
			$classes[] = 'sc-sline';
			$classes[] = 'sc-lstop';
			return $classes;
		}
	);
}
