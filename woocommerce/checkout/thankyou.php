<?php
/**
 * WooCommerce Minimalist Order Confirmation Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="flex-1 vv-min-container w-full py-8 lg:py-12">
	<?php if ( $order ) :
		do_action( 'woocommerce_before_thankyou', $order->get_id() );
		$is_failed  = $order->has_status( 'failed' );
		$is_pending = $order->has_status( array( 'on-hold', 'pending' ) );
		$first_name = $order->get_billing_first_name() ?: __( 'Customer', 'vanaveda' );
		?>

		<?php if ( $is_failed ) : ?>
			<section class="pb-8 mb-8 border-b border-outline-variant flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
				<div class="flex items-start gap-4">
					<?php echo vanaveda_icon( 'error', 'text-[28px] text-error shrink-0 mt-1' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="flex flex-col gap-1">
						<span class="vv-min-eyebrow text-error"><?php esc_html_e( 'Payment Failed', 'vanaveda' ); ?></span>
						<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Your order could not be confirmed.', 'vanaveda' ); ?></h1>
						<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'Payment authorization did not complete. Retry safely below.', 'vanaveda' ); ?></p>
					</div>
				</div>
				<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="vv-min-btn vv-min-btn-primary shrink-0">
					<?php esc_html_e( 'Retry Payment', 'vanaveda' ); ?>
				</a>
			</section>
		<?php elseif ( $is_pending ) : ?>
			<section class="pb-8 mb-8 border-b border-outline-variant flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
				<div class="flex items-start gap-4">
					<?php echo vanaveda_icon( 'hourglass_top', 'text-[28px] text-warning shrink-0 mt-1' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="flex flex-col gap-1">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Payment Pending', 'vanaveda' ); ?></span>
						<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Awaiting payment confirmation.', 'vanaveda' ); ?></h1>
						<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( sprintf( __( 'Order #%s is recorded and awaiting confirmation.', 'vanaveda' ), $order->get_order_number() ) ); ?></p>
					</div>
				</div>
				<a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-track-order.php', 'track-order' ) ); ?>" class="vv-min-btn vv-min-btn-primary shrink-0">
					<?php esc_html_e( 'Track Order', 'vanaveda' ); ?>
				</a>
			</section>
		<?php else : ?>
			<section class="pb-8 mb-8 border-b border-outline-variant flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
				<div class="flex items-start gap-4">
					<span class="w-11 h-11 rounded-full bg-primary text-on-primary flex items-center justify-center shrink-0 mt-1">
						<?php echo vanaveda_icon( 'check_circle', 'text-[22px]', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<div class="flex flex-col gap-1">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Order Confirmed', 'vanaveda' ); ?></span>
						<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php echo esc_html( sprintf( __( 'Thank you, %s.', 'vanaveda' ), $first_name ) ); ?></h1>
						<p class="font-body text-body-md text-on-surface-variant">
							<?php echo esc_html( sprintf( __( 'Order #%s · %s', 'vanaveda' ), $order->get_order_number(), wc_format_datetime( $order->get_date_created() ) ) ); ?>
						</p>
					</div>
				</div>
				<div class="flex flex-wrap items-center gap-4">
					<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="vv-min-btn vv-min-btn-primary"><?php esc_html_e( 'View Order', 'vanaveda' ); ?></a>
					<a href="<?php echo esc_url( vanaveda_shop_url() ); ?>" class="vv-min-link"><?php esc_html_e( 'Continue Shopping', 'vanaveda' ); ?></a>
				</div>
			</section>
		<?php endif; ?>

		<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
			<div class="lg:col-span-8 flex flex-col gap-8">
				<section class="pb-8 border-b border-outline-variant flex flex-col gap-2">
					<span class="vv-min-eyebrow"><?php esc_html_e( 'Shipping To', 'vanaveda' ); ?></span>
					<div class="font-body text-body-md text-on-surface-variant">
						<?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ); ?>
					</div>
				</section>

				<section class="flex flex-col gap-4">
					<h2 class="font-headline text-headline-sm text-on-surface"><?php echo esc_html( sprintf( __( 'Items (%d)', 'vanaveda' ), count( $order->get_items() ) ) ); ?></h2>
					<div class="divide-y divide-outline-variant">
						<?php foreach ( $order->get_items() as $item ) :
							$prod = $item->get_product();
							$img  = $prod ? vanaveda_product_image_url( $prod, 'vanaveda-thumb' ) : vanaveda_placeholder_img_url( 'vanaveda-thumb' );
							?>
							<div class="py-4 flex items-center justify-between gap-4">
								<div class="flex items-center gap-4">
									<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $item->get_name() ); ?>" class="w-16 h-16 rounded object-cover bg-surface-container shrink-0">
									<div>
										<p class="font-title text-title-sm text-on-surface"><?php echo esc_html( $item->get_name() ); ?></p>
										<span class="font-body text-label-sm text-on-surface-variant tabular-nums"><?php echo esc_html( sprintf( __( 'Qty: %d', 'vanaveda' ), $item->get_quantity() ) ); ?></span>
									</div>
								</div>
								<span class="font-title text-title-md text-on-surface tabular-nums"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			</div>

			<aside class="lg:col-span-4 flex flex-col gap-6">
				<section class="rounded bg-surface-container-low border border-outline-variant p-6 flex flex-col gap-4">
					<h2 class="font-title text-title-lg text-on-surface border-b border-outline-variant pb-3"><?php esc_html_e( 'Order Total', 'vanaveda' ); ?></h2>
					<dl class="flex flex-col gap-2.5">
						<?php foreach ( $order->get_order_item_totals() as $key => $total ) : ?>
							<div class="flex justify-between gap-2 <?php echo 'order_total' === $key ? 'border-t border-outline-variant pt-3 mt-1 font-bold text-on-surface' : 'text-on-surface-variant'; ?>">
								<dt class="font-body text-body-md"><?php echo esc_html( $total['label'] ); ?></dt>
								<dd class="font-label text-label-lg tabular-nums"><?php echo wp_kses_post( $total['value'] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</section>

				<section class="flex flex-col gap-2 pt-2">
					<span class="vv-min-eyebrow"><?php esc_html_e( 'Need Help?', 'vanaveda' ); ?></span>
					<p class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( vanaveda_setting( 'support_email', 'ayurveda_yoga@hotmail.com' ) . ' · ' . vanaveda_setting( 'support_phone', '+91 80475 19539' ) ); ?></p>
					<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" class="vv-min-link w-fit mt-1">
						<span><?php esc_html_e( 'WhatsApp Support', 'vanaveda' ); ?></span>
					</a>
				</section>
			</aside>
		</div>
	<?php else : ?>
		<section class="py-10 text-center">
			<p class="font-body text-body-lg text-on-surface"><?php esc_html_e( 'Thank you. Your order has been received.', 'vanaveda' ); ?></p>
		</section>
	<?php endif; ?>
</main>
<?php