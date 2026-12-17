<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Scroll Line — page-builder registration. One line drawn down the page by scrolling, through every
 * Line Stop on it. Placed once; the stops say where it goes, this element says how it looks and moves.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Scroll Line', 'fw' ),
	'description' => __( 'One line that draws itself down the page as visitors scroll, through every Line Stop you place. Add it once, anywhere on the page.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',
);
