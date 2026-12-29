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

/**
 * Restrict REST API CORS headers strictly to the configured site origin.
 */
add_action( 'rest_api_init', 'vanaveda_harden_rest_cors', 15 );
function vanaveda_harden_rest_cors() {
	remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );
	add_filter( 'rest_pre_serve_request', 'vanaveda_rest_send_strict_cors_headers', 10, 4 );
}

/**
 * Emit CORS headers only when the request Origin exactly matches home_url().
 *
 * @param bool             $served  Whether request has already been served.
 * @param WP_HTTP_Response $result  Result to send to the client.
 * @param WP_REST_Request  $request Request used to generate the response.
 * @param WP_REST_Server   $server  Server instance.
 * @return bool
 */
function vanaveda_rest_send_strict_cors_headers( $served, $result = null, $request = null, $server = null ) {
	$origin = function_exists( 'get_http_origin' ) ? get_http_origin() : '';
	if ( ! $server instanceof WP_REST_Server ) {
		$server = null;
	}
	$send_header = static function ( $key, $val ) use ( $server ) {
		if ( $server ) {
			$server->send_header( $key, $val );
		} elseif ( ! headers_sent() ) {
			header( "{$key}: {$val}", true );
		}
	};

	$send_header( 'Vary', 'Origin' );
	if ( '' === $origin || 'null' === $origin ) {
		return $served;
	}

	$site_parts  = wp_parse_url( home_url() );
	$site_origin = ( $site_parts['scheme'] ?? 'https' ) . '://' . ( $site_parts['host'] ?? '' ) . ( ! empty( $site_parts['port'] ) ? ':' . (int) $site_parts['port'] : '' );
	$clean_orig  = untrailingslashit( esc_url_raw( $origin ) );

	if ( '' !== $clean_orig && hash_equals( strtolower( $site_origin ), strtolower( $clean_orig ) ) && function_exists( 'rest_send_cors_headers' ) ) {
		return rest_send_cors_headers( $served, $result, $request, $server );
	}

	return $served;
}

/**
 * Shared transient-based fixed-window rate limiter using REMOTE_ADDR only (or user ID if logged in).
 * Untrusted forwarded headers (X-Forwarded-For, HTTP_CLIENT_IP) are ignored.
 * Limitation: standard WordPress transients are non-atomic under parallel millisecond bursts.
 *
 * @param string $bucket         Distinct bucket name per AJAX action.
 * @param int    $max_requests   Maximum allowed requests per window.
 * @param int    $window_seconds Window duration in seconds.
 * @param bool   $return_only    Optional. Return retry-after seconds instead of sending JSON 429.
 * @return int                   0 when allowed; retry-after seconds (>= 1) when $return_only is true and limited.
 */
function vanaveda_enforce_rate_limit( $bucket, $max_requests, $window_seconds, $return_only = false ) {
	$uid = get_current_user_id();
	if ( $uid > 0 ) {
		$actor = 'u_' . $uid;
	} else {
		$raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip     = filter_var( $raw_ip, FILTER_VALIDATE_IP );
		if ( false === $ip ) {
			$ip = 'unknown';
		}
		$actor = 'ip_' . $ip;
	}

	$salt  = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : ( defined( 'NONCE_SALT' ) ? NONCE_SALT : ABSPATH );
	$hash  = substr( hash_hmac( 'sha256', $actor, $salt ), 0, 20 );
	$key   = 'vv_rl_' . sanitize_key( $bucket ) . '_' . $hash;
	$now   = time();
	$state = get_transient( $key );

	if ( ! is_array( $state ) || empty( $state['reset'] ) || (int) $state['reset'] <= $now ) {
		set_transient(
			$key,
			array(
				'count' => 1,
				'reset' => $now + (int) $window_seconds,
			),
			(int) $window_seconds
		);
		return 0;
	}

	$count = (int) ( $state['count'] ?? 0 );
	if ( $count >= (int) $max_requests ) {
		$retry_after = max( 1, (int) $state['reset'] - $now );
		if ( $return_only ) {
			return $retry_after;
		}
		wp_send_json_error(
			array(
				'message'    => __( 'Too many requests. Please wait a moment and try again.', 'vanaveda' ),
				'retryAfter' => $retry_after,
			),
			429
		);
	}

	$state['count'] = $count + 1;
	set_transient( $key, $state, max( 1, (int) $state['reset'] - $now ) );
	return 0;
}
