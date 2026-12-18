<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Photo Prints — frontend render.
 *
 * Everything is real content in the page: the headline, the names as buttons, the photos, and the back of every print.
 * The places are plain CSS (% of the table), so nothing moves when photo-prints.js starts; the script adds the
 * opening, the turning over and the keyboard. Without JavaScript the prints stand in a grid with their notes below.
 *
 * @var array $atts
 */

$css = function ( $v ) {
	return function_exists( 'sc_color_to_css' ) ? (string) sc_color_to_css( $v, '' ) : ( is_string( $v ) ? $v : '' );
};
$num = function ( $k, $default, $min, $max ) use ( $atts ) {
	$v = $atts[ $k ] ?? $default;
	return max( $min, min( $max, is_numeric( $v ) ? (float) $v : $default ) );
};
$tag = function ( $k, $default, $allowed ) use ( $atts ) {
	$v = (string) ( $atts[ $k ] ?? $default );
	return in_array( $v, $allowed, true ) ? $v : $default;
};
$length = function ( $s ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
};

// The scattered places used for a print without its own: left, top, turn, and the same on a phone.
// In an order that keeps the table balanced with any number of prints.
$places = array(
	array( 50, 61.5, -3, 50, 37, -3 ),
	array( 27.5, 38, -9, 17, 25.5, -9 ),
	array( 74.5, 67, -7, 83, 39.5, -8 ),
	array( 72.5, 38.5, 8, 86, 28, 9 ),
	array( 25.5, 66, 6, 18, 38.5, 7 ),
	array( 38.5, 42.5, 5, 41, 25, 5 ),
	array( 63.5, 72.5, 7, 70, 49.5, 7 ),
	array( 61, 41.5, -6, 66, 25.5, -5 ),
	array( 37, 71.5, -7, 26, 49, -8 ),
	array( 70, 85.5, 4, 82, 58.5, 4 ),
	array( 30, 84.5, -3, 19, 58, -4 ),
	array( 50, 85.5, 10, 49, 55, 9 ),
);

$prints = array();
foreach ( (array) ( $atts['prints'] ?? array() ) as $p ) {
	if ( ! is_array( $p ) ) {
		continue;
	}
	$photo = is_array( $p['photo'] ?? null ) ? $p['photo'] : array();
	$id    = (int) ( $photo['attachment_id'] ?? 0 );
	$src   = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	$url   = $src ? (string) $src[0] : (string) ( $photo['url'] ?? '' );
	if ( '' === $url ) {
		continue;
	}
	$i     = count( $prints );
	$auto  = $places[ $i % 12 ];
	$shift = 3 * intdiv( $i, 12 );
	$own   = is_numeric( $p['ratio'] ?? '' ) ? (float) $p['ratio'] : 0;
	$ratio = max( .4, min( 2.5, $own > 0 ? $own : ( $src && $src[2] ? $src[1] / $src[2] : 1 ) ) );
	$wide  = $ratio > 1.05;
	$at    = function ( $k, $default, $min, $max ) use ( $p ) {
		return max( $min, min( $max, is_numeric( $p[ $k ] ?? '' ) ? (float) $p[ $k ] : $default ) );
	};
	$name  = trim( wp_strip_all_tags( (string) ( $p['name'] ?? '' ) ) );
	$alt   = trim( (string) ( $p['alt'] ?? '' ) );
	if ( '' === $alt && $id ) {
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	}
	$prints[] = array(
		'id'    => $src ? $id : 0,
		'url'   => $url,
		'alt'   => $alt,
		'name'  => $name,
		'ratio' => round( $ratio, 4 ),
		'wide'  => $wide,
		'x'     => $at( 'x', $auto[0] + $shift, 0, 100 ),
		'y'     => $at( 'y', $auto[1] + $shift, 0, 100 ),
		'w'     => $at( 'w', $i ? ( $wide ? 15.5 : 11.5 ) : ( $wide ? 21 : 15 ), 4, 80 ),
		'r'     => $at( 'r', $auto[2], -45, 45 ),
		'mx'    => $at( 'mx', $auto[3] + $shift, 0, 100 ),
		'my'    => $at( 'my', $auto[4] + $shift, 0, 100 ),
		'mw'    => $at( 'mw', $i ? ( $wide ? 35 : 26 ) : ( $wide ? 44 : 32 ), 8, 95 ),
		'mr'    => $at( 'mr', $auto[5], -45, 45 ),
		'note'  => trim( (string) ( $p['note'] ?? '' ) ),
		'line1' => trim( (string) ( $p['line1'] ?? '' ) ),
		'line2' => trim( (string) ( $p['line2'] ?? '' ) ),
		'link'  => trim( (string) ( $p['link'] ?? '' ) ),
		'text'  => trim( (string) ( $p['link_text'] ?? '' ) ),
	);
}
if ( ! $prints ) {
	if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
		echo '<div class="sc-prints__empty">' . esc_html__( 'Photo Prints: add some prints to see them.', 'fw' ) . '</div>';
	}
	return;
}

