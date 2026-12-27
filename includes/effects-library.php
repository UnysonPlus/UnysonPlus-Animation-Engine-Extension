<?php if ( ! defined( 'FW' ) ) { die( 'Forbidden' ); }
/**
 * Effects Library (roadmap 12j): a short, curated list of ready-made effects, opened from the page builder's
 * toolbar. Each entry has a moving preview, a demo page, its docs page, and the section it adds. An effect joins
 * only if it works on a phone, has a reduced-motion version and stays within the performance budget; the three
 * checks are stated on its card.
 *
 * Themes and extensions can add or remove entries with the `upw_effects_library` filter.
 */

if ( ! function_exists( 'upw_effects_library' ) ) {
	/** The curated list. Each `items` value is one builder section, added as it is. */
	function upw_effects_library() {
		$demo = 'https://demos.unysonplus.com/animation-engine/';
		$docs = 'https://docs.unysonplus.com/animation-engine/';

		$el = function ( $shortcode, $atts ) {
			return array( 'type' => 'simple', 'shortcode' => $shortcode, 'atts' => $atts );
		};
		$section = function ( $elements, $atts = array() ) {
			return array(
				'type'   => 'section',
				'atts'   => (object) $atts,
				'_items' => array( array( 'type' => 'column', 'width' => '1_1', 'atts' => (object) array(), '_items' => $elements ) ),
			);
		};
		$col = function ( $hex ) { return array( 'predefined' => '', 'custom' => $hex ); };
		$heading = function ( $title, $sub = '' ) use ( $el ) {
			return $el( 'special_heading', array( 'title' => $title, 'subtitle' => $sub, 'heading' => 'h2', 'alignment' => 'center' ) );
		};

		$gap = function () use ( $el ) {
			return $el( 'text_block', array( 'text' => '<p style="text-align:center;margin:0;padding:22vh 0">' . esc_html__( 'Say what happens at this step.', 'fw' ) . '</p>' ) );
		};

		$list = array(
			array(
				'id'    => 'light-path',
				'title' => __( 'Light Path', 'fw' ),
				'desc'  => __( 'A stream of light flows down the section as visitors scroll and leads them from step to step.', 'fw' ),
				'cat'   => 'scroll',
				'demo'  => $demo . 'particle-effects/#ptcl-path',
				'docs'  => $docs . 'particle-effects#light-path-a-stream-of-light-down-the-page',
				'phone' => __( 'Fewer particles, same path', 'fw' ),
				'reduced' => __( 'The whole path shown lit, no movement', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array(
					$el( 'particle_effects', array(
						'effect'     => array( 'style' => 'path', 'path' => array( 'shape' => 'wave', 'turns' => 3, 'swing' => 30, 'trail' => 'grow', 'width' => 20, 'ahead' => 'yes' ) ),
						'amount'     => 130,
						'placement'  => array( 'mode' => 'section' ),
						'pointer'    => array( 'mode' => 'none' ),
						'scroll'     => 'none',
						'color_a'    => $col( '#fff1c9' ), 'color_b' => $col( '#ff9d3c' ), 'color_c' => $col( '#ff4d2e' ),
						'background' => array( 'mode' => 'color', 'color' => array( 'color' => $col( '#140a08' ) ) ),
					) ),
					$heading( __( 'Step one', 'fw' ), __( 'Replace these headings with your own steps.', 'fw' ) ),
					$gap(),
					$heading( __( 'Step two', 'fw' ) ),
					$gap(),
					$heading( __( 'Step three', 'fw' ) ),
				) ),
			),
			array(
				'id'    => 'particle-vortex',
				'title' => __( 'Particle Vortex', 'fw' ),
				'desc'  => __( 'A spiral galaxy of particles that turns faster as the page scrolls.', 'fw' ),
				'cat'   => 'particles',
				'demo'  => $demo . 'particle-effects/#ptcl-vortex',
				'docs'  => $docs . 'particle-effects',
				'phone' => __( 'Fewer particles', 'fw' ),
				'reduced' => __( 'A still frame of the galaxy', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'particle_effects', array(
					'effect'    => array( 'style' => 'vortex', 'vortex' => array( 'arms' => 3, 'inflow' => 0.5, 'tilt' => 58 ) ),
					'scroll'    => 'spin',
					'placement' => array( 'mode' => 'inline', 'inline' => array( 'height' => 600, 'rounded' => 14 ) ),
				) ) ) ),
			),
			array(
				'id'    => 'light-filaments',
				'title' => __( 'Light Filaments', 'fw' ),
				'desc'  => __( 'Glowing strands that drift and bend away from the pointer.', 'fw' ),
				'cat'   => 'particles',
				'demo'  => $demo . 'particle-effects/#ptcl-filaments',
				'docs'  => $docs . 'particle-effects',
				'phone' => __( 'Fewer strands; follows a finger', 'fw' ),
				'reduced' => __( 'A still frame of the strands', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'particle_effects', array(
					'effect'     => array( 'style' => 'filaments', 'filaments' => array( 'strands' => 70, 'spread' => 0.7 ) ),
					'color_a'    => $col( '#f6e9ff' ), 'color_b' => $col( '#a66bff' ), 'color_c' => $col( '#4b6bff' ),
					'background' => array( 'mode' => 'color', 'color' => array( 'color' => $col( '#0c0818' ) ) ),
					'placement'  => array( 'mode' => 'inline', 'inline' => array( 'height' => 520, 'rounded' => 14 ) ),
				) ) ) ),
			),
			array(
				'id'    => 'particle-words',
				'title' => __( 'Particle Words', 'fw' ),
				'desc'  => __( 'Your words drawn in particles, which scatter on scroll and come back together.', 'fw' ),
				'cat'   => 'text',
				'demo'  => $demo . 'particle-effects/#ptcl-words',
				'docs'  => $docs . 'particle-effects',
				'phone' => __( 'The words resize to fit', 'fw' ),
				'reduced' => __( 'The words shown whole and still', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'particle_effects', array(
					'effect'    => array( 'style' => 'words', 'words' => array( 'text' => "Make it\nmove", 'weight' => '800' ) ),
					'scroll'    => 'scatter',
					'placement' => array( 'mode' => 'inline', 'inline' => array( 'height' => 560, 'rounded' => 14 ) ),
				) ) ) ),
			),
			array(
				'id'    => 'black-hole',
				'title' => __( 'Black Hole', 'fw' ),
				'desc'  => __( 'A glowing disc bending light around a black hole, as a section background.', 'fw' ),
				'cat'   => 'backgrounds',
				'demo'  => $demo . 'shader-effects/#fx-black-hole',
				'docs'  => $docs . 'webgl-object',
				'phone' => __( 'Lower resolution, pauses off screen', 'fw' ),
				'reduced' => __( 'One still frame', 'fw' ),
				'weight'  => 'medium',
				'items' => $section( array(
					$el( 'webgl_object', array(
						'style_preset' => array( 'preset' => 'black_hole', 'black_hole' => array( 'hole_size' => 0.11, 'disc_glow' => 0.75 ) ),
						'background'   => 'solid', 'bg_color' => $col( '#05070d' ), 'dpr_cap' => '1.5',
						'placement'    => array( 'mode' => 'background' ),
						'color_a'      => $col( '#ffd29a' ), 'color_b' => $col( '#ff5a1f' ),
					) ),
					$el( 'text_block', array( 'text' => '<p style="margin:0;padding:18vh 0 0"></p>' ) ),
					$heading( __( 'Your headline here', 'fw' ), __( 'A line or two about it.', 'fw' ) ),
					$el( 'text_block', array( 'text' => '<p style="margin:0;padding:0 0 18vh"></p>' ) ),
				) ),
			),
			array(
				'id'    => 'clouds',
				'title' => __( 'Drifting Clouds', 'fw' ),
				'desc'  => __( 'Soft clouds rolling slowly past, drawn live on the page.', 'fw' ),
				'cat'   => 'backgrounds',
				'demo'  => $demo . 'shader-effects/#fx-clouds',
				'docs'  => $docs . 'webgl-object',
				'phone' => __( 'Lower resolution, pauses off screen', 'fw' ),
				'reduced' => __( 'One still frame', 'fw' ),
				'weight'  => 'medium',
				'items' => $section( array( $el( 'webgl_object', array(
					'style_preset' => array( 'preset' => 'clouds' ),
					'background'   => 'solid', 'bg_color' => $col( '#0b0f1a' ), 'dpr_cap' => '1.5',
					'placement'    => array( 'mode' => 'inline', 'inline' => array( 'height' => '520' ) ),
					'color_a'      => $col( '#4a8fe0' ), 'color_b' => $col( '#6f7f9a' ),
				) ) ) ),
			),
			array(
				'id'    => 'exploded-view',
				'title' => __( 'Exploded View', 'fw' ),
				'desc'  => __( 'A product comes apart into labelled layers when pointed at.', 'fw' ),
				'cat'   => 'interactive',
				'demo'  => 'https://demos.unysonplus.com/animation-engine/interactive-reveal/#an-ir-hover',
				'docs'  => $docs . 'interactive-reveal',
				'phone' => __( 'Opens with a tap', 'fw' ),
				'reduced' => __( 'Shown already apart, no movement', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'interactive_reveal', array(
					'layer_source' => 'pack', 'pack' => 'demo-gadget',
					'hotspots'     => array(
						array( 'label' => __( 'Voice coil', 'fw' ), 'x' => 66, 'y' => 32, 'reveal_at' => 40, 'connector' => true ),
						array( 'label' => __( 'Logic board', 'fw' ), 'x' => 50, 'y' => 20, 'reveal_at' => 55, 'connector' => true ),
						array( 'label' => __( 'Grille', 'fw' ), 'x' => 34, 'y' => 74, 'reveal_at' => 70, 'connector' => true ),
					),
					'trigger' => 'hover', 'placement' => 'inline', 'pointer' => 'interactive',
					'aspect'  => '1/1', 'height' => 520, 'max_width' => 520, 'align' => 'center', 'bg' => $col( '#0b0f1a' ),
				) ) ) ),
			),
			array(
				'id'    => 'flip-cards',
				'title' => __( '3D Flip Cards', 'fw' ),
				'desc'  => __( 'Cards that turn over on hover to show more on their back.', 'fw' ),
				'cat'   => 'interactive',
				'demo'  => $demo . 'flip-card/',
				'docs'  => $docs . 'flip-card',
				'phone' => __( 'Turns over with a tap', 'fw' ),
				'reduced' => __( 'A quick fade instead of the turn', 'fw' ),
				'weight'  => 'light',
				'items' => call_user_func( function () use ( $el ) {
					$cols = array();
					foreach ( array( __( 'Plan', 'fw' ), __( 'Build', 'fw' ), __( 'Launch', 'fw' ) ) as $t ) {
						$cols[] = array( 'type' => 'column', 'width' => '1_3', 'atts' => (object) array(), '_items' => array(
							$el( 'image_box', array(
								'title' => $t, 'title_tag' => 'h4', 'text' => '<p>' . __( 'Hover me', 'fw' ) . '</p>',
								'design' => 'card', 'content_align' => 'center',
								'flip_card' => array( 'mode' => 'flip', 'flip' => array(
									'trigger' => 'hover', 'direction' => 'h', 'min_height' => 300, 'back_align' => 'center',
									'back_heading' => $t, 'back_text' => __( 'Write what is on the back of the card.', 'fw' ),
								) ),
							) ),
						) );
					}
					return array( 'type' => 'section', 'atts' => (object) array(), '_items' => $cols );
				} ),
			),
			array(
				'id'    => 'image-trail',
				'title' => __( 'Image Trail', 'fw' ),
				'desc'  => __( 'Moving the mouse drops a trail of your photos behind it.', 'fw' ),
				'cat'   => 'pictures',
				'demo'  => $demo . 'image-trail/',
				'docs'  => $docs . 'image-trail',
				'phone' => __( 'Follows a finger, or plays by itself', 'fw' ),
				'reduced' => __( 'A few still pictures around the words', 'fw' ),
				'weight'  => 'light',
				'needs'   => 'images',
				'items' => $section( array( $el( 'image_trail', array( 'images' => array(), 'style' => 'pop', 'shape' => 'portrait', 'img_size' => 190, 'text' => "Move\naround" ) ) ) ),
			),
			array(
				'id'    => 'shade-picker',
				'title' => __( 'Shade Picker', 'fw' ),
				'desc'  => __( 'One product photo in every colour it comes in: pick a shade and it spreads across the picture.', 'fw' ),
				'cat'   => 'interactive',
				'demo'  => $demo . 'shade-picker/',
				'docs'  => $docs . 'shade-picker',
				'phone' => __( 'Photo on top, words and colours under it', 'fw' ),
				'reduced' => __( 'Colours change at once, without spreading', 'fw' ),
				'weight'  => 'medium',
				'needs'   => 'images',
				'items' => $section( array( $el( 'shade_picker', array( 'layout' => 'beside', 'shades' => array(
					array( 'name' => __( 'Teal', 'fw' ), 'color' => array( 'predefined' => '', 'custom' => '#1f7a78' ) ),
					array( 'name' => __( 'Mustard', 'fw' ), 'color' => array( 'predefined' => '', 'custom' => '#d69a1e' ) ),
					array( 'name' => __( 'Navy', 'fw' ), 'color' => array( 'predefined' => '', 'custom' => '#1c2b4a' ) ),
				) ) ) ) ),
			),
			array(
				'id'    => 'hover-image-list',
				'title' => __( 'Hover Image List', 'fw' ),
				'desc'  => __( 'Pointing at a name in a list slides in its picture.', 'fw' ),
				'cat'   => 'pictures',
				'demo'  => $demo . 'hover-image-list/',
				'docs'  => $docs . 'hover-image-list',
				'phone' => __( 'Each picture shown beside its name', 'fw' ),
				'reduced' => __( 'Pictures appear without sliding', 'fw' ),
				'weight'  => 'light',
				'needs'   => 'images',
				'items' => $section( array( $el( 'hover_image_list', array(
					'source' => array( 'from' => 'items', 'items' => array( 'items' => array(
						array( 'name' => __( 'First project', 'fw' ), 'detail' => __( 'Add a picture', 'fw' ), 'image' => array(), 'link' => '', 'new_tab' => 'no' ),
						array( 'name' => __( 'Second project', 'fw' ), 'detail' => __( 'Add a picture', 'fw' ), 'image' => array(), 'link' => '', 'new_tab' => 'no' ),
						array( 'name' => __( 'Third project', 'fw' ), 'detail' => __( 'Add a picture', 'fw' ), 'image' => array(), 'link' => '', 'new_tab' => 'no' ),
					) ) ),
					'change' => 'slide', 'name_size' => 56,
				) ) ) ),
			),
			array(
				'id'    => 'painted-highlight',
				'title' => __( 'Painted Highlight', 'fw' ),
				'desc'  => __( 'A real marker stroke paints itself behind your key words as they come into view.', 'fw' ),
				'cat'   => 'text',
				'demo'  => $demo . 'painted/',
				'docs'  => $docs . 'painted',
				'phone' => __( 'The same stroke, sized to the words', 'fw' ),
				'reduced' => __( 'The stroke shown already painted', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'special_heading', array(
					'title' => __( 'Your key phrase', 'fw' ), 'heading' => 'h2', 'alignment' => 'center',
					'painted' => array( 'mode' => 'highlight', 'highlight' => array( 'duration' => 1.6 ) ),
				) ) ) ),
			),
			array(
				'id'    => 'watercolour-wash',
				'title' => __( 'Watercolour Wash', 'fw' ),
				'desc'  => __( 'A soft watercolour wash spreads behind a whole block of text.', 'fw' ),
				'cat'   => 'text',
				'demo'  => $demo . 'painted/',
				'docs'  => $docs . 'painted',
				'phone' => __( 'The wash fits the smaller block', 'fw' ),
				'reduced' => __( 'The wash shown already painted', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'special_heading', array(
					'title' => __( 'A heading on a wash', 'fw' ), 'subtitle' => __( 'A line or two that sits on the paint with it.', 'fw' ), 'heading' => 'h2', 'alignment' => 'center',
					'painted' => array( 'mode' => 'wash', 'wash' => array( 'duration' => 2, 'fit' => 'element', 'spread' => 28, 'bleed' => 0.35, 'outline' => 'yes', 'color' => $col( '#ffd6a5' ) ) ),
				) ) ) ),
			),
			array(
				'id'    => 'letter-push',
				'title' => __( 'Letter Push', 'fw' ),
				'desc'  => __( 'The letters of a heading lean and slide away from the pointer, then spring back.', 'fw' ),
				'cat'   => 'interactive',
				'demo'  => $demo . 'physics/',
				'docs'  => $docs . 'physics',
				'phone' => __( 'Follows a finger', 'fw' ),
				'reduced' => __( 'The letters stay still', 'fw' ),
				'weight'  => 'light',
				'items' => $section( array( $el( 'special_heading', array(
					'title' => __( 'Move your cursor over this.', 'fw' ), 'heading' => 'h2', 'alignment' => 'center',
					'physics' => array( 'effect' => 'repel_field', 'repel_field' => array( 'items' => 'letters', 'direction' => 'push', 'radius' => 120, 'distance' => 24, 'stiffness' => 0.12, 'turn' => 8 ) ),
				) ) ) ),
			),
			array(
				'id'    => 'image-ripple',
				'title' => __( 'Image Ripple', 'fw' ),
				'desc'  => __( 'Your photo ripples like water wherever the pointer moves over it.', 'fw' ),
				'cat'   => 'pictures',
				'demo'  => $demo . 'shader-effects/#fx-ripple',
				'docs'  => $docs . 'webgl-object',
				'phone' => __( 'Ripples follow a finger; lower resolution', 'fw' ),
				'reduced' => __( 'The photo, still', 'fw' ),
				'weight'  => 'medium',
				'needs'   => 'images',
				'items' => $section( array( $el( 'webgl_object', array(
					'style_preset' => array( 'preset' => 'image_ripple' ),
					'background'   => 'solid', 'bg_color' => $col( '#0b0f1a' ), 'dpr_cap' => '1.5',
					'placement'    => array( 'mode' => 'inline', 'inline' => array( 'height' => '520' ) ),
				) ) ) ),
			),
			array(
				'id'    => 'liquid-image',
				'title' => __( 'Liquid Image', 'fw' ),
				'desc'  => __( 'Your photo smears like liquid paint behind the pointer and settles back.', 'fw' ),
				'cat'   => 'pictures',
				'demo'  => $demo . 'shader-effects/#fx-fluid',
				'docs'  => $docs . 'webgl-object',
				'phone' => __( 'Follows a finger; lower resolution', 'fw' ),
				'reduced' => __( 'The photo, still', 'fw' ),
				'weight'  => 'medium',
				'needs'   => 'images',
				'items' => $section( array( $el( 'webgl_object', array(
					'style_preset' => array( 'preset' => 'image_fluid' ),
					'background'   => 'solid', 'bg_color' => $col( '#0b0f1a' ), 'dpr_cap' => '1.5',
					'placement'    => array( 'mode' => 'inline', 'inline' => array( 'height' => '520' ) ),
				) ) ) ),
			),
			array(
				'id'    => 'motion-smear',
				'title' => __( 'Motion Smear', 'fw' ),
				'desc'  => __( 'The pointer drags your photo or video into a soft motion blur that settles sharp again.', 'fw' ),
				'cat'   => 'pictures',
				'demo'  => $demo . 'shader-effects/#fx-smear',
				'docs'  => $docs . 'webgl-object#image-smear',
				'phone' => __( 'Follows a finger; lower resolution', 'fw' ),
				'reduced' => __( 'The photo, still', 'fw' ),
				'weight'  => 'medium',
				'needs'   => 'images',
				'items' => $section( array( $el( 'webgl_object', array(
					'style_preset' => array( 'preset' => 'image_smear' ),
					'background'   => 'solid', 'bg_color' => $col( '#0b0f1a' ), 'dpr_cap' => '1.5',
					'placement'    => array( 'mode' => 'inline', 'inline' => array( 'height' => '520' ) ),
				) ) ) ),
			),
			array(
				'id'    => 'gallery-handoff',
				'title' => __( 'Gallery Handoff', 'fw' ),
				'desc'  => __( 'One set of photos flies from a 3D ring into a wave grid, then a fan, as the page scrolls.', 'fw' ),
				'cat'   => 'pictures',
				'demo'  => 'https://demos.unysonplus.com/motion-gallery-handoff/',
				'docs'  => $docs . 'motion-gallery',
				'phone' => __( 'Each design fits the screen', 'fw' ),
				'reduced' => __( 'Each design shown at rest, no flights', 'fw' ),
				'weight'  => 'light',
				'needs'   => 'images',
				'items' => $section( array(
					$el( 'gallery_3d', array( 'source' => array( 'kind' => 'media' ), 'design_settings' => array( 'design' => 'carousel_ring', 'carousel_ring' => array( 'card_size' => 26, 'ring_size' => 100 ) ), 'handoff' => 'scroll' ) ),
					$el( 'gallery_3d', array( 'source' => array( 'kind' => 'media' ), 'design_settings' => array( 'design' => 'wave_grid', 'wave_grid' => array( 'card_size' => 17, 'columns' => 4, 'rows' => 3 ) ), 'handoff' => 'scroll' ) ),
					$el( 'gallery_3d', array( 'source' => array( 'kind' => 'media' ), 'design_settings' => array( 'design' => 'card_fan', 'card_fan' => array( 'card_size' => 26, 'cards' => 12 ) ), 'handoff' => 'scroll' ) ),
				) ),
			),
			array(
				'id'    => 'product-orbit-3d',
				'title' => __( 'Product Orbit 3D', 'fw' ),
				'desc'  => __( 'Your 3D model in a studio light, with the camera circling it as the page scrolls.', 'fw' ),
				'cat'   => '3d',
				'demo'  => 'https://demos.unysonplus.com/3d-scenes/#product-orbit-3d',
				'docs'  => $docs . 'webgl-object#product-orbit-with-a-3d-model',
				'phone' => __( 'Lower resolution, paused off screen', 'fw' ),
				'reduced' => __( 'One still view of the model', 'fw' ),
				'weight'  => 'medium',
				'needs'   => 'model',
				'items' => $section( array( $el( 'webgl_object', array(
					'style_preset' => array( 'preset' => 'product_orbit', 'product_orbit' => array( 'model_size' => 2.2, 'model_spin' => 0.4, 'radius' => 1.4, 'distance' => 2.2, 'sweep' => 300, 'tilt' => 0.3, 'fog' => 0 ) ),
					'background'   => 'solid', 'bg_color' => $col( '#0b0f1a' ), 'dpr_cap' => '1.5', 'scroll_link' => 'yes',
					'placement'    => array( 'mode' => 'inline', 'inline' => array( 'height' => '560' ) ),
				) ) ) ),
			),
		);

		/**
		 * Filter the Effects Library. Each entry: id, title, desc, cat, demo, docs, phone, reduced,
		 * weight (light|medium|heavy), optional needs ('images' or 'model'), optional preview / poster URLs, items (one section).
		 */
		$list = apply_filters( 'upw_effects_library', $list );

		$ext = fw_ext( 'animation-engine' );
		foreach ( $list as &$e ) {
			if ( empty( $e['preview'] ) && $ext ) {
				$rel = '/static/img/effects-library/' . $e['id'];
				if ( is_file( $ext->get_path( $rel . '.webm' ) ) ) {
					$e['preview'] = $ext->get_uri( $rel . '.webm' );
				}
				if ( empty( $e['poster'] ) && is_file( $ext->get_path( $rel . '.jpg' ) ) ) {
					$e['poster'] = $ext->get_uri( $rel . '.jpg' );
				}
			}
		}
		unset( $e );
		return $list;
	}
}

