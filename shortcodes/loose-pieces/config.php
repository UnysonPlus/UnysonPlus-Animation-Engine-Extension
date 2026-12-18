<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Loose Pieces — page-builder registration. Small turning things (beans, petals, crisps) that burst outwards
 * when the page opens, then drift over the whole page and keep clear of the words.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Loose Pieces', 'fw' ),
	'description' => __( 'Beans, petals, crisps: pieces that burst outwards when the page opens, then drift slowly and keep clear of the words.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',
);
