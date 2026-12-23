<?php
/**
 * Idempotent Page, Legal Content & Store Contact Auto-Installer on Theme Activation / Update.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seed empty store contact customizer defaults once without overwriting user edits.
 */
function vanaveda_seed_default_store_mods() {
	$defaults = array(
		'vanaveda_brand_name'     => 'Namo Ayurveda',
		'vanaveda_support_email'  => 'namoayurvedapvtltd@gmail.com',
		'vanaveda_office_address' => 'Near Rajasthan Bank HMO, Hanumangarh, Rajasthan 335513, India',
		'vanaveda_support_hours'  => 'Mon – Sat · 10:00 AM – 6:30 PM IST',
		'vanaveda_copyright_text' => '© 2026 Namo Ayurveda Private Limited. All rights reserved.',
	);
	foreach ( $defaults as $mod_key => $val ) {
		if ( '' === trim( (string) get_theme_mod( $mod_key, '' ) ) ) {
			set_theme_mod( $mod_key, $val );
		}
	}
}

/**
 * Return the list of core storefront pages required by the single-brand theme.
 */
function vanaveda_get_required_pages_spec() {
	$brand         = function_exists( 'vanaveda_get_brand_name' ) ? vanaveda_get_brand_name() : 'Namo Ayurveda';
	$support_email = trim( (string) ( function_exists( 'vanaveda_setting' ) ? vanaveda_setting( 'support_email', '' ) : '' ) );
	if ( ! is_email( $support_email ) ) {
		$support_email = 'namoayurvedapvtltd@gmail.com';
	}
	$office_addr = trim( (string) ( function_exists( 'vanaveda_setting' ) ? vanaveda_setting( 'office_address', '' ) : '' ) );
	if ( '' === $office_addr ) {
		$office_addr = 'Near Rajasthan Bank HMO, Hanumangarh, Rajasthan 335513, India';
	}
	$site_url       = esc_url( home_url( '/' ) );
	$track_url      = esc_url( home_url( '/track-order/' ) );
	$free_threshold = function_exists( 'vanaveda_free_shipping_threshold' ) ? vanaveda_free_shipping_threshold() : 399;
	$free_label     = '₹' . number_format_i18n( $free_threshold );

	$company_block = sprintf(
		'<ul><li><strong>Legal Entity:</strong> Namo Ayurveda Private Limited (CIN: U24232RJ2013PTC044005)</li><li><strong>Registered Office:</strong> %1$s</li><li><strong>Customer Support &amp; Grievance Email:</strong> <a href="mailto:%2$s">%2$s</a></li></ul>',
		esc_html( $office_addr ),
		esc_attr( $support_email )
	);

	$about_html = '<p><strong>Namo Ayurveda Private Limited (NAPL)</strong> is an Indian Ayurvedic and herbal formulations company headquartered in Hanumangarh, Rajasthan. Incorporated on <strong>5 October 2013</strong> (Corporate Identity Number: <strong>U24232RJ2013PTC044005</strong>), the company is dedicated to crafting dependable classical and modern Ayurvedic products for everyday wellness.</p>'
		. '<h2>Our Formulation Approach</h2>'
		. '<p>From targeted pain-relief oils and traditional herbal churnas to daily wellness capsules and curated combo routines, our products combine time-tested Ayurvedic botanicals with consistent, hygienic batch processing.</p>'
		. '<h2>Company Credentials &amp; Contact</h2>'
		. $company_block;

	$shipping_html = '<h2>Dispatch &amp; Delivery Timelines</h2>'
		. '<p>All confirmed orders placed on ' . esc_html( $brand ) . ' (' . $site_url . ') are processed and dispatched from our Hanumangarh, Rajasthan facility within <strong>24–48 business hours</strong> (excluding Sundays and public holidays).</p>'
		. '<p>Standard surface delivery typically takes <strong>3–7 business days</strong> across India depending on your PIN code and courier serviceability.</p>'
		. '<h2>Shipping Charges</h2>'
		. '<ul>'
		. '<li><strong>Free Shipping:</strong> Available across India on orders of <strong>' . esc_html( $free_label ) . ' and above</strong>.</li>'
		. '<li><strong>Standard Shipping:</strong> A flat shipping fee (<strong>₹49</strong>) applies on orders below ' . esc_html( $free_label ) . ', shown clearly at checkout before order confirmation.</li>'
		. '</ul>'
		. '<h2>Order Tracking</h2>'
		. '<p>Once your parcel is handed over to our courier partner, courier and tracking details are updated on your order. You can check live order milestones anytime using your Order ID and billing email on our <a href="' . $track_url . '">Track Order</a> page or inside <strong>My Account → Orders</strong>.</p>'
		. '<h2>Damaged or Undelivered Parcels</h2>'
		. '<p>If your shipment arrives tampered with, leaking, or delayed beyond the expected window, please email <a href="mailto:' . esc_attr( $support_email ) . '">' . esc_html( $support_email ) . '</a> with your Order ID within 48 hours of delivery or expected arrival.</p>'
		. '<h2>Shipping Desk</h2>'
		. $company_block;

	$terms_html = '<h2>1. Storefront Operator</h2>'
		. '<p>This website (<a href="' . $site_url . '">' . $site_url . '</a>) is operated by <strong>Namo Ayurveda Private Limited</strong> (CIN: U24232RJ2013PTC044005), having its registered office at ' . esc_html( $office_addr ) . '. By browsing, registering, booking a consultation, or placing an order, you agree to these Terms &amp; Conditions.</p>'
		. '<h2>2. Ayurvedic Wellness &amp; Medical Disclaimer</h2>'
		. '<p>Information, product descriptions, blog guides, and Vaidya consultations provided on this website are intended for general Ayurvedic wellness support and education. They do not replace emergency medical care or licensed clinical diagnosis. If you are pregnant, nursing, under 18, or taking prescription medication for a chronic condition, consult a qualified physician before use.</p>'
		. '<h2>3. Accounts, OTP Verification &amp; Orders</h2>'
		. '<ul>'
		. '<li>You agree to provide accurate name, mobile number, email address, and delivery PIN code details for order fulfillment and OTP verification.</li>'
		. '<li>All prices are listed in Indian Rupees (INR / ₹). Orders may be cancelled prior to dispatch if stock is unavailable or verification fails.</li>'
		. '<li>Cash on Delivery (COD) and online payment options shown at checkout are subject to serviceability at your PIN code.</li>'
		. '</ul>'
		. '<h2>4. Intellectual Property</h2>'
		. '<p>All trademarks, logos, product labels, photographs, and written content belonging to Namo Ayurveda Private Limited may not be copied, reproduced, or resold commercially without written permission.</p>'
		. '<h2>5. Governing Law &amp; Jurisdiction</h2>'
		. '<p>These terms are governed by the laws of India, including the Consumer Protection (E-Commerce) Rules, 2020. Any disputes shall be subject to the exclusive jurisdiction of the competent courts in <strong>Hanumangarh, Rajasthan</strong>.</p>'
		. '<h2>6. Contact &amp; Grievance Officer</h2>'
		. $company_block;

	$return_html = '<h2>1. 7-Day Return &amp; Replacement Window</h2>'
		. '<p>At <strong>Namo Ayurveda Private Limited</strong>, we carefully inspect every batch before dispatch. You may request a return or free replacement within <strong>7 days of delivery</strong> if you receive:</p>'
		. '<ul>'
		. '<li>A physically damaged or leaking bottle/jar;</li>'
		. '<li>A wrong product or missing item from your order; or</li>'
		. '<li>An expired or tampered product seal.</li>'
		. '</ul>'
		. '<h2>2. Non-Returnable Conditions</h2>'
		. '<p>Due to hygiene and safety standards for consumable Ayurvedic oils, capsules, and churnas, opened, partially used, or seal-broken products are not eligible for return unless defective or damaged in transit.</p>'
		. '<h2>3. How to Submit a Cancellation or Return Request</h2>'
		. '<ul>'
		. '<li><strong>Before Dispatch (Cancellation):</strong> Log in to <strong>My Account → Orders</strong>, open your order, and click <strong>Cancel Order</strong>, or email <a href="mailto:' . esc_attr( $support_email ) . '">' . esc_html( $support_email ) . '</a> with your Order ID.</li>'
		. '<li><strong>After Delivery (Return / Replacement):</strong> Open your order in <strong>My Account → Orders</strong>, click <strong>Return / Replacement</strong>, select the affected item(s) and reason, and upload clear photos of the outer parcel, batch label, and product issue.</li>'
		. '</ul>'
		. '<h2>4. Refund Timelines</h2>'
		. '<p>Once your return request is verified and approved (usually within 2–3 business days), replacement dispatch or refund is initiated promptly. Refunds are credited within <strong>5–7 business days</strong> to your original payment method (or via UPI/NEFT bank transfer for Cash on Delivery orders).</p>'
		. '<h2>5. Support &amp; Grievance Contact</h2>'
		. $company_block;

	$privacy_html = '<h2>1. Who We Are</h2>'
		. '<p>This Privacy Policy explains how <strong>Namo Ayurveda Private Limited</strong> (CIN: U24232RJ2013PTC044005), located at ' . esc_html( $office_addr ) . ', collects, uses, and protects your personal information when you visit <a href="' . $site_url . '">' . $site_url . '</a>.</p>'
		. '<h2>2. Information We Collect</h2>'
		. '<ul>'
		. '<li><strong>Account &amp; Contact Details:</strong> Full name, mobile number, email address, and saved delivery addresses when you register or place an order.</li>'
		. '<li><strong>Order &amp; Verification Data:</strong> Billing/shipping information, order history, OTP verification status (Mobile/Email OTP), and return/cancellation photo uploads.</li>'
		. '<li><strong>Consultation Inquiries:</strong> Wellness concerns, preferred date/time slot, and notes submitted when booking an Ayurvedic consultation.</li>'
		. '<li><strong>Essential Technical Cookies:</strong> Session cookies used to keep you signed in, remember your cart items, wishlist, and recently viewed products.</li>'
		. '</ul>'
		. '<h2>3. How We Use Your Data</h2>'
		. '<p>Your information is used strictly to verify accounts via OTP, process and ship WooCommerce orders, provide order tracking updates, respond to contact/consultation requests, and improve storefront reliability. We <strong>do not sell or rent</strong> customer personal data to third-party marketers.</p>'
		. '<h2>4. Sharing With Service Partners</h2>'
		. '<p>Necessary order details (name, delivery address, mobile number) are shared only with trusted courier/logistics partners, payment gateways, and OTP/email delivery providers solely to fulfill your order or verification request.</p>'
		. '<h2>5. Data Security &amp; Your Rights</h2>'
		. '<p>Passwords and integration credentials are stored using strong encryption/hashing. You may update your saved addresses and profile in <strong>My Account</strong>, or request account/data correction or deletion in accordance with applicable Indian data protection laws by emailing <a href="mailto:' . esc_attr( $support_email ) . '">' . esc_html( $support_email ) . '</a>.</p>'
		. '<h2>6. Privacy &amp; Grievance Contact</h2>'
		. $company_block;

	return array(
		array(
			'title'    => __( 'Book Appointment', 'vanaveda' ),
			'slug'     => 'book-appointment',
			'template' => 'page-templates/template-book-appointment.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Wishlist', 'vanaveda' ),
			'slug'     => 'wishlist',
			'template' => 'page-templates/template-wishlist.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Track Order', 'vanaveda' ),
			'slug'     => 'track-order',
			'template' => 'page-templates/template-track-order.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Register', 'vanaveda' ),
			'slug'     => 'register',
			'template' => 'page-templates/template-register.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Offers', 'vanaveda' ),
			'slug'     => 'offers',
			'template' => 'page-templates/template-offers.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Blogs', 'vanaveda' ),
			'slug'     => 'blogs',
			'template' => 'page-templates/template-blog.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'About Us', 'vanaveda' ),
			'slug'     => 'about-us',
			'template' => 'page-templates/template-about.php',
			'content'  => $about_html,
		),
		array(
			'title'    => __( 'Contact Us', 'vanaveda' ),
			'slug'     => 'contact-us',
			'template' => 'page-templates/template-contact.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Frequently Asked Questions', 'vanaveda' ),
			'slug'     => 'faq',
			'template' => 'page-templates/template-faq.php',
			'content'  => '',
		),
		array(
			'title'    => __( 'Shipping Policy', 'vanaveda' ),
			'slug'     => 'shipping-policy',
			'template' => 'page-templates/template-policy.php',
			'content'  => $shipping_html,
		),
		array(
			'title'    => __( 'Terms & Conditions', 'vanaveda' ),
			'slug'     => 'terms-conditions',
			'template' => 'page-templates/template-policy.php',
			'content'  => $terms_html,
		),
		array(
			'title'    => __( 'Return & Refund Policy', 'vanaveda' ),
			'slug'     => 'return-refund-policy',
			'template' => 'page-templates/template-policy.php',
			'content'  => $return_html,
		),
		array(
			'title'    => __( 'Privacy Policy', 'vanaveda' ),
			'slug'     => 'privacy-policy',
			'template' => 'page-templates/template-policy.php',
			'content'  => $privacy_html,
		),
	);
}

