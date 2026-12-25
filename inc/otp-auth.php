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
 * Check if a 10-digit Indian mobile number is invalid, dummy, or a known test pattern.
 *
 * @param string $digits 10-digit mobile number.
 * @return string|false Error message if invalid/fake, or false if valid.
 */
function vanaveda_validate_indian_mobile( $digits ) {
	if ( ! preg_match( '/^[6-9][0-9]{9}$/', $digits ) ) {
		return __( 'Please enter a valid 10-digit Indian mobile number (starting with 6–9).', 'vanaveda' );
	}
	if ( preg_match( '/(\d)\1{6,}/', $digits ) || preg_match( '/^(\d\d)\1{4}$/', $digits ) ) {
		return __( 'Test or repeated mobile numbers are not allowed. Please enter your real number.', 'vanaveda' );
	}
	$blocked_test = array(
		'9876543210', '9876543211', '9876543212', '9123456789', '6789012345',
		'9999988888', '9999999998', '8888877777', '7777766666',
		'9000000000', '8000000000', '7000000000', '6000000000',
	);
	if ( in_array( $digits, $blocked_test, true ) ) {
		return __( 'Demo/test mobile numbers cannot receive OTP. Please enter your active number.', 'vanaveda' );
	}
	return false;
}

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

	$mob_err = vanaveda_validate_indian_mobile( $digits );
	if ( $mob_err ) {
		return new WP_Error( 'fake_mobile', $mob_err );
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

	$limit_key  = 'vv_otp_sends_' . md5( $channel . '|' . $clean_id );
	$send_count = (int) get_transient( $limit_key );
	if ( $send_count >= 3 ) {
		return new WP_Error( 'otp_limit', __( 'Maximum OTP resend limit (2) reached. Please try again after 15 minutes.', 'vanaveda' ) );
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
	} else {
		set_transient( $limit_key, $send_count + 1, 15 * MINUTE_IN_SECONDS );
	}

	return array(
		'channel'      => 'mobile',
		'identifier'   => $clean_id,
		'dispatched'   => (bool) $dispatched,
		'configured'   => $configured,
		'resends_left' => max( 0, 3 - ( $send_count + 1 ) ),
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

	// For Email Login, check if an account exists; Mobile OTP auto-registers new users on verify.
	if ( 'login' === $context ) {
		$parsed = vanaveda_parse_otp_identifier( $identifier, $channel_hint );
		if ( is_wp_error( $parsed ) ) {
			wp_send_json_error( array( 'message' => $parsed->get_error_message() ), 400 );
		}
		if ( 'email' === $parsed['channel'] ) {
			$user = vanaveda_find_user_by_otp_identifier( 'email', $parsed['identifier'] );
			if ( ! $user ) {
				wp_send_json_error( array( 'message' => __( 'No customer account is registered with this email address.', 'vanaveda' ) ), 404 );
			}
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
		$gw_err   = function_exists( 'get_transient' ) ? get_transient( 'vanaveda_last_sms_error' ) : '';
		$fail_msg = ( 'email' === $result['channel'] )
			? __( 'Could not send Email OTP. Please check your WordPress mail / SMTP configuration.', 'vanaveda' )
			: ( $gw_err ? sprintf( __( 'Could not deliver SMS OTP (%s). Check if the number is active/reachable.', 'vanaveda' ), $gw_err ) : __( 'SMS gateway could not deliver OTP. Please check your number & network.', 'vanaveda' ) );
		wp_send_json_error(
			array(
				'channel' => $result['channel'],
				'message' => $fail_msg,
			),
			500
		);
	}

	$cust_name = '';
	if ( 'mobile' === $result['channel'] ) {
		$existing_u = vanaveda_find_user_by_otp_identifier( 'mobile', $result['identifier'] );
		if ( $existing_u ) {
			$fn        = trim( get_user_meta( $existing_u->ID, 'billing_first_name', true ) . ' ' . get_user_meta( $existing_u->ID, 'billing_last_name', true ) );
			$dn        = $fn ?: $existing_u->display_name;
			if ( $dn && 0 !== strpos( $dn, '+91' ) && 0 !== strpos( $dn, 'vv_' ) ) {
				$cust_name = $dn;
			}
		}
	}

	$success_msg = ( 'email' === $result['channel'] )
		? sprintf( __( 'A 6-digit OTP has been sent to %s.', 'vanaveda' ), $result['identifier'] )
		: sprintf( __( 'A 6-digit OTP has been sent via SMS to +91 %s.', 'vanaveda' ), $result['identifier'] );

	wp_send_json_success(
		array(
			'channel'       => $result['channel'],
			'identifier'    => $result['identifier'],
			'message'       => $success_msg,
			'customer_name' => $cust_name,
			'resends_left'  => $result['resends_left'] ?? 2,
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
