<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Scroll Color Shift module (Section-level).
 *
 * Give each Section a target background (and optional text) colour; as the visitor scrolls, the
 * PAGE background smoothly morphs from one section's colour to the next — the agency-site
 * "scroll colour shift". Injected into the Section's and the Flexbox's Animations tab, like Scroll
 * Loop / Sticky Stack. One passive, rAF-throttled scroll check picks the section crossing the viewport
 * middle and transitions `body` colours. No library. Loads only on pages that use it.
 *
 * Saved value shape (multi-picker, picker id `mode`):
 *   [ 'mode' => 'off'|'shift'|'chapters',
 *     'shift'    => [ bg_color, text_color, accent, duration ],
 *     'chapters' => [ scope page|section, chapters => [ [ name, bg_color, text_color, accent ], … ], duration ] ]
 *
 * Chapters (roadmap 12g, scroll-driven theme): the colour follows the active chapter INSIDE the
 * section: the Carousel's active slide, the active tab, the Scrollytelling step / Stage scene, the
 * Horizontal Scroll panel nearest the middle, or (none of those) an even split of the scroll through
 * the section. The accent sets --color-primary, so buttons and links re-tint with it.
 *
 * Best on full-bleed, transparent sections (so the morphing page colour shows through).
 */

if ( ! function_exists( 'upw_cs_resolve_color' ) ) :
	function upw_cs_resolve_color( $val ) {
		if ( is_array( $val ) ) {
			if ( ! empty( $val['predefined'] ) ) {
				$slug = preg_replace( '/^(bg|text)-/', '', (string) $val['predefined'] );
				return 'var(--color-' . preg_replace( '/[^a-z0-9\-]/', '', strtolower( $slug ) ) . ')';
			}
			return isset( $val['custom'] ) ? (string) $val['custom'] : '';
		}
		return (string) $val;
	}
endif;

if ( ! function_exists( 'upw_color_shift_enabled' ) ) :
	/** Global master switch — the single choke point (defaults to enabled, like every other module). */
	function upw_color_shift_enabled() {
		if ( ! function_exists( 'fw_get_db_settings_option' ) ) {
			return true;
		}
		$v = fw_get_db_settings_option( 'animation_color_shift', array() );
		$e = ( is_array( $v ) && isset( $v['enable'] ) ) ? $v['enable'] : 'yes';
		return $e !== 'no' && $e !== false;
	}
endif;

if ( ! function_exists( 'upw_color_shift_flag' ) ) :
	/** Tracks (and optionally sets) whether the Scroll Color Shift feature was used on the current request. */
	function upw_color_shift_flag( $set = false ) {
		static $used = false;
		if ( $set ) {
			$used = true;
		}
		return $used;
	}
endif;

