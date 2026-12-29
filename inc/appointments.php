<?php
/**
 * Vaidya / Ayurvedic Doctor Consultation Booking CPT & AJAX Handler.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'vanaveda_register_appointment_cpt' );
function vanaveda_register_appointment_cpt() {
	register_post_type(
		'vv_appointment',
		array(
			'labels'          => array(
				'name'               => __( 'Vaidya Appointments', 'vanaveda' ),
				'singular_name'      => __( 'Appointment', 'vanaveda' ),
				'menu_name'          => __( 'Vaidya Bookings', 'vanaveda' ),
				'all_items'          => __( 'All Appointments', 'vanaveda' ),
				'view_item'          => __( 'View Appointment', 'vanaveda' ),
				'search_items'       => __( 'Search Appointments', 'vanaveda' ),
				'not_found'          => __( 'No consultation bookings yet.', 'vanaveda' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_position'   => 26,
			'menu_icon'       => 'dashicons-calendar-alt',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
		)
	);

	register_post_type(
		'vv_specialist',
		array(
			'labels'          => array(
				'name'               => __( 'Vaidya Specialists', 'vanaveda' ),
				'singular_name'      => __( 'Specialist', 'vanaveda' ),
				'menu_name'          => __( 'Vaidya Profiles', 'vanaveda' ),
				'all_items'          => __( 'All Specialists', 'vanaveda' ),
				'add_new'            => __( 'Add Specialist', 'vanaveda' ),
				'add_new_item'       => __( 'Add New Specialist Profile', 'vanaveda' ),
				'edit_item'          => __( 'Edit Specialist Profile', 'vanaveda' ),
				'new_item'           => __( 'New Specialist', 'vanaveda' ),
				'view_item'          => __( 'View Specialist', 'vanaveda' ),
				'search_items'       => __( 'Search Specialists', 'vanaveda' ),
				'not_found'          => __( 'No specialist profiles added yet.', 'vanaveda' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_position'   => 27,
			'menu_icon'       => 'dashicons-businessperson',
			'supports'        => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			'capability_type' => 'post',
		)
	);
}

add_action( 'add_meta_boxes', 'vanaveda_specialist_register_metabox' );
function vanaveda_specialist_register_metabox() {
	add_meta_box(
		'vv_specialist_details',
		__( 'Specialist Profile Details', 'vanaveda' ),
		'vanaveda_specialist_metabox_render',
		'vv_specialist',
		'normal',
		'high'
	);
}

function vanaveda_specialist_meta_fields() {
	return array(
		'_vv_spec_role'      => array(
			'label'       => __( 'Qualification / Designation', 'vanaveda' ),
			'placeholder' => __( 'e.g. BAMS, MD (Ayurveda) · Senior Vaidya', 'vanaveda' ),
		),
		'_vv_spec_specialty' => array(
			'label'       => __( 'Specialties / Focus Areas (comma-separated)', 'vanaveda' ),
			'placeholder' => __( 'e.g. Digestive Wellness, Joint Care, Women’s Wellness', 'vanaveda' ),
		),
		'_vv_spec_exp'       => array(
			'label'       => __( 'Experience', 'vanaveda' ),
			'placeholder' => __( 'e.g. 12+ Years Experience', 'vanaveda' ),
		),
		'_vv_spec_langs'     => array(
			'label'       => __( 'Languages', 'vanaveda' ),
			'placeholder' => __( 'e.g. Hindi, English', 'vanaveda' ),
		),
		'_vv_spec_fee'       => array(
			'label'       => __( 'Consultation Fee (optional)', 'vanaveda' ),
			'placeholder' => __( 'e.g. Free or ₹299', 'vanaveda' ),
		),
		'_vv_spec_duration'  => array(
			'label'       => __( 'Session Duration / Mode (optional)', 'vanaveda' ),
			'placeholder' => __( 'e.g. 15 Min · Video / Call', 'vanaveda' ),
		),
		'_vv_spec_modes'     => array(
			'label'       => __( 'Available Modes (comma-separated, optional)', 'vanaveda' ),
			'placeholder' => __( 'e.g. Video Call, Phone Call, WhatsApp Chat, In-Clinic', 'vanaveda' ),
		),
	);
}

function vanaveda_specialist_metabox_render( $post ) {
	wp_nonce_field( 'vanaveda_save_specialist_meta', 'vanaveda_specialist_meta_nonce' );
	echo '<p class="description" style="margin-bottom:12px;">' . esc_html__( 'Set the specialist’s name as the Title, bio in the main editor, and profile photo as the Featured Image.', 'vanaveda' ) . '</p>';
	echo '<table class="form-table"><tbody>';
	foreach ( vanaveda_specialist_meta_fields() as $key => $cfg ) {
		$val = (string) get_post_meta( $post->ID, $key, true );
		echo '<tr>';
		echo '<th><label for="' . esc_attr( $key ) . '">' . esc_html( $cfg['label'] ) . '</label></th>';
		echo '<td><input type="text" class="large-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" placeholder="' . esc_attr( $cfg['placeholder'] ) . '"></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
}

add_action( 'save_post_vv_specialist', 'vanaveda_specialist_save_meta' );
function vanaveda_specialist_save_meta( $post_id ) {
	if ( ! isset( $_POST['vanaveda_specialist_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanaveda_specialist_meta_nonce'] ) ), 'vanaveda_save_specialist_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( vanaveda_specialist_meta_fields() as $key => $cfg ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}

add_filter( 'manage_vv_specialist_posts_columns', 'vanaveda_specialist_columns' );
function vanaveda_specialist_columns( $columns ) {
	return array(
		'cb'        => $columns['cb'],
		'title'     => __( 'Specialist Name', 'vanaveda' ),
		'role'      => __( 'Qualification', 'vanaveda' ),
		'specialty' => __( 'Specialties', 'vanaveda' ),
		'exp'       => __( 'Experience', 'vanaveda' ),
		'fee'       => __( 'Fee', 'vanaveda' ),
	);
}

add_action( 'manage_vv_specialist_posts_custom_column', 'vanaveda_specialist_column_content', 10, 2 );
function vanaveda_specialist_column_content( $column, $post_id ) {
	$map = array(
		'role'      => '_vv_spec_role',
		'specialty' => '_vv_spec_specialty',
		'exp'       => '_vv_spec_exp',
		'fee'       => '_vv_spec_fee',
	);
	if ( isset( $map[ $column ] ) ) {
		echo esc_html( get_post_meta( $post_id, $map[ $column ], true ) ?: '—' );
	}
}

add_filter( 'manage_vv_appointment_posts_columns', 'vanaveda_appointment_columns' );
function vanaveda_appointment_columns( $columns ) {
	return array(
		'cb'         => $columns['cb'],
		'title'      => __( 'Reference & Patient', 'vanaveda' ),
		'specialist' => __( 'Specialist', 'vanaveda' ),
		'specialty'  => __( 'Concern', 'vanaveda' ),
		'slot'       => __( 'Date & Slot', 'vanaveda' ),
		'contact'    => __( 'Mode & Contact', 'vanaveda' ),
		'status'     => __( 'Status', 'vanaveda' ),
		'date'       => $columns['date'],
	);
}

add_action( 'manage_vv_appointment_posts_custom_column', 'vanaveda_appointment_column_content', 10, 2 );
function vanaveda_appointment_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'specialist':
			echo esc_html( get_post_meta( $post_id, '_vv_appt_specialist', true ) ?: '—' );
			break;
		case 'specialty':
			echo esc_html( get_post_meta( $post_id, '_vv_appt_specialty', true ) ?: '—' );
			break;
		case 'slot':
			$d = get_post_meta( $post_id, '_vv_appt_date', true );
			$t = get_post_meta( $post_id, '_vv_appt_time', true );
			echo esc_html( trim( $d . ' · ' . $t ) );
			break;
		case 'contact':
			$mode  = get_post_meta( $post_id, '_vv_appt_mode', true );
			$phone = get_post_meta( $post_id, '_vv_appt_phone', true );
			$email = get_post_meta( $post_id, '_vv_appt_email', true );
			echo esc_html( $mode . ' | ' . $phone . ( $email ? ' (' . $email . ')' : '' ) );
			break;
		case 'status':
			$status = get_post_meta( $post_id, '_vv_appt_status', true ) ?: 'pending';
			echo '<span style="font-weight:600;text-transform:uppercase;">' . esc_html( $status ) . '</span>';
			break;
	}
}

/**
 * Invalidate cached specialists transient and per-request static cache.
 */
