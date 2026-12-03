<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Kinetic Scene — plays a scene made in Unyson+ Kinetic Scenes.
 *
 * The scene file is stored as text in the `scene` att. The bundled scene player (static/js/vendor/
 * scene-player.js, a copy of the Studio's published player) mounts every `[data-upw-scene]` block on
 * the page. In the builder, "Open in Kinetic Scenes" opens the Studio in a new window and the two
 * talk over postMessage: the Studio says hello, we send it this element's scene, and its "Save to
 * page" sends the edited scene back into the field. We only accept messages from the Studio's own
 * address; the Studio only sends back to the window that opened it.
 *
 * Helpers here are prefixed upw_studio_scene_ and loaded once, at registration.
 */

/** Kinetic Scenes' address (filterable, e.g. to a local copy while developing the Studio). */
function upw_studio_scene_studio_url() {
	/**
	 * Filters Kinetic Scenes address used by "Open in Kinetic Scenes".
	 *
	 * @param string $url The Studio URL, ending in a slash.
	 */
	return trailingslashit( apply_filters( 'fw_studio_scene_studio_url', 'https://kinetic-scenes.unysonplus.com/' ) );
}

/**
 * Reads the `scene` att: a scene file, or the Studio's embed code (the scene sits in its
 * <script type="application/json">). Returns the decoded scene array, or null if it isn't one.
 *
 * @param string $raw
 * @return array|null
 */
function upw_studio_scene_parse( $raw ) {
	// wpautop runs on the page content before shortcodes, and turns every line break inside the scene
	// attribute into "<br />\n" (a scene pasted with a trailing newline, or pretty-printed JSON), which
	// no longer parses. A JSON string cannot hold a raw line break, so a <br> before one is always
	// wpautop's: drop it, and any <p> it wrapped around the ends.
	$raw = preg_replace( '#<br\s*/?>(?=\s*[\r\n])#i', '', (string) $raw );
	$raw = trim( preg_replace( '#^(?:\s|</?p>)+|(?:\s|</?p>|<br\s*/?>)+$#i', '', $raw ) );
	if ( $raw === '' ) {
		return null;
	}
	if ( strpos( $raw, '<script' ) !== false && preg_match( '#<script[^>]*type=["\']application/json["\'][^>]*>(.*?)</script>#is', $raw, $m ) ) {
		$raw = trim( $m[1] );
	}
	$scene = json_decode( $raw, true );
	if ( ! is_array( $scene ) || ( $scene['format'] ?? '' ) !== 'unysonplus-scene' || ! isset( $scene['layers'] ) || ! is_array( $scene['layers'] ) ) {
		return null;
	}
	// Kept so the view can give back the scene's own shape: decoded as arrays, an empty object `{}`
	// (e.g. a layer's `params`) would encode back as `[]`, and the player refuses the whole scene.
	$GLOBALS['upw_studio_scene_last_object'] = json_decode( $raw );
	return $scene;
}

/**
 * Gives a decoded scene array back the object / list shape of the original JSON, so encoding it again
 * keeps `{}` as `{}` (PHP's arrays cannot tell an empty object from an empty list). Keys the view added
 * (no original) encode as usual.
 *
 * @param mixed $value The (possibly changed) array value.
 * @param mixed $orig  The same place in json_decode( $raw ) without assoc, or null.
 * @return mixed
 */
function upw_studio_scene_shape( $value, $orig ) {
	if ( ! is_array( $value ) ) {
		return $value;
	}
	if ( $orig instanceof stdClass ) {
		$out = new stdClass();
		foreach ( $value as $k => $v ) {
			$out->{$k} = upw_studio_scene_shape( $v, property_exists( $orig, (string) $k ) ? $orig->{$k} : null );
		}
		return $out;
	}
	if ( is_array( $orig ) ) {
		foreach ( $value as $k => $v ) {
			$value[ $k ] = upw_studio_scene_shape( $v, array_key_exists( $k, $orig ) ? $orig[ $k ] : null );
		}
	}
	return $value;
}

/**
 * A layer's link, if it is one the player follows (web, same-site, anchor, mailto: and tel: addresses;
 * never script or data ones). Mirrors SAFE_HREF in the player's types.ts.
 *
 * @param mixed $link The layer's `link` value.
 * @return array|null array( 'href' => …, 'newTab' => bool ) or null.
 */
function upw_studio_scene_link( $link ) {
	if ( ! is_array( $link ) || ! isset( $link['href'] ) || ! is_string( $link['href'] ) ) {
		return null;
	}
	$href = trim( $link['href'] );
	if ( ! preg_match( '~^(https?://|mailto:|tel:|/|#|\?|\.\.?/)~i', $href ) ) {
		return null;
	}
	return array( 'href' => $href, 'newTab' => ! empty( $link['newTab'] ) );
}

/**
 * The scene's words as plain text for search engines and screen readers, in reading order: the headline
 * as a heading, each act's headline one level below, the rest as paragraphs. A port of the player's
 * sceneTranscript() (packages/player/src/transcript.ts in the Studio); keep the two in step.
 *
 * @param array  $scene    A parsed scene.
 * @param string $headline 'h1' | 'h2' | 'h3' | 'p' (the scene's own setting when empty).
 * @return array List of array( 'level' => 0-6, 'text' => string ); empty for a decorative scene.
 */
function upw_studio_scene_transcript_items( array $scene, $headline = '' ) {
	$t = isset( $scene['transcript'] ) && is_array( $scene['transcript'] ) ? $scene['transcript'] : array();
	if ( ! empty( $t['decorative'] ) ) {
		return array();
	}
	$levels = array( 'h1', 'h2', 'h3', 'p' );
	if ( ! in_array( $headline, $levels, true ) ) {
		$headline = isset( $t['headline'] ) && in_array( $t['headline'], $levels, true ) ? $t['headline'] : 'h2';
	}
	$top   = 'p' === $headline ? 0 : (int) substr( $headline, 1 );
	$clean = function ( $s ) {
		return trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	};
	$num   = function ( $v ) {
		return is_numeric( $v ) ? (float) $v : 0.0;
	};

	// When a layer first shows: its start, or its first entrance clip; a group, when its first layer does.
	$appears = function ( array $l, $offset ) use ( &$appears, $num ) {
		$own = $num( isset( $l['start'] ) ? $l['start'] : 0 );
		if ( isset( $l['type'] ) && 'group' === $l['type'] && ! empty( $l['layers'] ) && is_array( $l['layers'] ) ) {
			$times = array();
			foreach ( $l['layers'] as $child ) {
				if ( is_array( $child ) ) {
					$times[] = $appears( $child, $offset + $own );
				}
			}
			if ( $times ) {
				return min( $times );
			}
		}
		$ins = array();
		foreach ( ( isset( $l['clips'] ) && is_array( $l['clips'] ) ? $l['clips'] : array() ) as $clip ) {
			if ( isset( $clip['params']['direction'] ) && 'out' === $clip['params']['direction'] ) {
				continue;
			}
			$ins[] = $num( isset( $clip['start'] ) ? $clip['start'] : 0 );
		}
		return $offset + max( $own, $ins ? min( $ins ) : $own );
	};
	// Every text inside a layer, in order (a linked group reads as one link).
	$words_in = function ( array $l ) use ( &$words_in, $clean ) {
		$type = isset( $l['type'] ) ? $l['type'] : '';
		if ( 'text' === $type ) {
			return $clean( isset( $l['text'] ) ? $l['text'] : '' );
		}
		if ( 'model' === $type && isset( $l['model']['kind'] ) && 'text' === $l['model']['kind'] ) {
			return $clean( isset( $l['model']['text'] ) ? $l['model']['text'] : '' );
		}
		if ( 'image' === $type ) {
			return $clean( isset( $l['alt'] ) ? $l['alt'] : '' );
		}
		if ( 'group' === $type && isset( $l['layers'] ) && is_array( $l['layers'] ) ) {
			$parts = array();
			foreach ( $l['layers'] as $child ) {
				$w = is_array( $child ) ? $words_in( $child ) : '';
				if ( '' !== $w ) {
					$parts[] = $w;
				}
			}
			return $clean( implode( ' ', $parts ) );
		}
		return '';
	};

	// Every text layer (and 3D text), with when it appears and which top-level container (act) it is in.
	// A linked layer is one entry: the link, never part of a heading.
	$entries = array();
	$walk    = function ( array $list, $offset, $container ) use ( &$walk, &$entries, $clean, $num, $appears, $words_in ) {
		foreach ( array_values( $list ) as $i => $l ) {
			if ( ! is_array( $l ) ) {
				continue;
			}
			$type = isset( $l['type'] ) ? $l['type'] : '';
			$c    = $container < 0 ? ( 'group' === $type ? $i : -1 ) : $container;
			$own  = $num( isset( $l['start'] ) ? $l['start'] : 0 );
			$at   = $appears( $l, $offset );
			$box  = isset( $l['box'] ) && is_array( $l['box'] ) ? $l['box'] : array();
			$y    = $num( isset( $box['y'] ) ? $box['y'] : 0 );
			$x    = $num( isset( $box['x'] ) ? $box['x'] : 0 );
			$link = upw_studio_scene_link( isset( $l['link'] ) ? $l['link'] : null );
			if ( $link ) {
				$label     = $clean( isset( $l['link']['label'] ) ? $l['link']['label'] : '' );
				$text      = '' !== $label ? $label : $words_in( $l );
				$entries[] = array( 'text' => '' !== $text ? $text : $link['href'], 'size' => 0.0, 'at' => $at, 'y' => $y, 'x' => $x, 'container' => $c, 'model' => false, 'link' => $link, 'layer' => isset( $l['id'] ) ? (string) $l['id'] : '' );
				continue;
			}
			if ( 'text' === $type && '' !== $clean( isset( $l['text'] ) ? $l['text'] : '' ) ) {
				$entries[] = array( 'text' => $clean( $l['text'] ), 'size' => $num( isset( $l['style']['fontSize'] ) ? $l['style']['fontSize'] : 0 ), 'at' => $at, 'y' => $y, 'x' => $x, 'container' => $c, 'model' => false );
			}
			if ( 'model' === $type && isset( $l['model']['kind'] ) && 'text' === $l['model']['kind'] && '' !== $clean( isset( $l['model']['text'] ) ? $l['model']['text'] : '' ) ) {
				$entries[] = array( 'text' => $clean( $l['model']['text'] ), 'size' => 0.0, 'at' => $at, 'y' => $y, 'x' => $x, 'container' => $c, 'model' => true );
			}
			if ( 'group' === $type && isset( $l['layers'] ) && is_array( $l['layers'] ) ) {
				$walk( $l['layers'], $offset + $own, $c );
			}
		}
	};
	$walk( isset( $scene['layers'] ) && is_array( $scene['layers'] ) ? $scene['layers'] : array(), 0.0, -1 );
	if ( ! $entries ) {
		return array();
	}

	// Sizes: the median text size, and the biggest per container; 3D text counts as its container's headline.
	$flat = array();
	foreach ( $entries as $e ) {
		if ( ! $e['model'] && empty( $e['link'] ) ) {
			$flat[] = $e['size'];
		}
	}
	sort( $flat );
	$median = $flat ? $flat[ (int) floor( count( $flat ) / 2 ) ] : 1.0;
	$max_in = array();
	foreach ( $entries as $e ) {
		if ( ! $e['model'] && empty( $e['link'] ) ) {
			$max_in[ $e['container'] ] = max( isset( $max_in[ $e['container'] ] ) ? $max_in[ $e['container'] ] : 0.0, $e['size'] );
		}
	}
	foreach ( $entries as $k => $e ) {
		if ( $e['model'] ) {
			$entries[ $k ]['size']     = max( isset( $max_in[ $e['container'] ] ) ? $max_in[ $e['container'] ] : 0.0, $median * 1.5 );
			$max_in[ $e['container'] ] = $entries[ $k ]['size'];
		}
	}

	// By time, then top to bottom, then left to right; ties keep their order (as the player's stable sort).
	$keys = array_keys( $entries );
	usort( $keys, function ( $a, $b ) use ( $entries ) {
		foreach ( array( 'at', 'y', 'x' ) as $f ) {
			if ( $entries[ $a ][ $f ] < $entries[ $b ][ $f ] ) {
				return -1;
			}
			if ( $entries[ $a ][ $f ] > $entries[ $b ][ $f ] ) {
				return 1;
			}
		}
		return $a - $b;
	} );
	$sorted = array();
	foreach ( $keys as $k ) {
		$sorted[] = $entries[ $k ];
	}
	$entries = $sorted;

	$scene_max  = $max_in ? max( $max_in ) : 0.0;
	$scene_head = -2;
	foreach ( $entries as $e ) {
		if ( empty( $e['link'] ) && $max_in[ $e['container'] ] >= $scene_max ) {
			$scene_head = $e['container'];
			break;
		}
	}
	$is_big     = function ( $e ) use ( $max_in, $median, $scene_head ) {
		return empty( $e['link'] ) && $e['size'] >= $max_in[ $e['container'] ] * 0.75 && ( $e['container'] === $scene_head || $e['size'] >= $median * 1.4 );
	};
	$is_display = function ( $e ) use ( $max_in, $median ) {
		return empty( $e['link'] ) && $e['size'] >= $max_in[ $e['container'] ] * 0.3 && $e['size'] >= $median * 1.4;
	};

	$items = array();
	$seen  = array();
	$n     = count( $entries );
	for ( $i = 0; $i < $n; $i++ ) {
		$e = $entries[ $i ];
		if ( $is_display( $e ) || $is_big( $e ) ) {
			// A run of display lines in one container reads as one heading when it holds the headline.
			$j = $i;
			while ( $j + 1 < $n && $entries[ $j + 1 ]['container'] === $e['container'] && ( $is_display( $entries[ $j + 1 ] ) || $is_big( $entries[ $j + 1 ] ) ) ) {
				$j++;
			}
			$run     = array_slice( $entries, $i, $j - $i + 1 );
			$has_big = false;
			foreach ( $run as $r ) {
				$has_big = $has_big || $is_big( $r );
			}
			if ( $top && $has_big ) {
				$text = implode( ' ', array_map( function ( $r ) {
					return $r['text'];
				}, $run ) );
				if ( ! isset( $seen[ $text ] ) ) {
					$seen[ $text ] = true;
					$items[]       = array( 'level' => $e['container'] === $scene_head ? $top : min( 6, $top + 1 ), 'text' => $text );
				}
				$i = $j;
				continue;
			}
		}
		if ( ! empty( $e['link'] ) ) {
			$items[] = array( 'level' => 0, 'text' => $e['text'], 'link' => $e['link'], 'layer' => $e['layer'] );
			continue;
		}
		if ( isset( $seen[ $e['text'] ] ) ) {
			continue;
		}
		$seen[ $e['text'] ] = true;
		$items[]            = array( 'level' => 0, 'text' => $e['text'] );
	}
	return $items;
}

/**
 * The transcript as a visually hidden block (the player keeps it and hides the animated copy from
 * screen readers). Empty for a decorative scene or one without text.
 *
 * @param array  $scene
 * @param string $headline See upw_studio_scene_transcript_items().
 * @return string HTML.
 */
function upw_studio_scene_transcript_html( array $scene, $headline = '' ) {
	$items = upw_studio_scene_transcript_items( $scene, $headline );
	if ( ! $items ) {
		return '';
	}
	$html = '';
	foreach ( $items as $item ) {
		if ( ! empty( $item['link'] ) ) {
			// The real, focusable link; focusing it rings its layer on the stage.
			$tab   = ! empty( $item['link']['newTab'] ) ? ' target="_blank" rel="noopener"' : '';
			$html .= '<p><a href="' . esc_url( $item['link']['href'] ) . '" data-upw-link="' . esc_attr( $item['layer'] ) . '"' . $tab . '>' . esc_html( $item['text'] ) . '</a></p>';
			continue;
		}
		$tag   = $item['level'] ? 'h' . (int) $item['level'] : 'p';
		$html .= '<' . $tag . '>' . esc_html( $item['text'] ) . '</' . $tag . '>';
	}
	$hidden = 'position:absolute;width:1px;height:1px;margin:-1px;padding:0;border:0;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap';
	return '<div class="upw-scene-text" style="' . esc_attr( $hidden ) . '">' . $html . '</div>';
}

/** The builder buttons + live summary under the Scene field (rendered by an `html` option). */
function upw_studio_scene_tools_html() {
	return '<div class="upw-studio-tools" data-studio="' . esc_attr( upw_studio_scene_studio_url() ) . '">'
		. '<div class="upw-studio-tools__row">'
		. '<button type="button" class="button button-primary upw-studio-open">' . esc_html__( 'Open in Kinetic Scenes', 'fw' ) . '</button>'
		. '<a class="upw-studio-new" href="' . esc_url( upw_studio_scene_studio_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open the Studio in a new tab', 'fw' ) . '</a>'
		. '</div>'
		. '<p class="upw-studio-status" role="status" aria-live="polite"></p>'
		. '<p class="upw-studio-hint">' . esc_html__( 'The Studio opens in a new window with this scene loaded. Click “Save to page” there to bring your changes back, then update the page.', 'fw' ) . '</p>'
		. '</div>';
}

class FW_Shortcode_Studio_Scene extends FW_Shortcode {

	public function _init() {
		// The builder's edit window: the round-trip script, loaded wherever shortcode admin scripts load.
		add_action( 'fw:ext:shortcodes:enqueue-shortcodes-admin-scripts', array( $this, '_action_admin_scripts' ) );
	}

	public function _action_admin_scripts() {
		$ext = fw_ext( 'animation-engine' );
		if ( ! $ext ) {
			return;
		}
		$base = $ext->get_declared_URI( '/shortcodes/studio-scene/static' );
		$dir  = __DIR__ . '/static';
		$ver  = $ext->manifest->get_version();
		$jsv  = file_exists( $dir . '/js/studio-scene-admin.js' ) ? $ver . '.' . filemtime( $dir . '/js/studio-scene-admin.js' ) : $ver;
		$cssv = file_exists( $dir . '/css/studio-scene-admin.css' ) ? $ver . '.' . filemtime( $dir . '/css/studio-scene-admin.css' ) : $ver;

		wp_enqueue_style( 'fw-studio-scene-admin', $base . '/css/studio-scene-admin.css', array(), $cssv );
		wp_enqueue_script( 'fw-studio-scene-admin', $base . '/js/studio-scene-admin.js', array( 'jquery' ), $jsv, true );
		wp_localize_script( 'fw-studio-scene-admin', 'upwStudioScene', array(
			'studioUrl' => upw_studio_scene_studio_url(),
			'i18n'      => array(
				'empty'       => __( 'No scene yet. Paste one above, or open the Studio to make one.', 'fw' ),
				'invalid'     => __( 'This isn’t a scene the player understands. Paste a scene file or the Studio’s embed code.', 'fw' ),
				/* translators: 1: scene title, 2: number of layers, 3: length in seconds */
				'summary'     => __( '“%1$s”: %2$s layers, %3$s s', 'fw' ),
				'untitled'    => __( 'Untitled scene', 'fw' ),
				'waiting'     => __( 'Opening the Studio…', 'fw' ),
				'connected'   => __( 'The Studio is open with this scene. Click “Save to page” there to bring changes back.', 'fw' ),
				'saved'       => __( 'Scene updated from the Studio. Update the page to keep it.', 'fw' ),
				'blocked'     => __( 'The browser blocked the Studio window. Allow pop-ups for this site, then try again.', 'fw' ),
			),
		) );
	}
}
