<?php
/**
 * WhatsApp First-Visit Welcome Popup & First-Action Automation Triggers.
 *
 * Captures WhatsApp leads & queues/sends welcome or confirmation messages on:
 * - First-Visit Welcome Popup
 * - Consult Booking
 * - Mobile OTP Login
 * - WooCommerce Checkout
 *
 * Ready for Meta WhatsApp Cloud API: once `whatsapp_api_key` and
 * `whatsapp_phone_number_id` are set in Customizer, messages send automatically.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalize an Indian mobile number to 10 digits.
 *
 * @param string $raw Raw phone string.
 * @return string 10-digit phone or empty string.
 */
function vanaveda_wa_normalize_phone( $raw ) {
	$digits = preg_replace( '/\D+/', '', (string) $raw );
	if ( strlen( $digits ) > 10 && '91' === substr( $digits, 0, 2 ) ) {
		$digits = substr( $digits, 2 );
	}
	if ( strlen( $digits ) > 10 ) {
		$digits = substr( $digits, -10 );
	}
	return ( 10 === strlen( $digits ) ) ? $digits : '';
}

/**
 * Check if WhatsApp Cloud API credentials are configured in Customizer.
 *
 * @return bool
 */
function vanaveda_wa_api_ready() {
	$token    = trim( (string) vanaveda_setting( 'whatsapp_api_key', '' ) );
	$phone_id = trim( (string) vanaveda_setting( 'whatsapp_phone_number_id', '' ) );
	return ( '' !== $token && '' !== $phone_id );
}

/**
 * Log a WhatsApp lead/trigger and send via Meta Cloud API when configured.
 *
 * @param string               $raw_phone Raw mobile number.
 * @param string               $source    Trigger source: welcome_popup|consult|checkout|otp_login.
 * @param array<string, mixed> $vars      Optional context (name, ref, order_id, date, time).
 * @return array<string, mixed>
 */
function vanaveda_send_whatsapp_message( $raw_phone, $source = 'welcome_popup', $vars = array() ) {
	$phone10 = vanaveda_wa_normalize_phone( $raw_phone );
	if ( '' === $phone10 ) {
		return array( 'ok' => false, 'status' => 'invalid_phone' );
	}

	// Avoid duplicate welcome messages for the same number on passive triggers.
	if ( in_array( $source, array( 'welcome_popup', 'otp_login' ), true ) ) {
		$welcomed = get_option( 'vanaveda_wa_welcomed_phones', array() );
		if ( ! is_array( $welcomed ) ) {
			$welcomed = array();
		}
		if ( in_array( $phone10, $welcomed, true ) ) {
			return array( 'ok' => true, 'status' => 'already_welcomed' );
		}
		$welcomed[] = $phone10;
		if ( count( $welcomed ) > 500 ) {
			$welcomed = array_slice( $welcomed, -500 );
		}
		update_option( 'vanaveda_wa_welcomed_phones', $welcomed, false );
	}

	$status = 'queued_no_api';
	if ( vanaveda_wa_api_ready() ) {
		$token    = trim( (string) vanaveda_setting( 'whatsapp_api_key', '' ) );
		$phone_id = trim( (string) vanaveda_setting( 'whatsapp_phone_number_id', '' ) );
		$to_wa    = '91' . $phone10;

		$coupon = trim( (string) vanaveda_setting( 'whatsapp_welcome_coupon', 'NAMO10' ) ) ?: 'NAMO10';
		$body   = sprintf(
			/* translators: 1: brand name, 2: coupon code */
			__( 'Namaste from %1$s! Thank you for connecting on WhatsApp. Use code %2$s for 10%% OFF on your Ayurvedic wellness order.', 'vanaveda' ),
			vanaveda_get_brand_name(),
			$coupon
		);
		if ( 'consult' === $source && ! empty( $vars['ref'] ) ) {
			$body = sprintf(
				__( 'Namaste %1$s! Your Free Vaidya Consultation (%2$s) for %3$s at %4$s is received. Our Ayurvedic desk will connect shortly.', 'vanaveda' ),
				$vars['name'] ?? '',
				$vars['ref'],
				$vars['date'] ?? '',
				$vars['time'] ?? ''
			);
		} elseif ( 'checkout' === $source && ! empty( $vars['order_id'] ) ) {
			$body = sprintf(
				__( 'Namaste %1$s! Thank you for your %2$s order #%3$s. We are preparing your fresh Ayurvedic formulations for dispatch.', 'vanaveda' ),
				$vars['name'] ?? '',
				vanaveda_get_brand_name(),
				$vars['order_id']
			);
		}

		$resp = wp_remote_post(
			'https://graph.facebook.com/v19.0/' . rawurlencode( $phone_id ) . '/messages',
			array(
				'timeout' => 8,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'messaging_product' => 'whatsapp',
						'to'                => $to_wa,
						'type'              => 'text',
						'text'              => array( 'body' => $body ),
					)
				),
			)
		);
		if ( ! is_wp_error( $resp ) && (int) wp_remote_retrieve_response_code( $resp ) < 300 ) {
			$status = 'sent';
		} else {
			$status = 'api_error';
		}
	}

	$leads = get_option( 'vanaveda_wa_leads', array() );
	if ( ! is_array( $leads ) ) {
		$leads = array();
	}
	$leads[] = array(
		'phone'  => $phone10,
		'source' => sanitize_key( $source ),
		'status' => $status,
		'time'   => current_time( 'mysql' ),
	);
	if ( count( $leads ) > 250 ) {
		$leads = array_slice( $leads, -250 );
	}
	update_option( 'vanaveda_wa_leads', $leads, false );

	return array(
		'ok'     => true,
		'status' => $status,
		'phone'  => $phone10,
	);
}

