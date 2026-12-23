<?php
/**
 * WooCommerce Shopping Cart Template (Krishna Ayurved inspired layout).
 *
 * Keeps WooCommerce cart form/totals hooks so quantity, remove and coupon
 * actions work through WooCommerce's own handlers and AJAX refresh.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );

$cart_count  = WC()->cart->get_cart_contents_count();
$cart_subtotal = (float) WC()->cart->get_subtotal();
$threshold_raw = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) );
$threshold     = ( is_numeric( $threshold_raw ) && (float) $threshold_raw > 0 ) ? (float) $threshold_raw : 399.0;
$eligible      = $cart_subtotal >= $threshold;
$remaining     = max( 0, $threshold - $cart_subtotal );
$progress      = min( 100, ( $cart_subtotal / $threshold ) * 100 );
?>
<main id="main-content" class="flex-1 vv-cart-main">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="vv-cart-wrap">
		<div class="woocommerce vv-cart-page">
			<div class="vv-cart-head">
				<div class="vv-cart-head-copy">
					<h1 class="vv-cart-title"><?php esc_html_e( 'Your cart', 'vanaveda' ); ?></h1>
					<p class="vv-cart-ship-msg" data-vv-ship-msg data-vv-threshold="<?php echo esc_attr( $threshold ); ?>">
						<?php
						if ( $eligible ) {
							esc_html_e( 'Congratulations! You are eligible for free shipping!', 'vanaveda' );
						} else {
							printf(
								/* translators: %s: remaining amount for free shipping */
								wp_kses_post( __( 'Add %s more to get free shipping!', 'vanaveda' ) ),
								wp_kses_post( wc_price( $remaining ) )
							);
						}
						?>
					</p>
					<div class="vv-cart-ship-bar" aria-hidden="true">
						<span data-vv-ship-bar style="width:<?php echo esc_attr( $progress ); ?>%"></span>
					</div>
				</div>
				<a class="vv-cart-continue" href="<?php echo esc_url( vanaveda_shop_url() ); ?>">
					<?php esc_html_e( 'Continue shopping', 'vanaveda' ); ?>
				</a>
			</div>

			<div class="woocommerce-notices-wrapper"><?php wc_print_notices(); ?></div>

			<div class="vv-cart-grid">
				<form class="woocommerce-cart-form vv-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
					<?php do_action( 'woocommerce_before_cart_table' ); ?>

					<table class="shop_table shop_table_responsive cart woocommerce-cart-form__contents vv-cart-table" cellspacing="0">
						<thead>
							<tr>
								<th class="product-thumbnail"><span class="screen-reader-text"><?php esc_html_e( 'Product image', 'vanaveda' ); ?></span></th>
								<th class="product-name"><?php esc_html_e( 'Product', 'vanaveda' ); ?></th>
								<th class="product-price"><?php esc_html_e( 'Price', 'vanaveda' ); ?></th>
								<th class="product-quantity"><?php esc_html_e( 'Quantity', 'vanaveda' ); ?></th>
								<th class="product-subtotal"><?php esc_html_e( 'Total', 'vanaveda' ); ?></th>
								<th class="product-remove"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'vanaveda' ); ?></span></th>
							</tr>
						</thead>
						<tbody>
							<?php do_action( 'woocommerce_before_cart_contents' ); ?>

							<?php
							foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
								$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
								$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

								if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
									continue;
								}
								$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
								$product_name      = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
								$vv_img_url        = function_exists( 'vanaveda_product_image_url' ) ? vanaveda_product_image_url( $_product, 'woocommerce_thumbnail' ) : '';
								$thumbnail         = $vv_img_url
									? '<img src="' . esc_url( $vv_img_url ) . '" alt="' . esc_attr( $_product->get_name() ) . '" class="w-20 h-20 object-cover rounded" loading="lazy">'
									: apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
								$regular_unit      = (float) $_product->get_regular_price();
								$active_unit       = (float) $_product->get_price();
								$line_total        = WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] );
								$remove_url        = wc_get_cart_remove_url( $cart_item_key );
								$item_data         = wc_get_formatted_cart_item_data( $cart_item );
								$max_qty           = $_product->get_max_purchase_quantity();
								?>
								<tr class="woocommerce-cart-form__cart-item cart_item">
									<td class="product-thumbnail">
										<?php if ( $product_permalink ) : ?>
											<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo wp_kses_post( $thumbnail ); ?></a>
										<?php else : ?>
											<?php echo wp_kses_post( $thumbnail ); ?>
										<?php endif; ?>
									</td>

									<td class="product-name" data-title="<?php esc_attr_e( 'Product', 'vanaveda' ); ?>">
										<?php if ( $product_permalink ) : ?>
											<a class="vv-cart-item-name" href="<?php echo esc_url( $product_permalink ); ?>"><?php echo wp_kses_post( $product_name ); ?></a>
										<?php else : ?>
											<span class="vv-cart-item-name"><?php echo wp_kses_post( $product_name ); ?></span>
										<?php endif; ?>
										<?php if ( $item_data ) : ?>
											<div class="vv-cart-item-meta"><?php echo wp_kses_post( $item_data ); ?></div>
										<?php endif; ?>
									</td>

									<td class="product-price" data-title="<?php esc_attr_e( 'Price', 'vanaveda' ); ?>">
										<span class="vv-cart-unit-price">
											<?php if ( $regular_unit > $active_unit && $regular_unit > 0 ) : ?>
												<del><?php echo wp_kses_post( wc_price( $regular_unit ) ); ?></del>
												<ins><?php echo wp_kses_post( wc_price( $active_unit ) ); ?></ins>
											<?php else : ?>
												<?php echo wp_kses_post( wc_price( $active_unit ) ); ?>
											<?php endif; ?>
										</span>
									</td>

									<td class="product-quantity" data-title="<?php esc_attr_e( 'Quantity', 'vanaveda' ); ?>">
										<div class="vv-cart-qty">
											<button type="button" class="vv-cart-qty-dec" aria-label="<?php esc_attr_e( 'Decrease quantity', 'vanaveda' ); ?>">
												<?php echo vanaveda_icon( 'remove', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</button>
											<input
												type="number"
												class="vv-cart-qty-input qty"
												name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]"
												value="<?php echo esc_attr( $cart_item['quantity'] ); ?>"
												min="0"
												<?php if ( $max_qty > 0 ) : ?>max="<?php echo esc_attr( $max_qty ); ?>"<?php endif; ?>
												inputmode="numeric"
												aria-label="<?php esc_attr_e( 'Quantity', 'vanaveda' ); ?>"
											>
											<button type="button" class="vv-cart-qty-inc" aria-label="<?php esc_attr_e( 'Increase quantity', 'vanaveda' ); ?>">
												<?php echo vanaveda_icon( 'add', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</button>
										</div>
									</td>

									<td class="product-subtotal" data-title="<?php esc_attr_e( 'Total', 'vanaveda' ); ?>">
										<span class="vv-cart-line-total">
											<?php if ( $regular_unit > $active_unit && $regular_unit > 0 ) : ?>
												<del><?php echo wp_kses_post( wc_price( $regular_unit * $cart_item['quantity'] ) ); ?></del>
											<?php endif; ?>
											<ins><?php echo wp_kses_post( $line_total ); ?></ins>
										</span>
									</td>

									<td class="product-remove">
										<?php
										echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
											'woocommerce_cart_item_remove_link',
											sprintf(
												'<a role="button" href="%s" class="remove vv-cart-remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">%s</a>',
												esc_url( $remove_url ),
												esc_attr( sprintf( __( 'Remove %s from cart', 'vanaveda' ), wp_strip_all_tags( $product_name ) ) ),
												esc_attr( $product_id ),
												esc_attr( $_product->get_sku() ),
												vanaveda_icon( 'delete', 'text-[22px]' )
											),
											$cart_item_key
										);
										?>
									</td>
								</tr>
							<?php endforeach; ?>

							<?php do_action( 'woocommerce_after_cart_contents' ); ?>
						</tbody>
					</table>

					<?php do_action( 'woocommerce_after_cart_table' ); ?>

					<div class="vv-cart-actions">
						<button type="submit" class="button vv-cart-update-btn" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'vanaveda' ); ?>">
							<?php esc_html_e( 'Update cart', 'vanaveda' ); ?>
						</button>
						<?php do_action( 'woocommerce_cart_actions' ); ?>
						<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
					</div>
				</form>

				<div class="cart-collaterals vv-cart-collaterals">
					<?php
					do_action( 'woocommerce_before_cart_collaterals' );
					woocommerce_cart_totals();
					do_action( 'woocommerce_after_cart_collaterals' );
					?>
				</div>
			</div>

			<?php
			// "You'll love this too" recommendations: configured cross-sells, else popular products.
			$recommended = array();
			foreach ( WC()->cart->get_cross_sells() as $cross_sell_id ) {
				$cross_sell_product = wc_get_product( $cross_sell_id );
				if ( $cross_sell_product ) {
					$recommended[] = $cross_sell_product;
				}
			}

			if ( empty( $recommended ) ) {
				$in_cart     = array_filter( array_map( static fn( $item ) => (int) $item['product_id'], WC()->cart->get_cart() ) );
				$recommended = wc_get_products(
					array(
						'limit'   => 8,
						'status'  => 'publish',
						'orderby' => 'popularity',
						'exclude' => $in_cart,
					)
				);
			}
			$recommended = array_slice( array_filter( $recommended ), 0, 4 );
			if ( ! empty( $recommended ) ) :
				?>
				<section class="vv-cart-recs" aria-labelledby="vv-cart-recs-title">
					<div class="vv-cart-recs-head">
						<h2 id="vv-cart-recs-title" class="vv-cart-recs-title"><?php esc_html_e( "You'll love this too", 'vanaveda' ); ?></h2>
						<a class="vv-cart-recs-all" href="<?php echo esc_url( vanaveda_shop_url() ); ?>"><?php esc_html_e( 'View all', 'vanaveda' ); ?></a>
					</div>
					<div class="vv-cart-recs-grid">
						<?php
						foreach ( $recommended as $rec_product ) {
							get_template_part( 'template-parts/components/product-card', null, array( 'product' => $rec_product ) );
						}
						?>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php do_action( 'woocommerce_after_cart' ); ?>