$uid  = wp_unique_id( 'sc-prints-' );
$open = 'no' !== ( $atts['opening'] ?? 'yes' );
$list = 'no' !== ( $atts['list'] ?? 'yes' );

$style = '--pp-len:' . $num( 'length', 2.3, 1, 5 )
	. ';--pp-h:' . $num( 'height', 100, 50, 160 )
	. ';--pp-hm:' . ( $open ? 100 : $num( 'height_phone', 100, 60, 200 ) )
	. ';--pp-tt:' . $num( 'title_top', 12.5, 0, 30 )
	. ';--pp-ht:' . $num( 'head_top', 13, 5, 70 )
	. ';--pp-hw:' . $num( 'head_w', 64, 25, 90 )
	. ';--pp-rad:' . $num( 'radius', 0, 0, 24 ) . 'px';
foreach ( array( 'page' => '--pp-page', 'ink' => '--pp-ink', 'paper' => '--pp-paper', 'paper_ink' => '--pp-paper-ink', 'active' => '--pp-on', 'head_ink' => '--pp-head-ink' ) as $k => $var ) {
	$c = $css( $atts[ $k ] ?? '' );
	if ( '' !== $c ) {
		$style .= ';' . $var . ':' . $c;
	}
}
foreach ( array( 'pen' => array( '--pp-pen', 'cursive' ), 'face' => array( '--pp-face', 'sans-serif' ) ) as $k => $v ) {
	$f = trim( (string) preg_replace( '/[^\p{L}\p{N} _,\-]/u', '', (string) ( $atts[ $k ] ?? '' ) ) );
	if ( '' !== $f ) {
		$fonts  = array_filter( array_map( 'trim', explode( ',', $f ) ), 'strlen' );
		$style .= ';' . $v[0] . ":'" . implode( "','", $fonts ) . "'," . $v[1];
	}
}

$class = 'sc-prints' . ( $open ? ' sc-prints--opening' : '' ) . ( $list ? '' : ' sc-prints--nolist' )
	. ( 'left' === ( $atts['head_side'] ?? '' ) ? ' sc-prints--left' : '' );

$atts['css_class']   = trim( $class . ' ' . (string) ( $atts['css_class'] ?? '' ) );
$wrap                = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']       = $style . ';' . ( $wrap['style'] ?? '' );
$wrap['data-prints'] = wp_json_encode( array( 'field' => trim( (string) ( $atts['field'] ?? '' ) ) ) );

$img = function ( $p, $attr ) {
	$attr += array( 'alt' => $p['alt'], 'draggable' => 'false', 'decoding' => 'async' );
	if ( $p['id'] ) {
		return wp_get_attachment_image( $p['id'], 'full', false, $attr );
	}
	$html = '';
	foreach ( $attr as $k => $v ) {
		$html .= ' ' . $k . '="' . esc_attr( $v ) . '"';
	}
	return '<img src="' . esc_url( $p['url'] ) . '"' . $html . '>';
};
// The first photo fills the screen. On a phone a little less than the full pixel count is still sharp, and much lighter.
$ratio       = $prints[0]['ratio'];
$first_sizes = sprintf( '(max-width: 820px) %dvh, (max-aspect-ratio: %d/100) %dvh, 103vw', round( $ratio * 72 ), round( $ratio * 100 ), round( $ratio * 103 ) );

$half  = (int) ceil( count( $prints ) / 2 );
$names = function ( $from, $to ) use ( $prints, $uid ) {
	$out = '';
	for ( $i = $from; $i < $to; $i++ ) {
		/* translators: %d: number of the photo */
		$name = '' !== $prints[ $i ]['name'] ? $prints[ $i ]['name'] : sprintf( __( 'Photo %d', 'fw' ), $i + 1 );
		$out .= '<li><button type="button" class="sc-prints__name" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-' . $i ) . '">' . esc_html( $name ) . '</button></li>';
	}
	return $out;
};
$title    = trim( (string) ( $atts['title'] ?? '' ) );
$subtitle = trim( (string) ( $atts['subtitle'] ?? '' ) );
$t        = $tag( 'title_tag', 'h2', array( 'h1', 'h2', 'h3', 'p' ) );

// phpcs:disable WordPress.Security.EscapeOutput -- every value below is escaped where it is made.
echo '<div ' . fw_attr_to_html( $wrap ) . '>';
// Before the first paint: is-live lays the prints out, is-calm leaves the opening's movement out. Taken away again when the script never comes.
echo '<script>(function(e){e.classList.add("is-live");if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches)e.classList.add("is-calm");e.style.setProperty("--pp-vw",document.documentElement.clientWidth+"px");setTimeout(function(){e.classList.contains("is-ready")||e.classList.remove("is-live","is-calm")},8000)})(document.currentScript.parentNode)</script>';
echo '<div class="sc-prints__stage">';

