<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

// Color fields use the Styling-tab preset selector (predefined-colors-color-picker-
// compact) so WebGL tints stay tied to the theme palette; view.php resolves the
// preset/custom value to a hex (Three.js can't read a CSS var). Falls back to a plain
// color-picker if the shortcodes helper isn't available.
$upw_webgl_color = function ( $label, $hex, $desc = '' ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		$args = [ 'label' => $label, 'kind' => 'bg', 'value' => [ 'predefined' => '', 'custom' => $hex ] ];
		if ( $desc !== '' ) {
			$args['desc'] = $desc;
		}
		return sc_color_field_compact( $args );
	}
	$f = [ 'type' => 'color-picker', 'label' => $label, 'value' => $hex ];
	if ( $desc !== '' ) {
		$f['desc'] = $desc;
	}
	return $f;
};

// Image effects (Fluid / Ripple / Halftone image): a photo, or a video that plays in its place.
$upw_webgl_media = function () {
	return [
		'image' => [
			'type'      => 'upload',
			'label'     => __( 'Picture', 'fw' ),
			'desc'      => __( 'The photo the effect works on. With a video below, this shows until the video starts and for visitors who turn motion off.', 'fw' ),
			'files_ext' => array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ),
		],
		'video' => [
			'type'        => 'upload',
			'images_only' => false,
			'files_ext'   => array( 'mp4', 'webm' ),
			'label'       => __( 'Video (optional)', 'fw' ),
			'desc'        => __( 'An MP4 or WebM that plays, muted and looping, in place of the picture. Keep it short and small (under about 8 MB).', 'fw' ),
		],
	];
};

