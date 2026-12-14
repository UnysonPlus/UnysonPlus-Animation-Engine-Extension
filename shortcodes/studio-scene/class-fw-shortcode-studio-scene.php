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
 * The scene's place on the page: an empty stage of the size the player will draw, so the content below does not jump
 * when the player starts (and the first paint is already laid out). The player replaces it. The sizes are the same
 * rules as the player's own stylesheet; the layout (breakpoint) is guessed from the window's width, which the player
 * corrects for a narrower block before it is scrolled to.
 *
 * @param array $scene
 * @return string HTML.
 */
function upw_studio_scene_place_html( array $scene, $still = '' ) {
	$stage   = isset( $scene['stage'] ) && is_array( $scene['stage'] ) ? $scene['stage'] : array();
	$trigger = isset( $scene['playback']['trigger'] ) ? $scene['playback']['trigger'] : 'view';
	// Without a shape to hold, a still picture still gets a place of its own, at its natural shape.
	$bare = '' !== $still ? '<div class="upw-scene upw-place upw-place-bare">' . $still . '</div>' : '';
	if ( 'scroll' === $trigger ) {
		return $bare; // its height is the length of the scroll, which the player works out
	}
	$mode = isset( $stage['heightMode'] ) && in_array( $stage['heightMode'], array( 'ratio', 'ratio-capped', 'fill' ), true ) ? $stage['heightMode'] : 'ratio-capped';

	$bps = array();
	foreach ( isset( $stage['breakpoints'] ) && is_array( $stage['breakpoints'] ) ? $stage['breakpoints'] : array() as $bp ) {
		// A layout chosen by the window's shape (an ultrawide one) is left to the player.
		if ( ! is_array( $bp ) || isset( $bp['minRatio'] ) || empty( $bp['aspect'][0] ) || empty( $bp['aspect'][1] ) ) {
			continue;
		}
		$w = (float) $bp['aspect'][0];
		$h = (float) $bp['aspect'][1];
		if ( $w > 0 && $h > 0 ) {
			$bps[ isset( $bp['minWidth'] ) ? max( 0, (int) $bp['minWidth'] ) : 0 ] = array( $w . '/' . $h, round( $w / $h, 5 ) );
		}
	}
	if ( ! $bps ) {
		return $bare;
	}
	ksort( $bps );

	static $count = 0;
	$count++;
	$css = '';
	if ( 1 === $count ) {
		$tall = 'calc(100vh - var(--upw-offset) - var(--upw-offset-extra,0px))';
		$css  = '[data-upw-scene]{display:block;width:100%;min-width:0;align-self:stretch;max-width:100%}'
			. '.upw-place{width:100%}.upw-place>.upw-stage{width:100%;aspect-ratio:var(--upw-ar)}'
			. '.upw-place[data-mode="ratio-capped"]>.upw-stage{max-height:' . $tall . ';max-height:' . str_replace( '100vh', '100svh', $tall ) . '}'
			. '.upw-place[data-mode="fill"]>.upw-stage{aspect-ratio:auto;height:' . $tall . ';height:' . str_replace( '100vh', '100svh', $tall ) . '}'
			. 'body.admin-bar .upw-place{--upw-offset-extra:32px}@media screen and (max-width:782px){body.admin-bar .upw-place{--upw-offset-extra:46px}}'
			// A still picture sits in a box of the scene's shape, fitted into the stage the way the player fits the
			// scene (contain: all of it shows; cover: it fills and the edges are cut), with the scene's links over it.
			. '.upw-place>.upw-stage:has(>.upw-still-box){container-type:size;display:flex;align-items:center;justify-content:center;overflow:hidden}'
			. '.upw-still-box{position:relative;flex:none;aspect-ratio:var(--upw-ar);width:max(100cqw,calc(100cqh * var(--upw-arn)))}'
			. '.upw-place[data-fit="contain"] .upw-still-box{width:min(100cqw,calc(100cqh * var(--upw-arn)))}'
			. '.upw-still-box>picture,.upw-still-box>img{position:absolute;inset:0}'
			. '.upw-still-link{position:absolute;display:none;border-radius:4px}';
	}
	$sel   = '.upw-place.upw-place-' . $count; // above the player's own default for --upw-ar
	$first = true;
	$i     = 0;
	foreach ( $bps as $min => $ratio ) {
		$rule = $sel . '{--upw-ar:' . $ratio[0] . ';--upw-arn:' . $ratio[1] . '}'
			. ( $first ? '' : $sel . ' .upw-still-link{display:none}' )
			. $sel . ' .upw-sl-' . $i . '{display:block}';
		$css .= $first ? $rule : '@media (min-width:' . $min . 'px){' . $rule . '}';
		$first = false;
		$i++;
	}

	// The scene's links over the still picture, where its buttons are drawn, per layout: a picture of a button is
	// still a button. Hidden from screen readers and the keyboard: the transcript already carries every link.
	if ( '' !== $still ) {
		$links = '';
		foreach ( upw_studio_scene_still_links( $scene ) as $k => $layout ) {
			foreach ( $layout['links'] as $l ) {
				$links .= '<a class="upw-still-link upw-sl-' . (int) $k . '" href="' . esc_url( $l['href'] ) . '"'
					. ( $l['newTab'] ? ' target="_blank" rel="noopener"' : '' )
					. ' tabindex="-1" aria-hidden="true" title="' . esc_attr( $l['label'] ) . '"'
					. ' style="left:' . $l['x'] . '%;top:' . $l['y'] . '%;width:' . $l['w'] . '%;height:' . $l['h'] . '%"></a>';
			}
		}
		$still = '<div class="upw-still-box">' . $still . $links . '</div>';
	}
	$fit = isset( $stage['fit'] ) && 'contain' === $stage['fit'] ? 'contain' : 'cover';
	$offset = isset( $stage['heightOffset'] ) ? max( 0, (int) $stage['heightOffset'] ) : 0;

	// The stage's own background, when it has a plain one (a colour or a gradient, never an address).
	$bg = isset( $stage['background'] ) && is_string( $stage['background'] ) && ! preg_match( '#[;{}<>"\\\\]|url\s*\(#i', $stage['background'] ) ? trim( $stage['background'] ) : '';

	return '<style>' . $css . '</style>'
		. '<div class="upw-scene upw-place upw-place-' . $count . '" data-mode="' . esc_attr( $mode ) . '" data-fit="' . $fit . '" style="--upw-offset:' . $offset . 'px">'
		. '<div class="upw-stage"' . ( '' !== $bg ? ' style="background:' . esc_attr( $bg ) . '"' : '' ) . '>' . $still . '</div></div>';
}