function vanaveda_clear_specialists_cache() {
	delete_transient( 'vv_specialists_v1' );
	if ( function_exists( 'vanaveda_request_cache_gen' ) ) {
		vanaveda_request_cache_gen( 'specialists', true );
	}
}

/**
 * Invalidate specialists cache on non-autosave, non-revision vv_specialist saves.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_specialists_on_save( $post_id ) {
	if ( ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) || ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) ) {
		return;
	}
	vanaveda_clear_specialists_cache();
}

/**
 * Invalidate specialists cache when a vv_specialist post is deleted, trashed, or restored.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_specialists_on_post_event( $post_id ) {
	if ( 'vv_specialist' === get_post_type( $post_id ) ) {
		vanaveda_clear_specialists_cache();
	}
}

/**
 * Invalidate specialists cache when relevant vv_specialist metadata changes.
 *
 * @param int|array $meta_id  Meta ID or array of meta IDs.
 * @param int       $post_id  Post ID.
 * @param string    $meta_key Meta key.
 */
function vanaveda_maybe_clear_specialists_on_meta( $meta_id, $post_id, $meta_key ) {
	$key = (string) $meta_key;
	if ( '_thumbnail_id' !== $key && 0 !== strpos( $key, '_vv_spec_' ) ) {
		return;
	}
	if ( 'vv_specialist' === get_post_type( $post_id ) ) {
		vanaveda_clear_specialists_cache();
	}
}