/** The Scroll Color Shift control (a compact popover multi-picker). */
if ( ! function_exists( 'upw_get_color_shift_fields' ) ) :
	function upw_get_color_shift_fields() {
		$bg = function_exists( 'sc_color_field_compact' )
			? sc_color_field_compact( array( 'label' => __( 'Page colour', 'fw' ), 'kind' => 'bg', 'desc' => __( 'The background the page morphs to while this section is in view.', 'fw' ) ) )
			: array( 'type' => 'color-picker', 'label' => __( 'Page colour', 'fw' ), 'value' => '#0b1220' );
		$tx = function_exists( 'sc_color_field_compact' )
			? sc_color_field_compact( array( 'label' => __( 'Text colour (optional)', 'fw' ), 'kind' => 'text', 'desc' => __( 'Optional — also shift the body text colour to stay readable.', 'fw' ) ) )
			: array( 'type' => 'color-picker', 'label' => __( 'Text colour (optional)', 'fw' ), 'value' => '' );

		$ac = function_exists( 'sc_color_field_compact' )
			? sc_color_field_compact( array( 'label' => __( 'Accent colour (optional)', 'fw' ), 'kind' => 'bg', 'desc' => __( 'Optional — also change the site\'s primary colour (buttons, links, highlights) to match.', 'fw' ) ) )
			: array( 'type' => 'color-picker', 'label' => __( 'Accent colour (optional)', 'fw' ), 'value' => '' );
		$cbg = function_exists( 'sc_color_field_compact' )
			? sc_color_field_compact( array( 'label' => __( 'Background', 'fw' ), 'kind' => 'bg', 'desc' => __( 'The background while this chapter is showing.', 'fw' ) ) )
			: array( 'type' => 'color-picker', 'label' => __( 'Background', 'fw' ), 'value' => '#0b1220' );

		$ext  = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
		$base = $ext ? $ext->get_declared_URI( '/modules/scroll-color-shift/static/img' ) : '';
		$tile = function ( $file, $label ) use ( $base ) {
			return array(
				'small' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 53 ),
				'large' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 132 ),
				'label' => $label,
			);
		};

		return array(
			'scroll_color_shift' => array(
				'type'         => 'multi-picker',
				'label'        => __( 'Scroll Color Shift', 'fw' ),
				'desc'         => __( 'Morph the page background to this section\'s colour as it scrolls into view, or (Chapters) let the colour follow the active slide, tab or story step inside it.', 'fw' ),
				'help'         => __( 'Scroll Color Shift (Animation Engine): as each marked Section or Flexbox crosses the middle of the screen, the page background (and optionally text) transitions to its colour. Works best on full-bleed, transparent sections so the page colour shows through. Chapters gives the section a list of colour sets and switches between them as its slides, tabs, story steps or horizontal panels change (or, with none of those, as you scroll through it), on the page or on the section alone; an accent colour also re-tints buttons and links. Pure CSS transition + one passive scroll check; honours "reduce motion" and loads only on pages that use it.', 'fw' ) . ( function_exists( 'upw_perf_note' ) ? ' ' . upw_perf_note() : '' ),
				'popover'      => true,
				'show_borders' => false,
				'value'        => array( 'mode' => 'off' ),
				'placeholder'  => __( 'Off', 'fw' ),
				'anim_meta'    => array( 'category' => __( 'Scroll', 'fw' ) ),
				'picker'       => array(
					'mode' => array(
						'type'    => 'image-picker',
						'label'   => false,
						'desc'    => __( 'Hover a tile to preview it larger.', 'fw' ),
						'value'   => 'off',
						'show_label' => true,
						'choices' => array(
							'shift'    => $tile( 'shift', __( 'Color Shift', 'fw' ) ),
							'chapters' => $tile( 'chapters', __( 'Chapters', 'fw' ) ),
						),
					),
				),
				'choices' => array(
					'shift' => array(
						'group_color_shift' => array(
							'type'    => 'group',
							'options' => array(
								'bg_color'   => $bg,
								'text_color' => $tx,
								'accent'     => $ac,
								'duration'   => array( 'type' => 'slider', 'label' => __( 'Transition (s)', 'fw' ), 'value' => 0.6, 'properties' => array( 'min' => 0.2, 'max' => 2, 'step' => 0.1 ) ),
							),
						),
					),
					'chapters' => array(
						'group_color_chapters' => array(
							'type'    => 'group',
							'options' => array(
								'scope'    => array(
									'type'    => 'select',
									'label'   => __( 'Recolour', 'fw' ),
									'desc'    => __( 'The whole page while this section is in view, or only this section.', 'fw' ),
									'value'   => 'page',
									'choices' => array(
										'page'    => __( 'The page', 'fw' ),
										'section' => __( 'This section only', 'fw' ),
									),
								),
								'chapters' => array(
									'type'          => 'addable-popup',
									'label'         => __( 'Chapter colours', 'fw' ),
									'popup-title'   => __( 'Add / Edit Chapter Colours', 'fw' ),
									'size'          => 'small',
									'desc'          => __( 'One set of colours per chapter, in order. The chapter is the active slide when the section holds a Carousel, the active tab for Tabs, the active step or scene for Scrollytelling, the panel in the middle for Horizontal Scroll; otherwise the section is split evenly by how far you have scrolled through it. With fewer colour sets than chapters, they repeat.', 'fw' ),
									'template'      => '{{- name || "Chapter" }}',
									'value'         => array(
										array( 'name' => __( 'Dark', 'fw' ), 'bg_color' => array( 'predefined' => '', 'custom' => '#0d181a' ), 'text_color' => array( 'predefined' => '', 'custom' => '#ffffff' ), 'accent' => array( 'predefined' => '', 'custom' => '#2ad38b' ) ),
										array( 'name' => __( 'Light', 'fw' ), 'bg_color' => array( 'predefined' => '', 'custom' => '#e9fff6' ), 'text_color' => array( 'predefined' => '', 'custom' => '#1c1e22' ), 'accent' => array( 'predefined' => '', 'custom' => '#00b295' ) ),
									),
									'popup-options' => array(
										'name'       => array( 'type' => 'text', 'label' => __( 'Name', 'fw' ), 'desc' => __( 'Only for you, to tell the sets apart.', 'fw' ) ),
										'bg_color'   => $cbg,
										'text_color' => $tx,
										'accent'     => $ac,
									),
								),
								'duration' => array( 'type' => 'slider', 'label' => __( 'Transition (s)', 'fw' ), 'value' => 0.6, 'properties' => array( 'min' => 0.2, 'max' => 2, 'step' => 0.1 ) ),
							),
						),
					),
				),
			),
		);
	}
