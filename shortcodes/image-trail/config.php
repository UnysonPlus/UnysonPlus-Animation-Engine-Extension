<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Image Trail', 'fw' ),
	'description' => __( 'Moving the mouse leaves a trail of your pictures behind it. On a phone it follows the finger, or plays by itself. On its own or over a whole section.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',

	'title_template' => '
		{{ var n = { pop: "Pop", fade: "Fade", drift: "Drift", fall: "Fall", spin: "Spin", wipe: "Wipe" }; var e = ( o && o["style"] ) ? o["style"] : "pop"; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Image Trail</span> <em style="opacity:.65;">{{- n[ e ] || e }}</em>
		</div>
	',
);
