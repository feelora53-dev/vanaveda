<?php
/**
 * Minimalist WooCommerce Category / Concern / Ingredient Archive Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$term        = get_queried_object();
$term_name   = ( $term && ! is_wp_error( $term ) ) ? $term->name : __( 'Ayurvedic Category', 'vanaveda' );
$term_desc   = ( $term && ! is_wp_error( $term ) && $term->description ) ? $term->description : __( 'Classical Ayurvedic formulations crafted for daily care.', 'vanaveda' );
$term_url    = ( $term && ! is_wp_error( $term ) ) ? get_term_link( $term ) : vanaveda_shop_url();
$subterms    = ( $term && ! is_wp_error( $term ) && is_taxonomy_hierarchical( $term->taxonomy ) )
	? get_terms( array( 'taxonomy' => $term->taxonomy, 'parent' => $term->term_id, 'hide_empty' => true ) )
	: array();
global $wp_query;
$total_found = (int) $wp_query->found_posts;

$combo_slug = function_exists( 'vanaveda_get_combo_category_slug' ) ? vanaveda_get_combo_category_slug() : '';
$is_combo   = ( $term && ! is_wp_error( $term ) && '' !== $combo_slug && $term->slug === $combo_slug );

if ( $is_combo ) :
	$free_threshold = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) );
	$free_note      = ( $free_threshold && is_numeric( $free_threshold ) )
		? sprintf( __( 'Free delivery above %s', 'vanaveda' ), vanaveda_format_inr( $free_threshold ) )
		: __( 'Free delivery above ₹399', 'vanaveda' );
	?>
	<main id="main-content" class="flex-1 vv-combo-page">
		<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

		<section class="vv-combo-hero">
			<div class="vv-min-container vv-combo-hero-inner">
				<div class="vv-combo-hero-copy">
					<span class="vv-combo-hero-eyebrow"><?php esc_html_e( 'Better together · Save more', 'vanaveda' ); ?></span>
					<h1 class="vv-combo-hero-title"><?php esc_html_e( 'Combo Deals', 'vanaveda' ); ?></h1>
					<p class="vv-combo-hero-desc"><?php esc_html_e( 'Curated Ayurvedic packs that work better together. Extra savings, complete routines and free delivery on qualifying orders.', 'vanaveda' ); ?></p>
					<div class="vv-combo-hero-chips">
						<span class="vv-combo-chip"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg><?php esc_html_e( 'Up to 25% extra savings', 'vanaveda' ); ?></span>
						<span class="vv-combo-chip"><?php echo vanaveda_icon( 'local_shipping', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $free_note ); ?></span>
						<span class="vv-combo-chip"><?php echo vanaveda_icon( 'verified_user', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( '100% Ayurvedic', 'vanaveda' ); ?></span>
					</div>
				</div>
				<div class="vv-combo-hero-count">
					<span class="vv-combo-hero-count-num tabular-nums"><?php echo esc_html( (string) $total_found ); ?></span>
					<span class="vv-combo-hero-count-lbl"><?php echo esc_html( _n( 'Combo Pack', 'Combo Packs', $total_found, 'vanaveda' ) ); ?></span>
				</div>
			</div>
		</section>

		<section class="vv-combo-list-section">
			<div class="vv-min-container">
				<?php if ( have_posts() ) : ?>
					<div class="vv-combo-archive-grid">
						<?php
						while ( have_posts() ) :
							the_post();
							global $product;
							if ( ! $product instanceof WC_Product ) {
								$product = wc_get_product( get_the_ID() );
							}
							if ( ! $product ) {
								continue;
							}
							$pid     = $product->get_id();
							$p_img   = ( function_exists( 'vanaveda_product_hover_url' ) ? vanaveda_product_hover_url( $product ) : '' ) ?: vanaveda_product_image_url( $product, 'medium_large' );
							$p_short = $product->get_short_description() ?: $product->get_description();
							$p_short = wp_strip_all_tags( $p_short );
							$p_reg   = (float) $product->get_regular_price();
							$p_sale  = (float) $product->get_price();
							$p_off   = vanaveda_discount_pct( $p_reg, $p_sale );
							$p_has   = '' !== $product->get_price() && null !== $product->get_price();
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
									<h2 class="vv-combo-archive-title">
										<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
									</h2>
									<?php if ( $p_short ) : ?>
										<p class="vv-combo-archive-desc"><?php echo esc_html( $p_short ); ?></p>
									<?php endif; ?>
									<div class="vv-combo-archive-prices">
										<?php if ( $p_has ) : ?>
											<span class="vv-combo-archive-now tabular-nums"><?php echo esc_html( vanaveda_format_inr( $p_sale ) ); ?></span>
											<?php if ( $p_reg > $p_sale ) : ?>
												<s class="vv-combo-archive-was tabular-nums"><?php echo esc_html( vanaveda_format_inr( $p_reg ) ); ?></s>
											<?php endif; ?>
										<?php else : ?>
											<span class="vv-combo-archive-now"><?php esc_html_e( 'Price on request', 'vanaveda' ); ?></span>
										<?php endif; ?>
									</div>
									<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" class="vv-combo-archive-btn vv-ajax-add-to-cart">
										<span data-design-text-token="label-md"><?php esc_html_e( 'Add to Cart', 'vanaveda' ); ?></span>
										<?php echo vanaveda_icon( 'shopping_bag', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</button>
								</div>
							</article>
						<?php endwhile; ?>
					</div>
					<div class="pt-6"><?php woocommerce_pagination(); ?></div>
				<?php else : ?>
					<?php wc_get_template( 'loop/no-products-found.php' ); ?>
				<?php endif; ?>
			</div>
		</section>
	</main>
	<?php
	get_footer();
	return;
endif;
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<!-- Clean Editorial Category Header -->
	<section class="border-b border-outline-variant pt-4 pb-6">
		<div class="vv-min-container">
			<div class="flex flex-col gap-2">
				<span class="vv-min-eyebrow">
					<?php echo esc_html( sprintf( _n( '%d Formulation', '%d Formulations', $total_found, 'vanaveda' ), $total_found ) ); ?>
				</span>
				<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php echo esc_html( $term_name ); ?></h1>
				<p class="font-body text-body-md text-on-surface-variant max-w-prose"><?php echo esc_html( $term_desc ); ?></p>
			</div>

			<?php if ( ! empty( $subterms ) && ! is_wp_error( $subterms ) ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Subcategories', 'vanaveda' ); ?>" class="flex items-center gap-6 pt-5 overflow-x-auto vv-scrollbar-none">
					<?php foreach ( $subterms as $st ) : ?>
						<a href="<?php echo esc_url( get_term_link( $st ) ); ?>" class="pb-2 text-on-surface-variant hover:text-primary font-body text-label-md whitespace-nowrap transition-colors">
							<?php echo esc_html( sprintf( '%s (%d)', $st->name, $st->count ) ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</section>

	<!-- Open Filters + Product Grid -->
	<section class="py-8 lg:py-12">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
				<aside class="vv-filter-sticky hidden lg:flex lg:col-span-3 lg:border-r lg:border-outline-variant lg:pr-6 flex-col gap-6">
					<?php get_template_part( 'template-parts/catalog/filter-sidebar', null, array( 'action_url' => $term_url ) ); ?>
				</aside>

				<div class="lg:col-span-9 flex flex-col gap-6">
					<div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-outline-variant">
						<div class="flex items-center gap-3">
							<button id="vv-mobile-filter-open" type="button" class="lg:hidden min-h-10 px-3.5 py-1.5 rounded border border-outline text-on-surface font-label text-label-md inline-flex items-center gap-1.5 hover:border-primary hover:text-primary transition-colors">
								<?php echo vanaveda_icon( 'tune', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Filters', 'vanaveda' ); ?></span>
							</button>
							<p class="font-body text-label-md text-on-surface-variant tabular-nums">
								<?php echo esc_html( sprintf( _n( '%d formulation', '%d formulations', $total_found, 'vanaveda' ), $total_found ) ); ?>
							</p>
						</div>

						<form method="get" class="flex items-center gap-2">
							<select name="orderby" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Sort products', 'vanaveda' ); ?>" class="vv-min-input appearance-none min-h-[40px] pl-3 pr-9 py-1.5 font-body text-label-md text-on-surface">
								<option value="popularity"><?php esc_html_e( 'Popularity', 'vanaveda' ); ?></option>
								<option value="date"><?php esc_html_e( 'Latest', 'vanaveda' ); ?></option>
								<option value="price"><?php esc_html_e( 'Price: Low to High', 'vanaveda' ); ?></option>
								<option value="price-desc"><?php esc_html_e( 'Price: High to Low', 'vanaveda' ); ?></option>
							</select>
						</form>
					</div>

					<?php if ( woocommerce_product_loop() ) : ?>
						<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch">
							<?php
							while ( have_posts() ) :
								the_post();
								global $product;
								get_template_part( 'template-parts/components/product-card', null, array( 'product' => $product ) );
							endwhile;
							?>
						</div>
						<div class="pt-6"><?php woocommerce_pagination(); ?></div>
					<?php else : ?>
						<?php wc_get_template( 'loop/no-products-found.php' ); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

</main>

<!-- Mobile Filter Drawer -->
<div id="mobile-filter-drawer" hidden class="fixed inset-0 z-50 bg-on-surface/50 flex justify-end lg:hidden" style="z-index: 80;" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Filter products', 'vanaveda' ); ?>">
	<div class="w-80 max-w-[85vw] h-full bg-surface p-6 overflow-y-auto flex flex-col gap-5">
		<div class="flex items-center justify-between border-b border-outline-variant pb-4">
			<span class="font-title text-title-md text-primary"><?php esc_html_e( 'Filters', 'vanaveda' ); ?></span>
			<button id="vv-mobile-filter-close" type="button" aria-label="<?php esc_attr_e( 'Close filters', 'vanaveda' ); ?>" class="w-10 h-10 rounded flex items-center justify-center hover:bg-surface-container"><?php echo vanaveda_icon( 'close', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
		<?php get_template_part( 'template-parts/catalog/filter-sidebar', null, array( 'action_url' => $term_url, 'is_mobile_drawer' => true ) ); ?>
	</div>
</div>
<?php get_footer();