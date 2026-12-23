<?php
/**
 * Minimalist Search Results Template (search.php).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$query_text = get_search_query();
global $wp_query;
$found = (int) $wp_query->found_posts;
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="vv-min-container py-6 lg:py-8">
		<?php if ( have_posts() && $found > 0 ) : ?>
			<div class="pb-6 mb-8 border-b border-outline-variant flex flex-col gap-3">
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Search', 'vanaveda' ); ?></span>
				<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface">
					<?php echo esc_html( sprintf( __( 'Results for “%s”', 'vanaveda' ), $query_text ) ); ?>
				</h1>
				<p class="font-body text-body-md text-on-surface-variant tabular-nums">
					<?php echo esc_html( sprintf( _n( '%d matching item', '%d matching items', $found, 'vanaveda' ), $found ) ); ?>
				</p>
				<?php $popular_terms = function_exists( 'vanaveda_get_product_categories' ) ? vanaveda_get_product_categories( 5 ) : array(); ?>
				<?php if ( ! empty( $popular_terms ) ) : ?>
					<div class="flex flex-wrap items-center gap-4 pt-2">
						<span class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Popular:', 'vanaveda' ); ?></span>
						<?php foreach ( $popular_terms as $chip_term ) : ?>
							<?php $chip_link = get_term_link( $chip_term ); ?>
							<?php if ( is_wp_error( $chip_link ) ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<a href="<?php echo esc_url( $chip_link ); ?>" class="font-body text-label-sm text-primary hover:underline">
								<?php echo esc_html( $chip_term->name ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start pb-12">
				<aside class="vv-filter-sticky hidden lg:flex lg:col-span-3 lg:border-r lg:border-outline-variant lg:pr-6 flex-col gap-6">
					<?php get_template_part( 'template-parts/catalog/filter-sidebar', null, array( 'action_url' => home_url( '/' ) ) ); ?>
				</aside>
				<div class="lg:col-span-9">
					<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch">
						<?php while ( have_posts() ) : the_post();
							if ( 'product' === get_post_type() && function_exists( 'wc_get_product' ) ) :
								$prod = wc_get_product( get_the_ID() );
								get_template_part( 'template-parts/components/product-card', null, array( 'product' => $prod ) );
							else :
								?>
								<article class="flex flex-col gap-2 py-4 border-b border-outline-variant">
									<span class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( get_the_date() ); ?></span>
									<h2 class="font-title text-title-md text-on-surface"><a href="<?php the_permalink(); ?>" class="hover:text-primary"><?php the_title(); ?></a></h2>
									<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 16 ) ); ?></p>
								</article>
							<?php endif;
						endwhile; ?>
					</div>
					<div class="mt-8"><?php the_posts_pagination(); ?></div>
				</div>
			</div>
		<?php else : ?>
			<div class="pb-12">
				<?php
				if ( function_exists( 'wc_get_template' ) ) {
					wc_get_template( 'loop/no-products-found.php' );
				} else {
					get_template_part( 'woocommerce/loop/no-products-found' );
				}
				?>
			</div>
		<?php endif; ?>
	</section>
</main>
<?php get_footer();