endif;

/* Inject into the SECTION's Animations tab only (inside the animation-stack organizer). */
add_filter( 'fw_shortcode_get_options', function ( $options, $tag = '' ) {
	if ( ! in_array( $tag, upw_anim_layout_tags(), true ) || ! is_array( $options ) || ! function_exists( 'upw_get_color_shift_fields' ) ) {
		return $options;
	}
	if ( ! isset( $options['tab_animation']['options'] ) || ! is_array( $options['tab_animation']['options'] ) ) {
		return $options;
	}
	$tab =& $options['tab_animation']['options'];
	if ( isset( $tab['animation_stack']['options'] ) && is_array( $tab['animation_stack']['options'] ) ) {
		$tab['animation_stack']['options'] = array_merge( $tab['animation_stack']['options'], upw_get_color_shift_fields() );
	} else {
		$tab = array_merge( $tab, upw_get_color_shift_fields() );
	}
	unset( $tab );
	return $options;
}, 10, 2 );

/* Stamp the color-shift data attributes onto the section wrapper. */
add_filter( 'sc_build_wrapper_attr', function ( $attr, $atts ) {
	if ( ! upw_color_shift_enabled() ) {
		return $attr;
	}
	$c    = ( isset( $atts['scroll_color_shift'] ) && is_array( $atts['scroll_color_shift'] ) ) ? $atts['scroll_color_shift'] : array();
	$mode = isset( $c['mode'] ) ? (string) $c['mode'] : 'off';
	if ( $mode !== 'shift' && $mode !== 'chapters' ) {
		return $attr;
	}
	$o   = ( isset( $c[ $mode ] ) && is_array( $c[ $mode ] ) ) ? $c[ $mode ] : array();
	$dur = isset( $o['duration'] ) ? (float) $o['duration'] : 0.6;
	$cls = isset( $attr['class'] ) ? trim( (string) $attr['class'] ) : '';

	if ( $mode === 'chapters' ) {
		$sets = array();
		foreach ( ( isset( $o['chapters'] ) && is_array( $o['chapters'] ) ) ? $o['chapters'] : array() as $ch ) {
			if ( ! is_array( $ch ) ) {
				continue;
			}
			$cbg = upw_cs_resolve_color( isset( $ch['bg_color'] ) ? $ch['bg_color'] : '' );
			$ctx = upw_cs_resolve_color( isset( $ch['text_color'] ) ? $ch['text_color'] : '' );
			$cac = upw_cs_resolve_color( isset( $ch['accent'] ) ? $ch['accent'] : '' );
			if ( $cbg === '' && $ctx === '' && $cac === '' ) {
				continue;
			}
			$sets[] = array( $cbg, $ctx, $cac );
		}
		if ( ! $sets ) {
			return $attr;
		}
		$attr['class']            = esc_attr( trim( $cls . ' sc-colorshift sc-colorshift--chapters' ) );
		$attr['data-cs-chapters'] = wp_json_encode( $sets ); // the wrapper builder escapes attribute values itself
		$attr['data-cs-scope']    = ( isset( $o['scope'] ) && $o['scope'] === 'section' ) ? 'section' : 'page';
	} else {
		$bg = upw_cs_resolve_color( isset( $o['bg_color'] ) ? $o['bg_color'] : '' );
		if ( $bg === '' ) {
			return $attr; // a target colour is required for the effect to mean anything
		}
		$tx = upw_cs_resolve_color( isset( $o['text_color'] ) ? $o['text_color'] : '' );
		$ac = upw_cs_resolve_color( isset( $o['accent'] ) ? $o['accent'] : '' );
		$attr['class']      = esc_attr( trim( $cls . ' sc-colorshift' ) );
		$attr['data-cs-bg'] = esc_attr( $bg );
		if ( $tx !== '' ) {
			$attr['data-cs-text'] = esc_attr( $tx );
		}
		if ( $ac !== '' ) {
			$attr['data-cs-accent'] = esc_attr( $ac );
		}
	}
	$attr['data-cs-dur'] = esc_attr( rtrim( rtrim( number_format( max( 0.1, $dur ), 2, '.', '' ), '0' ), '.' ) );

	upw_color_shift_flag( true );
	return $attr;
}, 23, 2 );

