<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/loose-pieces' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/loose-pieces.js';
$css_path = __DIR__ . '/static/css/loose-pieces.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

wp_enqueue_style( 'fw-shortcode-loose-pieces', $base . '/static/css/loose-pieces.css', array(), $css_ver );
// The shared frame scheduler, and the picture loader with the one starting shot for what plays on arrival.
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
$raf_dep[] = upw_anim_frames_handle();
wp_enqueue_script( 'fw-shortcode-loose-pieces', $base . '/static/js/loose-pieces.js', $raf_dep, $js_ver, true );

// The layers are made by the script, so the Asset Optimizer never sees their classes: without this its
// unused-CSS purge drops their rules.
add_filter(
	'fw:ext:asset-optimizer:protected_classes',
	function ( $classes ) {
		return array_merge( $classes, array( 'sc-loose__layer', 'sc-loose__layer--back', 'sc-loose__layer--front', 'upw-depth', 'upw-in-front' ) );
	}
);

$cfg = array(
	'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
);
wp_add_inline_script( 'fw-shortcode-loose-pieces', 'window.upwLooseCfg=' . wp_json_encode( $cfg ) . ';', 'before' );
