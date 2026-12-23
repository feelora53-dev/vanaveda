<?php
/**
 * Auth Modal helpers: AJAX login/register and redirect of full auth pages
 * to the popup on the storefront.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Logged-out visitors who open /my-account/ or /register/ get the storefront
 * with the login/register popup open instead of a full separate page.
 */
add_action( 'template_redirect', 'vanaveda_redirect_logged_out_auth_pages' );
function vanaveda_redirect_logged_out_auth_pages() {
	if ( is_user_logged_in() || is_admin() ) {
		return;
	}

	$mode = '';
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		// Keep the real lost-password page working.
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) {
			return;
		}
		$mode = 'login';
	} elseif ( is_page_template( 'page-templates/template-register.php' ) ) {
		$mode = 'register';
	}

	if ( '' === $mode ) {
		return;
	}

	$target = add_query_arg( 'auth', $mode, home_url( '/' ) );
	if ( isset( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$redirect_to = esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $redirect_to ) {
			$target = add_query_arg( 'redirect_to', rawurlencode( $redirect_to ), $target );
		}
	}
	wp_safe_redirect( $target );
	exit;
}

/**
 * AJAX: password login (accepts email, username or billing mobile).
 */
add_action( 'wp_ajax_nopriv_vanaveda_modal_login', 'vanaveda_ajax_modal_login' );
add_action( 'wp_ajax_vanaveda_modal_login', 'vanaveda_ajax_modal_login' );
function vanaveda_ajax_modal_login() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	$identifier = trim( (string) wp_unslash( $_POST['username'] ?? '' ) );
	$password   = (string) ( $_POST['password'] ?? '' );
	$remember   = ! empty( $_POST['rememberme'] );

	if ( '' === $identifier || '' === $password ) {
		wp_send_json_error( array( 'message' => __( 'Please enter your login details and password.', 'vanaveda' ) ), 400 );
	}

	// Allow 10-digit mobile number as the login identifier.
	$login_name = $identifier;
	if ( preg_match( '/^[0-9]{10}$/', $identifier ) ) {
		$found = get_users(
			array(
				'meta_key'   => 'billing_phone',
				'meta_value' => $identifier,
				'number'     => 1,
			)
		);
		if ( ! empty( $found ) ) {
			$login_name = $found[0]->user_login;
		}
	}

	$user = wp_signon(
		array(
			'user_login'    => $login_name,
			'user_password' => $password,
			'remember'      => $remember,
		),
		is_ssl()
	);

	if ( is_wp_error( $user ) ) {
		wp_send_json_error( array( 'message' => __( 'Incorrect email/mobile or password. Please try again.', 'vanaveda' ) ), 401 );
	}

	wp_set_current_user( $user->ID );

	$redirect = vanaveda_account_url();
	if ( ! empty( $_POST['redirect_to'] ) ) {
		$candidate = esc_url_raw( wp_unslash( $_POST['redirect_to'] ) );
		if ( $candidate && wp_validate_redirect( $candidate, false ) ) {
			$redirect = $candidate;
		}
	}

	wp_send_json_success(
		array(
			'message'  => __( 'Signed in successfully.', 'vanaveda' ),
			'redirect' => $redirect,
		)
	);
}

/**
 * AJAX: create a customer account and sign in immediately.
 */
add_action( 'wp_ajax_nopriv_vanaveda_modal_register', 'vanaveda_ajax_modal_register' );
add_action( 'wp_ajax_vanaveda_modal_register', 'vanaveda_ajax_modal_register' );
function vanaveda_ajax_modal_register() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	$full_name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
	$mobile    = preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['mobile'] ?? '' ) );
	$email     = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$password  = (string) ( $_POST['password'] ?? '' );
	$confirm   = (string) ( $_POST['confirm_password'] ?? '' );
	$terms     = ! empty( $_POST['terms'] );

	if ( strlen( $mobile ) === 12 && 0 === strpos( $mobile, '91' ) ) {
		$mobile = substr( $mobile, -10 );
	}

	if ( strlen( $full_name ) < 2 ) {
		wp_send_json_error( array( 'message' => __( 'Please enter your full name.', 'vanaveda' ) ), 400 );
	}
	if ( ! preg_match( '/^[6-9][0-9]{9}$/', $mobile ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid 10-digit mobile number.', 'vanaveda' ) ), 400 );
	}
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'vanaveda' ) ), 400 );
	}
	if ( strlen( $password ) < 6 ) {
		wp_send_json_error( array( 'message' => __( 'Password must be at least 6 characters.', 'vanaveda' ) ), 400 );
	}
	if ( $password !== $confirm ) {
		wp_send_json_error( array( 'message' => __( 'Passwords do not match.', 'vanaveda' ) ), 400 );
	}
	if ( ! $terms ) {
		wp_send_json_error( array( 'message' => __( 'Please accept the Terms & Conditions and Privacy Policy.', 'vanaveda' ) ), 400 );
	}

	$email_ok_key  = 'vv_otp_verified_' . md5( 'register|email|' . strtolower( $email ) );
	$mobile_ok_key = 'vv_otp_verified_' . md5( 'register|mobile|' . $mobile );
	$email_ok      = (bool) get_transient( $email_ok_key );
	$mobile_ok     = (bool) get_transient( $mobile_ok_key );

	if ( apply_filters( 'vanaveda_require_register_otp', false ) && ! $email_ok && ! $mobile_ok ) {
		wp_send_json_error( array( 'message' => __( 'Please verify your Mobile or Email OTP before creating your account.', 'vanaveda' ) ), 400 );
	}

	if ( function_exists( 'wc_create_new_customer' ) ) {
		$user_id = wc_create_new_customer( $email, '', $password );
	} elseif ( ! email_exists( $email ) && ! username_exists( $email ) ) {
		$user_id = wp_create_user( $email, $password, $email );
	} else {
		$user_id = new WP_Error( 'registration-error-email-exists', __( 'An account is already registered with your email address. Please log in.', 'vanaveda' ) );
	}

	if ( is_wp_error( $user_id ) ) {
		wp_send_json_error( array( 'message' => wp_strip_all_tags( $user_id->get_error_message() ) ), 400 );
	}

	$parts = explode( ' ', $full_name, 2 );
	$first = $parts[0];
	$last  = $parts[1] ?? '';

	wp_update_user(
		array(
			'ID'           => $user_id,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => $full_name,
		)
	);
	update_user_meta( $user_id, 'billing_first_name', $first );
	update_user_meta( $user_id, 'billing_last_name', $last );
	update_user_meta( $user_id, 'billing_phone', $mobile );

	if ( $email_ok ) {
		update_user_meta( $user_id, '_vv_email_verified', 1 );
		delete_transient( $email_ok_key );
	}
	if ( $mobile_ok ) {
		update_user_meta( $user_id, '_vv_mobile_verified', 1 );
		delete_transient( $mobile_ok_key );
	}

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );
	if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
		wc_set_customer_auth_cookie( $user_id );
	}

	wp_send_json_success(
		array(
			'message'  => __( 'Account created successfully.', 'vanaveda' ),
			'redirect' => vanaveda_account_url(),
		)
	);
}
