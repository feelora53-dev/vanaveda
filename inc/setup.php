<?php
/**
 * Theme setup, menus, image sizes, and WooCommerce support.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'vanaveda_theme_setup' );
function vanaveda_theme_setup() {
	load_theme_textdomain( 'vanaveda', VANAVEDA_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 80,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/theme.css' );

	// WooCommerce support.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 900,
			'product_grid'          => array(
				'default_rows'    => 3,
				'min_rows'        => 1,
				'default_columns' => 3,
				'min_columns'     => 2,
				'max_columns'     => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	// Custom image sizes matching Stitch aspect ratios.
	add_image_size( 'vanaveda-card', 800, 800, true );     // 1:1 product & combo cards.
	add_image_size( 'vanaveda-article', 800, 500, true );  // 16:10 blog cards.
	add_image_size( 'vanaveda-hero', 1200, 800, true );    // Hero / brand cover.
	add_image_size( 'vanaveda-thumb', 240, 240, true );    // 1:1 gallery thumbnails.

	register_nav_menus(
		array(
			'primary'         => __( 'Primary Category Navigation', 'vanaveda' ),
			'mobile_drawer'   => __( 'Mobile Drawer Secondary Links', 'vanaveda' ),
			'footer_shop'     => __( 'Footer Shop Links', 'vanaveda' ),
			'footer_brands'   => __( 'Footer Brand Links', 'vanaveda' ),
			'footer_policies' => __( 'Footer Policy Links', 'vanaveda' ),
		)
	);
}

/**
 * Enable block patterns category for VanaVeda.
 */
add_action( 'init', 'vanaveda_register_block_pattern_category' );
function vanaveda_register_block_pattern_category() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'vanaveda',
			array( 'label' => __( 'Storefront Sections', 'vanaveda' ) )
		);
	}
}

add_action( 'admin_notices', 'vanaveda_woocommerce_admin_notice' );
function vanaveda_woocommerce_admin_notice() {
	if ( ! class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-warning is-dismissible"><p>';
		echo esc_html__( 'The store theme is active. Please install and activate WooCommerce to enable Shop, Product Catalog, Cart, Checkout, and My Account features.', 'vanaveda' );
		echo '</p></div>';
	}
}

/**
 * Block unauthenticated / non-privileged user enumeration via REST API and ?author= queries.
 */
add_filter( 'rest_endpoints', 'vanaveda_restrict_user_rest_endpoints' );
function vanaveda_restrict_user_rest_endpoints( $endpoints ) {
	if ( ! current_user_can( 'list_users' ) ) {
		unset( $endpoints['/wp/v2/users'] );
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
}

add_action( 'template_redirect', 'vanaveda_block_author_enumeration', 1 );
function vanaveda_block_author_enumeration() {
	if ( is_admin() || current_user_can( 'list_users' ) ) {
		return;
	}
	if ( is_author() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_query_template( '404' );
		exit;
	}
}

/**
 * Send defensive HTTP security headers and Report-Only CSP on frontend responses.
 */
add_action( 'send_headers', 'vanaveda_send_security_headers' );
function vanaveda_send_security_headers() {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff', true );
	header( 'X-Frame-Options: SAMEORIGIN', true );
	header( 'Referrer-Policy: strict-origin-when-cross-origin', true );
	header( 'Permissions-Policy: camera=(), microphone=(self), geolocation=(), payment=(self)', true );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000', true );
	}
	header( "Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self' 'unsafe-inline' https://s.w.org; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com; connect-src 'self' https://api.postalpincode.in; frame-ancestors 'self'; base-uri 'self'; form-action 'self';", true );
}

/**
 * Remove public WordPress and WooCommerce generator metadata from HTML, feeds, and OPML.
 */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
remove_filter( 'get_the_generator_html', 'wc_generator_tag', 10 );
remove_filter( 'get_the_generator_xhtml', 'wc_generator_tag', 10 );
