<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$options = array(
	'tab_content' => array(
		'title'   => __( 'Frames', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_frames' => array(
				'type'    => 'group',
				'options' => array(
					// Canonical multi-picker: top-level label/desc false; label lives on the picker.
					'frames_source' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'source' => 'upload' ),
						'picker'       => array(
							'source' => array(
								'type'    => 'select',
								'label'   => __( 'Frames from', 'fw' ),
								'desc'    => __( 'Where the sequence frames come from. A zip is easiest: one file, unpacked for you. Pick frames one by one for a short set, or use a URL pattern for frames hosted elsewhere.', 'fw' ),
								'choices' => array(
									'upload'  => __( 'Uploaded frames', 'fw' ),
									'zip'     => __( 'A zip of frames', 'fw' ),
									'pattern' => __( 'Numbered URL pattern', 'fw' ),
								),
							),
						),
						'choices' => array(
							'upload' => array(
								'frames' => array(
									'label'       => __( 'Frames', 'fw' ),
									'desc'        => __( 'Upload the frames in order (drag to reorder). Use evenly-sized images.', 'fw' ),
									'type'        => 'multi-upload',
									'images_only' => true,
								),
							),
							'zip' => array(
								'file' => array(
									'label'       => __( 'Frames zip', 'fw' ),
									'desc'        => __( 'One .zip of pictures (WebP, JPG, PNG or AVIF), up to 600. They play in the order of their names: frame-1, frame-2 … frame-10.', 'fw' ),
									'type'        => 'upload',
									'images_only' => false,
									'files_ext'   => array( 'zip' ),
								),
							),
							'pattern' => array(
								'url_pattern' => array(
									'type'  => 'text',
									'label' => __( 'URL pattern', 'fw' ),
									'desc'  => __( 'Use %d where the frame number goes, e.g. https://site.com/seq/frame_%d.jpg', 'fw' ),
									'value' => '',
								),
								'count' => array(
									'type'         => 'number',
									'label'        => __( 'Frame count', 'fw' ),
									'value'        => 60,
									'min'          => 1,
									'step'         => 1,
									'numeric_type' => 'integer',
								),
								'start' => array(
									'type'         => 'number',
									'label'        => __( 'Start number', 'fw' ),
									'desc'         => __( 'The first frame number (often 0 or 1).', 'fw' ),
									'value'        => 1,
									'min'          => 0,
									'step'         => 1,
									'numeric_type' => 'integer',
								),
								'pad' => array(
									'type'         => 'number',
									'label'        => __( 'Zero-pad digits', 'fw' ),
									'desc'         => __( '0 = none. e.g. 4 makes frame_0007.jpg.', 'fw' ),
									'value'        => 0,
									'min'          => 0,
									'max'          => 8,
									'step'         => 1,
									'numeric_type' => 'integer',
								),
							),
						),
					),
					'phone_frames' => array(
						'label'       => __( 'Lighter frames for phones', 'fw' ),
						'desc'        => __( 'Optional. A second .zip of the same sequence, with smaller or fewer pictures. Phones load this one instead, so the page stays light there. Empty = phones use the frames above.', 'fw' ),
						'type'        => 'upload',
						'images_only' => false,
						'files_ext'   => array( 'zip' ),
					),
				),
			),
		),
	),

	'tab_playback' => array(
		'title'   => __( 'Playback', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_playback' => array(
				'type'    => 'group',
				'options' => array(
					'mode' => array(
						'type'    => 'select',
						'label'   => __( 'Mode', 'fw' ),
						'desc'    => __( '"Pin & scrub" holds the sequence full-screen while it plays with scroll; "Scrub in view" plays it as the element passes the viewport; "Autoplay" plays it on its own, looping; "Drag to turn" lets visitors drag (or swipe, or use the arrow keys) through the frames, like turning a product in a 360° viewer; "Play on arrival, then scroll" plays the first part once by itself, then follows the scroll (its settings are on the Arrival tab).', 'fw' ),
						'value'   => 'pin',
						'choices' => array(
							'pin'    => __( 'Pin & scrub (full-screen)', 'fw' ),
							'inview' => __( 'Scrub while in view', 'fw' ),
							'auto'   => __( 'Autoplay (loop)', 'fw' ),
							'drag'   => __( 'Drag to turn (360°)', 'fw' ),
							'arrive' => __( 'Play on arrival, then scroll', 'fw' ),
						),
					),
					'fps' => array(
						'type'       => 'slider',
						'label'      => __( 'Frames per second — Autoplay, Arrival', 'fw' ),
						'desc'       => __( 'How fast the frames run by themselves. Autoplay pauses while the element is off screen.', 'fw' ),
						'value'      => 24,
						'properties' => array( 'min' => 4, 'max' => 60, 'step' => 1 ),
					),
					'loop' => array(
						'type'    => 'select',
						'label'   => __( 'Loop — Autoplay', 'fw' ),
						'value'   => 'loop',
						'choices' => array( 'loop' => __( 'Start over at the end', 'fw' ), 'pingpong' => __( 'Play back and forth', 'fw' ) ),
					),
					'wrap' => array(
						'type'         => 'switch',
						'label'        => __( 'Turn all the way round — Drag to turn', 'fw' ),
						'desc'         => __( 'On for frames that go full circle (a 360° turntable): dragging past the last frame continues from the first. Off stops at the first and last frame.', 'fw' ),
						'value'        => 'yes',
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
					),
					'scroll_turn' => array(
						'type'         => 'switch',
						'label'        => __( 'Also turn with the scroll — Drag to turn', 'fw' ),
						'desc'         => __( 'The pictures turn about a third of the way round while the element crosses the screen, which shows that it can be turned. Dragging adds to it. Off for visitors whose device asks for less motion.', 'fw' ),
						'value'        => 'no',
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
					),
					'pin_length' => array(
						'type'       => 'slider',
						'label'      => __( 'Scroll length (screens)', 'fw' ),
						'desc'       => __( 'How much scrolling the sequence spans while pinned. Higher = slower scrub.', 'fw' ),
						'value'      => 2,
						'properties' => array( 'min' => 1, 'max' => 6, 'step' => 0.1 ),
					),
					'smooth' => array(
						'type'         => 'switch',
						'label'        => __( 'Smooth — scroll modes', 'fw' ),
						'desc'         => __( 'The sequence glides to where the scroll is, and each picture blends into the next, so it looks like a film and not like separate pictures.', 'fw' ),
						'value'        => 'no',
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
					),
					'direction' => array(
						'type'    => 'select',
						'label'   => __( 'Direction', 'fw' ),
						'value'   => 'forward',
						'choices' => array( 'forward' => __( 'Forward', 'fw' ), 'reverse' => __( 'Reverse', 'fw' ) ),
					),
					'still_frame' => array(
						'type'    => 'select',
						'label'   => __( 'Still picture', 'fw' ),
						'desc'    => __( 'Shown to visitors whose device asks for less motion, and when JavaScript is off. Pick the picture that tells the story on its own.', 'fw' ),
						'value'   => '',
						'choices' => array(
							''       => __( 'Automatic', 'fw' ),
							'first'  => __( 'First picture', 'fw' ),
							'middle' => __( 'Middle picture', 'fw' ),
							'last'   => __( 'Last picture', 'fw' ),
							'entrance' => __( 'End of the entrance (Arrival)', 'fw' ),
						),
					),
				),
			),
		),
	),

	'tab_arrive' => array(
		'title'   => __( 'Arrival', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_arrive' => array(
				'type'    => 'group',
				'options' => array(
					'entrance_end' => array(
						'type'       => 'slider',
						'label'      => __( 'The entrance ends at (%)', 'fw' ),
						'desc'       => __( 'These settings are for the mode "Play on arrival, then scroll". The first part of the pictures plays once when the visitor arrives; this is where it stops. The pictures after it are used for the slow sway.', 'fw' ),
						'value'      => 100,
						'properties' => array( 'min' => 10, 'max' => 100, 'step' => 1 ),
					),
					'sway' => array(
						'type'       => 'slider',
						'label'      => __( 'Sway (seconds there and back)', 'fw' ),
						'desc'       => __( 'While nobody scrolls, the pictures after the entrance play slowly forth and back. 0 = it stands still.', 'fw' ),
						'value'      => 10,
						'properties' => array( 'min' => 0, 'max' => 30, 'step' => 1 ),
					),
					'lean' => array(
						'type'         => 'switch',
						'label'        => __( 'Lean with the mouse', 'fw' ),
						'desc'         => __( 'The same pictures follow the mouse a little from side to side.', 'fw' ),
						'value'        => 'no',
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
					),
					'rewind_to' => array(
						'type'       => 'slider',
						'label'      => __( 'Scrolling takes it back to (%)', 'fw' ),
						'desc'       => __( 'Scrolling on plays the entrance backwards, down to this much of it. 100 = it stays as it is.', 'fw' ),
						'value'      => 0,
						'properties' => array( 'min' => 0, 'max' => 100, 'step' => 1 ),
					),
					'out_grow' => array(
						'type'       => 'slider',
						'label'      => __( 'Grow on the way out (times)', 'fw' ),
						'desc'       => __( 'How large the picture becomes while the visitor scrolls on. 1 = it keeps its size.', 'fw' ),
						'value'      => 1,
						'properties' => array( 'min' => 1, 'max' => 3, 'step' => 0.1 ),
					),
					'out_x' => array(
						'type'       => 'slider',
						'label'      => __( 'Grow from: across (%)', 'fw' ),
						'value'      => 50,
						'properties' => array( 'min' => 0, 'max' => 100, 'step' => 1 ),
					),
					'out_y' => array(
						'type'       => 'slider',
						'label'      => __( 'Grow from: down (%)', 'fw' ),
						'value'      => 50,
						'properties' => array( 'min' => 0, 'max' => 100, 'step' => 1 ),
					),
					'fade_from' => array(
						'type'       => 'slider',
						'label'      => __( 'Fade out from (% of the scroll)', 'fw' ),
						'desc'       => __( 'Leave both fade settings at 0 for no fade.', 'fw' ),
						'value'      => 0,
						'properties' => array( 'min' => 0, 'max' => 100, 'step' => 1 ),
					),
					'fade_to' => array(
						'type'       => 'slider',
						'label'      => __( 'Gone at (% of the scroll)', 'fw' ),
						'desc'       => __( 'For the words around it, the section holding this element gets --seq-play and --seq-scroll (both 0 to 1) and the class is-seq-arrived, to use in Custom CSS. A link to #replay in that section plays the entrance again.', 'fw' ),
						'value'      => 0,
						'properties' => array( 'min' => 0, 'max' => 100, 'step' => 1 ),
					),
				),
			),
		),
	),

	'tab_style' => array(
		'title'   => __( 'Style', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_style' => array(
				'type'    => 'group',
				'options' => array(
					'fit' => array(
						'type'    => 'select',
						'label'   => __( 'Fit', 'fw' ),
						'value'   => 'cover',
						'choices' => array( 'cover' => __( 'Cover (fill, crop)', 'fw' ), 'contain' => __( 'Contain (letterbox)', 'fw' ) ),
					),
					'height' => array(
						'type'         => 'number',
						'label'        => __( 'Height (px) — all modes except Pin and Arrival', 'fw' ),
						'desc'         => __( 'The element height for "Scrub in view", "Autoplay" and "Drag to turn". The pinned modes are always full-screen.', 'fw' ),
						'value'        => 520,
						'min'          => 160,
						'step'         => 10,
						'numeric_type' => 'integer',
					),
					'bg' => function_exists( 'sc_color_field_compact' )
						? sc_color_field_compact( array( 'label' => __( 'Background', 'fw' ), 'kind' => 'bg', 'value' => array( 'predefined' => '', 'custom' => '#0b0f1a' ) ) )
						: array( 'type' => 'color-picker', 'label' => __( 'Background', 'fw' ), 'value' => '#0b0f1a' ),
				),
			),
		),
	),
	'tab_advanced'  => array(
		'title'   => __( 'Advanced', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'advanced_settings' => array(
				'type'    => 'group',
				'options' => function_exists( 'sc_get_advanced_tab' ) ? sc_get_advanced_tab() : array(),
			),
		),
	),
);
