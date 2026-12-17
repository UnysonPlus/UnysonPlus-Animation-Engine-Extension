<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Line Stop — page-builder registration. A place the page's Scroll Line passes: a drawing the line makes on
 * its way, or a line across (an underline, a divider, a heartbeat).
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Line Stop', 'fw' ),
	'description' => __( 'A place the Scroll Line passes: it draws a heart, a house, your own shape, or runs across as an underline. Needs one Scroll Line on the page.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',

	'title_template' => '
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Line Stop</span> <em style="opacity:.65;">{{- ( o && o["shape"] ) || "heart" }}</em>
		</div>',
);
