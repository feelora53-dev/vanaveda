<?php
/**
 * Express Checkout Modal — AJAX State, Coupon, Shipping & Order Creation.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

function vanaveda_cm_price( $amount ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
}

function vanaveda_cm_ensure_cart() {
	if ( function_exists( 'WC' ) && ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
}

/**
 * Build a clean JSON snapshot of the active WooCommerce cart & customer prefill.
 */
function vanaveda_cm_build_state() {
	vanaveda_cm_ensure_cart();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return array( 'empty' => true );
	}

	WC()->cart->calculate_shipping();
	WC()->cart->calculate_totals();

	$items = array();
	foreach ( WC()->cart->get_cart() as $cart_item ) {
		$prod = $cart_item['data'] ?? null;
		if ( ! $prod instanceof WC_Product || ! $prod->exists() || $cart_item['quantity'] <= 0 ) {
			continue;
		}
		$items[] = array(
			'name'     => $prod->get_name(),
			'qty'      => (int) $cart_item['quantity'],
			'image'    => vanaveda_product_image_url( $prod, 'vanaveda-thumb' ),
			'subtotal' => vanaveda_cm_price( $cart_item['line_subtotal'] ),
		);
	}

	if ( empty( $items ) ) {
		return array( 'empty' => true );
	}

	$shipping_rates = array();
	$chosen_methods = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
	$chosen_id      = $chosen_methods[0] ?? '';
	$packages       = WC()->shipping() ? WC()->shipping()->get_packages() : array();

	if ( ! empty( $packages[0]['rates'] ) ) {
		foreach ( $packages[0]['rates'] as $rate_id => $rate ) {
			$cost = (float) $rate->get_cost();
			$shipping_rates[] = array(
				'id'       => $rate_id,
				'label'    => $rate->get_label(),
				'cost'     => $cost,
				'costText' => $cost > 0 ? vanaveda_cm_price( $cost ) : __( 'Free', 'vanaveda' ),
				'selected' => ( $rate_id === $chosen_id ),
			);
		}
	}

	$coupons = array();
	foreach ( WC()->cart->get_applied_coupons() as $cc ) {
		$coupons[] = strtoupper( $cc );
	}

	$uid        = get_current_user_id();
	$raw_phone  = $uid ? (string) get_user_meta( $uid, 'billing_phone', true ) : '';
	$clean_mob  = preg_replace( '/\D+/', '', $raw_phone );
	if ( strlen( $clean_mob ) > 10 ) {
		$clean_mob = substr( $clean_mob, -10 );
	}
	$raw_email = $uid ? (string) get_user_meta( $uid, 'billing_email', true ) : '';
	if ( '' === $raw_email && $uid ) {
		$u         = get_userdata( $uid );
		$raw_email = $u ? $u->user_email : '';
	}
	$show_email = ( false !== strpos( $raw_email, '@phone.namoayurveda.local' ) ) ? '' : $raw_email;

	$prefill = array(
		'first_name' => $uid ? (string) get_user_meta( $uid, 'billing_first_name', true ) : '',
		'last_name'  => $uid ? (string) get_user_meta( $uid, 'billing_last_name', true ) : '',
		'phone'      => $clean_mob,
		'email'      => $show_email,
		'postcode'   => $uid ? (string) get_user_meta( $uid, 'billing_postcode', true ) : '',
		'address_1'  => $uid ? (string) get_user_meta( $uid, 'billing_address_1', true ) : '',
		'address_2'  => $uid ? (string) get_user_meta( $uid, 'billing_address_2', true ) : '',
		'city'       => $uid ? (string) get_user_meta( $uid, 'billing_city', true ) : '',
		'state'      => $uid ? (string) get_user_meta( $uid, 'billing_state', true ) : '',
	);

	$verified = ( $uid > 0 && (bool) preg_match( '/^[6-9][0-9]{9}$/', $clean_mob ) );
	$ship_tot = (float) WC()->cart->get_shipping_total();

	return array(
		'empty'         => false,
		'itemCount'     => (int) WC()->cart->get_cart_contents_count(),
		'items'         => $items,
		'subtotal'      => vanaveda_cm_price( WC()->cart->get_subtotal() ),
		'discount'      => (float) WC()->cart->get_discount_total(),
		'discountText'  => vanaveda_cm_price( WC()->cart->get_discount_total() ),
		'shippingCost'  => $ship_tot,
		'shippingText'  => $ship_tot > 0 ? vanaveda_cm_price( $ship_tot ) : __( 'Free', 'vanaveda' ),
		'total'         => vanaveda_cm_price( WC()->cart->get_total( 'edit' ) ),
		'coupons'       => $coupons,
		'shippingRates' => $shipping_rates,
		'verified'      => $verified,
		'prefill'       => $prefill,
		'savedAddrs'    => function_exists( 'vanaveda_get_saved_addresses' ) ? vanaveda_get_saved_addresses() : array(),
	);
}