/**
 * AJAX handler for First-Visit Welcome Popup WhatsApp opt-in.
 */
function vanaveda_ajax_wa_welcome() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'vanaveda_ajax_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'vanaveda' ) ), 403 );
	}

	$raw_phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$phone10   = vanaveda_wa_normalize_phone( $raw_phone );
	if ( '' === $phone10 ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid 10-digit WhatsApp number.', 'vanaveda' ) ), 400 );
	}

	$res    = vanaveda_send_whatsapp_message( $phone10, 'welcome_popup' );
	$coupon = trim( (string) vanaveda_setting( 'whatsapp_welcome_coupon', 'NAMO10' ) ) ?: 'NAMO10';

	wp_send_json_success(
		array(
			'couponCode' => $coupon,
			'apiReady'   => vanaveda_wa_api_ready(),
			'status'     => $res['status'] ?? 'queued_no_api',
			'message'    => vanaveda_wa_api_ready()
				? __( 'Welcome message & 10% OFF code sent to your WhatsApp!', 'vanaveda' )
				: __( 'Your 10% OFF welcome code is unlocked below!', 'vanaveda' ),
		)
	);
}
add_action( 'wp_ajax_vanaveda_wa_welcome', 'vanaveda_ajax_wa_welcome' );
add_action( 'wp_ajax_nopriv_vanaveda_wa_welcome', 'vanaveda_ajax_wa_welcome' );

/**
 * Trigger WhatsApp order confirmation when a WooCommerce order is placed.
 *
 * @param int $order_id Order ID.
 */
function vanaveda_wa_on_checkout_order( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$phone = $order->get_billing_phone();
	if ( '' !== trim( (string) $phone ) ) {
		vanaveda_send_whatsapp_message(
			$phone,
			'checkout',
			array(
				'order_id' => $order->get_order_number(),
				'name'     => $order->get_billing_first_name(),
			)
		);
	}
}
add_action( 'woocommerce_checkout_order_processed', 'vanaveda_wa_on_checkout_order', 20, 1 );

/**
 * AJAX handler for Direct Quick Order (COD) inside Namo AI Vaidya Chat.
 */
