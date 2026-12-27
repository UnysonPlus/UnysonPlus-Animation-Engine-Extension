<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Preloader module: Theme Settings tab.
 *
 * Registers the Theme Settings → Animations → Preloader sub-tab (enable switch, style picker,
 * colours, logo, timing). Depends on the helpers (upw_preloader_styles). Loaded by preloader.php.
 */

/* 1) Theme Settings → Animations → Preloader tab. */
add_filter( 'upw_anim_engine_module_tabs', function ( $tabs ) {
	$ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
	$base = $ext ? $ext->get_declared_URI( '/modules/preloader/static/img' ) : '';
	$tile = function ( $file, $label ) use ( $base ) {
		return array(
			'small' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 53 ),
			'large' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 132 ),
			'label' => $label,
		);
	};
	$style_choices = array();
	$style_reveals = array();
	foreach ( upw_preloader_styles() as $k => $lbl ) {
		$style_choices[ $k ] = $tile( $k, $lbl );
		// Reserved for per-style options a future style may declare, e.g.:
		//   $style_reveals['bars'] = array( 'group_bars' => array( 'type' => 'group',
		//       'options' => array( 'count' => array( 'type' => 'slider', … ) ) ) );
		// Empty for now — the colour / logo / timing options below are shared by all styles.
		$style_reveals[ $k ] = array();
	}

	// The "Custom (code)" style reveals three code editors — paste any loader's HTML / CSS / JS to
	// replicate it verbatim (e.g. an art-directed splash the built-in styles can't reproduce). The
	// overlay still auto-dismisses on load (honouring Minimum display / Fade out); custom JS may call
	// window.upwPreloaderDone() to finish early. Admin-authored code, output verbatim on the front end.
	$style_reveals['custom'] = array(
		'html' => array(
			'type'  => 'code-editor',
			'mode'  => 'htmlmixed',
			'label' => __( 'Custom HTML', 'fw' ),
			'desc'  => __( 'Markup placed inside the preloader overlay (the <code>.upw-preloader</code> container). Output verbatim — admin only.', 'fw' ),
			'value' => '',
		),
		'css'  => array(
			'type'  => 'code-editor',
			'mode'  => 'css',
			'label' => __( 'Custom CSS', 'fw' ),
			'desc'  => __( 'Injected in a &lt;style&gt; tag on the front end. The overlay exposes <code>--pl-bg</code> / <code>--pl-accent</code> you can use.', 'fw' ),
			'value' => '',
		),
		'js'   => array(
			'type'  => 'code-editor',
			'mode'  => 'js',
			'label' => __( 'Custom JS', 'fw' ),
			'desc'  => __( 'Runs after the markup. Call <code>window.upwPreloaderDone()</code> to dismiss early; otherwise it fades on load.', 'fw' ),
			'value' => '',
		),
	);

	// Alphabetize picker tiles by label for easier scanning.
	uksort( $style_choices, function ( $a, $b ) use ( $style_choices ) {
		$la = isset( $style_choices[ $a ]['label'] ) ? $style_choices[ $a ]['label'] : $a;
		$lb = isset( $style_choices[ $b ]['label'] ) ? $style_choices[ $b ]['label'] : $b;
		return strcasecmp( (string) $la, (string) $lb );
	} );

	$tabs['preloader'] = array(
		'title'   => __( 'Preloader', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'preloader_box' => array(
				'title'   => __( 'Preloader', 'fw' ),
				'type'    => 'box',
				'options' => array(
					'animation_preloader' => array(
						'type'          => 'multi',
						'label'         => false,
						'inner-options' => array(
							'enable' => array(
								'label'        => __( 'Enable preloader', 'fw' ),
								'desc'         => __( 'Show a full-screen loading screen until the page is ready, then fade it away. Front end only.', 'fw' ),
								'type'         => 'switch',
								'value'        => 'no',
								'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
								'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
							),
						),
					),
					'preloader_style' => array(
						// Popover multi-picker for consistency with Scroll Progress / Scroll Loop,
						// and so a future style can reveal its own options in its `choices` slot.
						'type'         => 'multi-picker',
						'popover'      => true,
						'label'        => __( 'Style', 'fw' ),
						'desc'         => __( 'How the loading screen looks. Logo pulse needs a logo below.', 'fw' ),
						'show_borders' => false,
						'value'        => array( 'style' => 'spinner' ),
						'picker'       => array(
							'style' => array(
								'type'    => 'image-picker',
								'label'   => false,
								'desc'    => __( 'Hover a tile to preview it larger.', 'fw' ),
								'value'   => 'spinner',
								'search'  => __( 'Search preloaders…', 'fw' ),
								'choices' => $style_choices,
							),
						),
						'choices' => $style_reveals,
					),
					'preloader_bg' => function_exists( 'sc_color_field_compact' )
						? sc_color_field_compact( array( 'label' => __( 'Background', 'fw' ), 'kind' => 'bg', 'value' => array( 'predefined' => '', 'custom' => '#0b1220' ) ) )
						: array( 'type' => 'color-picker', 'label' => __( 'Background', 'fw' ), 'value' => '#0b1220' ),
					'preloader_accent' => function_exists( 'sc_color_field_compact' )
						? sc_color_field_compact( array( 'label' => __( 'Accent', 'fw' ), 'kind' => 'bg', 'desc' => __( 'Spinner / bar / dots / counter colour.', 'fw' ), 'value' => array( 'predefined' => '', 'custom' => '#2f74e6' ) ) )
						: array( 'type' => 'color-picker', 'label' => __( 'Accent', 'fw' ), 'desc' => __( 'Spinner / bar / dots / counter colour.', 'fw' ), 'value' => '#2f74e6' ),
					'preloader_logo' => array(
						'type'        => 'upload',
						'images_only' => false,
						'files_ext'   => array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'json', 'riv', 'mp4', 'webm' ),
						'label'       => __( 'Logo (optional)', 'fw' ),
						'desc'        => __( 'Shown above the animation (and centred for the Logo pulse style). A picture, or an animated logo: an SVG with its own animation, a Lottie (.json), a Rive (.riv) or a short muted video (.mp4 / .webm, a transparent WebM works). The Lottie and Rive players load only when the preloader uses one, and not on phones or slow connections (they show the Still logo below). Speed: an SVG or a video costs nothing; a Lottie very little; a Rive file needs a 2.4 MB player and lowers the desktop PageSpeed score, so avoid it on a site that must score 100.', 'fw' ),
						'value'       => array(),
					),
					'preloader_logo_reveal' => array(
						'type'    => 'select',
						'label'   => __( 'Logo reveal', 'fw' ),
						'desc'    => __( 'How a plain logo (a picture or a still SVG) appears: drawn as an outline that fills in, letter by letter, wiped in, opened from a circle, or popped in. It plays once, as soon as the loading screen shows; the screen waits for it (never past 3 seconds), then the logo flies to the header. Draw and Letter by letter need an SVG logo (Letter by letter wants each letter as its own shape; a text logo from the header also works); a picture fades in instead. Ignored for an animated logo. Costs nothing on PageSpeed: it is CSS, drawn from the first paint.', 'fw' ),
						'value'   => 'none',
						'choices' => array(
							'none'    => __( 'None (the style decides)', 'fw' ),
							'draw'    => __( 'Draw the outline, then fill', 'fw' ),
							'letters' => __( 'Letter by letter', 'fw' ),
							'wipe'    => __( 'Wipe in', 'fw' ),
							'circle'  => __( 'Open from a circle', 'fw' ),
							'pop'     => __( 'Pop in', 'fw' ),
						),
					),
					'preloader_logo_reveal_from' => array(
						'type'    => 'select',
						'label'   => __( 'Wipe from', 'fw' ),
						'desc'    => __( 'For the Wipe in reveal: the side it starts from.', 'fw' ),
						'value'   => 'left',
						'choices' => array(
							'left'  => __( 'Left', 'fw' ),
							'right' => __( 'Right', 'fw' ),
							'up'    => __( 'Bottom (moving up)', 'fw' ),
							'down'  => __( 'Top (moving down)', 'fw' ),
						),
					),
					'preloader_logo_play' => array(
						'type'    => 'select',
						'label'   => __( 'Animated logo plays', 'fw' ),
						'desc'    => __( 'For a Lottie, Rive or video logo. An SVG plays as its own file says.', 'fw' ),
						'value'   => 'once',
						'choices' => array(
							'once' => __( 'Once, then holds its last frame', 'fw' ),
							'loop' => __( 'On a loop', 'fw' ),
						),
					),
					'preloader_logo_wait' => array(
						'label'        => __( 'Wait for the animation to end', 'fw' ),
						'desc'         => __( 'Keep the loading screen up until an animated logo has played once (then the logo flies to the header), but never longer than 3 seconds from the start. Off: the screen leaves when the page has loaded, wherever the animation is.', 'fw' ),
						'type'         => 'switch',
						'value'        => 'no',
						'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'preloader_logo_length' => array(
						'type'       => 'slider',
						'label'      => __( 'Reveal / SVG animation length (s)', 'fw' ),
						'desc'       => __( 'How long the logo reveal runs. For an animated SVG logo: how long it runs, used to know when it has ended (Lottie, Rive and video report their own end).', 'fw' ),
						'value'      => 1.2,
						'properties' => array( 'min' => 0.3, 'max' => 3, 'step' => 0.1 ),
					),
					'preloader_logo_still' => array(
						'type'      => 'upload',
						'files_ext' => array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'svg' ),
						'label'     => __( 'Still logo (optional)', 'fw' ),
						'desc'      => __( 'For an animated logo: a plain picture of its final frame. It shows at once while the animation loads, and alone on phones, slow connections and for visitors who ask for less motion (then the Lottie or Rive player is not loaded at all). Without it, phones show the header logo.', 'fw' ),
						'value'     => array(),
					),
					'preloader_handoff' => array(
						'label'        => __( 'Fly the logo into the header', 'fw' ),
						'desc'         => __( 'When loading ends, the loading screen logo flies to the header logo and lands exactly on it while the screen fades. Uses the logo above (or the header logo when none is set). Turned off for visitors who ask for reduced motion.', 'fw' ),
						'type'         => 'switch',
						'value'        => 'no',
						'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'preloader_handoff_dur' => array(
						'type'       => 'slider',
						'label'      => __( 'Logo flight (s)', 'fw' ),
						'desc'       => __( 'How long the logo takes to reach the header.', 'fw' ),
						'value'      => 0.9,
						'properties' => array( 'min' => 0.3, 'max' => 2, 'step' => 0.05 ),
					),
					'preloader_handoff_target' => array(
						'type'  => 'text',
						'label' => __( 'Header logo selector (optional)', 'fw' ),
						'desc'  => __( 'Leave empty to find the header logo by itself. Set a CSS selector (e.g. <code>.my-header .brand img</code>) when a custom header uses its own markup.', 'fw' ),
						'value' => '',
					),
					'preloader_min' => array(
						'type'       => 'slider',
						'label'      => __( 'Minimum display (s)', 'fw' ),
						'desc'       => __( 'Keep the loader up at least this long so it never just flashes.', 'fw' ),
						'value'      => 0.4,
						'properties' => array( 'min' => 0, 'max' => 4, 'step' => 0.1 ),
					),
					'preloader_fade' => array(
						'type'       => 'slider',
						'label'      => __( 'Fade out (s)', 'fw' ),
						'value'      => 0.5,
						'properties' => array( 'min' => 0.2, 'max' => 1.5, 'step' => 0.05 ),
					),
				),
			),
		),
	);
	return $tabs;
} );
