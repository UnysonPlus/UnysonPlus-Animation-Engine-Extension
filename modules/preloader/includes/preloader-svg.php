<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Preloader module: an SVG logo printed inline, for the Draw and Letter-by-letter reveals.
 *
 * The reveals are CSS that runs from the first paint, so the logo's shapes must be in the page, not in an <img>.
 * The uploaded file is read once, cleaned to a short allowlist (no scripts, event attributes, outside links,
 * foreignObject, images or animation elements), its ids prefixed and its <style> rules scoped to the logo so
 * nothing leaks into the page, and each drawable shape marked: pathLength="1" (so the outline draws with no
 * measuring) and --i (its place, for the letter stagger). The result is cached per file and change time.
 */

if ( ! function_exists( 'upw_preloader_inline_svg' ) ) :
	/**
	 * @param string $url  The uploaded SVG's URL.
	 * @param int    $maxw Box the logo fits in (CSS px).
	 * @param int    $maxh
	 * @return string The <svg> markup, or '' when the file cannot be used (then the <img> fades in instead).
	 */
	function upw_preloader_inline_svg( $url, $maxw = 170, $maxh = 92 ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return '';
		}
		$path = function_exists( 'upw_preloader_local_path' ) ? upw_preloader_local_path( $url ) : '';
		if ( '' === $path || 'svg' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) || filesize( $path ) > 300 * 1024 ) {
			return '';
		}
		$key    = 'upw_pl_svg_' . md5( $path . '|' . filemtime( $path ) . '|' . $maxw . 'x' . $maxh . '|3' );
		$cached = get_transient( $key );
		if ( is_string( $cached ) ) {
			return $cached;
		}
		$out = upw_preloader_build_svg( (string) file_get_contents( $path ), $maxw, $maxh );
		set_transient( $key, $out, WEEK_IN_SECONDS );
		return $out;
	}
endif;

