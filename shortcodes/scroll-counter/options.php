<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$slider = function ( $label, $desc, $value, $min, $max, $step ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};
$yesno = function ( $label, $desc, $value ) {
	return array(
		'type'         => 'switch',
		'label'        => $label,
		'desc'         => $desc,
		'value'        => $value,
		'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
		'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
	);
};

$options = array(
	'tab_count' => array(
		'type'    => 'tab',
		'title'   => __( 'Count', 'fw' ),
		'options' => array(
			'group_count' => array(
				'type'    => 'group',
				'options' => array(
					'follow' => array(
						'type'    => 'select',
						'label'   => __( 'Counts with', 'fw' ),
						'desc'    => __( 'What moves it from 0 to 100%. A film: the Image Sequence in the same section, as far as it shows. A story: the Scrollytelling Stage it is in.', 'fw' ),
						'value'   => 'section',
						'choices' => array(
							'sequence' => __( 'The Image Sequence in this section', 'fw' ),
							'story'    => __( 'The Scrollytelling Stage it is in', 'fw' ),
							'section'  => __( 'Its section passing through the screen', 'fw' ),
							'page'     => __( 'The whole page', 'fw' ),
						),
					),
					'format' => array(
						'type'    => 'select',
						'label'   => __( 'It shows', 'fw' ),
						'value'   => 'number',
						'choices' => array(
							'number' => __( 'A number', 'fw' ),
							'time'   => __( 'A time of day (write the values as 05:50)', 'fw' ),
						),
					),
					'points' => array(
						'type'            => 'addable-popup',
						'label'           => __( 'Values', 'fw' ),
						'desc'            => __( 'What it shows at each point. Between two points it counts evenly, or holds the earlier value (see below).', 'fw' ),
						'template'        => '{{- at }}% → {{- value }}',
						'size'            => 'small',
						'value'           => array(
							array( 'at' => 0, 'value' => '0' ),
							array( 'at' => 100, 'value' => '100' ),
						),
						'popup-options'   => array(
							'at'    => $slider( __( 'At (% of the way)', 'fw' ), '', 0, 0, 100, 0.5 ),
							'value' => array( 'type' => 'text', 'label' => __( 'It shows', 'fw' ), 'desc' => __( 'A number (57, 2.5, -3) or a time (05:50).', 'fw' ), 'value' => '' ),
						),
					),
					'between' => array(
						'type'    => 'select',
						'label'   => __( 'Between two values', 'fw' ),
						'value'   => 'count',
						'choices' => array(
							'count' => __( 'Count evenly from one to the next', 'fw' ),
							'step'  => __( 'Keep the earlier value until the next point', 'fw' ),
						),
					),
					'prefix' => array( 'type' => 'text', 'label' => __( 'Before it', 'fw' ), 'value' => '' ),
					'suffix' => array( 'type' => 'text', 'label' => __( 'After it', 'fw' ), 'desc' => __( 'For example "of 57 facets" or "%".', 'fw' ), 'value' => '' ),
					'show_from' => $slider( __( 'Shown from (% of the way)', 'fw' ), __( 'It fades in just before this point.', 'fw' ), 0, 0, 100, 1 ),
					'show_to'   => $slider( __( 'Shown until (% of the way)', 'fw' ), __( 'It fades out just after this point. 0 and 100 = always shown.', 'fw' ), 100, 0, 100, 1 ),
					'hidden'    => $yesno( __( 'Hide from screen readers', 'fw' ), __( 'Yes when the text around it already says the same. A screen reader would otherwise read a number that keeps changing.', 'fw' ), 'yes' ),
				),
			),
		),
	),
	'tab_look' => array(
		'type'    => 'tab',
		'title'   => __( 'Look', 'fw' ),
		'options' => array(
			'group_look' => array(
				'type'    => 'group',
				'options' => array(
					'tag' => array(
						'type'    => 'select',
						'label'   => __( 'Tag', 'fw' ),
						'value'   => 'div',
						'choices' => array( 'div' => 'div', 'p' => 'p', 'h2' => 'H2', 'h3' => 'H3' ),
					),
					'size'        => $slider( __( 'Size of the number', 'fw' ), __( 'In px on computers. It grows and shrinks with the window. 0 = the size of the text around it.', 'fw' ), 0, 0, 300, 2 ),
					'size_phone'  => $slider( __( 'Size on phones', 'fw' ), __( 'In px. 0 = the size above, made smaller to fit.', 'fw' ), 0, 0, 200, 2 ),
					'even_digits' => $yesno( __( 'Every digit the same width', 'fw' ), __( 'So the number does not shake while it counts.', 'fw' ), 'yes' ),
					'color' => function_exists( 'sc_color_field_compact' )
						? sc_color_field_compact( array( 'label' => __( 'Colour', 'fw' ), 'kind' => 'text' ) )
						: array( 'type' => 'color-picker', 'label' => __( 'Colour', 'fw' ), 'value' => '' ),
				),
			),
		),
	),
	'tab_advanced' => array(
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
