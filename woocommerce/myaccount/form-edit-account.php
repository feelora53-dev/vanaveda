<?php
/**
 * WooCommerce My Profile / Edit Account Template (Stitch Desktop & Mobile Parity).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$phone         = get_user_meta( $user->ID, 'billing_phone', true );
$clean_mob10   = strlen( preg_replace( '/\D+/', '', (string) $phone ) ) >= 10 ? substr( preg_replace( '/\D+/', '', (string) $phone ), -10 ) : '';
$display_val   = $user->display_name;
if ( 0 === strpos( (string) $display_val, 'vv_' ) ) {
	$full_n      = trim( $user->first_name . ' ' . $user->last_name );
	$display_val = '' !== $full_n ? $full_n : ( $clean_mob10 ? '+91 ' . $clean_mob10 : '' );
}
$is_synth_mail = false !== strpos( (string) $user->user_email, '@phone.namoayurveda.local' );
$email_val     = $is_synth_mail ? '' : $user->user_email;
?>
<div class="flex flex-col gap-8">
	<div class="flex flex-col gap-6">
		<div class="flex flex-wrap items-center justify-between gap-4 border-b border-outline-variant pb-4">
			<div>
				<h1 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface"><?php esc_html_e( 'My Profile', 'vanaveda' ); ?></h1>
				<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'Manage your personal contact information and account password.', 'vanaveda' ); ?></p>
			</div>
			<button id="vv-edit-profile-btn" type="button" class="vv-min-btn vv-min-btn-outline inline-flex items-center gap-1.5">
				<?php echo vanaveda_icon( 'edit', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'Edit Profile', 'vanaveda' ); ?></span>
			</button>
		</div>

		<form class="woocommerce-EditAccountForm edit-account flex flex-col gap-5" action="" method="post">
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div class="flex flex-col gap-1.5">
					<label for="account_first_name" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'First Name', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input type="text" name="account_first_name" id="account_first_name" value="<?php echo esc_attr( $user->first_name ); ?>" class="vv-profile-input vv-min-input w-full">
				</div>
				<div class="flex flex-col gap-1.5">
					<label for="account_last_name" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Last Name', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input type="text" name="account_last_name" id="account_last_name" value="<?php echo esc_attr( $user->last_name ); ?>" class="vv-profile-input vv-min-input w-full">
				</div>
				<div class="flex flex-col gap-1.5">
					<label for="account_display_name" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Display Name', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input type="text" name="account_display_name" id="account_display_name" value="<?php echo esc_attr( $display_val ); ?>" class="vv-profile-input vv-min-input w-full">
				</div>
				<div class="flex flex-col gap-1.5">
					<label for="account_email" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Email Address', 'vanaveda' ); ?></label>
					<input type="email" name="account_email" id="account_email" value="<?php echo esc_attr( $email_val ); ?>" placeholder="<?php esc_attr_e( 'Add your email address (optional)', 'vanaveda' ); ?>" class="vv-profile-input vv-min-input w-full">
				</div>
				<div class="sm:col-span-2 flex flex-col gap-1.5">
					<label for="vv_account_phone" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?></label>
					<input type="tel" id="vv_account_phone" value="<?php echo esc_attr( $phone ); ?>" readonly class="vv-min-input w-full bg-surface-container/60 text-on-surface-variant tabular-nums">
				</div>
			</div>

			<fieldset class="border-t border-outline-variant pt-5 flex flex-col gap-4">
				<legend class="font-title text-title-md text-on-surface mb-2"><?php esc_html_e( 'Password Change (Optional)', 'vanaveda' ); ?></legend>
				<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
					<div class="flex flex-col gap-1.5">
						<label for="password_current" class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'Current Password', 'vanaveda' ); ?></label>
						<input type="password" name="password_current" id="password_current" autocomplete="off" class="vv-min-input w-full">
					</div>
					<div class="flex flex-col gap-1.5">
						<label for="password_1" class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'New Password', 'vanaveda' ); ?></label>
						<input type="password" name="password_1" id="password_1" autocomplete="off" class="vv-min-input w-full">
					</div>
					<div class="flex flex-col gap-1.5">
						<label for="password_2" class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'Confirm New Password', 'vanaveda' ); ?></label>
						<input type="password" name="password_2" id="password_2" autocomplete="off" class="vv-min-input w-full">
					</div>
				</div>
			</fieldset>

			<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
			<input type="hidden" name="action" value="save_account_details">
			<div class="flex items-center gap-3">
				<button type="submit" name="save_account_details" value="<?php esc_attr_e( 'Save Changes', 'vanaveda' ); ?>" class="vv-min-btn vv-min-btn-primary">
					<?php esc_html_e( 'Save Changes', 'vanaveda' ); ?>
				</button>
			</div>
		</form>
	</div>

	<div class="border-t border-outline-variant pt-5 flex items-start gap-3">
		<?php echo vanaveda_icon( 'verified_user', 'text-[22px] text-primary shrink-0 mt-0.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div>
			<h2 class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'Account Security Information', 'vanaveda' ); ?></h2>
			<p class="font-body text-body-md text-on-surface-variant mt-0.5"><?php esc_html_e( 'Your profile updates are protected with authenticated WordPress session checks.', 'vanaveda' ); ?></p>
		</div>
	</div>
</div>
<?php
