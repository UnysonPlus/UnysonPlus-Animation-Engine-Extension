<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$sw = function ( $label, $desc ) {
	return array(
		'type'         => 'switch',
		'label'        => $label,
		'desc'         => $desc,
		'value'        => 'yes',
		'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
		'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
	);
};

$options = array(
	'tab_scenes' => array(
		'type'    => 'tab',
		'title'   => __( 'Scenes', 'fw' ),
		'options' => array(
			'scenes' => array(
				'type'            => 'addable-box',
				'label'           => false,
				'desc'            => __( 'Each scene burns away into the one after it. Two or more make a sequence. A scene with no photo is a bed of glowing coal.', 'fw' ),
				'value'           => array(),
				'add-button-text' => __( 'Add scene', 'fw' ),
				'template'        => '{{= ( o.title || "Scene" ).replace( /<[^>]*>/g, " " ) }}',
				'box-options'     => array(
					'image'    => array( 'type' => 'upload', 'label' => __( 'Photo', 'fw' ), 'desc' => __( 'Leave empty for glowing coal. Dark photos look best.', 'fw' ), 'images_only' => true ),
					'title'    => array( 'type' => 'text', 'label' => __( 'Heading', 'fw' ), 'desc' => __( 'Burns along with the photo. Use &lt;br&gt; to break the line.', 'fw' ), 'value' => '' ),
					'text'     => array( 'type' => 'textarea', 'label' => __( 'Text', 'fw' ), 'value' => '' ),
					'btn_text' => array( 'type' => 'text', 'label' => __( 'Button', 'fw' ), 'value' => '' ),
					'btn_link' => array( 'type' => 'text', 'label' => __( 'Button link', 'fw' ), 'value' => '' ),
				),
			),
			'title_tag' => array(
				'type'    => 'select',
				'label'   => __( 'First heading', 'fw' ),
				'desc'    => __( 'Choose H1 when this opens the page. The other scenes use H2.', 'fw' ),
				'value'   => 'h2',
				'choices' => array( 'h1' => 'H1', 'h2' => 'H2' ),
			),
		),
	),
	'tab_fire' => array(
		'type'    => 'tab',
		'title'   => __( 'Fire', 'fw' ),
		'options' => array(
			'play'    => array(
				'type'    => 'select',
				'label'   => __( 'Burns', 'fw' ),
				'value'   => 'scroll',
				'choices' => array(
					'scroll'  => __( 'As the visitor scrolls (full screen, stays in place)', 'fw' ),
					'pointer' => __( 'Only under the pointer (one screen)', 'fw' ),
				),
			),
			'length'  => array( 'type' => 'slider', 'label' => __( 'Scroll per scene', 'fw' ), 'desc' => __( 'How far to scroll to burn one scene, in % of the screen height.', 'fw' ), 'value' => 130, 'properties' => array( 'min' => 60, 'max' => 250, 'step' => 10 ) ),
			'pointer' => $sw( __( 'Pointer burns holes', 'fw' ), __( 'Moving the pointer, or a finger, burns through to the next scene. The hole closes again.', 'fw' ) ),
			'embers'  => $sw( __( 'Flying embers', 'fw' ), __( 'Sparks rising through the scene.', 'fw' ) ),
			'ignite'  => $sw( __( 'Catch fire on load', 'fw' ), __( 'The first scene burns in from black when it comes into view.', 'fw' ) ),
			'color'   => function_exists( 'sc_color_field_compact' )
				? sc_color_field_compact( array( 'label' => __( 'Fire colour', 'fw' ), 'kind' => 'bg' ) )
				: array( 'type' => 'color-picker', 'label' => __( 'Fire colour', 'fw' ), 'value' => '' ),
		),
	),
	'tab_advanced' => array(
		'type'    => 'tab',
		'title'   => __( 'Advanced', 'fw' ),
		'options' => array(
			'css_class' => array( 'type' => 'text', 'label' => __( 'CSS class', 'fw' ), 'value' => '' ),
			'unique_id' => array( 'type' => 'unique' ),
		),
	),
);
