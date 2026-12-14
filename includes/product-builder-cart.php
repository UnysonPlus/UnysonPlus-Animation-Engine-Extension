<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Product Builder → cart.
 *
 * The element prints its prices with a signature (upw_product_builder_sign); the visitor's
 * browser sends back that signed copy and the chosen parts. Here the signature is checked,
 * the choice is checked against the groups' rules, the total is worked out again, and the
 * build goes into the WooCommerce cart as one line of the product chosen in the element,
 * priced at that total and carrying the chosen parts (shown in the cart, the order and its
 * emails). Other carts can take over with the `upw_product_builder_add_to_cart` filter.
 */

if ( ! function_exists( 'upw_product_builder_sign' ) ) {
	function upw_product_builder_sign( $json ) {
		return hash_hmac( 'sha256', (string) $json, wp_salt( 'auth' ) . '|upw-product-builder' );
	}
}

if ( ! function_exists( 'upw_product_builder_check' ) ) {
	/**
	 * Checks a signed copy and a list of picks.
	 *
	 * @param string $json  The signed copy, exactly as printed.
	 * @param string $sig   Its signature.
	 * @param array  $picks array( array( part index, qty ), … ).
	 * @return array|WP_Error array( 'cfg', 'lines', 'total' )
	 */
	function upw_product_builder_check( $json, $sig, $picks ) {
		if ( ! is_string( $json ) || ! is_string( $sig ) || ! hash_equals( upw_product_builder_sign( $json ), $sig ) ) {
			return new WP_Error( 'pb_sig', __( 'This page has changed since it was opened. Please reload it and build again.', 'fw' ) );
		}
		$cfg = json_decode( $json, true );
		if ( ! is_array( $cfg ) || empty( $cfg['parts'] ) ) {
			return new WP_Error( 'pb_cfg', __( 'Nothing to order.', 'fw' ) );
		}
		$groups = (array) $cfg['groups'];
		$parts  = (array) $cfg['parts'];
		$count  = array();
		$qtys   = array();
		foreach ( (array) $picks as $pick ) {
			if ( ! is_array( $pick ) || count( $pick ) < 2 ) { continue; }
			$i = (int) $pick[0];
			$q = max( 0, min( 20, (int) $pick[1] ) );
			if ( ! isset( $parts[ $i ] ) || ! $q ) { continue; }
			$qtys[ $i ] = ( isset( $qtys[ $i ] ) ? $qtys[ $i ] : 0 ) + $q;
		}
		$lines = array();
		$total = (float) $cfg['base'];
		foreach ( $qtys as $i => $q ) {
			list( $g, $name, $price ) = $parts[ $i ];
			if ( ! isset( $groups[ $g ] ) ) { continue; }
			list( $gname, $pick, $max, $repeat ) = $groups[ $g ];
			if ( ! $repeat ) { $q = 1; }
			$count[ $g ] = ( isset( $count[ $g ] ) ? $count[ $g ] : 0 ) + $q;
			if ( ( $pick === 'one' && $count[ $g ] > 1 ) || ( $max && $count[ $g ] > $max ) ) {
				/* translators: %s: group name */
				return new WP_Error( 'pb_rule', sprintf( __( 'Too many parts in %s.', 'fw' ), $gname ) );
			}
			$lines[] = array( 'group' => $gname, 'g' => (int) $g, 'name' => $name, 'qty' => $q, 'price' => (float) $price );
			$total  += (float) $price * $q;
		}
		foreach ( $groups as $g => $row ) {
			if ( ! empty( $row[4] ) && empty( $count[ $g ] ) ) {
				/* translators: %s: group name */
				return new WP_Error( 'pb_required', sprintf( __( 'Please choose: %s.', 'fw' ), $row[0] ) );
			}
		}
		usort( $lines, function ( $a, $b ) { return $a['g'] - $b['g']; } );
		return array( 'cfg' => $cfg, 'lines' => $lines, 'total' => round( $total, 2 ) );
	}
}

