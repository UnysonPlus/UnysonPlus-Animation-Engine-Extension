<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Kinetic Scene — frontend render. Emits the scene file inside a `[data-upw-scene]` block; the bundled
 * scene player (enqueued by static.php) mounts it. Layout-tab choices override the scene's own stage
 * and playback settings for this placement only.
 *
 * @var array $atts
 */

$scene = function_exists( 'upw_studio_scene_parse' ) ? upw_studio_scene_parse( isset( $atts['scene'] ) ? $atts['scene'] : '' ) : null;

if ( ! $scene ) {
	if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() && function_exists( 'sc_editor_notice' ) ) {
		$has_text = trim( (string) ( isset( $atts['scene'] ) ? $atts['scene'] : '' ) ) !== '';
		echo sc_editor_notice( $has_text
			? __( 'The Kinetic Scene text isn’t a scene the player understands. Paste a scene file or the Studio’s embed code.', 'fw' )
			: __( 'Add a scene to the Kinetic Scene: paste one, or open Kinetic Scenes from its settings.', 'fw' ) );
	}
	return;
}

/* ---- this placement's overrides ---- */
$height_mode = isset( $atts['height_mode'] ) ? (string) $atts['height_mode'] : 'scene';
if ( in_array( $height_mode, array( 'ratio', 'ratio-capped', 'fill' ), true ) ) {
	$scene['stage']['heightMode'] = $height_mode;
}
$offset = isset( $atts['height_offset'] ) ? (int) $atts['height_offset'] : 0;
if ( $offset > 0 ) {
	$scene['stage']['heightOffset'] = min( 300, $offset );
}
$trigger = isset( $atts['trigger'] ) ? (string) $atts['trigger'] : 'scene';
if ( in_array( $trigger, array( 'view', 'load', 'scroll' ), true ) ) {
	$scene['playback']['trigger'] = $trigger;
}
$scroll_length = isset( $atts['scroll_length'] ) ? (float) $atts['scroll_length'] : 0;
if ( $scroll_length >= 0.2 && isset( $scene['playback']['trigger'] ) && 'scroll' === $scene['playback']['trigger'] ) {
	$scroll                     = isset( $scene['playback']['scroll'] ) && is_array( $scene['playback']['scroll'] ) ? $scene['playback']['scroll'] : array();
	$scroll['length']           = min( 10, $scroll_length );
	$scene['playback']['scroll'] = $scroll;
}
$transcript_mode = isset( $atts['transcript_mode'] ) ? (string) $atts['transcript_mode'] : 'scene';
if ( 'on' === $transcript_mode || 'decorative' === $transcript_mode ) {
	$scene['transcript']               = isset( $scene['transcript'] ) && is_array( $scene['transcript'] ) ? $scene['transcript'] : array();
	$scene['transcript']['decorative'] = ( 'decorative' === $transcript_mode );
}
$transcript_headline = isset( $atts['transcript_headline'] ) ? (string) $atts['transcript_headline'] : 'scene';
if ( in_array( $transcript_headline, array( 'h1', 'h2', 'h3', 'p' ), true ) ) {
	$scene['transcript']             = isset( $scene['transcript'] ) && is_array( $scene['transcript'] ) ? $scene['transcript'] : array();
	$scene['transcript']['headline'] = $transcript_headline;
}

$loop = isset( $atts['loop'] ) ? (string) $atts['loop'] : 'scene';
if ( $loop === 'yes' || $loop === 'no' ) {
	$scene['playback']['loop'] = ( $loop === 'yes' );
}

/* ---- wrapper ---- */
if ( function_exists( 'sc_build_wrapper_attr' ) ) {
	$atts['base_class']       = 'studio-scene';
	$atts['unique_id_prefix'] = 'studio-scene-';
	$atts['css_class']        = trim( 'fw-studio-scene ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
	$attr = sc_build_wrapper_attr( $atts );
} else {
	$attr = array( 'class' => 'fw-studio-scene' );
}
$attr['data-upw-scene'] = '';

// Loading choices: start after the page has loaded, and/or a still picture instead on phones. Never in the
// builder or a live editor, where the scene must play at once to be edited.
$upw_editor      = function_exists( 'fw_is_editor_context' ) && fw_is_editor_context();
$upw_start_after = ! $upw_editor && isset( $atts['start_loading'] ) && 'after' === $atts['start_loading'];
$upw_phone_still = ! $upw_editor && isset( $atts['on_phones'] ) && 'still' === $atts['on_phones'];
$upw_phone_max   = function_exists( 'upw_studio_scene_phone_width' ) ? upw_studio_scene_phone_width( $scene ) : 767;
$upw_still_html  = function_exists( 'upw_studio_scene_still_html' ) ? upw_studio_scene_still_html( isset( $atts['still_image'] ) ? $atts['still_image'] : null, isset( $atts['still_image_phone'] ) ? $atts['still_image_phone'] : null, $upw_phone_max ) : '';
if ( ( $upw_start_after || $upw_phone_still ) && function_exists( 'upw_studio_scene_use_loader' ) ) {
	// Not `data-upw-scene` yet: the player mounts only what carries it, and the loader adds it when it is time.
	unset( $attr['data-upw-scene'] );
	$attr['data-upw-scene-wait'] = $upw_start_after ? 'after' : 'now';
	if ( $upw_phone_still ) {
		$attr['data-upw-phone']     = 'still';
		$attr['data-upw-phone-max'] = (string) $upw_phone_max;
	}
	upw_studio_scene_use_loader( false );
} elseif ( function_exists( 'upw_studio_scene_use_loader' ) ) {
	upw_studio_scene_use_loader( true );
}

// Pictures and footage load as the scene nears the screen (the player's default) unless this placement says "with the page".
if ( isset( $atts['media_loading'] ) && 'page' === $atts['media_loading'] ) {
	$attr['data-upw-load'] = 'page';
}

// Custom code clips are JavaScript. Like Motion Snippet, they run only when the post's author may
// publish unfiltered HTML; for anyone else the player skips them and the rest of the scene plays.
$upw_post = get_post();
if ( $upw_post && user_can( (int) $upw_post->post_author, 'unfiltered_html' ) ) {
	$attr['data-upw-allow-code'] = '';
}

// JSON_HEX_TAG turns < and > into < / >, so nothing in the scene can close the script element.
if ( function_exists( 'upw_studio_scene_shape' ) && isset( $GLOBALS['upw_studio_scene_last_object'] ) ) {
	$scene_out = upw_studio_scene_shape( $scene, $GLOBALS['upw_studio_scene_last_object'] );
}
$json = wp_json_encode( isset( $scene_out ) ? $scene_out : $scene, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );
if ( ! $json ) {
	return;
}

// Tell the browser about the opening picture now; the player would only ask for it once its script has run.
// A scene that waits shows its still picture first, so that is what is worth fetching early instead.
if ( ! $upw_start_after && ! $upw_phone_still ) {
	echo function_exists( 'upw_studio_scene_preload_html' ) ? upw_studio_scene_preload_html( $scene ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
}
echo '<div ' . fw_attr_to_html( $attr ) . '>';
// The scene's place on the page, so the content below it does not jump when the player starts. The still
// picture sits inside it; the player removes the place (and the picture) when it takes over.
echo function_exists( 'upw_studio_scene_place_html' ) ? upw_studio_scene_place_html( $scene, $upw_still_html ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<script type="application/json">' . $json . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, tag-escaped above.
// The scene's words as plain HTML, for search engines and screen readers (the player keeps this block).
echo function_exists( 'upw_studio_scene_transcript_html' ) ? upw_studio_scene_transcript_html( $scene ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '</div>';
