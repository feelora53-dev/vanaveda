<?php
/**
 * WooCommerce Lost Password / OTP Password Recovery Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="flex-1 flex items-center justify-center px-4 lg:px-6 py-10 lg:py-14">
	<div class="w-full max-w-md flex flex-col gap-6">
		<div class="text-center flex flex-col gap-1.5">
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Forgot Password', 'vanaveda' ); ?></h1>
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'Enter your registered email or username to receive a secure password reset link.', 'vanaveda' ); ?></p>
		</div>

		<?php wc_print_notices(); ?>

		<form method="post" class="woocommerce-ResetPassword lost_reset_password flex flex-col gap-4">
			<div class="flex flex-col gap-1.5">
				<label for="user_login" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Username or Email Address', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md focus:border-primary focus:ring-1 focus:ring-primary" type="text" name="user_login" id="user_login" autocomplete="username" required>
			</div>

			<?php do_action( 'woocommerce_lostpassword_form' ); ?>
			<input type="hidden" name="wc_reset_password" value="true">
			<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>

			<button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg">
				<?php esc_html_e( 'Send Password Reset Link', 'vanaveda' ); ?>
			</button>
		</form>

		<div class="border-t border-outline-variant pt-4 text-center">
			<a href="<?php echo esc_url( vanaveda_account_url() ); ?>" class="font-label text-label-md text-primary hover:underline inline-flex items-center gap-1">
				<?php echo vanaveda_icon( 'arrow_back', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'Back to Sign In', 'vanaveda' ); ?></span>
			</a>
		</div>
	</div>
</main>
<?php