add_action( 'save_post_vv_specialist', 'vanaveda_maybe_clear_specialists_on_save' );
add_action( 'before_delete_post', 'vanaveda_maybe_clear_specialists_on_post_event' );
add_action( 'trashed_post', 'vanaveda_maybe_clear_specialists_on_post_event' );
add_action( 'untrashed_post', 'vanaveda_maybe_clear_specialists_on_post_event' );
add_action( 'added_post_meta', 'vanaveda_maybe_clear_specialists_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'vanaveda_maybe_clear_specialists_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'vanaveda_maybe_clear_specialists_on_meta', 10, 3 );

/**
 * Fetch published Vaidya / Specialist profiles dynamically from WordPress (`vv_specialist` CPT).
 */
function vanaveda_get_specialists() {
	static $cache    = null;
	static $last_gen = -1;
	$gen             = function_exists( 'vanaveda_request_cache_gen' ) ? vanaveda_request_cache_gen( 'specialists' ) : 0;
	if ( $gen !== $last_gen ) {
		$cache    = null;
		$last_gen = $gen;
	}

	if ( null !== $cache ) {
		return $cache;
	}

	$cached = get_transient( 'vv_specialists_v1' );
	if ( is_array( $cached ) ) {
		$valid = true;
		foreach ( $cached as $sp ) {
			if (
				! is_array( $sp )
				|| ! isset( $sp['id'], $sp['name'], $sp['role'], $sp['specialty'], $sp['exp'], $sp['langs'], $sp['fee'], $sp['duration'], $sp['modes'], $sp['bio'], $sp['photo'] )
				|| ! is_numeric( $sp['id'] )
			) {
				$valid = false;
				break;
			}
		}
		if ( $valid ) {
			$cache = $cached;
			return $cache;
		}
		delete_transient( 'vv_specialists_v1' );
	} elseif ( false !== $cached ) {
		delete_transient( 'vv_specialists_v1' );
	}

	$posts = get_posts(
		array(
			'post_type'      => 'vv_specialist',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
		)
	);
	if ( ! is_array( $posts ) ) {
		return array();
	}

	$list = array();
	foreach ( $posts as $p ) {
		$role_meta = trim( (string) get_post_meta( $p->ID, '_vv_spec_role', true ) );
		$photo     = get_the_post_thumbnail_url( $p->ID, 'medium' );
		if ( ! $photo ) {
			$photo = get_the_post_thumbnail_url( $p->ID, 'thumbnail' );
		}
		if ( ! $photo ) {
			$is_female = (bool) preg_match( '/\b(meera|ananya|priya|sunita|neha|women|female|dr\.?\s*(?:ms|mrs))\b/i', $p->post_title . ' ' . $role_meta );
			$rel_img   = $is_female ? '/assets/images/vaidya-female.webp' : '/assets/images/vaidya-male.webp';
			if ( file_exists( get_template_directory() . $rel_img ) ) {
				$photo = add_query_arg( 'v', (string) filemtime( get_template_directory() . $rel_img ), get_template_directory_uri() . $rel_img );
			}
		}
		$raw_bio = $p->post_excerpt ? $p->post_excerpt : wp_strip_all_tags( $p->post_content );
		$list[]  = array(
			'id'        => (int) $p->ID,
			'name'      => $p->post_title,
			'role'      => $role_meta,
			'specialty' => trim( (string) get_post_meta( $p->ID, '_vv_spec_specialty', true ) ),
			'exp'       => trim( (string) get_post_meta( $p->ID, '_vv_spec_exp', true ) ),
			'langs'     => trim( (string) get_post_meta( $p->ID, '_vv_spec_langs', true ) ),
			'fee'       => trim( (string) get_post_meta( $p->ID, '_vv_spec_fee', true ) ),
			'duration'  => trim( (string) get_post_meta( $p->ID, '_vv_spec_duration', true ) ),
			'modes'     => trim( (string) get_post_meta( $p->ID, '_vv_spec_modes', true ) ),
			'bio'       => trim( (string) $raw_bio ),
			'photo'     => $photo ? (string) $photo : '',
		);
	}
	$cache = $list;
	set_transient( 'vv_specialists_v1', $list, HOUR_IN_SECONDS );
	return $list;
}

