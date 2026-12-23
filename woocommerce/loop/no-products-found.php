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
		<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-min-btn vv-min-btn-primary">
			<?php esc_html_e( 'View All Products', 'vanaveda' ); ?>
		</a>
	</section>

	<?php $sug_cats = function_exists( 'vanaveda_get_product_categories' ) ? vanaveda_get_product_categories( 4 ) : array(); ?>
	<?php if ( ! empty( $sug_cats ) ) : ?>
	<section>
		<h3 class="font-headline text-headline-sm text-on-surface mb-4"><?php esc_html_e( 'Browse Popular Categories', 'vanaveda' ); ?></h3>
		<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
			<?php foreach ( $sug_cats as $sc ) : ?>
				<?php $link = get_term_link( $sc ); ?>
				<?php if ( is_wp_error( $link ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<a href="<?php echo esc_url( $link ); ?>" class="flex items-center gap-3 py-3 border-b border-outline-variant hover:border-primary transition-colors">
					<span class="w-9 h-9 rounded-full bg-surface-container flex items-center justify-center text-primary shrink-0">
						<?php echo vanaveda_icon( 'spa', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="font-title text-title-sm text-on-surface"><?php echo esc_html( $sc->name ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
</div>
