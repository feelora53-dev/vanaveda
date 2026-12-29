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
	wp_send_json_error( array( 'message' => __( 'Password login is disabled. Please use Mobile OTP.', 'vanaveda' ) ), 403 );
}

/**
 * AJAX: create a customer account and sign in immediately.
 */
add_action( 'wp_ajax_nopriv_vanaveda_modal_register', 'vanaveda_ajax_modal_register' );
add_action( 'wp_ajax_vanaveda_modal_register', 'vanaveda_ajax_modal_register' );
function vanaveda_ajax_modal_register() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	wp_send_json_error( array( 'message' => __( 'Password registration is disabled. Please use Mobile OTP.', 'vanaveda' ) ), 403 );
}

/**
 * Rate-limit WordPress and WooCommerce password-reset requests per IP.
 *
 * @param WP_Error $errors Error object passed by lostpassword_post.
 */
add_action( 'lostpassword_post', 'vanaveda_rate_limit_lostpassword', 10, 1 );
function vanaveda_rate_limit_lostpassword( $errors ) {
	if ( ! ( $errors instanceof WP_Error ) ) {
		return;
	}
	if ( ! function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		$errors->add( 'rate_limit_unavailable', __( 'Password recovery is temporarily unavailable. Please try again shortly.', 'vanaveda' ) );
		return;
	}
	if ( vanaveda_enforce_rate_limit( 'lostpassword', 5, 15 * MINUTE_IN_SECONDS, true ) > 0 ) {
		$errors->add( 'too_many_requests', __( 'Too many password reset requests. Please wait a few minutes and try again.', 'vanaveda' ) );
	}
}
