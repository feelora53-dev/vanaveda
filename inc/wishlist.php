<?php
/**
 * Wishlist & Save-for-Later engine (user meta + guest cookie).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

function vanaveda_get_wishlist_ids() {
	if ( is_user_logged_in() ) {
		$ids = get_user_meta( get_current_user_id(), '_vv_wishlist', true );
		return is_array( $ids ) ? array_values( array_unique( array_map( 'absint', $ids ) ) ) : array();
	}
	if ( ! empty( $_COOKIE['vv_wishlist'] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_COOKIE['vv_wishlist'] ) );
		$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
		return array_values( array_unique( $ids ) );
	}
	return array();
}

function vanaveda_save_wishlist_ids( $ids ) {
	$clean = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	if ( is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), '_vv_wishlist', $clean );
	} else {
		setcookie( 'vv_wishlist', implode( ',', $clean ), time() + 30 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		$_COOKIE['vv_wishlist'] = implode( ',', $clean );
	}
	return $clean;
}

function vanaveda_get_wishlist_count() {
	return count( vanaveda_get_wishlist_ids() );
}

function vanaveda_is_in_wishlist( $product_id ) {
	return in_array( absint( $product_id ), vanaveda_get_wishlist_ids(), true );
}

add_action( 'wp_ajax_vanaveda_wishlist_toggle', 'vanaveda_ajax_wishlist_toggle' );
add_action( 'wp_ajax_nopriv_vanaveda_wishlist_toggle', 'vanaveda_ajax_wishlist_toggle' );
function vanaveda_ajax_wishlist_toggle() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$mode       = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'toggle';

	$ids = vanaveda_get_wishlist_ids();

	if ( 'clear' === $mode ) {
		$ids   = array();
		$added = false;
	} elseif ( $product_id > 0 && 'product' === get_post_type( $product_id ) ) {
		if ( 'remove' === $mode || ( 'toggle' === $mode && in_array( $product_id, $ids, true ) ) ) {
			$ids   = array_diff( $ids, array( $product_id ) );
			$added = false;
		} else {
			$ids[] = $product_id;
			$added = true;
		}
	} else {
		wp_send_json_error( array( 'message' => __( 'Invalid product.', 'vanaveda' ) ), 400 );
	}

	$saved = vanaveda_save_wishlist_ids( $ids );
	wp_send_json_success(
		array(
			'added' => $added,
			'count' => count( $saved ),
			'ids'   => $saved,
		)
	);
}

add_action( 'wp_ajax_vanaveda_wishlist_move_to_cart', 'vanaveda_ajax_wishlist_move_to_cart' );
add_action( 'wp_ajax_nopriv_vanaveda_wishlist_move_to_cart', 'vanaveda_ajax_wishlist_move_to_cart' );
function vanaveda_ajax_wishlist_move_to_cart() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => __( 'Cart is unavailable.', 'vanaveda' ) ), 400 );
	}
	$move_all   = ! empty( $_POST['move_all'] );
	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$ids        = vanaveda_get_wishlist_ids();

	if ( function_exists( 'WC' ) && WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
		WC()->session->set_customer_session_cookie( true );
	}
	$targets = $move_all ? $ids : ( $product_id ? array( $product_id ) : array() );
	foreach ( $targets as $pid ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : false;
		if ( $product && $product->is_purchasable() && $product->is_in_stock() ) {
			WC()->cart->add_to_cart( $pid, 1 );
		}
	}
	WC()->cart->calculate_totals();
	$remaining = array_diff( $ids, $targets );
	$saved     = vanaveda_save_wishlist_ids( $remaining );

	wp_send_json_success(
		array(
			'wishlistCount' => count( $saved ),
			'cartCount'     => WC()->cart->get_cart_contents_count(),
		)
	);
}
