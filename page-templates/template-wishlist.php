<?php
/**
 * Template Name: Wishlist (Minimalist)
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$ids      = vanaveda_get_wishlist_ids();
$products = array();
if ( function_exists( 'wc_get_product' ) ) {
	foreach ( $ids as $pid ) {
		$p = wc_get_product( $pid );
		if ( $p && 'publish' === $p->get_status() ) {
			$products[] = $p;
		}
	}
}
$count = count( $products );
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="py-8 lg:py-10 border-b border-outline-variant">
		<div class="vv-min-container flex flex-col sm:flex-row sm:items-end justify-between gap-4">
			<div>
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Saved', 'vanaveda' ); ?></span>
				<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1"><?php esc_html_e( 'My Wishlist', 'vanaveda' ); ?></h1>
				<p id="wishlist-subtitle" class="font-body text-body-md text-on-surface-variant mt-1">
					<?php
					echo 0 === $count
						? esc_html__( '0 saved items in your wishlist', 'vanaveda' )
						: esc_html( sprintf( _n( '%d saved formulation', '%d saved formulations', $count, 'vanaveda' ), $count ) );
					?>
				</p>
			</div>

			<div id="wishlist-header-actions" <?php echo 0 === $count ? 'hidden' : ''; ?> class="flex flex-wrap items-center gap-3">
				<button id="clear-wishlist-btn" type="button" class="vv-min-btn vv-min-btn-outline">
					<?php esc_html_e( 'Clear All', 'vanaveda' ); ?>
				</button>
				<button id="move-all-btn" type="button" class="vv-min-btn vv-min-btn-primary">
					<?php esc_html_e( 'Move All to Cart', 'vanaveda' ); ?>
				</button>
			</div>
		</div>
	</section>

	<section id="wishlist-grid-section" <?php echo 0 === $count ? 'hidden' : ''; ?> class="vv-min-section">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8 items-stretch">
				<?php foreach ( $products as $prod ) :
					$pid     = $prod->get_id();
					$img_url = vanaveda_product_image_url( $prod, 'medium_large' );
					?>
					<article data-wishlist-item data-product-id="<?php echo esc_attr( $pid ); ?>" class="group flex flex-col gap-3">
						<div class="relative aspect-square rounded bg-surface-container overflow-hidden">
							<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="block w-full h-full">
								<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $prod->get_name() ); ?>" class="w-full h-full object-cover">
							</a>
							<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" aria-label="<?php esc_attr_e( 'Remove from wishlist', 'vanaveda' ); ?>" class="remove-wishlist-btn absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-surface/90 flex items-center justify-center text-on-surface-variant hover:text-error transition-colors">
								<?php echo vanaveda_icon( 'close', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>
						<div class="flex flex-col gap-1 flex-1">
							<h2 class="font-title text-title-md text-on-surface group-hover:text-primary transition-colors"><a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php echo esc_html( $prod->get_name() ); ?></a></h2>
							<span class="font-body text-title-md text-on-surface tabular-nums mt-auto"><?php echo esc_html( vanaveda_format_inr( $prod->get_price() ) ); ?></span>
						</div>
						<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" class="move-to-cart-btn vv-card-cta vv-card-btn-pill">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
								<line x1="3" y1="6" x2="21" y2="6"></line>
								<path d="M16 10a4 4 0 0 1-8 0"></path>
							</svg>
							<span><?php esc_html_e( 'Move to Cart', 'vanaveda' ); ?></span>
						</button>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section id="wishlist-empty-state" <?php echo $count > 0 ? 'hidden' : ''; ?> class="vv-min-section">
		<div class="vv-min-container">
			<?php
			get_template_part(
				'template-parts/components/empty-state',
				null,
				array(
					'icon'        => 'favorite',
					'title'       => __( 'Your Wishlist is Empty', 'vanaveda' ),
					'description' => __( 'Save your favourite formulations here to move them to your cart later.', 'vanaveda' ),
					'cta_label'   => __( 'Explore Products', 'vanaveda' ),
					'cta_url'     => vanaveda_shop_url(),
				)
			);
			?>
		</div>
	</section>
</main>
<?php get_footer();