<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Scrollytelling module: options declaration.
 *
 * Builds the "Scrollytelling" multi-picker (a popover image-picker keyed
 * `scrollytelling`, picker id `mode`), mirroring the Sticky Card Stack control. One shared options
 * group is revealed under every style; a single `intensity` knob drives whatever that style does.
 * Injected into the Section's and the Flexbox's Animations tab by scrollytelling-render.php.
 */

if ( ! function_exists( 'sc_get_scrollytelling_fields' ) ) :
	function sc_get_scrollytelling_fields() {
		$ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
		$base = $ext ? $ext->get_declared_URI( '/modules/scrollytelling/static/img' ) : '';
		$tile = function ( $file, $label ) use ( $base ) {
			return array(
				'small' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 53 ),
				'large' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 132 ),
				'label' => $label,
			);
		};
		$slider = function ( $label, $val, $min, $max, $step, $desc = '' ) {
			return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $val, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
		};

		// A second, lighter film for phones (the same option the Image Sequence element has).
		$phone_frames = array(
			'label'       => __( 'Lighter frames for phones', 'fw' ),
			'desc'        => __( 'Optional. A .zip of the same sequence, with smaller or fewer pictures. Phones load this one instead, so the page stays light there. Empty = phones use the frames above.', 'fw' ),
			'type'        => 'upload',
			'images_only' => false,
			'files_ext'   => array( 'zip' ),
		);

		// One shared options group for every style.
		$opts = array(
			'layout' => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'fw' ),
				'desc'    => __( 'Media Panel pins one column as media while the other column\'s steps scroll (the classic layout). Full-screen Stage turns EVERY column into a full-viewport scene — scene 1, scene 2, … play in order as the visitor scrolls, with an optional Backdrop (image sequence / video / image) scrubbing behind them. Build a Stage story with one column per scene (in a Flexbox, one item per scene).', 'fw' ),
				'value'   => 'panel',
				'choices' => array(
					'panel' => __( 'Media Panel + Steps', 'fw' ),
					'stage' => __( 'Full-screen Stage (scenes)', 'fw' ),
				),
			),
			'scene_length' => $slider( __( 'Scene length (screens)', 'fw' ), 1, 0.5, 3, 0.25, __( 'Stage layout only — how much scrolling each scene owns. 1 = one screen of scroll per scene; higher = slower, more cinematic pacing.', 'fw' ) ),
			'exit' => array(
				'type'    => 'select',
				'label'   => __( 'Hand-off to next section', 'fw' ),
				'desc'    => __( 'Stage layout only — how the story ends as you scroll past it. Fade to section colour dissolves the ride into this Section\'s background near the end, so it flows into the next section instead of cutting. Tip: set this Section\'s Background colour to match the section that follows for a seamless hand-off.', 'fw' ),
				'help'    => __( 'Under the hood: over the last part of the scroll the pinned stage\'s opacity eases to 0, revealing the Section background behind it; the pin then releases into the next section. "Hold" keeps the last frame fully opaque until the pin releases (a harder cut).', 'fw' ),
				'value'   => 'hold',
				'choices' => array(
					'hold' => __( 'Hold last frame (hard cut)', 'fw' ),
					'fade' => __( 'Fade to section colour (smooth)', 'fw' ),
				),
			),
			'exit_at' => $slider( __( 'Hand-off starts at (%)', 'fw' ), 78, 50, 95, 1, __( 'Fade only — how far through the story the fade begins. 78 = the last ~fifth of the scroll.', 'fw' ) ),
			'backdrop' => array(
				'type'         => 'multi-picker',
				'label'        => false,
				'desc'         => false,
				'value'        => array( 'source' => 'none' ),
				'show_borders' => false,
				'picker'       => array(
					'source' => array(
						'type'    => 'select',
						'label'   => __( 'Backdrop (stage)', 'fw' ),
						'desc'    => __( 'Stage layout only — a media layer behind the scenes, scrubbed by story progress. The camera-ride effect: a numbered frame sequence plays frame-by-frame as the visitor scrolls through the story.', 'fw' ),
						'value'   => 'none',
						'choices' => array(
							'none'     => __( 'None', 'fw' ),
							'frames'   => __( 'Image sequence — uploaded frames', 'fw' ),
							'sequence' => __( 'Image sequence — numbered URL pattern', 'fw' ),
							'video'    => __( 'Video (scrubbed)', 'fw' ),
							'image'    => __( 'Image (fixed)', 'fw' ),
						),
					),
				),
				'choices' => array(
					'frames' => array(
						'frames' => array(
							'type'        => 'multi-upload',
							'label'       => __( 'Frames', 'fw' ),
							'desc'        => __( 'Upload the frames in order (drag to reorder). Use evenly-sized images. Best for short rides; use the URL-pattern source for long (100+) sequences.', 'fw' ),
							'images_only' => true,
						),
						'fit' => array( 'type' => 'select', 'label' => __( 'Fit', 'fw' ), 'value' => 'cover', 'choices' => array( 'cover' => __( 'Cover', 'fw' ), 'contain' => __( 'Contain', 'fw' ) ) ),
						'phone_frames' => $phone_frames,
					),
					'sequence' => array(
						'url_pattern' => array(
							'type'  => 'text',
							'label' => __( 'Frame URL pattern', 'fw' ),
							'desc'  => __( 'Use %d where the frame number goes, e.g. /wp-content/uploads/ride/%d.webp', 'fw' ),
							'value' => '',
						),
						'count' => array( 'type' => 'text', 'label' => __( 'Frame count', 'fw' ), 'value' => '120' ),
						'start' => array( 'type' => 'text', 'label' => __( 'First frame number', 'fw' ), 'value' => '0' ),
						'pad'   => array( 'type' => 'text', 'label' => __( 'Zero-pad digits', 'fw' ), 'desc' => __( '0 = none; 4 makes frame 7 load as 0007.', 'fw' ), 'value' => '0' ),
						'fit'   => array( 'type' => 'select', 'label' => __( 'Fit', 'fw' ), 'value' => 'cover', 'choices' => array( 'cover' => __( 'Cover', 'fw' ), 'contain' => __( 'Contain', 'fw' ) ) ),
						'phone_frames' => $phone_frames,
					),
					'video' => array(
						'video_file' => array( 'type' => 'upload', 'label' => __( 'Video file', 'fw' ), 'images_only' => false ),
						'video_url'  => array( 'type' => 'text', 'label' => __( 'or Video URL', 'fw' ), 'desc' => __( 'Used when no file is uploaded. The video is paused and scrubbed by scroll.', 'fw' ), 'value' => '' ),
						'fit'        => array( 'type' => 'select', 'label' => __( 'Fit', 'fw' ), 'value' => 'cover', 'choices' => array( 'cover' => __( 'Cover', 'fw' ), 'contain' => __( 'Contain', 'fw' ) ) ),
					),
					'image' => array(
						'image' => array( 'type' => 'upload', 'label' => __( 'Image', 'fw' ), 'images_only' => true ),
						'fit'   => array( 'type' => 'select', 'label' => __( 'Fit', 'fw' ), 'value' => 'cover', 'choices' => array( 'cover' => __( 'Cover', 'fw' ), 'contain' => __( 'Contain', 'fw' ) ) ),
					),
				),
			),
			'backdrop_motion' => array(
				'type'    => 'select',
				'label'   => __( 'Backdrop Motion', 'fw' ),
				'desc'    => __( 'Stage only — move the backdrop as the story scrubs, to fake a camera gliding across it. Pan slides it; Dolly eases it closer (zoom); Pan + Dolly does both. The scene content sits still on top, so the motion reads as the camera, not the page.', 'fw' ),
				'help'    => __( 'Under the hood: the backdrop is transformed by story progress (0 to 1) — a translate for Pan and a scale for Dolly — every frame. Extra scale is added automatically so a pan never reveals an edge.', 'fw' ),
				'value'   => 'none',
				'choices' => array(
					'none'      => __( 'None (fixed)', 'fw' ),
					'pan'       => __( 'Pan', 'fw' ),
					'dolly'     => __( 'Dolly (zoom in)', 'fw' ),
					'pan_dolly' => __( 'Pan + Dolly', 'fw' ),
				),
			),
			'motion_direction' => array(
				'type'    => 'select',
				'label'   => __( 'Pan direction', 'fw' ),
				'desc'    => __( 'Which way the backdrop pans (Pan / Pan + Dolly only).', 'fw' ),
				'value'   => 'left',
				'choices' => array( 'left' => __( 'Left', 'fw' ), 'right' => __( 'Right', 'fw' ), 'up' => __( 'Up', 'fw' ), 'down' => __( 'Down', 'fw' ) ),
			),
			'motion_intensity' => $slider( __( 'Motion intensity', 'fw' ), 50, 0, 100, 5, __( 'How far the backdrop pans and how much it zooms.', 'fw' ) ),
			'pin_side' => array(
				'type'    => 'select',
				'label'   => __( 'Media side', 'fw' ),
				'desc'    => __( 'Which column is the pinned media panel — the other column holds the steps. "Top" pins the media as a full-width panel with the steps below it.', 'fw' ),
				'value'   => 'left',
				'choices' => array(
					'left'  => __( 'Media Left', 'fw' ),
					'right' => __( 'Media Right', 'fw' ),
					'top'   => __( 'Media Top (stacked)', 'fw' ),
				),
			),
			'media_height' => $slider( __( 'Media height (vh)', 'fw' ), 100, 60, 100, 5, __( 'Height of the pinned panel as a fraction of the viewport.', 'fw' ) ),
			'pin_offset'   => $slider( __( 'Pin offset (px)', 'fw' ), 0, 0, 160, 4, __( 'Gap from the top of the viewport where the panel pins (clear a sticky header).', 'fw' ) ),
			'activate_at'  => $slider( __( 'Activate at (%)', 'fw' ), 50, 20, 80, 5, __( 'Where in the viewport a step becomes active — its trigger line.', 'fw' ) ),
			'transition'   => $slider( __( 'Transition (s)', 'fw' ), 0.6, 0.2, 1.2, 0.05, __( 'Crossfade / transition duration between media states.', 'fw' ) ),
			'intensity'    => $slider( __( 'Intensity', 'fw' ), 0.5, 0, 1, 0.05, __( 'Strength of the chosen style — zoom amount, parallax rate, blur radius, drift distance, etc.', 'fw' ) ),
			'progress'     => array(
				'type'    => 'select',
				'label'   => __( 'Progress indicator', 'fw' ),
				'value'   => 'dots',
				'choices' => array(
					'dots' => __( 'Dots', 'fw' ),
					'bar'  => __( 'Bar', 'fw' ),
					'menu' => __( 'Scene menu (names, Stage only)', 'fw' ),
					'none' => __( 'None', 'fw' ),
				),
			),
			'scene_names'  => array(
				'type'  => 'textarea',
				'label' => __( 'Scene names', 'fw' ),
				'desc'  => __( 'Scene menu only. One name per line, in the order of the scenes. An empty line uses that scene\'s own heading.', 'fw' ),
				'value' => '',
			),
			'menu_colour'  => array(
				'type'  => 'rgba-color-picker',
				'label' => __( 'Scene menu highlight colour', 'fw' ),
				'desc'  => __( 'Scene menu only. The colour of the current name and the progress line. Empty = the text colour.', 'fw' ),
				'value' => '',
			),
			'menu_phone_all' => array(
				'type'         => 'switch',
				'label'        => __( 'Show every name on phones', 'fw' ),
				'desc'         => __( 'Scene menu only. On phones the menu normally shows just the current name; this shows them all as a row of buttons (they wrap onto a second line when they do not fit).', 'fw' ),
				'value'        => 'no',
				'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
				'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
			),
		);

		// Directional styles (Slide / Push / Cover / Clip Wipe / Curtain) get a Direction picker on
		// top of the shared options; "Default" keeps each style's natural direction.
		$opts_dir     = array_merge( array(
			'direction' => array(
				'type'    => 'select',
				'label'   => __( 'Direction', 'fw' ),
				'desc'    => __( 'Which way the transition travels. Default keeps the style\'s natural direction.', 'fw' ),
				'value'   => 'auto',
				'choices' => array(
					'auto'  => __( 'Default', 'fw' ),
					'up'    => __( 'Up', 'fw' ),
					'down'  => __( 'Down', 'fw' ),
					'left'  => __( 'Left', 'fw' ),
					'right' => __( 'Right', 'fw' ),
				),
			),
		), $opts );
		$directional = upw_scrollytelling_directional();

		// Mist: its own pictures (one per scene, with a phone set), where the cloud starts, its colour and length.
		$opts_mist = array_merge( array(
			'mist_pictures'       => array(
				'type'        => 'multi-upload',
				'label'       => __( 'Pictures, one per scene', 'fw' ),
				'desc'        => __( 'In the order of the scenes. They fill the screen behind the scenes ("cover") and the mist changes one into the next. Empty = each scene\'s own first picture.', 'fw' ),
				'images_only' => true,
			),
			'mist_pictures_phone' => array(
				'type'        => 'multi-upload',
				'label'       => __( 'Pictures for phones', 'fw' ),
				'desc'        => __( 'Optional, in the same order: taller or lighter pictures for screens up to 767 px wide.', 'fw' ),
				'images_only' => true,
			),
			'mist_x'              => $slider( __( 'The cloud starts at: across (%)', 'fw' ), 50, 0, 100, 1, __( 'A point in the picture (0 = its left edge), e.g. a spray\'s nozzle. It stays on that spot of the picture at every screen size.', 'fw' ) ),
			'mist_y'              => $slider( __( 'The cloud starts at: down (%)', 'fw' ), 50, 0, 100, 1, __( '0 = the top of the picture.', 'fw' ) ),
			'mist_x_phone'        => $slider( __( 'On the phone pictures: across (%)', 'fw' ), 50, 0, 100, 1, __( 'Used with the pictures for phones.', 'fw' ) ),
			'mist_y_phone'        => $slider( __( 'On the phone pictures: down (%)', 'fw' ), 50, 0, 100, 1 ),
			'mist_colour'         => array(
				'type'  => 'rgba-color-picker',
				'label' => __( 'Cloud colour', 'fw' ),
				'desc'  => __( 'Empty = a warm white.', 'fw' ),
				'value' => '',
			),
			'mist_duration'       => $slider( __( 'How long the change takes (s)', 'fw' ), 1.7, 0.6, 3, 0.1, __( 'It plays when the scene changes, at its own pace, not with the scroll.', 'fw' ) ),
		), $opts );

		// Pixel Wipe: a wave of squares covers the picture, the next scene comes in underneath, the squares clear.
		$opts_pxw = array_merge( array(
			'pxw_size'   => $slider( __( 'Square size (px)', 'fw' ), 32, 8, 120, 2 ),
			'pxw_colour' => array(
				'type'  => 'rgba-color-picker',
				'label' => __( 'Square colour', 'fw' ),
				'desc'  => __( 'Empty = the text colour.', 'fw' ),
				'value' => '',
			),
			'pxw_ragged' => $slider( __( 'Ragged edge (%)', 'fw' ), 50, 0, 100, 5, __( '0 = a straight front; higher = a looser, scattered front.', 'fw' ) ),
		), $opts_dir );

		$tiles   = array(  );
		$choices = array();
		foreach ( upw_scrollytelling_styles() as $key => $label ) {
			$tiles[ $key ]   = $tile( $key, $label );
			$group           = 'pixel_wipe' === $key ? $opts_pxw : ( in_array( $key, $directional, true ) ? $opts_dir : ( 'mist' === $key ? $opts_mist : $opts ) );
			$choices[ $key ] = array( 'group_scrollytelling_' . $key => array( 'type' => 'group', 'options' => $group ) );
		}

		// Alphabetize picker tiles by label (Off first) for easier scanning.
		uksort( $tiles, function ( $a, $b ) use ( $tiles ) {
			$rank = function ( $k ) { if ( $k === 'none' || $k === 'off' ) { return 0; } return 1; };
			$ra = $rank( $a ); $rb = $rank( $b );
			if ( $ra !== $rb ) { return $ra - $rb; }
			$la = isset( $tiles[ $a ]['label'] ) ? $tiles[ $a ]['label'] : $a;
			$lb = isset( $tiles[ $b ]['label'] ) ? $tiles[ $b ]['label'] : $b;
			return strcasecmp( (string) $la, (string) $lb );
		} );

		return array(
			'scrollytelling' => array(
				'type'         => 'multi-picker',
				'label'        => __( 'Scrollytelling', 'fw' ),
				'desc'         => __( 'Pin one column as a media panel while the other column\'s steps scroll past — the pinned media swaps to match the active step (Apple / Stripe style). Build it with TWO columns, or a Flexbox with TWO items: one holds the media layers (stack N images), the other holds N step blocks. Step 1 shows media 1, step 2 shows media 2, and so on.', 'fw' ),
				'help'         => __( 'Scrollytelling (Animation Engine): a pinned-media narrative — one column pins while the other\'s steps scroll, and the media transitions per step (Crossfade, Slide, Zoom, Clip Wipe, Blur, Ken Burns, Parallax Depth, Pixelate). Media layers map to steps by index. Pure CSS sticky + IntersectionObserver; honours "reduce motion" (media shows statically above each step) and loads only on pages that use it. On Sections and Flexboxes.', 'fw' ) . ( function_exists( 'upw_perf_note' ) ? ' ' . upw_perf_note() : '' ),
				'popover'      => true,
				'show_borders' => false,
				'value'        => array( 'mode' => 'off' ),
				'placeholder'  => __( 'Off', 'fw' ),
				'anim_meta'    => array( 'category' => __( 'Scroll', 'fw' ) ),
				'picker'       => array(
					'mode' => array(
						'type'    => 'image-picker',
						'label'   => false,
						'desc'    => __( 'Hover a tile to preview it larger.', 'fw' ),
						'value'   => 'off',
						'search'  => __( 'Search scenes…', 'fw' ),
						'choices' => $tiles,
					),
				),
				'choices' => $choices,
			),
		);
	}
endif;
