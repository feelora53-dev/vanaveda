<?php
/**
 * Empty Product / Search State Template (Stitch Search Empty State parity).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$query_text = get_search_query();
$shop_url   = vanaveda_shop_url();
?>
<div class="flex flex-col gap-10">
	<section class="py-10 lg:py-14 border-b border-outline-variant flex flex-col items-center text-center gap-4">
		<span class="w-14 h-14 rounded-full bg-surface-container flex items-center justify-center text-primary">
			<?php echo vanaveda_icon( 'search_off', 'text-[28px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</span>
		<h2 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface">
			<?php
			echo $query_text
				? esc_html( sprintf( __( 'No Results Found for “%s”', 'vanaveda' ), $query_text ) )
				: esc_html__( 'No Matching Formulations Found', 'vanaveda' );
			?>
		</h2>
		<p class="font-body text-body-md text-on-surface-variant max-w-md">
			<?php esc_html_e( 'Try a different keyword, or clear the active catalog filters.', 'vanaveda' ); ?>
		</p>
		<a href="<?php echo esc_url( $shop_url ); ?>" data-vv-filter-clear class="vv-min-btn vv-min-btn-primary">
			<?php esc_html_e( 'View All Products', 'vanaveda' ); ?>
		</a>
	</section>

	<?php $sug_cats = function_exists( 'vanaveda_get_product_categories' ) ? vanaveda_get_product_categories( 4 ) : array(); ?>
	<?php if ( ! empty( $sug_cats ) ) : ?>
	<section>
		<h3 class="font-headline text-headline-sm text-on-surface mb-5"><?php esc_html_e( 'Browse Popular Categories', 'vanaveda' ); ?></h3>
		<div class="vv-cat-grid" style="--vv-cat-cols: <?php echo esc_attr( (string) min( 4, max( 1, count( $sug_cats ) ) ) ); ?>;">
			<?php foreach ( $sug_cats as $sc ) : ?>
				<?php
				$link = get_term_link( $sc );
				if ( is_wp_error( $link ) ) {
					continue;
				}
				$cat_img = function_exists( 'vanaveda_term_image_url' ) ? vanaveda_term_image_url( $sc, 'woocommerce_thumbnail' ) : '';
				if ( ! $cat_img ) {
					$cat_rel = 'assets/images/categories/' . sanitize_file_name( $sc->slug ) . '.webp';
					if ( file_exists( get_template_directory() . '/' . $cat_rel ) ) {
						$cat_img = get_template_directory_uri() . '/' . $cat_rel;
					}
				}
				if ( ! $cat_img && function_exists( 'vanaveda_wc_active' ) && vanaveda_wc_active() ) {
					$cat_prods = wc_get_products(
						array(
							'limit'    => 1,
							'status'   => 'publish',
							'category' => array( $sc->slug ),
						)
					);
					if ( ! empty( $cat_prods ) && function_exists( 'vanaveda_product_image_url' ) ) {
						$cat_img = vanaveda_product_image_url( $cat_prods[0], 'woocommerce_thumbnail' );
					}
				}
				?>
				<a href="<?php echo esc_url( $link ); ?>" class="vv-cat-card">
					<?php if ( $cat_img ) : ?>
						<img src="<?php echo esc_url( $cat_img ); ?>" alt="<?php echo esc_attr( $sc->name ); ?>" width="124" height="124" class="vv-cat-icon" loading="lazy">
					<?php else : ?>
						<?php echo vanaveda_icon( 'spa', 'vv-cat-icon text-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<p class="vv-cat-title"><?php echo esc_html( $sc->name ); ?></p>
					<p class="vv-cat-count"><?php echo esc_html( sprintf( _n( '%d product', '%d products', $sc->count, 'vanaveda' ), $sc->count ) ); ?></p>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
</div>
