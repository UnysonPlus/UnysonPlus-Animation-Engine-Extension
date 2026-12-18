<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Scroll Counter — page-builder registration. A number or a clock that counts as the visitor scrolls,
 * following an Image Sequence, a Scrollytelling Stage, its section or the page.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Scroll Counter', 'fw' ),
	'description' => __( 'A number or a clock that counts as visitors scroll, in step with a film, a story or the page.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',

	'title_template' => '
		{{ var p = ( o && o["points"] ) || []; }}
		<div style="margin-top:.4rem;color:#5b6b7b;font-weight:600;">{{- p.length ? ( p[0].value + " … " + p[ p.length - 1 ].value ) : "" }} {{- ( o && o["suffix"] ) || "" }}</div>',
);
