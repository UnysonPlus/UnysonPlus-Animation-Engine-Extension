<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/travelling-picture' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/travelling-picture.js';
$css_path = __DIR__ . '/static/css/travelling-picture.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

wp_enqueue_style( 'fw-shortcode-travelling-picture', $base . '/static/css/travelling-picture.css', array(), $css_ver );
// The shared frame scheduler, and the picture loader with the one starting shot for what plays on arrival.
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
$raf_dep[] = upw_anim_frames_handle();
wp_enqueue_script( 'fw-shortcode-travelling-picture', $base . '/static/js/travelling-picture.js', $raf_dep, $js_ver, true );

// The layers are made by the script, so the Asset Optimizer never sees their classes: without this its
// unused-CSS purge drops their rules.
add_filter(
	'fw:ext:asset-optimizer:protected_classes',
	function ( $classes ) {
		return array_merge( $classes, array( 'sc-travel__layer', 'sc-travel__group', 'sc-travel__film', 'sc-travel__steam', 'sc-travel__vh', 'upw-depth', 'upw-in-front' ) );
	}
);

$cfg = array(
	'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
);
wp_add_inline_script( 'fw-shortcode-travelling-picture', 'window.upwTravelCfg=' . wp_json_encode( $cfg ) . ';', 'before' );
