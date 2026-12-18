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
	'tab_pieces' => array(
		'type'    => 'tab',
		'title'   => __( 'Pieces', 'fw' ),
		'options' => array(
			'group_sheet' => array(
				'type'    => 'group',
				'options' => array(
					'sheet'   => array(
						'type'  => 'upload',
						'label' => __( 'Sheet of pieces', 'fw' ),
						'desc'  => __( 'One see-through picture (WebP or PNG) holding the pieces in an even grid, read row by row. For pieces that turn, put each step of the turn in its own cell. A single piece is fine: 1 column, 1 row.', 'fw' ),
					),
					'columns' => $slider( __( 'Columns in the sheet', 'fw' ), '', 1, 1, 20, 1 ),
					'rows'    => $slider( __( 'Rows in the sheet', 'fw' ), '', 1, 1, 20, 1 ),
					'kinds'   => $slider( __( 'Different pieces', 'fw' ), __( 'How many different pieces the sheet holds, one after the other, each with the same number of cells. 90 cells and 3 pieces = 30 steps of turning each.', 'fw' ), 1, 1, 12, 1 ),
				),
			),
			'group_burst' => array(
				'type'    => 'group',
				'options' => array(
					'burst'      => $yesno( __( 'Burst when the page opens', 'fw' ), __( 'A wall of pieces covers the screen, shakes and flies outwards. It starts together with a Travelling Picture on the same page.', 'fw' ), 'yes' ),
					'burst_size' => $slider( __( 'Size in the burst (px)', 'fw' ), '', 160, 40, 400, 5 ),
				),
			),
		),
	),
	'tab_drift' => array(
		'type'    => 'tab',
		'title'   => __( 'Drift', 'fw' ),
		'options' => array(
			'group_back' => array(
				'type'    => 'group',
				'options' => array(
					'back_count' => $slider( __( 'Pieces behind the content', 'fw' ), '', 18, 0, 60, 1 ),
					'back_min'   => $slider( __( 'Smallest (px)', 'fw' ), '', 46, 10, 300, 2 ),
					'back_max'   => $slider( __( 'Largest (px)', 'fw' ), '', 108, 10, 400, 2 ),
				),
			),
			'group_front' => array(
				'type'    => 'group',
				'options' => array(
					'front_count' => $slider( __( 'Blurred pieces in front', 'fw' ), __( 'Large and out of focus, near the sides of the screen.', 'fw' ), 6, 0, 20, 1 ),
					'front_size'  => $slider( __( 'Their size (px)', 'fw' ), '', 265, 40, 700, 5 ),
					'front_blur'  => $slider( __( 'Their blur (%)', 'fw' ), '', 5, 0, 15, 0.5 ),
				),
			),
			'group_move' => array(
				'type'    => 'group',
				'options' => array(
					'speed' => $slider( __( 'Drift speed (%)', 'fw' ), '', 100, 0, 400, 5 ),
					'push'  => $yesno( __( 'The mouse pushes them aside', 'fw' ), '', 'yes' ),
				),
			),
			'group_phone' => array(
				'type'    => 'group',
				'options' => array(
					'count_phone' => $slider( __( 'On phones: how many (%)', 'fw' ), __( 'Of the numbers above.', 'fw' ), 55, 0, 100, 5 ),
					'size_phone'  => $slider( __( 'On phones: how large (%)', 'fw' ), __( 'Of the sizes above.', 'fw' ), 65, 20, 100, 5 ),
				),
			),
		),
	),
	'tab_where' => array(
		'type'    => 'tab',
		'title'   => __( 'Where', 'fw' ),
		'options' => array(
			'group_amount' => array(
				'type'    => 'group',
				'options' => array(
					'back'   => $slider( __( 'Strength behind the content (%)', 'fw' ), __( 'For the whole page, except the sections listed below.', 'fw' ), 85, 0, 100, 5 ),
					'front'  => $slider( __( 'Strength in front (%)', 'fw' ), '', 100, 0, 100, 5 ),
					'places' => array(
						'type'          => 'addable-popup',
						'label'         => __( 'Stronger or weaker in', 'fw' ),
						'desc'          => __( 'Sections with their own strength. It changes gradually as one section gives way to the next.', 'fw' ),
						'template'      => '#{{- section.replace(/^#/, "") }}: {{- back }}% / {{- front }}%',
						'size'          => 'small',
						'value'         => array(),
						'popup-options' => array(
							'section' => array( 'type' => 'text', 'label' => __( 'Section', 'fw' ), 'desc' => __( 'Its CSS ID (menu), or a CSS selector (.menu).', 'fw' ), 'value' => '' ),
							'back'    => $slider( __( 'Behind the content (%)', 'fw' ), '', 60, 0, 100, 5 ),
							'front'   => $slider( __( 'In front (%)', 'fw' ), '', 0, 0, 100, 5 ),
						),
					),
				),
			),
			'group_avoid' => array(
				'type'    => 'group',
				'options' => array(
					'avoid'     => array( 'type' => 'text', 'label' => __( 'Keep clear of', 'fw' ), 'desc' => __( 'CSS selectors of the words to keep clear of. Empty = subheadings, paragraphs, lists, tables, forms and buttons; the page\'s main title (H1) is left out on purpose. "none" = nothing. They may also cross anything inside a container with the CSS class upw-pieces-ok.', 'fw' ), 'value' => '' ),
					'avoid_gap' => $slider( __( 'They fade within (px)', 'fw' ), '', 46, 0, 200, 2 ),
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
