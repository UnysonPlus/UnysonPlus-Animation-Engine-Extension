<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$color = function ( $label, $desc, $kind = 'bg' ) {
	return function_exists( 'sc_color_field_compact' )
		? sc_color_field_compact( array( 'label' => $label, 'desc' => $desc, 'kind' => $kind ) )
		: array( 'type' => 'color-picker', 'label' => $label, 'desc' => $desc, 'value' => '' );
};
$slider = function ( $label, $desc, $value, $min, $max, $step = 1 ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$options = array(
	'tab_content' => array(
		'type'    => 'tab',
		'title'   => __( 'Content', 'fw' ),
		'options' => array(
			'group_items' => array(
				'type'    => 'group',
				'options' => array(
					'items'      => array(
						'type'            => 'addable-popup',
						'label'           => __( 'Passes', 'fw' ),
						'popup-title'     => __( 'Add / Edit Pass', 'fw' ),
						'size'            => 'medium',
						'add-button-text' => __( 'Add pass', 'fw' ),
						'template'        => '{{- title || "Pass" }}',
						'value'           => array(
							array( 'title' => __( 'Design Week', 'fw' ), 'text' => __( 'What a form should never ask', 'fw' ), 'small' => __( 'Spring', 'fw' ) ),
							array( 'title' => __( 'Front Desk', 'fw' ), 'text' => __( 'Sit with the people who answer the phone', 'fw' ), 'small' => __( 'Summer', 'fw' ) ),
							array( 'title' => __( 'Slow Web Day', 'fw' ), 'text' => __( 'Nobody reads your spinner', 'fw' ), 'small' => __( 'Autumn', 'fw' ) ),
						),
						'popup-options'   => array(
							'title' => array( 'type' => 'text', 'label' => __( 'Title', 'fw' ), 'value' => '' ),
							'text'  => array( 'type' => 'textarea', 'label' => __( 'Text', 'fw' ), 'value' => '' ),
							'small' => array( 'type' => 'text', 'label' => __( 'Small line', 'fw' ), 'desc' => __( 'At the bottom: a place, a year.', 'fw' ), 'value' => '' ),
							'color' => $color( __( 'Card colour', 'fw' ), __( 'Empty = white.', 'fw' ) ),
							'ink'   => $color( __( 'Text colour', 'fw' ), __( 'Empty = near-black.', 'fw' ), 'text' ),
						),
					),
					'heading'    => array(
						'type'    => 'select',
						'label'   => __( 'Title tag', 'fw' ),
						'value'   => 'h3',
						'choices' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Plain text', 'fw' ) ),
					),
					'strap_text' => array( 'type' => 'text', 'label' => __( 'Text on the strap', 'fw' ), 'desc' => __( 'Repeated along the strap. Empty = a plain strap.', 'fw' ), 'value' => __( 'ALL AREAS', 'fw' ) ),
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
					'texture'       => array( 'type' => 'upload', 'label' => __( 'Card surface', 'fw' ), 'desc' => __( 'Optional. A tiling picture of paper, plastic or cloth, for every card.', 'fw' ), 'images_only' => true ),
					'texture_blend' => array(
						'type'    => 'select',
						'label'   => __( 'Picture and colour', 'fw' ),
						'value'   => 'overlay',
						'choices' => array( 'normal' => __( 'Picture as it is', 'fw' ), 'overlay' => __( 'Mixed, keeps the colour', 'fw' ), 'multiply' => __( 'Mixed, darker', 'fw' ) ),
					),
					'strap_color'   => $color( __( 'Strap colour', 'fw' ), __( 'Empty = your theme\'s primary colour.', 'fw' ) ),
					'strap_ink'     => $color( __( 'Strap text colour', 'fw' ), __( 'Empty = white.', 'fw' ), 'text' ),
					'hole_color'    => $color( __( 'Colour in the slots', 'fw' ), __( 'The page shows through the slot each clip hangs in: choose the section\'s colour. Empty = a dark slot.', 'fw' ) ),
				),
			),
		),
	),
	'tab_size' => array(
		'type'    => 'tab',
		'title'   => __( 'Size', 'fw' ),
		'options' => array(
			'group_cols' => array(
				'type'    => 'group',
				'options' => array(
					'cols'        => $slider( __( 'Passes on one strap', 'fw' ), __( 'On computers. More passes get a second strap below.', 'fw' ), 6, 1, 8 ),
					'cols_tablet' => $slider( __( 'Passes on one strap, tablets', 'fw' ), '', 3, 1, 6 ),
					'cols_phone'  => $slider( __( 'Passes on one strap, phones', 'fw' ), '', 2, 1, 3 ),
				),
			),
			'group_card' => array(
				'type'    => 'group',
				'options' => array(
					'card_width'        => $slider( __( 'Card width', 'fw' ), __( 'In px. Made narrower by itself where the passes would touch.', 'fw' ), 184, 100, 360, 2 ),
					'card_height'       => $slider( __( 'Card height', 'fw' ), __( 'In px. A card with more text grows.', 'fw' ), 250, 100, 480, 2 ),
					'card_width_phone'  => $slider( __( 'Card width on phones', 'fw' ), __( 'In px.', 'fw' ), 156, 90, 300, 2 ),
					'card_height_phone' => $slider( __( 'Card height on phones', 'fw' ), __( 'In px.', 'fw' ), 220, 90, 420, 2 ),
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
