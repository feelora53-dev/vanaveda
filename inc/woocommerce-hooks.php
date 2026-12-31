<?php
/**
 * WooCommerce Hooks, Cart Fragments, Recently Viewed, Checkout Validation & Order Lookup.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sync header cart badges via WooCommerce AJAX Cart Fragments.
 */
add_filter( 'woocommerce_add_to_cart_fragments', 'vanaveda_cart_count_fragments' );
function vanaveda_cart_count_fragments( $fragments ) {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['#cart-count'] = '<span id="cart-count" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-terracotta text-white font-label text-[10px] font-semibold flex items-center justify-center tabular-nums">' . esc_html( $count ) . '</span>';
	$fragments['#mobile-cart-count'] = '<span id="mobile-cart-count" class="absolute -top-1 -right-1 min-w-[16px] h-[16px] px-1 rounded-full bg-terracotta text-white font-label text-[10px] font-semibold flex items-center justify-center tabular-nums">' . esc_html( $count ) . '</span>';
	return $fragments;
}

/**
 * Track recently viewed products in a cookie (compatible with WooCommerce standard cookie).
 */
add_action( 'template_redirect', 'vanaveda_track_recently_viewed', 20 );
function vanaveda_track_recently_viewed() {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( 'product' ) ) {
		return;
	}
	global $post;
	$viewed = ! empty( $_COOKIE['woocommerce_recently_viewed'] )
		? array_filter( array_map( 'absint', explode( '|', sanitize_text_field( wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) ) ) ) )
		: array();
	$viewed = array_diff( $viewed, array( $post->ID ) );
	$viewed[] = $post->ID;
	if ( count( $viewed ) > 8 ) {
		$viewed = array_slice( $viewed, -8 );
	}
	if ( function_exists( 'wc_setcookie' ) ) {
		wc_setcookie( 'woocommerce_recently_viewed', implode( '|', $viewed ) );
	}
}

function vanaveda_get_recently_viewed_ids( $limit = 4 ) {
	if ( empty( $_COOKIE['woocommerce_recently_viewed'] ) ) {
		return array();
	}
	$ids = array_filter( array_map( 'absint', explode( '|', sanitize_text_field( wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) ) ) ) );
	return array_slice( array_reverse( $ids ), 0, $limit );
}

/**
 * Apply catalog filters (brand, concern, ingredient, price, rating, availability, formulation) to WC product queries.
 */
add_action( 'woocommerce_product_query', 'vanaveda_apply_catalog_query_filters' );
function vanaveda_apply_catalog_query_filters( $q ) {
	if ( is_admin() ) {
		return;
	}

	$tax_query = (array) $q->get( 'tax_query' );

	if ( ! empty( $_GET['vv_brand'] ) ) {
		$brands = array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_brand'] ) );
		$tax_query[] = array(
			'taxonomy' => 'product_brand',
			'field'    => 'slug',
			'terms'    => $brands,
		);
	}
	if ( ! empty( $_GET['vv_cat'] ) ) {
		$cats = array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_cat'] ) );
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $cats,
		);
	}
	if ( ! empty( $_GET['vv_concern'] ) ) {
		$concerns = array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_concern'] ) );
		$tax_query[] = array(
			'taxonomy' => 'product_concern',
			'field'    => 'slug',
			'terms'    => $concerns,
		);
	}
	if ( ! empty( $_GET['vv_form'] ) ) {
		$forms = array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_form'] ) );
		if ( taxonomy_exists( 'pa_formulation-type' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'pa_formulation-type',
				'field'    => 'slug',
				'terms'    => $forms,
			);
		}
	}

	if ( count( $tax_query ) > 1 ) {
		$tax_query['relation'] = 'AND';
	}
	$q->set( 'tax_query', $tax_query );

	$meta_query = (array) $q->get( 'meta_query' );
	if ( ! empty( $_GET['vv_price'] ) ) {
		$range = sanitize_key( wp_unslash( $_GET['vv_price'] ) );
		$bounds = array(
			'under-300' => array( 0, 300 ),
			'300-600'   => array( 300, 600 ),
			'600-1000'  => array( 600, 1000 ),
			'over-1000' => array( 1000, 999999 ),
		);
		if ( isset( $bounds[ $range ] ) ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => $bounds[ $range ],
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
		}
	}

	if ( ! empty( $_GET['vv_instock'] ) ) {
		$meta_query[] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
	}

	if ( ! empty( $_GET['vv_rating'] ) ) {
		$min_rating = (float) sanitize_text_field( wp_unslash( $_GET['vv_rating'] ) );
		if ( $min_rating > 0 ) {
			$meta_query[] = array(
				'key'     => '_wc_average_rating',
				'value'   => $min_rating,
				'compare' => '>=',
				'type'    => 'DECIMAL(3,2)',
			);
		}
	}

	if ( ! empty( $meta_query ) ) {
		$q->set( 'meta_query', $meta_query );
	}
}

/**
 * Save and manage multiple customer addresses (Home / Work / Other).
 */
function vanaveda_get_saved_addresses( $user_id = 0 ) {
	$uid = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $uid ) {
		return array();
	}
	$saved = get_user_meta( $uid, '_vv_saved_addresses', true );
	if ( is_array( $saved ) && ! empty( $saved ) ) {
		return $saved;
	}
	// Fallback to WooCommerce billing address if set.
	$addr1 = get_user_meta( $uid, 'billing_address_1', true );
	if ( $addr1 ) {
		return array(
			array(
				'id'       => 'primary',
				'label'    => __( 'Home', 'vanaveda' ),
				'name'     => trim( get_user_meta( $uid, 'billing_first_name', true ) . ' ' . get_user_meta( $uid, 'billing_last_name', true ) ),
				'phone'    => get_user_meta( $uid, 'billing_phone', true ),
				'address'  => $addr1,
				'city'     => get_user_meta( $uid, 'billing_city', true ),
				'state'    => get_user_meta( $uid, 'billing_state', true ),
				'postcode' => get_user_meta( $uid, 'billing_postcode', true ),
				'default'  => true,
			),
		);
	}
	return array();
}

/**
 * Save extra address or delete address from My Account -> Saved Addresses.
 */
