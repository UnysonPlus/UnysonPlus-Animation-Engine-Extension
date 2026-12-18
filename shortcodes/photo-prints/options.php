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
$sub = function ( $title, $options ) {
	return array( 'type' => 'tab', 'title' => $title, 'options' => $options );
};
// One place on the table: where the middle of the print lies, how wide it is and how it is turned.
$place = function ( $key ) use ( $text ) {
	return array(
		$key . 'x' => $text( __( 'From the left', 'fw' ), '', __( 'In % of the width, to the middle of the print. Leave all four empty to have it placed for you.', 'fw' ) ),
		$key . 'y' => $text( __( 'From the top', 'fw' ), '', __( 'In % of the height, to the middle of the print.', 'fw' ) ),
		$key . 'w' => $text( __( 'Width', 'fw' ), '', __( 'In % of the width.', 'fw' ) ),
		$key . 'r' => $text( __( 'Turned by', 'fw' ), '', __( 'In degrees. Below 0 = to the left.', 'fw' ) ),
	);
};

$options = array(
	'tab_prints' => array(
		'type'    => 'tab',
		'title'   => __( 'Prints', 'fw' ),
		'options' => array(
			'prints' => array(
				'type'            => 'addable-popup',
				'label'           => __( 'Prints', 'fw' ),
				'desc'            => __( 'Up to twelve are placed for you. With the opening on, the first one fills the screen when the page opens: give it a large, wide photo.', 'fw' ),
				'popup-title'     => __( 'Add / Edit Print', 'fw' ),
				'size'            => 'medium',
				'add-button-text' => __( 'Add print', 'fw' ),
				'template'        => '{{- name || "Print" }}',
				'value'           => array(),
				'popup-options'   => array(
					'tab_photo' => $sub(
						__( 'Photo', 'fw' ),
						array(
							'photo' => array( 'type' => 'upload', 'label' => __( 'Photo', 'fw' ), 'images_only' => true ),
							'alt'   => $text( __( 'What the photo shows', 'fw' ), '', __( 'For screen readers and search engines. Empty = the text saved with the photo in the Media Library.', 'fw' ) ),
							'name'  => $text( __( 'Name', 'fw' ), '', __( 'Written on the print and shown in the list.', 'fw' ) ),
							'ratio' => $text( __( 'Shape', 'fw' ), '', __( 'Width divided by height: 0.8 is upright, 1 is square, 1.33 is wide. Empty = the photo\'s own shape.', 'fw' ) ),
						)
					),
					'tab_back'  => $sub(
						__( 'Back', 'fw' ),
						array(
							'note'      => $text( __( 'Note', 'fw' ), '', __( 'In handwriting, on the back.', 'fw' ), 'textarea' ),
							'line1'     => $text( __( 'First line', 'fw' ), '', __( 'For example the month.', 'fw' ) ),
							'line2'     => $text( __( 'Second line', 'fw' ), '', __( 'For example the price.', 'fw' ) ),
							'link'      => $text( __( 'Link', 'fw' ) ),
							'link_text' => $text( __( 'Text of the link', 'fw' ) ),
						)
					),
					'tab_desk'  => $sub( __( 'Place', 'fw' ), $place( '' ) ),
					'tab_phone' => $sub( __( 'Place on phones', 'fw' ), $place( 'm' ) ),
				),
			),
		),
	),
	'tab_words' => array(
		'type'    => 'tab',
		'title'   => __( 'Title', 'fw' ),
		'options' => array(
			'group_title' => array(
				'type'    => 'group',
				'options' => array(
					'title'     => $text( __( 'Title', 'fw' ), __( 'Pick a photo, any photo', 'fw' ) ),
					'title_tag' => array( 'type' => 'select', 'label' => __( 'Title is a', 'fw' ), 'value' => 'h2', 'choices' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'p' => __( 'Plain text', 'fw' ) ) ),
					'subtitle'  => $text( __( 'Line below it', 'fw' ), '', __( 'Not shown on phones and on low screens, where the prints need the room.', 'fw' ) ),
					'title_top' => $slider( __( 'Title from the top', 'fw' ), __( 'In % of the height. Leaves room for a header that lies over the page.', 'fw' ), 12.5, 0, 30, .5 ),
					'list'      => array(
						'type'         => 'switch',
						'label'        => __( 'List of names', 'fw' ),
						'desc'         => __( 'In two columns beside the prints, below them on phones. Switched off, the names stay for the keyboard and screen readers.', 'fw' ),
						'value'        => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'field'     => $text( __( 'Fill in a form field', 'fw' ), '', __( 'Optional. A CSS selector, such as <code>[name="place"]</code>: the name of the print that is turned over is written into that field.', 'fw' ) ),
				),
			),
		),
	),
	'tab_open' => array(
		'type'    => 'tab',
		'title'   => __( 'Opening', 'fw' ),
		'options' => array(
			'group_open' => array(
				'type'    => 'group',
				'options' => array(
					'opening' => array(
						'type'         => 'switch',
						'label'        => __( 'Open with the first photo', 'fw' ),
						'desc'         => __( 'The first photo fills the screen. As visitors scroll it shrinks into its print, and the others fly in. Switched off, the prints simply lie there.', 'fw' ),
						'value'        => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'length'    => $slider( __( 'Scroll length (screens)', 'fw' ), __( 'How long the opening takes, in screens of scrolling.', 'fw' ), 2.3, 1, 5, .1 ),
					'head'      => $text( __( 'Headline over the photo', 'fw' ), '', __( 'A new line here is a new line on computers.', 'fw' ), 'textarea' ),
					'head_tag'  => array( 'type' => 'select', 'label' => __( 'Headline is a', 'fw' ), 'desc' => __( 'H1 when this opens the page.', 'fw' ), 'value' => 'h1', 'choices' => array( 'h1' => 'H1', 'h2' => 'H2' ) ),
					'text'      => $text( __( 'Text below it', 'fw' ), '', '', 'textarea' ),
					'buttons'   => array(
						'type'            => 'addable-popup',
						'label'           => __( 'Buttons', 'fw' ),
						'popup-title'     => __( 'Add / Edit Button', 'fw' ),
						'size'            => 'small',
						'add-button-text' => __( 'Add button', 'fw' ),
						'template'        => '{{- label || "Button" }}',
						'value'           => array(),
						'popup-options'   => array(
							'label' => $text( __( 'Label', 'fw' ) ),
							'link'  => $text( __( 'Link', 'fw' ) ),
							'style' => array(
								'type'    => 'select',
								'label'   => __( 'Button style', 'fw' ),
								'value'   => function_exists( 'sc_get_button_style_default' ) ? sc_get_button_style_default() : '',
								'choices' => function_exists( 'sc_get_button_style_choices' ) ? sc_get_button_style_choices() : array(),
							),
						),
					),
					'head_side' => array( 'type' => 'select', 'label' => __( 'Words at the', 'fw' ), 'desc' => __( 'On computers. Choose the calm side of the photo.', 'fw' ), 'value' => 'right', 'choices' => array( 'left' => __( 'Left', 'fw' ), 'right' => __( 'Right', 'fw' ) ) ),
					'head_w'    => $slider( __( 'Width of the words', 'fw' ), __( 'In % of the screen, on computers.', 'fw' ), 64, 25, 90 ),
					'head_top'  => $slider( __( 'Words from the top', 'fw' ), __( 'In % of the height.', 'fw' ), 13, 5, 70 ),
					'head_ink'  => $color( __( 'Colour of the words', 'fw' ), __( 'Empty = white.', 'fw' ), 'text' ),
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
					'page'      => $color( __( 'Page colour', 'fw' ), __( 'Behind the prints; the other prints fade towards it when one is chosen. Empty = your theme\'s background.', 'fw' ) ),
					'ink'       => $color( __( 'Text', 'fw' ), __( 'Empty = your theme\'s text colour.', 'fw' ), 'text' ),
					'paper'     => $color( __( 'Paper', 'fw' ), __( 'Empty = white.', 'fw' ) ),
					'paper_ink' => $color( __( 'Text on the paper', 'fw' ), __( 'Empty = the same as Text.', 'fw' ), 'text' ),
					'active'    => $color( __( 'Chosen name', 'fw' ), __( 'Empty = your theme\'s primary colour.', 'fw' ), 'text' ),
					'pen'       => $text( __( 'Handwriting font', 'fw' ), '', __( 'The name of a font your site already loads, for example under Theme Settings, Custom Fonts. Empty = a handwriting font of the visitor\'s computer.', 'fw' ) ),
					'face'      => $text( __( 'Heading font', 'fw' ), '', __( 'For the title, the headline and the names. Empty = your theme\'s heading font.', 'fw' ) ),
					'radius'    => $slider( __( 'Round corners of the photo', 'fw' ), __( 'In px.', 'fw' ), 0, 0, 24 ),
				),
			),
			'group_height' => array(
				'type'    => 'group',
				'options' => array(
					'height'       => $slider( __( 'Height without the opening', 'fw' ), __( 'In % of the screen. The opening always fills the screen.', 'fw' ), 100, 50, 160, 5 ),
					'height_phone' => $slider( __( 'Height without the opening, on phones', 'fw' ), __( 'In % of the screen.', 'fw' ), 100, 60, 200, 5 ),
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
