<?php
/**
 * Minimalist Authentication Header (Login, Registration, Forgot Password).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$brand_name = vanaveda_get_brand_name();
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
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand_name ); ?>" class="inline-flex items-center gap-2.5 shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary rounded">
			<?php echo vanaveda_brand_mark( 'w-11 h-11' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span data-design-text-token="title-lg" class="font-title text-title-lg text-primary tracking-tight" style="font-size: 1.3rem; letter-spacing: 0.04em;"><?php echo esc_html( $brand_name ); ?></span>
		</a>

		<div class="flex items-center gap-5">
			<a href="<?php echo esc_url( vanaveda_book_appointment_url() ); ?>" class="hidden sm:inline font-body text-body-md text-on-surface hover:text-primary transition-colors">
				<?php esc_html_e( 'Consult Vaidya', 'vanaveda' ); ?>
			</a>
			<a href="<?php echo esc_url( vanaveda_shop_url() ); ?>" class="inline-flex items-center gap-1.5 font-body text-body-md text-on-surface hover:text-primary transition-colors">
				<?php echo vanaveda_icon( 'arrow_back', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'Back to Store', 'vanaveda' ); ?></span>
			</a>
		</div>
	</div>
</header>
