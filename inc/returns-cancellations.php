<?php
/**
 * Cancellation & Return Request Engine + My Account Endpoint.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'vanaveda_register_return_cpt_and_endpoint' );
function vanaveda_register_return_cpt_and_endpoint() {
	register_post_type(
		'vv_return_request',
		array(
			'labels'       => array(
				'name'          => __( 'Return & Cancel Requests', 'vanaveda' ),
				'singular_name' => __( 'Return Request', 'vanaveda' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'woocommerce',
			'supports'     => array( 'title', 'editor', 'author' ),
		)
	);

	add_rewrite_endpoint( 'return-request', EP_ROOT | EP_PAGES );
}

add_filter( 'woocommerce_get_query_vars', 'vanaveda_add_return_query_var' );
function vanaveda_add_return_query_var( $vars ) {
	$vars['return-request'] = 'return-request';
	return $vars;
}

add_action( 'woocommerce_account_return-request_endpoint', 'vanaveda_render_return_request_endpoint' );
function vanaveda_render_return_request_endpoint( $order_id ) {
	if ( ! function_exists( 'wc_get_template' ) ) {
		return;
	}
	$order_id = absint( $order_id );
	wc_get_template(
		'myaccount/return-request.php',
		array( 'order_id' => $order_id )
	);
}

/**
 * Handle Return / Cancellation submission with strict nonce, ownership, and file validation.
 */
add_action( 'template_redirect', 'vanaveda_handle_return_request_submission' );
function vanaveda_handle_return_request_submission() {
	if ( ! isset( $_POST['vv_return_submit'] ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	if ( ! isset( $_POST['vv_return_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vv_return_nonce'] ) ), 'vanaveda_submit_return' ) ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Security verification failed. Please try again.', 'vanaveda' ), 'error' );
		}
		return;
	}

	$order_id     = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$order        = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
	$current_user = get_current_user_id();

	if ( ! $order || (int) $order->get_customer_id() !== $current_user ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'You are not authorized to submit a request for this order.', 'vanaveda' ), 'error' );
		}
		return;
	}

	$request_type = isset( $_POST['request_type'] ) ? sanitize_key( wp_unslash( $_POST['request_type'] ) ) : 'return';
	$reason       = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
	$explanation  = isset( $_POST['explanation'] ) ? sanitize_textarea_field( wp_unslash( $_POST['explanation'] ) ) : '';
	$items        = isset( $_POST['items'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['items'] ) ) : array();

	if ( empty( $items ) || empty( $reason ) ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Please select at least one item and a reason.', 'vanaveda' ), 'error' );
		}
		return;
	}

	// Validate optional photo upload strictly (JPEG/PNG/WEBP, max 5MB).
	$attachment_ids = array();
	if ( ! empty( $_FILES['damage_photos']['name'][0] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$files = $_FILES['damage_photos'];
		$count = min( 3, count( (array) $files['name'] ) );
		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);

		for ( $i = 0; $i < $count; $i++ ) {
			if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] ) {
				continue;
			}
			if ( (int) $files['size'][ $i ] > 5 * 1024 * 1024 ) {
				continue;
			}
			$single = array(
				'name'     => sanitize_file_name( $files['name'][ $i ] ),
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);
			$upload = wp_handle_upload(
				$single,
				array(
					'test_form' => false,
					'mimes'     => $allowed_mimes,
				)
			);
			if ( empty( $upload['error'] ) && ! empty( $upload['file'] ) ) {
				$att_id = wp_insert_attachment(
					array(
						'post_mime_type' => $upload['type'],
						'post_title'     => sanitize_file_name( basename( $upload['file'] ) ),
						'post_status'    => 'inherit',
					),
					$upload['file']
				);
				if ( ! is_wp_error( $att_id ) ) {
					$attachment_ids[] = $att_id;
				}
			}
		}
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'vv_return_request',
			'post_status'  => 'publish',
			'post_author'  => $current_user,
			'post_title'   => sprintf( 'Order #%s — %s', $order->get_order_number(), ucfirst( $request_type ) ),
			'post_content' => $explanation,
		)
	);

	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_vv_order_id', $order_id );
		update_post_meta( $post_id, '_vv_request_type', $request_type );
		update_post_meta( $post_id, '_vv_reason', $reason );
		update_post_meta( $post_id, '_vv_items', $items );
		update_post_meta( $post_id, '_vv_attachments', $attachment_ids );
		update_post_meta( $post_id, '_vv_status', 'Under Review' );
		$order->add_order_note( sprintf( __( 'Customer submitted %s request (%s).', 'vanaveda' ), $request_type, $reason ) );
		wp_safe_redirect( add_query_arg( 'submitted', $post_id, vanaveda_account_url( 'return-request/' . $order_id ) ) );
		exit;
	}
}