add_action( 'template_redirect', 'vanaveda_handle_address_book_actions' );
function vanaveda_handle_address_book_actions() {
	if ( ! is_user_logged_in() || empty( $_POST['vv_address_action'] ) ) {
		return;
	}
	if ( ! isset( $_POST['vv_address_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vv_address_nonce'] ) ), 'vanaveda_address_book' ) ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Security check failed.', 'vanaveda' ), 'error' );
		}
		return;
	}
	$uid       = get_current_user_id();
	$action    = sanitize_key( wp_unslash( $_POST['vv_address_action'] ) );
	$addresses = vanaveda_get_saved_addresses( $uid );

	if ( 'add' === $action ) {
		$new_addr = array(
			'id'       => uniqid( 'addr_' ),
			'label'    => sanitize_text_field( wp_unslash( $_POST['addr_label'] ?? 'Home' ) ),
			'name'     => sanitize_text_field( wp_unslash( $_POST['addr_name'] ?? '' ) ),
			'phone'    => sanitize_text_field( wp_unslash( $_POST['addr_phone'] ?? '' ) ),
			'address'  => sanitize_text_field( wp_unslash( $_POST['addr_street'] ?? '' ) ),
			'city'     => sanitize_text_field( wp_unslash( $_POST['addr_city'] ?? '' ) ),
			'state'    => sanitize_text_field( wp_unslash( $_POST['addr_state'] ?? '' ) ),
			'postcode' => preg_replace( '/[^0-9]/', '', wp_unslash( $_POST['addr_postcode'] ?? '' ) ),
			'default'  => ! empty( $_POST['addr_default'] ),
		);
		if ( ! empty( $new_addr['default'] ) ) {
			foreach ( $addresses as &$a ) {
				$a['default'] = false;
			}
			unset( $a );
		}
		$addresses[] = $new_addr;
		update_user_meta( $uid, '_vv_saved_addresses', $addresses );
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Address saved to your address book.', 'vanaveda' ), 'success' );
		}
	} elseif ( 'delete' === $action && ! empty( $_POST['addr_id'] ) ) {
		$del_id    = sanitize_text_field( wp_unslash( $_POST['addr_id'] ) );
		$addresses = array_values( array_filter( $addresses, fn( $a ) => ( $a['id'] ?? '' ) !== $del_id ) );
		update_user_meta( $uid, '_vv_saved_addresses', $addresses );
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Address removed.', 'vanaveda' ), 'success' );
		}
	}
}

/**
 * Contact form AJAX handler (with WP Nonce & sanitization).
 */
add_action( 'wp_ajax_vanaveda_contact_submit', 'vanaveda_ajax_contact_submit' );
add_action( 'wp_ajax_nopriv_vanaveda_contact_submit', 'vanaveda_ajax_contact_submit' );
function vanaveda_ajax_contact_submit() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	if ( function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		vanaveda_enforce_rate_limit( 'contact_submit', 5, 15 * MINUTE_IN_SECONDS );
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$topic   = sanitize_text_field( wp_unslash( $_POST['topic'] ?? 'General' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

	if ( empty( $name ) || ! is_email( $email ) || strlen( $message ) < 5 ) {
		wp_send_json_error( array( 'message' => __( 'Please fill in your name, a valid email, and your message.', 'vanaveda' ) ), 400 );
	}

	$admin_email = sanitize_email( vanaveda_setting( 'support_email', get_option( 'admin_email' ) ) );
	$sent = wp_mail(
		$admin_email,
		sprintf( '[%1$s Contact] %2$s — %3$s', vanaveda_get_brand_name(), $topic, $name ),
		sprintf( "Name: %s\nEmail: %s\nPhone: %s\nTopic: %s\n\nMessage:\n%s", $name, $email, $phone, $topic, $message ),
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);

	wp_send_json_success(
		array(
			'sent'    => $sent,
			'message' => __( 'Thank you. Our support desk has received your message and will respond shortly.', 'vanaveda' ),
		)
	);
}

/**
 * Newsletter subscribe AJAX handler (stores subscriber safely or fires hook).
 */
add_action( 'wp_ajax_vanaveda_newsletter_subscribe', 'vanaveda_ajax_newsletter_subscribe' );
add_action( 'wp_ajax_nopriv_vanaveda_newsletter_subscribe', 'vanaveda_ajax_newsletter_subscribe' );
function vanaveda_ajax_newsletter_subscribe() {
	check_ajax_referer( 'vanaveda_ajax_nonce', 'nonce' );
	if ( function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		vanaveda_enforce_rate_limit( 'newsletter_sub', 5, 15 * MINUTE_IN_SECONDS );
	}
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'vanaveda' ) ), 400 );
	}
	do_action( 'vanaveda_newsletter_subscribed', $email );
	wp_send_json_success( array( 'message' => sprintf( __( 'Thank you for subscribing to %s updates.', 'vanaveda' ), vanaveda_get_brand_name() ) ) );
}

/**
 * Redirect directly to Checkout when "Buy Now" is clicked on a product page.
 */
add_filter( 'woocommerce_add_to_cart_redirect', 'vanaveda_buy_now_redirect' );
function vanaveda_buy_now_redirect( $url ) {
	if ( ! empty( $_REQUEST['vv_buy_now'] ) && function_exists( 'wc_get_checkout_url' ) ) {
		return wc_get_checkout_url();
	}
	return $url;
}

/**
 * Add Courier & AWB Tracking meta box to WooCommerce Orders (HPOS & classic compatible).
 */
add_action( 'add_meta_boxes', 'vanaveda_add_order_tracking_meta_box' );
function vanaveda_add_order_tracking_meta_box() {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$hpos_screen = wc_get_page_screen_id( 'shop-order' );
		if ( $hpos_screen && ! in_array( $hpos_screen, $screens, true ) ) {
			$screens[] = $hpos_screen;
		}
	}
	add_meta_box(
		'vv-order-tracking',
		__( 'Courier & Shipment Tracking', 'vanaveda' ),
		'vanaveda_render_order_tracking_meta_box',
		$screens,
		'side',
		'high'
	);
}

/**
 * Render Courier Partner and AWB Tracking Number fields on WP Admin Order screen.
 */
