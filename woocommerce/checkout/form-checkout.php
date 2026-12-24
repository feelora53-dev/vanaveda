<?php
/**
 * WooCommerce Checkout Template (Custom 3-Step Wizard: 1. Mobile OTP -> 2. Address -> 3. Payment).
 *
 * Keeps WooCommerce checkout hooks, field names and #order_review markup intact so
 * validation, AJAX updates, shipping, coupons and place-order work natively.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo '<main class="flex-1 vv-checkout-main"><div class="vv-checkout-wrap"><div class="vv-checkout-card vv-checkout-login-required">' . esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'vanaveda' ) ) ) . '</div></div></main>';
	return;
}

$saved_addresses = vanaveda_get_saved_addresses();
$brand_name      = vanaveda_get_brand_name();
$cart_url        = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$support_email   = function_exists( 'vanaveda_setting' ) ? vanaveda_setting( 'contact_email', 'namoayurvedapvtltd@gmail.com' ) : 'namoayurvedapvtltd@gmail.com';
$support_phone   = function_exists( 'vanaveda_setting' ) ? vanaveda_setting( 'contact_phone', '' ) : '';
$store_address   = function_exists( 'vanaveda_setting' ) ? vanaveda_setting( 'contact_address', 'Near Rajasthan Bank HMO, Hanumangarh, Rajasthan 335513, India' ) : 'Near Rajasthan Bank HMO, Hanumangarh, Rajasthan 335513, India';
$raw_email       = (string) $checkout->get_value( 'billing_email' );
$show_email      = ( false !== strpos( $raw_email, '@phone.namoayurveda.local' ) ) ? '' : $raw_email;
$raw_phone       = preg_replace( '/\D+/', '', (string) $checkout->get_value( 'billing_phone' ) );
if ( strlen( $raw_phone ) > 10 ) {
	$raw_phone = substr( $raw_phone, -10 );
}
$cur_user         = is_user_logged_in() ? wp_get_current_user() : null;
$disp_name        = $cur_user ? ( trim( $cur_user->first_name . ' ' . $cur_user->last_name ) ?: $cur_user->display_name ) : __( 'Guest Checkout', 'vanaveda' );
$already_verified = is_user_logged_in() && (bool) preg_match( '/^[6-9][0-9]{9}$/', $raw_phone );
$initial_step     = $already_verified ? 2 : 1;
?>
<main id="main-content" class="flex-1 vv-checkout-main">
	<div class="vv-checkout-wrap">
		<!-- Clean Top Brand & Customer Card -->
		<div class="vv-checkout-topcard">
			<div class="vv-checkout-topcard-left">
				<div class="vv-checkout-topcard-brand">
					<a href="<?php echo esc_url( $cart_url ); ?>" class="vv-checkout-back-pill" aria-label="<?php esc_attr_e( 'Back to Cart', 'vanaveda' ); ?>">
						<?php echo vanaveda_icon( 'arrow_back', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<?php echo vanaveda_brand_mark( 'w-8 h-8' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<h1 class="vv-checkout-topcard-title"><?php echo esc_html( $brand_name ); ?></h1>
						<p class="vv-checkout-topcard-sub"><?php echo esc_html( $store_address ); ?></p>
					</div>
				</div>
			</div>
			<div class="vv-checkout-topcard-right">
				<div class="vv-checkout-user-row">
					<?php echo vanaveda_icon( 'person', 'text-[15px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span id="vv-top-user-name"><?php echo esc_html( $disp_name ); ?></span>
				</div>
				<div class="vv-checkout-user-row">
					<?php echo vanaveda_icon( 'mail', 'text-[15px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $show_email ?: $support_email ); ?></span>
				</div>
				<div class="vv-checkout-user-row tabular-nums">
					<?php echo vanaveda_icon( 'call', 'text-[15px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span id="vv-top-user-phone"><?php echo esc_html( $raw_phone ? '+91 ' . $raw_phone : __( 'Verify below', 'vanaveda' ) ); ?></span>
				</div>
			</div>
		</div>

		<div class="woocommerce-notices-wrapper"><?php wc_print_notices(); ?></div>

		<?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?>

		<form name="checkout" method="post" class="checkout woocommerce-checkout vv-checkout-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" novalidate="novalidate">
			<div class="vv-checkout-grid" data-vv-wizard data-initial-step="<?php echo esc_attr( $initial_step ); ?>" data-verified="<?php echo $already_verified ? '1' : '0'; ?>">

				<!-- Left Column: 3-Step Checkout Wizard -->
				<div class="vv-checkout-left">
					<section aria-label="<?php esc_attr_e( 'Checkout steps', 'vanaveda' ); ?>" class="vv-checkout-card">
						<!-- 3-Step Progress Tabs -->
						<div class="vv-wiz-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Checkout progress', 'vanaveda' ); ?>">
							<button type="button" class="vv-wiz-tab <?php echo 1 === $initial_step ? 'is-active' : 'is-done'; ?>" data-vv-wiz-tab="1">
								<span class="vv-wiz-num">1</span>
								<span><?php esc_html_e( 'Mobile OTP', 'vanaveda' ); ?></span>
							</button>
							<span class="vv-wiz-sep" aria-hidden="true">›</span>
							<button type="button" class="vv-wiz-tab <?php echo 2 === $initial_step ? 'is-active' : ''; ?>" data-vv-wiz-tab="2">
								<span class="vv-wiz-num">2</span>
								<span><?php esc_html_e( 'Address', 'vanaveda' ); ?></span>
							</button>
							<span class="vv-wiz-sep" aria-hidden="true">›</span>
							<button type="button" class="vv-wiz-tab" data-vv-wiz-tab="3">
								<span class="vv-wiz-num">3</span>
								<span><?php esc_html_e( 'Payment', 'vanaveda' ); ?></span>
							</button>
						</div>

						<!-- STEP 1: MOBILE OTP -->
						<div class="vv-wiz-pane" data-vv-wiz-pane="1" <?php echo 1 === $initial_step ? '' : 'hidden'; ?>>
							<div class="vv-wiz-head">
								<h2 class="vv-checkout-card-title"><?php esc_html_e( 'Verify Mobile Number', 'vanaveda' ); ?></h2>
								<p class="vv-checkout-otp-sub"><?php esc_html_e( 'Enter your 10-digit mobile number — OTP will be sent & verified automatically.', 'vanaveda' ); ?></p>
							</div>

							<div class="vv-checkout-fields">
								<div class="vv-checkout-field">
									<div class="flex items-center justify-between gap-2">
										<label for="vv-wiz-phone" class="vv-checkout-label"><?php esc_html_e( 'Mobile Number *', 'vanaveda' ); ?></label>
										<button type="button" id="vv-wiz-phone-change" hidden class="text-[12.5px] font-semibold text-primary underline"><?php esc_html_e( 'Change', 'vanaveda' ); ?></button>
									</div>
									<div class="vv-checkout-phone">
										<span class="vv-checkout-prefix">+91</span>
										<input id="vv-wiz-phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" value="<?php echo esc_attr( $raw_phone ); ?>" placeholder="<?php esc_attr_e( 'Enter 10-digit mobile number', 'vanaveda' ); ?>" class="vv-checkout-input tabular-nums">
									</div>
								</div>

								<div id="vv-wiz-otp-wrap" hidden class="vv-checkout-field">
									<div class="flex items-center justify-between gap-2">
										<label for="vv-wiz-otp-code" class="vv-checkout-label"><?php esc_html_e( 'Enter 6-Digit OTP *', 'vanaveda' ); ?></label>
										<button type="button" id="vv-wiz-resend" class="text-[12.5px] font-semibold text-primary underline" disabled></button>
									</div>
									<input id="vv-wiz-otp-code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="<?php esc_attr_e( '• • • • • •', 'vanaveda' ); ?>" class="vv-checkout-input vv-wiz-otp-input tabular-nums">
								</div>

								<p id="vv-wiz-otp-msg" hidden class="vv-checkout-otp-msg"></p>

								<button type="button" id="vv-wiz-step1-btn" class="vv-wiz-primary-btn">
									<span><?php esc_html_e( 'Continue →', 'vanaveda' ); ?></span>
								</button>
							</div>
						</div>

						<!-- STEP 2: DELIVERY ADDRESS (PINCODE AUTO-FILL) -->
						<div class="vv-wiz-pane" data-vv-wiz-pane="2" <?php echo 2 === $initial_step ? '' : 'hidden'; ?>>
							<div class="vv-wiz-head flex items-center justify-between gap-2 flex-wrap">
								<div>
									<h2 class="vv-checkout-card-title"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></h2>
									<p class="vv-checkout-otp-sub"><?php esc_html_e( 'Enter 6-digit Pincode to auto-fill City & State.', 'vanaveda' ); ?></p>
								</div>
								<div class="vv-wiz-verified-pill">
									<span id="vv-wiz-verified-phone-lbl" class="tabular-nums"><?php echo esc_html( $raw_phone ? '✓ +91 ' . $raw_phone : '' ); ?></span>
									<button type="button" id="vv-wiz-edit-phone" class="underline ml-1.5"><?php esc_html_e( 'Edit', 'vanaveda' ); ?></button>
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
									<label for="billing_postcode" class="vv-checkout-label"><?php esc_html_e( 'Pincode *', 'vanaveda' ); ?></label>
									<input id="billing_postcode" name="billing_postcode" type="tel" inputmode="numeric" maxlength="6" required value="<?php echo esc_attr( $checkout->get_value( 'billing_postcode' ) ); ?>" placeholder="<?php esc_attr_e( '6-digit Pincode', 'vanaveda' ); ?>" class="vv-checkout-input tabular-nums">
									<span id="vv-pin-autofill-msg" hidden class="vv-checkout-otp-sub"></span>
								</div>

								<div class="vv-checkout-field">
									<label for="billing_phone" class="vv-checkout-label"><?php esc_html_e( "Receiver's number *", 'vanaveda' ); ?></label>
									<div class="vv-checkout-phone">
										<span class="vv-checkout-prefix">+91</span>
										<input id="billing_phone" name="billing_phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" required value="<?php echo esc_attr( $raw_phone ); ?>" placeholder="<?php esc_attr_e( '10-digit mobile', 'vanaveda' ); ?>" class="vv-checkout-input tabular-nums">
									</div>
								</div>

								<div class="vv-checkout-field">
									<label for="billing_first_name" class="vv-checkout-label"><?php esc_html_e( 'First name *', 'vanaveda' ); ?></label>
									<input id="billing_first_name" name="billing_first_name" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_first_name' ) ); ?>" placeholder="<?php esc_attr_e( 'First name', 'vanaveda' ); ?>" class="vv-checkout-input">
								</div>

								<div class="vv-checkout-field">
									<label for="billing_last_name" class="vv-checkout-label"><?php esc_html_e( 'Last name *', 'vanaveda' ); ?></label>
									<input id="billing_last_name" name="billing_last_name" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_last_name' ) ); ?>" placeholder="<?php esc_attr_e( 'Last name', 'vanaveda' ); ?>" class="vv-checkout-input">
								</div>

								<div class="vv-checkout-field">
									<label for="billing_address_1" class="vv-checkout-label"><?php esc_html_e( 'Flat, house number, building *', 'vanaveda' ); ?></label>
									<input id="billing_address_1" name="billing_address_1" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_address_1' ) ); ?>" placeholder="<?php esc_attr_e( 'House / Flat No., Building', 'vanaveda' ); ?>" class="vv-checkout-input">
								</div>

								<div class="vv-checkout-field">
									<label for="billing_address_2" class="vv-checkout-label"><?php esc_html_e( 'Area, street, sector, village *', 'vanaveda' ); ?></label>
									<input id="billing_address_2" name="billing_address_2" type="text" value="<?php echo esc_attr( $checkout->get_value( 'billing_address_2' ) ); ?>" placeholder="<?php esc_attr_e( 'Area, Street, Landmark', 'vanaveda' ); ?>" class="vv-checkout-input">
								</div>

								<div class="vv-checkout-field">
									<label for="billing_city" class="vv-checkout-label"><?php esc_html_e( 'City *', 'vanaveda' ); ?></label>
									<input id="billing_city" name="billing_city" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_city' ) ); ?>" placeholder="<?php esc_attr_e( 'City', 'vanaveda' ); ?>" class="vv-checkout-input">
								</div>

								<div class="vv-checkout-field">
									<label for="billing_state" class="vv-checkout-label"><?php esc_html_e( 'State *', 'vanaveda' ); ?></label>
									<?php
									$states    = WC()->countries->get_states( 'IN' );
									$cur_state = $checkout->get_value( 'billing_state' );
									?>
									<select id="billing_state" name="billing_state" required class="vv-checkout-input vv-checkout-select">
										<option value=""><?php esc_html_e( 'Select state', 'vanaveda' ); ?></option>
										<?php if ( is_array( $states ) ) :
											foreach ( $states as $code => $sname ) : ?>
												<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $cur_state, $code ); ?>><?php echo esc_html( $sname ); ?></option>
											<?php endforeach;
										endif; ?>
									</select>
									<input type="hidden" name="billing_country" id="billing_country" value="IN">
								</div>

								<div class="vv-checkout-field">
									<label for="billing_email" class="vv-checkout-label"><?php esc_html_e( 'E-mail (optional)', 'vanaveda' ); ?></label>
									<input id="billing_email" name="billing_email" type="email" value="<?php echo esc_attr( $show_email ); ?>" placeholder="you@example.com" class="vv-checkout-input">
								</div>

								<div class="vv-checkout-field">
									<span class="vv-checkout-label"><?php esc_html_e( 'Address type', 'vanaveda' ); ?></span>
									<div class="flex flex-wrap items-center gap-4 h-[40px]">
										<label class="inline-flex items-center gap-1.5 cursor-pointer text-[13px] font-medium text-on-surface">
											<input type="radio" name="vv_address_type" value="Home" checked style="accent-color:#305724;">
											<span><?php esc_html_e( 'Home', 'vanaveda' ); ?></span>
										</label>
										<label class="inline-flex items-center gap-1.5 cursor-pointer text-[13px] font-medium text-on-surface">
											<input type="radio" name="vv_address_type" value="Office" style="accent-color:#305724;">
											<span><?php esc_html_e( 'Office', 'vanaveda' ); ?></span>
										</label>
										<label class="inline-flex items-center gap-1.5 cursor-pointer text-[13px] font-medium text-on-surface">
											<input type="radio" name="vv_address_type" value="Others" style="accent-color:#305724;">
											<span><?php esc_html_e( 'Others', 'vanaveda' ); ?></span>
										</label>
									</div>
								</div>
							</div>

							<p id="vv-wiz-addr-err" hidden class="vv-checkout-otp-msg mt-2" style="color:#9B2C23;"></p>

							<button type="button" id="vv-wiz-to-payment" class="vv-wiz-primary-btn mt-3">
								<span><?php esc_html_e( 'Continue to Payment →', 'vanaveda' ); ?></span>
							</button>
						</div>

						<!-- STEP 3: REVIEW & PAYMENT -->
						<div class="vv-wiz-pane" data-vv-wiz-pane="3" hidden>
							<div class="vv-wiz-head">
								<h2 class="vv-checkout-card-title"><?php esc_html_e( 'Review & Confirm Order', 'vanaveda' ); ?></h2>
								<p class="vv-checkout-otp-sub"><?php esc_html_e( 'Verify your delivery details below and complete payment on the right.', 'vanaveda' ); ?></p>
							</div>

							<div class="vv-wiz-summary-card">
								<div class="flex items-start justify-between gap-3">
									<div>
										<span class="vv-wiz-summary-tag" id="vv-wiz-sum-type">Home</span>
										<p class="font-semibold text-[14.5px] text-[#1E3A1F] mt-1" id="vv-wiz-sum-name"></p>
										<p class="text-[13px] text-[#4B5563] mt-0.5 leading-relaxed" id="vv-wiz-sum-addr"></p>
										<p class="text-[13px] font-medium text-[#111827] mt-1 tabular-nums" id="vv-wiz-sum-phone"></p>
									</div>
									<button type="button" id="vv-wiz-edit-addr" class="vv-checkout-coupon-apply-pill shrink-0"><?php esc_html_e( 'Edit', 'vanaveda' ); ?></button>
								</div>
							</div>

							<div class="vv-wiz-eta-strip">
								<span>⚡ <?php esc_html_e( 'Express Delivery: Estimated 3–5 business days', 'vanaveda' ); ?></span>
							</div>

							<button type="button" id="vv-wiz-place-order-proxy" class="vv-wiz-primary-btn mt-3">
								<span><?php esc_html_e( 'Confirm & Place Order →', 'vanaveda' ); ?></span>
							</button>
						</div>

						<!-- Support Strip -->
						<div class="vv-checkout-support-strip">
							<strong><?php esc_html_e( 'Support:', 'vanaveda' ); ?></strong>
							<span><?php echo esc_html( $brand_name ); ?></span>
							<?php if ( $support_email ) : ?>
								<a href="mailto:<?php echo esc_attr( $support_email ); ?>"><?php echo esc_html( $support_email ); ?></a>
							<?php endif; ?>
							<?php if ( $support_phone ) : ?>
								<a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $support_phone ) ); ?>"><?php echo esc_html( $support_phone ); ?></a>
							<?php endif; ?>
						</div>
					</section>
				</div>

				<!-- Right Column: Discount Coupon + Payment Summary -->
				<aside aria-label="<?php esc_attr_e( 'Checkout summary', 'vanaveda' ); ?>" class="vv-checkout-right">
					<div class="vv-checkout-coupon-card">
						<div class="vv-checkout-coupon-head">
							<span class="vv-checkout-coupon-title"><?php esc_html_e( 'Discount Coupon', 'vanaveda' ); ?></span>
							<button type="button" id="vv-checkout-coupon-btn" class="vv-checkout-coupon-apply-pill"><?php esc_html_e( 'Apply', 'vanaveda' ); ?></button>
						</div>
						<input id="vv-checkout-coupon-input" type="text" placeholder="<?php esc_attr_e( 'Enter Discount Coupon (e.g. NAMO10)', 'vanaveda' ); ?>" class="vv-checkout-input">
						<p id="vv-checkout-coupon-msg" hidden class="vv-checkout-otp-msg"></p>
					</div>

					<div class="vv-checkout-summary">
						<h2 class="vv-checkout-summary-title"><?php esc_html_e( 'Payment Summary', 'vanaveda' ); ?></h2>

						<div id="order_review" class="woocommerce-checkout-review-order">
							<?php do_action( 'woocommerce_checkout_order_review' ); ?>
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
				<h2 id="processing-title" class="vv-checkout-overlay-title"><?php esc_html_e( 'Placing Your Order', 'vanaveda' ); ?></h2>
				<p class="vv-checkout-overlay-text"><?php esc_html_e( 'Please do not refresh or press back.', 'vanaveda' ); ?></p>
			</div>
		</div>
	</div>
</main>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