/**
 * The scene's layouts chosen by width (not by shape), narrowest first: array( minWidth => array( id, w, h ) ).
 *
 * @param array $scene
 * @return array
 */
function upw_studio_scene_width_layouts( array $scene ) {
	$out = array();
	$bps = isset( $scene['stage']['breakpoints'] ) && is_array( $scene['stage']['breakpoints'] ) ? $scene['stage']['breakpoints'] : array();
	foreach ( $bps as $bp ) {
		if ( ! is_array( $bp ) || isset( $bp['minRatio'] ) || empty( $bp['aspect'][0] ) || empty( $bp['aspect'][1] ) ) {
			continue;
		}
		$min = isset( $bp['minWidth'] ) ? max( 0, (int) $bp['minWidth'] ) : 0;
		if ( ! isset( $out[ $min ] ) ) {
			$out[ $min ] = array( 'id' => isset( $bp['id'] ) ? (string) $bp['id'] : '', 'w' => (float) $bp['aspect'][0], 'h' => (float) $bp['aspect'][1] );
		}
	}
	ksort( $out );
	return $out;
}

/**
 * The widest window, in pixels, that counts as a phone for this scene: the width below the scene's second layout
 * (so the phone picture and the phone layout always switch together), or 767 for a scene with one layout.
 *
 * @param array $scene
 * @return int
 */
function upw_studio_scene_phone_width( array $scene ) {
	$mins = array_keys( upw_studio_scene_width_layouts( $scene ) );
	$max  = count( $mins ) > 1 && $mins[1] > 1 ? $mins[1] - 1 : 767;
	/** Filters the widest screen, in pixels, that counts as a phone for the Kinetic Scene's phone options. */
	return max( 0, (int) apply_filters( 'fw_studio_scene_phone_width', $max, $scene ) );
}

/**
 * Where the scene's links sit in its still frame (playback.posterTime), per layout, so the still picture can carry
 * them: a picture of a button should still be a button. Each linked layer's area is the box around its sized parts
 * (shapes and pictures with a width and a height) in that layout; a link without one (bare words), and a layer pinned
 * to the stage (`pin: "stage"`), are left to the scene's transcript, which always carries every link.
 *
 * @param array $scene
 * @return array List of array( 'min' => minWidth, 'links' => array( array( href, newTab, label, x, y, w, h ) ) ), in %.
 */