if ( ! function_exists( 'upw_product_builder_ajax' ) ) {
	function upw_product_builder_ajax() {
		$json  = isset( $_POST['signed'] ) ? wp_unslash( $_POST['signed'] ) : '';
		$sig   = isset( $_POST['sig'] ) ? sanitize_text_field( wp_unslash( $_POST['sig'] ) ) : '';
		$picks = isset( $_POST['picks'] ) ? json_decode( wp_unslash( $_POST['picks'] ), true ) : array();
		$build = upw_product_builder_check( $json, $sig, $picks );
		if ( is_wp_error( $build ) ) {
			wp_send_json_error( array( 'message' => $build->get_error_message() ), 400 );
		}

		/**
		 * Lets another cart take the build. Return an array (sent back to the browser as the
		 * answer) to stop here, or a WP_Error to refuse it.
		 */
		$other = apply_filters( 'upw_product_builder_add_to_cart', null, $build );
		if ( is_wp_error( $other ) ) {
			wp_send_json_error( array( 'message' => $other->get_error_message() ), 400 );
		}
		if ( is_array( $other ) ) {
			wp_send_json_success( $other );
		}

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
			wp_send_json_error( array( 'message' => __( 'The shop is not available.', 'fw' ) ), 400 );
		}
		$product = wc_get_product( (int) $build['cfg']['product'] );
		if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			wp_send_json_error( array( 'message' => __( 'This product cannot be ordered right now.', 'fw' ) ), 400 );
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( WC()->session && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		$data = array(
			'upw_pb' => array(
				'title' => (string) $build['cfg']['title'],
				'lines' => $build['lines'],
				'total' => $build['total'],
				'id'    => wp_generate_password( 12, false ),
			),
		);
		$key = WC()->cart->add_to_cart( $product->get_id(), 1, 0, array(), $data );
		if ( ! $key ) {
			wp_send_json_error( array( 'message' => __( 'It could not be added to the cart.', 'fw' ) ), 400 );
		}
		WC()->cart->calculate_totals();
		wp_send_json_success( array(
			'count'    => WC()->cart->get_cart_contents_count(),
			'cart'     => wc_get_cart_url(),
			'checkout' => wc_get_checkout_url(),
			'total'    => $build['total'],
		) );
	}
}
add_action( 'wp_ajax_upw_product_builder', 'upw_product_builder_ajax' );
add_action( 'wp_ajax_nopriv_upw_product_builder', 'upw_product_builder_ajax' );

if ( ! function_exists( 'upw_product_builder_lines_by_group' ) ) {
	/** array( group name => "Cheddar, Bacon ×2" ). */
	function upw_product_builder_lines_by_group( $lines ) {
		$out = array();
		foreach ( (array) $lines as $l ) {
			$label = $l['name'] . ( $l['qty'] > 1 ? ' ×' . (int) $l['qty'] : '' );
			$out[ $l['group'] ][] = $label;
		}
		return array_map( function ( $v ) { return implode( ', ', $v ); }, $out );
	}
}

// The cart line costs the build's total.
add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	if ( ! is_object( $cart ) ) { return; }
	foreach ( $cart->get_cart() as $item ) {
		if ( ! empty( $item['upw_pb']['total'] ) && isset( $item['data'] ) && is_object( $item['data'] ) ) {
			$item['data']->set_price( (float) $item['upw_pb']['total'] );
		}
	}
}, 20 );

// The chosen parts under the cart line.
add_filter( 'woocommerce_get_item_data', function ( $rows, $item ) {
	if ( empty( $item['upw_pb']['lines'] ) ) { return $rows; }
	foreach ( upw_product_builder_lines_by_group( $item['upw_pb']['lines'] ) as $group => $value ) {
		$rows[] = array( 'key' => $group, 'value' => $value );
	}
	return $rows;
}, 10, 2 );

// …and on the order line, so the shop sees them in the order and its emails.
add_action( 'woocommerce_checkout_create_order_line_item', function ( $line, $key, $values ) {
	if ( empty( $values['upw_pb']['lines'] ) ) { return; }
	foreach ( upw_product_builder_lines_by_group( $values['upw_pb']['lines'] ) as $group => $value ) {
		$line->add_meta_data( $group, $value, false );
	}
}, 10, 3 );

