<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Strike to Headline — page-builder registration. A dense passage is struck out word by word as the
 * visitor scrolls; the few words that are kept move together and grow into the heading.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Strike to Headline', 'fw' ),
	'description' => __( 'A dense passage is struck out word by word as visitors scroll. The few words you keep stay, then grow into the heading.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var k = ( ( o && o["passage"] ) || "" ).match( /\[\[[^\]]+\]\]/g ) || []; }}
		<div style="margin-top:.4rem;color:#5b6b7b;font-weight:600;">{{- k.join( " " ).replace( /[\[\]]/g, "" ) }}</div>',
);