/**
 * Derive consultation concerns dynamically from published Specialist profiles and WooCommerce categories.
 */
function vanaveda_get_consultation_specialties() {
	$seen = array();
	$out  = array();

	foreach ( vanaveda_get_specialists() as $sp ) {
		if ( '' === $sp['specialty'] ) {
			continue;
		}
		foreach ( array_map( 'trim', explode( ',', $sp['specialty'] ) ) as $item ) {
			$key = strtolower( $item );
			if ( '' !== $item && ! isset( $seen[ $key ] ) ) {
				$seen[ $key ] = true;
				$out[]        = array(
					'slug'  => sanitize_title( $item ),
					'title' => $item,
				);
			}
		}
	}

	if ( taxonomy_exists( 'product_cat' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'exclude'    => array_filter( array( (int) get_option( 'default_product_cat' ) ) ),
			)
		);
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( in_array( $term->slug, array( 'uncategorized', 'combos' ), true ) ) {
					continue;
				}
				$key = strtolower( $term->name );
				if ( ! isset( $seen[ $key ] ) ) {
					$seen[ $key ] = true;
					$out[]        = array(
						'slug'  => $term->slug,
						'title' => $term->name,
					);
				}
			}
		}
	}

	return $out;
}

/**
 * Handle consultation booking AJAX request securely.
 */
