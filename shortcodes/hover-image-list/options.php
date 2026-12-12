<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$hil_color = function ( $label, $desc = '' ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		return sc_color_field_compact( array( 'label' => $label, 'desc' => $desc, 'kind' => 'text', 'value' => array( 'predefined' => '', 'custom' => '' ) ) );
	}
	return array( 'type' => 'color-picker', 'label' => $label, 'desc' => $desc, 'value' => '' );
};

$hil_slider = function ( $label, $value, $min, $max, $step, $desc = '' ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$hil_switch = function ( $label, $value, $desc = '' ) {
	return array(
		'type'         => 'switch',
		'label'        => $label,
		'desc'         => $desc,
		'value'        => $value,
		'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
		'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
	);
};

$hil_ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
$hil_base = $hil_ext ? $hil_ext->get_declared_URI( '/shortcodes/hover-image-list/static/img/styles' ) : '';
$hil_tile = function ( $file, $label ) use ( $hil_base ) {
	return array(
		'small' => array( 'src' => $hil_base . '/' . $file . '.svg', 'height' => 66 ),
		'large' => array( 'src' => $hil_base . '/' . $file . '.svg', 'height' => 140 ),
		'label' => $label,
	);
};

// The menus and post types of this site.
$hil_menus = array( '' => __( '— Select a menu —', 'fw' ) );
foreach ( wp_get_nav_menus() as $hil_menu ) {
	$hil_menus[ (string) $hil_menu->term_id ] = $hil_menu->name;
}
$hil_types = array();
foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $hil_type ) {
	if ( $hil_type->name !== 'attachment' ) { $hil_types[ $hil_type->name ] = $hil_type->labels->name; }
}

