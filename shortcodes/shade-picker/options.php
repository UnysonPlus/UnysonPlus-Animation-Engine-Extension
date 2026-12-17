<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$shade_color = function ( $label, $desc, $kind = 'bg' ) {
	if ( function_exists( 'sc_color_field_compact' ) ) {
		return sc_color_field_compact( array( 'label' => $label, 'desc' => $desc, 'kind' => $kind ) );
	}
	return array( 'type' => 'color-picker', 'label' => $label, 'desc' => $desc, 'value' => '' );
};

$shade_slider = function ( $label, $desc, $value, $min, $max, $step = 1 ) {
	return array( 'type' => 'slider', 'label' => $label, 'desc' => $desc, 'value' => $value, 'properties' => array( 'min' => $min, 'max' => $max, 'step' => $step ) );
};

$shade_image = function ( $label, $desc ) {
	return array( 'type' => 'upload', 'label' => $label, 'desc' => $desc, 'images_only' => true );
};

$options = array(
	'tab_picture' => array(
		'type'    => 'tab',
		'title'   => __( 'Picture', 'fw' ),
		'options' => array(
			'image'     => $shade_image( __( 'Photo', 'fw' ), __( 'The product in one clear colour. A mid-tone, such as red, blue or green, recolours best; pure black and pure white give the least range.', 'fw' ) ),
			'mask'      => $shade_image( __( 'What to recolour', 'fw' ), __( 'The same picture, same size, marking the product. Either a <strong>cut-out</strong> of the part to recolour on a transparent background, or a <strong>mask</strong>: green (or white) gets the product colour, black gets the backdrop colour, red is never touched.', 'fw' ) ),
			'first'     => $shade_image( __( 'Starting picture', 'fw' ), __( 'Optional. A picture of the photo as it looks when the page opens: the same size and crop, already in the colour of the shade shown first. It is shown until the effect has started, so the page opens in its finished look, with no change from the plain photo a moment later. Make it again when the photo, the first shade or its colours change.', 'fw' ) ),
			'source'    => $shade_color( __( 'Product colour in the photo', 'fw' ), __( 'Leave empty: it is measured from the photo. Set it only if the shades come out too light or too dark.', 'fw' ) ),
			'source_bg' => $shade_color( __( 'Backdrop colour in the photo', 'fw' ), __( 'Leave empty: it is measured too.', 'fw' ) ),
			'layout'    => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'fw' ),
				'desc'    => __( 'On phones the text always sits under the photo.', 'fw' ),
				'value'   => 'over',
				'choices' => array(
					'over'   => __( 'Full screen, text over the photo', 'fw' ),
					'beside' => __( 'Photo and text side by side', 'fw' ),
				),
			),
			'fill'      => array(
				'type'         => 'switch',
				'label'        => __( 'Edge to edge', 'fw' ),
				'desc'         => __( 'Full screen layout only. Spans the whole window and removes its section\'s top and bottom spacing, so keep it alone in its section.', 'fw' ),
				'value'        => 'yes',
				'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
				'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
			),
			'side'      => array(
				'type'    => 'select',
				'label'   => __( 'Text side', 'fw' ),
				'value'   => 'right',
				'choices' => array( 'right' => __( 'Right', 'fw' ), 'left' => __( 'Left', 'fw' ) ),
			),
			'valign'    => array(
				'type'    => 'select',
				'label'   => __( 'Text height', 'fw' ),
				'value'   => 'middle',
				'choices' => array( 'top' => __( 'Top', 'fw' ), 'middle' => __( 'Middle', 'fw' ), 'bottom' => __( 'Bottom', 'fw' ) ),
			),
			'text_w'    => $shade_slider( __( 'Text width (% of the photo)', 'fw' ), __( 'Full screen layout only, on wide screens.', 'fw' ), 28, 15, 50 ),
			'height'    => $shade_slider( __( 'Height (% of the screen)', 'fw' ), __( 'Full screen layout only. When a site header stands above it, the header is taken off, so the whole photo fits on the first screen.', 'fw' ), 100, 50, 100, 5 ),
			'focus_x'   => $shade_slider( __( 'Keep in view: across (%)', 'fw' ), __( 'When the screen has another shape than the photo, its edges are cut off. 0 keeps the left edge, 100 the right.', 'fw' ), 50, 0, 100 ),
			'focus_m'   => array( 'type' => 'short-text', 'label' => __( 'On narrower windows: across (%)', 'fw' ), 'desc' => __( 'Full screen layout only. The same setting for windows that are less wide than a full screen (a small laptop, a tablet on its side), where the text has less room. Raise it to move the photo away from text on the right, lower it for text on the left. Empty: the same as above.', 'fw' ), 'value' => '' ),
			'focus_y'   => $shade_slider( __( 'Keep in view: down (%)', 'fw' ), __( '0 keeps the top edge, 100 the bottom.', 'fw' ), 50, 0, 100 ),
			'phone_w'   => $shade_slider( __( 'Phones: part of the photo shown (% of its width)', 'fw' ), __( 'Full screen layout only. A lower number brings the product closer.', 'fw' ), 70, 30, 100 ),
			'phone_x'   => $shade_slider( __( 'Phones: centred on (%)', 'fw' ), __( 'Full screen layout only. The point across the photo that sits in the middle of a phone.', 'fw' ), 50, 0, 100 ),
		),
	),
	'tab_shades' => array(
		'type'    => 'tab',
		'title'   => __( 'Shades', 'fw' ),
		'options' => array(
			'shades'   => array(
				'type'            => 'addable-popup',
				'label'           => __( 'Shades', 'fw' ),
				'popup-title'     => __( 'Add / Edit Shade', 'fw' ),
				'size'            => 'medium',
				'add-button-text' => __( 'Add shade', 'fw' ),
				'template'        => '{{- name || "Shade" }}',
				'value'           => array(),
				'popup-options'   => array(
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'fw' ), 'value' => '' ),
					'text'     => array( 'type' => 'textarea', 'label' => __( 'Text', 'fw' ), 'value' => '' ),
					'color'    => $shade_color( __( 'Product colour', 'fw' ), __( 'Leave empty to keep the photo\'s own colour.', 'fw' ) ),
					'bg'       => $shade_color( __( 'Backdrop colour', 'fw' ), __( 'Optional. Recolours everything the mask leaves black. Leave empty to keep the photo\'s backdrop.', 'fw' ) ),
					'ink'      => $shade_color( __( 'Text colour', 'fw' ), __( 'Full screen layout only. Leave empty: white or near-black is chosen to read well on the backdrop colour.', 'fw' ), 'text' ),
					'spot'     => array( 'type' => 'text', 'label' => __( 'Spot on the photo', 'fw' ), 'desc' => __( 'Optional. Makes a part of the photo (this shade\'s bottle, chip or sample) choose the shade. Four numbers in % of the photo: left, top, width, height, such as <code>19, 62, 9, 31</code>.', 'fw' ), 'value' => '' ),
					'btn_text' => array( 'type' => 'text', 'label' => __( 'Button', 'fw' ), 'desc' => __( 'For example "Add to bag, $24".', 'fw' ), 'value' => '' ),
					'btn_link' => array( 'type' => 'text', 'label' => __( 'Button link', 'fw' ), 'desc' => __( 'This shade\'s product page, a cart link or a form on the page (<code>#order</code>).', 'fw' ), 'value' => '' ),
				),
			),
			'start'    => array( 'type' => 'short-text', 'label' => __( 'Shown first', 'fw' ), 'desc' => __( 'The number of the shade the photo opens with. 1 is the first.', 'fw' ), 'value' => '1' ),
			'name_tag' => array(
				'type'    => 'select',
				'label'   => __( 'The first shown name is', 'fw' ),
				'desc'    => __( 'Choose H1 when this opens the page.', 'fw' ),
				'value'   => 'h2',
				'choices' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'p' => __( 'Plain text', 'fw' ) ),
			),
			'swatches' => array(
				'type'    => 'select',
				'label'   => __( 'Colour buttons', 'fw' ),
				'value'   => 'auto',
				'choices' => array(
					'auto'   => __( 'Show them when the photo has no spots', 'fw' ),
					'always' => __( 'Always show them', 'fw' ),
				),
			),
			'labels'   => array(
				'type'         => 'switch',
				'label'        => __( 'Names under the spots', 'fw' ),
				'value'        => 'yes',
				'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
				'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
			),
			'field'    => array( 'type' => 'text', 'label' => __( 'Fill in a form field', 'fw' ), 'desc' => __( 'Optional. A CSS selector, such as <code>[name="shade"]</code>: the chosen shade\'s name is written into that field.', 'fw' ), 'value' => '' ),
		),
	),
	'tab_second' => array(
		'type'    => 'tab',
		'title'   => __( 'Second Picture', 'fw' ),
		'options' => array(
			'image2'    => $shade_image( __( 'Second photo', 'fw' ), __( 'Optional: the product in use or close up, in the same colour and the same shape (width to height) as the first. A button switches to it, and every shade works there too.', 'fw' ) ),
			'mask2'     => $shade_image( __( 'What to recolour in it', 'fw' ), __( 'A cut-out or a mask, as for the first photo.', 'fw' ) ),
			'go_text'   => array( 'type' => 'text', 'label' => __( 'Button to it', 'fw' ), 'value' => __( 'Try it on', 'fw' ) ),
			'back_text' => array( 'type' => 'text', 'label' => __( 'Button back', 'fw' ), 'value' => __( 'Back', 'fw' ) ),
			'clip'      => array( 'type' => 'upload', 'label' => __( 'Clip between them', 'fw' ), 'desc' => __( 'Optional MP4 of the move from the first photo to the second. It is a packed clip, three pictures stacked: the film on top, below it what to keep (white), below that the product (white). Without it the photos cross-fade.', 'fw' ), 'images_only' => false, 'files_ext' => array( 'mp4', 'webm' ) ),
			'clip_to'   => array( 'type' => 'short-text', 'label' => __( 'The move ends at (seconds)', 'fw' ), 'desc' => __( 'Empty: the end of the clip.', 'fw' ), 'value' => '' ),
			'clip_back' => array( 'type' => 'short-text', 'label' => __( 'The way back starts at (seconds)', 'fw' ), 'desc' => __( 'If the clip also holds the move played backwards. Empty: the photos cross-fade on the way back.', 'fw' ), 'value' => '' ),
		),
	),
	'tab_advanced' => array(
		'type'    => 'tab',
		'title'   => __( 'Advanced', 'fw' ),
		'options' => array(
			'speed'     => $shade_slider( __( 'Colour spread (ms)', 'fw' ), __( 'How long a new colour takes to cross the photo.', 'fw' ), 850, 200, 2000, 50 ),
			'css_class' => array( 'type' => 'text', 'label' => __( 'CSS class', 'fw' ), 'value' => '' ),
			'unique_id' => array( 'type' => 'unique' ),
		),
	),
);
