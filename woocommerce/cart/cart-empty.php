<?php
/**
 * WooCommerce Empty Shopping Cart Template (Krishna Ayurved inspired).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );
?>
<main id="main-content" class="flex-1 vv-cart-main">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="vv-cart-wrap">
		<div class="woocommerce vv-cart-page">
			<div class="woocommerce-notices-wrapper"><?php wc_print_notices(); ?></div>

			<div class="wc-empty-cart-message">
				<div class="vv-cart-empty">
					<span class="vv-cart-empty-icon"><?php echo vanaveda_icon( 'shopping_bag', 'text-[40px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h1 class="vv-cart-empty-title"><?php esc_html_e( 'Oops! Your cart is empty!', 'vanaveda' ); ?></h1>
					<p class="vv-cart-empty-text"><?php esc_html_e( "There is nothing in your cart. Let's add some items.", 'vanaveda' ); ?></p>
					<a class="vv-cart-empty-btn" href="<?php echo esc_url( vanaveda_shop_url() ); ?>">
						<?php esc_html_e( 'Shop Now', 'vanaveda' ); ?>
						<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</div>
			</div>

			<section class="vv-cart-recs" aria-labelledby="vv-cart-recs-title">
				<div class="vv-cart-recs-head">
					<h2 id="vv-cart-recs-title" class="vv-cart-recs-title"><?php esc_html_e( "You'll love this too", 'vanaveda' ); ?></h2>
					<a class="vv-cart-recs-all" href="<?php echo esc_url( vanaveda_shop_url() ); ?>"><?php esc_html_e( 'View all', 'vanaveda' ); ?></a>
				</div>
				<div class="vv-cart-recs-grid">
					<?php
					$popular = wc_get_products(
						array(
							'limit'   => 4,
							'status'  => 'publish',
							'orderby' => 'popularity',
						)
					);
					foreach ( $popular as $prod ) {
						get_template_part( 'template-parts/components/product-card', null, array( 'product' => $prod ) );
					}
					?>
				</div>
			</section>
		</div>
	</section>
</main>
<?php do_action( 'woocommerce_after_cart' ); ?>
