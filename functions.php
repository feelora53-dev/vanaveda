<?php
/**
 * VanaVeda Theme Bootstrap.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

define( 'VANAVEDA_VERSION', '1.0.1' );
define( 'VANAVEDA_DIR', get_template_directory() );
define( 'VANAVEDA_URI', get_template_directory_uri() );

$vanaveda_includes = array(
	'/inc/helpers.php',
	'/inc/setup.php',
	'/inc/page-installer.php',
	'/inc/appointments.php',
	'/inc/enqueue.php',
	'/inc/customizer.php',
	'/inc/taxonomies.php',
	'/inc/brand-meta.php',
	'/inc/product-meta.php',
	'/inc/blocks.php',
	'/inc/wishlist.php',
	'/inc/otp-auth.php',
	'/inc/smtp-mailer.php',
	'/inc/auth.php',
	'/inc/pincode-serviceability.php',
	'/inc/qa-reviews.php',
	'/inc/returns-cancellations.php',
	'/inc/cart-drawer.php',
	'/inc/checkout-modal.php',
	'/inc/whatsapp-automation.php',
	'/inc/woocommerce-hooks.php',
	'/inc/seo.php',
	'/inc/agent-discoverability.php',
	'/inc/ai-vaidya.php',
);

foreach ( $vanaveda_includes as $vanaveda_file ) {
	$filepath = VANAVEDA_DIR . $vanaveda_file;
	if ( file_exists( $filepath ) ) {
		require_once $filepath;
	}
}
