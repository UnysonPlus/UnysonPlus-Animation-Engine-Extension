<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

wp_enqueue_style(
	'fw-shortcode-shade-picker',
	$ext->get_declared_URI( '/shortcodes/shade-picker/static/css/shade-picker.css' ),
	array(),
	$ext->manifest->get_version()
);

wp_enqueue_script(
	'fw-shortcode-shade-picker',
	$ext->get_declared_URI( '/shortcodes/shade-picker/static/js/shade-picker.js' ),
	function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array(), // the shared frame scheduler (window.upwAnimRaf)
	$ext->manifest->get_version(),
	true
);
