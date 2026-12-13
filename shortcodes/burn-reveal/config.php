<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Burn Reveal — page-builder registration. Full-screen scenes that catch fire and burn away into the
 * next one as the visitor scrolls, with a pointer that burns holes to what is underneath.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Burn Reveal', 'fw' ),
	'description' => __( 'Full-screen photos that catch fire and burn away into the next one as visitors scroll. Moving the pointer burns a hole to the photo underneath.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var n = ( o && o["scenes"] ) ? o["scenes"].length : 0; }}
		<div style="margin-top:.4rem;color:#5b6b7b;"><span style="font-weight:600;">{{= n }}</span> {{= n === 1 ? "scene" : "scenes" }}</div>',
);