function vanaveda_render_order_tracking_meta_box( $post_or_order ) {
	$order = ( $post_or_order instanceof WC_Order )
		? $post_or_order
		: ( ( is_object( $post_or_order ) && isset( $post_or_order->ID ) ) ? wc_get_order( $post_or_order->ID ) : false );

	if ( ! $order ) {
		return;
	}

	wp_nonce_field( 'vanaveda_save_order_tracking', 'vv_order_tracking_nonce' );
	$courier      = (string) $order->get_meta( '_vv_courier_name' );
	$tracking     = (string) $order->get_meta( '_vv_tracking_number' );
	$exp_deliv    = (string) $order->get_meta( '_vv_expected_delivery' );
	$cur_loc      = (string) $order->get_meta( '_vv_current_location' );
	$ship_stage   = (string) $order->get_meta( '_vv_ship_stage' );
	$track_logs   = (string) $order->get_meta( '_vv_tracking_logs' );
	$couriers     = array( 'Delhivery', 'Blue Dart', 'DTDC', 'Shiprocket', 'India Post', 'Xpressbees', 'Ecom Express' );
	$stages       = array(
		'auto'             => __( 'Auto (from Status & AWB)', 'vanaveda' ),
		'packed'           => __( 'Packed at Warehouse', 'vanaveda' ),
		'shipped'          => __( 'Shipped / Dispatched', 'vanaveda' ),
		'in_transit'       => __( 'In Transit (Hub Scan)', 'vanaveda' ),
		'out_for_delivery' => __( 'Out for Delivery', 'vanaveda' ),
		'delivered'        => __( 'Delivered', 'vanaveda' ),
	);
	?>
	<p style="margin:0 0 8px;">
		<label for="vv_courier_name" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Courier Partner', 'vanaveda' ); ?></label>
		<input type="text" id="vv_courier_name" name="vv_courier_name" list="vv_courier_list" value="<?php echo esc_attr( $courier ); ?>" placeholder="<?php esc_attr_e( 'e.g. Delhivery / Blue Dart', 'vanaveda' ); ?>" style="width:100%;">
		<datalist id="vv_courier_list">
			<?php foreach ( $couriers as $c ) : ?>
				<option value="<?php echo esc_attr( $c ); ?>"></option>
			<?php endforeach; ?>
		</datalist>
	</p>
	<p style="margin:0 0 8px;">
		<label for="vv_tracking_number" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'AWB / Tracking Number', 'vanaveda' ); ?></label>
		<input type="text" id="vv_tracking_number" name="vv_tracking_number" value="<?php echo esc_attr( $tracking ); ?>" placeholder="<?php esc_attr_e( 'e.g. DL123456789IN', 'vanaveda' ); ?>" style="width:100%;">
	</p>
	<p style="margin:0 0 8px;">
		<label for="vv_ship_stage" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Shipment Stage', 'vanaveda' ); ?></label>
		<select id="vv_ship_stage" name="vv_ship_stage" style="width:100%;">
			<?php foreach ( $stages as $sk => $sl ) : ?>
				<option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $ship_stage ?: 'auto', $sk ); ?>><?php echo esc_html( $sl ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p style="margin:0 0 8px;">
		<label for="vv_current_location" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Current Location / Hub', 'vanaveda' ); ?></label>
		<input type="text" id="vv_current_location" name="vv_current_location" value="<?php echo esc_attr( $cur_loc ); ?>" placeholder="<?php esc_attr_e( 'e.g. Jaipur Sorting Hub, RJ', 'vanaveda' ); ?>" style="width:100%;">
	</p>
	<p style="margin:0 0 8px;">
		<label for="vv_expected_delivery" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Expected Delivery Date', 'vanaveda' ); ?></label>
		<input type="date" id="vv_expected_delivery" name="vv_expected_delivery" value="<?php echo esc_attr( $exp_deliv ); ?>" style="width:100%;">
	</p>
	<p style="margin:0 0 6px;">
		<label for="vv_tracking_logs" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Tracking Timeline Log (1 per line)', 'vanaveda' ); ?></label>
		<textarea id="vv_tracking_logs" name="vv_tracking_logs" rows="3" placeholder="<?php esc_attr_e( '31 Dec, 02:55 PM | Jaipur Hub | Reached Jaipur sorting facility', 'vanaveda' ); ?>" style="width:100%;font-size:12px;"><?php echo esc_textarea( $track_logs ); ?></textarea>
	</p>
	<p class="description" style="margin:0 0 8px;"><?php esc_html_e( 'Updating Current Location auto-adds a timestamped entry to the customer timeline.', 'vanaveda' ); ?></p>
	<?php
	$wh_token = get_option( 'vanaveda_courier_webhook_token', '' );
	if ( '' === (string) $wh_token ) {
		$wh_token = wp_generate_password( 24, false, false );
		update_option( 'vanaveda_courier_webhook_token', $wh_token, false );
	}
	?>
	<details style="margin-top:6px;font-size:11.5px;color:#475569;">
		<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( 'Shiprocket / Delhivery Auto-Webhook Setup', 'vanaveda' ); ?></summary>
		<p style="margin:6px 0 4px;"><strong>URL:</strong><br><code style="word-break:break-all;"><?php echo esc_html( rest_url( 'vanaveda/v1/courier-webhook' ) ); ?></code></p>
		<p style="margin:4px 0 0;"><strong>Token (X-Api-Key):</strong><br><code><?php echo esc_html( $wh_token ); ?></code></p>
	</details>
	<?php
}

/**
 * Save Courier Partner, AWB, Stage, Location, Expected Date & Timeline on Order update.
 */
add_action( 'woocommerce_process_shop_order_meta', 'vanaveda_save_order_tracking_meta_box', 20 );
function vanaveda_save_order_tracking_meta_box( $order_id ) {
	if ( ! isset( $_POST['vv_order_tracking_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vv_order_tracking_nonce'] ) ), 'vanaveda_save_order_tracking' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
	if ( ! $order ) {
		return;
	}

	$courier    = isset( $_POST['vv_courier_name'] ) ? sanitize_text_field( wp_unslash( $_POST['vv_courier_name'] ) ) : '';
	$tracking   = isset( $_POST['vv_tracking_number'] ) ? sanitize_text_field( wp_unslash( $_POST['vv_tracking_number'] ) ) : '';
	$ship_stage = isset( $_POST['vv_ship_stage'] ) ? sanitize_key( wp_unslash( $_POST['vv_ship_stage'] ) ) : 'auto';
	$cur_loc    = isset( $_POST['vv_current_location'] ) ? sanitize_text_field( wp_unslash( $_POST['vv_current_location'] ) ) : '';
	$exp_deliv  = isset( $_POST['vv_expected_delivery'] ) ? sanitize_text_field( wp_unslash( $_POST['vv_expected_delivery'] ) ) : '';
	$track_logs = isset( $_POST['vv_tracking_logs'] ) ? sanitize_textarea_field( wp_unslash( $_POST['vv_tracking_logs'] ) ) : '';

	$prev_awb   = (string) $order->get_meta( '_vv_tracking_number' );
	$prev_loc   = (string) $order->get_meta( '_vv_current_location' );
	$prev_logs  = (string) $order->get_meta( '_vv_tracking_logs' );

	// Auto-append a timestamped hub scan if Current Location changed and admin didn't manually edit logs.
	if ( '' !== $cur_loc && $cur_loc !== $prev_loc && trim( $track_logs ) === trim( $prev_logs ) ) {
		$stamp     = wp_date( 'd M, h:i A' );
		$new_entry = sprintf( '%s | %s | %s', $stamp, $cur_loc, __( 'Shipment arrived at hub', 'vanaveda' ) );
		$track_logs = '' !== trim( $track_logs ) ? ( $new_entry . "\n" . trim( $track_logs ) ) : $new_entry;
	}

	$order->update_meta_data( '_vv_courier_name', $courier );
	$order->update_meta_data( '_vv_tracking_number', $tracking );
	$order->update_meta_data( '_vv_ship_stage', $ship_stage );
	$order->update_meta_data( '_vv_current_location', $cur_loc );
	$order->update_meta_data( '_vv_expected_delivery', $exp_deliv );
	$order->update_meta_data( '_vv_tracking_logs', $track_logs );

	if ( '' !== $tracking && $tracking !== $prev_awb ) {
		$order->add_order_note(
			sprintf(
				/* translators: 1: courier name, 2: tracking number */
				__( 'Tracking updated: %1$s (%2$s).', 'vanaveda' ),
				$courier ? $courier : __( 'Standard Carrier', 'vanaveda' ),
				$tracking
			)
		);
	}
	$order->save();
}

/**
 * Suppress WooCommerce's redundant "Cart updated." notice while preserving all other notices and errors.
 *
 * @param string $message Notice message.
 * @return string
 */
add_filter( 'woocommerce_add_message', 'vanaveda_suppress_cart_updated_notice' );
function vanaveda_suppress_cart_updated_notice( $message ) {
	$clean = trim( wp_strip_all_tags( (string) $message ) );
	if ( 'Cart updated.' === $clean || trim( wp_strip_all_tags( __( 'Cart updated.', 'woocommerce' ) ) ) === $clean ) {
		return '';
	}
	return $message;
}

/**
 * Option A hybrid review moderation: auto-approve reviews submitted by logged-in customers,
 * while keeping guest reviews pending until approved by Admin.
 *
 * @param int|string|WP_Error $approved    Approval status.
 * @param array               $commentdata Comment data array.
 * @return int|string|WP_Error
 */
