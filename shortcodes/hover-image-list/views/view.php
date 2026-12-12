<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/** @var array $atts */

if ( ! function_exists( 'sc_get' ) ) {
	function sc_get( $path, $atts, $default = '' ) {
		if ( function_exists( 'fw_akg' ) ) {
			$v = fw_akg( $path, $atts, null );
			if ( $v !== null ) { return $v; }
		}
		return $default;
	}
}

if ( ! function_exists( 'sc_hover_image_list_rows' ) ) {
	/** The rows from any source, as array( name, detail, link, new_tab, image (attachment id), url ). */
	function sc_hover_image_list_rows( $atts ) {
		$rows = array();
		$from = (string) sc_get( 'source/from', $atts, 'items' );

		if ( $from === 'posts' ) {
			$type = sanitize_key( sc_get( 'source/posts/post_type', $atts, 'post' ) );
			$obj  = get_post_type_object( $type );
			if ( ! $obj || ! $obj->public ) { $type = 'post'; }
			$detail = (string) sc_get( 'source/posts/detail', $atts, 'category' );
			$posts  = get_posts( array( 'post_type' => $type, 'numberposts' => max( 1, min( 20, (int) sc_get( 'source/posts/count', $atts, 6 ) ) ), 'post_status' => 'publish', 'suppress_filters' => false ) );
			$taxes  = $detail === 'category' ? get_object_taxonomies( $type, 'objects' ) : array();
			foreach ( $posts as $post ) {
				$small = '';
				if ( $detail === 'year' ) { $small = get_the_date( 'Y', $post ); } elseif ( $detail === 'date' ) { $small = get_the_date( '', $post ); }
				foreach ( $taxes as $tax ) {
					if ( ! $tax->hierarchical || ! $tax->public ) { continue; }
					$terms = get_the_terms( $post, $tax->name );
					if ( $terms && ! is_wp_error( $terms ) ) { $small = $terms[0]->name; break; }
				}
				$rows[] = array( 'name' => get_the_title( $post ), 'detail' => $small, 'link' => get_permalink( $post ), 'image' => (int) get_post_thumbnail_id( $post ) );
			}
		} elseif ( $from === 'menu' ) {
			$menu  = (int) sc_get( 'source/menu/menu', $atts, 0 );
			$items = $menu ? wp_get_nav_menu_items( $menu ) : array();
			foreach ( (array) $items as $item ) {
				if ( ! $item || (int) $item->menu_item_parent ) { continue; }
				$rows[] = array( 'name' => $item->title, 'link' => $item->url, 'new_tab' => $item->target === '_blank', 'image' => $item->type === 'post_type' ? (int) get_post_thumbnail_id( (int) $item->object_id ) : 0 );
			}
		} else {
			foreach ( (array) sc_get( 'source/items/items', $atts, array() ) as $item ) {
				if ( ! is_array( $item ) ) { continue; }
				$img    = isset( $item['image'] ) && is_array( $item['image'] ) ? $item['image'] : array();
				$rows[] = array(
					'name'    => isset( $item['name'] ) ? $item['name'] : '',
					'detail'  => isset( $item['detail'] ) ? $item['detail'] : '',
					'link'    => isset( $item['link'] ) ? $item['link'] : '',
					'new_tab' => isset( $item['new_tab'] ) && $item['new_tab'] === 'yes',
					'image'   => ! empty( $img['attachment_id'] ) ? (int) $img['attachment_id'] : 0,
					'url'     => ! empty( $img['url'] ) ? $img['url'] : '',
				);
			}
		}

		return array_values( array_filter( $rows, function ( $row ) { return trim( wp_strip_all_tags( $row['name'] ) ) !== ''; } ) );
	}
}