$options = array(
	'tab_list' => array(
		'title'   => __( 'List', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_list' => array(
				'type'    => 'group',
				'options' => array(
					'source' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'from' => 'items' ),
						'picker'       => array(
							'from' => array(
								'type'    => 'select',
								'label'   => __( 'The names come from', 'fw' ),
								'help'    => function_exists( 'upw_perf_note' ) ? upw_perf_note() : '',
								'choices' => array( 'items' => __( 'A list you type', 'fw' ), 'posts' => __( 'Posts', 'fw' ), 'menu' => __( 'A menu', 'fw' ) ),
							),
						),
						'choices'      => array(
							'items' => array(
								'items' => array(
									'type'          => 'addable-popup',
									'label'         => __( 'Names', 'fw' ),
									'popup-title'   => __( 'Add / Edit Name', 'fw' ),
									'template'      => '{{- name || "Name" }}',
									'popup-options' => array(
										'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'fw' ) ),
										'detail'  => array( 'type' => 'text', 'label' => __( 'Small text', 'fw' ), 'desc' => __( 'Optional, at the right end: a place, a year, a service.', 'fw' ) ),
										'image'   => array( 'type' => 'upload', 'label' => __( 'Picture', 'fw' ), 'images_only' => true ),
										'link'    => array( 'type' => 'text', 'label' => __( 'Link', 'fw' ), 'desc' => __( 'Optional.', 'fw' ) ),
										'new_tab' => $hil_switch( __( 'Open in a new tab', 'fw' ), 'no' ),
									),
								),
							),
							'posts' => array(
								'post_type' => array( 'type' => 'select', 'label' => __( 'Show', 'fw' ), 'value' => 'post', 'choices' => $hil_types, 'desc' => __( 'Each one shows its title and its featured image, newest first.', 'fw' ) ),
								'count'     => $hil_slider( __( 'How many', 'fw' ), 6, 2, 20, 1 ),
								'detail'    => array( 'type' => 'select', 'label' => __( 'Small text', 'fw' ), 'value' => 'category', 'choices' => array( 'category' => __( 'Category', 'fw' ), 'year' => __( 'Year', 'fw' ), 'date' => __( 'Date', 'fw' ), 'none' => __( 'None', 'fw' ) ) ),
							),
							'menu'  => array(
								'menu' => array( 'type' => 'select', 'label' => __( 'Menu', 'fw' ), 'value' => '', 'choices' => $hil_menus, 'desc' => __( 'Its top-level items. Each shows the featured image of the page it links to.', 'fw' ) ),
							),
						),
					),
					'tag'     => array(
						'type'    => 'select',
						'label'   => __( 'Each name is a', 'fw' ),
						'value'   => 'h3',
						'choices' => array( 'h2' => __( 'Heading 2', 'fw' ), 'h3' => __( 'Heading 3', 'fw' ), 'h4' => __( 'Heading 4', 'fw' ), 'p' => __( 'Paragraph', 'fw' ) ),
					),
					'numbers' => $hil_switch( __( 'Number them', 'fw' ), 'no', __( '01, 02, 03 in front of the names.', 'fw' ) ),
				),
			),
		),
	),

	'tab_picture' => array(
		'title'   => __( 'Picture', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_picture' => array(
				'type'    => 'group',
				'options' => array(
					'change'   => array(
						'type'       => 'image-picker',
						'label'      => __( 'How pictures change', 'fw' ),
						'show_label' => true,
						'value'      => 'slide',
						'choices'    => array(
							'slide' => $hil_tile( 'slide', __( 'Slide', 'fw' ) ),
							'fade'  => $hil_tile( 'fade', __( 'Fade', 'fw' ) ),
							'wipe'  => $hil_tile( 'wipe', __( 'Wipe', 'fw' ) ),
							'zoom'  => $hil_tile( 'zoom', __( 'Zoom', 'fw' ) ),
						),
					),
					'position' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'mode' => 'pointer' ),
						'picker'       => array(
							'mode' => array(
								'type'    => 'select',
								'label'   => __( 'Where', 'fw' ),
								'choices' => array( 'pointer' => __( 'It follows the pointer', 'fw' ), 'side' => __( 'At the right of the list', 'fw' ) ),
							),
						),
						'choices'      => array(
							'pointer' => array(
								'lean'   => $hil_slider( __( 'Lean as it moves (°)', 'fw' ), 8, 0, 25, 1 ),
								'follow' => $hil_slider( __( 'Follow speed', 'fw' ), 0.5, 0.1, 1, 0.05, __( 'Lower lags behind the pointer more.', 'fw' ) ),
							),
						),
					),
					'width'    => $hil_slider( __( 'Picture width (px)', 'fw' ), 300, 140, 560, 10 ),
					'shape'    => array(
						'type'    => 'select',
						'label'   => __( 'Shape', 'fw' ),
						'value'   => 'portrait',
						'choices' => array( 'portrait' => __( 'Portrait', 'fw' ), 'square' => __( 'Square', 'fw' ), 'landscape' => __( 'Landscape', 'fw' ) ),
					),
					'radius'   => $hil_slider( __( 'Rounded corners (px)', 'fw' ), 8, 0, 60, 1 ),
				),
			),
			'group_phone'   => array(
				'type'    => 'group',
				'options' => array(
					'phone' => array(
						'type'    => 'select',
						'label'   => __( 'On phones and tablets', 'fw' ),
						'desc'    => __( 'There is no mouse to point with there.', 'fw' ),
						'value'   => 'thumb',
						'choices' => array( 'thumb' => __( 'Show each picture beside its name', 'fw' ), 'none' => __( 'Show the names only', 'fw' ) ),
					),
				),
			),
		),
	),

	'tab_style' => array(
		'title'   => __( 'Style', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_names'    => array(
				'type'    => 'group',
				'options' => array(
					'name_size' => $hil_slider( __( 'Name size (px)', 'fw' ), 48, 18, 120, 1, __( 'It gets smaller by itself on narrow screens.', 'fw' ) ),
					'row_space' => $hil_slider( __( 'Space above and below (px)', 'fw' ), 22, 4, 70, 1 ),
					'lines'     => $hil_switch( __( 'Lines between them', 'fw' ), 'yes' ),
					'dim'       => $hil_switch( __( 'Dim the others', 'fw' ), 'yes', __( 'The other names fade back while one is pointed at.', 'fw' ) ),
					'nudge'     => $hil_switch( __( 'Move the name a little', 'fw' ), 'yes', __( 'The name pointed at steps to the right.', 'fw' ) ),
				),
			),
			'group_colors'   => array(
				'type'    => 'group',
				'options' => array(
					'name_color'   => $hil_color( __( 'Name color', 'fw' ) ),
					'hover_color'  => $hil_color( __( 'Name color when pointed at', 'fw' ) ),
					'detail_color' => $hil_color( __( 'Small text color', 'fw' ) ),
				),
			),
			'group_spacings' => array(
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
