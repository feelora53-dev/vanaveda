<?php
/**
 * Template Name: Customer Registration
 *
 * Legacy password registration has been disabled in favour of Mobile OTP.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$target = is_user_logged_in()
	? ( function_exists( 'vanaveda_account_url' ) ? vanaveda_account_url() : home_url( '/my-account/' ) )
	: add_query_arg( 'auth', 'register', home_url( '/' ) );

wp_safe_redirect( $target );
exit;
