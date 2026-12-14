<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$xscene_color = function ( $label, $hex, $desc = '', $kind = 'bg' ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		$args = array( 'label' => $label, 'kind' => $kind, 'value' => array( 'predefined' => '', 'custom' => $hex ) );
		if ( $desc !== '' ) { $args['desc'] = $desc; }
		return sc_color_field_compact( $args );
	}
	return array( 'type' => 'color-picker', 'label' => $label, 'value' => $hex, 'desc' => $desc );
};
$xscene_slider = function ( $label, $value, $min, $max, $step, $desc = '' ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};
$xscene_yes = function ( $label, $value, $desc = '' ) {
	return array(
		'type'         => 'switch',
		'label'        => $label,
		'desc'         => $desc,
		'value'        => $value,
		'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
		'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
	);
};

$options = array(

	'tab_model' => array(
		'title'   => __( 'Model', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_model' => array(
				'type'    => 'group',
				'options' => array(
					'model_url'   => array(
						'type'  => 'text',
						'label' => __( 'Scene file (.glb)', 'fw' ),
						'desc'  => __( 'A GLB of the room or place, with a Blender camera for each stop. The AI Dev Kit makes one from Blender with <code>blender glb --bake</code>: lighting baked in, compressed, cameras and names kept.', 'fw' ),
						'value' => '',
					),
					'model_file'  => array(
						'type'        => 'upload',
						'images_only' => false,
						'files_ext'   => array( 'glb', 'gltf' ),
						'label'       => __( '…or pick from Media', 'fw' ),
						'desc'        => __( 'If both are set, this wins.', 'fw' ),
					),
					'phone_model' => array(
						'type'  => 'text',
						'label' => __( 'Lighter file for phones (.glb)', 'fw' ),
						'desc'  => __( 'Optional. Used on screens under 768px wide: the same scene with a smaller baked picture (<code>--bake-size 1024</code>) or fewer objects. Keep the same camera and object names.', 'fw' ),
						'value' => '',
					),
					'alt'         => array(
						'type'  => 'textarea',
						'label' => __( 'Description', 'fw' ),
						'desc'  => __( 'What the scene shows, for screen readers and search engines (e.g. “A 48-seat cinema: rows A to F face the screen”).', 'fw' ),
						'value' => '',
					),
					'poster'      => array(
						'type'  => 'upload',
						'label' => __( 'Poster image', 'fw' ),
						'desc'  => __( 'Shown while the scene loads, and in its place where 3D can\'t run. A still from the first stop works best (<code>blender glb --bake</code> renders one per camera).', 'fw' ),
					),
					'height'      => $xscene_slider( __( 'Height (px)', 'fw' ), 620, 280, 1200, 10, __( 'With “Buttons and clicks”. Scroll mode fills the screen.', 'fw' ) ),
					'phone_height' => $xscene_slider( __( 'Height on phones (px)', 'fw' ), 480, 240, 900, 10 ),
				),
			),
		),
	),

	'tab_stops' => array(
		'title'   => __( 'Stops', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_stops' => array(
				'type'    => 'group',
				'options' => array(
					'stops' => array(
						'type'          => 'addable-popup',
						'label'         => __( 'Camera stops', 'fw' ),
						'popup-title'   => __( 'Add / Edit Stop', 'fw' ),
						'size'          => 'small',
						'desc'          => __( 'The places the camera can go, in order; the first is where it starts. Each is a camera in the model, named in Blender (“Overview”, “Front row”). Without any, the scene opens on an overview.', 'fw' ),
						'template'      => '{{- camera }}{{ if ( label ) { }}  ·  {{- label }}{{ } }}',
						'popup-options' => array(
							'camera'  => array(
								'type'  => 'text',
								'label' => __( 'Camera name', 'fw' ),
								'desc'  => __( 'As named in Blender. Turn on “List the model\'s names” (Look tab) to see them in the browser console.', 'fw' ),
							),
							'label'   => array(
								'type'  => 'text',
								'label' => __( 'Button text', 'fw' ),
								'desc'  => __( 'Blank uses the camera name.', 'fw' ),
							),
							'caption' => array(
								'type'  => 'textarea',
								'label' => __( 'Caption', 'fw' ),
								'desc'  => __( 'Optional. Shown while the camera is here.', 'fw' ),
							),
						),
					),
					'drive'   => array(
						'type'    => 'select',
						'label'   => __( 'Moves by', 'fw' ),
						'value'   => 'buttons',
						'choices' => array(
							'buttons' => __( 'Buttons and clicks', 'fw' ),
							'scroll'  => __( 'Scrolling the page (the scene stays on screen)', 'fw' ),
						),
						'desc'    => __( 'Scrolling: the scene fills the screen and the page\'s scroll flies it from stop to stop; the buttons and links then scroll the page there. Visitors who ask for less motion always get buttons.', 'fw' ),
					),
					'travel'  => $xscene_slider( __( 'Scroll per stop (screens)', 'fw' ), 1, 0.5, 3, 0.1, __( 'Scrolling mode: how far the page scrolls from one stop to the next.', 'fw' ) ),
					'flight'  => $xscene_slider( __( 'Flight time (seconds)', 'fw' ), 1.6, 0, 4, 0.1, __( 'Across the whole scene; short hops are quicker. 0 cuts straight there.', 'fw' ) ),
					'buttons' => array(
						'type'    => 'select',
						'label'   => __( 'Stop buttons', 'fw' ),
						'value'   => 'bottom',
						'choices' => array( 'bottom' => __( 'Along the bottom', 'fw' ), 'top' => __( 'Along the top', 'fw' ), 'hidden' => __( 'Hidden (links and clicks only)', 'fw' ) ),
					),
					'look_around' => $xscene_slider( __( 'Drag to look around (°)', 'fw' ), 20, 0, 60, 1, __( 'How far visitors can turn the view at a stop by dragging. 0 turns it off.', 'fw' ) ),
				),
			),
		),
	),

	'tab_parts' => array(
		'title'   => __( 'Clickable', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_parts' => array(
				'type'    => 'group',
				'options' => array(
					'parts' => array(
						'type'          => 'addable-popup',
						'label'         => __( 'Clickable objects', 'fw' ),
						'popup-title'   => __( 'Add / Edit Clickable Object', 'fw' ),
						'size'          => 'medium',
						'desc'          => __( 'Objects in the model that light up under the pointer and do something when clicked. End a name with <code>*</code> to cover many (<code>Seat-*</code> is every seat). In labels and card text, <code>{name}</code> becomes the clicked object\'s name.', 'fw' ),
						'template'      => '{{- name }}  ·  {{- action }}',
						'popup-options' => array(
							'name'   => array(
								'type'  => 'text',
								'label' => __( 'Object name', 'fw' ),
							),
							'label'  => array(
								'type'  => 'text',
								'label' => __( 'Label under the pointer', 'fw' ),
								'desc'  => __( 'e.g. <code>Seat {name}</code> or <code>Section 104</code>. Blank shows none.', 'fw' ),
							),
							'action' => array(
								'type'    => 'select',
								'label'   => __( 'A click', 'fw' ),
								'value'   => 'view',
								'choices' => array(
									'view'  => __( 'Looks from here (sit in the seat)', 'fw' ),
									'stop'  => __( 'Flies to a stop', 'fw' ),
									'card'  => __( 'Shows a card', 'fw' ),
									'link'  => __( 'Opens a link', 'fw' ),
									'event' => __( 'Sends an event (for other elements)', 'fw' ),
									'none'  => __( 'Nothing (label only)', 'fw' ),
								),
							),
							'look'   => array(
								'type'  => 'text',
								'label' => __( 'Looks from here: look at', 'fw' ),
								'desc'  => __( 'The object to face, e.g. <code>Screen</code> or <code>Pitch</code>. Blank faces the middle of the scene.', 'fw' ),
							),
							'eye'    => array(
								'type'       => 'slider',
								'label'      => __( 'Looks from here: eye height (m)', 'fw' ),
								'value'      => 1.15,
								'properties' => array( 'min' => 0.2, 'max' => 3, 'step' => 0.05 ),
								'desc'       => __( 'Above the bottom of the clicked object. 1.15 suits a seated person.', 'fw' ),
							),
							'stop'   => array(
								'type'  => 'text',
								'label' => __( 'Flies to a stop: camera name', 'fw' ),
							),
							'title'  => array(
								'type'  => 'text',
								'label' => __( 'Card title', 'fw' ),
							),
							'text'   => array(
								'type'   => 'wp-editor',
								'reinit' => true,
								'label'  => __( 'Card text', 'fw' ),
							),
							'img'    => array(
								'type'  => 'upload',
								'label' => __( 'Card picture', 'fw' ),
							),
							'url'    => array(
								'type'  => 'text',
								'label' => __( 'Link URL', 'fw' ),
							),
							'blank'  => array(
								'type'         => 'switch',
								'label'        => __( 'Open the link in a new tab', 'fw' ),
								'value'        => 'no',
								'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
								'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
							),
							'event'  => array(
								'type'  => 'text',
								'label' => __( 'Event name', 'fw' ),
								'desc'  => __( 'Sent with every click as <code>upw:explore-scene</code> on <code>window</code> (detail: scene, type, name, part), so a booking form or a counter can react.', 'fw' ),
							),
						),
					),
					'hover'  => $xscene_color( __( 'Highlight colour', 'fw' ), '#ffd27a', __( 'Tints a clickable object under the pointer.', 'fw' ) ),
					'list'   => $xscene_yes( __( 'List clickable objects for keyboards', 'fw' ), 'yes', __( 'Adds a button for each object named in full (not the * ones), visible when tabbed to, so keyboard and screen-reader users can use them too.', 'fw' ) ),
				),
			),
		),
	),

	'tab_screens' => array(
		'title'   => __( 'Video', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_screens' => array(
				'type'    => 'group',
				'options' => array(
					'screens' => array(
						'type'          => 'addable-popup',
						'label'         => __( 'Videos on surfaces', 'fw' ),
						'popup-title'   => __( 'Add / Edit Video Surface', 'fw' ),
						'size'          => 'small',
						'desc'          => __( 'A video plays on a named object: a cinema screen, a TV, a phone. The object needs UVs that run left to right, bottom to top across it. Videos play muted while the scene is on screen; visitors who ask for less motion get the first frame and click to play.', 'fw' ),
						'template'      => '{{- name }}',
						'popup-options' => array(
							'name'       => array(
								'type'  => 'text',
								'label' => __( 'Object name', 'fw' ),
							),
							'video_url'  => array(
								'type'  => 'text',
								'label' => __( 'Video URL (.mp4 / .webm)', 'fw' ),
							),
							'video_file' => array(
								'type'        => 'upload',
								'images_only' => false,
								'files_ext'   => array( 'mp4', 'webm' ),
								'label'       => __( '…or pick from Media', 'fw' ),
							),
							'loop'       => array(
								'type'         => 'switch',
								'label'        => __( 'Loop', 'fw' ),
								'value'        => 'yes',
								'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
								'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
							),
							'click'      => array(
								'type'         => 'switch',
								'label'        => __( 'Click to pause and play', 'fw' ),
								'value'        => 'yes',
								'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
								'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
							),
						),
					),
				),
			),
		),
	),

	'tab_look' => array(
		'title'   => __( 'Look', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_look' => array(
				'type'    => 'group',
				'options' => array(
					'lighting' => array(
						'type'    => 'select',
						'label'   => __( 'Lighting', 'fw' ),
						'value'   => 'auto',
						'choices' => array(
							'auto'   => __( 'Automatic (baked parts as baked, the rest in studio light)', 'fw' ),
							'baked'  => __( 'All baked in the model (no lights)', 'fw' ),
							'studio' => __( 'Studio light for everything', 'fw' ),
						),
						'desc'    => __( 'Baked lighting is drawn as it came out of Blender and costs a phone nothing. “All baked” suits a GLB baked with another tool.', 'fw' ),
					),
					'light'    => $xscene_slider( __( 'Studio light strength', 'fw' ), 1, 0, 3, 0.05 ),
					'exposure' => $xscene_slider( __( 'Studio exposure', 'fw' ), 1, 0.3, 2.5, 0.05 ),
					'bg'       => $xscene_color( __( 'Background', 'fw' ), '#0b0d12', __( 'Behind the model where it does not fill the view.', 'fw' ) ),
					'text_color' => $xscene_color( __( 'Caption and button text', 'fw' ), '#ffffff', '', 'text' ),
					'rounded'  => $xscene_slider( __( 'Rounded corners (px)', 'fw' ), 12, 0, 40, 1 ),
					'debug'    => $xscene_yes( __( 'List the model\'s names', 'fw' ), 'no', __( 'Writes the cameras and objects to the browser console, to copy the names from. Turn it off when done.', 'fw' ) ),
				),
			),
		),
	),
);