function vanaveda_ajax_ai_quick_order() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'vanaveda_ajax_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh.', 'vanaveda' ) ), 403 );
	}
	if ( ! function_exists( 'wc_create_order' ) || ! function_exists( 'wc_get_product' ) ) {
		wp_send_json_error( array( 'message' => __( 'Store checkout is unavailable.', 'vanaveda' ) ), 500 );
	}

	$pid     = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$qty     = isset( $_POST['qty'] ) ? max( 1, min( 10, absint( $_POST['qty'] ) ) ) : 1;
	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? vanaveda_wa_normalize_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';
	$address = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
	$pincode = isset( $_POST['pincode'] ) ? preg_replace( '/\D+/', '', sanitize_text_field( wp_unslash( $_POST['pincode'] ) ) ) : '';

	$product = $pid ? wc_get_product( $pid ) : null;
	if ( ! $product || ! $product->is_purchasable() || '' === (string) $product->get_price() ) {
		wp_send_json_error( array( 'message' => __( 'Selected product cannot be ordered right now.', 'vanaveda' ) ), 400 );
	}
	if ( '' === $name || '' === $phone || '' === $address || 6 !== strlen( $pincode ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter valid Name, 10-digit Mobile, Address, and 6-digit PIN code.', 'vanaveda' ) ), 400 );
	}

	$parts = preg_split( '/\s+/', $name, 2 );
	$first = $parts[0] ?? $name;
	$last  = $parts[1] ?? '';

	$customer_id = get_current_user_id();
	if ( 0 === $customer_id ) {
		$existing = get_user_by( 'login', 'wa_' . $phone );
		if ( ! $existing ) {
			$found_users = get_users(
				array(
					'meta_key'   => 'billing_phone',
					'meta_value' => $phone,
					'number'     => 1,
				)
			);
			$existing    = ! empty( $found_users ) ? $found_users[0] : false;
		}
		if ( $existing && isset( $existing->ID ) ) {
			$customer_id = (int) $existing->ID;
		} else {
			$new_uid = wp_insert_user(
				array(
					'user_login'   => 'wa_' . $phone,
					'user_pass'    => wp_generate_password( 16, true ),
					'user_email'   => $phone . '@customer.namoayurveda.local',
					'display_name' => $name,
					'first_name'   => $first,
					'last_name'    => $last,
					'role'         => 'customer',
				)
			);
			if ( ! is_wp_error( $new_uid ) ) {
				$customer_id = (int) $new_uid;
			}
		}
		if ( $customer_id > 0 ) {
			wp_set_current_user( $customer_id );
			wp_set_auth_cookie( $customer_id, true, is_ssl() );
			if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
				wc_set_customer_auth_cookie( $customer_id );
			}
		}
	}

	if ( $customer_id > 0 ) {
		update_user_meta( $customer_id, 'first_name', $first );
		update_user_meta( $customer_id, 'last_name', $last );
		update_user_meta( $customer_id, 'billing_first_name', $first );
		update_user_meta( $customer_id, 'billing_last_name', $last );
		update_user_meta( $customer_id, 'billing_phone', $phone );
		update_user_meta( $customer_id, 'billing_address_1', $address );
		update_user_meta( $customer_id, 'billing_postcode', $pincode );
	}

	$order = wc_create_order(
		array(
			'customer_id' => $customer_id,
		)
	);
	if ( is_wp_error( $order ) ) {
		wp_send_json_error( array( 'message' => $order->get_error_message() ), 500 );
	}

	$order->add_product( $product, $qty );
	$addr_data = array(
		'first_name' => $first,
		'last_name'  => $last,
		'address_1'  => $address,
		'postcode'   => $pincode,
		'country'    => 'IN',
		'phone'      => $phone,
		'email'      => is_user_logged_in() ? wp_get_current_user()->user_email : '',
	);
	$order->set_address( $addr_data, 'billing' );
	$order->set_address( $addr_data, 'shipping' );
	$order->set_payment_method( 'cod' );
	$order->set_payment_method_title( __( 'Cash on Delivery', 'vanaveda' ) );
	$order->add_order_note( __( 'Quick Order placed via Namo AI Vaidya Chat.', 'vanaveda' ) );
	$order->calculate_totals();
	$order->update_status( 'processing', __( 'AI Chat Quick COD Order.', 'vanaveda' ) );

	vanaveda_send_whatsapp_message(
		$phone,
		'checkout',
		array(
			'order_id' => $order->get_order_number(),
			'name'     => $first,
		)
	);

	wp_send_json_success(
		array(
			'orderId'     => $order->get_id(),
			'orderNumber' => $order->get_order_number(),
			'total'       => html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' ),
			'thankYouUrl' => $order->get_checkout_order_received_url(),
			'message'     => sprintf(
				/* translators: 1: order number, 2: total */
				__( 'Order #%1$s Confirmed (COD · %2$s)! We are preparing your Ayurvedic pack for dispatch.', 'vanaveda' ),
				$order->get_order_number(),
				html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' )
			),
		)
	);
}
add_action( 'wp_ajax_vanaveda_ai_quick_order', 'vanaveda_ajax_ai_quick_order' );
add_action( 'wp_ajax_nopriv_vanaveda_ai_quick_order', 'vanaveda_ajax_ai_quick_order' );
