<?php
/**
 * Side Shopping Bag drawer content (refreshed via AJAX fragments).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$cart    = $args['cart'] ?? null;
$items   = ( $cart && function_exists( 'WC' ) ) ? $cart->get_cart() : array();
$count   = $cart ? (int) $cart->get_cart_contents_count() : 0;
$applied = $cart ? (array) $cart->get_applied_coupons() : array();
$coupon_totals = $cart ? (array) $cart->get_coupon_discount_totals() : array();

$items_total     = 0.0;
$mrp_total       = 0.0;
$coupon_savings  = 0.0;

foreach ( $items as $item ) {
	$product     = $item['data'] ?? null;
	if ( ! $product || ! is_object( $product ) ) {
		continue;
	}
	$qty        = (int) ( $item['quantity'] ?? 0 );
	$line_total = (float) ( $item['line_subtotal'] ?? $item['line_total'] ?? 0 );
	$unit_price = $qty > 0 ? ( $line_total / $qty ) : (float) $product->get_price();
	$regular    = (float) $product->get_regular_price();
	$items_total += $line_total;
	$mrp_total   += ( $regular > 0 ? $regular : $unit_price ) * $qty;
}
foreach ( $coupon_totals as $coupon_amount ) {
	$coupon_savings += (float) $coupon_amount;
}

$product_savings = max( 0, $mrp_total - $items_total );
$total_savings   = $product_savings + $coupon_savings;
$estimated_total = max( 0, $items_total - $coupon_savings );

$threshold = function_exists( 'vanaveda_free_shipping_threshold' ) ? vanaveda_free_shipping_threshold() : 399.0;
$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' );
$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$shop_url     = function_exists( 'vanaveda_shop_url' ) ? vanaveda_shop_url() : home_url( '/shop/' );

$suggestions = function_exists( 'vanaveda_cart_drawer_suggestions' ) ? vanaveda_cart_drawer_suggestions( 4, $cart ) : array();
$ship_note   = $estimated_total >= $threshold
	? __( 'Free delivery unlocked on this order', 'vanaveda' )
	: sprintf( __( 'Add %s more for free delivery', 'vanaveda' ), vanaveda_format_inr( $threshold - $estimated_total ) );
?>
<div id="vv-cart-drawer-inner" class="vv-cd-inner">
	<header class="vv-cd-head">
		<button type="button" class="vv-cd-back" data-vv-cd-close aria-label="<?php esc_attr_e( 'Close shopping bag', 'vanaveda' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
		</button>
		<h2 id="vv-cd-title" class="vv-cd-title"><?php echo esc_html( sprintf( __( 'Shopping Bag (%d)', 'vanaveda' ), $count ) ); ?></h2>
		<button type="button" class="vv-cd-close" data-vv-cd-close aria-label="<?php esc_attr_e( 'Close shopping bag', 'vanaveda' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
		</button>
	</header>

	<div class="vv-cd-trust">
		<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 1.8l2.5 2.2 3.3-.4 1.2 3.1 3 1.5-.7 3.2 2.1 2.6-2.1 2.6.7 3.2-3 1.5-1.2 3.1-3.3-.4L12 22.2l-2.5-2.2-3.3.4-1.2-3.1-3-1.5.7-3.2L.6 10 2.7 7.4l-.7-3.2 3-1.5 1.2-3.1 3.3.4L12 1.8z"></path><path d="M8.6 12.2l2.2 2.2 4.6-4.8" fill="none" stroke="#305724" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"></path></svg>
		<span><?php esc_html_e( 'Trusted Ayurvedic Care Since 2013', 'vanaveda' ); ?></span>
	</div>

	<div class="vv-cd-scroll">
		<?php if ( $count > 0 ) : ?>
			<div class="vv-cd-items">
				<?php foreach ( $items as $cart_item_key => $item ) : ?>
					<?php
					$product = $item['data'] ?? null;
					if ( ! $product || ! is_object( $product ) ) {
						continue;
					}
					$pid        = (int) $item['product_id'];
					$qty        = (int) $item['quantity'];
					$line_total = (float) $item['line_total'];
					$unit_price = $qty > 0 ? ( $line_total / $qty ) : (float) $product->get_price();
					$regular    = (float) $product->get_regular_price();
					$unit_save  = max( 0, $regular - $unit_price );
					$permalink  = $product->get_permalink();
					$img_url    = vanaveda_product_image_url( $product, 'woocommerce_thumbnail' );
					?>
					<div class="vv-cd-item" data-vv-cd-key="<?php echo esc_attr( $cart_item_key ); ?>" data-vv-cd-qty="<?php echo esc_attr( $qty ); ?>">
						<a class="vv-cd-item-img" href="<?php echo esc_url( $permalink ); ?>">
							<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy">
						</a>
						<div class="vv-cd-item-info">
							<a class="vv-cd-item-name" href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
							<div class="vv-cd-item-price">
								<span class="vv-cd-item-now"><?php echo esc_html( vanaveda_format_inr( $unit_price ) ); ?></span>
								<?php if ( $unit_save > 0 ) : ?>
									<s class="vv-cd-mrp"><?php echo esc_html( vanaveda_format_inr( $regular ) ); ?></s>
								<?php endif; ?>
							</div>
							<?php if ( $unit_save > 0 ) : ?>
								<span class="vv-cd-save-tag"><?php echo esc_html( sprintf( __( 'Save %s', 'vanaveda' ), vanaveda_format_inr( $unit_save ) ) ); ?></span>
							<?php endif; ?>
							<div class="vv-cd-item-row">
								<div class="vv-cd-qty" role="group" aria-label="<?php esc_attr_e( 'Quantity', 'vanaveda' ); ?>">
									<button type="button" class="vv-cd-qty-btn" data-vv-cd-qty-btn="dec" aria-label="<?php esc_attr_e( 'Decrease quantity', 'vanaveda' ); ?>">&minus;</button>
									<span class="vv-cd-qty-val" aria-live="polite"><?php echo esc_html( $qty ); ?></span>
									<button type="button" class="vv-cd-qty-btn" data-vv-cd-qty-btn="inc" aria-label="<?php esc_attr_e( 'Increase quantity', 'vanaveda' ); ?>">+</button>
								</div>
								<button type="button" class="vv-cd-remove" data-vv-cd-remove><?php esc_html_e( 'Remove', 'vanaveda' ); ?></button>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="vv-cd-coupon">
				<div class="vv-cd-coupon-head">
					<span class="vv-cd-coupon-title">
						<span class="vv-cd-coupon-ico" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"></path><circle cx="7.5" cy="7.5" r="1.2" fill="currentColor" stroke="none"></circle></svg>
						</span>
						<?php if ( $total_savings > 0 ) : ?>
							<?php echo esc_html( sprintf( __( 'Save %s', 'vanaveda' ), vanaveda_format_inr( $total_savings ) ) ); ?>
						<?php else : ?>
							<?php esc_html_e( 'Have a coupon code?', 'vanaveda' ); ?>
						<?php endif; ?>
					</span>
					<?php if ( ! empty( $applied ) ) : ?>
						<span class="vv-cd-coupons-applied">
							<?php foreach ( $applied as $code ) : ?>
								<span class="vv-cd-coupon-chip">
									<?php echo esc_html( strtoupper( (string) $code ) ); ?>
									<button type="button" data-vv-cd-remove-coupon="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Remove coupon %s', 'vanaveda' ), $code ) ); ?>">&times;</button>
								</span>
							<?php endforeach; ?>
						</span>
					<?php endif; ?>
				</div>
				<form class="vv-cd-coupon-form" data-vv-cd-coupon-form novalidate>
					<input type="text" name="coupon_code" class="vv-cd-coupon-input" placeholder="<?php esc_attr_e( 'Enter a coupon', 'vanaveda' ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'Coupon code', 'vanaveda' ); ?>">
					<button type="submit" class="vv-cd-coupon-apply"><?php esc_html_e( 'Apply', 'vanaveda' ); ?></button>
				</form>
				<p class="vv-cd-coupon-msg" data-vv-cd-coupon-msg hidden></p>
			</div>
		<?php else : ?>
			<div class="vv-cd-empty">
				<span class="vv-cd-empty-ico" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
				</span>
				<h3><?php esc_html_e( 'Your bag is empty', 'vanaveda' ); ?></h3>
				<p><?php esc_html_e( 'Add Ayurvedic wellness essentials to get started.', 'vanaveda' ); ?></p>
				<a href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop All', 'vanaveda' ); ?></a>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $suggestions ) ) : ?>
			<section class="vv-cd-sec" aria-label="<?php esc_attr_e( 'You may also like', 'vanaveda' ); ?>">
				<h3 class="vv-cd-sec-title"><?php esc_html_e( 'You may also like', 'vanaveda' ); ?></h3>
				<div class="vv-cd-sugs">
					<?php foreach ( $suggestions as $sp ) : ?>
						<?php
						$sp_price = (float) $sp->get_price();
						$sp_reg   = (float) $sp->get_regular_price();
						$sp_save  = max( 0, $sp_reg - $sp_price );
						?>
						<div class="vv-cd-sug">
							<a class="vv-cd-sug-img" href="<?php echo esc_url( $sp->get_permalink() ); ?>">
								<img src="<?php echo esc_url( vanaveda_product_image_url( $sp, 'woocommerce_thumbnail' ) ); ?>" alt="<?php echo esc_attr( $sp->get_name() ); ?>" loading="lazy">
							</a>
							<div class="vv-cd-sug-info">
								<a class="vv-cd-sug-name" href="<?php echo esc_url( $sp->get_permalink() ); ?>"><?php echo esc_html( $sp->get_name() ); ?></a>
								<div class="vv-cd-sug-price">
									<span class="vv-cd-sug-now"><?php echo esc_html( vanaveda_format_inr( $sp_price ) ); ?></span>
									<?php if ( $sp_save > 0 ) : ?>
										<s class="vv-cd-sug-mrp"><?php echo esc_html( vanaveda_format_inr( $sp_reg ) ); ?></s>
									<?php endif; ?>
								</div>
								<?php if ( $sp_save > 0 ) : ?>
									<span class="vv-cd-sug-save"><?php echo esc_html( sprintf( __( 'Save %s', 'vanaveda' ), vanaveda_format_inr( $sp_save ) ) ); ?></span>
								<?php endif; ?>
								<button type="button" class="vv-cd-sug-add vv-ajax-add-to-cart" data-product-id="<?php echo esc_attr( $sp->get_id() ); ?>"><?php esc_html_e( '+ Add', 'vanaveda' ); ?></button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>

	<?php if ( $count > 0 ) : ?>
		<footer class="vv-cd-foot">
			<?php if ( $total_savings > 0 ) : ?>
				<div class="vv-cd-savebar">
					<span aria-hidden="true">🎉</span>
					<span><?php echo esc_html( sprintf( __( "You're saving %s", 'vanaveda' ), vanaveda_format_inr( $total_savings ) ) ); ?></span>
					<span aria-hidden="true">🎉</span>
				</div>
			<?php endif; ?>

			<div class="vv-cd-foot-main">
				<button type="button" class="vv-cd-totalbtn" data-vv-cd-details aria-expanded="false" aria-controls="vv-cd-breakdown">
					<span class="vv-cd-total-lbl"><?php esc_html_e( 'Estimated Total', 'vanaveda' ); ?></span>
					<svg class="vv-cd-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
					<span class="vv-cd-total-val"><?php echo esc_html( vanaveda_format_inr( $estimated_total ) ); ?></span>
				</button>
				<a href="<?php echo esc_url( $checkout_url ); ?>" data-vv-checkout-open class="vv-cd-buy">
					<span class="vv-cd-buy-main"><?php esc_html_e( 'Buy Now', 'vanaveda' ); ?></span>
				</a>
			</div>

			<div id="vv-cd-breakdown" class="vv-cd-breakdown" hidden>
				<div class="vv-cd-bd-row">
					<span><?php esc_html_e( 'Items subtotal', 'vanaveda' ); ?></span>
					<strong><?php echo esc_html( vanaveda_format_inr( $items_total ) ); ?></strong>
				</div>
				<?php if ( $product_savings > 0 ) : ?>
					<div class="vv-cd-bd-row is-save">
						<span><?php esc_html_e( 'Product savings', 'vanaveda' ); ?></span>
						<strong>&minus;<?php echo esc_html( vanaveda_format_inr( $product_savings ) ); ?></strong>
					</div>
				<?php endif; ?>
				<?php if ( $coupon_savings > 0 ) : ?>
					<div class="vv-cd-bd-row is-save">
						<span><?php esc_html_e( 'Coupon discount', 'vanaveda' ); ?></span>
						<strong>&minus;<?php echo esc_html( vanaveda_format_inr( $coupon_savings ) ); ?></strong>
					</div>
				<?php endif; ?>
				<div class="vv-cd-bd-row">
					<span><?php esc_html_e( 'Delivery', 'vanaveda' ); ?></span>
					<strong>
						<?php
						echo esc_html(
							$estimated_total >= $threshold
								? __( 'Free', 'vanaveda' )
								: __( 'Calculated at checkout', 'vanaveda' )
						);
						?>
					</strong>
				</div>
			</div>

			<div class="vv-cd-foot-meta">
				<span class="vv-cd-shipnote"><?php echo esc_html( $ship_note ); ?></span>
				<a href="<?php echo esc_url( $cart_url ); ?>" class="vv-cd-viewbag"><?php esc_html_e( 'View Bag', 'vanaveda' ); ?></a>
			</div>
		</footer>
	<?php endif; ?>
</div>