add_filter( 'pre_comment_approved', 'vanaveda_auto_approve_customer_reviews', 10, 2 );
function vanaveda_auto_approve_customer_reviews( $approved, $commentdata ) {
	if ( is_wp_error( $approved ) || 'spam' === $approved || 'trash' === $approved ) {
		return $approved;
	}
	$post_id = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
	$ctype   = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';
	if ( $post_id && 'product' === get_post_type( $post_id ) && ( '' === $ctype || 'review' === $ctype ) ) {
		$uid = isset( $commentdata['user_id'] ) ? absint( $commentdata['user_id'] ) : 0;
		if ( $uid > 0 && is_user_logged_in() && get_current_user_id() === $uid ) {
			return 1;
		}
	}
	return $approved;
}

/**
 * Refresh WooCommerce product rating transients and LiteSpeed page cache when a product review is posted or moderated.
 *
 * @param int $comment_id Comment ID.
 */
function vanaveda_purge_product_on_review_change( $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment ) {
		return;
	}
	$pid = (int) $comment->comment_post_ID;
	if ( $pid > 0 && 'product' === get_post_type( $pid ) && ( '' === $comment->comment_type || 'review' === $comment->comment_type ) ) {
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $pid );
		}
		do_action( 'litespeed_purge_post', $pid );
	}
}
add_action( 'comment_post', 'vanaveda_purge_product_on_review_change' );
add_action( 'wp_set_comment_status', 'vanaveda_purge_product_on_review_change' );

/**
 * Fetch approved product reviews plus any pending review belonging to the current viewer/author.
 *
 * @param int $product_id Product ID.
 * @param int $limit      Max reviews to return (0 for all).
 * @return array<int, WP_Comment>
 */
function vanaveda_get_product_reviews( $product_id, $limit = 0 ) {
	$args = array(
		'post_id' => absint( $product_id ),
		'status'  => 'approve',
		'type'    => 'review',
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	);
	if ( $limit > 0 ) {
		$args['number'] = absint( $limit );
	}

	$include_unapproved = array();
	if ( is_user_logged_in() ) {
		$include_unapproved[] = get_current_user_id();
	}
	$commenter = function_exists( 'wp_get_current_commenter' ) ? wp_get_current_commenter() : array();
	if ( ! empty( $commenter['comment_author_email'] ) ) {
		$include_unapproved[] = $commenter['comment_author_email'];
	}
	if ( ! empty( $include_unapproved ) ) {
		$args['include_unapproved'] = $include_unapproved;
	}

	$reviews = get_comments( $args );
	return is_array( $reviews ) ? $reviews : array();
}

/**
 * Normalize a token for Indian-English / Hinglish phonetic matching.
 *
 * @param string $word Word to normalize.
 * @return string
 */
function vanaveda_search_phonetic( $word ) {
	$word = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $word ) );
	$word = str_replace( array( 'ph', 'sh', 'ee', 'ea', 'ie', 'oo', 'ou', 'ow', 'au' ), array( 'f', 's', 'i', 'i', 'i', 'o', 'o', 'o', 'o' ), $word );
	$word = strtr( $word, array( 'c' => 'k', 'q' => 'k', 'w' => 'v', 'z' => 'j' ) );
	return (string) preg_replace( '/([a-z])\1+/', '$1', $word );
}

/**
 * Typo-tolerant & Hinglish-aware WooCommerce product search on ?post_type=product&s=...
 * Uses the cached search catalog so even misspellings like "conbo" or "kombo" return matching products.
 *
 * @param WP_Query $query Main query instance.
 */