add_action( 'wp_ajax_vanaveda_cm_state', 'vanaveda_ajax_cm_state' );
add_action( 'wp_ajax_nopriv_vanaveda_cm_state', 'vanaveda_ajax_cm_state' );
function vanaveda_ajax_cm_state() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	wp_send_json_success( vanaveda_cm_build_state() );
}

add_action( 'wp_ajax_vanaveda_cm_coupon', 'vanaveda_ajax_cm_coupon' );
add_action( 'wp_ajax_nopriv_vanaveda_cm_coupon', 'vanaveda_ajax_cm_coupon' );
function vanaveda_ajax_cm_coupon() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : 'apply';
	if ( 'remove' !== $op ) {
		if ( ! function_exists( 'vanaveda_enforce_rate_limit' ) ) {
			wp_send_json_error( array( 'message' => __( 'Coupon validation is temporarily unavailable. Please try again shortly.', 'vanaveda' ) ), 503 );
		}
		vanaveda_enforce_rate_limit( 'cm_coupon', 15, 5 * MINUTE_IN_SECONDS );
	}

	vanaveda_cm_ensure_cart();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => __( 'Cart unavailable.', 'vanaveda' ) ), 400 );
	}
	$code = isset( $_POST['code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['code'] ) ) : '';
	wc_clear_notices();
	$ok  = true;
	$msg = '';
	if ( 'remove' === $op && $code ) {
		WC()->cart->remove_coupon( $code );
		$msg = __( 'Coupon removed.', 'vanaveda' );
	} elseif ( '' === $code ) {
		$ok  = false;
		$msg = __( 'Please enter a coupon code.', 'vanaveda' );
	} else {
		$res = WC()->cart->apply_coupon( $code );
		if ( is_wp_error( $res ) ) {
			$ok  = false;
			$msg = $res->get_error_message();
		} elseif ( ! $res ) {
			$ok      = false;
			$notices = wc_get_notices( 'error' );
			$msg     = ! empty( $notices[0]['notice'] ) ? wp_strip_all_tags( $notices[0]['notice'] ) : __( 'Invalid coupon code.', 'vanaveda' );
		} else {
			$msg = __( 'Coupon applied!', 'vanaveda' );
		}
	}
	wc_clear_notices();
	$state            = vanaveda_cm_build_state();
	$state['message'] = html_entity_decode( $msg, ENT_QUOTES, 'UTF-8' );
	$state['ok']      = $ok;
	wp_send_json_success( $state );
}

add_action( 'wp_ajax_vanaveda_cm_shipping', 'vanaveda_ajax_cm_shipping' );
add_action( 'wp_ajax_nopriv_vanaveda_cm_shipping', 'vanaveda_ajax_cm_shipping' );
function vanaveda_ajax_cm_shipping() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	vanaveda_cm_ensure_cart();
	$rate_id = isset( $_POST['rate_id'] ) ? sanitize_text_field( wp_unslash( $_POST['rate_id'] ) ) : '';
	if ( function_exists( 'WC' ) && WC()->session && '' !== $rate_id ) {
		WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
	}
	wp_send_json_success( vanaveda_cm_build_state() );
}

