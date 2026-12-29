<?php
/**
 * Clean Single-Panel Mobile OTP Login Modal (Auto-Send + WebOTP Autofill + Auto-Verify).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
	return;
}

$brand_name = vanaveda_get_brand_name();
?>
<div id="vv-auth-modal" hidden class="vv-auth-modal" role="dialog" aria-modal="true" aria-labelledby="vv-auth-title">
	<div class="vv-auth-overlay" data-auth-close></div>
	<div class="vv-auth-dialog" role="document">
		<div class="vv-auth-panel">
			<button type="button" class="vv-auth-close" data-auth-close aria-label="<?php esc_attr_e( 'Close login popup', 'vanaveda' ); ?>">
				<?php echo vanaveda_icon( 'close', 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<div class="vv-auth-mini-brand">
				<?php echo vanaveda_brand_mark( 'w-9 h-9', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="vv-auth-mini-brand-name"><?php echo esc_html( $brand_name ); ?></span>
			</div>

			<div class="vv-auth-heading">
				<h3 id="vv-auth-title" class="vv-auth-title" data-auth-title><?php esc_html_e( 'Login with Mobile OTP', 'vanaveda' ); ?></h3>
				<p class="vv-auth-subtitle" data-auth-subtitle><?php esc_html_e( 'Enter your 10-digit mobile number and click Continue to receive OTP.', 'vanaveda' ); ?></p>
			</div>

			<div id="vv-auth-pane-login" class="vv-auth-pane">
				<div id="vv-login-error" hidden role="alert" class="vv-auth-alert"></div>

				<form id="vv-modal-otp-form" class="vv-auth-form" method="post" novalidate>
					<div class="vv-auth-field">
						<div class="vv-auth-label-row">
							<label id="vv-otp-id-label" for="vv-otp-mobile" class="vv-auth-label"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?></label>
							<button type="button" id="vv-otp-change-btn" hidden class="vv-auth-link"><?php esc_html_e( 'Change', 'vanaveda' ); ?></button>
						</div>
						<div class="vv-auth-phone-row">
							<span id="vv-otp-prefix" class="vv-auth-prefix">+91</span>
							<input id="vv-otp-mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="<?php esc_attr_e( 'Enter 10-digit mobile number', 'vanaveda' ); ?>" class="vv-auth-input tabular-nums" autocomplete="tel-national" required>
							<span id="vv-otp-sending-badge" hidden class="vv-auth-status-pill"><?php esc_html_e( 'Sending...', 'vanaveda' ); ?></span>
						</div>
					</div>

					<div id="vv-otp-code-wrap" hidden class="vv-auth-field">
						<div class="vv-auth-label-row">
							<label for="vv-otp-code" class="vv-auth-label"><?php esc_html_e( 'Enter 6-Digit OTP', 'vanaveda' ); ?></label>
							<button type="button" id="vv-modal-resend-otp" class="vv-auth-link" disabled></button>
						</div>
						<div class="vv-auth-phone-row">
							<input id="vv-otp-code" type="text" inputmode="numeric" maxlength="6" placeholder="<?php esc_attr_e( '• • • • • •', 'vanaveda' ); ?>" class="vv-auth-input vv-otp-code-input tabular-nums" autocomplete="one-time-code" required>
							<span id="vv-otp-verifying-badge" hidden class="vv-auth-status-pill is-solid"><?php esc_html_e( 'Verifying...', 'vanaveda' ); ?></span>
						</div>
					</div>

					<p id="vv-otp-msg" hidden class="vv-auth-otp-msg"></p>

					<button type="submit" id="vv-otp-submit-btn" class="vv-auth-submit">
						<span><?php esc_html_e( 'Continue', 'vanaveda' ); ?></span>
						<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</form>
			</div>

			<p class="vv-auth-privacy">
				<?php echo vanaveda_icon( 'lock', 'text-[15px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( sprintf( __( '%s will never ask for your OTP over phone or WhatsApp.', 'vanaveda' ), $brand_name ) ); ?></span>
			</p>
		</div>
	</div>
</div>
