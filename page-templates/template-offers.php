<?php
/**
 * Template Name: Offers & Deals
 *
 * Live WooCommerce deals page: combo offers, on-sale products and store-wide perks.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

get_header();

$combo_slug     = function_exists( 'vanaveda_get_combo_category_slug' ) ? vanaveda_get_combo_category_slug() : '';
$combo_products = array();
if ( vanaveda_wc_active() && '' !== $combo_slug ) {
	$combo_products = wc_get_products(
		array(
			'limit'    => -1,
			'status'   => 'publish',
			'category' => array( $combo_slug ),
			'orderby'  => 'date',
			'order'    => 'DESC',
		)
	);
}

$max_discount = 0;
foreach ( $combo_products as $cp ) {
	$d = vanaveda_discount_pct( (float) $cp->get_regular_price(), (float) $cp->get_price() );
	if ( $d > $max_discount ) {
		$max_discount = $d;
	}
}

// Single products currently on sale (exclude combos, which have their own section).
$sale_products = array();
if ( vanaveda_wc_active() && function_exists( 'wc_get_product_ids_on_sale' ) ) {
	$sale_ids = wc_get_product_ids_on_sale();
	if ( ! empty( $sale_ids ) ) {
		$candidates = wc_get_products(
			array(
				'limit'   => 8,
				'status'  => 'publish',
				'include' => $sale_ids,
				'orderby' => 'date',
				'order'   => 'DESC',
			)
		);
		foreach ( $candidates as $sp ) {
			$sp_cats = wp_get_post_terms( $sp->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
			if ( is_array( $sp_cats ) && in_array( $combo_slug, $sp_cats, true ) ) {
				continue;
			}
			if ( '' === $sp->get_price() || null === $sp->get_price() ) {
				continue;
			}
			$sale_products[] = $sp;
		}
	}
}

$free_threshold = vanaveda_free_shipping_threshold();
$free_note      = sprintf( __( 'Free delivery on orders above %s', 'vanaveda' ), vanaveda_format_inr( $free_threshold ) );
$consult_url    = vanaveda_book_appointment_url();
$shop_url       = vanaveda_shop_url();
$combo_url      = '' !== $combo_slug ? vanaveda_cat_url( $combo_slug ) : $shop_url;
?>
<main id="main-content" class="flex-1 vv-combo-page vv-offers-page">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="vv-combo-hero vv-offers-hero">
		<div class="vv-min-container vv-combo-hero-inner">
			<div class="vv-combo-hero-copy">
				<span class="vv-combo-hero-eyebrow"><?php esc_html_e( 'Exclusive Savings · Limited Period', 'vanaveda' ); ?></span>
				<h1 class="vv-combo-hero-title"><?php esc_html_e( 'Offers & Deals', 'vanaveda' ); ?></h1>
				<p class="vv-combo-hero-desc"><?php esc_html_e( 'Save more on your Ayurvedic essentials. Handpicked combo packs, seasonal price drops and store-wide perks — all in one place.', 'vanaveda' ); ?></p>
				<div class="vv-combo-hero-chips">
					<?php if ( $max_discount > 0 ) : ?>
						<span class="vv-combo-chip"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg><?php echo esc_html( sprintf( __( 'Up to %d%% off combos', 'vanaveda' ), $max_discount ) ); ?></span>
					<?php endif; ?>
					<span class="vv-combo-chip"><?php echo vanaveda_icon( 'local_shipping', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $free_note ); ?></span>
					<span class="vv-combo-chip"><?php echo vanaveda_icon( 'payments', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'COD & secure online payment', 'vanaveda' ); ?></span>
				</div>
			</div>
			<?php if ( $max_discount > 0 ) : ?>
				<div class="vv-combo-hero-count vv-offers-hero-badge">
					<span class="vv-combo-hero-count-num tabular-nums"><?php echo esc_html( $max_discount . '%' ); ?></span>
					<span class="vv-combo-hero-count-lbl"><?php esc_html_e( 'Max Off', 'vanaveda' ); ?></span>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( ! empty( $combo_products ) ) : ?>
		<section class="vv-offer-section" aria-labelledby="offer-combos-heading">
			<div class="vv-min-container">
				<div class="vv-offer-section-head">
					<div>
						<span class="vv-offer-eyebrow"><?php esc_html_e( 'Bundle & Save', 'vanaveda' ); ?></span>
						<h2 id="offer-combos-heading" class="vv-offer-heading"><?php esc_html_e( 'Combo Offers', 'vanaveda' ); ?></h2>
						<p class="vv-offer-sub"><?php esc_html_e( 'Complete Ayurvedic routines together — at a better price than buying separately.', 'vanaveda' ); ?></p>
					</div>
					<a href="<?php echo esc_url( $combo_url ); ?>" class="vv-combo-viewall">
						<span><?php esc_html_e( 'View all combos', 'vanaveda' ); ?></span>
						<span aria-hidden="true">→</span>
					</a>
				</div>

				<div class="vv-combo-archive-grid">
					<?php foreach ( $combo_products as $product ) : ?>
						<?php
						$pid     = $product->get_id();
						$p_img   = ( function_exists( 'vanaveda_product_hover_url' ) ? vanaveda_product_hover_url( $product ) : '' ) ?: vanaveda_product_image_url( $product, 'medium_large' );
						$p_short = $product->get_short_description() ?: $product->get_description();
						$p_short = wp_strip_all_tags( $p_short );
						$p_reg   = (float) $product->get_regular_price();
						$p_sale  = (float) $product->get_price();
						$p_off   = vanaveda_discount_pct( $p_reg, $p_sale );
						?>
						<article class="vv-combo-archive-card">
							<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="vv-combo-archive-img" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
								<img src="<?php echo esc_url( $p_img ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" class="vv-card-img vv-card-img-main vv-card-hover-fill" loading="lazy" width="300" height="300">
							</a>
							<div class="vv-combo-archive-body">
								<?php if ( $p_off > 0 ) : ?>
									<span class="vv-combo-archive-save"><?php echo esc_html( sprintf( __( 'Save %d%%', 'vanaveda' ), $p_off ) ); ?></span>
								<?php else : ?>
									<span class="vv-combo-archive-save"><?php esc_html_e( 'Combo Pack', 'vanaveda' ); ?></span>
								<?php endif; ?>
								<h3 class="vv-combo-archive-title">
									<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
								</h3>
								<?php if ( $p_short ) : ?>
									<p class="vv-combo-archive-desc"><?php echo esc_html( $p_short ); ?></p>
								<?php endif; ?>
								<div class="vv-combo-archive-prices">
									<span class="vv-combo-archive-now tabular-nums"><?php echo esc_html( vanaveda_format_inr( $p_sale ) ); ?></span>
									<?php if ( $p_reg > $p_sale ) : ?>
										<s class="vv-combo-archive-was tabular-nums"><?php echo esc_html( vanaveda_format_inr( $p_reg ) ); ?></s>
									<?php endif; ?>
								</div>
								<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" class="vv-combo-archive-btn vv-ajax-add-to-cart">
									<span data-design-text-token="label-md"><?php esc_html_e( 'Add to Cart', 'vanaveda' ); ?></span>
									<?php echo vanaveda_icon( 'shopping_bag', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</button>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $sale_products ) ) : ?>
		<section class="vv-offer-section vv-offer-section-alt" aria-labelledby="offer-products-heading">
			<div class="vv-min-container">
				<div class="vv-offer-section-head">
					<div>
						<span class="vv-offer-eyebrow"><?php esc_html_e( 'Price Drops', 'vanaveda' ); ?></span>
						<h2 id="offer-products-heading" class="vv-offer-heading"><?php esc_html_e( 'Product Offers', 'vanaveda' ); ?></h2>
						<p class="vv-offer-sub"><?php esc_html_e( 'Individual Ayurvedic favourites at a reduced price — while stocks last.', 'vanaveda' ); ?></p>
					</div>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-combo-viewall">
						<span><?php esc_html_e( 'Shop all', 'vanaveda' ); ?></span>
						<span aria-hidden="true">→</span>
					</a>
				</div>
				<div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 items-stretch">
					<?php
					foreach ( $sale_products as $sale_product ) {
						get_template_part( 'template-parts/components/product-card', null, array( 'product' => $sale_product ) );
					}
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="vv-offer-perks-section" aria-labelledby="offer-perks-heading">
		<div class="vv-min-container">
			<div class="vv-offer-section-head">
				<div>
					<span class="vv-offer-eyebrow"><?php esc_html_e( 'Store Perks', 'vanaveda' ); ?></span>
					<h2 id="offer-perks-heading" class="vv-offer-heading"><?php esc_html_e( 'More Ways to Save', 'vanaveda' ); ?></h2>
					<p class="vv-offer-sub"><?php esc_html_e( 'Every order comes with these benefits — no coupon needed.', 'vanaveda' ); ?></p>
				</div>
			</div>
			<div class="vv-offer-perks-grid">
				<div class="vv-offer-perk">
					<span class="vv-offer-perk-icon"><?php echo vanaveda_icon( 'local_shipping', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="vv-offer-perk-title"><?php esc_html_e( 'Free Delivery', 'vanaveda' ); ?></h3>
					<p class="vv-offer-perk-desc"><?php echo esc_html( $free_note ); ?>.</p>
				</div>
				<div class="vv-offer-perk">
					<span class="vv-offer-perk-icon"><?php echo vanaveda_icon( 'payments', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="vv-offer-perk-title"><?php esc_html_e( 'Cash on Delivery', 'vanaveda' ); ?></h3>
					<p class="vv-offer-perk-desc"><?php esc_html_e( 'Pay at your doorstep. UPI, cards and NetBanking also accepted.', 'vanaveda' ); ?></p>
				</div>
				<div class="vv-offer-perk">
					<span class="vv-offer-perk-icon"><?php echo vanaveda_icon( 'eco', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="vv-offer-perk-title"><?php esc_html_e( '100% Ayurvedic', 'vanaveda' ); ?></h3>
					<p class="vv-offer-perk-desc"><?php esc_html_e( 'Herbal formulations made with authentic ingredients and no harsh chemicals.', 'vanaveda' ); ?></p>
				</div>
				<div class="vv-offer-perk">
					<span class="vv-offer-perk-icon"><?php echo vanaveda_icon( 'support_agent', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="vv-offer-perk-title"><?php esc_html_e( 'Expert Guidance', 'vanaveda' ); ?></h3>
					<p class="vv-offer-perk-desc"><?php esc_html_e( 'Not sure what suits you? Talk to our Ayurvedic expert before you buy.', 'vanaveda' ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<section class="vv-offer-cta-section">
		<div class="vv-min-container">
			<div class="vv-offer-cta">
				<div>
					<span class="vv-offer-cta-eyebrow"><?php esc_html_e( 'Need help choosing?', 'vanaveda' ); ?></span>
					<h2 class="vv-offer-cta-title"><?php esc_html_e( 'Get a personalised Ayurvedic routine', 'vanaveda' ); ?></h2>
					<p class="vv-offer-cta-desc"><?php esc_html_e( 'Our experts will help you pick the right products or combo for your health goal.', 'vanaveda' ); ?></p>
				</div>
				<div class="vv-offer-cta-actions">
					<a href="<?php echo esc_url( $consult_url ); ?>" class="vv-offer-cta-btn">
						<span><?php esc_html_e( 'Talk to an Expert', 'vanaveda' ); ?></span>
						<?php echo vanaveda_icon( 'arrow_forward', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-offer-cta-link"><?php esc_html_e( 'Browse all products', 'vanaveda' ); ?></a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