$options = [

	/* ============================== OBJECT ============================== */
	'tab_object' => [
		'title'   => __( 'Object', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'group_object' => [
				'type'    => 'group',
				'options' => [
					'style_preset' => [
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => [ 'preset' => 'glass' ],
						'picker'       => [
							'preset' => [
								'type'    => 'select',
								'label'   => __( 'Style', 'fw' ),
								'desc'    => __( 'The look of the WebGL element — a 3D object or a full-screen shader.', 'fw' ),
								'help'    => function_exists( 'upw_perf_note' ) ? upw_perf_note() : '',
								'choices' => [
									[
										'attr'    => [ 'label' => __( '3D Objects', 'fw' ) ],
										'choices' => [
											'glass'           => __( 'Glass Blob', 'fw' ),
											'metal'           => __( 'Liquid Metal', 'fw' ),
											'sphere'          => __( 'Distorted Sphere', 'fw' ),
											'particles'       => __( 'Particle Field', 'fw' ),
											'image_particles' => __( 'Image Particles', 'fw' ),
										],
									],
									[
										'attr'    => [ 'label' => __( 'Shaders (full-screen)', 'fw' ) ],
										'choices' => [
											'gradient_mesh' => __( 'Gradient Mesh', 'fw' ),
											'plasma'        => __( 'Plasma', 'fw' ),
											'aurora'        => __( 'Aurora', 'fw' ),
											'fluid'         => __( 'Fluid (pointer-reactive)', 'fw' ),
											'dots'          => __( 'Dot Matrix / Halftone', 'fw' ),
											'image_distort' => __( 'Image Distortion', 'fw' ),
											'image_transition' => __( 'Image Transitions', 'fw' ),
											'pixel_glow'    => __( 'Pixel Grid Glow', 'fw' ),
											'black_hole'    => __( 'Black Hole', 'fw' ),
											'clouds'        => __( 'Clouds', 'fw' ),
										],
									],
									[
										'attr'    => [ 'label' => __( 'Image effects (your photo or video)', 'fw' ) ],
										'choices' => [
											'image_fluid'    => __( 'Fluid: the pointer stirs the picture', 'fw' ),
											'image_smear'    => __( 'Smear: the pointer drags the picture into a blur', 'fw' ),
											'image_ripple'   => __( 'Ripple: rings push the picture outward', 'fw' ),
											'image_halftone' => __( 'Halftone: the picture redrawn as dots', 'fw' ),
										],
									],
									[
										'attr'    => [ 'label' => __( '3D Scenes (scroll-driven)', 'fw' ) ],
										'choices' => [
											'image_tunnel' => __( 'Image Tunnel', 'fw' ),
											'gallery_dolly' => __( 'Gallery Dolly', 'fw' ),
											'product_orbit' => __( 'Product Orbit', 'fw' ),
										],
									],
								],
							],
						],
						'choices' => [
							'glass' => [
								'ior' => [
									'type'       => 'slider',
									'label'      => __( 'Refraction (IOR)', 'fw' ),
									'desc'       => __( 'Index of refraction — how much light bends through the glass.', 'fw' ),
									'value'      => 1.45,
									'properties' => [ 'min' => 1, 'max' => 2.33, 'step' => 0.01 ],
								],
								'iridescence' => [
									'type'       => 'slider',
									'label'      => __( 'Iridescence', 'fw' ),
									'desc'       => __( 'Soap-bubble / oil-slick sheen on the surface.', 'fw' ),
									'value'      => 0.3,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'metal' => [
								'metalness' => [
									'type'       => 'slider',
									'label'      => __( 'Metalness', 'fw' ),
									'value'      => 1,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'roughness' => [
									'type'       => 'slider',
									'label'      => __( 'Roughness', 'fw' ),
									'value'      => 0.15,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'sphere' => [
								'roughness' => [
									'type'       => 'slider',
									'label'      => __( 'Roughness', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'particles' => [
								'shape' => [
									'type'    => 'select',
									'label'   => __( 'Formation', 'fw' ),
									'value'   => 'sphere',
									'choices' => [
										'sphere' => __( 'Sphere', 'fw' ),
										'galaxy' => __( 'Galaxy', 'fw' ),
										'ring'   => __( 'Ring', 'fw' ),
										'wave'   => __( 'Wave grid', 'fw' ),
										'cube'   => __( 'Cloud', 'fw' ),
										'helix'  => __( 'Helix', 'fw' ),
									],
									'desc'    => __( 'The shape the particle cloud settles into (it still rotates and reacts to the pointer).', 'fw' ),
								],
								'particle_count' => [
									'type'       => 'slider',
									'label'      => __( 'Particle count', 'fw' ),
									'value'      => 4000,
									'properties' => [ 'min' => 500, 'max' => 12000, 'step' => 500 ],
								],
								'particle_size' => [
									'type'       => 'slider',
									'label'      => __( 'Particle size', 'fw' ),
									'value'      => 0.02,
									'properties' => [ 'min' => 0.005, 'max' => 0.08, 'step' => 0.005 ],
								],
								'morph' => [
									'type'         => 'switch',
									'label'        => __( 'Change shape on scroll', 'fw' ),
									'desc'         => __( 'As the page scrolls, the cloud turns from the Formation above into the shapes below (a ball bursts and becomes a galaxy). With reduced motion it stays in the first shape.', 'fw' ),
									'right-choice' => [ 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ],
									'left-choice'  => [ 'value' => 'no', 'label' => __( 'No', 'fw' ) ],
									'value'        => 'no',
								],
								'morph_to' => [
									'type'    => 'select',
									'label'   => __( 'Then it becomes', 'fw' ),
									'desc'    => __( 'Used when Change shape on scroll is on.', 'fw' ),
									'value'   => 'galaxy',
									'choices' => [
										'sphere' => __( 'Sphere', 'fw' ),
										'galaxy' => __( 'Galaxy', 'fw' ),
										'ring'   => __( 'Ring', 'fw' ),
										'wave'   => __( 'Wave grid', 'fw' ),
										'cube'   => __( 'Cloud', 'fw' ),
										'helix'  => __( 'Helix', 'fw' ),
									],
								],
								'morph_then' => [
									'type'    => 'select',
									'label'   => __( 'And then', 'fw' ),
									'desc'    => __( 'An optional third shape.', 'fw' ),
									'value'   => 'none',
									'choices' => [
										'none'   => __( 'Nothing more', 'fw' ),
										'sphere' => __( 'Sphere', 'fw' ),
										'galaxy' => __( 'Galaxy', 'fw' ),
										'ring'   => __( 'Ring', 'fw' ),
										'wave'   => __( 'Wave grid', 'fw' ),
										'cube'   => __( 'Cloud', 'fw' ),
										'helix'  => __( 'Helix', 'fw' ),
									],
								],
								'morph_start' => [
									'type'       => 'slider',
									'label'      => __( 'Changes start at (%)', 'fw' ),
									'desc'       => __( 'How far the element has travelled up the screen when the first change begins: 0 = just coming in at the bottom, 50 = in the middle, 100 = just leaving at the top.', 'fw' ),
									'value'      => 25,
									'properties' => [ 'min' => 0, 'max' => 95, 'step' => 1 ],
								],
								'morph_end' => [
									'type'       => 'slider',
									'label'      => __( 'Changes end at (%)', 'fw' ),
									'desc'       => __( 'When the last change is complete. The changes share the distance between start and end equally.', 'fw' ),
									'value'      => 75,
									'properties' => [ 'min' => 5, 'max' => 100, 'step' => 1 ],
								],
								'morph_scatter' => [
									'type'       => 'slider',
									'label'      => __( 'Scatter on the way', 'fw' ),
									'desc'       => __( 'How far the particles fly apart between two shapes. 0 = they glide straight to their new places.', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0, 'max' => 2, 'step' => 0.05 ],
								],
							],
							'image_particles' => [
								'image' => [
									'type'  => 'upload',
									'label' => __( 'Image', 'fw' ),
									'desc'  => __( 'The image is sampled into a grid of coloured particles.', 'fw' ),
								],
								'grid_density' => [
									'type'       => 'slider',
									'label'      => __( 'Grid density', 'fw' ),
									'desc'       => __( 'Particles across (higher = finer mosaic, more points).', 'fw' ),
									'value'      => 120,
									'properties' => [ 'min' => 30, 'max' => 220, 'step' => 5 ],
								],
								'point_size' => [
									'type'       => 'slider',
									'label'      => __( 'Point size', 'fw' ),
									'value'      => 6,
									'properties' => [ 'min' => 1, 'max' => 16, 'step' => 0.5 ],
								],
								'repel' => [
									'type'       => 'slider',
									'label'      => __( 'Cursor scatter', 'fw' ),
									'desc'       => __( 'How far particles push away from the pointer.', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1.5, 'step' => 0.05 ],
								],
								'radius' => [
									'type'       => 'slider',
									'label'      => __( 'Scatter radius', 'fw' ),
									'value'      => 0.35,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'drift' => [
									'type'       => 'slider',
									'label'      => __( 'Idle drift', 'fw' ),
									'value'      => 0.4,
									'properties' => [ 'min' => 0, 'max' => 1.5, 'step' => 0.05 ],
								],
								'jitter' => [
									'type'       => 'slider',
									'label'      => __( 'Jitter', 'fw' ),
									'value'      => 0.015,
									'properties' => [ 'min' => 0, 'max' => 0.06, 'step' => 0.005 ],
								],
							],

							/* ---- Full-screen shader presets ---- */
							'gradient_mesh' => [
								'blend_speed' => [
									'type'       => 'slider',
									'label'      => __( 'Blend speed', 'fw' ),
									'value'      => 0.4,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'grain' => [
									'type'       => 'slider',
									'label'      => __( 'Grain', 'fw' ),
									'value'      => 0.15,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'plasma' => [
								'scale' => [
									'type'       => 'slider',
									'label'      => __( 'Scale', 'fw' ),
									'value'      => 3,
									'properties' => [ 'min' => 1, 'max' => 8, 'step' => 0.5 ],
								],
								'flow_speed' => [
									'type'       => 'slider',
									'label'      => __( 'Flow speed', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'contrast' => [
									'type'       => 'slider',
									'label'      => __( 'Contrast', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'aurora' => [
								'band_count' => [
									'type'       => 'slider',
									'label'      => __( 'Bands', 'fw' ),
									'value'      => 3,
									'properties' => [ 'min' => 1, 'max' => 6, 'step' => 1 ],
								],
								'drift_speed' => [
									'type'       => 'slider',
									'label'      => __( 'Drift speed', 'fw' ),
									'value'      => 0.4,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'softness' => [
									'type'       => 'slider',
									'label'      => __( 'Softness', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'fluid' => [
								'viscosity' => [
									'type'       => 'slider',
									'label'      => __( 'Viscosity', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'splat_strength' => [
									'type'       => 'slider',
									'label'      => __( 'Pointer strength', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'dots' => [
								'dot_style' => [
									'type'    => 'select',
									'label'   => __( 'Style', 'fw' ),
									'value'   => 'dot',
									'choices' => [
										'dot'      => __( 'Dot matrix', 'fw' ),
										'halftone' => __( 'Halftone', 'fw' ),
									],
								],
								'grid_density' => [
									'type'       => 'slider',
									'label'      => __( 'Density', 'fw' ),
									'value'      => 40,
									'properties' => [ 'min' => 10, 'max' => 120, 'step' => 5 ],
								],
								'dot_size' => [
									'type'       => 'slider',
									'label'      => __( 'Dot size', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'image_distort' => [
								'image' => [
									'type'  => 'upload',
									'label' => __( 'Image', 'fw' ),
									'desc'  => __( 'The image to ripple / displace.', 'fw' ),
								],
								'strength' => [
									'type'       => 'slider',
									'label'      => __( 'Strength', 'fw' ),
									'value'      => 0.3,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'hover_only' => [
									'type'         => 'switch',
									'label'        => __( 'Distort on hover only', 'fw' ),
									'right-choice' => [ 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ],
									'left-choice'  => [ 'value' => 'no',  'label' => __( 'No', 'fw' ) ],
									'value'        => 'yes',
								],
							],
							'image_transition' => [
								'images' => [
									'type'      => 'multi-upload',
									'label'     => __( 'Images', 'fw' ),
									'desc'      => __( 'Two or more images — the shader cross-fades from one to the next on a loop.', 'fw' ),
									'files_ext' => array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ),
								],
								'transition' => [
									'type'    => 'select',
									'label'   => __( 'Transition', 'fw' ),
									'value'   => 'fade',
									'choices' => [
										'fade'     => __( 'Fade', 'fw' ),
										'ripple'   => __( 'Ripple', 'fw' ),
										'liquid'   => __( 'Liquid dissolve', 'fw' ),
										'displace' => __( 'Displace', 'fw' ),
										'wave'     => __( 'Wave sweep', 'fw' ),
									],
									'desc'    => __( 'How each image melts into the next.', 'fw' ),
								],
								'interval' => [
									'type'       => 'slider',
									'label'      => __( 'Time per image (s)', 'fw' ),
									'value'      => 3.5,
									'properties' => [ 'min' => 1, 'max' => 10, 'step' => 0.5 ],
								],
								'duration' => [
									'type'       => 'slider',
									'label'      => __( 'Transition length (s)', 'fw' ),
									'value'      => 1.2,
									'properties' => [ 'min' => 0.3, 'max' => 3, 'step' => 0.1 ],
								],
								'strength' => [
									'type'       => 'slider',
									'label'      => __( 'Effect strength', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
									'desc'       => __( 'Distortion amount for ripple / displace / wave (fade ignores it).', 'fw' ),
								],
							],
							'pixel_glow' => [
								'cell_size' => [
									'type'       => 'slider',
									'label'      => __( 'Pixel size (px)', 'fw' ),
									'value'      => 22,
									'properties' => [ 'min' => 8, 'max' => 60, 'step' => 1 ],
								],
								'glow' => [
									'type'       => 'slider',
									'label'      => __( 'Glow', 'fw' ),
									'desc'       => __( 'How brightly the pixels light up. Colour A is the dark grid, Colour B the glow.', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'speed' => [
									'type'       => 'slider',
									'label'      => __( 'Speed', 'fw' ),
									'value'      => 0.4,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'black_hole' => [
								'hole_size' => [
									'type'       => 'slider',
									'label'      => __( 'Size', 'fw' ),
									'value'      => 0.16,
									'properties' => [ 'min' => 0.06, 'max' => 0.3, 'step' => 0.01 ],
								],
								'spin_speed' => [
									'type'       => 'slider',
									'label'      => __( 'Spin speed', 'fw' ),
									'value'      => 0.4,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'disc_glow' => [
									'type'       => 'slider',
									'label'      => __( 'Disc glow', 'fw' ),
									'desc'       => __( 'How bright the glowing ring of gas is. Colour A is its hot inner edge, Colour B its outer edge.', 'fw' ),
									'value'      => 0.7,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'clouds' => [
								'coverage' => [
									'type'       => 'slider',
									'label'      => __( 'Cloud cover', 'fw' ),
									'desc'       => __( 'From a few wisps to an overcast sky. Colour A is the sky, Colour B tints the cloud shadows.', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'drift_speed' => [
									'type'       => 'slider',
									'label'      => __( 'Drift speed', 'fw' ),
									'value'      => 0.3,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'softness' => [
									'type'       => 'slider',
									'label'      => __( 'Softness', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'image_fluid' => array_merge( $upw_webgl_media(), [
								'strength' => [
									'type'       => 'slider',
									'label'      => __( 'Strength', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'brush' => [
									'type'       => 'slider',
									'label'      => __( 'Brush size', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'linger' => [
									'type'       => 'slider',
									'label'      => __( 'Linger', 'fw' ),
									'desc'       => __( 'How long the swirls take to settle.', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'auto' => [
									'type'         => 'switch',
									'label'        => __( 'Stir by itself', 'fw' ),
									'desc'         => __( 'When nobody is pointing (and on phones), a slow stroke keeps the picture moving.', 'fw' ),
									'right-choice' => [ 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ],
									'left-choice'  => [ 'value' => 'no',  'label' => __( 'No', 'fw' ) ],
									'value'        => 'yes',
								],
							] ),
							'image_smear' => array_merge( $upw_webgl_media(), [
								'strength' => [
									'type'       => 'slider',
									'label'      => __( 'Strength', 'fw' ),
									'desc'       => __( 'How far the picture is dragged behind the pointer.', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'width' => [
									'type'       => 'slider',
									'label'      => __( 'Width', 'fw' ),
									'desc'       => __( 'How wide a band of the picture the pointer catches.', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'settle' => [
									'type'       => 'slider',
									'label'      => __( 'Settle speed', 'fw' ),
									'desc'       => __( 'How fast the blur fades and the picture comes back sharp.', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'auto' => [
									'type'         => 'switch',
									'label'        => __( 'Smear by itself', 'fw' ),
									'desc'         => __( 'When nobody is pointing, a slow stroke drags the picture now and then. On phones the finger drags it.', 'fw' ),
									'right-choice' => [ 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ],
									'left-choice'  => [ 'value' => 'no',  'label' => __( 'No', 'fw' ) ],
									'value'        => 'no',
								],
							] ),
							'image_ripple' => array_merge( $upw_webgl_media(), [
								'strength' => [
									'type'       => 'slider',
									'label'      => __( 'Strength', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ],
								],
								'ring_size' => [
									'type'       => 'slider',
									'label'      => __( 'Ring size', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'speed' => [
									'type'       => 'slider',
									'label'      => __( 'Speed', 'fw' ),
									'value'      => 0.5,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'rain' => [
									'type'    => 'select',
									'label'   => __( 'Drops by themselves', 'fw' ),
									'value'   => 'idle',
									'choices' => [
										'idle'   => __( 'When nobody is pointing', 'fw' ),
										'always' => __( 'Always', 'fw' ),
										'off'    => __( 'Never (pointer and taps only)', 'fw' ),
									],
								],
							] ),
							'image_halftone' => array_merge( $upw_webgl_media(), [
								'dot_size' => [
									'type'       => 'slider',
									'label'      => __( 'Dot size (px)', 'fw' ),
									'value'      => 10,
									'properties' => [ 'min' => 4, 'max' => 40, 'step' => 1 ],
								],
								'ink' => [
									'type'    => 'select',
									'label'   => __( 'Dots', 'fw' ),
									'value'   => 'photo',
									'choices' => [
										'photo' => __( "In the picture's own colours, on black", 'fw' ),
										'ink'   => __( 'Ink: Colour A dots on Colour B paper', 'fw' ),
									],
								],
								'lens' => [
									'type'       => 'slider',
									'label'      => __( 'Photo lens (px)', 'fw' ),
									'desc'       => __( 'The pointer shows the real photo in a circle this wide. 0 turns it off.', 'fw' ),
									'value'      => 140,
									'properties' => [ 'min' => 0, 'max' => 320, 'step' => 10 ],
								],
								'motion' => [
									'type'       => 'slider',
									'label'      => __( 'Dot pulse', 'fw' ),
									'value'      => 0.3,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							] ),
							'image_tunnel' => [
								'images' => [
									'type'      => 'multi-upload',
									'label'     => __( 'Images', 'fw' ),
									'desc'      => __( 'The images that line the tunnel — the camera flies past them as the section scrolls. Add as many as you like; they repeat to fill the depth.', 'fw' ),
									'files_ext' => array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ),
								],
								'arrangement' => [
									'type'    => 'select',
									'label'   => __( 'Arrangement', 'fw' ),
									'value'   => 'corridor',
									'choices' => [
										'corridor' => __( 'Corridor — alternating walls', 'fw' ),
										'spiral'   => __( 'Spiral — around the flight path', 'fw' ),
										'center'   => __( 'Straight ahead — fly through', 'fw' ),
									],
									'desc'    => __( 'How the images are placed along the tunnel.', 'fw' ),
								],
								'density' => [
									'type'       => 'slider',
									'label'      => __( 'Image count', 'fw' ),
									'desc'       => __( 'How many image planes fill the depth of the tunnel.', 'fw' ),
									'value'      => 14,
									'properties' => [ 'min' => 4, 'max' => 40, 'step' => 1 ],
								],
								'spacing' => [
									'type'       => 'slider',
									'label'      => __( 'Depth spacing', 'fw' ),
									'desc'       => __( 'Gap between images along the tunnel — larger = longer flight.', 'fw' ),
									'value'      => 3.2,
									'properties' => [ 'min' => 1.5, 'max' => 7, 'step' => 0.1 ],
								],
								'spread' => [
									'type'       => 'slider',
									'label'      => __( 'Spread', 'fw' ),
									'desc'       => __( 'How far the images sit from the centre line.', 'fw' ),
									'value'      => 1.7,
									'properties' => [ 'min' => 0, 'max' => 4, 'step' => 0.1 ],
								],
								'plane_size' => [
									'type'       => 'slider',
									'label'      => __( 'Image size', 'fw' ),
									'value'      => 1.5,
									'properties' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.1 ],
								],
								'fog' => [
									'type'       => 'slider',
									'label'      => __( 'Depth fog', 'fw' ),
									'desc'       => __( 'How quickly distant images fade into the background. 0 = no fog.', 'fw' ),
									'value'      => 0.6,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'gallery_dolly' => [
								'images' => [
									'type'      => 'multi-upload',
									'label'     => __( 'Images', 'fw' ),
									'desc'      => __( 'The images shown in the scene (they repeat if the scene needs more).', 'fw' ),
									'files_ext' => array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ),
								],
								'count' => [
									'type'       => 'slider',
									'label'      => __( 'Image count', 'fw' ),
									'desc'       => __( 'How many images line the wall.', 'fw' ),
									'value'      => 8,
									'properties' => [ 'min' => 3, 'max' => 30, 'step' => 1 ],
								],
								'rows' => [
									'type'    => 'select',
									'label'   => __( 'Rows', 'fw' ),
									'value'   => '1',
									'choices' => [ '1' => __( 'One row', 'fw' ), '2' => __( 'Two rows', 'fw' ) ],
								],
								'spacing' => [
									'type'       => 'slider',
									'label'      => __( 'Spacing', 'fw' ),
									'desc'       => __( 'Gap between images along the wall.', 'fw' ),
									'value'      => 2.6,
									'properties' => [ 'min' => 1.5, 'max' => 6, 'step' => 0.1 ],
								],
								'depth' => [
									'type'       => 'slider',
									'label'      => __( 'Wall distance', 'fw' ),
									'desc'       => __( 'How far the wall sits from the camera path.', 'fw' ),
									'value'      => 3,
									'properties' => [ 'min' => 1, 'max' => 8, 'step' => 0.5 ],
								],
								'curve' => [
									'type'       => 'slider',
									'label'      => __( 'Curve', 'fw' ),
									'desc'       => __( 'Bends the wall into a concave arc that hugs the camera path. 0 = flat.', 'fw' ),
									'value'      => 0.35,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
								'plane_size' => [
									'type'       => 'slider',
									'label'      => __( 'Image size', 'fw' ),
									'value'      => 1.6,
									'properties' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.1 ],
								],
								'fog' => [
									'type'       => 'slider',
									'label'      => __( 'Depth fog', 'fw' ),
									'desc'       => __( 'How quickly far images fade into the background. 0 = no fog.', 'fw' ),
									'value'      => 0.35,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
							'product_orbit' => [
								'model' => [
									'type'        => 'upload',
									'label'       => __( '3D model (optional)', 'fw' ),
									'desc'        => __( 'A .glb or .gltf file shown in the middle of the turntable, lit like a studio product shot. The camera orbits it as the page scrolls. Draco-compressed files work (the Blender tools make them). With a model, the images below are optional: add some to ring them around it.', 'fw' ),
									'images_only' => false,
									'files_ext'   => array( 'glb', 'gltf' ),
								],
								'model_size' => [
									'type'       => 'slider',
									'label'      => __( 'Model size', 'fw' ),
									'desc'       => __( 'The model\'s longest side, in the same units as the ring radius.', 'fw' ),
									'value'      => 1.8,
									'properties' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.1 ],
								],
								'model_spin' => [
									'type'       => 'slider',
									'label'      => __( 'Model spin', 'fw' ),
									'desc'       => __( 'Turns the model slowly on its own, on top of the scroll orbit. 0 = still.', 'fw' ),
									'value'      => 0,
									'properties' => [ 'min' => 0, 'max' => 2, 'step' => 0.1 ],
								],
								'images' => [
									'type'      => 'multi-upload',
									'label'     => __( 'Images', 'fw' ),
									'desc'      => __( 'The images shown in the scene (they repeat if the scene needs more). Optional when a 3D model is set.', 'fw' ),
									'files_ext' => array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ),
								],
								'radius' => [
									'type'       => 'slider',
									'label'      => __( 'Ring radius', 'fw' ),
									'desc'       => __( 'How far the images sit from the centre of the turntable.', 'fw' ),
									'value'      => 1.4,
									'properties' => [ 'min' => 0.4, 'max' => 4, 'step' => 0.1 ],
								],
								'distance' => [
									'type'       => 'slider',
									'label'      => __( 'Camera distance', 'fw' ),
									'desc'       => __( 'How far the orbiting camera sits outside the ring.', 'fw' ),
									'value'      => 3.8,
									'properties' => [ 'min' => 1, 'max' => 8, 'step' => 0.1 ],
								],
								'sweep' => [
									'type'       => 'slider',
									'label'      => __( 'Orbit sweep (deg)', 'fw' ),
									'desc'       => __( 'How far around the subject the camera travels over the scroll.', 'fw' ),
									'value'      => 300,
									'properties' => [ 'min' => 90, 'max' => 360, 'step' => 10 ],
								],
								'tilt' => [
									'type'       => 'slider',
									'label'      => __( 'Camera tilt', 'fw' ),
									'desc'       => __( 'Raises the camera for a higher orbit. 0 = level.', 'fw' ),
									'value'      => 0.15,
									'properties' => [ 'min' => -0.5, 'max' => 0.8, 'step' => 0.05 ],
								],
								'plane_size' => [
									'type'       => 'slider',
									'label'      => __( 'Image size', 'fw' ),
									'value'      => 1.8,
									'properties' => [ 'min' => 0.5, 'max' => 3.5, 'step' => 0.1 ],
								],
								'fog' => [
									'type'       => 'slider',
									'label'      => __( 'Depth fog', 'fw' ),
									'desc'       => __( 'How quickly far faces fade into the background. 0 = no fog.', 'fw' ),
									'value'      => 0.3,
									'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
								],
							],
						],
					],
					'scale' => [
						'type'       => 'slider',
						'label'      => __( 'Object size', 'fw' ),
						'value'      => 1,
						'properties' => [ 'min' => 0.5, 'max' => 1.6, 'step' => 0.05 ],
					],
					// Placement sits last: pick the look first, then how it sits on the
					// page. A multi-picker so Height appears ONLY for an inline element —
					// in Section-background mode the parent Section's Min Height sizes it.
					'placement' => [
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'value'        => [ 'mode' => 'inline' ],
						'picker'       => [
							'mode' => [
								'type'    => 'select',
								'label'   => __( 'Placement', 'fw' ),
								'desc'    => __( 'Inline = a normal element in the column (set its Height below). Section background = the canvas fills the parent Section and sits behind its content — drop this element into that Section, size it with the Section\'s Min Height, then add your heading / button in the same Section.', 'fw' ),
								'choices' => [
									'inline'     => __( 'Inline element', 'fw' ),
									'background' => __( 'Section background', 'fw' ),
								],
							],
						],
						'choices' => [
							'inline' => [
								'height' => [
									'type'  => 'text',
									'label' => __( 'Height (px)', 'fw' ),
									'desc'  => __( 'Height of the canvas area.', 'fw' ),
									'value' => '520',
								],
							],
						// 'background' reveals nothing — the Section owns its height.
						],
					],
				],
			],
		],
	],

	/* ============================ APPEARANCE ============================ */
	'tab_appearance' => [
		'title'   => __( 'Appearance', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'group_appearance' => [
				'type'    => 'group',
				'options' => [
					'color_a' => $upw_webgl_color( __( 'Primary color', 'fw' ), '#6aa6ff' ),
					'color_b' => $upw_webgl_color( __( 'Secondary color', 'fw' ), '#b388ff', __( 'Drives the reflections / environment tint and the gradient background.', 'fw' ) ),
					'background' => [
						'type'    => 'select',
						'label'   => __( 'Background', 'fw' ),
						'value'   => 'gradient',
						'choices' => [
							'transparent' => __( 'Transparent', 'fw' ),
							'solid'       => __( 'Solid color', 'fw' ),
							'gradient'    => __( 'Gradient (primary → secondary)', 'fw' ),
						],
					],
					'bg_color' => $upw_webgl_color( __( 'Solid background color', 'fw' ), '#0b0f1a', __( 'Used when Background is “Solid color”.', 'fw' ) ),
				],
			],
		],
	],

	/* ============================== MOTION ============================== */
	'tab_motion' => [
		'title'   => __( 'Motion', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'group_motion' => [
				'type'    => 'group',
				'options' => [
					'auto_rotate' => [
						'type'       => 'slider',
						'label'      => __( 'Auto-rotate speed', 'fw' ),
						'value'      => 0.3,
						'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
					],
					'noise_amount' => [
						'type'       => 'slider',
						'label'      => __( 'Wobble amount', 'fw' ),
						'desc'       => __( 'How much the surface breathes / deforms.', 'fw' ),
						'value'      => 0.45,
						'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
					],
					'noise_speed' => [
						'type'       => 'slider',
						'label'      => __( 'Wobble speed', 'fw' ),
						'value'      => 0.5,
						'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
					],
					'scroll_link' => [
						'type'         => 'switch',
						'label'        => __( 'React to scroll', 'fw' ),
						'desc'         => __( 'Subtly rotate / scale the object as the page scrolls.', 'fw' ),
						'right-choice' => [ 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ],
						'left-choice'  => [ 'value' => 'no', 'label' => __( 'No', 'fw' ) ],
						'value'        => 'yes',
					],
				],
			],
		],
	],

	/* ============================ INTERACTION =========================== */
	'tab_interaction' => [
		'title'   => __( 'Interaction', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'group_interaction' => [
				'type'    => 'group',
				'options' => [
					'pointer_follow' => [
						'type'         => 'switch',
						'label'        => __( 'Follow pointer', 'fw' ),
						'right-choice' => [ 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ],
						'left-choice'  => [ 'value' => 'no', 'label' => __( 'No', 'fw' ) ],
						'value'        => 'yes',
					],
					'pointer_strength' => [
						'type'       => 'slider',
						'label'      => __( 'Pointer strength', 'fw' ),
						'value'      => 0.5,
						'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
					],
					'parallax' => [
						'type'       => 'slider',
						'label'      => __( 'Parallax', 'fw' ),
						'value'      => 0.3,
						'properties' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
					],
				],
			],
		],
	],

	/* =========================== PERFORMANCE =========================== */
	'tab_performance' => [
		'title'   => __( 'Performance', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'group_performance' => [
				'type'    => 'group',
				'options' => [
					'quality' => [
						'type'    => 'select',
						'label'   => __( 'Quality', 'fw' ),
						'desc'    => __( '“Auto” lowers detail and drops glass transmission on weak / mobile GPUs.', 'fw' ),
						'value'   => 'auto',
						'choices' => [
							'auto' => __( 'Auto', 'fw' ),
							'high' => __( 'High', 'fw' ),
							'low'  => __( 'Low', 'fw' ),
						],
					],
					'dpr_cap' => [
						'type'    => 'select',
						'label'   => __( 'Pixel-ratio cap', 'fw' ),
						'desc'    => __( 'Caps rendering resolution on high-DPI screens (lower = faster).', 'fw' ),
						'value'   => '2',
						'choices' => [
							'1'   => '1x',
							'1.5' => '1.5x',
							'2'   => '2x',
						],
					],
					'poster' => [
						'type'  => 'upload',
						'label' => __( 'Fallback image', 'fw' ),
						'desc'  => __( 'Shown when WebGL is unavailable or “reduce motion” is on. Recommended.', 'fw' ),
					],
				],
			],
		],
	],

	/* ============================= STYLING ============================= */
	'tab_styling' => [
		'title'   => __( 'Styling', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'group_spacings' => [
				'type'    => 'group',
				'options' => [
					'spacing' => [
						'type'  => 'spacing',
						'label' => __( 'Margin & Padding', 'fw' ),
						'help'  => function_exists( 'sc_styling_help_text' ) ? sc_styling_help_text( 'spacing' ) : '',
					],
				],
			],
		],
	],

	'tab_animation' => [
		'title'   => __( 'Animations', 'fw' ),
		'type'    => 'tab',
		'options' => function_exists( 'sc_get_animation_fields' ) ? sc_get_animation_fields() : [],
	],

	'tab_advanced' => [
		'title'   => __( 'Advanced', 'fw' ),
		'type'    => 'tab',
		'options' => [
			'advanced_settings' => [
				'type'    => 'group',
				'options' => function_exists( 'sc_get_advanced_tab' ) ? sc_get_advanced_tab() : [],
			],
		],
	],
];
