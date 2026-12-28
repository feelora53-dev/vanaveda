<?php
/**
 * Product Q&A and Customer Review Rating Histogram + Photo Helpers.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Compute star distribution for a WooCommerce product.
 */
function vanaveda_get_rating_breakdown( $product_id ) {
	$counts = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
	$total  = 0;
	$verified_total = 0;

	$comments = get_comments(
		array(
			'post_id' => $product_id,
			'status'  => 'approve',
			'type'    => 'review',
		)
	);

	foreach ( $comments as $comment ) {
		$rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
		if ( $rating >= 1 && $rating <= 5 ) {
			$counts[ $rating ]++;
			$total++;
		}
		if ( get_comment_meta( $comment->comment_ID, 'verified', true ) ) {
			$verified_total++;
		}
	}

	$percentages = array();
	foreach ( $counts as $star => $cnt ) {
		$percentages[ $star ] = $total > 0 ? (int) round( ( $cnt / $total ) * 100 ) : 0;
	}

	return array(
		'counts'         => $counts,
		'percentages'    => $percentages,
		'total'          => $total,
		'verified_total' => $verified_total,
	);
}

/**
 * Fetch answered Q&A pairs for a product (stored as comment_type = vv_question).
 */
function vanaveda_get_product_questions( $product_id, $limit = 10 ) {
	return get_comments(
		array(
			'post_id' => $product_id,
			'status'  => 'approve',
			'type'    => 'vv_question',
			'number'  => $limit,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		)
	);
}

/**
 * Handle customer Q&A submission safely via AJAX.
 */
add_action( 'wp_ajax_vanaveda_submit_question', 'vanaveda_ajax_submit_question' );
add_action( 'wp_ajax_nopriv_vanaveda_submit_question', 'vanaveda_ajax_submit_question' );
function vanaveda_ajax_submit_question() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	if ( function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		vanaveda_enforce_rate_limit( 'submit_question', 5, 10 * MINUTE_IN_SECONDS );
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$question   = isset( $_POST['question'] ) ? sanitize_textarea_field( wp_unslash( $_POST['question'] ) ) : '';
	if ( ! $product_id || 'product' !== get_post_type( $product_id ) || strlen( $question ) < 8 ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid question (minimum 8 characters).', 'vanaveda' ) ), 400 );
	}

	$user = wp_get_current_user();
	$comment_id = wp_insert_comment(
		array(
			'comment_post_ID'      => $product_id,
			'comment_author'       => $user->exists() ? $user->display_name : __( 'Customer', 'vanaveda' ),
			'comment_author_email' => $user->exists() ? $user->user_email : '',
			'comment_content'      => $question,
			'comment_type'         => 'vv_question',
			'user_id'              => $user->exists() ? $user->ID : 0,
			'comment_approved'     => 0,
		)
	);

	if ( ! $comment_id ) {
		wp_send_json_error( array( 'message' => __( 'Could not submit question.', 'vanaveda' ) ), 500 );
	}

	wp_send_json_success( array( 'message' => __( 'Your question has been submitted for review.', 'vanaveda' ) ) );
}
