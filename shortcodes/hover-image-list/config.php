<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$cfg = array();

$cfg['page_builder'] = array(
	'title'       => __( 'Hover Image List', 'fw' ),
	'description' => __( 'A list of big names: pointing at one brings its picture in beside the pointer. Type the names, or take them from your posts or a menu. On a phone each picture is shown beside its name.', 'fw' ),
	'tab'         => __( 'Animation Engine', 'fw' ),
	'popup_size'  => 'medium',

	'title_template' => '
		{{ var n = { items: "Your own list", posts: "Posts", menu: "A menu" }; var s = ( o && o["source"] && o["source"]["from"] ) ? o["source"]["from"] : "items"; }}
		<div style="margin-top:.4rem;color:#555;">
			<span>&#10022; Hover Image List</span> <em style="opacity:.65;">{{- n[ s ] || s }}</em>
		</div>
	',
);
