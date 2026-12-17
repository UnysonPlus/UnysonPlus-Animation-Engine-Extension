<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

require_once __DIR__ . '/shapes.php';

$thumb = function ( $w, $h, $d ) {
	return 'data:image/svg+xml;base64,' . base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- an image address
		'<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="-30 -30 ' . ( $w + 60 ) . ' ' . ( $h + 60 ) . '"><path d="' . $d . '" fill="none" stroke="#2b5b84" stroke-width="20" stroke-linecap="round" stroke-linejoin="round"/></svg>'
	);
};
$pick = function ( $label, $src ) {
	return array( 'small' => array( 'height' => 56, 'src' => $src, 'title' => $label ), 'label' => $label );
};

$choices = array(
	'line'  => $pick( __( 'Line across', 'fw' ), $thumb( 400, 400, 'M0 200L400 200' ) ),
	'pulse' => $pick( __( 'Heartbeat across', 'fw' ), $thumb( 400, 400, 'M0 240L70 240L100 200L130 240L170 240L195 265L240 60L290 300L320 240L400 240' ) ),
);
foreach ( upw_line_stop_shapes() as $id => $s ) {
	$choices[ $id ] = $pick( $s[0], $thumb( 400, $s[1], $s[2] ) );
}
$choices['custom'] = $pick( __( 'Your own', 'fw' ), $thumb( 400, 400, 'M30 370L60 260L290 30L370 110L140 340L30 370M240 80L320 160' ) );

$lane = array( 'auto' => __( 'Automatic', 'fw' ), 'edge' => __( 'The side of the page', 'fw' ) );

$options = array(
	'tab_content' => array(
		'type'    => 'tab',
		'title'   => __( 'Content', 'fw' ),
		'options' => array(
			'group_shape' => array(
				'type'    => 'group',
				'options' => array(
					'shape'  => array(
						'type'    => 'image-picker',
						'label'   => __( 'What the line draws here', 'fw' ),
						'desc'    => __( 'The stops are joined in the order they stand on the page.', 'fw' ),
						'value'   => 'heart',
						'choices' => $choices,
					),
					'path'   => array(
						'type'  => 'textarea',
						'label' => __( 'Your own path', 'fw' ),
						'desc'  => __( 'For "Your own": the d="…" of one SVG path drawn as one unbroken stroke. The line comes in where it starts and leaves where it ends, so both are best at the left or right side.', 'fw' ),
						'value' => '',
					),
					'flip'   => array(
						'type'         => 'switch',
						'label'        => __( 'Mirror', 'fw' ),
						'desc'         => __( 'Swaps left and right, so the line comes in from the other side.', 'fw' ),
						'value'        => 'no',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'target' => array(
						'type'  => 'text',
						'label' => __( 'Draw it on another element', 'fw' ),
						'desc'  => __( 'Optional. A CSS selector on this page, like #times or .my-heading. A line across then underlines that element; a shape is drawn over it, as large as fits.', 'fw' ),
						'value' => '',
					),
				),
			),
		),
	),

	'tab_layout' => array(
		'type'    => 'tab',
		'title'   => __( 'Layout', 'fw' ),
		'options' => array(
			'group_size' => array(
				'type'    => 'group',
				'options' => array(
					'size'       => array( 'type' => 'slider', 'label' => __( 'Width', 'fw' ), 'desc' => __( 'In px, never wider than its column. 0 = the whole column.', 'fw' ), 'value' => 0, 'properties' => array( 'min' => 0, 'max' => 1200, 'step' => 10 ) ),
					'size_phone' => array( 'type' => 'slider', 'label' => __( 'Width on phones', 'fw' ), 'desc' => __( 'In % of the column.', 'fw' ), 'value' => 80, 'properties' => array( 'min' => 20, 'max' => 100, 'step' => 5 ) ),
					'align'      => array(
						'type'    => 'select',
						'label'   => __( 'Position', 'fw' ),
						'value'   => 'center',
						'choices' => array( 'left' => __( 'Left', 'fw' ), 'center' => __( 'Centre', 'fw' ), 'right' => __( 'Right', 'fw' ) ),
					),
				),
			),
			'group_lane' => array(
				'type'    => 'group',
				'options' => array(
					'enter' => array( 'type' => 'select', 'label' => __( 'The line arrives along', 'fw' ), 'desc' => __( 'Automatic uses the free space beside this stop when there is some.', 'fw' ), 'value' => 'auto', 'choices' => $lane ),
					'leave' => array( 'type' => 'select', 'label' => __( 'The line leaves along', 'fw' ), 'value' => 'auto', 'choices' => $lane ),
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
