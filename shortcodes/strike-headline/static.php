<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/strike-headline' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/strike-headline.js';
$css_path = __DIR__ . '/static/css/strike-headline.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

wp_enqueue_style( 'fw-shortcode-strike-headline', $base . '/static/css/strike-headline.css', array(), $css_ver );
// Depend on the shared frame scheduler (window.upwAnimRaf + upwScrollProgress + upwReduceMotion): the
// runtime rides the one ordered tick and reads scroll progress through the shared helper.
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
wp_enqueue_script( 'fw-shortcode-strike-headline', $base . '/static/js/strike-headline.js', $raf_dep, $js_ver, true );

$cfg = array(
	'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
);
wp_add_inline_script( 'fw-shortcode-strike-headline', 'window.upwStrikeCfg=' . wp_json_encode( $cfg ) . ';', 'before' );

// The marks and the live states are made by the script, so the Asset Optimizer never sees them in the page:
// without this its unused-CSS purge drops their rules.
add_filter(
	'fw:ext:asset-optimizer:protected_classes',
	function ( $classes ) {
		$classes[] = 'sc-strike';
		return $classes;
	}
);
