<?php
/**
 * Unified Mobile SMS & Email (Gmail) OTP Authentication & Verification Engine.
 *
 * Email (Gmail) OTP works immediately via WordPress wp_mail() (or custom filter).
 * Mobile SMS OTP uses the `vanaveda_send_sms_otp` filter hook so any Indian SMS
 * gateway (MSG91, Fast2SMS, 2Factor, Twilio, WhatsApp API) can be plugged in
 * cleanly when provider credentials are ready.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalize and classify an OTP identifier as either 'email' or 'mobile'.
 *
 * @param string $raw          Raw mobile number or email address.
 * @param string $channel_hint Optional preferred channel ('email' or 'mobile').
 * @return array|WP_Error      Array with 'channel' and 'identifier', or WP_Error.
 */
function vanaveda_parse_otp_identifier( $raw, $channel_hint = '' ) {
	$raw = trim( (string) $raw );

	if ( 'email' === $channel_hint || ( '' === $channel_hint && false !== strpos( $raw, '@' ) ) ) {
		$email = strtolower( sanitize_email( $raw ) );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Please enter a valid email address (e.g. name@gmail.com).', 'vanaveda' ) );
		}
		return array(
			'channel'    => 'email',
			'identifier' => $email,
		);
	}

	$digits = preg_replace( '/[^0-9]/', '', $raw );
	if ( strlen( $digits ) === 12 && 0 === strpos( $digits, '91' ) ) {
		$digits = substr( $digits, -10 );
	}
	if ( ! preg_match( '/^[0-9]{10}$/', $digits ) ) {
		return new WP_Error( 'invalid_mobile', __( 'Please enter a valid 10-digit mobile number.', 'vanaveda' ) );
	}

	return array(
		'channel'    => 'mobile',
		'identifier' => $digits,
	);
}

/**
 * Look up a WordPress customer account by Email or Mobile (billing_phone).
 *
 * @param string $channel    'email' or 'mobile'.
 * @param string $identifier Normalized email or 10-digit mobile number.
 * @return WP_User|false
 */
function vanaveda_find_user_by_otp_identifier( $channel, $identifier ) {
	if ( 'email' === $channel ) {
		return get_user_by( 'email', $identifier );
	}

	$candidates = array( $identifier, '+91' . $identifier, '91' . $identifier );
	$users      = get_users(
		array(
			'meta_query' => array(
				array(
					'key'     => 'billing_phone',
					'value'   => $candidates,
					'compare' => 'IN',
				),
			),
			'number'     => 1,
		)
	);

	return ! empty( $users ) ? $users[0] : false;
}

/**
 * Generate and dispatch a hashed 6-digit OTP via Email or SMS hook.
 */
function vanaveda_dispatch_otp( $identifier, $context = 'login', $channel_hint = '' ) {
	$parsed = vanaveda_parse_otp_identifier( $identifier, $channel_hint );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$channel  = $parsed['channel'];
	$clean_id = $parsed['identifier'];
	$hash_key = md5( $context . '|' . $channel . '|' . $clean_id );

	$cooldown_key = 'vv_otp_cd_' . $hash_key;
	if ( get_transient( $cooldown_key ) ) {
		return new WP_Error( 'otp_cooldown', __( 'Please wait 30 seconds before requesting another OTP.', 'vanaveda' ) );
	}

	$otp  = (string) wp_rand( 100000, 999999 );
	$hash = wp_hash_password( $otp );

	set_transient(
		'vv_otp_' . $hash_key,
		array(
			'hash'     => $hash,
			'attempts' => 0,
		),
		10 * MINUTE_IN_SECONDS
	);
	set_transient( $cooldown_key, 1, 30 );

	/**
	 * Action hook fired whenever an OTP is generated (useful for logging or custom integrations).
	 */
	do_action( 'vanaveda_otp_generated', $clean_id, $otp, $context, $channel );

	if ( 'email' === $channel ) {
		/**
		 * Optional custom email OTP transport filter. Return true if handled.
		 */
		$dispatched = apply_filters( 'vanaveda_send_email_otp', false, $clean_id, $otp, $context );

		if ( ! $dispatched ) {
			$context_labels = array(
				'login'    => __( 'Login', 'vanaveda' ),
				'register' => __( 'Registration', 'vanaveda' ),
				'checkout' => __( 'Checkout Verification', 'vanaveda' ),
			);
			$ctx_label = $context_labels[ $context ] ?? __( 'Verification', 'vanaveda' );
			$brand     = function_exists( 'vanaveda_get_brand_name' ) ? vanaveda_get_brand_name() : get_bloginfo( 'name' );
			$subject   = sprintf( __( '%1$s — Your %2$s OTP is %3$s', 'vanaveda' ), $brand, $ctx_label, $otp );
			$body      = sprintf(
				__( "Namaste,\n\nYour 6-digit %1\$s verification code for %2\$s is:\n\n%3\$s\n\nThis OTP is valid for 10 minutes. Please do not share it with anyone.\n\nRegards,\n%2\$s", 'vanaveda' ),
				$ctx_label,
				$brand,
				$otp
			);
			$dispatched = wp_mail( $clean_id, $subject, $body );
		}

		if ( ! $dispatched ) {
			delete_transient( $cooldown_key );
		}

		return array(
			'channel'    => 'email',
			'identifier' => $clean_id,
			'dispatched' => (bool) $dispatched,
			'configured' => true,
		);
	}

	/**
	 * Hook for external SMS / WhatsApp OTP provider integration (MSG91, Fast2SMS, 2Factor, etc.).
	 * Return true when dispatched by an active provider.
	 */
	$configured = function_exists( 'vanaveda_is_sms_otp_configured' )
		? vanaveda_is_sms_otp_configured()
		: has_filter( 'vanaveda_send_sms_otp' );
	$dispatched = apply_filters( 'vanaveda_send_sms_otp', false, $clean_id, $otp, $context );

	if ( ! $configured ) {
		delete_transient( $cooldown_key );
	} elseif ( ! $dispatched ) {
		delete_transient( $cooldown_key );
	}

	return array(
		'channel'    => 'mobile',
		'identifier' => $clean_id,
		'dispatched' => (bool) $dispatched,
		'configured' => $configured,
	);
}

