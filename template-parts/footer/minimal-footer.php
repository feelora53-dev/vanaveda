<?php
/**
 * Minimal Footer for Checkout & Auth Screens.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$brand_name    = vanaveda_get_brand_name();
$support_email = trim( (string) vanaveda_setting( 'support_email', '' ) );
$support_phone = trim( (string) vanaveda_setting( 'support_phone', '' ) );
$contact_bits  = array_filter( array( $support_email, $support_phone ) );
$copyright     = trim( (string) vanaveda_setting( 'copyright_text', '' ) ) ?: sprintf( '© %s %s. All rights reserved.', gmdate( 'Y' ), $brand_name );
?>
<footer class="bg-primary text-on-primary py-4 lg:py-5 px-4 lg:px-6 mt-10">
	<div class="max-w-[1280px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
		<span data-design-text-token="label-sm" class="font-label text-label-sm text-on-primary/80">
			<?php echo esc_html( implode( ' · ', array_merge( array( $copyright ), $contact_bits ) ) ); ?>
		</span>
		<div class="hidden sm:flex items-center gap-5">
			<a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-policy.php', 'shipping-policy' ) ); ?>" data-design-text-token="label-sm" class="font-label text-label-sm text-on-primary/80 hover:text-on-primary"><?php esc_html_e( 'Shipping Policy', 'vanaveda' ); ?></a>
			<a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-policy.php', 'return-refund-policy' ) ); ?>" data-design-text-token="label-sm" class="font-label text-label-sm text-on-primary/80 hover:text-on-primary"><?php esc_html_e( 'Return & Refund', 'vanaveda' ); ?></a>
			<a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ); ?>" data-design-text-token="label-sm" class="font-label text-label-sm text-on-primary/80 hover:text-on-primary"><?php esc_html_e( 'Privacy Policy', 'vanaveda' ); ?></a>
		</div>
	</div>
</footer>
