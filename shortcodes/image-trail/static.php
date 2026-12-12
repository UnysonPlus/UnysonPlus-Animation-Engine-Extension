<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/image-trail' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/image-trail.js';
$css_path = __DIR__ . '/static/css/image-trail.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

wp_enqueue_style( 'fw-shortcode-image-trail', $base . '/static/css/image-trail.css', array(), $css_ver );
// Depends on the shared frame scheduler and in-view watcher (static/js/upw-raf.js).
wp_enqueue_script( 'fw-shortcode-image-trail', $base . '/static/js/image-trail.js', function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array(), $js_ver, true );

$cfg = array(
	'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
);
wp_add_inline_script( 'fw-shortcode-image-trail', 'window.upwImageTrailCfg=' . wp_json_encode( $cfg ) . ';', 'before' );
