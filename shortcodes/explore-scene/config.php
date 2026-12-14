<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Explorable Scene', 'fw' ),
	'description' => __( 'A room or place modelled in Blender that visitors move through: the camera flies between its named cameras, clicking an object shows its view, a card or a link, and a video can play on a screen in it. Lighting baked in Blender keeps it smooth on phones.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'large',

	'title_template' => '
		{{ var n = ( o && o.stops ) ? o.stops.length : 0; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#9671; Explorable Scene</span> <em style="opacity:.65;">{{- n }} {{- n === 1 ? "stop" : "stops" }}</em>
		</div>
	',
);
