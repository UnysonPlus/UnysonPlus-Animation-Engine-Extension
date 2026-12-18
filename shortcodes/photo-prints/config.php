<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Photo Prints — page-builder registration. Photos as paper prints scattered over the page, with a list of names
 * beside them; a print turns over to show a note, a few facts and a link. The first photo can open the page full
 * screen and shrink into its print as the visitor scrolls.
 */

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Photo Prints', 'fw' ),
	'description' => __( 'Photos as paper prints scattered over the page, with a list of names. Each print turns over to show a note and a link. The first photo can open the page full screen.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Photo Prints</span> <em style="opacity:.65;">{{- ( o && o["prints"] && o["prints"].length ) || 0 }}</em>
		</div>',
);
