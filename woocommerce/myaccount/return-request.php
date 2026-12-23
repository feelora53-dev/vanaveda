<?php
/**
 * Cancellation & Return Request Endpoint Template (myaccount/return-request.php).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$order_id     = isset( $order_id ) ? absint( $order_id ) : 0;
$current_uid  = get_current_user_id();
$order        = $order_id && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
$submitted_id = isset( $_GET['submitted'] ) ? absint( $_GET['submitted'] ) : 0;

if ( ! $order || (int) $order->get_customer_id() !== $current_uid ) {
	$orders = function_exists( 'wc_get_orders' ) ? wc_get_orders( array( 'customer_id' => $current_uid, 'limit' => 5 ) ) : array();
	if ( ! empty( $orders ) ) {
		$order = $orders[0];
		$order_id = $order->get_id();
	}
}
?>
<div class="flex flex-col gap-6">
	<div>
		<h1 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface"><?php esc_html_e( 'Cancellation & Return Request', 'vanaveda' ); ?></h1>
		<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Select items from your order and provide a reason for cancellation, return, or damaged-item replacement.', 'vanaveda' ); ?></p>
	</div>

	<?php if ( $submitted_id ) : ?>
		<section id="request-status-panel" class="rounded-lg bg-surface-container border border-primary p-6 flex items-start gap-3">
			<?php echo vanaveda_icon( 'check_circle', 'text-[24px] text-primary shrink-0 mt-0.5', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div>
				<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'Request Submitted — Under Review', 'vanaveda' ); ?></h2>
				<p class="font-body text-body-md text-on-surface-variant mt-1">
					<?php echo esc_html( sprintf( __( 'Reference #%d has been logged for our support team. Updates will be sent to your registered email.', 'vanaveda' ), $submitted_id ) ); ?>
				</p>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $order ) : ?>
		<form method="post" enctype="multipart/form-data" class="border-t border-outline-variant pt-6 flex flex-col gap-6">
			<div class="flex items-center justify-between border-b border-outline-variant pb-3">
				<h2 class="font-title text-title-lg text-on-surface tabular-nums"><?php echo esc_html( sprintf( __( 'Order #%s', 'vanaveda' ), $order->get_order_number() ) ); ?></h2>
				<span class="font-label text-label-sm bg-surface-container text-primary px-2.5 py-1 rounded-full"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span>
			</div>

			<!-- Select Items -->
			<div class="flex flex-col gap-3">
				<span class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Select Items Included in Request', 'vanaveda' ); ?></span>
				<?php foreach ( $order->get_items() as $item_id => $item ) : ?>
					<label class="flex items-center justify-between gap-3 p-3.5 rounded-md border border-outline-variant bg-surface cursor-pointer">
						<span class="flex items-center gap-3">
							<input type="checkbox" name="items[]" value="<?php echo esc_attr( $item_id ); ?>" checked class="rounded text-primary focus:ring-primary">
							<span class="font-title text-title-sm text-on-surface"><?php echo esc_html( $item->get_name() ); ?></span>
						</span>
						<span class="font-label text-label-sm text-on-surface-variant tabular-nums"><?php echo esc_html( sprintf( __( 'Qty: %d', 'vanaveda' ), $item->get_quantity() ) ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>

			<!-- Request Type -->
			<div class="flex flex-col gap-2">
				<span class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Request Type', 'vanaveda' ); ?></span>
				<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
					<label class="p-3.5 rounded-md border border-outline-variant bg-surface flex items-center gap-2.5 cursor-pointer">
						<input type="radio" name="request_type" value="cancel" class="text-primary focus:ring-primary">
						<span class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Cancel Order', 'vanaveda' ); ?></span>
					</label>
					<label class="p-3.5 rounded-md border border-outline-variant bg-surface flex items-center gap-2.5 cursor-pointer">
						<input type="radio" name="request_type" value="return" checked class="text-primary focus:ring-primary">
						<span class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Return & Refund', 'vanaveda' ); ?></span>
					</label>
					<label class="p-3.5 rounded-md border border-outline-variant bg-surface flex items-center gap-2.5 cursor-pointer">
						<input type="radio" name="request_type" value="replacement" class="text-primary focus:ring-primary">
						<span class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Replacement', 'vanaveda' ); ?></span>
					</label>
				</div>
			</div>

			<div class="flex flex-col gap-1.5">
				<label for="vv_reason" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Reason', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<select id="vv_reason" name="reason" required class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md">
					<option value="Damaged / leaking bottle"><?php esc_html_e( 'Damaged or leaking bottle on arrival', 'vanaveda' ); ?></option>
					<option value="Wrong item delivered"><?php esc_html_e( 'Incorrect product or pack size delivered', 'vanaveda' ); ?></option>
					<option value="Ordered by mistake"><?php esc_html_e( 'Ordered by mistake (unopened)', 'vanaveda' ); ?></option>
					<option value="Delayed dispatch"><?php esc_html_e( 'Dispatch delayed / no longer needed', 'vanaveda' ); ?></option>
				</select>
			</div>

			<div class="flex flex-col gap-1.5">
				<label for="vv_explanation" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Additional Explanation', 'vanaveda' ); ?></label>
				<textarea id="vv_explanation" name="explanation" rows="3" placeholder="<?php esc_attr_e( 'Describe the issue clearly...', 'vanaveda' ); ?>" class="w-full px-3.5 py-2.5 rounded bg-surface border border-outline-variant font-body text-body-md"></textarea>
			</div>

			<div class="flex flex-col gap-1.5">
				<label for="damage_photos" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Upload Photos (Optional, JPG/PNG/WEBP, max 5MB)', 'vanaveda' ); ?></label>
				<input id="damage_photos" name="damage_photos[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple class="font-body text-body-md text-on-surface-variant">
			</div>

			<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
			<?php wp_nonce_field( 'vanaveda_submit_return', 'vv_return_nonce' ); ?>
			<button type="submit" name="vv_return_submit" value="1" class="min-h-[44px] px-6 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg w-fit">
				<?php esc_html_e( 'Submit Request', 'vanaveda' ); ?>
			</button>
		</form>
	<?php else : ?>
		<div class="rounded-lg bg-surface-container-low border border-outline-variant p-8 text-center">
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'No eligible orders found in your account.', 'vanaveda' ); ?></p>
		</div>
	<?php endif; ?>
</div>
<?php