function upw_studio_scene_still_links( array $scene ) {
	$layouts = upw_studio_scene_width_layouts( $scene );
	$at      = isset( $scene['playback']['posterTime'] ) && is_numeric( $scene['playback']['posterTime'] ) ? (float) $scene['playback']['posterTime'] : null;
	if ( null === $at ) {
		$at = isset( $scene['duration'] ) && is_numeric( $scene['duration'] ) ? (float) $scene['duration'] : 0.0;
	}
	$out = array();
	foreach ( $layouts as $min => $layout ) {
		$stage_ratio = $layout['w'] / $layout['h']; // stage width / height
		$id          = $layout['id'];
		// The layer's box (and hidden flag) in this layout.
		$box_of = function ( array $l ) use ( $id ) {
			$box    = isset( $l['box'] ) && is_array( $l['box'] ) ? $l['box'] : array();
			$hidden = ! empty( $l['hidden'] );
			if ( '' !== $id && isset( $l['overrides'][ $id ] ) && is_array( $l['overrides'][ $id ] ) ) {
				$o = $l['overrides'][ $id ];
				if ( isset( $o['box'] ) && is_array( $o['box'] ) ) {
					$box = array_merge( $box, $o['box'] );
				}
				if ( isset( $o['hidden'] ) ) {
					$hidden = (bool) $o['hidden'];
				}
			}
			return array( $box, $hidden );
		};
		// The box around a layer's sized parts at time $t on its parent's clock, or null.
		$area = function ( array $l, $t ) use ( &$area, $box_of, $stage_ratio ) {
			list( $box, $hidden ) = $box_of( $l );
			$start = isset( $l['start'] ) && is_numeric( $l['start'] ) ? (float) $l['start'] : 0.0;
			if ( $hidden || ( isset( $l['pin'] ) && 'stage' === $l['pin'] ) || $t < $start || ( isset( $l['end'] ) && is_numeric( $l['end'] ) && $t > (float) $l['end'] ) ) {
				return null;
			}
			if ( isset( $l['type'] ) && 'group' === $l['type'] ) {
				$r = null;
				foreach ( ( isset( $l['layers'] ) && is_array( $l['layers'] ) ? $l['layers'] : array() ) as $child ) {
					$c = is_array( $child ) ? $area( $child, $t - $start ) : null;
					if ( $c ) {
						$r = $r ? array( min( $r[0], $c[0] ), min( $r[1], $c[1] ), max( $r[2], $c[2] ), max( $r[3], $c[3] ) ) : $c;
					}
				}
				return $r;
			}
			if ( ! isset( $box['w'] ) || ! is_numeric( $box['w'] ) ) {
				return null;
			}
			$w = (float) $box['w'];
			if ( isset( $box['h'] ) && is_numeric( $box['h'] ) ) {
				$h = (float) $box['h'];
			} elseif ( isset( $box['ratio'] ) && is_numeric( $box['ratio'] ) && (float) $box['ratio'] > 0 ) {
				$h = $w * $stage_ratio / (float) $box['ratio'];
			} else {
				return null;
			}
			$x      = isset( $box['x'] ) ? (float) $box['x'] : 50.0;
			$y      = isset( $box['y'] ) ? (float) $box['y'] : 50.0;
			$anchor = isset( $box['anchor'] ) ? (string) $box['anchor'] : 'center';
			$left   = false !== strpos( $anchor, 'left' ) ? $x : ( false !== strpos( $anchor, 'right' ) ? $x - $w : $x - $w / 2 );
			$top    = false !== strpos( $anchor, 'top' ) ? $y : ( false !== strpos( $anchor, 'bottom' ) ? $y - $h : $y - $h / 2 );
			return array( $left, $top, $left + $w, $top + $h );
		};
		$links = array();
		$walk  = function ( array $list, $t ) use ( &$walk, &$links, $area ) {
			foreach ( $list as $l ) {
				// A layer pinned to the stage sits by the stage's edge, outside the scene's shape when the stage is
				// taller or wider than it, so it is not in the picture either.
				if ( ! is_array( $l ) || ( isset( $l['pin'] ) && 'stage' === $l['pin'] ) ) {
					continue;
				}
				$link = upw_studio_scene_link( isset( $l['link'] ) ? $l['link'] : null );
				if ( $link ) {
					$r = $area( $l, $t );
					if ( $r ) {
						$r = array( max( 0, $r[0] ), max( 0, $r[1] ), min( 100, $r[2] ), min( 100, $r[3] ) );
						if ( $r[2] > $r[0] && $r[3] > $r[1] ) {
							$links[] = $link + array(
								'label' => isset( $l['link']['label'] ) && is_string( $l['link']['label'] ) ? $l['link']['label'] : ( isset( $l['name'] ) ? (string) $l['name'] : '' ),
								'x'     => round( $r[0], 3 ),
								'y'     => round( $r[1], 3 ),
								'w'     => round( $r[2] - $r[0], 3 ),
								'h'     => round( $r[3] - $r[1], 3 ),
							);
						}
					}
					continue;
				}
				if ( isset( $l['type'] ) && 'group' === $l['type'] && ! empty( $l['layers'] ) && is_array( $l['layers'] ) ) {
					$start = isset( $l['start'] ) && is_numeric( $l['start'] ) ? (float) $l['start'] : 0.0;
					if ( $t >= $start && ! ( isset( $l['end'] ) && is_numeric( $l['end'] ) && $t > (float) $l['end'] ) ) {
						$walk( $l['layers'], $t - $start );
					}
				}
			}
		};
		$walk( isset( $scene['layers'] ) && is_array( $scene['layers'] ) ? $scene['layers'] : array(), $at );
		$out[] = array( 'min' => $min, 'links' => $links );
	}
	return $out;
}