function vanaveda_fuzzy_product_search_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$post_type = $query->get( 'post_type' );
	if ( 'product' !== $post_type && ! ( is_array( $post_type ) && in_array( 'product', $post_type, true ) ) ) {
		return;
	}
	if ( ! function_exists( 'vanaveda_get_search_catalog' ) ) {
		return;
	}

	$raw_q = trim( (string) $query->get( 's' ) );
	if ( '' === $raw_q ) {
		return;
	}
	$q_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $raw_q, 'UTF-8' ) : strtolower( $raw_q );
	// Normalize Devanagari digits (०-९) to ASCII 0-9.
	$q_lower = strtr( $q_lower, array( '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9' ) );

	// Parse Meesho-style price intents: "under 300", "300 ke andar", "300 से कम", "300 के अंदर".
	$min_price = null;
	$max_price = null;
	if ( preg_match( '/\b(?:between\s+)?(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?\s*(?:to|-|and|से)\s*(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?/u', $q_lower, $pm ) ) {
		$min_price = (float) $pm[1];
		$max_price = (float) $pm[2];
		$q_lower   = str_replace( $pm[0], ' ', $q_lower );
	}
	if ( preg_match( '/\b(?:under|below|less\s+than|upto|up\s+to|within|max)\s*(?:rs\.?|inr|₹)?\s*(\d+(?:\.\d+)?)\s*(?:rs|inr|₹)?\b/u', $q_lower, $pm ) ) {
		$max_price = (float) $pm[1];
		$q_lower   = str_replace( $pm[0], ' ', $q_lower );
	} elseif ( preg_match( '/(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?\s*(?:ke\s+andar|se\s+kam|tak|under|below|के\s*अंदर|से\s*कम|तक)/u', $q_lower, $pm ) ) {
		$max_price = (float) $pm[1];
		$q_lower   = str_replace( $pm[0], ' ', $q_lower );
	}
	if ( preg_match( '/\b(?:above|over|more\s+than|min|starting)\s*(?:rs\.?|inr|₹)?\s*(\d+(?:\.\d+)?)\s*(?:rs|inr|₹)?\b/u', $q_lower, $pm ) ) {
		$min_price = (float) $pm[1];
		$q_lower   = str_replace( $pm[0], ' ', $q_lower );
	} elseif ( preg_match( '/(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?\s*(?:se\s+(?:zyada|jyada|upar)|above|plus|से\s*(?:ज्यादा|ऊपर))/u', $q_lower, $pm ) ) {
		$min_price = (float) $pm[1];
		$q_lower   = str_replace( $pm[0], ' ', $q_lower );
	}

	// Parse bestseller / popularity intents in English, Hinglish & Hindi.
	$bestseller_intent = false;
	if ( preg_match( '/(?:\b(?:best\s*sellers?|bestsellers?|top\s*selling|most\s*selling|popular|trending|famous|sabse\s*(?:zyada|jyada)\s*bikne)\b|बेस्ट\s*सेलर|सबसे\s*ज्यादा\s*बिकने|लोकप्रिय|प्रसिद्ध)/u', $q_lower, $bm ) ) {
		$bestseller_intent = true;
		$q_lower           = str_replace( $bm[0], ' ', $q_lower );
	}

	$norm_q = trim( (string) preg_replace( '/\s+/u', ' ', preg_replace( '/[^\p{Devanagari}a-z0-9\s]/u', ' ', $q_lower ) ) );
	$stop_words = array(
		'for', 'in', 'the', 'a', 'an', 'of', 'with', 'and', 'ke', 'ka', 'ki', 'ko', 'me', 'mein', 'se', 'par', 'pe', 'bhi',
		'liye', 'wala', 'wali', 'chahiye', 'chaiye', 'batao', 'dikhao', 'do', 'dena', 'lena', 'hai', 'h', 'sab', 'all',
		'best', 'good', 'ache', 'achha', 'accha', 'badhiya', 'badiya', 'cheap', 'sasta', 'saste', 'price', 'rs', 'inr', 'rupees',
		'products', 'product', 'item', 'items', 'medicine', 'ayurvedic', 'herbal', 'natural', 'organic', 'pure', 'shuddh', 'shudh',
		'dawai', 'dawa', 'ausadhi', 'aushadhi', 'jadibuti', 'only', 'daily', 'use', 'liya', 'original', 'asli', 'recommended', 'top', 'new', 'latest', 'naya', 'nayaa',
		'nehin', 'nahi', 'nahin', 'nhi', 'aati', 'aata', 'aate', 'hota', 'hoti', 'hote', 'rehta', 'rehti', 'rehte', 'lagta', 'lagti', 'raha', 'rahi', 'rahe',
		'krta', 'karti', 'karte', 'karta', 'karna', 'bahut', 'bohot', 'bahot', 'bhot', 'zyada', 'jyada', 'mujhe', 'mujhko', 'mere', 'meri', 'mera', 'humko',
		'problem', 'dikkat', 'pareshani', 'samasya', 'ilaj', 'ilaaj', 'upay', 'nuskha', 'raat', 'subah', 'din', 'kya', 'kaise', 'kab', 'kyu', 'kyon',
		'khana', 'khane', 'peena', 'peene', 'chalna', 'chalne', 'uthne', 'baithne', 'saath', 'bina', 'sirf', 'bas', 'ek', 'to', 'ye', 'wo', 'vo', 'is', 'us', 'ya',
		'के', 'का', 'की', 'को', 'में', 'से', 'पर', 'भी', 'और', 'लिए', 'वाला', 'वाली', 'वाले', 'चाहिए', 'दिखाओ', 'बताओ', 'दो', 'देना', 'लेना', 'है', 'हैं', 'सब',
		'नहीं', 'आती', 'आता', 'होता', 'होती', 'रहता', 'रहती', 'बहुत', 'ज्यादा', 'मुझे', 'मेरे', 'मेरी', 'दिक्कत', 'परेशानी', 'समस्या', 'इलाज', 'उपाय', 'रात', 'सुबह', 'करता', 'करती',
		'दवा', 'दवाई', 'दवाइयां', 'औषधि', 'आयुर्वेदिक', 'जड़ी', 'बूटी', 'हर्बल', 'शुद्ध', 'अच्छा', 'अच्छी', 'बढ़िया', 'सस्ता', 'सस्ते', 'रुपये', 'रुपए', 'रु', 'सबसे', 'कीमत', 'दाम',
	);
	$raw_tokens = '' !== $norm_q ? explode( ' ', $norm_q ) : array();
	$tokens     = array_values( array_diff( $raw_tokens, $stop_words ) );

	if ( empty( $tokens ) && null === $min_price && null === $max_price && ! $bestseller_intent ) {
		return;
	}

	// Fast object-cache lookup for repeated identical queries under high concurrency.
	$cache_key_sq = 'vanaveda_sq_v2_' . md5( $raw_q );
	$cached_sq    = wp_cache_get( $cache_key_sq, 'vanaveda_search' );
	if ( is_array( $cached_sq ) && ! empty( $cached_sq['ids'] ) ) {
		$GLOBALS['vanaveda_original_search_query'] = $raw_q;
		$GLOBALS['vanaveda_search_is_fallback']     = ! empty( $cached_sq['fallback'] );
		$query->set( 's', '' );
		$query->set( 'post__in', $cached_sq['ids'] );
		if ( ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', 'post__in' );
		}
		add_filter(
			'get_search_query',
			static function ( $val ) {
				return ! empty( $GLOBALS['vanaveda_original_search_query'] ) ? $GLOBALS['vanaveda_original_search_query'] : $val;
			}
		);
		return;
	}

	$synonyms = array(
		// Pain Relief (Zero Pain Oil / Capsule / Combos)
		'dard' => 'pain', 'dird' => 'pain', 'ghutne' => 'pain', 'ghutno' => 'pain', 'ghutna' => 'pain', 'kamar' => 'pain', 'peeth' => 'pain', 'pith' => 'pain',
		'joint' => 'pain', 'jod' => 'pain', 'jodo' => 'pain', 'jodon' => 'pain', 'knee' => 'pain', 'back' => 'pain', 'shoulder' => 'pain', 'kandha' => 'pain',
		'neck' => 'pain', 'gardan' => 'pain', 'ankle' => 'pain', 'takhna' => 'pain', 'elbow' => 'pain', 'kohni' => 'pain', 'pair' => 'pain', 'tang' => 'pain',
		'body' => 'pain', 'sharir' => 'pain', 'bone' => 'pain', 'haddi' => 'pain', 'sprain' => 'pain', 'moch' => 'pain', 'cramp' => 'pain', 'nas' => 'pain', 'nerve' => 'pain',
		'arthritis' => 'pain', 'gathiya' => 'pain', 'gathia' => 'pain', 'sciatica' => 'pain', 'swelling' => 'pain', 'sujan' => 'pain', 'soojan' => 'pain',
		'stiffness' => 'pain', 'akdan' => 'pain', 'jakdan' => 'pain', 'muscle' => 'pain', 'manspeshi' => 'pain', 'massage' => 'pain oil', 'malish' => 'pain oil', 'maalish' => 'pain oil',
		'ortho' => 'pain', 'relief' => 'pain', 'rahat' => 'pain', 'zeropain' => 'zero pain', 'drd' => 'pain', 'pen' => 'pain', '0' => 'zero', 'sir' => 'balina pain', 'sar' => 'balina pain', 'oyl' => 'oil', 'tel' => 'oil', 'drop' => 'oil', 'drops' => 'oil',
		// Digestive Wellness (Kabjkaatu Churn)
		'pet' => 'digestive kabjkaatu', 'pait' => 'digestive kabjkaatu', 'gas' => 'digestive kabjkaatu', 'gais' => 'digestive kabjkaatu', 'acidity' => 'digestive kabjkaatu', 'esidity' => 'digestive kabjkaatu', 'constipation' => 'digestive kabjkaatu', 'constipat' => 'digestive kabjkaatu',
		'kabz' => 'kabjkaatu digestive', 'kabj' => 'kabjkaatu digestive', 'kabja' => 'kabjkaatu digestive', 'kabjiyat' => 'kabjkaatu digestive', 'kabziyat' => 'kabjkaatu digestive',
		'pachan' => 'digestive', 'bloating' => 'digestive kabjkaatu', 'afara' => 'digestive kabjkaatu', 'indigestion' => 'digestive kabjkaatu', 'badhazmi' => 'digestive kabjkaatu', 'hazma' => 'digestive kabjkaatu',
		'heartburn' => 'digestive kabjkaatu', 'jalan' => 'digestive kabjkaatu', 'seene' => 'digestive kabjkaatu', 'stomach' => 'digestive kabjkaatu', 'aant' => 'digestive kabjkaatu',
		'cleanse' => 'digestive kabjkaatu', 'detox' => 'digestive kabjkaatu', 'safai' => 'digestive kabjkaatu', 'saaf' => 'digestive kabjkaatu', 'saf' => 'digestive kabjkaatu', 'motion' => 'digestive kabjkaatu', 'toilet' => 'digestive kabjkaatu',
		'latrine' => 'digestive kabjkaatu', 'stool' => 'digestive kabjkaatu', 'ulcer' => 'digestive kabjkaatu', 'colic' => 'digestive kabjkaatu', 'marod' => 'digestive kabjkaatu', 'dast' => 'digestive kabjkaatu',
		'churn' => 'kabjkaatu', 'churan' => 'kabjkaatu', 'churna' => 'kabjkaatu', 'chooran' => 'kabjkaatu', 'choorna' => 'kabjkaatu', 'powder' => 'kabjkaatu', 'phanki' => 'kabjkaatu', 'faki' => 'kabjkaatu',
		'kabjkattu' => 'kabjkaatu', 'kabjkato' => 'kabjkaatu', 'katu' => 'kabjkaatu', 'kaat' => 'kabjkaatu', 'triphala' => 'kabjkaatu digestive', 'hing' => 'kabjkaatu digestive', 'ajwain' => 'kabjkaatu digestive', 'saunf' => 'kabjkaatu digestive',
		// Women's Wellness (She-Feel Capsule / Combo / Hair-Free)
		'ladies' => 'women she feel', 'lady' => 'women she feel', 'mahila' => 'women she feel', 'female' => 'women she feel', 'woman' => 'women she feel', 'girl' => 'women she feel', 'girls' => 'women she feel', 'stree' => 'women she feel', 'aurat' => 'women she feel',
		'period' => 'women she feel', 'periods' => 'women she feel', 'hormone' => 'women she feel', 'pcos' => 'women she feel', 'pcod' => 'women she feel', 'irregular' => 'women she feel', 'mc' => 'women she feel', 'mahavari' => 'women she feel', 'cramps' => 'women she feel',
		'white' => 'women she feel', 'discharge' => 'women she feel', 'leucorrhea' => 'women she feel', 'leukorrhea' => 'women she feel', 'likoria' => 'women she feel', 'safed' => 'women she feel balina', 'pani' => 'women she feel',
		'menopause' => 'women she feel', 'fertility' => 'women she feel', 'uterus' => 'women she feel', 'bachadani' => 'women she feel',
		'hair' => 'she feel', 'unwanted' => 'she feel', 'facial' => 'she feel', 'baal' => 'she feel', 'chehra' => 'she feel', 'skin' => 'she feel',
		'cream' => 'ointment she feel', 'ointment' => 'she feel', 'malham' => 'she feel', 'lep' => 'she feel',
		'shefeel' => 'she feel', 'shifeel' => 'she feel', 'sefeel' => 'she feel', 'shifel' => 'she feel', 'sifeel' => 'she feel', 'fill' => 'feel', 'sea' => 'she',
		// General Wellness / Stamina / Vitality (Balina / Awaji-X)
		'takat' => 'balina awaji general wellness', 'taqat' => 'balina awaji general wellness', 'energy' => 'balina awaji general wellness', 'immunity' => 'balina general wellness',
		'kamzori' => 'balina awaji', 'kamjori' => 'balina awaji', 'balna' => 'balina', 'balena' => 'balina', 'baleena' => 'balina', 'balin' => 'balina', 'ballina' => 'balina',
		'awajix' => 'awaji', 'awazix' => 'awaji', 'awaaji' => 'awaji', 'avaji' => 'awaji', 'awazi' => 'awaji', 'awaz' => 'awaji',
		'stamina' => 'balina awaji', 'strength' => 'balina awaji', 'power' => 'balina awaji', 'vitality' => 'balina awaji', 'josh' => 'awaji balina', 'shakti' => 'awaji balina',
		'mardana' => 'awaji balina', 'men' => 'awaji balina', 'mens' => 'awaji balina', 'male' => 'awaji balina',
		'fatigue' => 'balina awaji', 'thakan' => 'balina awaji', 'thakawat' => 'balina awaji', 'thak' => 'balina awaji', 'laziness' => 'balina', 'susti' => 'balina',
		'stress' => 'balina general wellness', 'tanav' => 'balina', 'tension' => 'balina', 'sleep' => 'balina', 'neend' => 'balina', 'nind' => 'balina', 'sone' => 'balina', 'sona' => 'balina', 'insomnia' => 'balina',
		'rog' => 'balina', 'health' => 'wellness', 'sehat' => 'wellness balina', 'bhookh' => 'kabjkaatu balina', 'weight' => 'balina', 'gain' => 'balina', 'tonic' => 'balina',
		'shilajit' => 'awaji balina', 'shilajeet' => 'awaji balina', 'silajit' => 'awaji balina', 'ashwagandha' => 'awaji balina', 'aswagandha' => 'awaji balina', 'musli' => 'awaji balina', 'kaunch' => 'awaji balina',
		// Forms, Combos & Offers
		'pack' => 'combo', 'offer' => 'combo', 'set' => 'combo', 'bundle' => 'combo', 'jodi' => 'combo', 'kit' => 'combo', 'kits' => 'combo',
		'kombo' => 'combo', 'conbo' => 'combo', 'konbo' => 'combo', 'kambo' => 'combo', 'cmbo' => 'combo', 'combos' => 'combo',
		'value' => 'combo', 'saving' => 'combo', 'discount' => 'combo', 'sale' => 'combo', 'deal' => 'combo', 'deals' => 'combo', 'twin' => 'combo', 'double' => 'combo', 'duo' => 'combo', 'family' => 'combo',
		'kapsule' => 'capsule', 'kapsul' => 'capsule', 'goli' => 'capsule', 'tablet' => 'capsule', 'tablets' => 'capsule',
		'bottle' => 'oil capsule', 'jar' => 'churn', 'dibbi' => 'churn capsule',
		// Hindi (Devanagari) Vocabulary
		'दर्द' => 'pain', 'जोड़ों' => 'pain', 'जोड़' => 'pain', 'घुटने' => 'pain', 'घुटनों' => 'pain', 'कमर' => 'pain', 'पीठ' => 'pain',
		'कंधे' => 'pain', 'गर्दन' => 'pain', 'हड्डी' => 'pain', 'हड्डियों' => 'pain', 'मांसपेशी' => 'pain', 'मांसपेशियों' => 'pain',
		'गठिया' => 'pain', 'सूजन' => 'pain', 'अकड़न' => 'pain', 'मोच' => 'pain', 'नस' => 'pain', 'नसों' => 'pain', 'शरीर' => 'pain',
		'मालिश' => 'pain oil', 'तेल' => 'oil', 'ऑयल' => 'oil', 'जीरो' => 'zero', 'पेन' => 'pain',
		'कब्ज' => 'kabjkaatu digestive', 'कब्ज़' => 'kabjkaatu digestive', 'कबज' => 'kabjkaatu digestive', 'पेट' => 'digestive kabjkaatu',
		'गैस' => 'digestive kabjkaatu', 'एसिडिटी' => 'digestive kabjkaatu', 'पाचन' => 'digestive kabjkaatu', 'अपच' => 'digestive kabjkaatu',
		'बदहजमी' => 'digestive kabjkaatu', 'हाजमा' => 'digestive kabjkaatu', 'जलन' => 'digestive kabjkaatu', 'आंत' => 'digestive kabjkaatu',
		'चूर्ण' => 'kabjkaatu', 'चूरन' => 'kabjkaatu', 'पाउडर' => 'kabjkaatu', 'त्रिफला' => 'kabjkaatu digestive', 'अजवाइन' => 'kabjkaatu digestive', 'सौंफ' => 'kabjkaatu digestive',
		'महिला' => 'women she feel', 'महिलाओं' => 'women she feel', 'औरत' => 'women she feel', 'लड़की' => 'women she feel', 'लेडीज' => 'women she feel',
		'पीरियड' => 'women she feel', 'माहवारी' => 'women she feel', 'सफेद' => 'women she feel', 'पानी' => 'women she feel', 'लिकोरिया' => 'women she feel',
		'बच्चेदानी' => 'women she feel', 'हार्मोन' => 'women she feel', 'अनचाहे' => 'she feel', 'बाल' => 'she feel', 'चेहरा' => 'she feel',
		'क्रीम' => 'ointment she feel', 'मलहम' => 'she feel', 'शी' => 'she', 'फील' => 'feel',
		'ताकत' => 'balina awaji general wellness', 'कमजोरी' => 'balina awaji', 'स्टैमिना' => 'balina awaji', 'ऊर्जा' => 'balina awaji', 'शक्ति' => 'awaji balina',
		'जोश' => 'awaji balina', 'मर्दाना' => 'awaji balina', 'पुरुष' => 'awaji balina', 'थकान' => 'balina awaji', 'सुस्ती' => 'balina',
		'तनाव' => 'balina', 'नींद' => 'balina', 'इम्यूनिटी' => 'balina general wellness', 'रोग' => 'balina', 'सेहत' => 'wellness balina',
		'शिलाजीत' => 'awaji balina', 'अश्वगंधा' => 'awaji balina', 'मूसली' => 'awaji balina', 'बलीना' => 'balina', 'अवाजी' => 'awaji',
		'कैप्सूल' => 'capsule', 'गोली' => 'capsule', 'टैबलेट' => 'capsule', 'कॉम्बो' => 'combo', 'कोंबो' => 'combo', 'पैकेट' => 'combo', 'पैक' => 'combo', 'किट' => 'combo', 'ऑफर' => 'combo', 'छूट' => 'combo',
	);

	$catalog = vanaveda_get_search_catalog();
	if ( empty( $catalog ) || ! is_array( $catalog ) ) {
		return;
	}

	$matched = array();

	foreach ( $catalog as $item ) {
		$pid = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $pid <= 0 && ! empty( $item['url'] ) && function_exists( 'url_to_postid' ) ) {
			$pid = (int) url_to_postid( $item['url'] );
		}
		if ( $pid <= 0 ) {
			continue;
		}
		$p_num = isset( $item['price_num'] ) ? (float) $item['price_num'] : (float) preg_replace( '/[^0-9.]/', '', (string) ( $item['price'] ?? '0' ) );
		if ( null !== $max_price && ( $p_num <= 0 || $p_num > $max_price ) ) {
			continue;
		}
		if ( null !== $min_price && $p_num < $min_price ) {
			continue;
		}
		if ( empty( $tokens ) ) {
			$b_score = 100;
			if ( $bestseller_intent ) {
				$b_score += ! empty( $item['featured'] ) ? 50 : 0;
				$b_score += min( 40, (int) ( $item['sales'] ?? 0 ) );
			}
			$matched[ $pid ] = $b_score;
			continue;
		}
		$haystack = strtolower(
			trim(
				( $item['title'] ?? '' ) . ' ' .
				( $item['cat'] ?? '' ) . ' ' .
				( $item['terms'] ?? '' )
			)
		);
		$hay_norm = trim( (string) preg_replace( '/\s+/', ' ', preg_replace( '/[^a-z0-9\s]/', ' ', $haystack ) ) );
		// Lazy phonetic/word arrays — only computed if exact & synonym checks miss.
		$words   = null;
		$p_words = null;
		$p_hay   = null;

		$score         = 0;
		$matched_count = 0;
		$token_total   = count( $tokens );
		foreach ( $tokens as $tk ) {
			if ( '' === $tk ) {
				continue;
			}
			$tk       = function_exists( 'mb_substr' ) ? mb_substr( $tk, 0, 32, 'UTF-8' ) : substr( $tk, 0, 32 );
			$tk_score = 0;
			if ( false !== strpos( $hay_norm, $tk ) ) {
				$tk_score = 100;
			} elseif ( isset( $synonyms[ $tk ] ) ) {
				foreach ( explode( ' ', $synonyms[ $tk ] ) as $sp ) {
					if ( false !== strpos( $hay_norm, $sp ) ) {
						$tk_score = 90;
						break;
					}
				}
			}
			if ( 0 === $tk_score ) {
				if ( null === $words ) {
					$words   = '' !== $hay_norm ? explode( ' ', $hay_norm ) : array();
					$p_words = array_map( 'vanaveda_search_phonetic', $words );
					$p_hay   = implode( ' ', $p_words );
				}
				$p_tk = vanaveda_search_phonetic( $tk );
				if ( strlen( $p_tk ) >= 3 && false !== strpos( $p_hay, $p_tk ) ) {
					$tk_score = 85;
				} else {
					$tk_len = strlen( $tk );
					$max_d  = $tk_len >= 6 ? 2 : ( $tk_len >= 3 ? 1 : 0 );
					if ( $max_d > 0 ) {
						foreach ( $words as $idx => $wd ) {
							$wd_len = strlen( $wd );
							if ( $wd_len < 3 || abs( $tk_len - $wd_len ) > $max_d ) {
								continue;
							}
							if ( levenshtein( $tk, $wd ) <= $max_d || levenshtein( $p_tk, $p_words[ $idx ] ) <= 1 ) {
								$tk_score = 65;
								break;
							}
						}
					}
				}
			}
			if ( $tk_score > 0 ) {
				$matched_count++;
				$score += $tk_score;
			}
		}
		if ( $matched_count > 0 ) {
			$score += ( $matched_count * 200 ) + ( $matched_count === $token_total ? 300 : 0 );
			if ( $bestseller_intent ) {
				$score += ! empty( $item['featured'] ) ? 50 : 0;
				$score += min( 40, (int) ( $item['sales'] ?? 0 ) );
			}
			$matched[ $pid ] = $score;
		}
	}

	$is_fallback = false;
	if ( empty( $matched ) ) {
		$is_fallback = true;
		foreach ( $catalog as $item ) {
			$pid = isset( $item['id'] ) ? (int) $item['id'] : 0;
			if ( $pid <= 0 ) {
				continue;
			}
			$p_num = isset( $item['price_num'] ) ? (float) $item['price_num'] : 0.0;
			if ( null !== $max_price && ( $p_num <= 0 || $p_num > $max_price ) ) {
				continue;
			}
			if ( null !== $min_price && $p_num < $min_price ) {
				continue;
			}
			$matched[ $pid ] = 50 + ( ! empty( $item['featured'] ) ? 50 : 0 ) + min( 40, (int) ( $item['sales'] ?? 0 ) );
		}
		// If even price filter yielded nothing, show top popular products so "No Results" never appears.
		if ( empty( $matched ) ) {
			foreach ( $catalog as $item ) {
				$pid = isset( $item['id'] ) ? (int) $item['id'] : 0;
				if ( $pid > 0 ) {
					$matched[ $pid ] = 50 + ( ! empty( $item['featured'] ) ? 50 : 0 ) + min( 40, (int) ( $item['sales'] ?? 0 ) );
				}
			}
		}
	}

	if ( empty( $matched ) ) {
		return;
	}

	arsort( $matched, SORT_NUMERIC );
	$matched_ids = array_slice( array_keys( $matched ), 0, $is_fallback ? 8 : 48 );
	wp_cache_set( $cache_key_sq, array( 'ids' => $matched_ids, 'fallback' => $is_fallback ), 'vanaveda_search', 900 );

	$GLOBALS['vanaveda_original_search_query'] = $raw_q;
	$GLOBALS['vanaveda_search_is_fallback']     = $is_fallback;
	$query->set( 's', '' );
	$query->set( 'post__in', $matched_ids );
	if ( ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', 'post__in' );
	}
	add_filter(
		'get_search_query',
		static function ( $val ) {
			return ! empty( $GLOBALS['vanaveda_original_search_query'] ) ? $GLOBALS['vanaveda_original_search_query'] : $val;
		}
	);
}
add_action( 'pre_get_posts', 'vanaveda_fuzzy_product_search_query', 20 );

