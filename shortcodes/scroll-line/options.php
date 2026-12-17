<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$slider = function ( $label, $desc, $value, $min, $max, $step = 1 ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};
$yes_no = function ( $label, $desc, $value ) {
	return array(
		'type'         => 'switch',
		'label'        => $label,
		'desc'         => $desc,
		'value'        => $value,
		'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
		'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
	);
};
$color_desc = __( 'Empty = your theme\'s primary colour.', 'fw' );

$options = array(
	'tab_look' => array(
		'type'    => 'tab',
		'title'   => __( 'Look', 'fw' ),
		'options' => array(
			'group_look' => array(
				'type'    => 'group',
				'options' => array(
					'color'        => function_exists( 'sc_color_field_compact' )
						? sc_color_field_compact( array( 'label' => __( 'Line colour', 'fw' ), 'desc' => $color_desc, 'kind' => 'text' ) )
						: array( 'type' => 'color-picker', 'label' => __( 'Line colour', 'fw' ), 'desc' => $color_desc, 'value' => '' ),
					'width'        => $slider( __( 'Thickness', 'fw' ), __( 'In px, on computers.', 'fw' ), 8, 1, 30 ),
					'width_tablet' => $slider( __( 'Thickness on tablets', 'fw' ), __( 'In px. 0 = same as on computers.', 'fw' ), 0, 0, 30 ),
					'width_phone'  => $slider( __( 'Thickness on phones', 'fw' ), __( 'In px.', 'fw' ), 5, 1, 20 ),
					'dot'          => $yes_no( __( 'Dot at the tip', 'fw' ), __( 'A round tip that leads the line and goes when it is finished.', 'fw' ), 'no' ),
				),
			),
		),
	),

	'tab_route' => array(
		'type'    => 'tab',
		'title'   => __( 'Route', 'fw' ),
		'options' => array(
			'group_route' => array(
				'type'    => 'group',
				'options' => array(
					'begin'        => array(
						'type'    => 'select',
						'label'   => __( 'Begins at', 'fw' ),
						'value'   => 'edge',
						'choices' => array( 'edge' => __( 'The edge of the screen', 'fw' ), 'stop' => __( 'The first stop', 'fw' ) ),
					),
					'corner'       => $slider( __( 'Corner roundness', 'fw' ), __( 'In px.', 'fw' ), 90, 0, 200 ),
					'corner_phone' => $slider( __( 'Corner roundness on phones', 'fw' ), __( 'In px.', 'fw' ), 32, 0, 100 ),
					'edge'         => $slider( __( 'Distance from the side', 'fw' ), __( 'In px. Where the line runs when it goes down the side of the page. 0 = halfway between the screen\'s edge and the content.', 'fw' ), 0, 0, 200 ),
					'edge_phone'   => $slider( __( 'Distance from the side on phones', 'fw' ), __( 'In px. 0 = halfway between the screen\'s edge and the content.', 'fw' ), 0, 0, 60 ),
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
					'intro' => $yes_no( __( 'First stop draws on load', 'fw' ), __( 'When the first stop is on the first screen, the line draws itself that far as the page opens. Scrolling draws the rest.', 'fw' ), 'yes' ),
					'pen'   => $slider( __( 'Pen height', 'fw' ), __( 'In % of the screen, from the top. The line is drawn down to about here.', 'fw' ), 56, 20, 90 ),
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
