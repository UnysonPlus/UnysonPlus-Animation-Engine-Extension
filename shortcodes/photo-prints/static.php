<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/photo-prints' );
$version = $ext->manifest->get_version();

wp_enqueue_style( 'fw-shortcode-photo-prints', $base . '/static/css/photo-prints.css', array(), $version . '.' . filemtime( __DIR__ . '/static/css/photo-prints.css' ) );
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
wp_enqueue_script( 'fw-shortcode-photo-prints', $base . '/static/js/photo-prints.js', $raf_dep, $version . '.' . filemtime( __DIR__ . '/static/js/photo-prints.js' ), true );

// The live states are set by the script, so the Asset Optimizer never sees them in the page.
add_filter(
	'fw:ext:asset-optimizer:protected_classes',
	function ( $classes ) {
		$classes[] = 'sc-prints';
		return $classes;
	}
);
