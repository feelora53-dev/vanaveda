<?php
/**
 * WooCommerce Checkout Template (Clean Single-Flow Address + Order Summary).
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
$raw_email       = (string) $checkout->get_value( 'billing_email' );
$show_email      = ( false !== strpos( $raw_email, '@phone.namoayurveda.local' ) ) ? '' : $raw_email;
$raw_phone       = preg_replace( '/\D+/', '', (string) $checkout->get_value( 'billing_phone' ) );
if ( strlen( $raw_phone ) > 10 ) {
	$raw_phone = substr( $raw_phone, -10 );
}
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

				<!-- Left Column: Clean Single Delivery & Contact Card -->
				<div class="vv-checkout-left">
					<section aria-labelledby="address-heading" class="vv-checkout-card">
						<div class="vv-checkout-card-head">
							<span class="vv-checkout-step">1</span>
							<div class="vv-checkout-card-title-wrap">
								<span class="vv-checkout-card-eyebrow"><?php esc_html_e( 'Delivery Details', 'vanaveda' ); ?></span>
								<h2 id="address-heading" class="vv-checkout-card-title"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></h2>
							</div>
							<?php if ( ! is_user_logged_in() ) : ?>
								<a href="<?php echo esc_url( vanaveda_account_url() ); ?>" data-auth-open="login" class="vv-checkout-signin">
									<?php esc_html_e( 'Login with OTP', 'vanaveda' ); ?>
								</a>
							<?php endif; ?>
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
							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_postcode" class="vv-checkout-label"><?php esc_html_e( 'Pincode *', 'vanaveda' ); ?></label>
								<input id="billing_postcode" name="billing_postcode" type="tel" inputmode="numeric" maxlength="6" required value="<?php echo esc_attr( $checkout->get_value( 'billing_postcode' ) ); ?>" placeholder="<?php esc_attr_e( 'Enter 6-digit Pincode (auto-fills City & State)', 'vanaveda' ); ?>" class="vv-checkout-input tabular-nums">
								<span id="vv-pin-autofill-msg" hidden class="vv-checkout-otp-sub"></span>
							</div>

							<div class="vv-checkout-field">
								<label for="billing_first_name" class="vv-checkout-label"><?php esc_html_e( 'First name *', 'vanaveda' ); ?></label>
								<input id="billing_first_name" name="billing_first_name" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_first_name' ) ); ?>" placeholder="<?php esc_attr_e( 'First name', 'vanaveda' ); ?>" class="vv-checkout-input">
							</div>

							<div class="vv-checkout-field">
								<label for="billing_last_name" class="vv-checkout-label"><?php esc_html_e( 'Last name *', 'vanaveda' ); ?></label>
								<input id="billing_last_name" name="billing_last_name" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_last_name' ) ); ?>" placeholder="<?php esc_attr_e( 'Last name', 'vanaveda' ); ?>" class="vv-checkout-input">
							</div>

							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_address_1" class="vv-checkout-label"><?php esc_html_e( 'Flat, house number, floor, building *', 'vanaveda' ); ?></label>
								<input id="billing_address_1" name="billing_address_1" type="text" required value="<?php echo esc_attr( $checkout->get_value( 'billing_address_1' ) ); ?>" placeholder="<?php esc_attr_e( 'House / Flat No., Building Name', 'vanaveda' ); ?>" class="vv-checkout-input">
							</div>

							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_address_2" class="vv-checkout-label"><?php esc_html_e( 'Area, street, sector, village *', 'vanaveda' ); ?></label>
								<input id="billing_address_2" name="billing_address_2" type="text" value="<?php echo esc_attr( $checkout->get_value( 'billing_address_2' ) ); ?>" placeholder="<?php esc_attr_e( 'Area, Street, Locality, Landmark', 'vanaveda' ); ?>" class="vv-checkout-input">
							</div>

							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_phone" class="vv-checkout-label"><?php esc_html_e( "Receiver's number *", 'vanaveda' ); ?></label>
								<div class="vv-checkout-phone">
									<span class="vv-checkout-prefix">+91</span>
									<input id="billing_phone" name="billing_phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" required value="<?php echo esc_attr( $raw_phone ); ?>" placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="vv-checkout-input tabular-nums">
								</div>
								<span class="vv-checkout-otp-sub"><?php esc_html_e( "We'll contact you on this number during delivery", 'vanaveda' ); ?></span>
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

							<div class="vv-checkout-field vv-checkout-field-full">
								<label for="billing_email" class="vv-checkout-label"><?php esc_html_e( 'E-mail (optional)', 'vanaveda' ); ?></label>
								<input id="billing_email" name="billing_email" type="email" value="<?php echo esc_attr( $show_email ); ?>" placeholder="you@example.com" class="vv-checkout-input">
								<span class="vv-checkout-otp-sub"><?php esc_html_e( 'Order delivery details will be sent here', 'vanaveda' ); ?></span>
							</div>

							<div class="vv-checkout-field vv-checkout-field-full">
								<span class="vv-checkout-label"><?php esc_html_e( 'Address type', 'vanaveda' ); ?></span>
								<div class="flex flex-wrap items-center gap-5 pt-1">
									<label class="inline-flex items-center gap-2 cursor-pointer text-[13.5px] font-medium text-on-surface">
										<input type="radio" name="vv_address_type" value="Home" checked style="accent-color:#305724;">
										<span><?php esc_html_e( 'Home', 'vanaveda' ); ?></span>
									</label>
									<label class="inline-flex items-center gap-2 cursor-pointer text-[13.5px] font-medium text-on-surface">
										<input type="radio" name="vv_address_type" value="Office" style="accent-color:#305724;">
										<span><?php esc_html_e( 'Office', 'vanaveda' ); ?></span>
									</label>
									<label class="inline-flex items-center gap-2 cursor-pointer text-[13.5px] font-medium text-on-surface">
										<input type="radio" name="vv_address_type" value="Others" style="accent-color:#305724;">
										<span><?php esc_html_e( 'Others', 'vanaveda' ); ?></span>
									</label>
								</div>
							</div>
						</div>
					</section>
				</div>

				<!-- Right Column: Sticky Order Summary & Payment -->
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
