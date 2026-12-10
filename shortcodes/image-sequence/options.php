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
						'desc'    => __( '"Pin & scrub" holds the sequence full-screen while it plays with scroll; "Scrub in view" plays it as the element passes the viewport; "Autoplay" plays it on its own, looping; "Drag to turn" lets visitors drag (or swipe, or use the arrow keys) through the frames, like turning a product in a 360° viewer.', 'fw' ),
						'value'   => 'pin',
						'choices' => array(
							'pin'    => __( 'Pin & scrub (full-screen)', 'fw' ),
							'inview' => __( 'Scrub while in view', 'fw' ),
							'auto'   => __( 'Autoplay (loop)', 'fw' ),
							'drag'   => __( 'Drag to turn (360°)', 'fw' ),
						),
					),
					'fps' => array(
						'type'       => 'slider',
						'label'      => __( 'Frames per second — Autoplay', 'fw' ),
						'desc'       => __( 'How fast Autoplay runs through the frames. It pauses while the element is off screen.', 'fw' ),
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
					'pin_length' => array(
						'type'       => 'slider',
						'label'      => __( 'Scroll length (screens)', 'fw' ),
						'desc'       => __( 'How much scrolling the sequence spans while pinned. Higher = slower scrub.', 'fw' ),
						'value'      => 2,
						'properties' => array( 'min' => 1, 'max' => 6, 'step' => 1 ),
					),
					'direction' => array(
						'type'    => 'select',
						'label'   => __( 'Direction', 'fw' ),
						'value'   => 'forward',
						'choices' => array( 'forward' => __( 'Forward', 'fw' ), 'reverse' => __( 'Reverse', 'fw' ) ),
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
						'label'        => __( 'Height (px) — all modes except Pin', 'fw' ),
						'desc'         => __( 'The element height for "Scrub in view", "Autoplay" and "Drag to turn". Pinned mode is always full-screen.', 'fw' ),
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
);
