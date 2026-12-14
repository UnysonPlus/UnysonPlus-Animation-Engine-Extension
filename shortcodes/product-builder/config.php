<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Product Builder', 'fw' ),
	'description' => __( 'Visitors build a product by clicking its parts: each one drops into place and stacks up, a list keeps the total, and a last button closes the box and adds it to the cart or a form.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var n = ( o && o["parts"] && o["parts"].length ) ? o["parts"].length : 0; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#9636; Product Builder</span> <em style="opacity:.65;">{{- n }} part{{- n === 1 ? "" : "s" }}</em>
		</div>
	',
);
