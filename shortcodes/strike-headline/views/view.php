<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Strike to Headline — frontend render.
 *
 * The heading is always in the page, finished. The passage is a decoration, hidden from screen readers,
 * that strike-headline.js shows and strikes out; without the script (or with reduced motion) only the
 * heading is seen.
 *
 * @var array $atts
 */

$passage = trim( wp_strip_all_tags( (string) ( $atts['passage'] ?? '' ) ) );
$kept    = array();
$body    = '';
foreach ( preg_split( '/(\[\[.+?\]\])/su', $passage, -1, PREG_SPLIT_DELIM_CAPTURE ) as $part ) {
	$keep = (bool) preg_match( '/^\[\[(.+)\]\]$/su', $part, $m );
	// One element per word, so the line can run through them one at a time.
	foreach ( preg_split( '/(\s+)/u', $keep ? trim( $m[1] ) : $part, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $w ) {
		if ( '' === trim( $w ) ) {
			$body .= false !== strpos( $w, "\n" ) ? '<br>' : ' ';
		} elseif ( $keep ) {
			$kept[] = $w;
			$body  .= '<b>' . esc_html( $w ) . '</b>';
		} else {
			$body .= '<i>' . esc_html( $w ) . '</i>';
		}
	}
}
if ( ! $kept ) {
	if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
		echo '<div class="sc-strike__empty">' . esc_html__( 'Strike to Headline: put the words to keep in double square brackets, like [[this]].', 'fw' ) . '</div>';
	}
	return;
}

// Where the heading breaks: only the number of words on each typed line counts.
$breaks = function ( $text ) use ( $kept ) {
	$at = array();
	$n  = 0;
	foreach ( preg_split( '/\R/u', trim( (string) $text ) ) as $line ) {
		$n += count( preg_split( '/\s+/u', trim( $line ), -1, PREG_SPLIT_NO_EMPTY ) );
		if ( $n > 0 && $n < count( $kept ) ) {
			$at[ $n ] = true;
		}
	}
	return $at;
};
$desk  = $breaks( $atts['lines'] ?? '' );
$phone = '' !== trim( (string) ( $atts['lines_phone'] ?? '' ) ) ? $breaks( $atts['lines_phone'] ) : $desk;

$head = '';
foreach ( $kept as $i => $w ) {
	if ( $i ) {
		$d     = isset( $desk[ $i ] );
		$p     = isset( $phone[ $i ] );
		$head .= ' ' . ( $d || $p ? '<br' . ( $d && $p ? '' : ' class="sc-strike__' . ( $d ? 'wide' : 'small' ) . '"' ) . '>' : '' );
	}
	$head .= '<span class="sc-strike__word" style="--n:' . (int) $i . '">' . esc_html( $w ) . '</span>';
}

$css  = '';
$vars = array( 'passage_color' => '--st-text', 'struck_color' => '--st-struck', 'pen_color' => '--st-pen', 'heading_color' => '--st-head', 'marker_color' => '--st-mark' );
foreach ( $vars as $k => $var ) {
	$c = function_exists( 'sc_color_to_css' ) ? sc_color_to_css( $atts[ $k ] ?? '', '' ) : '';
	if ( $c ) {
		$css .= $var . ':' . $c . ';';
	}
}
$css .= '--st-len:' . max( 2, min( 8, (float) ( $atts['length'] ?? 3 ) ) ) . ';';
$css .= '--st-width:' . max( 3, min( 25, (int) ( $atts['pen_width'] ?? 9 ) ) ) / 100 . 'em;';
$css .= '--st-top:' . max( 0, min( 200, (int) ( $atts['top_space'] ?? 32 ) ) ) . 'px;';

foreach ( array( 'heading_size' => '', 'heading_tablet' => '-t', 'heading_phone' => '-p' ) as $k => $s ) {
	$css .= ! empty( $atts[ $k ] ) ? '--st-size' . $s . ':' . (int) $atts[ $k ] . 'px;' : '';
}

$tag   = in_array( $atts['heading'] ?? 'h2', array( 'h1', 'h2', 'h3' ), true ) ? $atts['heading'] : 'h2';
$class = 'sc-strike'
	. ( 'no' === ( $atts['marker'] ?? 'yes' ) ? '' : ' sc-strike--marker' )
	. ( 'no' === ( $atts['swipe'] ?? 'yes' ) ? '' : ' sc-strike--swipe' )
	. ( $desk ? ' sc-strike--lines' : '' ) . ( $phone ? ' sc-strike--lines-phone' : '' );

// The shared wrapper: CSS ID and class, custom CSS, position (Advanced tab) and the Live Editor's item id.
$atts['css_class'] = trim( $class . ' ' . (string) ( $atts['css_class'] ?? '' ) );
$wrap              = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
$wrap['style']     = $css . ( $wrap['style'] ?? '' );

$wrap['data-passage'] = (int) ( $atts['passage_size'] ?? 0 );
$wrap['data-heading'] = implode( ',', array( (int) ( $atts['heading_size'] ?? 0 ), (int) ( $atts['heading_tablet'] ?? 0 ), (int) ( $atts['heading_phone'] ?? 0 ) ) );
if ( function_exists( 'fw_is_editor_context' ) && fw_is_editor_context() ) {
	$wrap['data-still'] = '1';
}

// Takes its full height before the first paint, so the page does not jump when the script arrives.
$early = isset( $wrap['data-still'] ) ? '' : "<script>/[?&]fw-live-editor(-frame)?=/.test(location.search)"
	. ( function_exists( 'upw_anim_engine_setting' ) && 'no' === upw_anim_engine_setting( 'respect_reduced_motion', 'yes' ) ? '' : "||matchMedia('(prefers-reduced-motion: reduce)').matches" )
	. "||document.currentScript.parentNode.classList.add('is-live')</script>";

$text = trim( (string) ( $atts['text'] ?? '' ) );
$btn  = trim( (string) ( $atts['btn_text'] ?? '' ) );
?>
<div <?php echo fw_attr_to_html( $wrap ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the helper ?>><?php echo $early; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text ?>

	<div class="sc-strike__stage">
		<div class="sc-strike__field">
			<div class="sc-strike__passage" aria-hidden="true"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></div>
			<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput -- whitelisted ?> class="sc-strike__heading"><?php echo $head; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		</div>
		<?php if ( '' !== $text || '' !== $btn ) : ?>
			<div class="sc-strike__more">
				<?php if ( '' !== $text ) : ?>
					<div class="sc-strike__text"><?php echo wpautop( wp_kses_post( $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
				<?php if ( '' !== $btn ) : ?>
					<a class="<?php echo esc_attr( trim( 'btn ' . sanitize_html_class( (string) ( $atts['btn_style'] ?? '' ) ) ) ); ?>" href="<?php echo esc_url( (string) ( $atts['btn_link'] ?? '' ) ); ?>"><?php echo esc_html( $btn ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
