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
$zip = function ( $label, $desc ) {
	return array( 'type' => 'upload', 'label' => $label, 'desc' => $desc, 'images_only' => false, 'files_ext' => array( 'zip' ) );
};
$text = function ( $label, $desc = '', $value = '' ) {
	return array( 'type' => 'text', 'label' => $label, 'desc' => $desc, 'value' => $value );
};

$options = array(
	'tab_pictures' => array(
		'type'    => 'tab',
		'title'   => __( 'Pictures', 'fw' ),
		'options' => array(
			'group_pictures' => array(
				'type'    => 'group',
				'options' => array(
					'frames_zip' => $zip( __( 'Pictures (zip)', 'fw' ), __( 'One .zip of pictures with a see-through background (WebP is lightest), up to 600, named in order. One picture is enough for something that only moves.', 'fw' ) ),
					'phone_zip'  => $zip( __( 'Lighter pictures for phones (zip)', 'fw' ), __( 'Optional. The same film with smaller or fewer pictures; aim for 2 MB or less. Empty = phones use the pictures above.', 'fw' ) ),
					'alt'        => $text( __( 'Description', 'fw' ), __( 'What it shows, for screen readers. Empty = decoration only.', 'fw' ) ),
				),
			),
			'group_arrive' => array(
				'type'    => 'group',
				'options' => array(
					'arrive_zip'       => $zip( __( 'Entrance (zip)', 'fw' ), __( 'Optional. Pictures played once when the page opens, ending where the first picture above begins.', 'fw' ) ),
					'arrive_phone_zip' => $zip( __( 'Entrance for phones (zip)', 'fw' ), __( 'Optional, lighter.', 'fw' ) ),
					'arrive_from'      => $slider( __( 'It arrives from this size (%)', 'fw' ), __( 'It grows to its full size as it arrives. 100 with no entrance pictures = it is simply there.', 'fw' ), 100, 0, 100, 1 ),
					'arrive_time'      => $slider( __( 'The entrance lasts (seconds)', 'fw' ), '', 1.75, 0.3, 6, 0.05 ),
				),
			),
		),
	),
	'tab_stops' => array(
		'type'    => 'tab',
		'title'   => __( 'Stops', 'fw' ),
		'options' => array(
			'group_stops' => array(
				'type'    => 'group',
				'options' => array(
					'stops' => array(
						'type'          => 'addable-popup',
						'label'         => __( 'Stops', 'fw' ),
						'desc'          => __( 'Where it is, how large it is and which picture shows, at points down the page. Keep them in page order. Between two stops it glides from one to the next; give two stops the same place to make it wait there.', 'fw' ),
						'help'          => __( 'The page\'s content sits behind the picture. To put a section or a container in front of it, give it the CSS class upw-in-front and no background colour. A pinned section is one layer: all of it is in front, or all of it behind.', 'fw' ),
						'template'      => '{{- section ? "#" + section.replace(/^#/, "") : "Page" }} {{- at }}% → {{- picture }}{{- on === "all" ? "" : " (" + on + ")" }}',
						'size'          => 'medium',
						'value'         => array(),
						'popup-options' => array(
							'section'    => $text( __( 'Section', 'fw' ), __( 'The CSS ID of the section (menu), or a CSS selector (.menu). Empty = the whole page.', 'fw' ) ),
							'at'         => $slider( __( 'When (% through it)', 'fw' ), __( '0 = its top is at the top of the screen, 100 = its bottom is at the bottom. For a pinned or sideways section that is the start and the end of the pin.', 'fw' ), 0, 0, 100, 0.1 ),
							'nudge'      => $slider( __( 'Earlier or later (screens)', 'fw' ), __( '-0.5 = half a screen earlier, 1 = one screen later.', 'fw' ), 0, -4, 4, 0.01 ),
							'picture'    => $text( __( 'Picture', 'fw' ), __( 'Its number (the first is 1), or a share of the film such as 25%.', 'fw' ), '1' ),
							'x'          => $slider( __( 'Across (% of the screen)', 'fw' ), __( 'The middle of the picture. 50 = centred; below 0 or above 100 = off the side.', 'fw' ), 50, -100, 200, 0.5 ),
							'y'          => $slider( __( 'Down (% of the screen)', 'fw' ), '', 50, -100, 200, 0.5 ),
							'size'       => $slider( __( 'Size (%)', 'fw' ), __( '100 = about as tall as the screen, or as wide on a narrow one.', 'fw' ), 100, 5, 400, 1 ),
							'x_phone'    => $text( __( 'Across on phones', 'fw' ), __( 'Empty = the same as above.', 'fw' ) ),
							'y_phone'    => $text( __( 'Down on phones', 'fw' ) ),
							'size_phone' => $text( __( 'Size on phones', 'fw' ) ),
							'on'         => array(
								'type'    => 'select',
								'label'   => __( 'Used on', 'fw' ),
								'value'   => 'all',
								'choices' => array( 'all' => __( 'Every screen', 'fw' ), 'desktop' => __( 'Computers and tablets only', 'fw' ), 'phone' => __( 'Phones only', 'fw' ) ),
							),
						),
					),
				),
			),
		),
	),
	'tab_life' => array(
		'type'    => 'tab',
		'title'   => __( 'Motion', 'fw' ),
		'options' => array(
			'group_life' => array(
				'type'    => 'group',
				'options' => array(
					'smooth' => $yesno( __( 'Follow the scroll softly', 'fw' ), __( 'It catches up with the scroll instead of jumping with each turn of the wheel.', 'fw' ), 'yes' ),
					'bob'    => $slider( __( 'Float up and down (px)', 'fw' ), __( 'A slow float while nobody scrolls. 0 = none. It settles at the last stop.', 'fw' ), 6, 0, 40, 1 ),
				),
			),
			'group_steam' => array(
				'type'    => 'group',
				'options' => array(
					'steam'       => $yesno( __( 'Steam', 'fw' ), __( 'Soft steam rising from the picture, for hot food and drinks.', 'fw' ), 'no' ),
					'steam_until' => $text( __( 'Steam until picture', 'fw' ), __( 'It thins out before this one (a number, or a share such as 60%). Empty = always.', 'fw' ) ),
					'steam_color' => array( 'type' => 'color-picker', 'label' => __( 'Steam colour', 'fw' ), 'value' => '#fff4e6' ),
					'steam_y'     => $slider( __( 'Steam starts at (% above the middle)', 'fw' ), '', 20, -50, 60, 1 ),
					'steam_width' => $slider( __( 'Steam width (% of the picture)', 'fw' ), '', 26, 4, 90, 1 ),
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
