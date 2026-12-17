<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$color = function ( $label, $desc, $kind = 'text' ) {
	return function_exists( 'sc_color_field_compact' )
		? sc_color_field_compact( array( 'label' => $label, 'desc' => $desc, 'kind' => $kind ) )
		: array( 'type' => 'color-picker', 'label' => $label, 'desc' => $desc, 'value' => '' );
};
$slider = function ( $label, $desc, $value, $min, $max, $step ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$options = array(
	'tab_content' => array(
		'type'    => 'tab',
		'title'   => __( 'Content', 'fw' ),
		'options' => array(
			'group_passage' => array(
				'type'    => 'group',
				'options' => array(
					'passage' => array(
						'type'  => 'textarea',
						'label' => __( 'Passage', 'fw' ),
						'desc'  => __( 'The full text that gets struck out. Put the words to keep in double square brackets: [[Before]] the expiry of the period … [[you]] shall … [[sign,]]. Read in order, the kept words are the heading.', 'fw' ),
						'value' => __( 'The definitions in the schedule apply to this agreement. [[Read]] together with the annexes, and notwithstanding anything to the contrary, [[the]] parties accept that each clause, however [[small,]] is binding, and that the customer has had every opportunity to review the [[print]] and to raise any question before the date set out above.', 'fw' ),
					),
					'heading' => array(
						'type'    => 'select',
						'label'   => __( 'Heading tag', 'fw' ),
						'desc'    => __( 'Choose H1 when this opens the page.', 'fw' ),
						'value'   => 'h2',
						'choices' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ),
					),
					'lines' => array(
						'type'  => 'textarea',
						'label' => __( 'Heading lines', 'fw' ),
						'desc'  => __( 'Optional. Type the heading with a new line where it should break. Only the breaks are used; the words always come from the passage. Empty = it breaks by itself.', 'fw' ),
						'value' => '',
					),
					'lines_phone' => array(
						'type'  => 'textarea',
						'label' => __( 'Heading lines on phones', 'fw' ),
						'desc'  => __( 'Optional. The same for phones, where shorter lines let the words be bigger. Empty = same as above.', 'fw' ),
						'value' => '',
					),
				),
			),
			'group_more' => array(
				'type'    => 'group',
				'options' => array(
					'text' => array(
						'type'  => 'textarea',
						'label' => __( 'Text below', 'fw' ),
						'desc'  => __( 'Stays at the bottom of the screen the whole time. Leave empty for none.', 'fw' ),
						'value' => '',
					),
					'btn_text' => array( 'type' => 'text', 'label' => __( 'Button', 'fw' ), 'value' => '' ),
					'btn_link' => array( 'type' => 'text', 'label' => __( 'Button link', 'fw' ), 'value' => '' ),
					'btn_style' => array(
						'type'    => 'select',
						'label'   => __( 'Button style', 'fw' ),
						'value'   => function_exists( 'sc_get_button_style_default' ) ? sc_get_button_style_default() : '',
						'choices' => function_exists( 'sc_get_button_style_choices' ) ? sc_get_button_style_choices() : array(),
					),
				),
			),
		),
	),

	'tab_look' => array(
		'type'    => 'tab',
		'title'   => __( 'Look', 'fw' ),
		'options' => array(
			'group_size' => array(
				'type'    => 'group',
				'options' => array(
					'passage_size'   => $slider( __( 'Passage size', 'fw' ), __( 'In px. 0 = as large as fits the screen. A long passage is made smaller by itself so it always fits.', 'fw' ), 0, 0, 80, 1 ),
					'heading_size'   => $slider( __( 'Heading size', 'fw' ), __( 'In px, on computers. 0 = as large as fits the screen.', 'fw' ), 0, 0, 300, 2 ),
					'heading_tablet' => $slider( __( 'Heading size on tablets', 'fw' ), __( 'In px. 0 = as large as fits the screen.', 'fw' ), 0, 0, 240, 2 ),
					'heading_phone'  => $slider( __( 'Heading size on phones', 'fw' ), __( 'In px. 0 = as large as fits the screen.', 'fw' ), 0, 0, 160, 2 ),
					'top_space'      => $slider( __( 'Space at the top', 'fw' ), __( 'In px. Room for a header that sits over this screen.', 'fw' ), 32, 0, 200, 4 ),
				),
			),
			'group_colors' => array(
				'type'    => 'group',
				'options' => array(
					'passage_color' => $color( __( 'Passage colour', 'fw' ), __( 'Empty = the text colour around it.', 'fw' ) ),
					'struck_color'  => $color( __( 'Struck words', 'fw' ), __( 'The colour a word turns once the line is through it. Empty = a paler passage colour.', 'fw' ) ),
					'pen_color'     => $color( __( 'Pen colour', 'fw' ), __( 'The line through the words. Empty = the passage colour.', 'fw' ) ),
					'pen_width'     => $slider( __( 'Pen thickness', 'fw' ), __( 'In % of the letter size.', 'fw' ), 9, 3, 25, 1 ),
					'heading_color' => $color( __( 'Heading colour', 'fw' ), __( 'Empty = the passage colour.', 'fw' ) ),
					'marker'        => array(
						'type'         => 'switch',
						'label'        => __( 'Marker behind the kept words', 'fw' ),
						'value'        => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'marker_color'  => $color( __( 'Marker colour', 'fw' ), __( 'Empty = yellow.', 'fw' ), 'bg' ),
				),
			),
		),
	),

	'tab_motion' => array(
		'type'    => 'tab',
		'title'   => __( 'Motion', 'fw' ),
		'options' => array(
			'group_motion' => array(
				'type'    => 'group',
				'options' => array(
					'length' => $slider( __( 'Length', 'fw' ), __( 'In screens. 3 = the words stay in place while the visitor scrolls two more screens.', 'fw' ), 3, 2, 8, 0.5 ),
					'swipe'  => array(
						'type'         => 'switch',
						'label'        => __( 'Marker swipes in', 'fw' ),
						'desc'         => __( 'When it first comes into view, the marker is drawn over the kept words one after another.', 'fw' ),
						'value'        => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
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