if ( ! function_exists( 'upw_effects_library_enqueue' ) ) {
	/** Load the library on the screens that show the page builder. */
	function upw_effects_library_enqueue( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) { return; }
		if ( ! current_user_can( 'edit_posts' ) ) { return; }
		$ext = fw_ext( 'animation-engine' );
		if ( ! $ext ) { return; }
		$ver = $ext->manifest->get_version();
		wp_enqueue_style( 'upw-effects-library', $ext->get_uri( '/static/css/effects-library.css' ), array(), $ver );
		wp_enqueue_script( 'upw-effects-library', $ext->get_uri( '/static/js/effects-library.js' ), array( 'jquery' ), $ver, true );
		wp_localize_script( 'upw-effects-library', 'upwEffectsLibrary', array(
			'effects' => upw_effects_library(),
			'cats'    => array(
				'all'         => __( 'All', 'fw' ),
				'scroll'      => __( 'Scroll', 'fw' ),
				'particles'   => __( 'Particles', 'fw' ),
				'text'        => __( 'Text', 'fw' ),
				'backgrounds' => __( 'Backgrounds', 'fw' ),
				'interactive' => __( 'Interactive', 'fw' ),
				'pictures'    => __( 'Pictures', 'fw' ),
				'3d'          => __( '3D', 'fw' ),
			),
			'l10n'    => array(
				'button'   => __( 'Effects library', 'fw' ),
				'tab'      => __( 'Effects', 'fw' ),
				'search'   => __( 'Search effects…', 'fw' ),
				'none'     => __( 'No effects match.', 'fw' ),
				'title'    => __( 'Effects library', 'fw' ),
				'intro'    => __( 'Ready-made effects. Each one works on a phone, has a version for visitors who ask for less motion, and stays within the performance budget.', 'fw' ),
				'add'      => __( 'Add to page', 'fw' ),
				'added'    => __( 'Added at the end of the page', 'fw' ),
				'demo'     => __( 'Demo', 'fw' ),
				'docs'     => __( 'Docs', 'fw' ),
				'close'    => __( 'Close', 'fw' ),
				'phone'    => __( 'Phone', 'fw' ),
				'reduced'  => __( 'Less motion', 'fw' ),
				'weight'   => __( 'Weight', 'fw' ),
				'light'    => __( 'Light', 'fw' ),
				'medium'   => __( 'Medium', 'fw' ),
				'heavy'    => __( 'Heavy', 'fw' ),
				'images'   => __( 'Add your pictures', 'fw' ),
				'model'    => __( 'Add your 3D model', 'fw' ),
				'missing'  => __( 'This effect needs an element that is not active on this site.', 'fw' ),
			),
		) );
	}
	add_action( 'admin_enqueue_scripts', 'upw_effects_library_enqueue' );
}
