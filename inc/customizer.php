<?php
/**
 * WordPress Customizer settings for storefront content & homepage sections.
 * Every storefront value is editable here; defaults are intentionally empty.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'vanaveda_customize_register' );
function vanaveda_customize_register( $wp_customize ) {

	/* ---------------------------------------------------------------------
	 * Store & Integrations section.
	 * ------------------------------------------------------------------- */
	$wp_customize->add_section(
		'vanaveda_store_settings',
		array(
			'title'       => __( 'Store Details & Contact', 'vanaveda' ),
			'description' => __( 'Store name, announcement bar, contact details and social links. Blank fields use the WordPress Site Title & Tagline.', 'vanaveda' ),
			'priority'    => 30,
		)
	);

	$store_fields = array(
		'brand_name'              => array( __( 'Brand Display Name (blank = Site Title)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'brand_tagline'           => array( __( 'Brand Tagline (blank = Site Tagline)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'footer_about'            => array( __( 'Footer About Text', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'announcement_text'       => array( __( 'Top Announcement Bar Text', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'free_shipping_threshold' => array( __( 'Free Shipping Threshold (INR)', 'vanaveda' ), 'number', 'absint' ),
		'consultation_fee'        => array( __( 'Consultation Fee Label', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'consultation_duration'   => array( __( 'Consultation Duration Label', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'consultation_hours'      => array( __( 'Consultation Hours', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'consultation_url'        => array( __( 'Consultation Booking URL (blank = Book Appointment page)', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'support_email'           => array( __( 'Support Email', 'vanaveda' ), 'email', 'sanitize_email' ),
		'support_phone'           => array( __( 'Support Phone', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'office_address'          => array( __( 'Business Address', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'whatsapp_number'         => array( __( 'WhatsApp Number (digits with country code)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'whatsapp_api_key'        => array( __( 'WhatsApp Cloud API Token (optional — auto-activates welcome & order msgs)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'whatsapp_phone_number_id'=> array( __( 'WhatsApp Phone Number ID (optional — from Meta Cloud API)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'whatsapp_welcome_coupon' => array( __( 'Welcome Popup Coupon Code (e.g. NAMO10)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'ai_gemini_api_key'       => array( __( 'Gemini API Key (optional — powers AI Vaidya natural chat)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'support_hours'           => array( __( 'Support Desk Hours', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'instagram_url'           => array( __( 'Instagram URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'facebook_url'            => array( __( 'Facebook URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'youtube_url'             => array( __( 'YouTube URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'twitter_url'             => array( __( 'X / Twitter URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'copyright_text'          => array( __( 'Footer Copyright Text', 'vanaveda' ), 'text', 'sanitize_text_field' ),
	);

	foreach ( $store_fields as $id => $cfg ) {
		$wp_customize->add_setting(
			'vanaveda_' . $id,
			array(
				'default'           => '',
				'sanitize_callback' => $cfg[2],
			)
		);
		$wp_customize->add_control(
			'vanaveda_' . $id,
			array(
				'label'   => $cfg[0],
				'section' => 'vanaveda_store_settings',
				'type'    => 'textarea' === $cfg[1] ? 'textarea' : $cfg[1],
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Homepage Content section.
	 * ------------------------------------------------------------------- */
	$wp_customize->add_section(
		'vanaveda_homepage_settings',
		array(
			'title'       => __( 'Homepage Sections', 'vanaveda' ),
			'description' => __( 'Hero slides, trust strips, section headings, videos, press links and consultation banner. Product grids, categories, reviews and blogs fill automatically from WooCommerce and Posts.', 'vanaveda' ),
			'priority'    => 31,
		)
	);

	$text_fields = array(
		'usp_items'            => array( __( 'USP Strip — one per line: icon|text (Material Symbols icon name)', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'marquee_items'        => array( __( 'Scrolling Marquee — one per line: icon|text', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'concern_title'        => array( __( 'Shop By Concern — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'concern_subtitle'     => array( __( 'Shop By Concern — Subheading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'bestsellers_title'    => array( __( 'Bestsellers — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'bestsellers_subtitle' => array( __( 'Bestsellers — Subheading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'bestsellers_count'    => array( __( 'Bestsellers — Product Count', 'vanaveda' ), 'number', 'absint' ),
		'categories_title'     => array( __( 'Categories — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'categories_subtitle'  => array( __( 'Categories — Subheading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'categories_count'     => array( __( 'Categories — Tile Count', 'vanaveda' ), 'number', 'absint' ),
		'combos_title'         => array( __( 'Combo Deals — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'combos_subtitle'      => array( __( 'Combo Deals — Subheading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'combos_category'      => array( __( 'Combo Deals — Product Category Slug (blank = auto-detect "combo")', 'vanaveda' ), 'text', 'sanitize_title' ),
		'combos_count'         => array( __( 'Combo Deals — Item Count', 'vanaveda' ), 'number', 'absint' ),
		'testimonials_title'   => array( __( 'Testimonials — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'testimonials_subtitle'=> array( __( 'Testimonials — Subheading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'testimonials_count'   => array( __( 'Testimonials — Review Count', 'vanaveda' ), 'number', 'absint' ),
		'testimonials_sample'  => array( __( 'Testimonials — Sample Reviews (one per line: name|product|rating|quote|photo filename). Used only when there are no real WooCommerce reviews. Photos are in assets/images/testimonials/.', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'reviews_source_label' => array( __( 'External Reviews — Source Name (e.g. Justdial)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'reviews_source_rating'=> array( __( 'External Reviews — Average Rating (e.g. 4.0)', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'reviews_source_count' => array( __( 'External Reviews — Review Count', 'vanaveda' ), 'number', 'absint' ),
		'reviews_source_url'   => array( __( 'External Reviews — Reviews Page URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'blogs_title'          => array( __( 'Blogs — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'blogs_subtitle'       => array( __( 'Blogs — Subheading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'blogs_count'          => array( __( 'Blogs — Post Count', 'vanaveda' ), 'number', 'absint' ),
		'videos_title'         => array( __( 'Videos — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'video_1_url'          => array( __( 'Video 1 — YouTube URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'video_1_title'        => array( __( 'Video 1 — Title', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'video_2_url'          => array( __( 'Video 2 — YouTube URL', 'vanaveda' ), 'url', 'esc_url_raw' ),
		'video_2_title'        => array( __( 'Video 2 — Title', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'press_title'          => array( __( 'Press / Media — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'press_links'          => array( __( 'Press Links — one per line: url|label', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'consult_title'        => array( __( 'Consultation Banner — Heading', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'consult_text'         => array( __( 'Consultation Banner — Text', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
		'consult_button_text'  => array( __( 'Consultation Banner — Button Label', 'vanaveda' ), 'text', 'sanitize_text_field' ),
		'faqs'                 => array( __( 'FAQs — one per line: Category|Question|Answer', 'vanaveda' ), 'textarea', 'sanitize_textarea_field' ),
	);

	$defaults = array(
		'concern_title'         => __( 'Shop By Concern', 'vanaveda' ),
		'concern_subtitle'      => __( 'Browse products by your health need', 'vanaveda' ),
		'bestsellers_title'     => __( 'Our Bestsellers', 'vanaveda' ),
		'bestsellers_subtitle'  => __( 'Most loved by our customers', 'vanaveda' ),
		'bestsellers_count'     => 8,
		'categories_title'      => __( 'Shop by Categories', 'vanaveda' ),
		'categories_subtitle'   => __( 'Explore our full range', 'vanaveda' ),
		'categories_count'      => 8,
		'combos_title'          => __( 'Combo Deals', 'vanaveda' ),
		'combos_subtitle'       => __( 'Better together — save more', 'vanaveda' ),
		'combos_count'          => 4,
		'testimonials_title'    => __( 'Customer Testimonials', 'vanaveda' ),
		'testimonials_subtitle' => __( 'Real experiences from our customers', 'vanaveda' ),
		'testimonials_count'    => 6,
		'blogs_title'           => __( 'Blogs', 'vanaveda' ),
		'blogs_count'           => 4,
		'videos_title'          => __( 'Ayurveda Tips in Minutes', 'vanaveda' ),
		'press_title'           => __( 'In the Media', 'vanaveda' ),
		'consult_title'         => __( 'Expert Consultation from Ayurvedic Experts', 'vanaveda' ),
		'consult_button_text'   => __( 'Book Consultation', 'vanaveda' ),
	);

	foreach ( $text_fields as $id => $cfg ) {
		$wp_customize->add_setting(
			'vanaveda_' . $id,
			array(
				'default'           => $defaults[ $id ] ?? '',
				'sanitize_callback' => $cfg[2],
			)
		);
		$wp_customize->add_control(
			'vanaveda_' . $id,
			array(
				'label'   => $cfg[0],
				'section' => 'vanaveda_homepage_settings',
				'type'    => 'textarea' === $cfg[1] ? 'textarea' : $cfg[1],
			)
		);
	}

	/* Hero slides (4 configurable slides). */
	for ( $i = 1; $i <= 4; $i++ ) {
		/* translators: %d: slide number. */
		$label = sprintf( __( 'Hero Slide %d', 'vanaveda' ), $i );

		$wp_customize->add_setting(
			'vanaveda_hero_' . $i . '_image',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Image_Control(
				$wp_customize,
				'vanaveda_hero_' . $i . '_image',
				array(
					'label'   => $label . ' — ' . __( 'Image (recommended wide banner)', 'vanaveda' ),
					'section' => 'vanaveda_homepage_settings',
				)
			)
		);

		$slide_fields = array(
			'link'    => __( 'Link URL', 'vanaveda' ),
			'eyebrow' => __( 'Eyebrow Text (optional)', 'vanaveda' ),
			'title'   => __( 'Heading (optional overlay)', 'vanaveda' ),
			'desc'    => __( 'Description (optional overlay)', 'vanaveda' ),
			'cta'     => __( 'Button Label (optional overlay)', 'vanaveda' ),
		);
		foreach ( $slide_fields as $key => $flabel ) {
			$setting = 'vanaveda_hero_' . $i . '_' . $key;
			$wp_customize->add_setting(
				$setting,
				array(
					'default'           => '',
					'sanitize_callback' => 'link' === $key ? 'esc_url_raw' : 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				$setting,
				array(
					'label'   => $label . ' — ' . $flabel,
					'section' => 'vanaveda_homepage_settings',
					'type'    => 'link' === $key ? 'url' : 'text',
				)
			);
		}
	}

	/* Consultation banner images. */
	foreach ( array( 'consult_image_1' => __( 'Consultation Banner — Image 1', 'vanaveda' ), 'consult_image_2' => __( 'Consultation Banner — Image 2', 'vanaveda' ) ) as $id => $label ) {
		$wp_customize->add_setting(
			'vanaveda_' . $id,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Image_Control(
				$wp_customize,
				'vanaveda_' . $id,
				array(
					'label'   => $label,
					'section' => 'vanaveda_homepage_settings',
				)
			)
		);
	}
}
