<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$itrail_color = function ( $label, $hex, $kind = 'bg' ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		return sc_color_field_compact( array( 'label' => $label, 'kind' => $kind, 'value' => array( 'predefined' => '', 'custom' => $hex ) ) );
	}
	return array( 'type' => 'color-picker', 'label' => $label, 'value' => $hex );
};

$itrail_slider = function ( $label, $value, $min, $max, $step, $desc = '' ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$itrail_ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
$itrail_base = $itrail_ext ? $itrail_ext->get_declared_URI( '/shortcodes/image-trail/static/img/styles' ) : '';
$itrail_tile = function ( $file, $label ) use ( $itrail_base ) {
	return array(
		'small' => array( 'src' => $itrail_base . '/' . $file . '.svg', 'height' => 66 ),
		'large' => array( 'src' => $itrail_base . '/' . $file . '.svg', 'height' => 140 ),
		'label' => $label,
	);
};

$options = array(
	'tab_pictures' => array(
		'title'   => __( 'Pictures', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_pictures' => array(
				'type'    => 'group',
				'options' => array(
					'images'   => array(
						'type'        => 'multi-upload',
						'label'       => __( 'Pictures', 'fw' ),
						'desc'        => __( 'Six to twelve work best. They appear in this order, then start again. Without any, plain cards are shown.', 'fw' ),
						'images_only' => true,
					),
					'img_size' => $itrail_slider( __( 'Picture width (px)', 'fw' ), 200, 60, 420, 10, __( 'Phones show them smaller.', 'fw' ) ),
					'shape'    => array(
						'type'    => 'select',
						'label'   => __( 'Shape', 'fw' ),
						'value'   => 'original',
						'choices' => array( 'original' => __( 'As uploaded', 'fw' ), 'square' => __( 'Square', 'fw' ), 'portrait' => __( 'Portrait', 'fw' ), 'landscape' => __( 'Landscape', 'fw' ), 'circle' => __( 'Circle', 'fw' ) ),
					),
					'radius'   => $itrail_slider( __( 'Rounded corners (px)', 'fw' ), 10, 0, 60, 1 ),
				),
			),
			'group_text'     => array(
				'type'    => 'group',
				'options' => array(
					'text' => array(
						'type'  => 'textarea',
						'label' => __( 'Words in the middle', 'fw' ),
						'desc'  => __( 'Optional. Shown when the element is on its own. Press Enter for a new line.', 'fw' ),
						'value' => '',
					),
					'tag'  => array(
						'type'    => 'select',
						'label'   => __( 'Words are a', 'fw' ),
						'value'   => 'h2',
						'choices' => array( 'h1' => __( 'Heading 1', 'fw' ), 'h2' => __( 'Heading 2', 'fw' ), 'h3' => __( 'Heading 3', 'fw' ), 'p' => __( 'Paragraph', 'fw' ) ),
					),
				),
			),
		),
	),

	'tab_trail' => array(
		'title'   => __( 'Trail', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_trail' => array(
				'type'    => 'group',
				'options' => array(
					'style'   => array(
						'type'       => 'image-picker',
						'label'      => __( 'How they come and go', 'fw' ),
						'show_label' => true,
						'value'      => 'pop',
						'help'       => function_exists( 'upw_perf_note' ) ? upw_perf_note() : '',
						'choices'    => array(
							'pop'   => $itrail_tile( 'pop', __( 'Pop', 'fw' ) ),
							'fade'  => $itrail_tile( 'fade', __( 'Fade', 'fw' ) ),
							'drift' => $itrail_tile( 'drift', __( 'Drift', 'fw' ) ),
							'fall'  => $itrail_tile( 'fall', __( 'Fall', 'fw' ) ),
							'spin'  => $itrail_tile( 'spin', __( 'Spin', 'fw' ) ),
							'wipe'  => $itrail_tile( 'wipe', __( 'Wipe', 'fw' ) ),
						),
					),
					'spacing_px' => $itrail_slider( __( 'Space between pictures (px)', 'fw' ), 90, 30, 300, 5, __( 'How far the mouse moves before the next picture.', 'fw' ) ),
					'stay'    => $itrail_slider( __( 'Each stays for (seconds)', 'fw' ), 1.2, 0.4, 4, 0.1 ),
					'lean'    => $itrail_slider( __( 'Lean (°)', 'fw' ), 8, 0, 30, 1, __( 'Each picture leans a little, up to this much. 0 keeps them straight.', 'fw' ) ),
					'auto'    => array(
						'type'    => 'select',
						'label'   => __( 'Plays by itself', 'fw' ),
						'desc'    => __( 'When nobody is moving a mouse or a finger over it.', 'fw' ),
						'value'   => 'touch',
						'choices' => array( 'touch' => __( 'On phones and tablets', 'fw' ), 'always' => __( 'Everywhere', 'fw' ), 'never' => __( 'Never', 'fw' ) ),
					),
				),
			),
		),
	),

	'tab_style' => array(
		'title'   => __( 'Style', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_placement' => array(
				'type'    => 'group',
				'options' => array(
					'placement' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'mode' => 'inline' ),
						'picker'       => array(
							'mode' => array(
								'type'    => 'select',
								'label'   => __( 'Placement', 'fw' ),
								'desc'    => __( '"The whole section" leaves the trail anywhere in the Section this element is in.', 'fw' ),
								'choices' => array( 'inline' => __( 'On its own', 'fw' ), 'section' => __( 'The whole section', 'fw' ) ),
							),
						),
						'choices'      => array(
							'inline' => array(
								'height'  => array( 'type' => 'number', 'label' => __( 'Height (px)', 'fw' ), 'value' => 520, 'min' => 120, 'step' => 10, 'numeric_type' => 'integer' ),
								'rounded' => array( 'type' => 'number', 'label' => __( 'Rounded corners of the area (px)', 'fw' ), 'value' => 0, 'min' => 0, 'step' => 1, 'numeric_type' => 'integer' ),
							),
						),
					),
					'layer'     => array(
						'type'    => 'select',
						'label'   => __( 'Pictures appear', 'fw' ),
						'value'   => 'behind',
						'choices' => array( 'behind' => __( 'Behind the text', 'fw' ), 'front' => __( 'In front of the text', 'fw' ) ),
					),
					'opacity'   => $itrail_slider( __( 'Picture strength (%)', 'fw' ), 100, 10, 100, 5, __( 'Lower it to keep text on top easy to read.', 'fw' ) ),
				),
			),
			'group_colors'    => array(
				'type'    => 'group',
				'options' => array(
					'background' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'mode' => 'none' ),
						'picker'       => array(
							'mode' => array(
								'type'    => 'select',
								'label'   => __( 'Background', 'fw' ),
								'choices' => array( 'none' => __( 'None (see through)', 'fw' ), 'color' => __( 'A color', 'fw' ) ),
							),
						),
						'choices'      => array(
							'color' => array( 'color' => $itrail_color( __( 'Background color', 'fw' ), '#111614' ) ),
						),
					),
					'text_color' => $itrail_color( __( 'Words color', 'fw' ), '', 'text' ),
					'shadow'     => array(
						'type'         => 'switch',
						'label'        => __( 'Shadow under the pictures', 'fw' ),
						'value'        => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
				),
			),
			'group_spacings'  => array(
				'type'    => 'group',
				'options' => array(
					'spacing' => array(
						'type'  => 'spacing',
						'label' => __( 'Margin & Padding', 'fw' ),
						'help'  => function_exists( 'sc_styling_help_text' ) ? sc_styling_help_text( 'spacing' ) : '',
					),
				),
			),
		),
	),

	'tab_animation' => array(
		'title'   => __( 'Animations', 'fw' ),
		'type'    => 'tab',
		'options' => function_exists( 'sc_get_animation_fields' ) ? sc_get_animation_fields() : array(),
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