if ( ! function_exists( 'sc_hover_image_list_render' ) ) {
	/** Renders the Hover Image List: a plain list of links with pictures, which hover-image-list.js turns into the preview. */
	function sc_hover_image_list_render( $atts ) {
		$rows = sc_hover_image_list_rows( $atts );
		if ( ! $rows ) { return ''; }

		$num = function ( $path, $default, $min, $max ) use ( $atts ) {
			$v = sc_get( $path, $atts, $default );
			return max( $min, min( $max, is_numeric( $v ) ? (float) $v : (float) $default ) );
		};
		$one = function ( $path, array $allowed ) use ( $atts ) {
			$v = (string) sc_get( $path, $atts, $allowed[0] );
			return in_array( $v, $allowed, true ) ? $v : $allowed[0];
		};
		$yes = function ( $path, $default ) use ( $atts ) {
			return sc_get( $path, $atts, $default ) === 'yes';
		};

		$tag  = $one( 'tag', array( 'h3', 'h2', 'h4', 'p' ) );
		$nums = $yes( 'numbers', 'no' );
		$mode = $one( 'position/mode', array( 'pointer', 'side' ) );

		$html = '';
		foreach ( $rows as $i => $row ) {
			$src = $row['image'] ? wp_get_attachment_image_url( $row['image'], 'medium_large' ) : '';
			if ( ! $src && ! empty( $row['url'] ) ) { $src = $row['url']; }

			// The picture only repeats the name: empty alt text, so a screen reader does not read it twice.
			$in  = $src ? '<img class="sc-hil__pic" src="' . esc_url( $src ) . '" alt="" loading="lazy" decoding="async">' : '';
			$in .= $nums ? '<span class="sc-hil__num" aria-hidden="true">' . sprintf( '%02d', $i + 1 ) . '</span>' : '';
			$in .= '<div class="sc-hil__words"><' . $tag . ' class="sc-hil__name">' . esc_html( wp_strip_all_tags( html_entity_decode( $row['name'], ENT_QUOTES, 'UTF-8' ) ) ) . '</' . $tag . '>';
			$in .= ! empty( $row['detail'] ) ? '<span class="sc-hil__detail">' . esc_html( wp_strip_all_tags( $row['detail'] ) ) . '</span>' : '';
			$in .= '</div>';

			$link  = trim( isset( $row['link'] ) ? (string) $row['link'] : '' );
			$html .= '<li class="sc-hil__item">' . ( $link !== ''
				? '<a class="sc-hil__row" href="' . esc_url( $link ) . '"' . ( ! empty( $row['new_tab'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . $in . '</a>'
				: '<div class="sc-hil__row">' . $in . '</div>' ) . '</li>';
		}

		$classes = 'sc-hil sc-hil--' . $mode . ' sc-hil--phone-' . $one( 'phone', array( 'thumb', 'none' ) );
		foreach ( array( 'lines', 'dim', 'nudge' ) as $flag ) {
			if ( $yes( $flag, 'yes' ) ) { $classes .= ' sc-hil--' . $flag; }
		}

		$ratios = array( 'portrait' => '3/4', 'square' => '1/1', 'landscape' => '4/3' );
		$style  = '--hil-w:' . $num( 'width', 300, 140, 560 ) . 'px;--hil-ratio:' . $ratios[ $one( 'shape', array( 'portrait', 'square', 'landscape' ) ) ]
			. ';--hil-r:' . $num( 'radius', 8, 0, 60 ) . 'px;--hil-size:' . $num( 'name_size', 48, 18, 120 ) . 'px;--hil-space:' . $num( 'row_space', 22, 4, 70 ) . 'px;';
		if ( function_exists( 'sc_color_to_css' ) ) {
			foreach ( array( 'name_color' => 'ink', 'hover_color' => 'on', 'detail_color' => 'small' ) as $opt => $var ) {
				$css = sc_color_to_css( sc_get( $opt, $atts, '' ), '' );
				if ( $css !== '' ) { $style .= '--hil-' . $var . ':' . $css . ';'; }
			}
		}

		if ( function_exists( 'sc_build_wrapper_attr' ) ) {
			$atts['base_class']       = 'hover-image-list';
			$atts['unique_id_prefix'] = 'hover-list-';
			$atts['css_class']        = trim( $classes . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
			$attr                     = sc_build_wrapper_attr( $atts );
		} else {
			$attr = array( 'class' => $classes );
		}
		$attr['style']           = ( ! empty( $attr['style'] ) ? rtrim( $attr['style'], ';' ) . ';' : '' ) . $style;
		$attr['data-hover-list'] = wp_json_encode( array(
			'change' => $one( 'change', array( 'slide', 'fade', 'wipe', 'zoom' ) ),
			'side'   => $mode === 'side',
			'lean'   => $num( 'position/pointer/lean', 8, 0, 25 ),
			'follow' => $num( 'position/pointer/follow', 0.5, 0.1, 1 ),
		) );

		return '<div ' . fw_attr_to_html( $attr ) . '><ul class="sc-hil__list">' . $html . '</ul></div>';
	}
}

echo sc_hover_image_list_render( $atts ); // phpcs:ignore -- all output escaped above
