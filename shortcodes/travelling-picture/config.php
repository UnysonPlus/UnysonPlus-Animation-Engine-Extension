<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Travelling Picture — page-builder registration. One see-through picture sequence that stays on screen down
 * the whole page and moves, grows and turns from stop to stop as the visitor scrolls.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Travelling Picture', 'fw' ),
	'description' => __( 'One picture that stays on screen down the whole page: it moves, grows and turns from section to section as visitors scroll.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var n = ( o && o["stops"] ) ? o["stops"].length : 0; }}
		<div style="margin-top:.4rem;color:#555;"><span>Travelling Picture</span> <em style="opacity:.65;">{{= n }} {{= n === 1 ? "stop" : "stops" }}</em></div>',
);
