<?php
/**
 * Minimalist 404 Error Header (Matches Minimal Storefront Header).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$cart_count  = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
$contact_url = vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' );
$brand_name  = vanaveda_get_brand_name();
?>
<!-- Slim Minimal Announcement Strip -->
<div class="bg-primary text-on-primary py-2 px-4">
	<div class="vv-min-container text-center">
		<?php
		$ann = trim( (string) vanaveda_setting( 'announcement_text', '' ) );
		if ( '' === $ann ) {
			$threshold = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) );
			$ann = $threshold && is_numeric( $threshold ) ? sprintf( __( 'Free Delivery on all orders above %s', 'vanaveda' ), vanaveda_format_inr( $threshold ) ) : sprintf( __( '100%% Ayurvedic Products · Welcome to %s', 'vanaveda' ), $brand_name );
		}
		?>
		<p data-design-text-token="label-sm" class="font-body text-label-sm tracking-wide">
			<?php echo esc_html( $ann ); ?>
		</p>
	</div>
</div>

<header class="sticky top-0 z-30 bg-surface border-b border-outline-variant">
	<div class="vv-min-container py-4 flex items-center justify-between gap-4">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-3 shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary rounded" aria-label="<?php echo esc_attr( $brand_name ); ?>">
			<?php echo vanaveda_brand_mark( 'w-11 h-11' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span data-design-text-token="title-lg" class="font-title text-title-lg text-primary tracking-wider font-semibold"><?php echo esc_html( $brand_name ); ?></span>
		</a>

		<nav aria-label="<?php esc_attr_e( 'Recovery navigation', 'vanaveda' ); ?>" class="hidden md:flex items-center gap-6">
			<a href="<?php echo esc_url( vanaveda_shop_url() ); ?>" class="font-body text-body-md text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'Shop All', 'vanaveda' ); ?></a>
			<a href="<?php echo esc_url( vanaveda_book_appointment_url() ); ?>" class="font-body text-body-md text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'Consult Vaidya', 'vanaveda' ); ?></a>
			<a href="<?php echo esc_url( $contact_url ); ?>" class="font-body text-body-md text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'Need Help?', 'vanaveda' ); ?></a>
		</nav>

		<a href="<?php echo esc_url( $cart_url ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Shopping cart (%d items)', 'vanaveda' ), $cart_count ) ); ?>" class="inline-flex items-center gap-1.5 h-10 px-3 rounded text-primary hover:bg-surface-container transition-colors">
			<?php echo vanaveda_icon( 'shopping_bag', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="font-label text-label-sm text-primary tabular-nums"><?php echo esc_html( $cart_count ); ?></span>
		</a>
	</div>
</header>