/**
 * The still picture of a scene, as an <img> that fills the scene's place.
 *
 * Shown until the animation starts (when it loads after the page) and instead of it on phones (when set). The
 * first one on a page is fetched at high priority: a scene at the top is usually the largest thing in view, so
 * its picture is what the visitor sees first.
 *
 * A phone picture (the scene's phone shape) is offered to narrow screens through <picture>; with only one of the
 * two, that one is used everywhere. The picture fills a box of the scene's own shape (see upw_studio_scene_place_html()).
 *
 * @param mixed $value The upload option's value ({attachment_id, url}).
 * @param mixed $phone The phone picture's value, same shape.
 * @param int   $max   The widest phone screen (upw_studio_scene_phone_width()).
 * @return string HTML, or '' when there is no picture.
 */
function upw_studio_scene_still_html( $value, $phone = null, $max = 767 ) {
	$pick = static function ( $v ) {
		$id  = is_array( $v ) && ! empty( $v['attachment_id'] ) ? (int) $v['attachment_id'] : 0;
		$url = is_array( $v ) && ! empty( $v['url'] ) ? (string) $v['url'] : '';
		if ( $id && wp_attachment_is_image( $id ) ) {
			$src = wp_get_attachment_image_url( $id, 'full' );
			$url = $src ? $src : $url;
		}
		return array( $id, preg_match( '#^https?://#i', $url ) ? $url : '' );
	};
	list( $id, $url )   = $pick( $value );
	list( $phone_id, $phone_url ) = $pick( $phone );
	if ( ! $id && '' === $url ) {
		if ( '' === $phone_url ) {
			return '';
		}
		$id  = 0;
		$url = $phone_url;
		$phone_url = '';
		$phone_id  = 0;
	}
	$max   = (int) $max;
	static $first = true;
	$attrs = array(
		'class'    => 'upw-still',
		'alt'      => '', // the scene's words are already in its transcript; the picture repeats them
		'decoding' => 'async',
		'style'    => 'display:block;width:100%;height:100%;object-fit:cover',
	);
	if ( $first ) {
		$attrs['fetchpriority'] = 'high';
		$attrs['loading']       = 'eager';
	} else {
		$attrs['loading'] = 'lazy';
	}
	$first = false;
	if ( $id && wp_attachment_is_image( $id ) ) {
		$img = wp_get_attachment_image( $id, 'full', false, $attrs );
	} else {
		$img = '<img src="' . esc_url( $url ) . '"';
		foreach ( $attrs as $k => $v ) {
			$img .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
		$img .= '>';
	}
	if ( '' === $phone_url ) {
		return $img;
	}
	// The phone picture's smaller sizes, so a phone downloads one near its own screen width and not the full
	// file. The picture is never wider than the screen, so "100vw" is what the browser should pick for.
	$phone_set = $phone_id && wp_attachment_is_image( $phone_id ) ? wp_get_attachment_image_srcset( $phone_id, 'full' ) : '';
	$phone_src = $phone_set ? esc_attr( $phone_set ) . '" sizes="100vw' : esc_url( $phone_url );
	return '<picture style="display:block;width:100%;height:100%"><source media="(max-width: ' . $max . 'px)" srcset="' . $phone_src . '">' . $img . '</picture>';
}

/**
 * Note that a scene on this page waits for the loader (false) or mounts as usual (true), and print the loader
 * once, in the footer, before the footer scripts.
 *
 * The loader marks each waiting scene for the player when its time comes (at once, or once the page has loaded,
 * the browser is idle and the scene is within a screen of the window), skips the ones set to a still picture on a
 * phone, and fetches the player only when a scene needs it. When no scene on the page mounts as usual, the player is not enqueued at all, so a phone that
 * shows only still pictures never downloads it.
 *
 * @param bool $immediate
 */
function upw_studio_scene_use_loader( $immediate ) {
	static $hooked = false;
	$GLOBALS['upw_scene_count'] = isset( $GLOBALS['upw_scene_count'] ) ? $GLOBALS['upw_scene_count'] : array( 'now' => 0, 'wait' => 0 );
	$GLOBALS['upw_scene_count'][ $immediate ? 'now' : 'wait' ]++;
	if ( $hooked ) {
		return;
	}
	$hooked = true;
	add_action( 'wp_footer', 'upw_studio_scene_print_loader', 5 );
}

/** @internal Prints the loader (see upw_studio_scene_use_loader()). */
function upw_studio_scene_print_loader() {
	$count = isset( $GLOBALS['upw_scene_count'] ) ? $GLOBALS['upw_scene_count'] : array( 'now' => 0, 'wait' => 0 );
	if ( empty( $count['wait'] ) ) {
		return;
	}
	$scripts = wp_scripts();
	$reg     = isset( $scripts->registered['upw-scene-player'] ) ? $scripts->registered['upw-scene-player'] : null;
	if ( ! $reg ) {
		return;
	}
	// Only waiting scenes: the loader fetches the player itself, when one needs it.
	$inject = empty( $count['now'] );
	if ( $inject ) {
		wp_dequeue_script( 'upw-scene-player' );
	}
	$src = $reg->src;
	if ( $reg->ver ) {
		$src = add_query_arg( 'ver', $reg->ver, $src );
	}
	$ext  = fw_ext( 'animation-engine' );
	$base = $ext ? apply_filters( 'fw_studio_scene_asset_base', $ext->get_declared_URI( '/shortcodes/studio-scene' ) . '/static/js/vendor/' ) : '';

	$js = '(function(){'
		. 'var src=' . wp_json_encode( esc_url_raw( $src ) ) . ',base=' . wp_json_encode( esc_url_raw( $base ) ) . ',inject=' . ( $inject ? 'true' : 'false' ) . ',fetched=false;'
		. 'function phone(el){var m=parseInt(el.getAttribute("data-upw-phone-max"),10);return !!(m>0&&window.matchMedia&&window.matchMedia("(max-width: "+m+"px)").matches);}'
		. 'function run(){if(window.UnysonPlusScene&&window.UnysonPlusScene.autoMount){window.UnysonPlusScene.autoMount(document);return;}'
		. 'if(!inject){window.addEventListener("load",function(){if(window.UnysonPlusScene)window.UnysonPlusScene.autoMount(document);});return;}'
		. 'if(fetched)return;fetched=true;window.UPW_SCENE_ASSET_BASE=window.UPW_SCENE_ASSET_BASE||base;'
		. 'var s=document.createElement("script");s.src=src;s.async=true;document.body.appendChild(s);}'
		. 'function mark(el){el.removeAttribute("data-upw-scene-wait");el.setAttribute("data-upw-scene","");}'
		. 'function list(mode){return Array.prototype.filter.call(document.querySelectorAll("[data-upw-scene-wait=\""+mode+"\"]"),function(el){return !(el.getAttribute("data-upw-phone")==="still"&&phone(el));});}'
		. 'var now=list("now");now.forEach(mark);if(now.length)run();'
		// After the page: each scene waits, too, until it is within a screen of the window, so a scene further
		// down never costs the player to a visitor who does not scroll to it.
		. 'function later(){var els=list("after");if(!els.length)return;'
		. 'if(!("IntersectionObserver" in window)){els.forEach(mark);run();return;}'
		. 'var io=new IntersectionObserver(function(en){var any=false;en.forEach(function(e){if(e.isIntersecting){io.unobserve(e.target);mark(e.target);any=true;}});if(any)run();},{rootMargin:"100% 0px"});'
		. 'els.forEach(function(el){io.observe(el);});}'
		. 'function idle(){if("requestIdleCallback" in window){window.requestIdleCallback(later,{timeout:3000});}else{setTimeout(later,1500);}}'
		. 'if(document.readyState==="complete"){idle();}else{window.addEventListener("load",idle);}'
		. '})();';

	echo '<script id="upw-scene-loader">' . $js . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped values above.
}

/**
 * Preload hints for the pictures in a scene's opening frame.
 *
 * The player draws a scene's pictures, so the browser cannot find them in the page: it learns their
 * addresses only after the player's script has been fetched, parsed and run. When the scene is the first
 * thing on the page, its opening picture is usually the largest thing the visitor sees, and it was being
 * requested seconds late (measured on a phone test: 5.8 s before the request even started). A preload
 * link tells the browser about it while it is still reading the HTML.
 *
 * Only for the FIRST scene on a page (a later one is below the fold and loads as it nears the screen),
 * only for a scene that starts by itself, and only for pictures shown within the first half second.
 *
 * @param array $scene
 * @return string HTML (link elements; valid in the body).
 */
function upw_studio_scene_preload_html( array $scene ) {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done    = true;
	$trigger = isset( $scene['playback']['trigger'] ) ? $scene['playback']['trigger'] : 'view';
	if ( 'view' !== $trigger && 'load' !== $trigger ) {
		return '';
	}
	$found = array();
	$walk  = function ( $layers, $at ) use ( &$walk, &$found ) {
		foreach ( (array) $layers as $layer ) {
			if ( ! is_array( $layer ) || count( $found ) >= 2 ) {
				continue;
			}
			$start = $at + ( isset( $layer['start'] ) ? (float) $layer['start'] : 0 );
			if ( $start > 0.5 || ( isset( $layer['hidden'] ) && $layer['hidden'] ) ) {
				continue;
			}
			if ( isset( $layer['type'], $layer['src'] ) && 'image' === $layer['type'] && is_string( $layer['src'] )
				&& preg_match( '#^https?://[^\s"\'<>]+\.(?:jpe?g|png|webp|avif)(?:\?[^\s"\'<>]*)?$#i', $layer['src'] ) ) {
				$found[ $layer['src'] ] = true;
			}
			if ( ! empty( $layer['layers'] ) && is_array( $layer['layers'] ) ) {
				$walk( $layer['layers'], $start );
			}
		}
	};
	$walk( isset( $scene['layers'] ) ? $scene['layers'] : array(), 0 );

	$html  = '';
	// The scene's own font stylesheet: the player adds it only once its script has run, and holds
	// the first frame until the fonts are in, so the browser otherwise finds it two requests late
	// (page, then player, then stylesheet, then font file). Same address the player will ask for.
	$fonts = isset( $scene['stage']['fonts'] ) && is_array( $scene['stage']['fonts'] ) ? $scene['stage']['fonts'] : array();
	$count = 0;
	foreach ( $fonts as $font ) {
		if ( $count < 2 && is_array( $font ) && ! empty( $font['href'] ) && is_string( $font['href'] )
			&& preg_match( '#^https://[^\s"\'<>]+$#', $font['href'] ) ) {
			$html .= '<link rel="preload" as="style" href="' . esc_url( $font['href'] ) . '">';
			$count++;
		}
	}
	$first = true;
	foreach ( array_keys( $found ) as $src ) {
		$html .= '<link rel="preload" as="image" href="' . esc_url( $src ) . '"' . ( $first ? ' fetchpriority="high"' : '' ) . '>';
		$first = false;
	}
	return $html;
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
	// Headings never skip a level: an act that plays before the scene's headline would open the
	// block one level too deep (an h3 straight after the page's h1), which screen-reader users
	// navigating by heading read as a missing section. The first heading is at most the headline's
	// own level, and each later one at most one deeper than the heading before it.
	$top  = 0;
	foreach ( $items as $item ) {
		if ( $item['level'] && ( ! $top || $item['level'] < $top ) ) {
			$top = (int) $item['level'];
		}
	}
	$prev = $top - 1;
	$html = '';
	foreach ( $items as $item ) {
		if ( $item['level'] ) {
			$item['level'] = min( (int) $item['level'], $prev + 1 );
			$prev          = $item['level'];
		}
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