add_action( 'wp_ajax_vanaveda_book_appointment', 'vanaveda_ajax_book_appointment' );
add_action( 'wp_ajax_nopriv_vanaveda_book_appointment', 'vanaveda_ajax_book_appointment' );
function vanaveda_ajax_book_appointment() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	if ( function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		vanaveda_enforce_rate_limit( 'book_appointment', 5, 15 * MINUTE_IN_SECONDS );
	}

	$specialist = isset( $_POST['specialist'] ) ? sanitize_text_field( wp_unslash( $_POST['specialist'] ) ) : '';
	$specialty  = isset( $_POST['specialty'] ) ? sanitize_text_field( wp_unslash( $_POST['specialty'] ) ) : '';
	$mode       = isset( $_POST['consult_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['consult_mode'] ) ) : 'Video Call';
	$date       = isset( $_POST['preferred_date'] ) ? sanitize_text_field( wp_unslash( $_POST['preferred_date'] ) ) : '';
	$time       = isset( $_POST['preferred_time'] ) ? sanitize_text_field( wp_unslash( $_POST['preferred_time'] ) ) : '';
	$name       = isset( $_POST['patient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['patient_name'] ) ) : '';
	$phone      = isset( $_POST['patient_phone'] ) ? preg_replace( '/[^0-9+\-\s]/', '', sanitize_text_field( wp_unslash( $_POST['patient_phone'] ) ) ) : '';
	$email      = isset( $_POST['patient_email'] ) ? sanitize_email( wp_unslash( $_POST['patient_email'] ) ) : '';
	$age        = isset( $_POST['patient_age'] ) ? absint( $_POST['patient_age'] ) : 0;
	$notes      = isset( $_POST['concern_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['concern_notes'] ) ) : '';

	$digits = preg_replace( '/[^0-9]/', '', $phone );
	if ( empty( $name ) || strlen( $digits ) < 10 || empty( $date ) || empty( $time ) || empty( $specialty ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Please fill in Concern, Date, Time Slot, Full Name, and a valid 10-digit Mobile Number.', 'vanaveda' ),
			),
			400
		);
	}

	if ( $email && ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'vanaveda' ) ), 400 );
	}

	$ref     = 'VVD-' . strtoupper( substr( md5( $name . $digits . microtime( true ) ), 0, 6 ) );
	$post_id = wp_insert_post(
		array(
			'post_title'  => sprintf( '%s — %s (%s)', $ref, $name, $specialist ?: $specialty ),
			'post_status' => 'publish',
			'post_type'   => 'vv_appointment',
		)
	);

	if ( ! $post_id || is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Unable to save appointment request. Please try again.', 'vanaveda' ) ), 500 );
	}

	update_post_meta( $post_id, '_vv_appt_ref', $ref );
	update_post_meta( $post_id, '_vv_appt_specialist', $specialist );
	update_post_meta( $post_id, '_vv_appt_specialty', $specialty );
	update_post_meta( $post_id, '_vv_appt_mode', $mode );
	update_post_meta( $post_id, '_vv_appt_date', $date );
	update_post_meta( $post_id, '_vv_appt_time', $time );
	update_post_meta( $post_id, '_vv_appt_phone', $phone );
	update_post_meta( $post_id, '_vv_appt_email', $email );
	update_post_meta( $post_id, '_vv_appt_age', $age );
	update_post_meta( $post_id, '_vv_appt_notes', $notes );
	update_post_meta( $post_id, '_vv_appt_status', 'pending' );

	$admin_to = sanitize_email( vanaveda_setting( 'support_email', '' ) ) ?: get_option( 'admin_email' );
	if ( $admin_to && is_email( $admin_to ) ) {
		$body = sprintf(
			"Reference: %s\nSpecialist: %s\nPatient: %s (Age: %s)\nPhone: %s\nEmail: %s\nConcern: %s\nMode: %s\nPreferred Slot: %s at %s\nNotes: %s\n",
			$ref,
			$specialist ?: 'Any Available Vaidya',
			$name,
			$age ? (string) $age : 'N/A',
			$phone,
			$email ?: 'N/A',
			$specialty,
			$mode,
			$date,
			$time,
			$notes ?: 'None'
		);
		@wp_mail( $admin_to, sprintf( '[%s] New Vaidya Consultation Request: %s', vanaveda_get_brand_name(), $ref ), $body );
	}

	$wa_message = sprintf(
		'Hi %s Desk, I requested a %s Vaidya Consultation%s (%s) for %s on %s at %s. Ref: %s',
		vanaveda_get_brand_name(),
		$mode,
		$specialist ? ' with ' . $specialist : '',
		$specialty,
		$name,
		$date,
		$time,
		$ref
	);
	$raw_wa = preg_replace( '/[^0-9]/', '', (string) vanaveda_setting( 'whatsapp_number', '' ) );
	if ( function_exists( 'vanaveda_send_whatsapp_message' ) ) {
		vanaveda_send_whatsapp_message(
			$phone,
			'consult',
			array(
				'name' => $name,
				'ref'  => $ref,
				'date' => $date,
				'time' => $time,
			)
		);
	}

	wp_send_json_success(
		array(
			'referenceId' => $ref,
			'message'     => __( 'Your consultation request has been received! Our Vaidya desk will confirm your slot via call or WhatsApp shortly.', 'vanaveda' ),
			'summary'     => sprintf( '%s%s · %s · %s at %s', $specialist ? $specialist . ' · ' : '', $specialty, $mode, $date, $time ),
			'whatsappUrl' => $raw_wa ? 'https://wa.me/' . $raw_wa . '?text=' . rawurlencode( $wa_message ) : '',
		)
	);
}
