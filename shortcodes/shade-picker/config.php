<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Shade Picker — page-builder registration. One photo of a product, shown in every colour it comes in: the product
 * (and, if wanted, the backdrop) is recoloured in the photo itself, spreading from where the visitor chose.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Shade Picker', 'fw' ),
	'description' => __( 'Show one product photo in every colour it comes in. Visitors pick a shade and the new colour spreads across the photo, with an optional second picture (a close-up, the product in use).', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var n = ( o && o["shades"] ) ? o["shades"].length : 0; }}
		<div style="margin-top:.4rem;color:#5b6b7b;"><span style="font-weight:600;">{{= n }}</span> {{= n === 1 ? "shade" : "shades" }}</div>',
);
