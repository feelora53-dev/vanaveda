<?php
/**
 * Krishna-inspired split Login / Register popup.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
	return;
}

$brand_name = vanaveda_get_brand_name();
$tagline    = vanaveda_get_tagline();
if ( '' === $tagline ) {
	$tagline = __( 'Ayurveda & healthy solutions for a healthy you', 'vanaveda' );
}
$privacy_url = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
$terms_url   = vanaveda_get_page_link_if_exists( 'terms-and-conditions' );
if ( ! $terms_url ) {
	$terms_url = vanaveda_get_page_link_if_exists( 'terms' );
}
?>
<div id="vv-auth-modal" hidden class="vv-auth-modal" role="dialog" aria-modal="true" aria-labelledby="vv-auth-title">
	<div class="vv-auth-overlay" data-auth-close></div>
	<div class="vv-auth-dialog" role="document">
		<aside class="vv-auth-brand">
			<div class="vv-auth-brand-top">
				<div class="vv-auth-logo-row">
					<?php echo vanaveda_brand_mark( 'w-11 h-11', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="vv-auth-logo-text">
						<span class="vv-auth-logo-name"><?php echo esc_html( $brand_name ); ?></span>
						<span class="vv-auth-logo-sub"><?php esc_html_e( 'Ayurveda & Wellness', 'vanaveda' ); ?></span>
					</div>
				</div>
				<h2 class="vv-auth-brand-title"><?php echo esc_html( $tagline ); ?></h2>
				<p class="vv-auth-brand-desc"><?php esc_html_e( 'Sign in to unlock exclusive savings, faster checkout and order tracking.', 'vanaveda' ); ?></p>
			</div>

			<ul class="vv-auth-benefits">
				<li>
					<span class="vv-auth-benefit-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></span>
					<span><?php esc_html_e( 'Exclusive offers & early access to new launches', 'vanaveda' ); ?></span>
				</li>
				<li>
					<span class="vv-auth-benefit-icon"><?php echo vanaveda_icon( 'package_2', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span><?php esc_html_e( 'Track orders & save delivery addresses', 'vanaveda' ); ?></span>
				</li>
				<li>
					<span class="vv-auth-benefit-icon"><?php echo vanaveda_icon( 'spa', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span><?php esc_html_e( 'Personalised Ayurvedic wellness recommendations', 'vanaveda' ); ?></span>
				</li>
			</ul>

			<div class="vv-auth-brand-foot">
				<?php echo vanaveda_icon( 'verified_user', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( '100% Ayurvedic · Secure & Private', 'vanaveda' ); ?></span>
			</div>
		</aside>

		<div class="vv-auth-panel">
			<button type="button" class="vv-auth-close" data-auth-close aria-label="<?php esc_attr_e( 'Close login popup', 'vanaveda' ); ?>">
				<?php echo vanaveda_icon( 'close', 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<div class="vv-auth-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account access', 'vanaveda' ); ?>">
				<button type="button" role="tab" id="vv-auth-tab-login" aria-selected="true" aria-controls="vv-auth-pane-login" class="vv-auth-tab is-active" data-auth-mode="login">
					<?php esc_html_e( 'Login', 'vanaveda' ); ?>
				</button>
				<button type="button" role="tab" id="vv-auth-tab-register" aria-selected="false" aria-controls="vv-auth-pane-register" class="vv-auth-tab" data-auth-mode="register">
					<?php esc_html_e( 'Register', 'vanaveda' ); ?>
				</button>
			</div>

			<div class="vv-auth-heading">
				<h3 id="vv-auth-title" class="vv-auth-title" data-auth-title><?php esc_html_e( 'Unlock Maximum Savings', 'vanaveda' ); ?></h3>
				<p class="vv-auth-subtitle" data-auth-subtitle><?php esc_html_e( 'Log in to your account to continue shopping.', 'vanaveda' ); ?></p>
			</div>

			<!-- LOGIN PANE -->
			<div id="vv-auth-pane-login" role="tabpanel" aria-labelledby="vv-auth-tab-login" class="vv-auth-pane">
				<div id="vv-login-error" hidden role="alert" class="vv-auth-alert"></div>

				<form id="vv-modal-pw-form" class="vv-auth-form" method="post" novalidate>
					<div class="vv-auth-field">
						<label for="vv-login-username" class="vv-auth-label"><?php esc_html_e( 'Mobile Number, Email or Username', 'vanaveda' ); ?></label>
						<div class="vv-auth-input-wrap">
							<?php echo vanaveda_icon( 'person', 'text-[19px] vv-auth-input-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input id="vv-login-username" name="username" type="text" autocomplete="username" required placeholder="<?php esc_attr_e( 'Enter mobile number or email', 'vanaveda' ); ?>" class="vv-auth-input has-icon">
						</div>
					</div>

					<div class="vv-auth-field">
						<div class="vv-auth-label-row">
							<label for="vv-login-password" class="vv-auth-label"><?php esc_html_e( 'Password', 'vanaveda' ); ?></label>
							<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="vv-auth-link"><?php esc_html_e( 'Forgot Password?', 'vanaveda' ); ?></a>
						</div>
						<div class="vv-auth-input-wrap">
							<?php echo vanaveda_icon( 'lock', 'text-[19px] vv-auth-input-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input id="vv-login-password" name="password" type="password" autocomplete="current-password" required placeholder="<?php esc_attr_e( 'Enter your password', 'vanaveda' ); ?>" class="vv-auth-input has-icon has-trailing">
							<button type="button" id="vv-toggle-password" class="vv-auth-input-btn" aria-label="<?php esc_attr_e( 'Show password', 'vanaveda' ); ?>" aria-pressed="false">
								<?php echo vanaveda_icon( 'visibility', 'text-[20px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>
					</div>

					<label class="vv-auth-check">
						<input type="checkbox" name="rememberme" value="forever">
						<span><?php esc_html_e( 'Remember me on this device', 'vanaveda' ); ?></span>
					</label>

					<button type="submit" class="vv-auth-submit">
						<span><?php esc_html_e( 'Sign In', 'vanaveda' ); ?></span>
						<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</form>

				<div id="vv-login-alt" class="vv-auth-alt">
					<div class="vv-auth-divider"><span><?php esc_html_e( 'or', 'vanaveda' ); ?></span></div>
					<button type="button" id="vv-modal-otp-toggle" class="vv-auth-alt-btn">
						<?php echo vanaveda_icon( 'sms', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Login with Mobile / Email OTP', 'vanaveda' ); ?></span>
					</button>
				</div>

				<form id="vv-modal-otp-form" class="vv-auth-form" method="post" novalidate hidden>
					<div class="vv-otp-switch" role="group" aria-label="<?php esc_attr_e( 'OTP channel', 'vanaveda' ); ?>">
						<button type="button" class="vv-otp-pill is-active" data-login-otp-channel="mobile"><?php esc_html_e( 'Mobile OTP', 'vanaveda' ); ?></button>
						<button type="button" class="vv-otp-pill" data-login-otp-channel="email"><?php esc_html_e( 'Email (Gmail) OTP', 'vanaveda' ); ?></button>
					</div>
					<div class="vv-auth-field">
						<label id="vv-otp-id-label" for="vv-otp-mobile" class="vv-auth-label"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?></label>
						<div class="vv-auth-phone-row">
							<span id="vv-otp-prefix" class="vv-auth-prefix">+91</span>
							<input id="vv-otp-mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="vv-auth-input tabular-nums" autocomplete="tel">
							<button type="button" id="vv-modal-send-otp" class="vv-auth-mini-btn"><?php esc_html_e( 'Send OTP', 'vanaveda' ); ?></button>
						</div>
					</div>
					<div class="vv-auth-field">
						<label for="vv-otp-code" class="vv-auth-label"><?php esc_html_e( 'Enter 6-Digit OTP', 'vanaveda' ); ?></label>
						<div class="vv-auth-phone-row">
							<input id="vv-otp-code" type="text" inputmode="numeric" maxlength="6" placeholder="<?php esc_attr_e( '6-digit OTP', 'vanaveda' ); ?>" class="vv-auth-input tabular-nums">
							<button type="submit" class="vv-auth-mini-btn is-solid"><?php esc_html_e( 'Verify & Sign In', 'vanaveda' ); ?></button>
						</div>
					</div>
					<p id="vv-otp-msg" hidden class="vv-auth-otp-msg"></p>
					<button type="button" id="vv-modal-otp-back" class="vv-auth-back-btn">
						<?php esc_html_e( '← Use password login instead', 'vanaveda' ); ?>
					</button>
				</form>

				<p class="vv-auth-switch">
					<?php esc_html_e( 'New here?', 'vanaveda' ); ?>
					<button type="button" class="vv-auth-switch-btn" data-auth-mode="register"><?php esc_html_e( 'Create an Account', 'vanaveda' ); ?></button>
				</p>
			</div>

			<!-- REGISTER PANE -->
			<div id="vv-auth-pane-register" role="tabpanel" aria-labelledby="vv-auth-tab-register" class="vv-auth-pane" hidden>
				<div id="vv-reg-error" hidden role="alert" class="vv-auth-alert"></div>

				<form id="vv-modal-register-form" class="vv-auth-form" method="post" novalidate>
					<div class="vv-auth-field">
						<label for="vv-reg-name" class="vv-auth-label"><?php esc_html_e( 'Full Name', 'vanaveda' ); ?></label>
						<div class="vv-auth-input-wrap">
							<?php echo vanaveda_icon( 'person', 'text-[19px] vv-auth-input-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input id="vv-reg-name" name="full_name" type="text" autocomplete="name" required placeholder="<?php esc_attr_e( 'Your full name', 'vanaveda' ); ?>" class="vv-auth-input has-icon">
						</div>
					</div>

					<div class="vv-auth-grid-2">
						<div class="vv-auth-field">
							<label for="vv-reg-mobile" class="vv-auth-label"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?></label>
							<div class="vv-auth-phone-row is-compact">
								<span class="vv-auth-prefix">+91</span>
								<input id="vv-reg-mobile" name="mobile" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel" required placeholder="<?php esc_attr_e( '10-digit mobile', 'vanaveda' ); ?>" class="vv-auth-input tabular-nums">
							</div>
						</div>
						<div class="vv-auth-field">
							<label for="vv-reg-email" class="vv-auth-label"><?php esc_html_e( 'Email Address', 'vanaveda' ); ?></label>
							<div class="vv-auth-input-wrap">
								<?php echo vanaveda_icon( 'mail', 'text-[19px] vv-auth-input-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<input id="vv-reg-email" name="email" type="email" autocomplete="email" required placeholder="you@example.com" class="vv-auth-input has-icon">
							</div>
						</div>
					</div>

					<div id="vv-reg-otp-box" class="vv-auth-otp-box">
						<div class="vv-auth-otp-head">
							<div class="vv-otp-switch is-inline" role="group" aria-label="<?php esc_attr_e( 'Verify via OTP', 'vanaveda' ); ?>">
								<button type="button" class="vv-otp-pill" data-reg-otp-channel="mobile"><?php esc_html_e( 'Mobile OTP', 'vanaveda' ); ?></button>
								<button type="button" class="vv-otp-pill is-active" data-reg-otp-channel="email"><?php esc_html_e( 'Email (Gmail) OTP', 'vanaveda' ); ?></button>
							</div>
							<span id="vv-reg-otp-badge" hidden class="vv-auth-verified-badge"><?php esc_html_e( 'Verified ✓', 'vanaveda' ); ?></span>
						</div>
						<div id="vv-reg-otp-row" class="vv-auth-phone-row">
							<button type="button" id="vv-reg-send-otp" class="vv-auth-mini-btn"><?php esc_html_e( 'Send OTP', 'vanaveda' ); ?></button>
							<input id="vv-reg-otp-code" type="text" inputmode="numeric" maxlength="6" placeholder="<?php esc_attr_e( '6-digit OTP', 'vanaveda' ); ?>" class="vv-auth-input tabular-nums">
							<button type="button" id="vv-reg-verify-otp" class="vv-auth-mini-btn is-solid"><?php esc_html_e( 'Verify', 'vanaveda' ); ?></button>
						</div>
						<p id="vv-reg-otp-msg" hidden class="vv-auth-otp-msg"></p>
					</div>

					<div class="vv-auth-grid-2">
						<div class="vv-auth-field">
							<label for="vv-reg-password" class="vv-auth-label"><?php esc_html_e( 'Password', 'vanaveda' ); ?></label>
							<div class="vv-auth-input-wrap">
								<?php echo vanaveda_icon( 'lock', 'text-[19px] vv-auth-input-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<input id="vv-reg-password" name="password" type="password" autocomplete="new-password" minlength="6" required placeholder="<?php esc_attr_e( 'Min. 6 characters', 'vanaveda' ); ?>" class="vv-auth-input has-icon">
							</div>
						</div>
						<div class="vv-auth-field">
							<label for="vv-reg-confirm" class="vv-auth-label"><?php esc_html_e( 'Confirm Password', 'vanaveda' ); ?></label>
							<div class="vv-auth-input-wrap">
								<?php echo vanaveda_icon( 'lock', 'text-[19px] vv-auth-input-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<input id="vv-reg-confirm" name="confirm_password" type="password" autocomplete="new-password" minlength="6" required placeholder="<?php esc_attr_e( 'Re-enter password', 'vanaveda' ); ?>" class="vv-auth-input has-icon">
							</div>
						</div>
					</div>

					<label class="vv-auth-check">
						<input type="checkbox" name="terms" value="1" required>
						<span>
							<?php esc_html_e( 'I accept the', 'vanaveda' ); ?>
							<?php if ( $terms_url ) : ?>
								<a href="<?php echo esc_url( $terms_url ); ?>" class="vv-auth-link" target="_blank" rel="noopener"><?php esc_html_e( 'Terms & Conditions', 'vanaveda' ); ?></a>
							<?php else : ?>
								<span class="vv-auth-link"><?php esc_html_e( 'Terms & Conditions', 'vanaveda' ); ?></span>
							<?php endif; ?>
							<?php esc_html_e( 'and', 'vanaveda' ); ?>
							<?php if ( $privacy_url ) : ?>
								<a href="<?php echo esc_url( $privacy_url ); ?>" class="vv-auth-link" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy Policy', 'vanaveda' ); ?></a>.
							<?php else : ?>
								<span class="vv-auth-link"><?php esc_html_e( 'Privacy Policy', 'vanaveda' ); ?></span>.
							<?php endif; ?>
						</span>
					</label>

					<button type="submit" class="vv-auth-submit">
						<span><?php esc_html_e( 'Create Account', 'vanaveda' ); ?></span>
						<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</form>

				<p class="vv-auth-switch">
					<?php esc_html_e( 'Already have an account?', 'vanaveda' ); ?>
					<button type="button" class="vv-auth-switch-btn" data-auth-mode="login"><?php esc_html_e( 'Sign In', 'vanaveda' ); ?></button>
				</p>
			</div>

			<p class="vv-auth-privacy">
				<?php echo vanaveda_icon( 'lock', 'text-[13px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( sprintf( __( '%s will never ask for your password or OTP over phone or WhatsApp.', 'vanaveda' ), $brand_name ) ); ?></span>
			</p>
		</div>
	</div>
</div>
