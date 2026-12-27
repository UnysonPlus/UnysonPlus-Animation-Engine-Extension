<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Scroll Reveal module: options declaration.
 *
 * The per-element "Scroll Reveal" multi-picker appended to every element's Animations tab (via the
 * shortcodes extension's `sc_animation_fields` filter). The clip-wipe directions (left / right /
 * up / down / iris / diagonal) share one option group; the canvas-backed "Pixelate In" style has
 * its own group (block coarseness / steps / speed) because a stepped pixel-resolve has no easing.
 */

add_filter( 'sc_animation_fields', function ( $fields ) {
	if ( ! is_array( $fields ) ) {
		return $fields;
	}

	// Shared reveal options for the clip-wipe directions (built once, mapped onto each direction).
	$opts = array(
		'duration' => array( 'type' => 'slider', 'label' => __( 'Duration (s)', 'fw' ), 'value' => 0.7, 'properties' => array( 'min' => 0.2, 'max' => 2, 'step' => 0.05 ) ),
		'delay'    => array( 'type' => 'number', 'label' => __( 'Delay (s)', 'fw' ), 'desc' => __( 'Wait before the wipe starts after the element enters view.', 'fw' ), 'value' => 0, 'min' => 0, 'step' => 0.1, 'numeric_type' => 'float' ),
		'easing'   => array(
			'type'    => 'select',
			'label'   => __( 'Easing', 'fw' ),
			'value'   => 'cubic-bezier(0.22, 1, 0.36, 1)',
			'choices' => array(
				'ease'                                => __( 'Ease', 'fw' ),
				'ease-out'                            => __( 'Ease Out', 'fw' ),
				'ease-in-out'                         => __( 'Ease In Out', 'fw' ),
				'linear'                              => __( 'Linear', 'fw' ),
				'cubic-bezier(0.22, 1, 0.36, 1)'      => __( 'Smooth out (default)', 'fw' ),
				'cubic-bezier(0.68, -0.55, 0.27, 1.55)' => __( 'Overshoot', 'fw' ),
			),
		),
		'replay'   => array(
			'type'         => 'switch',
			'label'        => __( 'Replay on scroll', 'fw' ),
			'desc'         => __( 'Re-run the wipe every time the element re-enters the viewport.', 'fw' ),
			'value'        => 'no',
			'left-choice'  => array( 'value' => 'no',  'label' => __( 'Off', 'fw' ) ),
			'right-choice' => array( 'value' => 'yes', 'label' => __( 'On', 'fw' ) ),
		),
	);

	$ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
	$base = $ext ? $ext->get_declared_URI( '/modules/scroll-reveal/static/img' ) : '';
	$tile = function ( $file, $label ) use ( $base ) {
		return array(
			'small' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 53 ),
			'large' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 132 ),
			'label' => $label,
		);
	};

	$dirs = array(
		'left'        => __( 'Wipe Left', 'fw' ),
		'right'       => __( 'Wipe Right', 'fw' ),
		'up'          => __( 'Wipe Up', 'fw' ),
		'down'        => __( 'Wipe Down', 'fw' ),
		'iris'        => __( 'Iris (circle)', 'fw' ),
		'diagonal'    => __( 'Diagonal', 'fw' ),
		'diag_tr'     => __( 'Diagonal (top-right)', 'fw' ),
		'diag_bl'     => __( 'Diagonal (bottom-left)', 'fw' ),
		'diag_br'     => __( 'Diagonal (bottom-right)', 'fw' ),
		'split_h'     => __( 'Split Horizontal', 'fw' ),
		'split_v'     => __( 'Split Vertical', 'fw' ),
		'box'         => __( 'Box Expand', 'fw' ),
		'rounded'     => __( 'Rounded Box', 'fw' ),
		'diamond'     => __( 'Diamond', 'fw' ),
		'ellipse'     => __( 'Ellipse', 'fw' ),
		'corner_iris' => __( 'Corner Iris', 'fw' ),
		'chevron'     => __( 'Chevron', 'fw' ),
		'triangle'    => __( 'Triangle', 'fw' ),
		'blinds'      => __( 'Blinds (strips)', 'fw' ),
		'bars'        => __( 'Bars (strips)', 'fw' ),
	);
	// How a reveal plays: once when it comes into view (the default, unchanged), or tied to the scroll
	// position so it opens as the visitor scrolls down and closes again as they scroll back (12f).
	$play = array(
		'type'    => 'select',
		'label'   => __( 'Play', 'fw' ),
		'desc'    => __( 'Follow the scroll: the reveal opens as the element moves up the screen (fully open when its top reaches about 40% from the top) and closes again when scrolling back. Duration, delay, easing and replay then do nothing.', 'fw' ),
		'value'   => 'view',
		'choices' => array(
			'view'   => __( 'Once, when it scrolls into view', 'fw' ),
			'scroll' => __( 'Follow the scroll', 'fw' ),
		),
	);
	$opts_play = array_merge( array( 'play' => $play ), $opts );

	$choices_tiles = array(  );
	$reveal        = array( 'none' => array() );
	foreach ( $dirs as $k => $lbl ) {
		$choices_tiles[ $k ] = $tile( $k, $lbl );
		// The strip reveals (blinds / bars) animate a gradient, which cannot be scrubbed smoothly.
		$o_k          = in_array( $k, array( 'blinds', 'bars' ), true ) ? $opts : $opts_play;
		$reveal[ $k ] = array( 'group_scroll_reveal_' . $k => array( 'type' => 'group', 'options' => $o_k ) );
	}

	// ---- Edge reveals (12f): Scan, Cloud cut, Soft edge. One mask runtime draws a moving edge of a
	// chosen texture (dissolving pixels, clouds, a feather) across the element, in any direction.
	$direction = function ( $default ) {
		return array(
			'type'    => 'select',
			'label'   => __( 'Direction', 'fw' ),
			'value'   => $default,
			'choices' => array(
				'down'  => __( 'Downward (from the top)', 'fw' ),
				'up'    => __( 'Upward (from the bottom)', 'fw' ),
				'right' => __( 'To the right (from the left)', 'fw' ),
				'left'  => __( 'To the left (from the right)', 'fw' ),
			),
		);
	};
	$timing = function ( $dur ) use ( $opts ) {
		$t                      = $opts;
		$t['duration']['value'] = $dur;
		$t['duration']['properties'] = array( 'min' => 0.3, 'max' => 3, 'step' => 0.05 );
		return $t;
	};

	$choices_tiles['scan'] = $tile( 'scan', __( 'Scan', 'fw' ) );
	$reveal['scan']        = array(
		'group_scroll_reveal_scan' => array(
			'type'    => 'group',
			'options' => array_merge(
				array( 'direction' => $direction( 'down' ), 'play' => $play ),
				$timing( 1.2 ),
				array(
					'band'  => array( 'type' => 'slider', 'label' => __( 'Dissolve band (px)', 'fw' ), 'desc' => __( 'How deep the strip of dissolving pixels behind the scan line is.', 'fw' ), 'value' => 90, 'properties' => array( 'min' => 20, 'max' => 300, 'step' => 5 ) ),
					'pixel' => array( 'type' => 'slider', 'label' => __( 'Pixel size (px)', 'fw' ), 'value' => 8, 'properties' => array( 'min' => 3, 'max' => 30, 'step' => 1 ) ),
					'line'  => array( 'type' => 'color-picker', 'label' => __( 'Scan line colour', 'fw' ), 'desc' => __( 'The glowing line at the front of the scan. Leave empty for no line.', 'fw' ), 'value' => '#7df9ff' ),
				)
			),
		),
	);

	$choices_tiles['cloud'] = $tile( 'cloud', __( 'Cloud Cut', 'fw' ) );
	$reveal['cloud']        = array(
		'group_scroll_reveal_cloud' => array(
			'type'    => 'group',
			'options' => array_merge(
				array( 'direction' => $direction( 'up' ), 'play' => $play ),
				$timing( 1.4 ),
				array(
					'edge' => array( 'type' => 'slider', 'label' => __( 'Cloud size (px)', 'fw' ), 'desc' => __( 'How tall the billowing cloud edge is.', 'fw' ), 'value' => 200, 'properties' => array( 'min' => 40, 'max' => 400, 'step' => 10 ) ),
				)
			),
		),
	);

	$choices_tiles['soft'] = $tile( 'soft', __( 'Soft Edge', 'fw' ) );
	$reveal['soft']        = array(
		'group_scroll_reveal_soft' => array(
			'type'    => 'group',
			'options' => array_merge(
				array( 'direction' => $direction( 'right' ), 'play' => $play ),
				$timing( 0.9 ),
				array(
					'edge' => array( 'type' => 'slider', 'label' => __( 'Feather (px)', 'fw' ), 'desc' => __( 'How wide the soft fade at the moving edge is.', 'fw' ), 'value' => 120, 'properties' => array( 'min' => 10, 'max' => 400, 'step' => 10 ) ),
				)
			),
		),
	);

	// ---- Pointer reveal (12f): the element shows only in a soft circle around the pointer.
	$choices_tiles['pointer'] = $tile( 'pointer', __( 'Pointer Reveal', 'fw' ) );
	$reveal['pointer']        = array(
		'group_scroll_reveal_pointer' => array(
			'type'    => 'group',
			'options' => array(
				'radius' => array( 'type' => 'slider', 'label' => __( 'Circle size (px)', 'fw' ), 'desc' => __( 'The radius of the circle that shows the element around the pointer.', 'fw' ), 'value' => 140, 'properties' => array( 'min' => 40, 'max' => 400, 'step' => 5 ) ),
				'soft'   => array( 'type' => 'slider', 'label' => __( 'Soft edge (%)', 'fw' ), 'desc' => __( '0 = a hard circle, 100 = it fades all the way from the centre.', 'fw' ), 'value' => 40, 'properties' => array( 'min' => 0, 'max' => 100, 'step' => 5 ) ),
				'follow' => array( 'type' => 'slider', 'label' => __( 'Follow speed', 'fw' ), 'desc' => __( 'How quickly the circle catches up with the pointer. 1 = at once.', 'fw' ), 'value' => 0.2, 'properties' => array( 'min' => 0.05, 'max' => 1, 'step' => 0.05 ) ),
				'leave'  => array(
					'type'    => 'select',
					'label'   => __( 'When the pointer leaves', 'fw' ),
					'value'   => 'close',
					'choices' => array(
						'close' => __( 'The circle closes', 'fw' ),
						'stay'  => __( 'The circle stays where it was', 'fw' ),
					),
				),
				'touch'  => array(
					'type'    => 'select',
					'label'   => __( 'On phones and tablets', 'fw' ),
					'desc'    => __( 'Touch screens have no pointer to hover with.', 'fw' ),
					'value'   => 'show',
					'choices' => array(
						'show'   => __( 'Show the element whole', 'fw' ),
						'finger' => __( 'The circle follows a finger', 'fw' ),
					),
				),
			),
		),
	);

	// Pixelate In — a Canvas 2D pixel-resolve (blocks → sharp) on scroll-into-view. Its own option
	// group: a stepped resolve has no easing/duration, so it exposes coarseness / steps / speed.
	$choices_tiles['pixelate'] = $tile( 'pixelate', __( 'Pixelate In', 'fw' ) );
	$reveal['pixelate']        = array(
		'group_scroll_reveal_pixelate' => array(
			'type'    => 'group',
			'options' => array(
				'coarseness' => array( 'type' => 'slider', 'label' => __( 'Block coarseness (px)', 'fw' ), 'desc' => __( 'Size of the initial pixel blocks — larger = chunkier start.', 'fw' ), 'value' => 100, 'properties' => array( 'min' => 20, 'max' => 200, 'step' => 5 ) ),
				'steps'      => array( 'type' => 'slider', 'label' => __( 'Steps', 'fw' ), 'desc' => __( 'How many resolution steps from blocks to sharp.', 'fw' ), 'value' => 5, 'properties' => array( 'min' => 3, 'max' => 8, 'step' => 1 ) ),
				'speed'      => array( 'type' => 'slider', 'label' => __( 'Step speed (ms)', 'fw' ), 'value' => 80, 'properties' => array( 'min' => 40, 'max' => 300, 'step' => 10 ) ),
				'replay'     => array(
					'type'         => 'switch',
					'label'        => __( 'Replay on scroll', 'fw' ),
					'desc'         => __( 'Re-run the pixel-resolve every time the element re-enters the viewport.', 'fw' ),
					'value'        => 'no',
					'left-choice'  => array( 'value' => 'no',  'label' => __( 'Off', 'fw' ) ),
					'right-choice' => array( 'value' => 'yes', 'label' => __( 'On', 'fw' ) ),
				),
			),
		),
	);

	// Dissolve In — a Canvas 2D random-block reveal (blocks fill in random order until whole). Like
	// Pixelate, it's a stepped image reveal, so it exposes block size / speed rather than easing.
	$choices_tiles['dissolve'] = $tile( 'dissolve', __( 'Dissolve In', 'fw' ) );
	$reveal['dissolve']        = array(
		'group_scroll_reveal_dissolve' => array(
			'type'    => 'group',
			'options' => array(
				'block'  => array( 'type' => 'slider', 'label' => __( 'Block size (px)', 'fw' ), 'desc' => __( 'Size of each dissolve block — smaller = finer grain.', 'fw' ), 'value' => 24, 'properties' => array( 'min' => 8, 'max' => 80, 'step' => 2 ) ),
				'speed'  => array( 'type' => 'slider', 'label' => __( 'Batch speed (ms)', 'fw' ), 'desc' => __( 'Delay between each batch of blocks revealed.', 'fw' ), 'value' => 40, 'properties' => array( 'min' => 10, 'max' => 120, 'step' => 5 ) ),
				'replay' => array(
					'type'         => 'switch',
					'label'        => __( 'Replay on scroll', 'fw' ),
					'desc'         => __( 'Re-run the dissolve every time the element re-enters the viewport.', 'fw' ),
					'value'        => 'no',
					'left-choice'  => array( 'value' => 'no',  'label' => __( 'Off', 'fw' ) ),
					'right-choice' => array( 'value' => 'yes', 'label' => __( 'On', 'fw' ) ),
				),
			),
		),
	);

	// Pixel Wipe (13j) — a wave of solid squares sweeps across the element, covering it, then the
	// squares shrink away and leave the content in place. Canvas 2D, drawn once per frame while running.
	$choices_tiles['pixel_wipe'] = $tile( 'pixel_wipe', __( 'Pixel Wipe', 'fw' ) );
	$reveal['pixel_wipe']        = array(
		'group_scroll_reveal_pixel_wipe' => array(
			'type'    => 'group',
			'options' => array(
				'size'      => array( 'type' => 'slider', 'label' => __( 'Square size (px)', 'fw' ), 'desc' => __( 'Size of each square in the wave.', 'fw' ), 'value' => 28, 'properties' => array( 'min' => 8, 'max' => 120, 'step' => 2 ) ),
				'colour'    => array( 'type' => 'rgba-color-picker', 'label' => __( 'Square colour', 'fw' ), 'desc' => __( 'Leave empty to use the element\'s text colour.', 'fw' ), 'value' => '' ),
				'direction' => array(
					'type'    => 'select',
					'label'   => __( 'Direction', 'fw' ),
					'value'   => 'left',
					'choices' => array(
						'left'  => __( 'Left to right', 'fw' ),
						'right' => __( 'Right to left', 'fw' ),
						'up'    => __( 'Bottom to top', 'fw' ),
						'down'  => __( 'Top to bottom', 'fw' ),
					),
				),
				'ragged'    => array( 'type' => 'slider', 'label' => __( 'Ragged edge (%)', 'fw' ), 'desc' => __( '0 = a straight front; higher = a looser, scattered front.', 'fw' ), 'value' => 50, 'properties' => array( 'min' => 0, 'max' => 100, 'step' => 5 ) ),
				'duration'  => array( 'type' => 'slider', 'label' => __( 'Duration (s)', 'fw' ), 'desc' => __( 'Time for the whole wipe, in and out.', 'fw' ), 'value' => 1.2, 'properties' => array( 'min' => 0.3, 'max' => 4, 'step' => 0.1 ) ),
				'replay'    => array(
					'type'         => 'switch',
					'label'        => __( 'Replay on scroll', 'fw' ),
					'desc'         => __( 'Run the wipe again every time the element comes back into view.', 'fw' ),
					'value'        => 'no',
					'left-choice'  => array( 'value' => 'no',  'label' => __( 'Off', 'fw' ) ),
					'right-choice' => array( 'value' => 'yes', 'label' => __( 'On', 'fw' ) ),
				),
			),
		),
	);

	// Alphabetize picker tiles by label (None/Off first, Custom last) for easier scanning.
	uksort( $choices_tiles, function ( $a, $b ) use ( $choices_tiles ) {
		$rank = function ( $k ) { if ( $k === 'none' || $k === 'off' ) { return 0; } return 1; };
		$ra = $rank( $a ); $rb = $rank( $b );
		if ( $ra !== $rb ) { return $ra - $rb; }
		$la = isset( $choices_tiles[ $a ]['label'] ) ? $choices_tiles[ $a ]['label'] : $a;
		$lb = isset( $choices_tiles[ $b ]['label'] ) ? $choices_tiles[ $b ]['label'] : $b;
		return strcasecmp( (string) $la, (string) $lb );
	} );

	$fields['scroll_reveal'] = array(
		'type'         => 'multi-picker',
		'popover'      => true,
		'label'        => __( 'Scroll Reveal', 'fw' ),
		'desc'         => __( 'Un-mask this element: a clip-path wipe, a moving edge (scan, clouds, feather) or a pixel resolve as it scrolls into view or along with the scroll, or a circle that shows it around the pointer.', 'fw' ),
		'help'         => __( 'Scroll Reveal (Animation Engine) is one reveal system: clip-path wipes (directions, irises, diagonals, strips), edge reveals (Scan: a band of dissolving pixels behind a glowing line; Cloud Cut: a billowing cloud edge; Soft Edge: a feathered wipe), Pixelate In and Dissolve In for images, and Pointer Reveal (only a circle around the pointer shows the element). Most can play once when the element scrolls into view or follow the scroll position. Honours "reduce motion" (shows at once) and loads only on pages that use it.', 'fw' ) . ( function_exists( 'upw_perf_note' ) ? ' ' . upw_perf_note() : '' ),
		'show_borders' => false,
		'value'        => array( 'mode' => 'none' ),
		'placeholder'  => __( 'None', 'fw' ),
		'anim_meta'    => array( 'category' => __( 'Scroll', 'fw' ) ),
		'picker'       => array(
			'mode' => array(
				'type'    => 'image-picker',
				'label'   => false,
				'desc'    => __( 'Hover a tile to preview it larger.', 'fw' ),
				'value'   => 'none',
				'search'  => __( 'Search reveals…', 'fw' ),
				'choices' => $choices_tiles,
			),
		),
		'choices' => $reveal,
	);

	return $fields;
} );
