<?php
/**
 * WooCommerce Saved Addresses Template (Multi-Address Book + Empty State + Add Form).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$uid       = get_current_user_id();
$addresses = vanaveda_get_saved_addresses( $uid );
$states    = function_exists( 'WC' ) ? WC()->countries->get_states( 'IN' ) : array();
?>
<div class="flex flex-col gap-6">
	<div class="flex flex-wrap items-center justify-between gap-4">
		<div>
			<h1 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface"><?php esc_html_e( 'Saved Addresses', 'vanaveda' ); ?></h1>
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'Manage home, work, and family delivery addresses for faster checkout.', 'vanaveda' ); ?></p>
		</div>
	</div>

	<?php if ( ! empty( $addresses ) ) : ?>
		<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
			<?php foreach ( $addresses as $sa ) : ?>
				<article class="border-t-2 <?php echo ! empty( $sa['default'] ) ? 'border-primary' : 'border-outline-variant'; ?> pt-4 pb-2 flex flex-col justify-between gap-4">
					<div class="flex flex-col gap-1.5">
						<div class="flex items-center justify-between gap-2">
							<span class="font-title text-title-md text-on-surface"><?php echo esc_html( $sa['name'] ); ?></span>
							<span class="font-label text-label-sm bg-surface-container text-primary px-2.5 py-0.5 rounded-full"><?php echo esc_html( $sa['label'] ); ?></span>
						</div>
						<p class="font-body text-body-md text-on-surface-variant">
							<?php echo esc_html( trim( $sa['address'] . ', ' . $sa['city'] . ', ' . $sa['state'] . ' — ' . $sa['postcode'] ) ); ?>
						</p>
						<?php if ( ! empty( $sa['phone'] ) ) : ?>
							<span class="font-label text-label-sm text-on-surface-variant tabular-nums"><?php echo esc_html( __( 'Mobile: ', 'vanaveda' ) . $sa['phone'] ); ?></span>
						<?php endif; ?>
					</div>
					<form method="post" class="pt-3 border-t border-outline-variant flex justify-end">
						<?php wp_nonce_field( 'vanaveda_address_book', 'vv_address_nonce' ); ?>
						<input type="hidden" name="vv_address_action" value="delete">
						<input type="hidden" name="addr_id" value="<?php echo esc_attr( $sa['id'] ); ?>">
						<button type="submit" class="font-label text-label-sm text-error hover:underline inline-flex items-center gap-1">
							<?php echo vanaveda_icon( 'delete', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'Remove', 'vanaveda' ); ?></span>
						</button>
					</form>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="py-8 text-center border-t border-b border-outline-variant">
			<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'No Saved Addresses Yet', 'vanaveda' ); ?></h2>
			<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Add your delivery address below so it appears automatically during checkout.', 'vanaveda' ); ?></p>
		</div>
	<?php endif; ?>

	<!-- Add New Address Form -->
	<section class="border-t border-outline-variant pt-6 flex flex-col gap-5">
		<h2 class="font-headline text-headline-sm text-on-surface"><?php esc_html_e( 'Add New Address', 'vanaveda' ); ?></h2>
		<form method="post" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
			<div class="flex flex-col gap-1.5">
				<label for="addr_name" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Recipient Full Name', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input id="addr_name" name="addr_name" type="text" required class="vv-min-input w-full">
			</div>
			<div class="flex flex-col gap-1.5">
				<label for="addr_phone" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input id="addr_phone" name="addr_phone" type="tel" required class="vv-min-input w-full tabular-nums">
			</div>
			<div class="sm:col-span-2 flex flex-col gap-1.5">
				<label for="addr_street" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Flat / House No., Building, Street', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input id="addr_street" name="addr_street" type="text" required class="vv-min-input w-full">
			</div>
			<div class="flex flex-col gap-1.5">
				<label for="addr_city" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'City / Town', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input id="addr_city" name="addr_city" type="text" required class="vv-min-input w-full">
			</div>
			<div class="flex flex-col gap-1.5">
				<label for="addr_postcode" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'PIN Code', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input id="addr_postcode" name="addr_postcode" type="text" maxlength="6" required class="vv-min-input w-full tabular-nums">
			</div>
			<div class="flex flex-col gap-1.5">
				<label for="addr_state" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'State', 'vanaveda' ); ?></label>
				<select id="addr_state" name="addr_state" class="vv-min-input w-full">
					<?php if ( is_array( $states ) ) :
						foreach ( $states as $code => $sname ) : ?>
							<option value="<?php echo esc_attr( $sname ); ?>"><?php echo esc_html( $sname ); ?></option>
						<?php endforeach;
					endif; ?>
				</select>
			</div>
			<div class="flex flex-col gap-1.5">
				<span class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Address Label', 'vanaveda' ); ?></span>
				<div class="flex items-center gap-4 min-h-[44px]">
					<label class="inline-flex items-center gap-2"><input type="radio" name="addr_label" value="Home" checked class="text-primary focus:ring-primary"><span><?php esc_html_e( 'Home', 'vanaveda' ); ?></span></label>
					<label class="inline-flex items-center gap-2"><input type="radio" name="addr_label" value="Work" class="text-primary focus:ring-primary"><span><?php esc_html_e( 'Work', 'vanaveda' ); ?></span></label>
				</div>
			</div>
			<div class="sm:col-span-2 flex items-center justify-between gap-4 pt-2">
				<label class="inline-flex items-center gap-2 cursor-pointer">
					<input type="checkbox" name="addr_default" value="1" class="rounded text-primary focus:ring-primary">
					<span class="font-body text-body-md text-on-surface"><?php esc_html_e( 'Set as default delivery address', 'vanaveda' ); ?></span>
				</label>
				<?php wp_nonce_field( 'vanaveda_address_book', 'vv_address_nonce' ); ?>
				<input type="hidden" name="vv_address_action" value="add">
				<button type="submit" class="min-h-[44px] px-6 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg"><?php esc_html_e( 'Save Address', 'vanaveda' ); ?></button>
			</div>
		</form>
	</section>
</div>
<?php