/* Force a wrapper when a section's ONLY non-default setting is the color shift. */
add_filter( 'sc_needs_wrapper', function ( $needs, $atts ) {
	if ( $needs ) {
		return $needs;
	}
	$c = ( isset( $atts['scroll_color_shift'] ) && is_array( $atts['scroll_color_shift'] ) ) ? $atts['scroll_color_shift'] : array();
	return isset( $c['mode'] ) && in_array( (string) $c['mode'], array( 'shift', 'chapters' ), true );
}, 10, 2 );

/* Enqueue the tiny runtime + CSS only on pages that used a color shift. */
add_action( 'wp_footer', function () {
	if ( ! upw_color_shift_flag() ) {
		return;
	}
	$ext = function_exists( 'fw_ext' ) ? fw_ext( 'animation-engine' ) : null;
	if ( ! $ext ) {
		return;
	}
	$base = $ext->get_declared_URI( '/modules/scroll-color-shift' );
	$ver  = $ext->manifest->get_version();
	$dir  = __DIR__;
	$jsv  = file_exists( "$dir/static/js/scroll-color-shift.js" )  ? $ver . '.' . filemtime( "$dir/static/js/scroll-color-shift.js" )  : $ver;
	$cssv = file_exists( "$dir/static/css/scroll-color-shift.css" ) ? $ver . '.' . filemtime( "$dir/static/css/scroll-color-shift.css" ) : $ver;

	wp_enqueue_style( 'upw-color-shift', $base . '/static/css/scroll-color-shift.css', array(), $cssv );
	// Depend on the shared frame scheduler (window.upwAnimRaf + window.upwReduceMotion): the runtime
	// rides the one ordered tick and honours reduce-motion through the shared helper.
	$raf_dep = function_exists( 'upw_anim_raf_handle' ) ? array( upw_anim_raf_handle() ) : array();
	wp_enqueue_script( 'upw-color-shift', $base . '/static/js/scroll-color-shift.js', $raf_dep, $jsv, true );

	$cfg = array(
		'reducedMotion' => ( ! function_exists( 'upw_anim_engine_setting' ) || upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) !== 'no' ),
	);
	wp_add_inline_script( 'upw-color-shift', 'window.upwColorShiftCfg=' . wp_json_encode( $cfg ) . ';', 'before' );
}, 5 );
