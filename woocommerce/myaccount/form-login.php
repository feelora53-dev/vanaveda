<?php
/**
 * WooCommerce Customer Login Template (Password + Mobile OTP Tabs).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$register_url = vanaveda_get_page_url( 'page-templates/template-register.php', 'register' );
?>
<main id="main-content" class="flex-1 flex items-center justify-center px-4 lg:px-6 py-10 lg:py-14">
	<div class="w-full max-w-md flex flex-col gap-6">
		<div class="text-center flex flex-col gap-1.5">
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Sign In', 'vanaveda' ); ?></h1>
			<p class="font-body text-body-md text-on-surface-variant text-pretty"><?php esc_html_e( 'Access your orders, saved wishlist, and Ayurvedic wellness routine.', 'vanaveda' ); ?></p>
		</div>

		<?php wc_print_notices(); ?>

		<!-- Auth Mode Switcher -->
		<div role="tablist" aria-label="<?php esc_attr_e( 'Sign in method', 'vanaveda' ); ?>" class="grid grid-cols-2 gap-1.5 p-1 rounded-md bg-surface border border-outline-variant">
			<button type="button" role="tab" aria-selected="true" data-auth-tab="password" class="min-h-10 rounded bg-primary text-on-primary font-label text-label-md">
				<?php esc_html_e( 'Password Login', 'vanaveda' ); ?>
			</button>
			<button type="button" role="tab" aria-selected="false" data-auth-tab="otp" class="min-h-10 rounded text-on-surface-variant hover:text-on-surface font-label text-label-md">
				<?php esc_html_e( 'Mobile OTP Login', 'vanaveda' ); ?>
			</button>
		</div>

		<div id="login-error-banner" hidden role="alert" class="rounded-md bg-error-container border border-error p-3.5 flex items-start gap-2.5">
			<?php echo vanaveda_icon( 'error', 'text-[20px] text-error shrink-0 mt-0.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<p id="login-error-text" class="font-label text-label-md text-on-error-container"><?php esc_html_e( 'Please check your login details.', 'vanaveda' ); ?></p>
		</div>

		<!-- PASSWORD LOGIN FORM -->
		<form id="password-login-form" class="woocommerce-form woocommerce-form-login login flex flex-col gap-4" method="post">
			<div class="flex flex-col gap-1.5">
				<label for="username" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Email Address or Username', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<input id="username" name="username" type="text" autocomplete="username" required value="<?php echo ! empty( $_POST['username'] ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" placeholder="<?php esc_attr_e( 'name@domain.in', 'vanaveda' ); ?>" class="w-full min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md focus:border-primary focus:ring-1 focus:ring-primary">
			</div>

			<div class="flex flex-col gap-1.5">
				<div class="flex items-center justify-between gap-2">
					<label for="password" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Password', 'vanaveda' ); ?> <span class="text-error">*</span></label>
					<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="font-label text-label-sm text-primary hover:underline"><?php esc_html_e( 'Forgot Password?', 'vanaveda' ); ?></a>
				</div>
				<div class="relative flex items-center">
					<input id="password" name="password" type="password" autocomplete="current-password" required placeholder="<?php esc_attr_e( 'Enter password', 'vanaveda' ); ?>" class="w-full min-h-[44px] pl-3.5 pr-12 py-2 rounded bg-surface border border-outline-variant font-body text-body-md focus:border-primary focus:ring-1 focus:ring-primary">
					<button id="toggle-password-btn" type="button" aria-label="<?php esc_attr_e( 'Show password', 'vanaveda' ); ?>" aria-pressed="false" class="absolute right-1.5 w-9 h-9 rounded flex items-center justify-center text-on-surface-variant hover:text-on-surface">
						<?php echo vanaveda_icon( 'visibility', 'text-[20px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</div>
			</div>

			<label class="inline-flex items-center gap-2 cursor-pointer">
				<input name="rememberme" type="checkbox" id="rememberme" value="forever" class="rounded text-primary focus:ring-primary">
				<span class="font-body text-body-md text-on-surface"><?php esc_html_e( 'Remember me on this device', 'vanaveda' ); ?></span>
			</label>

			<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
			<button type="submit" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>" class="w-full min-h-[44px] px-5 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg inline-flex items-center justify-center gap-2 mt-1">
				<span><?php echo esc_html( sprintf( __( 'Sign In to %s', 'vanaveda' ), vanaveda_get_brand_name() ) ); ?></span>
				<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</form>

		<!-- OTP LOGIN FORM -->
		<form id="otp-login-form" hidden class="flex flex-col gap-4" novalidate>
			<div class="flex flex-col gap-1.5">
				<label for="otp-login-mobile" class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Registered Mobile Number', 'vanaveda' ); ?> <span class="text-error">*</span></label>
				<div class="flex gap-2">
					<span class="min-h-[44px] px-3 rounded bg-surface border border-outline-variant flex items-center font-label text-label-md text-on-surface-variant tabular-nums shrink-0">+91</span>
					<input id="otp-login-mobile" type="tel" maxlength="10" placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="min-w-0 flex-1 min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-body text-body-md tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
				</div>
			</div>

			<div class="flex flex-col gap-1.5">
				<label for="otp-login-code" class="font-label text-label-md text-on-surface"><?php esc_html_e( '6-Digit OTP', 'vanaveda' ); ?></label>
				<div class="flex gap-2">
					<input id="otp-login-code" type="text" maxlength="6" placeholder="<?php esc_attr_e( 'Enter OTP', 'vanaveda' ); ?>" class="min-w-0 flex-1 min-h-[44px] px-3.5 py-2 rounded bg-surface border border-outline-variant font-label text-label-lg tracking-widest tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
					<button id="login-send-otp-btn" type="button" class="shrink-0 min-h-[44px] px-4 py-2 rounded border border-primary text-primary hover:bg-surface-container font-label text-label-md"><?php esc_html_e( 'Send OTP', 'vanaveda' ); ?></button>
				</div>
			</div>

			<button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg inline-flex items-center justify-center gap-2 mt-1">
				<span><?php esc_html_e( 'Verify & Sign In', 'vanaveda' ); ?></span>
			</button>
		</form>

		<div class="border-t border-outline-variant pt-5 text-center">
			<p class="font-body text-body-md text-on-surface-variant">
				<?php echo esc_html( sprintf( __( 'New to %s?', 'vanaveda' ), vanaveda_get_brand_name() ) ); ?>
				<a href="<?php echo esc_url( $register_url ); ?>" class="font-label text-label-lg text-primary hover:underline"><?php esc_html_e( 'Create an Account', 'vanaveda' ); ?></a>
			</p>
		</div>

		<div class="rounded-md bg-surface-container border border-outline-variant p-3.5 flex items-start gap-2.5">
			<?php echo vanaveda_icon( 'verified_user', 'text-[20px] text-primary shrink-0 mt-0.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<p class="font-label text-label-sm text-on-surface-variant text-pretty">
				<?php echo esc_html( sprintf( __( 'Protected by encrypted transport. %s will never ask for your password or OTP over phone or WhatsApp.', 'vanaveda' ), vanaveda_get_brand_name() ) ); ?>
			</p>
		</div>
	</div>
</main>
<?php