if ( ! function_exists( 'upw_preloader_build_svg' ) ) :
	function upw_preloader_build_svg( $src, $maxw, $maxh ) {
		if ( '' === trim( $src ) || preg_match( '~<!ENTITY|<!DOCTYPE~i', $src ) ) {
			return ''; // No DTDs: nothing for an entity to expand into.
		}
		$prev = libxml_use_internal_errors( true );
		$doc  = new DOMDocument();
		$ok   = $doc->loadXML( $src, LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		if ( ! $ok || ! $doc->documentElement || 'svg' !== strtolower( $doc->documentElement->localName ) ) {
			return '';
		}
		$svg = $doc->documentElement;

		$allowed = array( 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient',
			'radialgradient', 'stop', 'clippath', 'mask', 'use', 'symbol', 'style', 'text', 'tspan', 'title', 'desc' );
		$shapes  = array( 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' );
		$pfx     = 'upwpl-';

		// 1) Drop every element off the list, and every unsafe attribute.
		$walk = function ( DOMElement $n ) use ( &$walk, $allowed ) {
			for ( $c = $n->firstChild; $c; ) {
				$next = $c->nextSibling;
				if ( XML_ELEMENT_NODE === $c->nodeType ) {
					if ( ! in_array( strtolower( $c->localName ), $allowed, true ) ) {
						$n->removeChild( $c );
					} else {
						$walk( $c );
					}
				} elseif ( XML_PI_NODE === $c->nodeType || XML_COMMENT_NODE === $c->nodeType ) {
					$n->removeChild( $c );
				}
				$c = $next;
			}
			$drop = array();
			foreach ( $n->attributes as $a ) {
				$name = strtolower( $a->nodeName );
				$val  = (string) $a->nodeValue;
				if ( 0 === strpos( $name, 'on' ) || preg_match( '~javascript:|expression\s*\(|@import~i', $val ) ) {
					$drop[] = $a->nodeName;
				} elseif ( ( 'href' === $name || 'xlink:href' === $name ) && 0 !== strpos( $val, '#' ) ) {
					$drop[] = $a->nodeName; // Only links inside the logo (a <use> of its own shape).
				} elseif ( preg_match( '~url\(\s*[\'"]?\s*(?!#)~i', $val ) ) {
					$drop[] = $a->nodeName; // url() only to the logo's own gradients, clips and masks.
				}
			}
			foreach ( $drop as $d ) { $n->removeAttribute( $d ); }
		};
		$walk( $svg );

		// 2) Prefix every id (and the references to it), so two logos on a page, or the page's own ids, never clash.
		$xp  = new DOMXPath( $doc );
		$ids = array();
		foreach ( $xp->query( '//*[@id]' ) as $e ) {
			$old = $e->getAttribute( 'id' );
			$ids[ $old ] = $pfx . preg_replace( '~[^A-Za-z0-9_-]~', '', $old );
			$e->setAttribute( 'id', $ids[ $old ] );
		}
		$fix = function ( $v ) use ( $ids ) {
			return preg_replace_callback( '~(url\(\s*[\'"]?#|^#)([^\'")\s]+)~', function ( $m ) use ( $ids ) {
				return $m[1] . ( isset( $ids[ $m[2] ] ) ? $ids[ $m[2] ] : $m[2] );
			}, $v );
		};
		foreach ( $xp->query( '//*' ) as $e ) {
			foreach ( $e->attributes as $a ) {
				if ( false !== strpos( (string) $a->value, '#' ) ) { $a->value = $fix( (string) $a->value ); }
			}
		}

		// 3) Scope <style> rules to this logo: ".cls-1{fill:#c00}" becomes ".upw-pl-svg .cls-1{fill:#c00}".
		foreach ( iterator_to_array( $xp->query( '//*[local-name()="style"]' ) ) as $st ) {
			$css = preg_replace( '~/\*.*?\*/~s', '', (string) $st->textContent );
			$css = preg_replace( '~@[^{;]*;~', '', $css );
			$css = $fix( preg_replace( '~url\(\s*[\'"]?\s*#~', 'url(#', $css ) );
			if ( preg_match( '~url\(\s*[\'"]?\s*(?!#)|expression|javascript:|<~i', $css ) ) {
				$st->parentNode->removeChild( $st );
				continue;
			}
			$scoped = '';
			if ( preg_match_all( '~([^{}]+)\{([^{}]*)\}~', $css, $mm, PREG_SET_ORDER ) ) {
				foreach ( $mm as $r ) {
					$sel = trim( $r[1] );
					if ( '' === $sel || '@' === $sel[0] ) { continue; }
					$parts = array_map( function ( $x ) { return '.upw-pl-svg ' . trim( $x ); }, explode( ',', $sel ) );
					$scoped .= implode( ',', $parts ) . '{' . $r[2] . '}';
				}
			}
			while ( $st->firstChild ) { $st->removeChild( $st->firstChild ); }
			$st->appendChild( $doc->createTextNode( $scoped ) );
		}

		// 4) Mark the drawable shapes (not the ones inside defs, clips, masks or symbols).
		$i = 0;
		foreach ( $xp->query( '//*' ) as $e ) {
			$ln = strtolower( $e->localName );
			if ( ! in_array( $ln, $shapes, true ) && 'text' !== $ln ) { continue; }
			for ( $p = $e->parentNode, $hidden = false; $p && $p !== $svg; $p = $p->parentNode ) {
				if ( in_array( strtolower( $p->localName ), array( 'defs', 'clippath', 'mask', 'symbol' ), true ) ) { $hidden = true; break; }
			}
			if ( $hidden ) { continue; }
			$cls = trim( $e->getAttribute( 'class' ) . ' upw-pl-l' );
			if ( 'text' !== $ln ) {
				$e->setAttribute( 'pathLength', '1' );
				$st = $e->getAttribute( 'stroke' );
				$cls .= ( '' !== $st && 'none' !== strtolower( $st ) ) ? ' upw-pl-sh upw-pl-sh--own' : ' upw-pl-sh';
			}
			$e->setAttribute( 'class', $cls );
			$e->setAttribute( 'style', rtrim( $e->getAttribute( 'style' ), '; ' ) . ( '' !== $e->getAttribute( 'style' ) ? ';' : '' ) . '--i:' . $i );
			$i++;
		}
		if ( 0 === $i ) {
			return '';
		}

		// 5) Size it into the logo box from its viewBox (or width / height), and hide it from screen readers.
		$vb = preg_split( '~[\s,]+~', trim( $svg->getAttribute( 'viewBox' ) ) );
		if ( 4 !== count( $vb ) || (float) $vb[2] <= 0 || (float) $vb[3] <= 0 ) {
			$w = (float) $svg->getAttribute( 'width' );
			$h = (float) $svg->getAttribute( 'height' );
			if ( $w <= 0 || $h <= 0 ) { return ''; }
			$vb = array( 0, 0, $w, $h );
			$svg->setAttribute( 'viewBox', '0 0 ' . $w . ' ' . $h );
		}
		$ratio = (float) $vb[2] / (float) $vb[3];
		if ( $ratio > $maxw / $maxh ) { $w = $maxw; $h = $maxw / $ratio; } else { $h = $maxh; $w = $maxh * $ratio; }
		$svg->setAttribute( 'width', (string) round( $w, 1 ) );
		$svg->setAttribute( 'height', (string) round( $h, 1 ) );
		$svg->setAttribute( 'class', 'upw-pl-logo upw-pl-svg' );
		$svg->setAttribute( 'aria-hidden', 'true' );
		$svg->setAttribute( 'focusable', 'false' );
		// The drawn outline's width in the logo's own units, so it shows about 1.5px on screen. (Not vector-effect:
		// non-scaling-stroke, which makes Chrome ignore pathLength and draws the outline whole from the start.)
		$sw = 1.5 * (float) $vb[2] / max( 1, $w );
		$svg->setAttribute( 'style', '--n1:' . max( 1, $i - 1 ) . ';--pl-sw:' . round( $sw, 3 ) . 'px' );
		$svg->removeAttribute( 'x' );
		$svg->removeAttribute( 'y' );

		$xml = $doc->saveXML( $svg );
		return is_string( $xml ) ? $xml : '';
	}
endif;

if ( ! function_exists( 'upw_preloader_svg_img_size' ) ) :
	/**
	 * The size an SVG logo shown in an <img> takes in the logo box. An SVG with a viewBox but no width / height has
	 * no size of its own, so as an <img> it would collapse to nothing; this gives it one from its viewBox.
	 *
	 * @return string ' style="width:…;height:…"', or '' when the file has its own size or cannot be read.
	 */
	function upw_preloader_svg_img_size( $url, $maxw = 170, $maxh = 92 ) {
		$path = function_exists( 'upw_preloader_local_path' ) ? upw_preloader_local_path( $url ) : '';
		if ( '' === $path || 'svg' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
			return '';
		}
		$fh   = fopen( $path, 'rb' );
		$head = $fh ? (string) fread( $fh, 4096 ) : '';
		if ( $fh ) { fclose( $fh ); }
		if ( ! preg_match( '~<svg\b[^>]*>~is', $head, $m ) ) {
			return '';
		}
		$tag = $m[0];
		if ( preg_match( '~\swidth\s*=\s*["\']\s*[\d.]+(px)?\s*["\']~i', $tag ) && preg_match( '~\sheight\s*=\s*["\']\s*[\d.]+(px)?\s*["\']~i', $tag ) ) {
			return ''; // It has a size of its own; the CSS limits it.
		}
		if ( ! preg_match( '~viewBox\s*=\s*["\']([^"\']+)["\']~i', $tag, $v ) ) {
			return '';
		}
		$vb = preg_split( '~[\s,]+~', trim( $v[1] ) );
		if ( 4 !== count( $vb ) || (float) $vb[2] <= 0 || (float) $vb[3] <= 0 ) {
			return '';
		}
		$ratio = (float) $vb[2] / (float) $vb[3];
		if ( $ratio > $maxw / $maxh ) { $w = $maxw; $h = $maxw / $ratio; } else { $h = $maxh; $w = $maxh * $ratio; }
		// Inline, so the logo rule's width / height: auto cannot undo it.
		return ' style="width:' . round( $w ) . 'px;height:' . round( $h ) . 'px"';
	}
endif;
