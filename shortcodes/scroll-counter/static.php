<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/scroll-counter' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/scroll-counter.js';
$css_path = __DIR__ . '/static/css/scroll-counter.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

wp_enqueue_style( 'fw-shortcode-scroll-counter', $base . '/static/css/scroll-counter.css', array(), $css_ver );
// Depend on the shared frame scheduler (window.upwAnimRaf + upwScrollProgress + upwReduceMotion): the
// runtime rides the one ordered tick and reads scroll progress through the shared helper.
$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
wp_enqueue_script( 'fw-shortcode-scroll-counter', $base . '/static/js/scroll-counter.js', $raf_dep, $js_ver, true );

// The digits are made by the script, so the Asset Optimizer never sees their classes: without this its
// unused-CSS purge drops their rules.
add_filter(
	'fw:ext:asset-optimizer:protected_classes',
	function ( $classes ) {
		$classes[] = 'sc-count__d';
		$classes[] = 'sc-count__c';
		$classes[] = 'is-shown';
		return $classes;
	}
);
