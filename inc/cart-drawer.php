<?php
/**
 * Side Shopping Bag (slide-over cart drawer) — Krishna Ayurved inspired.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ensure the WooCommerce cart object is available (also during AJAX calls).
 *
 * @return WC_Cart|null
 */
function vanaveda_cart_drawer_cart() {
	if ( ! function_exists( 'WC' ) ) {
		return null;
	}
	if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	return WC()->cart ? WC()->cart : null;
}

/**
 * Render the drawer inner markup (header, items, coupons, suggestions, footer).
 *
 * @return string
 */
function vanaveda_cart_drawer_inner_html() {
	if ( ! function_exists( 'WC' ) ) {
		return '';
	}
	ob_start();
	get_template_part(
		'template-parts/cart/cart-drawer-inner',
		null,
		array( 'cart' => vanaveda_cart_drawer_cart() )
	);
	return (string) ob_get_clean();
}

/**
 * All fragments refreshed whenever the bag changes.
 *
 * @return array
 */
function vanaveda_cart_drawer_fragments() {
	$fragments = function_exists( 'vanaveda_cart_count_fragments' ) ? vanaveda_cart_count_fragments( array() ) : array();
	if ( function_exists( 'WC' ) && WC()->cart ) {
		$fragments['#vv-cart-drawer-inner'] = vanaveda_cart_drawer_inner_html();
	}
	return $fragments;
}

/**
 * Keep the drawer fresh in WooCommerce AJAX add-to-cart responses.
 */
add_filter( 'woocommerce_add_to_cart_fragments', 'vanaveda_cart_drawer_fragment_filter' );
function vanaveda_cart_drawer_fragment_filter( $fragments ) {
	$cart = vanaveda_cart_drawer_cart();
	if ( $cart ) {
		$fragments['#vv-cart-drawer-inner'] = vanaveda_cart_drawer_inner_html();
	}
	return $fragments;
}

/**
 * Pick up to $limit in-stock simple products that are not already in the bag.
 *
 * @param int          $limit Max suggestions.
 * @param WC_Cart|null $cart  Cart object.
 * @return WC_Product[]
 */
function vanaveda_cart_drawer_suggestions( $limit = 4, $cart = null ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$cart      = $cart ? $cart : vanaveda_cart_drawer_cart();
	$in_cart   = array();
	$cat_slugs = array();
	if ( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			$in_cart[] = (int) $item['product_id'];
			if ( ! empty( $item['variation_id'] ) ) {
				$in_cart[] = (int) $item['variation_id'];
			}
		}
	}
	$in_cart = array_values( array_unique( array_filter( $in_cart ) ) );
	foreach ( $in_cart as $pid ) {
		$terms = get_the_terms( $pid, 'product_cat' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_slugs[] = $term->slug;
			}
		}
	}
	$cat_slugs = array_values( array_unique( $cat_slugs ) );

	$base    = array(
		'status'  => 'publish',
		'limit'   => $limit * 4,
		'return'  => 'objects',
		'exclude' => $in_cart,
	);
	$queries = array();
	if ( $cat_slugs ) {
		$queries[] = array_merge( $base, array( 'category' => $cat_slugs ) );
	}
	$queries[] = array_merge( $base, array( 'featured' => true ) );
	$queries[] = $base;

	$picked = array();
	foreach ( $queries as $query ) {
		$rows = wc_get_products( $query );
		if ( empty( $rows ) || is_wp_error( $rows ) ) {
			continue;
		}
		foreach ( $rows as $p ) {
			if ( count( $picked ) >= $limit ) {
				break;
			}
			if ( isset( $picked[ $p->get_id() ] ) || ! $p->is_type( 'simple' ) || ! $p->is_in_stock() ) {
				continue;
			}
			$price = $p->get_price();
			if ( '' === $price || null === $price || ! is_numeric( $price ) ) {
				continue;
			}
			$picked[ $p->get_id() ] = $p;
		}
		if ( count( $picked ) >= $limit ) {
			break;
		}
	}
	return array_values( $picked );
}

