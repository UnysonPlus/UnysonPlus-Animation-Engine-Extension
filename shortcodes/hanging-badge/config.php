<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Hanging Badge — page-builder registration. A two-sided pass on a printed strap that drops in, swings with
 * the page, can be pulled and thrown, and turns over to show its back.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Hanging Badge', 'fw' ),
	'description' => __( 'A two-sided pass on a printed strap. It drops in, swings as visitors scroll, can be pulled and thrown, and turns over to show its back.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Hanging Badge</span> <em style="opacity:.65;">{{- ( o && o["name"] ) || "" }}</em>
		</div>',
);