/**
 * Verify a 6-digit OTP code with brute-force attempt limits.
 */
function vanaveda_verify_otp( $identifier, $code, $context = 'login', $channel_hint = '' ) {
	$parsed = vanaveda_parse_otp_identifier( $identifier, $channel_hint );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$channel  = $parsed['channel'];
	$clean_id = $parsed['identifier'];
	$hash_key = md5( $context . '|' . $channel . '|' . $clean_id );
	$key      = 'vv_otp_' . $hash_key;
	$record   = get_transient( $key );

	if ( ! is_array( $record ) || empty( $record['hash'] ) ) {
		return new WP_Error( 'otp_expired', __( 'OTP has expired or was not requested.', 'vanaveda' ) );
	}

	if ( (int) $record['attempts'] >= 5 ) {
		delete_transient( $key );
		return new WP_Error( 'otp_locked', __( 'Too many incorrect attempts. Request a new OTP.', 'vanaveda' ) );
	}

	if ( ! wp_check_password( trim( (string) $code ), $record['hash'] ) ) {
		$record['attempts'] = (int) $record['attempts'] + 1;
		set_transient( $key, $record, 10 * MINUTE_IN_SECONDS );
		return new WP_Error( 'otp_mismatch', __( 'Invalid 6-digit OTP entered.', 'vanaveda' ) );
	}

	delete_transient( $key );

	return array(
		'channel'    => $channel,
		'identifier' => $clean_id,
	);
}

/**
 * AJAX: Send OTP via Mobile SMS or Email (Gmail) for Login, Register, or Checkout.
 */