if ( $open ) {
	$ht    = $tag( 'head_tag', 'h1', array( 'h1', 'h2' ) );
	$head  = array_filter( array_map( 'trim', (array) preg_split( '/\R/u', (string) ( $atts['head'] ?? '' ) ) ), 'strlen' );
	$words = trim( (string) ( $atts['text'] ?? '' ) );
	$btns  = '';
	foreach ( (array) ( $atts['buttons'] ?? array() ) as $b ) {
		if ( is_array( $b ) && '' !== trim( (string) ( $b['label'] ?? '' ) ) ) {
			$btns .= '<a class="' . esc_attr( trim( 'btn ' . sanitize_html_class( (string) ( $b['style'] ?? '' ) ) ) ) . '" href="' . esc_url( (string) ( $b['link'] ?? '' ) ) . '">' . esc_html( $b['label'] ) . '</a>';
		}
	}
	// The still photo only shows without the movement; it is the same file, so nothing is loaded twice.
	echo '<div class="sc-prints__hello">' . $img( $prints[0], array( 'class' => 'sc-prints__still', 'alt' => '', 'loading' => 'lazy', 'sizes' => $first_sizes ) ) . '<div class="sc-prints__words">';
	if ( $head ) {
		echo "<$ht class=\"sc-prints__head\"><span>" . implode( '</span> <span>', array_map( 'esc_html', $head ) ) . "</span></$ht>";
	}
	if ( '' !== $words ) {
		echo '<p class="sc-prints__text">' . nl2br( esc_html( $words ), false ) . '</p>';
	}
	echo ( '' !== $btns ? '<div class="sc-prints__btns">' . $btns . '</div>' : '' ) . '</div></div>';
}

echo '<div class="sc-prints__table">';
if ( '' !== $title . $subtitle ) {
	echo '<div class="sc-prints__title">' . ( '' !== $title ? "<$t class=\"sc-prints__h\">" . esc_html( $title ) . "</$t>" : '' ) . ( '' !== $subtitle ? '<p>' . esc_html( $subtitle ) . '</p>' : '' ) . '</div>';
}
echo '<ul class="sc-prints__list">' . $names( 0, $half ) . '</ul>';
if ( $half < count( $prints ) ) {
	echo '<ul class="sc-prints__list sc-prints__list--r">' . $names( $half, count( $prints ) ) . '</ul>';
}

foreach ( $prints as $i => $p ) {
	$vars = '--ar:' . $p['ratio'] . ';--z:' . ( $i ? 2 + $i % 5 : 8 );
	foreach ( array( 'x', 'y', 'w', 'r', 'mx', 'my', 'mw', 'mr' ) as $k ) {
		$vars .= ';--' . $k . ':' . round( $p[ $k ], 2 );
	}
	// A long name is written smaller, so it stays on the paper.
	$vars .= ';--cap:' . round( min( $p['wide'] ? .095 : .125, .9 / max( 1, $length( $p['name'] ) * .42 ) ), 4 );
	$attr  = ! $i && $open
		? array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => $first_sizes )
		: array( 'loading' => 'lazy', 'sizes' => sprintf( '(max-width: 820px) %dvw, %dvw', ceil( $p['mw'] * 1.05 ), ceil( $p['w'] * 1.16 ) ) );
	$link  = '' !== $p['text'] && '' !== $p['link'] ? '<a class="sc-prints__link" href="' . esc_url( $p['link'] ) . '">' . esc_html( $p['text'] ) . '</a>' : '';
	$lines = implode( '<br>', array_map( 'esc_html', array_filter( array( $p['line1'], $p['line2'] ), 'strlen' ) ) );
	echo '<div class="sc-prints__print' . ( $p['wide'] ? ' is-wide' : '' ) . ( ! $i ? ' is-first' : '' ) . '" style="' . esc_attr( $vars ) . '"><div class="sc-prints__in">'
		. '<div class="sc-prints__face">' . $img( $p, $attr ) . ( '' !== $p['name'] ? '<span class="sc-prints__cap">' . esc_html( $p['name'] ) . '</span>' : '' ) . '</div>'
		. '<div class="sc-prints__back" id="' . esc_attr( $uid . '-' . $i ) . '">'
		. ( '' !== $p['name'] ? '<b>' . esc_html( $p['name'] ) . '</b>' : '' )
		. ( '' !== $p['note'] ? '<span class="sc-prints__note">' . nl2br( esc_html( $p['note'] ), false ) . '</span>' : '' )
		. ( '' !== $lines . $link ? '<span class="sc-prints__facts">' . ( '' !== $lines ? '<span>' . $lines . '</span>' : '' ) . $link . '</span>' : '' )
		. '</div></div></div>';
}
echo '</div></div></div>';
