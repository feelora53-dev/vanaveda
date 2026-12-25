<?php
/**
 * WooCommerce Order Details Template (Timeline, Items, Shipping & Payment Breakdown).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$status         = $order->get_status();
$can_cancel     = in_array( $status, array( 'pending', 'on-hold', 'processing' ), true );
$can_return     = ( 'completed' === $status );
$return_url     = vanaveda_account_url( 'return-request/' . $order->get_id() );
$courier        = $order->get_meta( '_vv_courier_name' ) ?: __( 'Courier details updated on dispatch', 'vanaveda' );
$tracking_num   = $order->get_meta( '_vv_tracking_number' ) ?: __( 'Pending AWB assignment', 'vanaveda' );

$steps = array(
	array( 'label' => __( 'Order Placed', 'vanaveda' ), 'done' => true ),
	array( 'label' => __( 'Confirmed', 'vanaveda' ), 'done' => ! in_array( $status, array( 'pending', 'failed', 'cancelled' ), true ) ),
	array( 'label' => __( 'Shipped', 'vanaveda' ), 'done' => in_array( $status, array( 'completed' ), true ) || ! empty( $order->get_meta( '_vv_tracking_number' ) ) ),
	array( 'label' => __( 'Delivered', 'vanaveda' ), 'done' => ( 'completed' === $status ) ),
);
?>
<div class="flex flex-col gap-6">
	<section class="rounded-lg bg-surface-container-low border border-outline-variant p-6 flex flex-col gap-5">
		<div class="flex flex-wrap items-start justify-between gap-4 border-b border-outline-variant pb-5">
			<div class="flex flex-col gap-1.5">
				<a href="<?php echo esc_url( vanaveda_account_url( 'orders' ) ); ?>" class="inline-flex items-center gap-1.5 text-primary hover:underline font-label text-label-sm w-fit">
					<?php echo vanaveda_icon( 'arrow_back', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Back to My Orders', 'vanaveda' ); ?></span>
				</a>
				<div class="flex flex-wrap items-center gap-3 mt-1">
					<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface tabular-nums"><?php echo esc_html( sprintf( __( 'Order #%s', 'vanaveda' ), $order->get_order_number() ) ); ?></h1>
					<span class="font-label text-label-sm bg-surface-container text-primary px-3 py-1 rounded-full"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></span>
				</div>
				<p class="font-body text-body-md text-on-surface-variant tabular-nums">
					<?php echo esc_html( sprintf( __( 'Placed on %s · %d items', 'vanaveda' ), wc_format_datetime( $order->get_date_created() ), $order->get_item_count() ) ); ?>
				</p>
			</div>

			<div class="flex flex-wrap items-center gap-2.5">
				<button type="button" data-vv-reorder="<?php echo esc_attr( $order->get_id() ); ?>" class="min-h-[44px] px-4 py-2 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-md inline-flex items-center gap-2">
					<?php echo vanaveda_icon( 'replay', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Reorder in 1 Click', 'vanaveda' ); ?></span>
				</button>
				<button type="button" onclick="window.print()" class="min-h-[44px] px-4 py-2 rounded border border-outline-variant bg-surface text-on-surface hover:border-primary font-label text-label-md inline-flex items-center gap-2">
					<?php echo vanaveda_icon( 'receipt_long', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Print Summary', 'vanaveda' ); ?></span>
				</button>
				<?php if ( $can_cancel ) : ?>
					<a href="<?php echo esc_url( $return_url ); ?>" class="min-h-[44px] px-4 py-2 rounded border border-error text-error hover:bg-error-container font-label text-label-md inline-flex items-center gap-2">
						<?php echo vanaveda_icon( 'cancel', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Cancel Order', 'vanaveda' ); ?></span>
					</a>
				<?php endif; ?>
				<?php if ( $can_return ) : ?>
					<a href="<?php echo esc_url( $return_url ); ?>" class="min-h-[44px] px-4 py-2 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-md inline-flex items-center gap-2">
						<?php echo vanaveda_icon( 'assignment_return', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Return / Replacement', 'vanaveda' ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<!-- 4-Step Order Timeline -->
		<div class="flex flex-col gap-3">
			<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Order Timeline', 'vanaveda' ); ?></h2>
			<ol class="grid grid-cols-2 lg:grid-cols-4 gap-4">
				<?php foreach ( $steps as $st ) : ?>
					<li class="flex flex-col gap-1.5 border-t-2 <?php echo $st['done'] ? 'border-primary' : 'border-outline-variant'; ?> pt-3">
						<div class="flex items-center gap-1.5 <?php echo $st['done'] ? 'text-primary' : 'text-on-surface-variant'; ?>">
							<?php echo vanaveda_icon( $st['done'] ? 'check_circle' : 'schedule', 'text-[18px]', $st['done'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span class="font-label text-label-md"><?php echo esc_html( $st['label'] ); ?></span>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<!-- Items in This Order -->
	<section class="rounded-lg bg-surface-container-low border border-outline-variant p-6 flex flex-col gap-4">
		<h2 class="font-title text-title-lg text-on-surface border-b border-outline-variant pb-3"><?php esc_html_e( 'Items in This Order', 'vanaveda' ); ?></h2>
		<div class="divide-y divide-outline-variant">
			<?php foreach ( $order->get_items() as $item ) :
				$prod = $item->get_product();
				$img  = $prod ? vanaveda_product_image_url( $prod, 'vanaveda-thumb' ) : vanaveda_placeholder_img_url( 'vanaveda-thumb' );
				?>
				<div class="py-4 flex items-center justify-between gap-4">
					<div class="flex items-center gap-4">
						<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $item->get_name() ); ?>" class="w-16 h-16 lg:w-20 lg:h-20 rounded object-contain bg-white p-1 border border-outline-variant/40 shrink-0">
						<div>
							<h3 class="font-title text-title-md text-on-surface"><?php echo esc_html( $item->get_name() ); ?></h3>
							<span class="font-label text-label-sm text-on-surface-variant tabular-nums"><?php echo esc_html( sprintf( __( 'Qty: %d', 'vanaveda' ), $item->get_quantity() ) ); ?></span>
						</div>
					</div>
					<span class="font-title text-title-md text-on-surface tabular-nums"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- Delivery, Shipping & Payment Breakdown -->
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
		<div class="lg:col-span-7 flex flex-col gap-6">
			<section class="rounded-lg bg-surface-container-low border border-outline-variant p-6 flex flex-col gap-2">
				<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></h2>
				<div class="font-body text-body-md text-on-surface-variant"><?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ); ?></div>
			</section>
			<section class="rounded-lg bg-surface-container-low border border-outline-variant p-6 flex flex-col gap-3">
				<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Shipping Details', 'vanaveda' ); ?></h2>
				<div class="grid grid-cols-2 gap-4">
					<div><span class="font-label text-label-sm text-on-surface-variant block"><?php esc_html_e( 'Courier Partner', 'vanaveda' ); ?></span><span class="font-label text-label-md text-on-surface"><?php echo esc_html( $courier ); ?></span></div>
					<div><span class="font-label text-label-sm text-on-surface-variant block"><?php esc_html_e( 'Tracking Number', 'vanaveda' ); ?></span><span class="font-label text-label-md text-primary tabular-nums"><?php echo esc_html( $tracking_num ); ?></span></div>
				</div>
			</section>
		</div>

		<section class="lg:col-span-5 rounded-lg bg-surface-container-low border border-outline-variant p-6 flex flex-col gap-4">
			<h2 class="font-title text-title-md text-on-surface border-b border-outline-variant pb-3"><?php esc_html_e( 'Payment & Summary', 'vanaveda' ); ?></h2>
			<dl class="flex flex-col gap-2.5">
				<?php foreach ( $order->get_order_item_totals() as $key => $total ) : ?>
					<div class="flex justify-between gap-2 <?php echo 'order_total' === $key ? 'border-t border-outline-variant pt-3 mt-1 font-bold text-on-surface' : 'text-on-surface-variant'; ?>">
						<dt class="font-body text-body-md"><?php echo esc_html( $total['label'] ); ?></dt>
						<dd class="font-label text-label-md tabular-nums"><?php echo wp_kses_post( $total['value'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</section>
	</div>
</div>
<?php