/**
 * Generate a professional, unique 8-digit eCommerce order number for every WooCommerce order.
 * Stored in `_vv_order_number` meta so Track Order and emails stay consistent.
 *
 * @param int $order_id Internal WC_Order ID.
 * @return string 8-digit order number.
 */
function vanaveda_compute_order_number( $order_id ) {
	$oid   = absint( $order_id );
	$front = ( ( $oid * 7919 + 104729 ) % 899999 ) + 100000;
	$tail  = str_pad( (string) ( $oid % 100 ), 2, '0', STR_PAD_LEFT );
	return (string) $front . $tail;
}

add_filter( 'woocommerce_order_number', 'vanaveda_format_order_number', 10, 2 );
function vanaveda_format_order_number( $order_number, $order ) {
	if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
		return $order_number;
	}
	$oid = $order->get_id();
	if ( $oid <= 0 ) {
		return $order_number;
	}
	$stored = $order->get_meta( '_vv_order_number' );
	if ( '' !== (string) $stored ) {
		return (string) $stored;
	}
	$generated = vanaveda_compute_order_number( $oid );
	$order->update_meta_data( '_vv_order_number', $generated );
	$order->save_meta_data();
	return $generated;
}

add_action( 'woocommerce_new_order', 'vanaveda_assign_order_number_on_create', 10, 2 );
function vanaveda_assign_order_number_on_create( $order_id, $order = null ) {
	if ( ! $order && function_exists( 'wc_get_order' ) ) {
		$order = wc_get_order( $order_id );
	}
	if ( is_object( $order ) && '' === (string) $order->get_meta( '_vv_order_number' ) ) {
		$order->update_meta_data( '_vv_order_number', vanaveda_compute_order_number( $order_id ) );
		$order->save_meta_data();
	}
}

