<?php
/**
 * Cart totals (Krishna Ayurved inspired bill summary card).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

// Savings = catalog sale discount + cart discounts.
$savings = 0.0;
foreach ( WC()->cart->get_cart() as $cart_item ) {
	$_product = $cart_item['data'] ?? null;
	if ( ! $_product || ! method_exists( $_product, 'get_regular_price' ) ) {
		continue;
	}
	$regular = (float) $_product->get_regular_price();
	$active  = (float) $_product->get_price();
	if ( $regular > $active && $regular > 0 ) {
		$savings += ( $regular - $active ) * (int) $cart_item['quantity'];
	}
}
$savings += (float) WC()->cart->get_discount_total();
?>
<div class="cart_totals vv-cart-summary <?php echo WC()->customer->has_calculated_shipping() ? 'calculated_shipping' : ''; ?>" data-vv-subtotal="<?php echo esc_attr( WC()->cart->get_subtotal() ); ?>" data-vv-count="<?php echo esc_attr( WC()->cart->get_cart_contents_count() ); ?>">
	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<?php if ( wc_coupons_enabled() ) : ?>
		<form class="vv-cart-coupon" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
			<label for="coupon_code" class="vv-cart-field-label"><?php esc_html_e( 'Discount code', 'vanaveda' ); ?></label>
			<div class="vv-cart-inline-field">
				<input type="text" name="coupon_code" id="coupon_code" class="input-text" value="" placeholder="<?php esc_attr_e( 'Enter discount code', 'vanaveda' ); ?>" autocomplete="off">
				<button type="submit" name="apply_coupon" value="<?php esc_attr_e( 'Apply', 'vanaveda' ); ?>" class="button vv-cart-inline-btn"><?php esc_html_e( 'Apply', 'vanaveda' ); ?></button>
			</div>
			<?php do_action( 'woocommerce_cart_coupon' ); ?>
			<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		</form>
	<?php endif; ?>

	<div class="vv-cart-share">
		<label for="vv-cart-share-link" class="vv-cart-field-label"><?php esc_html_e( 'Share link', 'vanaveda' ); ?></label>
		<div class="vv-cart-inline-field">
			<input type="text" id="vv-cart-share-link" value="<?php echo esc_url( wc_get_cart_url() ); ?>" readonly>
			<button type="button" class="button vv-cart-inline-btn vv-cart-copy-link" data-copy-link="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Copy link', 'vanaveda' ); ?></button>
		</div>
	</div>

	<dl class="vv-cart-summary-list">
		<div class="vv-cart-summary-row cart-subtotal">
			<dt><?php esc_html_e( 'Subtotal', 'vanaveda' ); ?></dt>
			<dd><?php wc_cart_totals_subtotal_html(); ?></dd>
		</div>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<div class="vv-cart-summary-row cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<dt><?php wc_cart_totals_coupon_label( $coupon ); ?></dt>
				<dd><?php wc_cart_totals_coupon_html( $coupon ); ?></dd>
			</div>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() ) : ?>
			<?php do_action( 'woocommerce_cart_totals_before_shipping' ); ?>
			<div class="vv-cart-summary-row shipping">
				<dt><?php esc_html_e( 'Shipping', 'vanaveda' ); ?></dt>
				<dd>
					<?php if ( WC()->cart->get_shipping_total() > 0 ) : ?>
						<?php echo wp_kses_post( wc_price( WC()->cart->get_shipping_total() ) ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Calculated at checkout', 'vanaveda' ); ?>
					<?php endif; ?>
				</dd>
			</div>
			<?php do_action( 'woocommerce_cart_totals_after_shipping' ); ?>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<div class="vv-cart-summary-row fee">
				<dt><?php echo esc_html( $fee->name ); ?></dt>
				<dd><?php wc_cart_totals_fee_html( $fee ); ?></dd>
			</div>
		<?php endforeach; ?>

		<?php
		if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) {
			if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
				foreach ( WC()->cart->get_tax_totals() as $code => $tax ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					?>
					<div class="vv-cart-summary-row tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
						<dt><?php echo esc_html( $tax->label ); ?></dt>
						<dd><?php echo wp_kses_post( $tax->formatted_amount ); ?></dd>
					</div>
					<?php
				}
			} else {
				?>
				<div class="vv-cart-summary-row tax-total">
					<dt><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></dt>
					<dd><?php wc_cart_totals_taxes_total_html(); ?></dd>
				</div>
				<?php
			}
		}
		?>

		<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

		<div class="vv-cart-summary-row order-total">
			<dt><?php esc_html_e( 'Total', 'vanaveda' ); ?></dt>
			<dd><?php wc_cart_totals_order_total_html(); ?></dd>
		</div>

		<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>
	</dl>

	<?php if ( $savings > 0.01 ) : ?>
		<p class="vv-cart-saved"><?php echo wp_kses_post( sprintf( __( "You've saved %s!", 'vanaveda' ), wc_price( $savings ) ) ); ?></p>
	<?php endif; ?>

	<p class="vv-cart-tax-note"><?php esc_html_e( 'Tax included. Shipping calculated at checkout.', 'vanaveda' ); ?></p>

	<div class="wc-proceed-to-checkout vv-cart-checkout">
		<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="checkout-button button alt wc-forward vv-cart-checkout-btn">
			<?php esc_html_e( 'Check out', 'vanaveda' ); ?>
			<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</div>

	<div class="vv-cart-secure">
		<?php echo vanaveda_icon( 'lock', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<span><?php esc_html_e( 'Secure checkout · UPI, Cards, NetBanking & Cash on Delivery', 'vanaveda' ); ?></span>
	</div>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>
</div>