add_action( 'wp_ajax_vanaveda_cm_place_order', 'vanaveda_ajax_cm_place_order' );
add_action( 'wp_ajax_nopriv_vanaveda_cm_place_order', 'vanaveda_ajax_cm_place_order' );
function vanaveda_ajax_cm_place_order() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	if ( function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		vanaveda_enforce_rate_limit( 'cm_place_order_5m', 5, 5 * MINUTE_IN_SECONDS );
		vanaveda_enforce_rate_limit( 'cm_place_order_1h', 10, HOUR_IN_SECONDS );
	}

	vanaveda_cm_ensure_cart();
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		wp_send_json_error( array( 'message' => __( 'Your cart is empty.', 'vanaveda' ) ), 400 );
	}

	$postcode   = isset( $_POST['postcode'] ) ? preg_replace( '/\D+/', '', sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) ) : '';
	$phone      = isset( $_POST['phone'] ) ? preg_replace( '/\D+/', '', sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';
	$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
	$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
	$address_1  = isset( $_POST['address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['address_1'] ) ) : '';
	$address_2  = isset( $_POST['address_2'] ) ? sanitize_text_field( wp_unslash( $_POST['address_2'] ) ) : '';
	$city       = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
	$state      = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
	$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$addr_type  = isset( $_POST['address_type'] ) ? sanitize_text_field( wp_unslash( $_POST['address_type'] ) ) : 'Home';

	if ( strlen( $phone ) > 10 ) {
		$phone = substr( $phone, -10 );
	}
	if ( ! preg_match( '/^[1-9][0-9]{5}$/', $postcode ) || ! preg_match( '/^[6-9][0-9]{9}$/', $phone ) || '' === $first_name || '' === $address_1 || '' === $city || '' === $state ) {
		wp_send_json_error( array( 'message' => __( 'Please fill all required delivery details.', 'vanaveda' ) ), 400 );
	}
	if ( '' === $email ) {
		$email = 'mobile_' . $phone . '@phone.namoayurveda.local';
	}

	WC()->cart->calculate_shipping();
	WC()->cart->calculate_totals();

	$uid = get_current_user_id();
	$order = wc_create_order( array( 'customer_id' => $uid ) );
	if ( is_wp_error( $order ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not create order. Please try again.', 'vanaveda' ) ), 500 );
	}

	foreach ( WC()->cart->get_cart() as $cart_item ) {
		$prod = $cart_item['data'] ?? null;
		if ( $prod instanceof WC_Product && $cart_item['quantity'] > 0 ) {
			$order->add_product( $prod, (int) $cart_item['quantity'] );
		}
	}

	foreach ( WC()->cart->get_applied_coupons() as $coupon_code ) {
		$order->apply_coupon( $coupon_code );
	}

	// Attach selected shipping rate.
	$chosen_methods = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
	$chosen_id      = $chosen_methods[0] ?? '';
	$packages       = WC()->shipping() ? WC()->shipping()->get_packages() : array();
	if ( ! empty( $packages[0]['rates'] ) ) {
		$rate = isset( $packages[0]['rates'][ $chosen_id ] ) ? $packages[0]['rates'][ $chosen_id ] : reset( $packages[0]['rates'] );
		if ( $rate ) {
			$ship_item = new WC_Order_Item_Shipping();
			$ship_item->set_shipping_rate( $rate );
			$order->add_item( $ship_item );
		}
	}

	$address = array(
		'first_name' => $first_name,
		'last_name'  => $last_name,
		'email'      => $email,
		'phone'      => $phone,
		'address_1'  => $address_1,
		'address_2'  => $address_2,
		'city'       => $city,
		'state'      => $state,
		'postcode'   => $postcode,
		'country'    => 'IN',
	);
	$order->set_address( $address, 'billing' );
	$order->set_address( $address, 'shipping' );
	$order->update_meta_data( '_vv_address_type', $addr_type );
	$order->set_payment_method( 'cod' );
	$order->set_payment_method_title( __( 'Cash on delivery', 'vanaveda' ) );
	$order->calculate_totals();
	$order->update_status( 'processing', __( 'Order placed via Express Checkout Modal (COD).', 'vanaveda' ) );
	$order->save();

	if ( $uid > 0 ) {
		foreach ( $address as $k => $v ) {
			if ( '' !== $v ) {
				update_user_meta( $uid, 'billing_' . $k, $v );
				update_user_meta( $uid, 'shipping_' . $k, $v );
			}
		}
	}

	WC()->cart->empty_cart();

	wp_send_json_success(
		array(
			'order_id' => $order->get_id(),
			'redirect' => $order->get_checkout_order_received_url(),
		)
	);
}

/**
 * AJAX: 1-Click Reorder from My Orders / Order Details.
 */
add_action( 'wp_ajax_vanaveda_reorder', 'vanaveda_ajax_reorder' );
function vanaveda_ajax_reorder() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	if ( ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => __( 'Please log in to reorder.', 'vanaveda' ) ), 403 );
	}

	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$order    = $order_id ? wc_get_order( $order_id ) : false;
	if ( ! $order || (int) $order->get_customer_id() !== (int) get_current_user_id() ) {
		wp_send_json_error( array( 'message' => __( 'Order not found.', 'vanaveda' ) ), 404 );
	}

	if ( WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
		WC()->session->set_customer_session_cookie( true );
	}

	$added = 0;
	foreach ( $order->get_items() as $item ) {
		$pid = $item->get_product_id();
		$vid = $item->get_variation_id();
		$qty = max( 1, (int) $item->get_quantity() );
		$prod = wc_get_product( $vid ?: $pid );
		if ( ! $prod || ! $prod->is_purchasable() || ! $prod->is_in_stock() ) {
			continue;
		}
		if ( WC()->cart->add_to_cart( $pid, $qty, $vid ) ) {
			$added++;
		}
	}

	if ( 0 === $added ) {
		wp_send_json_error( array( 'message' => __( 'Items from this order are currently unavailable.', 'vanaveda' ) ), 400 );
	}

	WC()->cart->calculate_totals();
	wp_send_json_success(
		array(
			'added' => $added,
			'count' => (int) WC()->cart->get_cart_contents_count(),
		)
	);
}