add_action( 'wp_ajax_vanaveda_send_otp', 'vanaveda_ajax_send_otp' );
add_action( 'wp_ajax_nopriv_vanaveda_send_otp', 'vanaveda_ajax_send_otp' );
function vanaveda_ajax_send_otp() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	$identifier   = isset( $_POST['identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['identifier'] ) ) : '';
	$context      = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'login';
	$channel_hint = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';

	if ( ! in_array( $context, array( 'login', 'register', 'checkout' ), true ) ) {
		$context = 'login';
	}

	// For Login context, check if an account exists before dispatching SMS/Email credits.
	if ( 'login' === $context ) {
		$parsed = vanaveda_parse_otp_identifier( $identifier, $channel_hint );
		if ( is_wp_error( $parsed ) ) {
			wp_send_json_error( array( 'message' => $parsed->get_error_message() ), 400 );
		}
		$user = vanaveda_find_user_by_otp_identifier( $parsed['channel'], $parsed['identifier'] );
		if ( ! $user ) {
			$not_found_msg = ( 'email' === $parsed['channel'] )
				? __( 'No customer account is registered with this email address.', 'vanaveda' )
				: __( 'No customer account is linked to this mobile number.', 'vanaveda' );
			wp_send_json_error( array( 'message' => $not_found_msg ), 404 );
		}
	}

	$result = vanaveda_dispatch_otp( $identifier, $context, $channel_hint );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	if ( ! $result['configured'] ) {
		wp_send_json_error(
			array(
				'requiresIntegration' => true,
				'channel'             => $result['channel'],
				'message'             => __( 'SMS OTP provider is not connected yet. Please switch to Email (Gmail) OTP or connect your SMS API.', 'vanaveda' ),
			),
			503
		);
	}

	if ( ! $result['dispatched'] ) {
		$fail_msg = ( 'email' === $result['channel'] )
			? __( 'Could not send Email OTP. Please check your WordPress mail / SMTP configuration.', 'vanaveda' )
			: __( 'SMS gateway failed to send OTP. Please try again or use Email (Gmail) OTP.', 'vanaveda' );
		wp_send_json_error(
			array(
				'channel' => $result['channel'],
				'message' => $fail_msg,
			),
			500
		);
	}

	$success_msg = ( 'email' === $result['channel'] )
		? sprintf( __( 'A 6-digit OTP has been sent to %s.', 'vanaveda' ), $result['identifier'] )
		: sprintf( __( 'A 6-digit OTP has been sent via SMS to +91 %s.', 'vanaveda' ), $result['identifier'] );

	wp_send_json_success(
		array(
			'channel'    => $result['channel'],
			'identifier' => $result['identifier'],
			'message'    => $success_msg,
		)
	);
}

/**
 * AJAX: Verify OTP for Login, Register, or Checkout.
 */
add_action( 'wp_ajax_vanaveda_verify_otp', 'vanaveda_ajax_verify_otp' );
add_action( 'wp_ajax_nopriv_vanaveda_verify_otp', 'vanaveda_ajax_verify_otp' );
function vanaveda_ajax_verify_otp() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	$identifier   = isset( $_POST['identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['identifier'] ) ) : '';
	$code         = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
	$context      = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'login';
	$channel_hint = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';

	if ( ! in_array( $context, array( 'login', 'register', 'checkout' ), true ) ) {
		$context = 'login';
	}

	$verified = vanaveda_verify_otp( $identifier, $code, $context, $channel_hint );
	if ( is_wp_error( $verified ) ) {
		wp_send_json_error( array( 'message' => $verified->get_error_message() ), 400 );
	}

	$channel  = $verified['channel'];
	$clean_id = $verified['identifier'];

	if ( 'login' === $context && ! is_user_logged_in() ) {
		$user = vanaveda_find_user_by_otp_identifier( $channel, $clean_id );
		if ( ! $user && 'mobile' === $channel ) {
			// Auto-register customer on first Mobile OTP login so no password/email is required.
			$synth_email = 'mobile_' . $clean_id . '@phone.namoayurveda.local';
			$new_uid     = 0;
			if ( function_exists( 'wc_create_new_customer' ) ) {
				$created = wc_create_new_customer( $synth_email, 'vv_' . $clean_id, wp_generate_password( 18, true, true ) );
				if ( ! is_wp_error( $created ) ) {
					$new_uid = (int) $created;
				}
			} else {
				$created = wp_insert_user(
					array(
						'user_login'   => 'vv_' . $clean_id,
						'user_pass'    => wp_generate_password( 18, true, true ),
						'user_email'   => $synth_email,
						'display_name' => '+91 ' . $clean_id,
						'role'         => 'customer',
					)
				);
				if ( ! is_wp_error( $created ) ) {
					$new_uid = (int) $created;
				}
			}
			if ( $new_uid > 0 ) {
				update_user_meta( $new_uid, 'billing_phone', $clean_id );
				$user = get_user_by( 'id', $new_uid );
			}
		}
		if ( $user ) {
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, true, is_ssl() );
			if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
				wc_set_customer_auth_cookie( $user->ID );
			}
			if ( 'mobile' === $channel && function_exists( 'vanaveda_send_whatsapp_message' ) ) {
				vanaveda_send_whatsapp_message( $clean_id, 'otp_login' );
			}
			wp_send_json_success(
				array(
					'verified'   => true,
					'channel'    => $channel,
					'identifier' => $clean_id,
					'message'    => __( 'OTP verified. Signing you in...', 'vanaveda' ),
					'redirect'   => vanaveda_account_url(),
				)
			);
		}
		$not_found_msg = ( 'email' === $channel )
			? __( 'No customer account is registered with this email address.', 'vanaveda' )
			: __( 'Could not sign in with this mobile number. Please try again.', 'vanaveda' );
		wp_send_json_error( array( 'message' => $not_found_msg ), 404 );
	}

	if ( 'register' === $context ) {
		$ok_key = 'vv_otp_verified_' . md5( 'register|' . $channel . '|' . $clean_id );
		set_transient( $ok_key, 1, 15 * MINUTE_IN_SECONDS );
	}

	if ( 'checkout' === $context && function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'vv_checkout_otp_verified', $clean_id );
		WC()->session->set( 'vv_checkout_otp_channel', $channel );
	}

	$ok_msg = ( 'email' === $channel )
		? sprintf( __( 'Email verified (%s).', 'vanaveda' ), $clean_id )
		: sprintf( __( 'Mobile verified (+91 %s).', 'vanaveda' ), $clean_id );
	if ( 'mobile' === $channel && function_exists( 'vanaveda_send_whatsapp_message' ) ) {
		vanaveda_send_whatsapp_message( $clean_id, 'otp_login' );
	}

	wp_send_json_success(
		array(
			'verified'   => true,
			'channel'    => $channel,
			'identifier' => $clean_id,
			'message'    => $ok_msg,
		)
	);
}