/**
 * Pre-built Shiprocket / Delhivery Webhook endpoint for automatic live hub tracking updates.
 * Endpoint: POST /wp-json/vanaveda/v1/courier-webhook (Header: X-Api-Key: <token>).
 */
add_action( 'rest_api_init', 'vanaveda_register_courier_webhook_route' );
function vanaveda_register_courier_webhook_route() {
	register_rest_route(
		'vanaveda/v1',
		'/courier-webhook',
		array(
			'methods'             => 'POST',
			'callback'            => 'vanaveda_handle_courier_webhook',
			'permission_callback' => '__return_true',
		)
	);
}

function vanaveda_handle_courier_webhook( WP_REST_Request $request ) {
	$expected = (string) get_option( 'vanaveda_courier_webhook_token', '' );
	$provided = (string) ( $request->get_header( 'x-api-key' ) ?: $request->get_header( 'x-webhook-token' ) ?: $request->get_param( 'token' ) );
	if ( '' === $expected || '' === $provided || ! hash_equals( $expected, $provided ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Unauthorized webhook token' ), 401 );
	}
	if ( ! function_exists( 'wc_get_order' ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'WooCommerce inactive' ), 500 );
	}

	$data     = (array) $request->get_json_params();
	$awb      = sanitize_text_field( (string) ( $data['awb'] ?? $data['tracking_number'] ?? '' ) );
	$order_id = sanitize_text_field( (string) ( $data['order_id'] ?? '' ) );
	$status_s = strtolower( sanitize_text_field( (string) ( $data['current_status'] ?? $data['status'] ?? '' ) ) );
	$location = sanitize_text_field( (string) ( $data['location'] ?? $data['current_location'] ?? '' ) );
	$etd      = sanitize_text_field( (string) ( $data['etd'] ?? $data['expected_delivery'] ?? '' ) );
	$courier  = sanitize_text_field( (string) ( $data['courier_name'] ?? $data['courier'] ?? '' ) );

	$order = false;
	if ( '' !== $awb && function_exists( 'wc_get_orders' ) ) {
		$found = wc_get_orders( array( 'meta_key' => '_vv_tracking_number', 'meta_value' => $awb, 'limit' => 1 ) );
		$order = ! empty( $found ) ? $found[0] : false;
	}
	if ( ! $order && '' !== $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order && function_exists( 'wc_get_orders' ) ) {
			$found = wc_get_orders( array( 'meta_key' => '_vv_order_number', 'meta_value' => ltrim( $order_id, '#' ), 'limit' => 1 ) );
			$order = ! empty( $found ) ? $found[0] : false;
		}
	}
	if ( ! $order ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Order not found' ), 404 );
	}

	if ( '' !== $courier ) {
		$order->update_meta_data( '_vv_courier_name', $courier );
	}
	if ( '' !== $awb ) {
		$order->update_meta_data( '_vv_tracking_number', $awb );
	}
	if ( '' !== $etd && false !== strtotime( $etd ) ) {
		$order->update_meta_data( '_vv_expected_delivery', gmdate( 'Y-m-d', strtotime( $etd ) ) );
	}
	if ( '' !== $location ) {
		$order->update_meta_data( '_vv_current_location', $location );
	}

	$stage = '';
	if ( false !== strpos( $status_s, 'deliver' ) && false === strpos( $status_s, 'out for' ) ) {
		$stage = 'delivered';
	} elseif ( false !== strpos( $status_s, 'out for' ) ) {
		$stage = 'out_for_delivery';
	} elseif ( false !== strpos( $status_s, 'transit' ) || false !== strpos( $status_s, 'reach' ) || '' !== $location ) {
		$stage = 'in_transit';
	} elseif ( false !== strpos( $status_s, 'ship' ) || false !== strpos( $status_s, 'pickup' ) ) {
		$stage = 'shipped';
	}
	if ( '' !== $stage ) {
		$order->update_meta_data( '_vv_ship_stage', $stage );
	}

	$stamp     = wp_date( 'd M, h:i A' );
	$log_entry = sprintf( '%s | %s | %s', $stamp, $location ?: __( 'Transit Hub', 'vanaveda' ), $status_s ? ucwords( $status_s ) : __( 'Shipment update', 'vanaveda' ) );
	$prev_logs = trim( (string) $order->get_meta( '_vv_tracking_logs' ) );
	$order->update_meta_data( '_vv_tracking_logs', '' !== $prev_logs ? ( $log_entry . "\n" . $prev_logs ) : $log_entry );

	if ( 'delivered' === $stage && 'completed' !== $order->get_status() ) {
		$order->update_status( 'completed', __( 'Marked delivered via courier webhook.', 'vanaveda' ) );
	}
	$order->save();

	return new WP_REST_Response( array( 'ok' => true, 'order_id' => $order->get_id(), 'stage' => $stage ), 200 );
}

