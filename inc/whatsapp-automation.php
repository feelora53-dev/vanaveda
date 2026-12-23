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
	if ( ! wp_verify_nonce( $nonce, 'vanaveda_nonce' ) ) {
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
