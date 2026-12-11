<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Particle Effects', 'fw' ),
	'description' => __( 'Hundreds of moving particles that react to the pointer and the scroll: a vortex, a halo, a dandelion in the wind, light filaments, a storm of your own pictures, embers, or your words drawn in dots. On its own or behind a section.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',

	'title_template' => '
		{{ var n = { vortex: "Vortex", halo: "Halo", dandelion: "Dandelion", filaments: "Light Filaments", storm: "Image Storm", embers: "Embers", words: "Words" }; var e = ( o && o["effect"] && o["effect"]["style"] ) ? o["effect"]["style"] : "vortex"; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Particle Effects</span> <em style="opacity:.65;">{{- n[ e ] || e }}</em>
		</div>
	',
);
