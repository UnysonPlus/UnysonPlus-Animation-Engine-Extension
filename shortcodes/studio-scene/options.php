<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Kinetic Scene — edit-modal options.
 *
 * SCENE tab — the scene file (or the Studio's embed code), the "Open in Kinetic Scenes" round trip and a
 *   live summary of what is pasted (see class-fw-shortcode-studio-scene.php + static/js/studio-scene-admin.js).
 * LAYOUT tab — page-level overrides of the scene's own stage settings: how tall it sits, the header offset,
 *   when it starts and whether it loops. "Scene default" leaves the scene's choice alone.
 * SEARCH tab — how the scene's words reach search engines and screen readers (the transcript written into
 *   the page: the headline's heading level, or decorative for no text at all).
 * ANIMATIONS / ADVANCED — the shared tabs every element gets.
 */

$sel = function ( $label, $default, array $choices, $desc = '' ) {
	return array( 'type' => 'select', 'label' => $label, 'desc' => $desc, 'value' => $default, 'choices' => $choices, 'no-validate' => true );
};

$options = array(
	'tab_scene' => array(
		'type'    => 'tab',
		'title'   => __( 'Scene', 'fw' ),
		'options' => array(
			'scene' => array(
				'type'  => 'textarea',
				'label' => __( 'Scene', 'fw' ),
				'value' => '',
				'desc'  => __( 'Paste a scene file (<code>.scene.json</code>) or the <strong>Embed code</strong> from the Export window in Kinetic Scenes. Either works. Or use <strong>Open in Kinetic Scenes</strong> below to design it there and save it straight back here.', 'fw' ),
				'attr'  => array( 'rows' => 6, 'spellcheck' => 'false', 'class' => 'upw-studio-scene-field' ),
			),
			'studio_tools' => array(
				'type'  => 'html',
				'label' => false,
				'desc'  => false,
				'html'  => function_exists( 'upw_studio_scene_tools_html' ) ? upw_studio_scene_tools_html() : '',
			),
		),
	),

	'tab_layout' => array(
		'type'    => 'tab',
		'title'   => __( 'Layout', 'fw' ),
		'options' => array(
			'height_mode' => $sel( __( 'Height', 'fw' ), 'scene', array(
				'scene'        => __( 'Scene default', 'fw' ),
				'ratio'        => __( 'Keep the shape (the page scrolls if it is taller than the window)', 'fw' ),
				'ratio-capped' => __( 'Keep the shape, never taller than the window', 'fw' ),
				'fill'         => __( 'Fill the window', 'fw' ),
			), __( 'The scene has a shape per screen size (set in the Studio). This decides how tall it may grow on the page.', 'fw' ) ),
			'height_offset' => array(
				'type'       => 'slider',
				'label'      => __( 'Header height', 'fw' ),
				'desc'       => __( 'Pixels to leave for a sticky site header when the scene is capped to, or fills, the window. 0 uses the scene’s own setting.', 'fw' ),
				'value'      => 0,
				'properties' => array( 'min' => 0, 'max' => 300, 'step' => 1 ),
			),
			'trigger' => $sel( __( 'Starts', 'fw' ), 'scene', array(
				'scene' => __( 'Scene default', 'fw' ),
				'view'  => __( 'When scrolled into view', 'fw' ),
				'load'  => __( 'When the page loads', 'fw' ),
				'scroll' => __( 'As the page scrolls', 'fw' ),
			), __( 'As the page scrolls: scrolling plays the scene forwards and back, with the stage held in place while it plays (unless the scene turns pinning off). Visitors who turn off animation always see the scene’s still frame instead.', 'fw' ) ),
			'scroll_length' => array(
				'type'       => 'slider',
				'label'      => __( 'Scroll length', 'fw' ),
				'desc'       => __( 'For a scene that plays as the page scrolls: how many screens of scrolling it takes while held in place. 0 uses the scene’s own setting.', 'fw' ),
				'value'      => 0,
				'properties' => array( 'min' => 0, 'max' => 6, 'step' => 0.1 ),
			),
			'loop' => $sel( __( 'Loop', 'fw' ), 'scene', array(
				'scene' => __( 'Scene default', 'fw' ),
				'yes'   => __( 'Loop', 'fw' ),
				'no'    => __( 'Play once', 'fw' ),
			) ),
			'media_loading' => $sel( __( 'Pictures and videos load', 'fw' ), 'near', array(
				'near' => __( 'When the scene comes near the screen', 'fw' ),
				'page' => __( 'With the page', 'fw' ),
			), __( 'Near the screen: the scene’s pictures and video clips download only when a visitor scrolls within about one screen of it, so a scene further down the page costs nothing for visitors who never reach it. The scene keeps its size from the start, so nothing on the page moves.', 'fw' ) ),
			'start_loading' => $sel( __( 'The animation loads', 'fw' ), 'page', array(
				'page'  => __( 'With the page', 'fw' ),
				'after' => __( 'After the page has finished loading', 'fw' ),
			), __( 'After the page has finished loading: the page appears and can be used first, and the animation player is fetched and started a moment later, when the browser is idle and the scene is within a screen of the window (a scene further down waits until a visitor scrolls near it). Use it for a scene at the top of a page, and for the other scenes on that page so none of them loads the player early, where the player otherwise competes with the page itself (it is the slowest part of a page on a phone). The still picture below shows until then.', 'fw' ) ),
			'on_phones' => $sel( __( 'On phones', 'fw' ), 'play', array(
				'play'  => __( 'Play the animation', 'fw' ),
				'still' => __( 'Show the still picture only', 'fw' ),
			), __( 'Show the still picture only: on phones (screens narrower than the scene’s second layout, or 767 pixels for a scene with one layout) the animation is not loaded at all and the still picture below takes its place, with the scene’s links still clickable where its buttons are drawn. Larger screens play it as set above.', 'fw' ) ),
			'still_image' => array(
				'type'        => 'upload',
				'label'       => __( 'Still picture', 'fw' ),
				'desc'        => __( 'A picture of the scene at its still frame (the scene’s Poster time; Cover image in the Studio’s Export › Video saves one), shown until the animation starts, and instead of it on phones when set above. Same shape as the scene’s widest layout. The scene’s links are laid over it where its buttons are. Without one, the space shows the scene’s background colour.', 'fw' ),
				'images_only' => true,
			),
			'still_image_phone' => array(
				'type'        => 'upload',
				'label'       => __( 'Still picture for phones', 'fw' ),
				'desc'        => __( 'Optional: the same frame in the scene’s phone layout and shape, used on phones (as above) instead of the one above. Leave empty to use the one above everywhere.', 'fw' ),
				'images_only' => true,
			),
		),
	),

	'tab_search' => array(
		'type'    => 'tab',
		'title'   => __( 'Search', 'fw' ),
		'options' => array(
			'transcript_headline' => $sel( __( 'Headline as', 'fw' ), 'scene', array(
				'scene' => __( 'Scene default', 'fw' ),
				'h1'    => __( 'Heading 1 (the page’s main title)', 'fw' ),
				'h2'    => __( 'Heading 2 (a section)', 'fw' ),
				'h3'    => __( 'Heading 3', 'fw' ),
				'p'     => __( 'Paragraph (no heading)', 'fw' ),
			), __( 'An animation shows its words a few at a time, so the page also carries them once as plain text, in reading order: search engines index it and screen readers read it, while visitors see the animation. Use Heading 1 only when this scene is the page’s main title (a page has one).', 'fw' ) ),
			'transcript_mode' => $sel( __( 'Text for search engines', 'fw' ), 'scene', array(
				'scene'      => __( 'Scene default', 'fw' ),
				'on'         => __( 'Include the scene’s words', 'fw' ),
				'decorative' => __( 'Decorative: no text, hidden from screen readers', 'fw' ),
			) ),
		),
	),

	'tab_animations' => array(
		'type'    => 'tab',
		'title'   => __( 'Animations', 'fw' ),
		'options' => function_exists( 'sc_get_animation_fields' ) ? sc_get_animation_fields() : array(),
	),

	'tab_advanced' => array(
		'type'    => 'tab',
		'title'   => __( 'Advanced', 'fw' ),
		'options' => function_exists( 'sc_get_advanced_tab' ) ? sc_get_advanced_tab() : array(
			'unique_id' => array( 'type' => 'unique' ),
			'group_css' => array(
				'type'    => 'group',
				'options' => array(
					'css_id'     => array( 'type' => 'text', 'label' => __( 'CSS ID', 'fw' ), 'desc' => __( 'Useful for anchor links.', 'fw' ) ),
					'css_class'  => array( 'type' => 'text', 'label' => __( 'CSS Class', 'fw' ), 'desc' => __( 'Lands on the element wrapper.', 'fw' ) ),
					'custom_css' => array( 'type' => 'code-editor', 'label' => __( 'Custom CSS', 'fw' ), 'value' => '', 'mode' => 'css',
						'desc' => __( 'Scoped to THIS element — use the keyword <code>selector</code> for the wrapper.', 'fw' ) ),
				),
			),
		),
	),
);
