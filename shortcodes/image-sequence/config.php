<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Image Sequence', 'fw' ),
	'description' => __( 'Play a sequence of frames: scrubbed by the scroll, on a loop, or dragged round like a 360° product viewer. Upload a zip of frames, pick them one by one, or point at a numbered URL pattern.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',

	'title_template' => '
		{{ var m = ( o && o["mode"] ) ? o["mode"] : "pin"; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#9636; Image Sequence</span> <em style="opacity:.65;">{{- ( { inview: "scrub in view", auto: "autoplay", drag: "drag to turn" } )[ m ] || "pin & scrub" }}</em>
		</div>
	',
);
