<?php
/**
 * Enqueue compiled styles, self-hosted fonts, and modular JS.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dequeue conflicting WooCommerce default CSS.
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_action( 'wp_enqueue_scripts', 'vanaveda_enqueue_assets' );
function vanaveda_enqueue_assets() {
	$css_ver = file_exists( VANAVEDA_DIR . '/assets/css/theme.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/theme.css' ) : VANAVEDA_VERSION;

	wp_enqueue_style(
		'vanaveda-inter',
		VANAVEDA_URI . '/assets/css/inter.css',
		array(),
		VANAVEDA_VERSION
	);

	wp_enqueue_style(
		'vanaveda-fonts',
		VANAVEDA_URI . '/assets/css/fonts.css',
		array( 'vanaveda-inter' ),
		VANAVEDA_VERSION
	);

	wp_enqueue_style(
		'vanaveda-theme',
		VANAVEDA_URI . '/assets/css/theme.css',
		array( 'vanaveda-fonts' ),
		$css_ver
	);

	$minimal_rel = file_exists( VANAVEDA_DIR . '/assets/css/minimal.min.css' ) ? '/assets/css/minimal.min.css' : '/assets/css/minimal.css';
	$minimal_ver = file_exists( VANAVEDA_DIR . $minimal_rel ) ? (string) filemtime( VANAVEDA_DIR . $minimal_rel ) : VANAVEDA_VERSION;

	wp_enqueue_style(
		'vanaveda-minimal',
		VANAVEDA_URI . $minimal_rel,
		array( 'vanaveda-theme' ),
		$minimal_ver
	);

	$app_js_ver = file_exists( VANAVEDA_DIR . '/assets/js/app.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/app.js' ) : VANAVEDA_VERSION;
	wp_enqueue_script(
		'vanaveda-app',
		VANAVEDA_URI . '/assets/js/app.js',
		array(),
		$app_js_ver,
		true
	);

	$cart_count = 0;
	if ( function_exists( 'WC' ) && WC()->cart ) {
		$cart_count = WC()->cart->get_cart_contents_count();
	}

	wp_localize_script(
		'vanaveda-app',
		'vanavedaConfig',
		array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'restUrl'       => esc_url_raw( rest_url( 'vanaveda/v1/' ) ),
			'nonce'         => wp_create_nonce( 'vanaveda_ajax_nonce' ),
			'wcCartAjaxUrl' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'currency'      => '₹',
			'cartCount'     => $cart_count,
			'wishlistCount' => function_exists( 'vanaveda_get_wishlist_count' ) ? vanaveda_get_wishlist_count() : 0,
			'cartUrl'       => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
			'checkoutUrl'   => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ),
			'i18n'          => array(
				'addedToCart'   => __( 'Added to Cart', 'vanaveda' ),
				'addToCart'     => __( 'Add to Cart', 'vanaveda' ),
				'adding'        => __( 'Adding...', 'vanaveda' ),
				'errorGeneric'  => __( 'Something went wrong. Please try again.', 'vanaveda' ),
				'invalidPin'    => __( 'Please enter a valid 6-digit Indian PIN code.', 'vanaveda' ),
			),
		)
	);

	// Off-screen / floating widgets & video reel modal — loaded asynchronously site-wide.
	$widgets_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/widgets.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/widgets.css' ) : VANAVEDA_VERSION;
	wp_enqueue_style( 'vanaveda-widgets', VANAVEDA_URI . '/assets/css/widgets.css', array( 'vanaveda-minimal' ), $widgets_css_ver );

	// Side Shopping Bag (cart drawer) — loaded site-wide.
	$cd_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/cart-drawer.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/cart-drawer.css' ) : VANAVEDA_VERSION;
	$cd_js_ver  = file_exists( VANAVEDA_DIR . '/assets/js/cart-drawer.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/cart-drawer.js' ) : VANAVEDA_VERSION;
	wp_enqueue_style( 'vanaveda-cart-drawer', VANAVEDA_URI . '/assets/css/cart-drawer.css', array( 'vanaveda-minimal' ), $cd_css_ver );
	wp_enqueue_script( 'vanaveda-cart-drawer', VANAVEDA_URI . '/assets/js/cart-drawer.js', array( 'vanaveda-app' ), $cd_js_ver, true );

	// Express 3-Step Checkout Modal — loaded site-wide.
	$cm_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/checkout-modal.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/checkout-modal.css' ) : VANAVEDA_VERSION;
	$cm_js_ver  = file_exists( VANAVEDA_DIR . '/assets/js/checkout-modal.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/checkout-modal.js' ) : VANAVEDA_VERSION;
	wp_enqueue_style( 'vanaveda-checkout-modal', VANAVEDA_URI . '/assets/css/checkout-modal.css', array( 'vanaveda-minimal' ), $cm_css_ver );
	wp_enqueue_script( 'vanaveda-checkout-modal', VANAVEDA_URI . '/assets/js/checkout-modal.js', array( 'vanaveda-app' ), $cm_js_ver, true );

	// Conditional scripts by page context.
	if ( vanaveda_is_shop() || vanaveda_is_product_taxonomy() || is_search() || is_page_template( 'page-templates/template-all-brands.php' ) ) {
		$cat_js_ver = file_exists( VANAVEDA_DIR . '/assets/js/catalog-filters.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/catalog-filters.js' ) : VANAVEDA_VERSION;
		wp_enqueue_script( 'vanaveda-catalog', VANAVEDA_URI . '/assets/js/catalog-filters.js', array( 'vanaveda-app' ), $cat_js_ver, true );
	}

	if ( ( function_exists( 'is_product' ) && is_product() ) || is_page_template( 'page-templates/template-product-reviews.php' ) ) {
		$pdp_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/pdp.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/pdp.css' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-pdp', VANAVEDA_URI . '/assets/css/pdp.css', array( 'vanaveda-minimal' ), $pdp_css_ver );
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		$pdp_js_ver = file_exists( VANAVEDA_DIR . '/assets/js/pdp.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/pdp.js' ) : VANAVEDA_VERSION;
		wp_enqueue_script( 'vanaveda-pdp', VANAVEDA_URI . '/assets/js/pdp.js', array( 'vanaveda-app' ), $pdp_js_ver, true );
	}

	if ( is_page_template( 'page-templates/template-about.php' ) || is_page( 'about-us' ) ) {
		$about_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/about.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/about.css' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-about', VANAVEDA_URI . '/assets/css/about.css', array( 'vanaveda-minimal' ), $about_css_ver );
	}

	if ( function_exists( 'is_cart' ) && is_cart() ) {
		$cart_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/cart.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/cart.css' ) : VANAVEDA_VERSION;
		$cart_js_ver  = file_exists( VANAVEDA_DIR . '/assets/js/cart.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/cart.js' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-cart-page', VANAVEDA_URI . '/assets/css/cart.css', array( 'vanaveda-minimal' ), $cart_css_ver );
		wp_enqueue_script( 'vanaveda-cart', VANAVEDA_URI . '/assets/js/cart.js', array( 'vanaveda-app' ), $cart_js_ver, true );
	}

	$is_offers_page = is_page_template( 'page-templates/template-offers.php' );
	if ( ( function_exists( 'is_product_category' ) && is_product_category( vanaveda_get_combo_category_slug() ) ) || $is_offers_page ) {
		$combo_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/combo.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/combo.css' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-combo-page', VANAVEDA_URI . '/assets/css/combo.css', array( 'vanaveda-minimal' ), $combo_css_ver );
	}
	if ( $is_offers_page ) {
		$offers_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/offers.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/offers.css' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-offers-page', VANAVEDA_URI . '/assets/css/offers.css', array( 'vanaveda-combo-page' ), $offers_css_ver );
	}

	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$checkout_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/checkout.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/checkout.css' ) : VANAVEDA_VERSION;
		$checkout_js_ver  = file_exists( VANAVEDA_DIR . '/assets/js/checkout.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/checkout.js' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-checkout-page', VANAVEDA_URI . '/assets/css/checkout.css', array( 'vanaveda-minimal' ), $checkout_css_ver );
		wp_enqueue_script( 'vanaveda-checkout', VANAVEDA_URI . '/assets/js/checkout.js', array( 'vanaveda-app' ), $checkout_js_ver, true );
	}

	if ( ! is_user_logged_in() ) {
		$auth_css_ver = file_exists( VANAVEDA_DIR . '/assets/css/auth-modal.css' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/css/auth-modal.css' ) : VANAVEDA_VERSION;
		$auth_js_ver  = file_exists( VANAVEDA_DIR . '/assets/js/auth-modal.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/auth-modal.js' ) : VANAVEDA_VERSION;
		wp_enqueue_style( 'vanaveda-auth-modal', VANAVEDA_URI . '/assets/css/auth-modal.css', array( 'vanaveda-minimal' ), $auth_css_ver );
		wp_enqueue_script( 'vanaveda-auth-modal', VANAVEDA_URI . '/assets/js/auth-modal.js', array( 'vanaveda-app' ), $auth_js_ver, true );
	}

	if ( ( function_exists( 'is_account_page' ) && is_account_page() ) || is_page_template( 'page-templates/template-register.php' ) || is_page_template( 'page-templates/template-track-order.php' ) ) {
		$acc_js_ver = file_exists( VANAVEDA_DIR . '/assets/js/account.js' ) ? (string) filemtime( VANAVEDA_DIR . '/assets/js/account.js' ) : VANAVEDA_VERSION;
		wp_enqueue_script( 'vanaveda-account', VANAVEDA_URI . '/assets/js/account.js', array( 'vanaveda-app' ), $acc_js_ver, true );
	}
}

add_filter( 'style_loader_tag', 'vanaveda_defer_non_critical_styles', 10, 4 );
/**
 * Load off-screen modal & drawer stylesheets asynchronously to reduce render-blocking CSS.
 */
function vanaveda_defer_non_critical_styles( $html, $handle, $href, $media ) {
	if ( is_admin() ) {
		return $html;
	}
	$async_handles = array( 'vanaveda-widgets', 'vanaveda-cart-drawer', 'vanaveda-checkout-modal', 'vanaveda-auth-modal' );
	if ( in_array( $handle, $async_handles, true ) ) {
		return '<link rel="stylesheet" id="' . esc_attr( $handle ) . '-css" href="' . esc_url( $href ) . '" media="print" onload="this.media=\'all\'" />' . "\n"
			. '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '" /></noscript>' . "\n";
	}
	return $html;
}
