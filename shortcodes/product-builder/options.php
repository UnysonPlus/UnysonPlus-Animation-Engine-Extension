<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$pbuild_color = function ( $label, $hex, $kind = 'bg' ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		return sc_color_field_compact( array( 'label' => $label, 'kind' => $kind, 'value' => array( 'predefined' => '', 'custom' => $hex ) ) );
	}
	return array( 'type' => 'color-picker', 'label' => $label, 'value' => $hex );
};

$pbuild_slider = function ( $label, $value, $min, $max, $step, $desc = '' ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$pbuild_woo = class_exists( 'WooCommerce' );

$pbuild_finish = array(
	'message' => __( 'Shows a message', 'fw' ),
	'form'    => __( 'Fills in a form on the page', 'fw' ),
	'link'    => __( 'Opens a link with the order', 'fw' ),
	'event'   => __( 'Only sends an event (for your own code)', 'fw' ),
);
if ( $pbuild_woo ) {
	$pbuild_finish = array( 'cart' => __( 'Adds it to the WooCommerce cart', 'fw' ) ) + $pbuild_finish;
}

$options = array(

	'tab_stage' => array(
		'title'   => __( 'Box', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_stage' => array(
				'type'    => 'group',
				'options' => array(
					'title'      => array(
						'type'  => 'text',
						'label' => __( 'Product name', 'fw' ),
						'desc'  => __( 'Shown above the order list, and used as the name in the cart, the form and the event.', 'fw' ),
						'value' => __( 'Your burger', 'fw' ),
					),
					'base'       => array(
						'type'        => 'upload',
						'label'       => __( 'Open box (behind)', 'fw' ),
						'desc'        => __( 'Optional. A see-through PNG or WebP of the open box, tray or plate the parts land in. It fills the stage, so make it the same size as the parts\' pictures.', 'fw' ),
						'images_only' => true,
					),
					'front'      => array(
						'type'        => 'upload',
						'label'       => __( 'Box front (in front)', 'fw' ),
						'desc'        => __( 'Optional. The front wall of the box, drawn over the parts, so they sit inside it.', 'fw' ),
						'images_only' => true,
					),
					'lid'        => array(
						'type'        => 'upload',
						'label'       => __( 'Lid', 'fw' ),
						'desc'        => __( 'Optional. Drops onto the box when the visitor finishes. Same size as the box picture.', 'fw' ),
						'images_only' => true,
					),
					'ratio'      => $pbuild_slider( __( 'Stage shape (height as % of width)', 'fw' ), 75, 40, 140, 1, __( '75 is 4:3. The pictures are drawn over the whole stage.', 'fw' ) ),
				),
			),
			'group_zones' => array(
				'type'    => 'group',
				'options' => array(
					'stack_x'  => $pbuild_slider( __( 'Stack: centre across (%)', 'fw' ), 40, 0, 100, 1, __( 'Where the stack stands, from the stage\'s left edge.', 'fw' ) ),
					'stack_y'  => $pbuild_slider( __( 'Stack: floor (% from the bottom)', 'fw' ), 22, 0, 90, 1, __( 'The height the first part lands on.', 'fw' ) ),
					'side_x'   => $pbuild_slider( __( 'Side spot: centre across (%)', 'fw' ), 78, 0, 100, 1, __( 'Parts placed "on the side" (fries, a drink) line up around here.', 'fw' ) ),
					'side_y'   => $pbuild_slider( __( 'Side spot: floor (% from the bottom)', 'fw' ), 22, 0, 90, 1 ),
					'side_gap' => $pbuild_slider( __( 'Side spot: gap between parts (%)', 'fw' ), 2, -20, 20, 1, __( 'Below 0 the parts overlap.', 'fw' ) ),
				),
			),
		),
	),

	'tab_groups' => array(
		'title'   => __( 'Groups', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'groups' => array(
				'type'          => 'addable-popup',
				'label'         => __( 'Groups', 'fw' ),
				'popup-title'   => __( 'Add / Edit Group', 'fw' ),
				'size'          => 'small',
				'desc'          => __( 'The steps of the build, such as Bun, Patty, Toppings, Sauce, Sides. List them from the bottom of the stack up: a part always sits above the parts of the groups before it, whatever order it was clicked in.', 'fw' ),
				'template'      => '{{- name }}  ·  {{- pick === "many" ? "add several" : "pick one" }}{{ if ( required === "yes" ) { }}  ·  required{{ } }}',
				'value'         => array(),
				'popup-options' => array(
					'name'     => array(
						'type'  => 'text',
						'label' => __( 'Group name', 'fw' ),
					),
					'pick'     => array(
						'type'    => 'select',
						'label'   => __( 'Visitors', 'fw' ),
						'value'   => 'one',
						'choices' => array(
							'one'  => __( 'Pick one (a new choice replaces the last)', 'fw' ),
							'many' => __( 'Add several', 'fw' ),
						),
					),
					'max'      => array(
						'type'  => 'short-text',
						'label' => __( 'Most parts (add several)', 'fw' ),
						'desc'  => __( '0 means no limit.', 'fw' ),
						'value' => '0',
					),
					'repeat'   => array(
						'type'  => 'switch',
						'label' => __( 'The same part more than once', 'fw' ),
						'desc'  => __( 'For a double patty or extra cheese (add several only).', 'fw' ),
						'value' => 'no',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'required' => array(
						'type'  => 'switch',
						'label' => __( 'Required', 'fw' ),
						'desc'  => __( 'The finish button waits until this group has a part.', 'fw' ),
						'value' => 'no',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'place'    => array(
						'type'    => 'select',
						'label'   => __( 'Its parts go', 'fw' ),
						'value'   => 'stack',
						'choices' => array(
							'stack' => __( 'On the stack', 'fw' ),
							'side'  => __( 'On the side', 'fw' ),
							'list'  => __( 'Nowhere on the stage (list only: a gift note, a size)', 'fw' ),
						),
					),
				),
			),
		),
	),

	'tab_options' => array(
		'title'   => __( 'Parts', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'parts' => array(
				'type'          => 'addable-popup',
				'label'         => __( 'Parts', 'fw' ),
				'popup-title'   => __( 'Add / Edit Part', 'fw' ),
				'size'          => 'medium',
				'desc'          => __( 'Every part a visitor can choose. The pictures should be see-through cut-outs drawn from the same angle, so they stack naturally.', 'fw' ),
				'template'      => '{{- group }} › {{- name }}{{ if ( price ) { }}  ·  {{- price }}{{ } }}',
				'value'         => array(),
				'popup-options' => array(
					'group'    => array(
						'type'  => 'text',
						'label' => __( 'Group', 'fw' ),
						'desc'  => __( 'The group\'s name, as written in the Groups tab.', 'fw' ),
					),
					'name'     => array(
						'type'  => 'text',
						'label' => __( 'Name', 'fw' ),
					),
					'image'    => array(
						'type'        => 'upload',
						'label'       => __( 'Picture', 'fw' ),
						'desc'        => __( 'A see-through PNG or WebP cut-out, trimmed close to the part.', 'fw' ),
						'images_only' => true,
					),
					'thumb'    => array(
						'type'        => 'upload',
						'label'       => __( 'Button picture', 'fw' ),
						'desc'        => __( 'Optional. Shown on the part\'s button; blank uses the picture.', 'fw' ),
						'images_only' => true,
					),
					'price'    => array(
						'type'  => 'short-text',
						'label' => __( 'Price', 'fw' ),
						'desc'  => __( 'Added to the total. 0 or blank is free.', 'fw' ),
						'value' => '',
					),
					'width'    => array(
						'type'       => 'slider',
						'label'      => __( 'Width (% of the stage)', 'fw' ),
						'value'      => 40,
						'properties' => array( 'min' => 4, 'max' => 100, 'step' => 1 ),
					),
					'height'   => array(
						'type'  => 'short-text',
						'label' => __( 'Adds to the stack (% of its own height)', 'fw' ),
						'desc'  => __( 'How much higher the next part lands. 100 stacks it on top of this one\'s picture; lower nests the next part into it (a sauce: 15; a lettuce leaf: 40). Side parts ignore it.', 'fw' ),
						'value' => '70',
					),
					'sink'     => array(
						'type'  => 'short-text',
						'label' => __( 'Hangs below its place (% of its own height)', 'fw' ),
						'desc'  => __( 'For a part whose picture reaches lower than where it rests, such as a cheese slice with its corners over the edge, or a lettuce leaf wider than the bun. 0 for most parts.', 'fw' ),
						'value' => '0',
					),
					'arrive'   => array(
						'type'    => 'select',
						'label'   => __( 'How it arrives', 'fw' ),
						'value'   => 'drop',
						'choices' => array(
							'drop'    => __( 'Drops in and bounces', 'fw' ),
							'float'   => __( 'Floats down (a leaf, a slice)', 'fw' ),
							'squeeze' => __( 'Squeezes on (a sauce)', 'fw' ),
							'pour'    => __( 'Pours in (fills from the bottom)', 'fw' ),
							'slide'   => __( 'Slides in from the side', 'fw' ),
							'fade'    => __( 'Fades in', 'fw' ),
						),
					),
					'selected' => array(
						'type'  => 'switch',
						'label' => __( 'Chosen at the start', 'fw' ),
						'value' => 'no',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
				),
			),
		),
	),

	'tab_finish' => array(
		'title'   => __( 'Order', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_price' => array(
				'type'    => 'group',
				'options' => array(
					'base_price' => array(
						'type'  => 'short-text',
						'label' => __( 'Starting price', 'fw' ),
						'desc'  => __( 'Charged before any part, e.g. for the box. 0 for none.', 'fw' ),
						'value' => '0',
					),
					'currency'   => array(
						'type'  => 'short-text',
						'label' => __( 'Currency', 'fw' ),
						'desc'  => $pbuild_woo ? __( 'Three letters (USD, EUR, GBP). Blank uses WooCommerce\'s currency.', 'fw' ) : __( 'Three letters, such as USD, EUR or GBP.', 'fw' ),
						'value' => '',
					),
					'show_total' => array(
						'type'  => 'switch',
						'label' => __( 'Show prices', 'fw' ),
						'desc'  => __( 'Off for a build that is not sold by its parts (a free sample box, a quote request).', 'fw' ),
						'value' => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
				),
			),
			'finish' => array(
				'type'    => 'multi-picker',
				'label'   => false,
				'desc'    => false,
				'picker'  => array(
					'mode' => array(
						'type'    => 'select',
						'label'   => __( 'When the visitor finishes', 'fw' ),
						'desc'    => $pbuild_woo ? '' : __( 'Turn on WooCommerce to add builds to its cart.', 'fw' ),
						'value'   => $pbuild_woo ? 'cart' : 'message',
						'choices' => $pbuild_finish,
					),
				),
				'choices' => array(
					'cart'    => array(
						'product' => array(
							'type'  => 'short-text',
							'label' => __( 'WooCommerce product ID', 'fw' ),
							'desc'  => __( 'A simple product that stands for every build (for example "Build your own burger"). Its price is replaced by the build\'s total, worked out again on the server, and the chosen parts show in the cart, the order and its emails.', 'fw' ),
							'value' => '',
						),
						'after'   => array(
							'type'    => 'select',
							'label'   => __( 'Then', 'fw' ),
							'value'   => 'stay',
							'choices' => array(
								'stay'     => __( 'Stay on the page (a "View cart" link appears)', 'fw' ),
								'cart'     => __( 'Go to the cart', 'fw' ),
								'checkout' => __( 'Go to the checkout', 'fw' ),
							),
						),
					),
					'form'    => array(
						'field' => array(
							'type'  => 'text',
							'label' => __( 'Form field', 'fw' ),
							'desc'  => __( 'A CSS selector for the field that receives the order, such as <code>#order textarea</code> or <code>[name="message"]</code>. The page scrolls to it.', 'fw' ),
							'value' => '',
						),
					),
					'link'    => array(
						'url' => array(
							'type'  => 'text',
							'label' => __( 'Link', 'fw' ),
							'desc'  => __( '<code>{order}</code> becomes the order as text and <code>{total}</code> the total, both made safe for a link. Without them, <code>?order=…</code> is added. Works for a WhatsApp or email link too.', 'fw' ),
							'value' => '',
						),
					),
					'message' => array(),
					'event'   => array(),
				),
			),
			'group_words' => array(
				'type'    => 'group',
				'options' => array(
					'button'  => array(
						'type'  => 'text',
						'label' => __( 'Finish button', 'fw' ),
						'value' => __( 'Close the box', 'fw' ),
					),
					'done'    => array(
						'type'  => 'textarea',
						'label' => __( 'Message when finished', 'fw' ),
						'desc'  => __( '<code>{total}</code> becomes the total.', 'fw' ),
						'value' => __( 'Your order is ready.', 'fw' ),
					),
					'again'   => array(
						'type'  => 'text',
						'label' => __( '"Start again" button', 'fw' ),
						'desc'  => __( 'Blank hides it.', 'fw' ),
						'value' => __( 'Build another', 'fw' ),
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
					'layout'    => array(
						'type'    => 'select',
						'label'   => __( 'Choices panel', 'fw' ),
						'desc'    => __( 'On narrow screens it always goes below the stage.', 'fw' ),
						'value'   => 'right',
						'choices' => array(
							'right' => __( 'Right of the stage', 'fw' ),
							'left'  => __( 'Left of the stage', 'fw' ),
							'below' => __( 'Below the stage', 'fw' ),
						),
					),
					'stage_bg'  => $pbuild_color( __( 'Stage background', 'fw' ), '#f4efe6' ),
					'panel_bg'  => $pbuild_color( __( 'Panel background', 'fw' ), '#ffffff' ),
					'accent'    => $pbuild_color( __( 'Accent (chosen parts, button)', 'fw' ), '#e0572b' ),
					'text'      => $pbuild_color( __( 'Text', 'fw' ), '#1c1e22', 'text' ),
					'rounded'   => $pbuild_slider( __( 'Rounded corners (px)', 'fw' ), 16, 0, 40, 1 ),
					'shadow'    => array(
						'type'  => 'switch',
						'label' => __( 'Shadow under the parts', 'fw' ),
						'value' => 'yes',
						'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
					),
					'bounce'    => $pbuild_slider( __( 'Bounce', 'fw' ), 50, 0, 100, 5, __( 'How much a part squashes and bounces when it lands. 0 just lands.', 'fw' ) ),
					'speed'     => $pbuild_slider( __( 'Speed', 'fw' ), 1, 0.5, 2, 0.1, __( '1 is normal; 2 is twice as fast.', 'fw' ) ),
				),
			),
		),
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