/**
 * AJAX: change quantity, remove item, apply/remove coupon or refresh the drawer.
 */
add_action( 'wp_ajax_vanaveda_cart_drawer_action', 'vanaveda_ajax_cart_drawer_action' );
add_action( 'wp_ajax_nopriv_vanaveda_cart_drawer_action', 'vanaveda_ajax_cart_drawer_action' );
function vanaveda_ajax_cart_drawer_action() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	$cart = vanaveda_cart_drawer_cart();
	if ( ! $cart ) {
		wp_send_json_error( array( 'message' => __( 'Cart is not available right now.', 'vanaveda' ) ), 400 );
	}

	$op          = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	$coupon_ok   = true;
	$message     = '';
	$item_key    = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
	$coupon_code = isset( $_POST['coupon_code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['coupon_code'] ) ) : '';

	if ( 'add' === $op ) {
		$pid = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$qty = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;
		if ( function_exists( 'WC' ) && WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}
		if ( $pid > 0 ) {
			$cart->add_to_cart( $pid, $qty );
			$cart->calculate_totals();
		}
	} elseif ( 'qty' === $op ) {
		$quantity = wc_stock_amount( wp_unslash( $_POST['quantity'] ?? 1 ) );
		$contents = $cart->get_cart();
		if ( $item_key && isset( $contents[ $item_key ] ) ) {
			if ( $quantity < 1 ) {
				$cart->remove_cart_item( $item_key );
			} else {
				$max = (int) $contents[ $item_key ]['data']->get_max_purchase_quantity();
				if ( $max > 0 && $quantity > $max ) {
					$quantity = $max;
				}
				$cart->set_quantity( $item_key, $quantity, true );
			}
		}
	} elseif ( 'remove' === $op ) {
		if ( $item_key ) {
			$cart->remove_cart_item( $item_key );
		}
	} elseif ( 'coupon' === $op ) {
		if ( ! function_exists( 'vanaveda_enforce_rate_limit' ) ) {
			wp_send_json_error( array( 'message' => __( 'Coupon validation is temporarily unavailable. Please try again shortly.', 'vanaveda' ) ), 503 );
		}
		vanaveda_enforce_rate_limit( 'cd_coupon', 15, 5 * MINUTE_IN_SECONDS );
		wc_clear_notices();
		if ( '' === $coupon_code ) {
			$coupon_ok = false;
			$message   = __( 'Please enter a coupon code.', 'vanaveda' );
		} else {
			$result = $cart->apply_coupon( $coupon_code );
			if ( is_wp_error( $result ) ) {
				$coupon_ok = false;
				$message   = $result->get_error_message();
			} elseif ( ! $result ) {
				$coupon_ok = false;
				$notices   = wc_get_notices( 'error' );
				$message   = ! empty( $notices[0]['notice'] )
					? wp_strip_all_tags( $notices[0]['notice'] )
					: __( 'This coupon is not valid.', 'vanaveda' );
			} else {
				$message = __( 'Coupon applied successfully.', 'vanaveda' );
			}
		}
		wc_clear_notices();
	} elseif ( 'remove_coupon' === $op ) {
		wc_clear_notices();
		if ( '' !== $coupon_code ) {
			$cart->remove_coupon( $coupon_code );
			$message = __( 'Coupon removed.', 'vanaveda' );
		}
		wc_clear_notices();
	}

	$cart->calculate_totals();
	if ( '' !== $message ) {
		$message = html_entity_decode( $message, ENT_QUOTES, 'UTF-8' );
	}

	wp_send_json_success(
		array(
			'fragments' => vanaveda_cart_drawer_fragments(),
			'cartCount' => $cart->get_cart_contents_count(),
			'coupon_ok' => $coupon_ok,
			'message'   => $message,
		)
	);
}
