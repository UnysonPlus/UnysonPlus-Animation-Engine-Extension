<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'animation-engine' );
if ( ! $ext ) {
	return;
}

$base    = $ext->get_declared_URI( '/shortcodes/model-viewer' );
$version = $ext->manifest->get_version();

// Cache-bust on the actual file mtime so any code change forces a re-download even if
// the manifest version is cached. static.php sits in this folder, so __DIR__ is the
// shortcode dir.
$js_path  = __DIR__ . '/static/js/model-viewer.js';
$css_path = __DIR__ . '/static/css/model-viewer.css';
$js_ver   = file_exists( $js_path ) ? ( $version . '.' . filemtime( $js_path ) ) : $version;
$css_ver  = file_exists( $css_path ) ? ( $version . '.' . filemtime( $css_path ) ) : $version;

// Vendored <model-viewer> UMD bundle (registers the custom element; bundles its own
// Three.js internally). Filterable so a site can swap in a CDN / different version.
/** Filters the URL of the vendored <model-viewer> UMD bundle, letting a site swap in a CDN or different version. */
$mv_src = apply_filters(
	'fw_shortcode_model_viewer_src',
	$base . '/static/js/vendor/model-viewer-umd.min.js'
);

wp_enqueue_style(
	'fw-shortcode-model-viewer',
	$base . '/static/css/model-viewer.css',
	array(),
	$css_ver
);

wp_enqueue_script( 'google-model-viewer', $mv_src, array(), '3.5.0', true );

// Draco-compressed models (the AI Dev Kit's `blender glb` makes them) need a decoder. <model-viewer> fetches it from
// Google's servers by default; point it at the copy shipped here instead, so a page never calls a third party for it.
// It is only downloaded when a model is actually Draco-compressed. Set straight after the bundle, before any model loads.
/** Filters the folder (ending in /) holding draco_wasm_wrapper.js + draco_decoder.wasm for Model Viewer. */
$mv_draco = apply_filters( 'fw_shortcode_model_viewer_draco_location', $base . '/static/js/vendor/draco/' );
if ( $mv_draco ) {
	wp_add_inline_script(
		'google-model-viewer',
		'(function(){var M=window.customElements&&window.customElements.get("model-viewer");if(M){M.dracoDecoderLocation=' . wp_json_encode( esc_url_raw( $mv_draco ) ) . ';}})();',
		'after'
	);
}

// Shared authoring-guide HUD (window.upwAnimGuide) — the choreography guide calls it when it is on,
// so the Model Viewer guide matches the Scroll Choreography guide and co-stacks with it.
require_once $ext->get_path( '/includes/anim-guide/anim-guide-assets.php' );
$guide_dep = function_exists( 'upw_anim_guide_enqueue' ) ? upw_anim_guide_enqueue() : '';

wp_enqueue_script(
	'fw-shortcode-model-viewer',
	$base . '/static/js/model-viewer.js',
	// The guide HUD + the shared frame scheduler (window.upwAnimRaf).
	array_merge( $guide_dep ? array( $guide_dep ) : array(), function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array() ),
	$js_ver,
	true
);
