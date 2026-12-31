<?php
/**
 * WooCommerce Order Confirmation Template (Vedix-inspired Order Status + Summary).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="flex-1 bg-[#F6F7F4] w-full py-6 lg:py-8">
	<div class="vv-min-container">
	<?php if ( $order ) :
		do_action( 'woocommerce_before_thankyou', $order->get_id() );
		$is_failed   = $order->has_status( 'failed' );
		$is_pending  = $order->has_status( array( 'on-hold', 'pending' ) );
		$status_slug = $order->get_status();
		$created_ts  = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : current_time( 'timestamp' );
		$today_lbl   = date_i18n( 'D, F j', $created_ts );
		$ship_lbl    = date_i18n( 'D, F j', $created_ts + DAY_IN_SECONDS );
		$eta_start   = date_i18n( 'D, j M', $created_ts + ( 2 * DAY_IN_SECONDS ) );
		$eta_end     = date_i18n( 'D, j M', $created_ts + ( 4 * DAY_IN_SECONDS ) );

		$step_confirmed = ! $is_failed;
		$step_packed    = in_array( $status_slug, array( 'processing', 'completed', 'packed', 'shipped' ), true );
		$step_shipped   = in_array( $status_slug, array( 'completed', 'shipped' ), true );
		$step_delivered = ( 'completed' === $status_slug );
		?>

		<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
			<!-- Left Column: Order Confirmed + Order Status Timeline -->
			<div class="lg:col-span-7 flex flex-col gap-4">
				<?php if ( $is_failed ) : ?>
					<section class="bg-white border border-[#E6ECE3] rounded-xl p-5 flex items-start justify-between gap-4">
						<div class="flex items-start gap-3.5">
							<?php echo vanaveda_icon( 'error', 'text-[28px] text-error shrink-0 mt-0.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<div>
								<h1 class="font-title text-[20px] font-bold text-error leading-tight"><?php esc_html_e( 'Payment Failed', 'vanaveda' ); ?></h1>
								<p class="font-body text-[13.5px] text-on-surface-variant mt-1"><?php esc_html_e( 'Payment authorization did not complete. Retry safely below.', 'vanaveda' ); ?></p>
							</div>
						</div>
						<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="vv-min-btn vv-min-btn-primary shrink-0"><?php esc_html_e( 'Retry Payment', 'vanaveda' ); ?></a>
					</section>
				<?php elseif ( $is_pending ) : ?>
					<section class="bg-white border border-[#E6ECE3] rounded-xl p-5 flex items-start gap-3.5">
						<?php echo vanaveda_icon( 'hourglass_top', 'text-[28px] text-warning shrink-0 mt-0.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<div>
							<h1 class="font-title text-[20px] font-bold text-[#1E3A1F] leading-tight"><?php esc_html_e( 'Order Received · Awaiting Confirmation', 'vanaveda' ); ?></h1>
							<p class="font-body text-[13.5px] text-on-surface-variant mt-1"><?php echo esc_html( sprintf( __( 'Order #%s is recorded. You will receive tracking updates via SMS & WhatsApp shortly.', 'vanaveda' ), $order->get_order_number() ) ); ?></p>
						</div>
					</section>
				<?php else : ?>
					<section class="bg-white border border-[#E6ECE3] rounded-xl p-5 flex items-start gap-3.5">
						<span class="w-10 h-10 rounded-full bg-[#EAF5E7] text-[#305724] flex items-center justify-center shrink-0 mt-0.5">
							<?php echo vanaveda_icon( 'verified', 'text-[24px]', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<div>
							<h1 class="font-title text-[20px] font-bold text-[#305724] leading-tight"><?php esc_html_e( 'Order Confirmed', 'vanaveda' ); ?></h1>
							<p class="font-body text-[13.5px] text-[#4B5563] mt-1">
								<?php esc_html_e( "You should receive the order in 3–5 business days. You'll receive an order tracking link via SMS & WhatsApp shortly.", 'vanaveda' ); ?>
							</p>
						</div>
					</section>
				<?php endif; ?>

				<!-- Order Status Timeline Card -->
				<section class="bg-white border border-[#E6ECE3] rounded-xl p-5 flex flex-col gap-4">
					<div class="flex items-center justify-between gap-3">
						<h2 class="font-title text-[18px] font-bold text-[#1E3A1F]"><?php esc_html_e( 'Order Status', 'vanaveda' ); ?></h2>
						<span class="font-body text-[13px] font-medium text-[#6B7280] tabular-nums">
							<?php echo esc_html( sprintf( __( 'Order #%s', 'vanaveda' ), $order->get_order_number() ) ); ?>
						</span>
					</div>

					<div class="text-[13.5px] text-[#374151] leading-snug">
						<span><?php esc_html_e( 'Estimated delivery:', 'vanaveda' ); ?></span>
						<span class="font-semibold text-[#1E3A1F]">⚡ <?php esc_html_e( 'Express Delivery', 'vanaveda' ); ?></span>
						<span class="font-semibold text-[#305724]"><?php echo esc_html( sprintf( __( 'between %1$s – %2$s', 'vanaveda' ), $eta_start, $eta_end ) ); ?></span>
						<p class="text-[12.5px] text-[#6B7280] mt-1"><?php esc_html_e( 'Your order is placed and confirmed', 'vanaveda' ); ?></p>
					</div>

					<?php
					$timeline = array(
						array(
							'done'  => $step_confirmed,
							'label' => __( 'Order Confirmed,', 'vanaveda' ),
							'date'  => $today_lbl,
						),
						array(
							'done'  => $step_packed,
							'label' => __( 'Order Packed, Estimated Date', 'vanaveda' ),
							'date'  => $today_lbl,
						),
						array(
							'done'  => $step_shipped,
							'label' => __( 'Order Shipped, Estimated Date', 'vanaveda' ),
							'date'  => $ship_lbl,
						),
						array(
							'done'  => $step_delivered,
							'label' => __( 'Order Delivered, Estimated Date', 'vanaveda' ),
							'date'  => sprintf( __( 'between %1$s – %2$s', 'vanaveda' ), $eta_start, $eta_end ),
						),
					);
					?>
					<ol class="flex flex-col gap-0 my-1">
						<?php foreach ( $timeline as $tidx => $tstep ) :
							$is_last = ( count( $timeline ) - 1 === $tidx );
							?>
							<li class="relative flex items-start gap-3 <?php echo $is_last ? '' : 'pb-5'; ?>">
								<?php if ( ! $is_last ) : ?>
									<span aria-hidden="true" class="absolute left-[9px] top-[20px] bottom-0 w-[2px] <?php echo $tstep['done'] ? 'bg-[#305724]/35' : 'bg-[#E5E7EB]'; ?>"></span>
								<?php endif; ?>
								<span class="relative z-10 w-5 h-5 rounded flex items-center justify-center shrink-0 mt-0.5 <?php echo $tstep['done'] ? 'bg-[#305724] text-white' : 'bg-[#D1D5DB] text-transparent'; ?>">
									<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
								</span>
								<p class="text-[13.5px] leading-snug <?php echo $tstep['done'] ? 'text-[#111827] font-medium' : 'text-[#4B5563]'; ?>">
									<span><?php echo esc_html( $tstep['label'] ); ?></span>
									<strong class="font-semibold text-[#111827]"><?php echo esc_html( $tstep['date'] ); ?></strong>
								</p>
							</li>
						<?php endforeach; ?>
					</ol>

					<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
						<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-lg bg-[#305724] hover:bg-[#234219] text-white font-semibold text-[14px] transition-colors">
							<?php esc_html_e( 'View order details', 'vanaveda' ); ?>
						</a>
						<a href="<?php echo esc_url( vanaveda_shop_url() ); ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-lg border border-[#D1D5DB] hover:border-[#305724] bg-white text-[#305724] font-semibold text-[14px] transition-colors">
							<?php esc_html_e( 'Continue shopping', 'vanaveda' ); ?>
						</a>
					</div>
				</section>
			</div>

			<!-- Right Column: Order Summary + Shipping Address -->
			<aside class="lg:col-span-5 flex flex-col gap-4">
				<section class="bg-white border border-[#E6ECE3] rounded-xl p-5 flex flex-col gap-4">
					<div class="flex items-center justify-between gap-3 pb-3 border-b border-[#EEF2EC]">
						<div class="inline-flex items-center gap-2 text-[#1E3A1F] font-semibold text-[15px]">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
							<span><?php esc_html_e( 'Order summary', 'vanaveda' ); ?></span>
						</div>
						<span class="font-title text-[19px] font-bold text-[#111827] tabular-nums"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
					</div>

					<div class="flex flex-col gap-3 pb-3 border-b border-[#EEF2EC]">
						<?php foreach ( $order->get_items() as $item ) :
							$prod = $item->get_product();
							$img  = $prod ? vanaveda_product_image_url( $prod, 'vanaveda-thumb' ) : vanaveda_placeholder_img_url( 'vanaveda-thumb' );
							?>
							<div class="flex items-center gap-3">
								<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $item->get_name() ); ?>" class="w-14 h-14 rounded-lg border border-[#E5E9F0] bg-white p-1 object-contain shrink-0">
								<div class="min-w-0 flex-1">
									<p class="font-semibold text-[13.5px] text-[#111827] leading-snug"><?php echo esc_html( $item->get_name() ); ?></p>
									<p class="text-[12px] text-[#6B7280] mt-0.5 tabular-nums"><?php echo esc_html( sprintf( __( 'Qty: %d', 'vanaveda' ), $item->get_quantity() ) ); ?></p>
									<p class="text-[12.5px] font-medium text-[#374151] mt-0.5 tabular-nums"><?php echo wp_kses_post( sprintf( __( 'Price: %s', 'vanaveda' ), $order->get_formatted_line_subtotal( $item ) ) ); ?></p>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<dl class="flex flex-col gap-2 text-[13.5px]">
						<div class="flex justify-between gap-2 text-[#4B5563]">
							<dt><?php esc_html_e( 'Subtotal', 'vanaveda' ); ?></dt>
							<dd class="tabular-nums font-medium text-[#111827]"><?php echo wp_kses_post( wc_price( $order->get_subtotal() ) ); ?></dd>
						</div>
						<div class="flex justify-between gap-2 text-[#4B5563]">
							<dt><?php esc_html_e( 'Tax', 'vanaveda' ); ?></dt>
							<dd class="tabular-nums font-medium text-[#111827]"><?php echo wp_kses_post( wc_price( $order->get_total_tax() ) ); ?></dd>
						</div>
						<?php if ( (float) $order->get_discount_total() > 0 ) : ?>
							<div class="flex justify-between gap-2 text-[#305724]">
								<dt><?php esc_html_e( 'Discount', 'vanaveda' ); ?></dt>
								<dd class="tabular-nums font-medium">-<?php echo wp_kses_post( wc_price( $order->get_discount_total() ) ); ?></dd>
							</div>
						<?php endif; ?>
						<div class="flex justify-between gap-2 text-[#4B5563]">
							<dt><?php esc_html_e( 'Shipping', 'vanaveda' ); ?></dt>
							<dd class="tabular-nums font-medium text-[#111827]">
								<?php echo ( (float) $order->get_shipping_total() > 0 ) ? wp_kses_post( wc_price( $order->get_shipping_total() ) ) : esc_html__( 'Free', 'vanaveda' ); ?>
							</dd>
						</div>
						<div class="flex justify-between gap-2 pt-2.5 mt-1 border-t border-[#EEF2EC] text-[15px] font-bold text-[#111827]">
							<dt><?php esc_html_e( 'Grand Total', 'vanaveda' ); ?></dt>
							<dd class="tabular-nums"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd>
						</div>
					</dl>

					<div class="flex justify-between gap-2 pt-3 border-t border-[#EEF2EC] text-[13.5px]">
						<span class="text-[#4B5563]"><?php esc_html_e( 'Payment Method', 'vanaveda' ); ?></span>
						<span class="font-semibold text-[#111827]"><?php echo esc_html( $order->get_payment_method_title() ?: 'COD' ); ?></span>
					</div>
				</section>

				<section class="bg-white border border-[#E6ECE3] rounded-xl p-5 flex flex-col gap-2">
					<h2 class="font-title text-[15px] font-bold text-[#1E3A1F]"><?php esc_html_e( 'Shipping Address', 'vanaveda' ); ?></h2>
					<div class="font-body text-[13px] text-[#4B5563] leading-relaxed">
						<?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ); ?>
						<?php if ( $order->get_billing_phone() ) : ?>
							<p class="mt-1 font-medium text-[#111827] tabular-nums"><?php echo esc_html( '+91 ' . preg_replace( '/\D+/', '', $order->get_billing_phone() ) ); ?></p>
						<?php endif; ?>
					</div>
				</section>
			</aside>
		</div>
	<?php else : ?>
		<section class="py-10 text-center">
			<p class="font-body text-body-lg text-on-surface"><?php esc_html_e( 'Thank you. Your order has been received.', 'vanaveda' ); ?></p>
		</section>
	<?php endif; ?>
	</div>
</main>
<?php
