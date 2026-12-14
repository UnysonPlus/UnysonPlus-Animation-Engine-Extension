<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/explore-scene' );
$version = $ext->manifest->get_version();

$js_path  = __DIR__ . '/static/js/explore-scene.js';
$css_path = __DIR__ . '/static/css/explore-scene.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

wp_enqueue_style( 'fw-shortcode-explore-scene', $base . '/static/css/explore-scene.css', array(), $css_ver );
wp_enqueue_script( 'fw-shortcode-explore-scene', $base . '/static/js/explore-scene.js', array(), $js_ver, true );

// three.js (with its glTF and Draco loaders) is fetched by the script only when a scene comes near the screen, so a
// page pays for it only where a scene is actually seen. Draco models use the decoder Model Viewer already ships.
$three_path = __DIR__ . '/static/js/vendor/explore-three.min.js';
$cfg        = array(
	/** Filters the URL of the three.js bundle the Explorable Scene element loads. */
	'three'         => apply_filters( 'fw_shortcode_explore_scene_three_src', $base . '/static/js/vendor/explore-three.min.js?ver=' . ( file_exists( $three_path ) ? filemtime( $three_path ) : $version ) ),
	/** Filters the folder (ending in /) holding draco_wasm_wrapper.js + draco_decoder.wasm for the Explorable Scene. */
	'draco'         => apply_filters( 'fw_shortcode_explore_scene_draco_location', $ext->get_declared_URI( '/shortcodes/model-viewer' ) . '/static/js/vendor/draco/' ),
	'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
);
wp_add_inline_script( 'fw-shortcode-explore-scene', 'window.upwExploreSceneCfg=' . wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES ) . ';', 'before' );
