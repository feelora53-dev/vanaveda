<?php
/**
 * Centered 3-Step Express Checkout Modal (Vedix / GoKwik-inspired, 100% Custom WooCommerce).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'WC' ) ) {
	return;
}

$brand_name = vanaveda_get_brand_name();
$states     = WC()->countries ? WC()->countries->get_states( 'IN' ) : array();
?>
<div id="vv-cm-modal" hidden class="vv-cm-modal" role="dialog" aria-modal="true" aria-labelledby="vv-cm-title">
	<div class="vv-cm-overlay" data-vv-cm-close></div>
	<div class="vv-cm-dialog" role="document">
		<!-- Modal Top Bar -->
		<header class="vv-cm-head">
			<div class="vv-cm-brand">
				<?php echo vanaveda_brand_mark( 'w-7 h-7' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span id="vv-cm-title" class="vv-cm-brand-name"><?php echo esc_html( $brand_name ); ?></span>
				<span class="vv-cm-secure-pill">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
					<span><?php esc_html_e( '100% Secure', 'vanaveda' ); ?></span>
				</span>
			</div>
			<button type="button" class="vv-cm-close" data-vv-cm-close aria-label="<?php esc_attr_e( 'Close checkout', 'vanaveda' ); ?>">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
			</button>
		</header>

		<!-- Collapsible Order Summary + Coupon Strip -->
		<div class="vv-cm-summary-bar">
			<button type="button" id="vv-cm-summary-toggle" class="vv-cm-summary-btn" aria-expanded="false">
				<span class="vv-cm-summary-left">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
					<span id="vv-cm-summary-count"><?php esc_html_e( 'Order Summary', 'vanaveda' ); ?></span>
				</span>
				<span class="vv-cm-summary-right">
					<strong id="vv-cm-summary-total" class="tabular-nums"></strong>
					<span class="vv-cm-caret">▾</span>
				</span>
			</button>

			<div id="vv-cm-summary-body" hidden class="vv-cm-summary-body">
				<div id="vv-cm-items" class="vv-cm-items"></div>
				<div class="vv-cm-coupon-row">
					<input id="vv-cm-coupon-in" type="text" placeholder="<?php esc_attr_e( 'Enter coupon code', 'vanaveda' ); ?>" class="vv-cm-input">
					<button type="button" id="vv-cm-coupon-btn" class="vv-cm-mini-btn"><?php esc_html_e( 'Apply', 'vanaveda' ); ?></button>
				</div>
				<p id="vv-cm-coupon-msg" hidden class="vv-cm-msg"></p>
				<div id="vv-cm-totals" class="vv-cm-totals"></div>
			</div>
		</div>

		<!-- 3-Step Progress Pills -->
		<div class="vv-cm-steps" role="group" aria-label="<?php esc_attr_e( 'Checkout steps', 'vanaveda' ); ?>">
			<button type="button" class="vv-cm-step is-active" data-vv-cm-tab="1"><span>1</span> <?php esc_html_e( 'Mobile', 'vanaveda' ); ?></button>
			<span class="vv-cm-step-sep">›</span>
			<button type="button" class="vv-cm-step" data-vv-cm-tab="2"><span>2</span> <?php esc_html_e( 'Address', 'vanaveda' ); ?></button>
			<span class="vv-cm-step-sep">›</span>
			<button type="button" class="vv-cm-step" data-vv-cm-tab="3"><span>3</span> <?php esc_html_e( 'Payment', 'vanaveda' ); ?></button>
		</div>

		<!-- Modal Body -->
		<div class="vv-cm-body">
			<!-- STEP 1: MOBILE OTP -->
			<div class="vv-cm-pane" data-vv-cm-pane="1">
				<h2 class="vv-cm-pane-title"><?php esc_html_e( 'Enter Mobile Number', 'vanaveda' ); ?></h2>
				<p class="vv-cm-pane-sub"><?php esc_html_e( 'OTP will be sent & verified automatically.', 'vanaveda' ); ?></p>

				<div class="vv-cm-field">
					<div class="vv-cm-lbl-row">
						<label for="vv-cm-phone" class="vv-cm-lbl"><?php esc_html_e( 'Mobile Number *', 'vanaveda' ); ?></label>
						<button type="button" id="vv-cm-phone-change" hidden class="vv-cm-link"><?php esc_html_e( 'Change', 'vanaveda' ); ?></button>
					</div>
					<div class="vv-cm-phone-row">
						<span class="vv-cm-prefix">+91</span>
						<input id="vv-cm-phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="vv-cm-input tabular-nums">
					</div>
				</div>

				<div id="vv-cm-otp-wrap" hidden class="vv-cm-field">
					<div class="vv-cm-lbl-row">
						<label for="vv-cm-otp" class="vv-cm-lbl"><?php esc_html_e( 'Enter 6-Digit OTP *', 'vanaveda' ); ?></label>
						<button type="button" id="vv-cm-resend" class="vv-cm-link" disabled></button>
					</div>
					<input id="vv-cm-otp" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="• • • • • •" class="vv-cm-input vv-cm-otp-in tabular-nums">
				</div>

				<p id="vv-cm-s1-msg" hidden class="vv-cm-msg"></p>
				<button type="button" id="vv-cm-s1-btn" class="vv-cm-cta"><?php esc_html_e( 'Continue →', 'vanaveda' ); ?></button>
			</div>

			<!-- STEP 2: DELIVERY ADDRESS -->
			<div class="vv-cm-pane" data-vv-cm-pane="2" hidden>
				<div class="vv-cm-pane-head-row">
					<div>
						<h2 class="vv-cm-pane-title"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></h2>
						<p class="vv-cm-pane-sub"><?php esc_html_e( 'Pincode auto-fills City & State.', 'vanaveda' ); ?></p>
					</div>
					<span id="vv-cm-ver-pill" class="vv-cm-ver-pill"></span>
				</div>

				<div id="vv-cm-saved-list" hidden class="vv-cm-saved-list"></div>

				<div class="vv-cm-grid-2">
					<div class="vv-cm-field">
						<label for="vv-cm-pin" class="vv-cm-lbl"><?php esc_html_e( 'Pincode *', 'vanaveda' ); ?></label>
						<input id="vv-cm-pin" type="tel" inputmode="numeric" maxlength="6" autocomplete="postal-code" placeholder="<?php esc_attr_e( '6-digit PIN', 'vanaveda' ); ?>" class="vv-cm-input tabular-nums">
						<span id="vv-cm-pin-msg" hidden class="vv-cm-pin-hint"></span>
					</div>
					<div class="vv-cm-field">
						<label for="vv-cm-rec-phone" class="vv-cm-lbl"><?php esc_html_e( "Receiver's No. *", 'vanaveda' ); ?></label>
						<input id="vv-cm-rec-phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel" placeholder="<?php esc_attr_e( '10-digit mobile', 'vanaveda' ); ?>" class="vv-cm-input tabular-nums">
					</div>
					<div class="vv-cm-field">
						<label for="vv-cm-fn" class="vv-cm-lbl"><?php esc_html_e( 'First name *', 'vanaveda' ); ?></label>
						<input id="vv-cm-fn" type="text" autocomplete="given-name" placeholder="<?php esc_attr_e( 'First name', 'vanaveda' ); ?>" class="vv-cm-input">
					</div>
					<div class="vv-cm-field">
						<label for="vv-cm-ln" class="vv-cm-lbl"><?php esc_html_e( 'Last name *', 'vanaveda' ); ?></label>
						<input id="vv-cm-ln" type="text" autocomplete="family-name" placeholder="<?php esc_attr_e( 'Last name', 'vanaveda' ); ?>" class="vv-cm-input">
					</div>
					<div class="vv-cm-field vv-cm-span-2">
						<label for="vv-cm-a1" class="vv-cm-lbl"><?php esc_html_e( 'Flat, house number, building *', 'vanaveda' ); ?></label>
						<input id="vv-cm-a1" type="text" autocomplete="address-line1" placeholder="<?php esc_attr_e( 'House / Flat No., Building', 'vanaveda' ); ?>" class="vv-cm-input">
					</div>
					<div class="vv-cm-field vv-cm-span-2">
						<label for="vv-cm-a2" class="vv-cm-lbl"><?php esc_html_e( 'Area, street, sector, village *', 'vanaveda' ); ?></label>
						<input id="vv-cm-a2" type="text" autocomplete="address-line2" placeholder="<?php esc_attr_e( 'Area, Street, Landmark', 'vanaveda' ); ?>" class="vv-cm-input">
					</div>
					<div class="vv-cm-field">
						<label for="vv-cm-city" class="vv-cm-lbl"><?php esc_html_e( 'City *', 'vanaveda' ); ?></label>
						<input id="vv-cm-city" type="text" autocomplete="address-level2" placeholder="<?php esc_attr_e( 'City', 'vanaveda' ); ?>" class="vv-cm-input">
					</div>
					<div class="vv-cm-field">
						<label for="vv-cm-state" class="vv-cm-lbl"><?php esc_html_e( 'State *', 'vanaveda' ); ?></label>
						<select id="vv-cm-state" autocomplete="address-level1" class="vv-cm-input">
							<option value=""><?php esc_html_e( 'Select state', 'vanaveda' ); ?></option>
							<?php if ( is_array( $states ) ) :
								foreach ( $states as $code => $sname ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $sname ); ?></option>
								<?php endforeach;
							endif; ?>
						</select>
					</div>
					<div class="vv-cm-field">
						<label for="vv-cm-email" class="vv-cm-lbl"><?php esc_html_e( 'E-mail (optional)', 'vanaveda' ); ?></label>
						<input id="vv-cm-email" type="email" autocomplete="email" placeholder="you@example.com" class="vv-cm-input">
					</div>
					<div class="vv-cm-field">
						<span class="vv-cm-lbl"><?php esc_html_e( 'Address type', 'vanaveda' ); ?></span>
						<div class="vv-cm-type-row">
							<label><input type="radio" name="vv_cm_type" value="Home" checked> <?php esc_html_e( 'Home', 'vanaveda' ); ?></label>
							<label><input type="radio" name="vv_cm_type" value="Office"> <?php esc_html_e( 'Office', 'vanaveda' ); ?></label>
							<label><input type="radio" name="vv_cm_type" value="Others"> <?php esc_html_e( 'Others', 'vanaveda' ); ?></label>
						</div>
					</div>
				</div>

				<p id="vv-cm-s2-msg" hidden class="vv-cm-msg is-err"></p>
				<button type="button" id="vv-cm-s2-btn" class="vv-cm-cta"><?php esc_html_e( 'Continue to Payment →', 'vanaveda' ); ?></button>
			</div>

			<!-- STEP 3: PAYMENT & PLACE ORDER -->
			<div class="vv-cm-pane" data-vv-cm-pane="3" hidden>
				<div class="vv-cm-addr-card">
					<div>
						<span id="vv-cm-sum-type" class="vv-cm-ver-pill">Home</span>
						<p id="vv-cm-sum-name" class="vv-cm-sum-name"></p>
						<p id="vv-cm-sum-addr" class="vv-cm-sum-addr"></p>
						<p id="vv-cm-sum-phone" class="vv-cm-sum-phone tabular-nums"></p>
					</div>
					<button type="button" id="vv-cm-edit-addr" class="vv-cm-mini-btn"><?php esc_html_e( 'Edit', 'vanaveda' ); ?></button>
				</div>

				<div id="vv-cm-ship-wrap" class="vv-cm-ship-wrap"></div>

				<div class="vv-cm-pay-card">
					<span class="vv-cm-pay-check">✓</span>
					<div>
						<p class="vv-cm-pay-title"><?php esc_html_e( 'Cash on delivery', 'vanaveda' ); ?></p>
						<p class="vv-cm-pay-sub"><?php esc_html_e( 'Pay with cash or UPI upon delivery.', 'vanaveda' ); ?></p>
					</div>
				</div>

				<p id="vv-cm-s3-msg" hidden class="vv-cm-msg is-err"></p>
				<button type="button" id="vv-cm-place-btn" class="vv-cm-cta"><?php esc_html_e( 'Place Order →', 'vanaveda' ); ?></button>
			</div>
		</div>
	</div>
</div>
