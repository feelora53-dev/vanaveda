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
 * Check whether a WP_User belongs strictly to permitted non-privileged customer roles
 * and holds none of the explicitly denied administrative/privileged capabilities.
 *
 * @param mixed $user User object.
 * @return bool
 */
function vanaveda_is_permitted_otp_user( $user ) {
	if ( ! ( $user instanceof WP_User ) || ! $user->exists() ) {
		return false;
	}
	if ( function_exists( 'is_super_admin' ) && is_super_admin( $user->ID ) ) {
		return false;
	}
	$roles     = (array) $user->roles;
	$permitted = array( 'customer', 'subscriber' );
	if ( empty( $roles ) || empty( array_intersect( $roles, $permitted ) ) || ! empty( array_diff( $roles, $permitted ) ) ) {
		return false;
	}
	$priv_caps = array(
		'manage_options', 'manage_woocommerce', 'manage_network',
		'list_users', 'create_users', 'edit_users', 'delete_users', 'promote_users', 'remove_users',
		'install_plugins', 'activate_plugins', 'update_plugins', 'delete_plugins', 'edit_plugins',
		'install_themes', 'switch_themes', 'edit_themes', 'edit_theme_options', 'update_core',
		'edit_others_posts', 'edit_pages', 'edit_others_pages', 'publish_posts', 'publish_pages',
		'unfiltered_html', 'upload_files', 'import', 'export',
	);
	foreach ( $priv_caps as $cap ) {
		if ( user_can( $user, $cap ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Find all users (any role, no row cap) whose normalized billing_phone matches a 10-digit mobile number.
 * Returns WP_Error on database query failure so callers fail closed.
 *
 * @param string $digits      10-digit mobile number.
 * @param int    $exclude_uid Optional user ID to exclude.
 * @return WP_User[]|WP_Error
 */
function vanaveda_find_users_by_mobile( $digits, $exclude_uid = 0 ) {
	global $wpdb;
	$digits = substr( preg_replace( '/\D/', '', (string) $digits ), -10 );
	if ( 10 !== strlen( $digits ) ) {
		return array();
	}

	$wpdb->last_error = '';
	$like             = '%' . $wpdb->esc_like( substr( $digits, -4 ) ) . '%';
	$rows             = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT DISTINCT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
			'billing_phone',
			$like
		)
	);
	if ( null === $rows || '' !== (string) $wpdb->last_error ) {
		return new WP_Error( 'db_lookup_failed', __( 'Account lookup temporarily unavailable.', 'vanaveda' ) );
	}
	if ( empty( $rows ) ) {
		return array();
	}

	$matched_ids = array();
	$exclude_uid = absint( $exclude_uid );
	foreach ( $rows as $row ) {
		$uid = (int) $row->user_id;
		if ( $exclude_uid > 0 && $uid === $exclude_uid ) {
			continue;
		}
		$clean = substr( preg_replace( '/\D/', '', (string) $row->meta_value ), -10 );
		if ( $clean === $digits ) {
			$matched_ids[ $uid ] = true;
		}
	}

	$matched = array();
	foreach ( array_keys( $matched_ids ) as $uid ) {
		$u = get_user_by( 'id', $uid );
		if ( $u instanceof WP_User && $u->exists() ) {
			$matched[] = $u;
		}
	}
	return $matched;
}

/**
 * Look up a unique permitted non-privileged WordPress customer account by Email or Mobile.
 * Returns WP_Error on DB query failure, or false if not found / ambiguous / privileged.
 *
 * @param string $channel    'email' or 'mobile'.
 * @param string $identifier Normalized email or 10-digit mobile number.
 * @return WP_User|WP_Error|false
 */
function vanaveda_find_user_by_otp_identifier( $channel, $identifier ) {
	if ( 'email' === $channel ) {
		global $wpdb;
		$wpdb->last_error = '';
		$user             = get_user_by( 'email', $identifier );
		if ( ! $user && '' !== (string) $wpdb->last_error ) {
			return new WP_Error( 'db_lookup_failed', __( 'Account lookup temporarily unavailable.', 'vanaveda' ) );
		}
		return ( $user && vanaveda_is_permitted_otp_user( $user ) ) ? $user : false;
	}

	$users = vanaveda_find_users_by_mobile( $identifier );
	if ( is_wp_error( $users ) ) {
		return $users;
	}
	if ( 1 !== count( $users ) ) {
		return false;
	}

	return vanaveda_is_permitted_otp_user( $users[0] ) ? $users[0] : false;
}

/**
 * Enforce per-IP rate limit on OTP requests using REMOTE_ADDR only.
 *
 * @param string $bucket       Rate-limit bucket ('send' or 'verify').
 * @param int    $max_requests Maximum requests allowed per window.
 * @param int    $window       Window length in seconds.
 * @return true|WP_Error
 */
function vanaveda_otp_check_ip_rate_limit( $bucket = 'send', $max_requests = 10, $window = 900 ) {
	$raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip     = filter_var( $raw_ip, FILTER_VALIDATE_IP );
	if ( false === $ip ) {
		$ip = 'unknown';
	}
	$salt   = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : ( defined( 'NONCE_SALT' ) ? NONCE_SALT : ABSPATH );
	$prefix = ( 'send' === $bucket ) ? 'vv_otp_ip_' : 'vv_otp_' . sanitize_key( $bucket ) . '_ip_';
	$key    = $prefix . substr( hash_hmac( 'sha256', 'otp_ip|' . $bucket . '|' . $ip, $salt ), 0, 24 );
	$window = max( 1, (int) $window );
	$now    = time();
	$state  = get_transient( $key );

	if ( ! is_array( $state ) || empty( $state['reset'] ) || (int) $state['reset'] <= $now ) {
		set_transient( $key, array( 'count' => 1, 'reset' => $now + $window ), $window );
		return true;
	}

	$count = (int) ( $state['count'] ?? 0 );
	if ( $count >= (int) $max_requests ) {
		$retry = max( 1, (int) $state['reset'] - $now );
		return new WP_Error( 'otp_ip_limit', __( 'Too many OTP requests. Please wait a few minutes and try again.', 'vanaveda' ), array( 'retry_after' => $retry ) );
	}

	$state['count'] = $count + 1;
	set_transient( $key, $state, max( 1, (int) $state['reset'] - $now ) );
	return true;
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
			'expires'  => time() + ( 10 * MINUTE_IN_SECONDS ),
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
		} else {
			set_transient( $limit_key, $send_count + 1, 15 * MINUTE_IN_SECONDS );
		}

		return array(
			'channel'      => 'email',
			'identifier'   => $clean_id,
			'dispatched'   => (bool) $dispatched,
			'configured'   => true,
			'resends_left' => $dispatched ? max( 0, 3 - ( $send_count + 1 ) ) : max( 0, 3 - $send_count ),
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

	global $wpdb;
	$lock_name     = 'vv_otp_ver_' . $hash_key;
	$lock_acquired = false;
	$lock_wpdb     = $wpdb ?? null;
	$lock_dbh      = ( isset( $wpdb->dbh ) ) ? $wpdb->dbh : null;

	if ( is_object( $lock_wpdb ) && method_exists( $lock_wpdb, 'get_var' ) ) {
		$prev_db_err          = (string) ( $lock_wpdb->last_error ?? '' );
		$lock_wpdb->last_error = '';
		$lock_res             = $lock_wpdb->get_var( $lock_wpdb->prepare( 'SELECT GET_LOCK(%s, 2)', $lock_name ) );
		$lock_err             = (string) ( $lock_wpdb->last_error ?? '' );
		$lock_acquired        = ( '1' === (string) $lock_res && '' === $lock_err );
		if ( '' === $lock_err ) {
			$lock_wpdb->last_error = $prev_db_err;
		}
	}
	if ( ! $lock_acquired ) {
		return new WP_Error( 'otp_busy', __( 'Verification is temporarily busy. Please try again.', 'vanaveda' ) );
	}

	try {
		$record = get_transient( $key );

		if ( ! is_array( $record ) || empty( $record['hash'] ) ) {
			return new WP_Error( 'otp_expired', __( 'OTP has expired or was not requested.', 'vanaveda' ) );
		}
		if ( ! empty( $record['expires'] ) && (int) $record['expires'] <= time() ) {
			delete_transient( $key );
			return new WP_Error( 'otp_expired', __( 'OTP has expired or was not requested.', 'vanaveda' ) );
		}

		if ( (int) $record['attempts'] >= 5 ) {
			delete_transient( $key );
			return new WP_Error( 'otp_locked', __( 'Too many incorrect attempts. Request a new OTP.', 'vanaveda' ) );
		}

		if ( ! wp_check_password( trim( (string) $code ), $record['hash'] ) ) {
			$record['attempts'] = (int) $record['attempts'] + 1;
			if ( (int) $record['attempts'] >= 5 ) {
				delete_transient( $key );
				return new WP_Error( 'otp_locked', __( 'Too many incorrect attempts. Request a new OTP.', 'vanaveda' ) );
			}
			if ( empty( $record['expires'] ) ) {
				$record['expires'] = time() + ( 5 * MINUTE_IN_SECONDS );
			}
			$ttl = max( 1, (int) $record['expires'] - time() );
			set_transient( $key, $record, $ttl );
			return new WP_Error( 'otp_mismatch', __( 'Invalid 6-digit OTP entered.', 'vanaveda' ) );
		}

		delete_transient( $key );
	} finally {
		$same_conn = isset( $wpdb ) && $wpdb === $lock_wpdb && ( null === $lock_dbh || ( isset( $wpdb->dbh ) && $wpdb->dbh === $lock_dbh ) );
		if ( $same_conn ) {
			$prev_rel_err          = (string) ( $wpdb->last_error ?? '' );
			$wpdb->last_error      = '';
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
			if ( '' === (string) ( $wpdb->last_error ?? '' ) ) {
				$wpdb->last_error = $prev_rel_err;
			}
		} else {
			error_log( '[VanaVeda OTP] Database connection changed before RELEASE_LOCK.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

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

	$ip_check = vanaveda_otp_check_ip_rate_limit();
	if ( is_wp_error( $ip_check ) ) {
		$err_data = (array) $ip_check->get_error_data();
		wp_send_json_error( array( 'message' => $ip_check->get_error_message(), 'retryAfter' => (int) ( $err_data['retry_after'] ?? 60 ) ), 429 );
	}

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
			if ( is_wp_error( $user ) ) {
				wp_send_json_error( array( 'message' => __( 'Sign-in is temporarily unavailable. Please try again.', 'vanaveda' ) ), 503 );
			}
			if ( ! $user ) {
				$clean_email  = $parsed['identifier'];
				$hash_key     = md5( $context . '|email|' . $clean_email );
				$cooldown_key = 'vv_otp_cd_' . $hash_key;
				if ( get_transient( $cooldown_key ) ) {
					wp_send_json_error( array( 'message' => __( 'Please wait 30 seconds before requesting another OTP.', 'vanaveda' ) ), 400 );
				}
				$limit_key  = 'vv_otp_sends_' . md5( 'email|' . $clean_email );
				$send_count = (int) get_transient( $limit_key );
				if ( $send_count >= 3 ) {
					wp_send_json_error( array( 'message' => __( 'Maximum OTP resend limit (2) reached. Please try again after 15 minutes.', 'vanaveda' ) ), 400 );
				}
				set_transient( $cooldown_key, 1, 30 );
				set_transient( $limit_key, $send_count + 1, 15 * MINUTE_IN_SECONDS );
				wp_send_json_success(
					array(
						'channel'       => 'email',
						'identifier'    => $clean_email,
						'message'       => sprintf( __( 'If a customer account is registered with %s, a 6-digit OTP has been sent.', 'vanaveda' ), $clean_email ),
						'customer_name' => '',
						'resends_left'  => max( 0, 3 - ( $send_count + 1 ) ),
					)
				);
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
		if ( 'login' === $context && 'email' === $result['channel'] ) {
			$clean_email = $result['identifier'];
			$hash_key    = md5( $context . '|email|' . $clean_email );
			$limit_key   = 'vv_otp_sends_' . md5( 'email|' . $clean_email );
			$send_count  = (int) get_transient( $limit_key );
			set_transient( 'vv_otp_cd_' . $hash_key, 1, 30 );
			set_transient( $limit_key, $send_count + 1, 15 * MINUTE_IN_SECONDS );
			wp_send_json_success(
				array(
					'channel'       => 'email',
					'identifier'    => $clean_email,
					'message'       => sprintf( __( 'If a customer account is registered with %s, a 6-digit OTP has been sent.', 'vanaveda' ), $clean_email ),
					'customer_name' => '',
					'resends_left'  => max( 0, 3 - ( $send_count + 1 ) ),
				)
			);
		}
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

	$success_msg = ( 'email' === $result['channel'] )
		? sprintf( __( 'If a customer account is registered with %s, a 6-digit OTP has been sent.', 'vanaveda' ), $result['identifier'] )
		: sprintf( __( 'A 6-digit OTP has been sent via SMS to +91 %s.', 'vanaveda' ), $result['identifier'] );

	wp_send_json_success(
		array(
			'channel'       => $result['channel'],
			'identifier'    => $result['identifier'],
			'message'       => $success_msg,
			'customer_name' => '',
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

	$ip_check = vanaveda_otp_check_ip_rate_limit( 'verify', 15, 5 * MINUTE_IN_SECONDS );
	if ( is_wp_error( $ip_check ) ) {
		$err_data = (array) $ip_check->get_error_data();
		wp_send_json_error( array( 'message' => $ip_check->get_error_message(), 'retryAfter' => (int) ( $err_data['retry_after'] ?? 60 ) ), 429 );
	}

	$identifier   = isset( $_POST['identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['identifier'] ) ) : '';
	$code         = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
	$context      = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'login';
	$channel_hint = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';

	if ( ! in_array( $context, array( 'login', 'register', 'checkout' ), true ) ) {
		$context = 'login';
	}

	$verified = vanaveda_verify_otp( $identifier, $code, $context, $channel_hint );
	if ( is_wp_error( $verified ) ) {
		$status = ( 'otp_busy' === $verified->get_error_code() ) ? 503 : 400;
		wp_send_json_error( array( 'message' => $verified->get_error_message() ), $status );
	}

	$channel  = $verified['channel'];
	$clean_id = $verified['identifier'];

	if ( 'login' === $context && is_user_logged_in() ) {
		wp_send_json_success(
			array(
				'verified'   => true,
				'channel'    => $channel,
				'identifier' => $clean_id,
				'message'    => __( 'OTP verified. Already signed in — redirecting...', 'vanaveda' ),
				'redirect'   => function_exists( 'vanaveda_account_url' ) ? vanaveda_account_url() : home_url( '/' ),
			)
		);
	}

	if ( 'login' === $context && ! is_user_logged_in() ) {
		$user = vanaveda_find_user_by_otp_identifier( $channel, $clean_id );
		if ( is_wp_error( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'Sign-in is temporarily unavailable. Please try again.', 'vanaveda' ) ), 503 );
		}
		if ( ! $user && 'mobile' === $channel ) {
			global $wpdb;
			$lock_name        = 'vv_otp_reg_' . md5( $clean_id );
			$wpdb->last_error = '';
			$lock_res         = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 2)', $lock_name ) );
			$lock_acquired    = ( '1' === (string) $lock_res && '' === (string) $wpdb->last_error );
			if ( ! $lock_acquired ) {
				wp_send_json_error( array( 'message' => __( 'Sign-in is temporarily busy. Please try again.', 'vanaveda' ) ), 503 );
			}
			$db_failed = false;
			try {
				$user = vanaveda_find_user_by_otp_identifier( $channel, $clean_id );
				if ( is_wp_error( $user ) ) {
					$db_failed = true;
				} elseif ( ! $user ) {
					$any_existing = vanaveda_find_users_by_mobile( $clean_id );
					if ( is_wp_error( $any_existing ) ) {
						$db_failed = true;
					} elseif ( empty( $any_existing ) ) {
						$synth_email = 'mobile_' . $clean_id . '@phone.namoayurveda.local';
						$new_uid     = 0;
						if ( function_exists( 'wc_create_new_customer' ) ) {
							$created = wc_create_new_customer( $synth_email, 'vv_' . $clean_id, wp_generate_password( 18, true, true ) );
							if ( ! is_wp_error( $created ) ) {
								$new_uid = (int) $created;
							}
						}
						if ( $new_uid <= 0 ) {
							$uname   = username_exists( 'vv_' . $clean_id ) ? ( 'vv_' . $clean_id . '_' . wp_rand( 100, 999 ) ) : ( 'vv_' . $clean_id );
							$created = wp_insert_user(
								array(
									'user_login'   => $uname,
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
							wp_update_user( array( 'ID' => $new_uid, 'display_name' => '+91 ' . $clean_id ) );
							update_user_meta( $new_uid, 'billing_phone', $clean_id );
							$user = get_user_by( 'id', $new_uid );
						}
					}
				}
			} finally {
				$wpdb->last_error = '';
				$rel              = $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
				if ( '1' !== (string) $rel || '' !== (string) $wpdb->last_error ) {
					error_log( '[VanaVeda OTP] Failed to release registration lock.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
			}
			if ( $db_failed ) {
				wp_send_json_error( array( 'message' => __( 'Sign-in is temporarily unavailable. Please try again.', 'vanaveda' ) ), 503 );
			}
		}
		if ( $user && ! is_wp_error( $user ) && vanaveda_is_permitted_otp_user( $user ) ) {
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
		wp_send_json_error( array( 'message' => __( 'Could not sign in with this identifier. Please try again.', 'vanaveda' ) ), 403 );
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

/**
 * Preserve synthetic phone-account email when mobile-only users update their profile without entering an email.
 */
add_action( 'template_redirect', 'vanaveda_preserve_synthetic_email_on_profile_save', 5 );
function vanaveda_preserve_synthetic_email_on_profile_save() {
	if ( empty( $_POST['save_account_details'] ) || ! is_user_logged_in() ) {
		return;
	}
	if ( isset( $_POST['account_email'] ) && '' === trim( (string) wp_unslash( $_POST['account_email'] ) ) ) {
		$u = wp_get_current_user();
		if ( $u && false !== strpos( (string) $u->user_email, '@phone.namoayurveda.local' ) ) {
			$_POST['account_email'] = $u->user_email;
		}
	}
}
