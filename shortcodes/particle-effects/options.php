<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

// Colours are drawn on a canvas, so view.php resolves the chosen preset to a hex.
$ptcl_color = function ( $label, $hex ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		return sc_color_field_compact( array( 'label' => $label, 'kind' => 'bg', 'value' => array( 'predefined' => '', 'custom' => $hex ) ) );
	}
	return array( 'type' => 'color-picker', 'label' => $label, 'value' => $hex );
};

$ptcl_slider = function ( $label, $value, $min, $max, $step, $desc = '' ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$ptcl_ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
$ptcl_base = $ptcl_ext ? $ptcl_ext->get_declared_URI( '/shortcodes/particle-effects/static/img/effects' ) : '';
$ptcl_tile = function ( $file, $label ) use ( $ptcl_base ) {
	return array(
		'small' => array( 'src' => $ptcl_base . '/' . $file . '.svg', 'height' => 66 ),
		'large' => array( 'src' => $ptcl_base . '/' . $file . '.svg', 'height' => 140 ),
		'label' => $label,
	);
};

$options = array(
	'tab_effect' => array(
		'title'   => __( 'Effect', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_effect' => array(
				'type'    => 'group',
				'options' => array(
					'effect' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'style' => 'vortex' ),
						'picker'       => array(
							'style' => array(
								'type'    => 'image-picker',
								'label'   => __( 'Effect', 'fw' ),
								'show_label' => true,
								'help'    => function_exists( 'upw_perf_note' ) ? upw_perf_note() : '',
								'choices' => array(
									'vortex'    => $ptcl_tile( 'vortex', __( 'Vortex', 'fw' ) ),
									'halo'      => $ptcl_tile( 'halo', __( 'Halo', 'fw' ) ),
									'dandelion' => $ptcl_tile( 'dandelion', __( 'Dandelion', 'fw' ) ),
									'filaments' => $ptcl_tile( 'filaments', __( 'Light Filaments', 'fw' ) ),
									'storm'     => $ptcl_tile( 'storm', __( 'Image Storm', 'fw' ) ),
									'embers'    => $ptcl_tile( 'embers', __( 'Embers', 'fw' ) ),
									'words'     => $ptcl_tile( 'words', __( 'Words', 'fw' ) ),
									'logo'      => $ptcl_tile( 'logo', __( 'Your Logo', 'fw' ) ),
									'path'      => $ptcl_tile( 'path', __( 'Light Path', 'fw' ) ),
								),
							),
						),
						'choices'      => array(
							'vortex'    => array(
								'arms'   => $ptcl_slider( __( 'Arms', 'fw' ), 3, 1, 8, 1, __( 'How many spiral arms it has.', 'fw' ) ),
								'inflow' => $ptcl_slider( __( 'Pull to the middle', 'fw' ), 0.5, 0, 1, 0.05, __( 'How fast the particles are drawn in. 0 only spins.', 'fw' ) ),
								'tilt'   => $ptcl_slider( __( 'Tilt (°)', 'fw' ), 58, 0, 85, 1, __( '0 looks straight down on it; higher leans it back.', 'fw' ) ),
							),
							'halo'      => array(
								'thickness' => $ptcl_slider( __( 'Thickness', 'fw' ), 0.4, 0.05, 1, 0.05 ),
								'tilt'      => $ptcl_slider( __( 'Tilt (°)', 'fw' ), 62, 0, 85, 1, __( '0 is a full circle; higher leans it back, like a ring seen from the side.', 'fw' ) ),
							),
							'dandelion' => array(
								'wind' => $ptcl_slider( __( 'Wind', 'fw' ), 0.5, 0, 1, 0.05, __( 'How many seeds blow away (they grow back). 0 keeps them all.', 'fw' ) ),
								'gust'          => array(
									'type'         => 'switch',
									'label'        => __( 'A gust on click', 'fw' ),
									'desc'         => __( 'A click or a tap blows the seeds near it away from where you pressed, and they grow back. Clicks on links and buttons do nothing.', 'fw' ),
									'value'        => 'yes',
									'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
									'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
								),
								'gust_strength' => $ptcl_slider( __( 'Gust strength', 'fw' ), 0.6, 0.2, 1, 0.05, __( 'How far the gust reaches and how many seeds it takes.', 'fw' ) ),
							),
							'filaments' => array(
								'strands' => $ptcl_slider( __( 'Strands', 'fw' ), 50, 10, 120, 5 ),
								'spread'  => $ptcl_slider( __( 'Spread', 'fw' ), 0.6, 0.1, 1, 0.05, __( 'How far the strands fan out at the sides.', 'fw' ) ),
							),
							'storm'     => array(
								'images'   => array(
									'type'        => 'multi-upload',
									'label'       => __( 'Pictures', 'fw' ),
									'desc'        => __( 'Five or more work best: they repeat to fill the storm. Without any, plain colored cards are shown.', 'fw' ),
									'images_only' => true,
								),
								'img_size' => $ptcl_slider( __( 'Picture size (px)', 'fw' ), 130, 40, 320, 10 ),
								'radius'   => $ptcl_slider( __( 'Rounded corners (px)', 'fw' ), 10, 0, 60, 1 ),
							),
							'embers'    => array(
								'direction' => array(
									'type'    => 'select',
									'label'   => __( 'They drift', 'fw' ),
									'value'   => 'up',
									'choices' => array( 'up' => __( 'Up', 'fw' ), 'down' => __( 'Down', 'fw' ), 'left' => __( 'To the left', 'fw' ), 'right' => __( 'To the right', 'fw' ) ),
								),
							),
							'path'      => array(
								'path_note' => array(
									'type'  => 'html',
									'label' => false,
									'html'  => '<p style="margin:0">' . esc_html__( 'A stream of light flows along a path, and its bright head follows the page as it scrolls, staying level with the middle of the screen. Use it behind a tall section (Style tab › Placement › Behind the section).', 'fw' ) . '</p>',
								),
								'shape'  => array(
									'type'    => 'select',
									'label'   => __( 'Path', 'fw' ),
									'value'   => 'wave',
									'choices' => array(
										'wave'     => __( 'Wave', 'fw' ),
										'zigzag'   => __( 'Zigzag', 'fw' ),
										'loops'    => __( 'Loops', 'fw' ),
										'straight' => __( 'Straight down', 'fw' ),
										'custom'   => __( 'Your own path (below)', 'fw' ),
									),
								),
								'turns'  => $ptcl_slider( __( 'Bends', 'fw' ), 3, 1, 8, 1, __( 'How many times it swings from side to side on the way down.', 'fw' ) ),
								'swing'  => $ptcl_slider( __( 'Swing (% of the width)', 'fw' ), 30, 5, 45, 1, __( 'How far it swings from the middle.', 'fw' ) ),
								'custom' => array(
									'type'  => 'textarea',
									'label' => __( 'Your own path', 'fw' ),
									'desc'  => __( 'Only for "Your own path": the d of an SVG path, drawn from the top down, in numbers from 0 to 100 across and down (stretched to fit). Example: M50 0 C90 25 10 50 50 75 S90 100 50 100', 'fw' ),
									'value' => '',
								),
								'trail'  => array(
									'type'    => 'select',
									'label'   => __( 'Behind the head', 'fw' ),
									'value'   => 'grow',
									'choices' => array( 'grow' => __( 'The whole way lights up', 'fw' ), 'comet' => __( 'A tail, like a comet', 'fw' ) ),
								),
								'width'  => $ptcl_slider( __( 'Stream width (px)', 'fw' ), 18, 2, 80, 1 ),
								'ahead'  => array(
									'type'         => 'switch',
									'label'        => __( 'Show the way ahead', 'fw' ),
									'desc'         => __( 'A faint line where the light has not been yet.', 'fw' ),
									'value'        => 'yes',
									'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
									'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
								),
							),
							'logo'      => array(
								'picture' => array(
									'type'        => 'upload',
									'label'       => __( 'Logo or picture', 'fw' ),
									'desc'        => __( 'A logo on a see-through background (PNG or SVG) works best. On a plain background, the background colour is left out. Use one from your own Media Library: a picture from another site cannot be read.', 'fw' ),
									'images_only' => true,
								),
								'alt'     => array(
									'type'  => 'text',
									'label' => __( 'Its alt text', 'fw' ),
									'desc'  => __( 'Read by screen readers. Empty = the alt text from the Media Library.', 'fw' ),
								),
								'fit'     => $ptcl_slider( __( 'Size (%)', 'fw' ), 70, 30, 95, 1, __( 'How much of the space it fills.', 'fw' ) ),
								'colours' => array(
									'type'    => 'select',
									'label'   => __( 'Colours', 'fw' ),
									'value'   => 'own',
									'choices' => array( 'own' => __( 'The picture\'s own colours', 'fw' ), 'theme' => __( 'Colors 1 to 3 (Style tab)', 'fw' ) ),
								),
							),
							'words'     => array(
								'text'   => array(
									'type'  => 'textarea',
									'label' => __( 'Words', 'fw' ),
									'desc'  => __( 'A word or two reads best. Press Enter for a new line.', 'fw' ),
									'value' => __( 'Hello', 'fw' ),
								),
								'weight' => array(
									'type'    => 'select',
									'label'   => __( 'Weight', 'fw' ),
									'desc'    => __( 'The words use the font of your headings.', 'fw' ),
									'value'   => '800',
									'choices' => array( '400' => __( 'Regular', 'fw' ), '600' => __( 'Semi-bold', 'fw' ), '800' => __( 'Extra bold', 'fw' ) ),
								),
							),
						),
					),
				),
			),
			'group_amount' => array(
				'type'    => 'group',
				'options' => array(
					'amount' => $ptcl_slider( __( 'Amount (%)', 'fw' ), 100, 20, 200, 5, __( 'How many particles. Phones always get fewer, and a slow device gets fewer still.', 'fw' ) ),
					'size'   => $ptcl_slider( __( 'Particle size', 'fw' ), 1, 0.4, 3, 0.1 ),
					'speed'  => $ptcl_slider( __( 'Speed', 'fw' ), 1, 0, 3, 0.1 ),
				),
			),
		),
	),

	'tab_react' => array(
		'title'   => __( 'Reactions', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_react' => array(
				'type'    => 'group',
				'options' => array(
					'pointer' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'mode' => 'push' ),
						'picker'       => array(
							'mode' => array(
								'type'    => 'select',
								'label'   => __( 'Pointer', 'fw' ),
								'desc'    => __( 'What the particles do near the mouse pointer. They spring back when it leaves.', 'fw' ),
								'choices' => array( 'none' => __( 'Nothing', 'fw' ), 'push' => __( 'Move away', 'fw' ), 'pull' => __( 'Come closer', 'fw' ), 'swirl' => __( 'Swirl round it', 'fw' ) ),
							),
						),
						'choices'      => array(
							'push'  => array( 'radius' => $ptcl_slider( __( 'Reach (px)', 'fw' ), 150, 40, 400, 10 ) ),
							'pull'  => array( 'radius' => $ptcl_slider( __( 'Reach (px)', 'fw' ), 180, 40, 400, 10 ) ),
							'swirl' => array( 'radius' => $ptcl_slider( __( 'Reach (px)', 'fw' ), 180, 40, 400, 10 ) ),
						),
					),
					'scroll'  => array(
						'type'    => 'select',
						'label'   => __( 'Scroll', 'fw' ),
						'value'   => 'none',
						'choices' => array( 'none' => __( 'Nothing', 'fw' ), 'spin' => __( 'Scrolling speeds it up', 'fw' ), 'scatter' => __( 'It scatters as it leaves the top', 'fw' ) ),
					),
				),
			),
		),
	),

	'tab_style' => array(
		'title'   => __( 'Style', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_placement' => array(
				'type'    => 'group',
				'options' => array(
					'placement' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'mode' => 'inline' ),
						'picker'       => array(
							'mode' => array(
								'type'    => 'select',
								'label'   => __( 'Placement', 'fw' ),
								'desc'    => __( '"Behind the section" fills the Section this element is in and sits behind its text and buttons.', 'fw' ),
								'choices' => array( 'inline' => __( 'On its own', 'fw' ), 'section' => __( 'Behind the section', 'fw' ) ),
							),
						),
						'choices'      => array(
							'inline' => array(
								'height'  => array( 'type' => 'number', 'label' => __( 'Height (px)', 'fw' ), 'value' => 520, 'min' => 120, 'step' => 10, 'numeric_type' => 'integer' ),
								'rounded' => array( 'type' => 'number', 'label' => __( 'Rounded corners (px)', 'fw' ), 'value' => 0, 'min' => 0, 'step' => 1, 'numeric_type' => 'integer' ),
							),
						),
					),
				),
			),
			'group_colors'    => array(
				'type'    => 'group',
				'options' => array(
					'color_a'    => $ptcl_color( __( 'Color 1', 'fw' ), '#e9fff6' ),
					'color_b'    => $ptcl_color( __( 'Color 2', 'fw' ), '#2ad38b' ),
					'color_c'    => $ptcl_color( __( 'Color 3', 'fw' ), '#00b295' ),
					'glow'       => array(
						'type'         => 'switch',
						'label'        => __( 'Glow', 'fw' ),
						'desc'         => __( 'Particles light each other up. Made for a dark background; turn it off on a light one.', 'fw' ),
						'value'        => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'background' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => array( 'mode' => 'color' ),
						'picker'       => array(
							'mode' => array(
								'type'    => 'select',
								'label'   => __( 'Background', 'fw' ),
								'choices' => array( 'color' => __( 'A color', 'fw' ), 'none' => __( 'None (see through)', 'fw' ) ),
							),
						),
						'choices'      => array(
							'color' => array( 'color' => $ptcl_color( __( 'Background color', 'fw' ), '#07130f' ) ),
						),
					),
				),
			),
			'group_spacings'  => array(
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
