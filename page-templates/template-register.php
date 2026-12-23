<?php
/**
 * Template Name: Customer Registration
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$reg_error   = '';
$reg_success = false;

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['vv_register_submit'] ) ) {
	if ( ! isset( $_POST['vv_reg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vv_reg_nonce'] ) ), 'vanaveda_register' ) ) {
		$reg_error = __( 'Security verification failed. Please reload and try again.', 'vanaveda' );
	} else {
		$full_name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
		$mobile    = sanitize_text_field( wp_unslash( $_POST['mobile'] ?? '' ) );
		$email     = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$pw        = (string) ( $_POST['password'] ?? '' );
		$cpw       = (string) ( $_POST['confirm_password'] ?? '' );
		$terms     = ! empty( $_POST['terms'] );

		if ( strlen( $full_name ) < 2 || ! is_email( $email ) || strlen( $pw ) < 6 || $pw !== $cpw || ! $terms ) {
			$reg_error = __( 'Please verify your name, valid email, matching password (min 6 chars), and terms acceptance.', 'vanaveda' );
		} elseif ( function_exists( 'wc_create_new_customer' ) ) {
			$user_id = wc_create_new_customer( $email, '', $pw );
			if ( is_wp_error( $user_id ) ) {
				$reg_error = $user_id->get_error_message();
			} else {
				$parts = explode( ' ', $full_name, 2 );
				wp_update_user(
					array(
						'ID'           => $user_id,
						'first_name'   => $parts[0],
						'last_name'    => $parts[1] ?? '',
						'display_name' => $full_name,
					)
				);
				update_user_meta( $user_id, 'billing_first_name', $parts[0] );
				update_user_meta( $user_id, 'billing_last_name', $parts[1] ?? '' );
				update_user_meta( $user_id, 'billing_phone', $mobile );
				if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
					wc_set_customer_auth_cookie( $user_id );
				}
				$reg_success = true;
			}
		}
	}
}

get_header();
?>
<main id="main-content" class="flex-1 flex items-center justify-center px-4 lg:px-6 py-10 lg:py-14">
	<div class="w-full max-w-md flex flex-col gap-6">
		<div class="text-center flex flex-col gap-1.5">
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Create Account', 'vanaveda' ); ?></h1>
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'Save addresses, track orders, and manage your Ayurvedic wishlist.', 'vanaveda' ); ?></p>
		</div>

		<?php if ( $reg_success ) : ?>
			<div class="rounded-md bg-surface-container border border-primary p-5 text-center flex flex-col gap-3">
				<h2 class="font-title text-title-lg text-primary"><?php esc_html_e( 'Account Created Successfully', 'vanaveda' ); ?></h2>
				<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( sprintf( __( 'Your %s customer account is ready.', 'vanaveda' ), vanaveda_get_brand_name() ) ); ?></p>
				<a href="<?php echo esc_url( vanaveda_account_url() ); ?>" class="min-h-[44px] px-5 py-2.5 rounded bg-primary text-on-primary font-label text-label-lg inline-flex items-center justify-center"><?php esc_html_e( 'Go to My Account', 'vanaveda' ); ?></a>
			</div>
		<?php else : ?>
			<?php if ( $reg_error ) : ?>
				<div role="alert" class="rounded-md bg-error-container border border-error p-3.5 font-label text-label-md text-on-error-container"><?php echo wp_kses_post( $reg_error ); ?></div>
			<?php endif; ?>

			<form method="post" class="flex flex-col gap-4">
				<div class="flex flex-col gap-1.5">
					<label for="reg-name" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Full Name', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input id="reg-name" name="full_name" type="text" required class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md">
				</div>

				<div class="flex flex-col gap-1.5">
					<label for="reg-mobile" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<div class="flex gap-2">
						<span class="min-h-[44px] px-3 rounded bg-surface border border-outline-variant flex items-center font-label text-label-md text-on-surface-variant">+91</span>
						<input id="reg-mobile" name="mobile" type="tel" maxlength="10" required class="min-w-0 flex-1 min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md tabular-nums">
					</div>
				</div>

				<div class="flex flex-col gap-1.5">
					<label for="reg-email" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Email Address', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input id="reg-email" name="email" type="email" required class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md">
				</div>

				<div class="flex flex-col gap-1.5">
					<label for="reg-pw" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Password', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input id="reg-pw" name="password" type="password" minlength="6" required class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md">
				</div>

				<div class="flex flex-col gap-1.5">
					<label for="reg-cpw" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Confirm Password', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<input id="reg-cpw" name="confirm_password" type="password" minlength="6" required class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md">
				</div>

				<label class="flex items-start gap-2.5 cursor-pointer">
					<input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded text-primary focus:ring-primary">
					<span class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'I accept the Terms & Conditions and Privacy Policy.', 'vanaveda' ); ?></span>
				</label>

				<?php wp_nonce_field( 'vanaveda_register', 'vv_reg_nonce' ); ?>
				<button type="submit" name="vv_register_submit" value="1" class="w-full min-h-[44px] px-5 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg"><?php esc_html_e( 'Create Account', 'vanaveda' ); ?></button>
			</form>
		<?php endif; ?>

		<div class="border-t border-outline-variant pt-4 text-center">
			<p class="font-body text-body-md text-on-surface-variant">
				<?php esc_html_e( 'Already have an account?', 'vanaveda' ); ?>
				<a href="<?php echo esc_url( vanaveda_account_url() ); ?>" class="font-label text-label-lg text-primary hover:underline"><?php esc_html_e( 'Sign In', 'vanaveda' ); ?></a>
			</p>
		</div>
	</div>
</main>
<?php get_footer();