/**
 * Determine if existing page content is still a placeholder/default WordPress template.
 */
function vanaveda_is_placeholder_page_content( $content ) {
	$trimmed = trim( (string) $content );
	if ( '' === $trimmed ) {
		return true;
	}
	$markers = array(
		'Replace this text',
		'Placeholder text',
		'Placeholder terms',
		'Suggested text:',
		'http://127.0.0.1',
		'VanaVeda crafts authentic',
		'configurable threshold shown in the top announcement bar',
	);
	foreach ( $markers as $m ) {
		if ( false !== stripos( $trimmed, $m ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Create missing storefront pages and upgrade placeholder legal/about pages idempotently.
 */
function vanaveda_install_default_pages() {
	if ( ! function_exists( 'wp_insert_post' ) || ! function_exists( 'get_page_by_path' ) ) {
		return;
	}

	vanaveda_seed_default_store_mods();

	$created_page = false;
	$content_slugs = array( 'about-us', 'shipping-policy', 'terms-conditions', 'return-refund-policy', 'privacy-policy' );

	foreach ( vanaveda_get_required_pages_spec() as $spec ) {
		$existing_by_tpl = get_pages(
			array(
				'meta_key'    => '_wp_page_template',
				'meta_value'  => $spec['template'],
				'post_status' => array( 'publish', 'draft', 'pending' ),
				'number'      => 1,
			)
		);

		// Note: policy template is shared across 4 distinct policy slugs, so always check by slug first.
		$existing_page = get_page_by_path( $spec['slug'], OBJECT, 'page' );
		if ( ! $existing_page && 'page-templates/template-policy.php' !== $spec['template'] && ! empty( $existing_by_tpl ) ) {
			$existing_page = $existing_by_tpl[0];
		}

		if ( $existing_page ) {
			$current_tpl = get_post_meta( $existing_page->ID, '_wp_page_template', true );
			if ( empty( $current_tpl ) || 'default' === $current_tpl ) {
				update_post_meta( $existing_page->ID, '_wp_page_template', $spec['template'] );
			}

			$updates = array( 'ID' => $existing_page->ID );
			$needs_update = false;

			if ( 'privacy-policy' === $spec['slug'] && 'draft' === $existing_page->post_status ) {
				$updates['post_status'] = 'publish';
				$needs_update           = true;
			}
			if ( in_array( $spec['slug'], $content_slugs, true ) && '' !== $spec['content'] && vanaveda_is_placeholder_page_content( $existing_page->post_content ) ) {
				$updates['post_content'] = $spec['content'];
				$needs_update            = true;
			}

			if ( $needs_update && function_exists( 'wp_update_post' ) ) {
				wp_update_post( $updates );
			}
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_title'   => $spec['title'],
				'post_name'    => $spec['slug'],
				'post_content' => $spec['content'],
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_author'  => get_current_user_id() ?: 1,
			)
		);

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wp_page_template', $spec['template'] );
			$created_page = true;
		}
	}

	// Ensure default single-brand WooCommerce product categories exist so menu/category links resolve.
	$created_term = false;
	if ( taxonomy_exists( 'product_cat' ) && function_exists( 'wp_insert_term' ) && function_exists( 'term_exists' ) ) {
		$default_cats = array(
			'hair-care'           => __( 'Hair Care', 'vanaveda' ),
			'skin-care'           => __( 'Skin Care', 'vanaveda' ),
			'digestive-wellness'  => __( 'Digestive Wellness', 'vanaveda' ),
			'herbal-juices'       => __( 'Herbal Juices', 'vanaveda' ),
			'ayurvedic-medicines' => __( 'Ayurvedic Medicines', 'vanaveda' ),
			'herbal-supplements'  => __( 'Herbal Supplements', 'vanaveda' ),
			'churnas-powders'     => __( 'Churnas & Powders', 'vanaveda' ),
			'combos'              => __( 'Combos', 'vanaveda' ),
		);
		foreach ( $default_cats as $cslug => $cname ) {
			if ( ! term_exists( $cslug, 'product_cat' ) ) {
				$inserted = wp_insert_term( $cname, 'product_cat', array( 'slug' => $cslug ) );
				if ( ! is_wp_error( $inserted ) ) {
					$created_term = true;
				}
			}
		}
	}

	if ( ( $created_page || $created_term ) && function_exists( 'flush_rewrite_rules' ) ) {
		flush_rewrite_rules( false );
	}

	update_option( 'vanaveda_pages_installed_v6', 'yes' );
}

add_action( 'after_switch_theme', 'vanaveda_install_default_pages' );

// Runs once after a theme update even if the theme was already active (no reactivation needed).
add_action( 'wp_loaded', 'vanaveda_maybe_install_pages_auto' );
function vanaveda_maybe_install_pages_auto() {
	if ( 'yes' !== get_option( 'vanaveda_pages_installed_v6' ) ) {
		vanaveda_install_default_pages();
	}
}

add_action( 'admin_init', 'vanaveda_maybe_install_pages_on_admin' );
function vanaveda_maybe_install_pages_on_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_GET['vanaveda_recreate_pages'] ) && check_admin_referer( 'vanaveda_recreate_pages' ) ) {
		vanaveda_install_default_pages();
		add_action(
			'admin_notices',
			function() {
				echo '<div class="notice notice-success is-dismissible"><p>';
				echo esc_html__( 'All storefront pages and templates have been created/verified under Pages.', 'vanaveda' );
				echo '</p></div>';
			}
		);
		return;
	}
	if ( 'yes' !== get_option( 'vanaveda_pages_installed_v6' ) ) {
		vanaveda_install_default_pages();
	}
}

add_action( 'init', 'vanaveda_seed_missing_product_prices', 30 );
/**
 * One-time idempotent backfill for products that were imported without a regular price.
 */
function vanaveda_seed_missing_product_prices() {
	if ( 'yes' === get_option( 'vanaveda_missing_prices_seeded_v1' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$defaults = array(
		'ayurvedic-pain-oil' => '135',
		'awaji-x-capsule'    => '90',
		'balina-capsule'     => '175',
		'zero-pain-capsule'  => '299',
	);

	foreach ( $defaults as $slug => $price ) {
		$post_obj = get_page_by_path( $slug, OBJECT, 'product' );
		if ( ! $post_obj ) {
			continue;
		}
		$prod = wc_get_product( $post_obj->ID );
		if ( ! $prod ) {
			continue;
		}
		$cur = $prod->get_price();
		if ( '' === (string) $cur || null === $cur ) {
			$prod->set_regular_price( $price );
			$prod->set_price( $price );
			$prod->save();
		}
	}

	update_option( 'vanaveda_missing_prices_seeded_v1', 'yes', false );
}
