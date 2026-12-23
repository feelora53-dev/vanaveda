<?php
/**
 * Minimalist WooCommerce Shop Archive Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$shop_url        = vanaveda_shop_url();
global $wp_query;
$total_found     = (int) $wp_query->found_posts;
$current_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'menu_order';
$cat_pills       = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 8 ) );
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<!-- Clean Editorial Shop Header -->
	<section class="border-b border-outline-variant pt-4 pb-6">
		<div class="vv-min-container">
			<div class="flex flex-col gap-2">
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Collection', 'vanaveda' ); ?></span>
				<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface">
					<?php woocommerce_page_title(); ?>
				</h1>
				<p class="font-body text-body-md text-on-surface-variant max-w-prose">
					<?php esc_html_e( 'Classical tailams, herbal supplements, churnas, and botanical skincare crafted fresh for daily Ayurvedic wellness.', 'vanaveda' ); ?>
				</p>
			</div>

			<?php if ( ! empty( $cat_pills ) && ! is_wp_error( $cat_pills ) ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Filter by product category', 'vanaveda' ); ?>" class="flex items-center gap-6 pt-5 overflow-x-auto vv-scrollbar-none">
					<a href="<?php echo esc_url( $shop_url ); ?>" class="pb-2 border-b-2 border-primary text-primary font-label text-label-md whitespace-nowrap">
						<?php echo esc_html( sprintf( __( 'All Products (%d)', 'vanaveda' ), $total_found ) ); ?>
					</a>
					<?php foreach ( $cat_pills as $cp ) :
						if ( 'uncategorized' === $cp->slug ) {
							continue;
						}
						?>
						<a href="<?php echo esc_url( get_term_link( $cp ) ); ?>" class="pb-2 text-on-surface-variant hover:text-primary font-body text-label-md whitespace-nowrap transition-colors">
							<?php echo esc_html( sprintf( '%s (%d)', $cp->name, $cp->count ) ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</section>

	<!-- Open Catalog Workspace -->
	<section class="py-8 lg:py-12">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
				<!-- Frameless Desktop Filter Sidebar -->
				<aside aria-label="<?php esc_attr_e( 'Product filters', 'vanaveda' ); ?>" class="vv-filter-sticky hidden lg:flex lg:col-span-3 lg:border-r lg:border-outline-variant lg:pr-6 flex-col gap-6">
					<?php get_template_part( 'template-parts/catalog/filter-sidebar', null, array( 'action_url' => $shop_url ) ); ?>
				</aside>

				<!-- Product Results Column -->
				<div class="lg:col-span-9 flex flex-col gap-6">
					<!-- Clean Frameless Toolbar -->
					<div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-outline-variant">
						<div class="flex items-center gap-3">
							<button id="vv-mobile-filter-open" type="button" class="lg:hidden min-h-10 px-3.5 py-1.5 rounded border border-outline text-on-surface font-label text-label-md inline-flex items-center gap-1.5 hover:border-primary hover:text-primary transition-colors">
								<?php echo vanaveda_icon( 'tune', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Filters', 'vanaveda' ); ?></span>
							</button>
							<p id="vv-shop-count" class="font-body text-label-md text-on-surface-variant tabular-nums">
								<?php echo esc_html( sprintf( _n( '%d formulation', '%d formulations', $total_found, 'vanaveda' ), $total_found ) ); ?>
							</p>
						</div>

						<form method="get" data-vv-sort-form class="flex items-center gap-2.5">
							<label for="vv-sort-select" class="hidden sm:inline font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Sort by', 'vanaveda' ); ?></label>
							<select id="vv-sort-select" name="orderby" class="vv-min-input appearance-none min-h-[40px] pl-3 pr-9 py-1.5 font-body text-label-md text-on-surface">
								<option value="popularity" <?php selected( $current_orderby, 'popularity' ); ?>><?php esc_html_e( 'Popularity', 'vanaveda' ); ?></option>
								<option value="date" <?php selected( $current_orderby, 'date' ); ?>><?php esc_html_e( 'Latest', 'vanaveda' ); ?></option>
								<option value="price" <?php selected( $current_orderby, 'price' ); ?>><?php esc_html_e( 'Price: Low to High', 'vanaveda' ); ?></option>
								<option value="price-desc" <?php selected( $current_orderby, 'price-desc' ); ?>><?php esc_html_e( 'Price: High to Low', 'vanaveda' ); ?></option>
								<option value="rating" <?php selected( $current_orderby, 'rating' ); ?>><?php esc_html_e( 'Customer Rating', 'vanaveda' ); ?></option>
							</select>
						</form>
					</div>

					<div id="vv-shop-results">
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
						<div class="pt-6">
							<?php
							global $wp_query;
							$total_pages = ( is_object( $wp_query ) && isset( $wp_query->max_num_pages ) ) ? (int) $wp_query->max_num_pages : 1;
							if ( $total_pages > 1 ) :
								$current_page = max( 1, (int) get_query_var( 'paged' ), isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
								$links        = paginate_links(
									array(
										'base'      => esc_url_raw( add_query_arg( 'paged', '%#%' ) ),
										'format'    => '?paged=%#%',
										'current'   => $current_page,
										'total'     => $total_pages,
										'type'      => 'array',
										'prev_text' => '←',
										'next_text' => '→',
									)
								);
								if ( ! empty( $links ) ) :
									?>
									<nav aria-label="<?php esc_attr_e( 'Product pagination', 'vanaveda' ); ?>" class="flex flex-wrap items-center gap-2">
										<?php foreach ( $links as $lnk ) :
											$is_current = false !== strpos( $lnk, 'current' );
											$lnk        = str_replace( 'page-numbers', 'inline-flex items-center justify-center min-w-10 h-10 px-3 rounded font-label text-label-md transition-colors ' . ( $is_current ? 'bg-primary text-on-primary' : 'bg-surface-container-low border border-outline-variant text-on-surface hover:border-primary hover:text-primary' ), $lnk );
											echo $lnk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
										endforeach; ?>
									</nav>
									<?php
								endif;
							endif;
							?>
						</div>
					<?php else : ?>
						<?php wc_get_template( 'loop/no-products-found.php' ); ?>
					<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</section>

	<?php
	$recent_ids = vanaveda_get_recently_viewed_ids( 4 );
	if ( ! empty( $recent_ids ) ) :
		?>
		<section aria-labelledby="recently-viewed-heading" class="border-t border-outline-variant py-8 lg:py-12">
			<div class="vv-min-container">
				<span class="vv-min-eyebrow"><?php esc_html_e( 'History', 'vanaveda' ); ?></span>
				<h2 id="recently-viewed-heading" class="font-headline text-headline-sm text-on-surface mt-1 mb-6"><?php esc_html_e( 'Recently Viewed', 'vanaveda' ); ?></h2>
				<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
					<?php foreach ( $recent_ids as $rid ) :
						$rprod = wc_get_product( $rid );
						if ( ! $rprod ) {
							continue;
						}
						$rimg = vanaveda_product_image_url( $rprod, 'vanaveda-thumb' );
						?>
						<a href="<?php echo esc_url( get_permalink( $rid ) ); ?>" class="vv-min-card flex items-center gap-3 p-3">
							<img src="<?php echo esc_url( $rimg ); ?>" alt="<?php echo esc_attr( $rprod->get_name() ); ?>" class="w-14 h-14 rounded bg-white p-1 object-contain shrink-0">
							<div class="min-w-0">
								<h3 class="font-title text-title-sm text-on-surface truncate"><?php echo esc_html( $rprod->get_name() ); ?></h3>
								<span class="font-body text-label-md text-on-surface-variant tabular-nums"><?php echo esc_html( vanaveda_format_inr( $rprod->get_price() ) ); ?></span>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- Mobile Slide-Over Filter Drawer -->
	<div id="mobile-filter-drawer" hidden class="fixed inset-0 z-50 bg-on-surface/50 flex justify-end lg:hidden" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Filter products', 'vanaveda' ); ?>">
		<div class="w-80 max-w-[85vw] h-full bg-surface p-6 overflow-y-auto flex flex-col gap-5">
			<div class="flex items-center justify-between border-b border-outline-variant pb-4">
				<span class="font-title text-title-md text-primary"><?php esc_html_e( 'Filters', 'vanaveda' ); ?></span>
				<button id="vv-mobile-filter-close" type="button" aria-label="<?php esc_attr_e( 'Close filters', 'vanaveda' ); ?>" class="w-10 h-10 rounded flex items-center justify-center hover:bg-surface-container">
					<?php echo vanaveda_icon( 'close', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>
			<?php get_template_part( 'template-parts/catalog/filter-sidebar', null, array( 'action_url' => $shop_url ) ); ?>
		</div>
	</div>
</main>
<?php get_footer();