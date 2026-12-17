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
$text = function ( $label, $value = '', $desc = '', $type = 'text' ) {
	return array( 'type' => $type, 'label' => $label, 'desc' => $desc, 'value' => $value );
};
$image = function ( $label, $desc ) {
	return array( 'type' => 'upload', 'label' => $label, 'desc' => $desc, 'images_only' => true );
};
$blend = array(
	'type'    => 'select',
	'label'   => __( 'Picture and colour', 'fw' ),
	'desc'    => __( 'How the surface picture sits on the colour.', 'fw' ),
	'value'   => 'overlay',
	'choices' => array(
		'normal'   => __( 'Picture as it is', 'fw' ),
		'overlay'  => __( 'Mixed, keeps the colour', 'fw' ),
		'multiply' => __( 'Mixed, darker', 'fw' ),
	),
);
$surface = __( 'Optional. A tiling picture of paper, plastic or cloth.', 'fw' );

$options = array(
	'tab_front' => array(
		'type'    => 'tab',
		'title'   => __( 'Front', 'fw' ),
		'options' => array(
			'group_front' => array(
				'type'    => 'group',
				'options' => array(
					'photo'          => $image( __( 'Photo', 'fw' ), __( 'A portrait cut out of its background looks best.', 'fw' ) ),
					'photo_bg'       => $color( __( 'Behind the photo', 'fw' ), __( 'Empty = your theme\'s primary colour.', 'fw' ) ),
					'photo_bg_image' => $image( __( 'Picture behind the photo', 'fw' ), $surface ),
					'name'           => $text( __( 'Big name', 'fw' ), __( 'ALEX', 'fw' ), __( 'Short is best: a first name or a brand.', 'fw' ) ),
					'left'           => $text( __( 'Small text, left', 'fw' ), __( "Alex Rowan\nWeb developer", 'fw' ), __( 'A new line here is a new line on the card.', 'fw' ), 'textarea' ),
					'right'          => $text( __( 'Small text, right', 'fw' ), __( 'All areas', 'fw' ), '', 'textarea' ),
				),
			),
		),
	),
	'tab_back' => array(
		'type'    => 'tab',
		'title'   => __( 'Back', 'fw' ),
		'options' => array(
			'group_back' => array(
				'type'    => 'group',
				'options' => array(
					'back_name' => $text( __( 'Big name', 'fw' ), '', __( 'Empty = the same as on the front.', 'fw' ) ),
					'back_line' => $text( __( 'Line below it', 'fw' ), __( 'Same from both sides.', 'fw' ) ),
					'rows'      => array(
						'type'            => 'addable-popup',
						'label'           => __( 'Details', 'fw' ),
						'desc'            => __( 'Up to four fit well.', 'fw' ),
						'popup-title'     => __( 'Add / Edit Detail', 'fw' ),
						'size'            => 'small',
						'add-button-text' => __( 'Add detail', 'fw' ),
						'template'        => '{{- label || value || "Detail" }}',
						'value'           => array(),
						'popup-options'   => array(
							'label' => $text( __( 'Label', 'fw' ) ),
							'value' => $text( __( 'Text', 'fw' ) ),
						),
					),
				),
			),
		),
	),
	'tab_look' => array(
		'type'    => 'tab',
		'title'   => __( 'Look', 'fw' ),
		'options' => array(
			'group_f' => array(
				'type'    => 'group',
				'options' => array(
					'front_color' => $color( __( 'Front colour', 'fw' ), __( 'Empty = white.', 'fw' ) ),
					'front_image' => $image( __( 'Front surface', 'fw' ), $surface ),
					'front_blend' => $blend,
					'front_ink'   => $color( __( 'Front text', 'fw' ), __( 'Empty = near-black.', 'fw' ), 'text' ),
				),
			),
			'group_b' => array(
				'type'    => 'group',
				'options' => array(
					'back_color' => $color( __( 'Back colour', 'fw' ), __( 'Empty = white.', 'fw' ) ),
					'back_image' => $image( __( 'Back surface', 'fw' ), $surface ),
					'back_blend' => $blend,
					'back_ink'   => $color( __( 'Back text', 'fw' ), __( 'Empty = near-black.', 'fw' ), 'text' ),
				),
			),
			'group_s' => array(
				'type'    => 'group',
				'options' => array(
					'strap_text'  => $text( __( 'Text on the strap', 'fw' ), __( 'ALL AREAS', 'fw' ), __( 'Repeated along the strap. Empty = a plain strap.', 'fw' ) ),
					'strap_color' => $color( __( 'Strap colour', 'fw' ), __( 'Empty = your theme\'s primary colour.', 'fw' ) ),
					'strap_ink'   => $color( __( 'Strap text colour', 'fw' ), __( 'Empty = white.', 'fw' ), 'text' ),
					'hole_color'  => $color( __( 'Colour in the slot', 'fw' ), __( 'The page shows through the slot the clip hangs in: choose the section\'s colour. Empty = a dark slot.', 'fw' ) ),
				),
			),
		),
	),
	'tab_size' => array(
		'type'    => 'tab',
		'title'   => __( 'Size', 'fw' ),
		'options' => array(
			'group_size' => array(
				'type'    => 'group',
				'options' => array(
					'width'        => $slider( __( 'Card width', 'fw' ), __( 'In px, on computers. Made smaller by itself where there is no room.', 'fw' ), 350, 160, 560, 2 ),
					'width_tablet' => $slider( __( 'Card width on tablets', 'fw' ), __( 'In px.', 'fw' ), 300, 140, 460, 2 ),
					'width_phone'  => $slider( __( 'Card width on phones', 'fw' ), __( 'In px.', 'fw' ), 236, 120, 320, 2 ),
					'name_size'    => $slider( __( 'Size of the big name', 'fw' ), __( 'In % of the card\'s width. 0 = as large as fits. A long name is always made small enough to fit.', 'fw' ), 0, 0, 60 ),
					'place'        => $slider( __( 'Hangs at', 'fw' ), __( 'In % from the left of its space, on computers and tablets. Phones always use the middle.', 'fw' ), 50, 10, 90 ),
					'height'       => $slider( __( 'Height', 'fw' ), __( 'In px. 0 = fills the box it is in, and is always tall enough for the card.', 'fw' ), 0, 0, 1200, 10 ),
					'height_phone' => $slider( __( 'Height on phones', 'fw' ), __( 'In px. 0 = fills the box it is in, and is always tall enough for the card.', 'fw' ), 0, 0, 900, 10 ),
				),
			),
		),
	),
	'tab_motion' => array(
		'type'    => 'tab',
		'title'   => __( 'Motion', 'fw' ),
		'options' => array(
			'group_button' => array(
				'type'    => 'group',
				'options' => array(
					'turn_label' => $text( __( 'Button to turn it over', 'fw' ), __( 'Turn the badge over', 'fw' ) ),
					'back_label' => $text( __( 'Button to turn it back', 'fw' ), __( 'Back to the front', 'fw' ) ),
					'button_pos' => array(
						'type'    => 'select',
						'label'   => __( 'Button position', 'fw' ),
						'desc'    => __( 'On phones it is always in the middle.', 'fw' ),
						'value'   => 'center',
						'choices' => array( 'left' => __( 'Bottom left', 'fw' ), 'center' => __( 'Bottom middle', 'fw' ), 'right' => __( 'Bottom right', 'fw' ) ),
					),
					'button_pos_tablet' => array(
						'type'    => 'select',
						'label'   => __( 'Button position (tablet)', 'fw' ),
						'desc'    => __( 'For screens from 768 to 1199 pixels wide, for example when the badge stands in the middle there.', 'fw' ),
						'value'   => '',
						'choices' => array( '' => __( 'Same as above', 'fw' ), 'left' => __( 'Bottom left', 'fw' ), 'center' => __( 'Bottom middle', 'fw' ), 'right' => __( 'Bottom right', 'fw' ) ),
					),
				),
			),
			'group_scroll' => array(
				'type'    => 'group',
				'options' => array(
					'scroll_turn' => array(
						'type'         => 'switch',
						'label'        => __( 'Turns over by itself on scroll', 'fw' ),
						'desc'         => __( 'For a badge that stays on screen while the text beside it scrolls.', 'fw' ),
						'value'        => 'no',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'scroll_at'   => $slider( __( 'After scrolling', 'fw' ), __( 'In % of a screen.', 'fw' ), 50, 10, 300, 5 ),
					'scroll_min'  => $slider( __( 'Only on screens wider than', 'fw' ), __( 'In px.', 'fw' ), 861, 0, 1400 ),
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
