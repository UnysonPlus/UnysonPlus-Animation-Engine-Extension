<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Passes on a Strap — page-builder registration. A printed strap across the page with small cards clipped to
 * it, each of them swinging by itself.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Passes on a Strap', 'fw' ),
	'description' => __( 'A printed strap across the page with small cards clipped to it. Each swings when it is pushed, dragged or scrolled past. For talks, clients, awards or services.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var n = ( o && o["items"] ) ? o["items"].length : 0; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Passes on a Strap</span> <em style="opacity:.65;">{{- n }}</em>
		</div>',
);
