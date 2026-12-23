<?php
/**
 * WooCommerce Checkout Template (Krishna Ayurved inspired layout).
 *
 * Keeps WooCommerce checkout hooks, field names and payment markup so
 * validation, AJAX updates and place-order continue to work.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo '<main class="flex-1 vv-checkout-main"><div class="vv-checkout-wrap"><div class="vv-checkout-card vv-checkout-login-required">' . esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'vanaveda' ) ) ) . '</div></div></main>';
	return;
}

$saved_addresses = vanaveda_get_saved_addresses();
?>
<main id="main-content" class="flex-1 vv-checkout-main">
	<div class="vv-checkout-wrap">
		<div class="vv-checkout-head">
			<div>
				<span class="vv-checkout-eyebrow"><?php esc_html_e( 'Secure Checkout', 'vanaveda' ); ?></span>
				<h1 class="vv-checkout-title"><?php esc_html_e( 'Checkout', 'vanaveda' ); ?></h1>
			</div>
			<div class="vv-checkout-head-secure">
				<?php echo vanaveda_icon( 'lock', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( '100% Secure & Encrypted', 'vanaveda' ); ?></span>
			</div>
		</div>

		<div class="woocommerce-notices-wrapper"><?php wc_print_notices(); ?></div>

		<?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?>

		<form name="checkout" method="post" class="checkout woocommerce-checkout vv-checkout-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" novalidate="novalidate">
			<div class="vv-checkout-grid">

				<!-- Left Column: Contact, Address & Delivery -->
				<div class="vv-checkout-left">

					<!-- 1. Contact & OTP Verification -->
					<section aria-labelledby="contact-heading" class="vv-checkout-card">
						<div class="vv-checkout-card-head">
							<span class="vv-checkout-step">1</span>
							<div class="vv-checkout-card-title-wrap">
								<span class="vv-checkout-card-eyebrow"><?php esc_html_e( 'Contact', 'vanaveda' ); ?></span>
								<h2 id="contact-heading" class="vv-checkout-card-title"><?php esc_html_e( 'Contact Details', 'vanaveda' ); ?></h2>
							</div>
							<?php if ( ! is_user_logged_in() ) : ?>
								<a href="<?php echo esc_url( vanaveda_account_url() ); ?>" data-auth-open="login" class="vv-checkout-signin">
									<?php esc_html_e( 'Sign In', 'vanaveda' ); ?>
								</a>
							<?php endif; ?>
						</div>

						<div class="vv-checkout-fields vv-checkout-fields-2">
							<div class="vv-checkout-field">
								<label for="billing_phone" class="vv-checkout-label"><?php esc_html_e( 'Mobile Number *', 'vanaveda' ); ?></label>
								<div class="vv-checkout-phone">
									<span class="vv-checkout-prefix">+91</span>
									<input id="billing_phone" name="billing_phone" type="tel" required value="<?php echo esc_attr( $checkout->get_value( 'billing_phone' ) ); ?>" placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="vv-checkout-input tabular-nums">
								</div>
							</div>

							<div class="vv-checkout-field">
								<label for="billing_email" class="vv-checkout-label"><?php esc_html_e( 'Email Address *', 'vanaveda' ); ?></label>
								<input id="billing_email" name="billing_email" type="email" required value="<?php echo esc_attr( $checkout->get_value( 'billing_email' ) ); ?>" placeholder="you@domain.in" class="vv-checkout-input">
							</div>
						</div>

						<div class="vv-checkout-otp">
							<div class="vv-checkout-otp-head">
								<div>
									<span class="vv-checkout-otp-title"><?php esc_html_e( 'Verify via Mobile or Email (Gmail) OTP (Optional)', 'vanaveda' ); ?></span>
									<span id="otp-status-text" class="vv-checkout-otp-sub"><?php esc_html_e( 'Verify with SMS OTP (when SMS API active) or instant Email / Gmail OTP.', 'vanaveda' ); ?></span>
								</div>
								<span id="otp-verified-badge" hidden class="vv-checkout-verified">
									<?php echo vanaveda_icon( 'check_circle', 'text-[14px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span><?php esc_html_e( 'Verified', 'vanaveda' ); ?></span>
								</span>
							</div>

							<div class="vv-checkout-otp-switch" role="group" aria-label="<?php esc_attr_e( 'Checkout OTP channel', 'vanaveda' ); ?>">
								<button type="button" class="vv-checkout-otp-pill" data-checkout-otp-channel="mobile"><?php esc_html_e( 'Mobile OTP', 'vanaveda' ); ?></button>
								<button type="button" class="vv-checkout-otp-pill is-active" data-checkout-otp-channel="email"><?php esc_html_e( 'Email (Gmail) OTP', 'vanaveda' ); ?></button>
							</div>

							<div id="otp-input-row" class="vv-checkout-otp-row">
								<input id="checkout-otp-code" type="text" inputmode="numeric" maxlength="6" placeholder="<?php esc_attr_e( '6-digit OTP', 'vanaveda' ); ?>" class="vv-checkout-input vv-checkout-otp-input tabular-nums">
								<button id="checkout-send-otp-btn" type="button" class="vv-checkout-btn vv-checkout-btn-outline"><?php esc_html_e( 'Send Email OTP', 'vanaveda' ); ?></button>
								<button id="checkout-verify-otp-btn" type="button" class="vv-checkout-btn vv-checkout-btn-primary"><?php esc_html_e( 'Verify OTP', 'vanaveda' ); ?></button>
							</div>
							<p id="checkout-otp-msg" hidden class="vv-checkout-otp-msg"></p>
						</div>
					</section>

					<!-- 2. Delivery Address -->
					<section aria-labelledby="address-heading" class="vv-checkout-card">
						<div class="vv-checkout-card-head">
							<span class="vv-checkout-step">2</span>
							<div class="vv-checkout-card-title-wrap">
								<span class="vv-checkout-card-eyebrow"><?php esc_html_e( 'Delivery', 'vanaveda' ); ?></span>
								<h2 id="address-heading" class="vv-checkout-card-title"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></h2>
							</div>
						</div>

						<?php if ( ! empty( $saved_addresses ) ) : ?>
							<div class="vv-checkout-saved-grid">
								<?php foreach ( $saved_addresses as $idx => $sa ) : ?>
									<label class="vv-checkout-saved-card">
										<input type="radio" name="vv_saved_addr_pick" value="<?php echo esc_attr( $sa['id'] ); ?>" data-addr="<?php echo esc_attr( wp_json_encode( $sa ) ); ?>" <?php checked( 0 === $idx ); ?> class="vv-saved-addr-radio">
										<div class="vv-checkout-saved-body">
											<div class="vv-checkout-saved-top">
												<span class="vv-checkout-saved-name"><?php echo esc_html( $sa['name'] ); ?></span>
												<span class="vv-checkout-saved-tag"><?php echo esc_html( $sa['label'] ); ?></span>
											</div>
											<p class="vv-checkout-saved-address"><?php echo esc_html( trim( $sa['address'] . ', ' . $sa['city'] . ', ' . $sa['state'] . ' — ' . $sa['postcode'] ) ); ?></p>
											<span class="vv-checkout-saved-phone tabular-nums"><?php echo esc_html( $sa['phone'] ); ?></span>
										</div>
									</label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<div class="vv-checkout-fields vv-checkout-fields-2">
							<div class="vv-checkout-field">
								<label for="billing_first_name" class="vv-checkout-label"><?php esc_html_e( 'First Name *', 'vanaveda' ); ?></label>
								<input id="billing_first_name" name="billing_first_name" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_first_name' ) ); ?>" class="vv-checkout-input">
							</div>
							<div class="vv-checkout-field">
								<label for="billing_last_name" class="vv-checkout-label"><?php esc_html_e( 'Last Name *', 'vanaveda' ); ?></label>
								<input id="billing_last_name" name="billing_last_name" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_last_name' ) ); ?>" class="vv-checkout-input">
							</div>
							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_address_1" class="vv-checkout-label"><?php esc_html_e( 'Flat / House No., Building, Street *', 'vanaveda' ); ?></label>
								<input id="billing_address_1" name="billing_address_1" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_address_1' ) ); ?>" class="vv-checkout-input">
							</div>
							<div class="vv-checkout-field">
								<label for="billing_city" class="vv-checkout-label"><?php esc_html_e( 'City / Town *', 'vanaveda' ); ?></label>
								<input id="billing_city" name="billing_city" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_city' ) ); ?>" class="vv-checkout-input">
							</div>
							<div class="vv-checkout-field">
								<label for="billing_postcode" class="vv-checkout-label"><?php esc_html_e( 'PIN Code *', 'vanaveda' ); ?></label>
								<input id="billing_postcode" name="billing_postcode" type="text" maxlength="6" required value="<?php echo esc_attr( $checkout->get_value( 'billing_postcode' ) ); ?>" class="vv-checkout-input tabular-nums">
							</div>
							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_state" class="vv-checkout-label"><?php esc_html_e( 'State *', 'vanaveda' ); ?></label>
								<?php
								$states    = WC()->countries->get_states( 'IN' );
								$cur_state = $checkout->get_value( 'billing_state' );
								?>
								<select id="billing_state" name="billing_state" required class="vv-checkout-input vv-checkout-select">
									<option value=""><?php esc_html_e( 'Select your state', 'vanaveda' ); ?></option>
									<?php if ( is_array( $states ) ) :
										foreach ( $states as $code => $sname ) : ?>
											<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $cur_state, $code ); ?>><?php echo esc_html( $sname ); ?></option>
										<?php endforeach;
									endif; ?>
								</select>
								<input type="hidden" name="billing_country" id="billing_country" value="IN">
							</div>
						</div>
					</section>

					<!-- 3. Delivery Method (when available) -->
					<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
						<section aria-labelledby="delivery-method-heading" class="vv-checkout-card">
							<div class="vv-checkout-card-head">
								<span class="vv-checkout-step">3</span>
								<div class="vv-checkout-card-title-wrap">
									<span class="vv-checkout-card-eyebrow"><?php esc_html_e( 'Shipping', 'vanaveda' ); ?></span>
									<h2 id="delivery-method-heading" class="vv-checkout-card-title"><?php esc_html_e( 'Delivery Method', 'vanaveda' ); ?></h2>
								</div>
							</div>
							<div class="woocommerce-shipping-totals shipping vv-checkout-shipping">
								<?php wc_cart_totals_shipping_html(); ?>
							</div>
						</section>
					<?php endif; ?>

				</div>

				<!-- Right Column: Sticky Order Summary (Krishna style card) -->
				<aside aria-label="<?php esc_attr_e( 'Checkout summary', 'vanaveda' ); ?>" class="vv-checkout-right">
					<div class="vv-checkout-summary">
						<h2 class="vv-checkout-summary-title"><?php esc_html_e( 'Order Summary', 'vanaveda' ); ?></h2>

						<div id="order_review" class="woocommerce-checkout-review-order">
							<?php do_action( 'woocommerce_checkout_order_review' ); ?>
						</div>

						<div class="vv-checkout-secure">
							<?php echo vanaveda_icon( 'lock', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'Your payment details are encrypted. Pay securely by UPI, cards, NetBanking, or Cash on Delivery.', 'vanaveda' ); ?></span>
						</div>
					</div>
				</aside>
			</div>
		</form>

		<!-- Processing Overlay Modal -->
		<div id="payment-processing-overlay" hidden role="dialog" aria-modal="true" aria-labelledby="processing-title" class="vv-checkout-overlay">
			<div class="vv-checkout-overlay-card">
				<span class="vv-checkout-overlay-icon">
					<?php echo vanaveda_icon( 'sync', 'text-[26px] animate-spin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
				<h2 id="processing-title" class="vv-checkout-overlay-title"><?php esc_html_e( 'Connecting to Payment Gateway', 'vanaveda' ); ?></h2>
				<p class="vv-checkout-overlay-text"><?php esc_html_e( 'Please do not refresh or press back.', 'vanaveda' ); ?></p>
			</div>
		</div>
	</div>
</main>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
