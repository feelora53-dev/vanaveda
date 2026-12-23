<?php
/**
 * Indian PIN code delivery serviceability AJAX endpoint.
 *
 * Configurable via `vanaveda_check_pincode_serviceability` filter for courier APIs
 * such as Shiprocket or Delhivery.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_vanaveda_check_pincode', 'vanaveda_ajax_check_pincode' );
add_action( 'wp_ajax_nopriv_vanaveda_check_pincode', 'vanaveda_ajax_check_pincode' );
function vanaveda_ajax_check_pincode() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );

	$pincode = isset( $_POST['pincode'] ) ? preg_replace( '/[^0-9]/', '', wp_unslash( $_POST['pincode'] ) ) : '';
	if ( ! preg_match( '/^[1-9][0-9]{5}$/', $pincode ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Please enter a valid 6-digit Indian PIN code.', 'vanaveda' ) ),
			400
		);
	}

	$default_response = array(
		'serviceable' => true,
		'cod'         => true,
		'eta'         => __( '3–5 business days', 'vanaveda' ),
		'message'     => sprintf(
			/* translators: %s: 6-digit PIN code */
			__( 'Estimated delivery in 3–5 business days to %s · Cash on Delivery available (configure courier API for live PIN-level SLAs)', 'vanaveda' ),
			$pincode
		),
	);

	$result = apply_filters( 'vanaveda_check_pincode_serviceability', $default_response, $pincode );
	wp_send_json_success( $result );
}
