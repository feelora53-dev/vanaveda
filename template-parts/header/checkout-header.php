<?php
/**
 * Minimalist Distraction-Free Checkout Header + 3-Step Progress Bar.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$cart_url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$brand_name = vanaveda_get_brand_name();
?>
<header class="sticky top-0 z-30 bg-surface border-b border-outline-variant">
	<div class="vv-min-container py-3 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
		<a href="<?php echo esc_url( $cart_url ); ?>" class="inline-flex items-center gap-1 sm:gap-1.5 font-body text-label-md sm:text-body-md text-on-surface hover:text-primary transition-colors shrink-0">
			<?php echo vanaveda_icon( 'arrow_back', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="hidden sm:inline"><?php esc_html_e( 'Back to Cart', 'vanaveda' ); ?></span>
			<span class="sm:hidden"><?php esc_html_e( 'Cart', 'vanaveda' ); ?></span>
		</a>

		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand_name ); ?>" class="inline-flex items-center gap-2 sm:gap-2.5 min-w-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary rounded">
			<?php echo vanaveda_brand_mark( 'w-9 h-9 sm:w-11 sm:h-11' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span data-design-text-token="title-lg" class="font-title text-[15px] sm:text-title-lg text-primary tracking-tight truncate" style="font-size: 1rem; letter-spacing: 0.03em;"><?php echo esc_html( $brand_name ); ?></span>
		</a>

		<div class="inline-flex items-center gap-1 sm:gap-1.5 text-primary shrink-0">
			<?php echo vanaveda_icon( 'lock', 'text-[16px] sm:text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span data-design-text-token="label-sm" class="font-label text-label-sm hidden sm:inline"><?php esc_html_e( 'Encrypted Checkout', 'vanaveda' ); ?></span>
			<span data-design-text-token="label-sm" class="font-label text-label-sm sm:hidden"><?php esc_html_e( 'Secure', 'vanaveda' ); ?></span>
		</div>
	</div>

	<div class="border-t border-outline-variant bg-surface-container-low/60">
		<div class="vv-min-container py-2.5 flex items-center justify-start sm:justify-center gap-3 lg:gap-6 overflow-x-auto vv-scrollbar-none">
			<nav aria-label="<?php esc_attr_e( 'Checkout progress', 'vanaveda' ); ?>" class="flex items-center gap-3 lg:gap-6 whitespace-nowrap pr-4 sm:pr-0">
				<div class="flex items-center gap-2">
					<span class="w-5 h-5 rounded-full bg-primary text-on-primary flex items-center justify-center font-label text-label-sm tabular-nums">1</span>
					<span class="font-body text-label-sm lg:text-body-md text-on-surface"><?php esc_html_e( 'Contact & OTP', 'vanaveda' ); ?></span>
				</div>
				<?php echo vanaveda_icon( 'chevron_right', 'text-[16px] text-on-surface-variant' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div class="flex items-center gap-2">
					<span class="w-5 h-5 rounded-full bg-primary text-on-primary flex items-center justify-center font-label text-label-sm tabular-nums">2</span>
					<span class="font-body text-label-sm lg:text-body-md text-on-surface"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></span>
				</div>
				<?php echo vanaveda_icon( 'chevron_right', 'text-[16px] text-on-surface-variant' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div class="flex items-center gap-2">
					<span class="w-5 h-5 rounded-full border border-primary text-primary flex items-center justify-center font-label text-label-sm tabular-nums">3</span>
					<span class="font-body text-label-sm lg:text-body-md text-primary"><?php esc_html_e( 'Payment & Review', 'vanaveda' ); ?></span>
				</div>
			</nav>
		</div>
	</div>
</header>
