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

if ( ! function_exists( 'sc_product_builder_img' ) ) {
	/** An upload value → array( url, width, height ) at the given size, or null. */
	function sc_product_builder_img( $val, $size = 'large' ) {
		if ( ! is_array( $val ) ) { return null; }
		if ( ! empty( $val['attachment_id'] ) ) {
			$src = wp_get_attachment_image_src( (int) $val['attachment_id'], $size );
			if ( $src ) { return array( esc_url_raw( $src[0] ), (int) $src[1], (int) $src[2] ); }
		}
		return ! empty( $val['url'] ) ? array( esc_url_raw( $val['url'] ), 0, 0 ) : null;
	}
}

if ( ! function_exists( 'sc_product_builder_render' ) ) {
	/**
	 * Renders the Product Builder: the stage (box, parts layer, front, lid), the choices panel
	 * (one fieldset of buttons per group, the order list, the finish button) and the settings as
	 * JSON for product-builder.js. The prices travel as a signed copy so the cart handler
	 * (includes/product-builder-cart.php) can trust them without reading the page again.
	 */
	function sc_product_builder_render( $atts ) {
		$num = function ( $v, $default, $min, $max ) {
			$v = is_numeric( $v ) ? (float) $v : (float) $default;
			return max( $min, min( $max, $v ) );
		};
		$money = function ( $v ) {
			$v = str_replace( array( ',', ' ' ), array( '.', '' ), (string) $v );
			return is_numeric( $v ) ? max( 0, round( (float) $v, 2 ) ) : 0;
		};

		// Groups, in stacking order.
		$groups = array();
		$gindex = array();
		foreach ( (array) sc_get( 'groups', $atts, array() ) as $g ) {
			$name = trim( (string) ( isset( $g['name'] ) ? $g['name'] : '' ) );
			if ( $name === '' ) { continue; }
			$key = strtolower( $name );
			if ( isset( $gindex[ $key ] ) ) { continue; }
			$pick = ( isset( $g['pick'] ) && $g['pick'] === 'many' ) ? 'many' : 'one';
			$place = ( isset( $g['place'] ) && in_array( $g['place'], array( 'stack', 'side', 'list' ), true ) ) ? $g['place'] : 'stack';
			$gindex[ $key ] = count( $groups );
			$groups[] = array(
				'name'     => $name,
				'pick'     => $pick,
				'max'      => $pick === 'many' ? (int) $num( isset( $g['max'] ) ? $g['max'] : 0, 0, 0, 99 ) : 1,
				'repeat'   => $pick === 'many' && isset( $g['repeat'] ) && $g['repeat'] === 'yes',
				'required' => isset( $g['required'] ) && $g['required'] === 'yes',
				'place'    => $place,
			);
		}

		// Parts. A part naming a group that is not listed gets a group of its own (add several, stacked).
		$parts = array();
		foreach ( (array) sc_get( 'parts', $atts, array() ) as $p ) {
			$name = trim( (string) ( isset( $p['name'] ) ? $p['name'] : '' ) );
			if ( $name === '' ) { continue; }
			$gname = trim( (string) ( isset( $p['group'] ) ? $p['group'] : '' ) );
			if ( $gname === '' ) { $gname = __( 'Extras', 'fw' ); }
			$key = strtolower( $gname );
			if ( ! isset( $gindex[ $key ] ) ) {
				$gindex[ $key ] = count( $groups );
				$groups[] = array( 'name' => $gname, 'pick' => 'many', 'max' => 0, 'repeat' => false, 'required' => false, 'place' => 'stack' );
			}
			$img   = sc_product_builder_img( isset( $p['image'] ) ? $p['image'] : null, 'large' );
			$thumb = sc_product_builder_img( ! empty( $p['thumb'] ) ? $p['thumb'] : ( isset( $p['image'] ) ? $p['image'] : null ), 'medium' );
			$arrive = isset( $p['arrive'] ) && in_array( $p['arrive'], array( 'drop', 'float', 'squeeze', 'pour', 'slide', 'fade' ), true ) ? $p['arrive'] : 'drop';
			$parts[] = array(
				'g'      => $gindex[ $key ],
				'name'   => $name,
				'price'  => $money( isset( $p['price'] ) ? $p['price'] : 0 ),
				'img'    => $img ? $img[0] : '',
				'ar'     => ( $img && $img[1] && $img[2] ) ? round( $img[2] / $img[1], 4 ) : 0,
				'thumb'  => $thumb ? $thumb[0] : '',
				'w'      => $num( isset( $p['width'] ) ? $p['width'] : 40, 40, 4, 100 ),
				'h'      => $num( isset( $p['height'] ) ? $p['height'] : 70, 70, 0, 200 ),
				's'      => $num( isset( $p['sink'] ) ? $p['sink'] : 0, 0, 0, 90 ),
				'arrive' => $arrive,
				'on'     => isset( $p['selected'] ) && $p['selected'] === 'yes',
			);
		}

		$woo      = class_exists( 'WooCommerce' );
		$currency = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) sc_get( 'currency', $atts, '' ) ) );
		if ( strlen( $currency ) !== 3 ) {
			$currency = ( $woo && function_exists( 'get_woocommerce_currency' ) ) ? get_woocommerce_currency() : 'USD';
		}
		$mode = (string) sc_get( 'finish/mode', $atts, $woo ? 'cart' : 'message' );
		if ( ! in_array( $mode, array( 'cart', 'form', 'link', 'message', 'event' ), true ) || ( $mode === 'cart' && ! $woo ) ) {
			$mode = 'message';
		}
		$title = trim( (string) sc_get( 'title', $atts, '' ) );
		$base  = $money( sc_get( 'base_price', $atts, 0 ) );

		// The priced copy the server trusts: signed here, checked in the cart handler.
		$priced = wp_json_encode( array(
			'v'        => 1,
			'title'    => $title,
			'base'     => $base,
			'currency' => $currency,
			'product'  => (int) sc_get( 'finish/cart/product', $atts, 0 ),
			'groups'   => array_map( function ( $g ) { return array( $g['name'], $g['pick'], $g['max'], $g['repeat'] ? 1 : 0, $g['required'] ? 1 : 0 ); }, $groups ),
			'parts'    => array_map( function ( $p ) { return array( $p['g'], $p['name'], $p['price'] ); }, $parts ),
		) );
		$sig = function_exists( 'upw_product_builder_sign' ) ? upw_product_builder_sign( $priced ) : '';

		$locale = str_replace( '_', '-', function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
		$config = array(
			'groups'   => $groups,
			'parts'    => $parts,
			'base'     => $base,
			'currency' => $currency,
			'locale'   => $locale,
			'prices'   => sc_get( 'show_total', $atts, 'yes' ) !== 'no',
			'title'    => $title,
			'stack'    => array( $num( sc_get( 'stack_x', $atts, 40 ), 40, 0, 100 ), $num( sc_get( 'stack_y', $atts, 22 ), 22, 0, 90 ) ),
			'side'     => array( $num( sc_get( 'side_x', $atts, 78 ), 78, 0, 100 ), $num( sc_get( 'side_y', $atts, 22 ), 22, 0, 90 ), $num( sc_get( 'side_gap', $atts, 2 ), 2, -20, 20 ) ),
			'ratio'    => $num( sc_get( 'ratio', $atts, 75 ), 75, 40, 140 ),
			'bounce'   => $num( sc_get( 'bounce', $atts, 50 ), 50, 0, 100 ) / 100,
			'speed'    => $num( sc_get( 'speed', $atts, 1 ), 1, 0.5, 2 ),
			'finish'   => array(
				'mode'  => $mode,
				'after' => (string) sc_get( 'finish/cart/after', $atts, 'stay' ),
				'field' => (string) sc_get( 'finish/form/field', $atts, '' ),
				'url'   => esc_url_raw( (string) sc_get( 'finish/link/url', $atts, '' ), array( 'http', 'https', 'mailto', 'tel', 'whatsapp', 'sms' ) ),
				'done'  => (string) sc_get( 'done', $atts, '' ),
			),
			'signed'   => $priced,
			'sig'      => $sig,
		);
		if ( $mode === 'cart' ) {
			$config['ajax'] = admin_url( 'admin-ajax.php' );
			if ( function_exists( 'wc_get_cart_url' ) ) {
				$config['cartUrl']     = wc_get_cart_url();
				$config['checkoutUrl'] = wc_get_checkout_url();
			}
		}

		$layout  = (string) sc_get( 'layout', $atts, 'right' );
		$layout  = in_array( $layout, array( 'right', 'left', 'below' ), true ) ? $layout : 'right';
		$classes = 'sc-pbuild sc-pbuild--' . $layout . ( sc_get( 'shadow', $atts, 'yes' ) !== 'no' ? ' sc-pbuild--shadow' : '' );

		$style = '--pb-ratio:' . ( $config['ratio'] / 100 ) . ';--pb-r:' . (int) $num( sc_get( 'rounded', $atts, 16 ), 16, 0, 40 ) . 'px;';
		if ( function_exists( 'sc_color_to_css' ) ) {
			foreach ( array( 'stage_bg' => '--pb-stage', 'panel_bg' => '--pb-panel', 'accent' => '--pb-accent', 'text' => '--pb-text' ) as $k => $var ) {
				$c = sc_color_to_css( sc_get( $k, $atts, '' ) );
				if ( $c ) { $style .= $var . ':' . $c . ';'; }
			}
		}

		$fmt = function ( $v ) use ( $currency ) {
			return $currency . ' ' . number_format_i18n( $v, 2 );
		};

		$base_img  = sc_product_builder_img( sc_get( 'base', $atts, null ), 'large' );
		$front_img = sc_product_builder_img( sc_get( 'front', $atts, null ), 'large' );
		$lid_img   = sc_product_builder_img( sc_get( 'lid', $atts, null ), 'large' );
		$uid       = 'pbuild-' . wp_unique_id();

		// The shared wrapper: CSS ID and class, custom CSS, position (Advanced tab) and the Effects tab.
		$atts['css_class'] = trim( $classes . ' ' . ( isset( $atts['css_class'] ) ? $atts['css_class'] : '' ) );
		$wrap = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array( 'class' => $atts['css_class'] );
		$wrap['style'] = $style . ( ! empty( $wrap['style'] ) ? $wrap['style'] : '' );
		$wrap['id'] = ! empty( $wrap['id'] ) ? $wrap['id'] : $uid;

		ob_start();
		?>
		<div <?php echo fw_attr_to_html( $wrap ); ?> data-product-builder="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="sc-pbuild__in">
			<div class="sc-pbuild__stage" aria-hidden="true">
				<?php if ( $base_img ) : ?><img class="sc-pbuild__base" src="<?php echo esc_url( $base_img[0] ); ?>" alt="" decoding="async" loading="lazy"><?php endif; ?>
				<div class="sc-pbuild__layer"></div>
				<?php if ( $front_img ) : ?><img class="sc-pbuild__front" src="<?php echo esc_url( $front_img[0] ); ?>" alt="" decoding="async" loading="lazy"><?php endif; ?>
				<?php if ( $lid_img ) : ?><img class="sc-pbuild__lid" src="<?php echo esc_url( $lid_img[0] ); ?>" alt="" decoding="async" loading="lazy"><?php endif; ?>
			</div>
			<div class="sc-pbuild__panel">
				<?php foreach ( $groups as $gi => $g ) :
					$hint = $g['pick'] === 'one' ? __( 'pick one', 'fw' ) : ( $g['max'] ? sprintf( __( 'up to %d', 'fw' ), $g['max'] ) : __( 'add any', 'fw' ) );
					if ( $g['required'] ) { $hint .= ' · ' . __( 'required', 'fw' ); }
					$has = false;
					foreach ( $parts as $p ) { if ( $p['g'] === $gi ) { $has = true; break; } }
					if ( ! $has ) { continue; }
					?>
					<fieldset class="sc-pbuild__group" data-group="<?php echo (int) $gi; ?>">
						<legend><span><?php echo esc_html( $g['name'] ); ?></span> <small><?php echo esc_html( $hint ); ?></small></legend>
						<div class="sc-pbuild__opts">
							<?php foreach ( $parts as $pi => $p ) : if ( $p['g'] !== $gi ) { continue; } ?>
								<button type="button" class="sc-pbuild__opt" data-part="<?php echo (int) $pi; ?>" aria-pressed="false">
									<?php if ( $p['thumb'] ) : ?><img src="<?php echo esc_url( $p['thumb'] ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
									<span class="sc-pbuild__name"><?php echo esc_html( $p['name'] ); ?></span>
									<?php if ( $config['prices'] && $p['price'] > 0 ) : ?><span class="sc-pbuild__price" data-amount="<?php echo esc_attr( $p['price'] ); ?>">+<?php echo esc_html( $fmt( $p['price'] ) ); ?></span><?php endif; ?>
									<span class="sc-pbuild__qty" hidden></span>
								</button>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php endforeach; ?>
				<div class="sc-pbuild__summary">
					<?php if ( $title !== '' ) : ?><p class="sc-pbuild__title"><?php echo esc_html( $title ); ?></p><?php endif; ?>
					<ul class="sc-pbuild__list"></ul>
					<?php if ( $config['prices'] ) : ?>
						<p class="sc-pbuild__total"><span><?php esc_html_e( 'Total', 'fw' ); ?></span> <strong data-amount="<?php echo esc_attr( $base ); ?>"><?php echo esc_html( $fmt( $base ) ); ?></strong></p>
					<?php endif; ?>
					<p class="sc-pbuild__hint" hidden></p>
					<div class="sc-pbuild__actions">
						<button type="button" class="sc-pbuild__finish"><?php echo esc_html( (string) sc_get( 'button', $atts, __( 'Close the box', 'fw' ) ) ); ?></button>
						<?php $again = (string) sc_get( 'again', $atts, '' ); if ( $again !== '' ) : ?>
							<button type="button" class="sc-pbuild__again" hidden><?php echo esc_html( $again ); ?></button>
						<?php endif; ?>
					</div>
					<p class="sc-pbuild__done" role="status" hidden></p>
				</div>
			</div>
			</div>
			<p class="sc-pbuild__sr" aria-live="polite"></p>
			<?php if ( ! $parts && current_user_can( 'edit_posts' ) ) : ?>
				<p class="sc-pbuild__notice"><?php esc_html_e( 'Product Builder: add groups and parts in its settings (Groups and Parts tabs). Only editors see this.', 'fw' ); ?></p>
			<?php endif; ?>
			<?php if ( $mode === 'cart' && ! (int) sc_get( 'finish/cart/product', $atts, 0 ) && current_user_can( 'edit_posts' ) ) : ?>
				<p class="sc-pbuild__notice"><?php esc_html_e( 'Product Builder: choose the WooCommerce product that stands for a build (Order tab). Only editors see this.', 'fw' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}

echo sc_product_builder_render( isset( $atts ) && is_array( $atts ) ? $atts : array() );
