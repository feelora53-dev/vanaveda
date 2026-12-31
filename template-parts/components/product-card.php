<?php
/**
 * D2C Ayurvedic Product Card (Krishna Ayurved card design).
 * Accepts $args['product'] as a WC_Product (or falls back to global $product).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$item = $args['product'] ?? null;
if ( ! $item ) {
	global $product;
	$item = $product;
}
if ( ! is_object( $item ) || ! method_exists( $item, 'get_id' ) ) {
	return;
}

$pid           = $item->get_id();
$title         = $item->get_name();
$permalink     = get_permalink( $pid );
$slug          = $item->get_slug();
$subtitle      = get_post_meta( $pid, '_vv_subtitle', true ) ?: wp_strip_all_tags( $item->get_short_description() );
$cats          = get_the_terms( $pid, 'product_cat' );
$cat_label     = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
$cat_slug      = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? implode( ',', array_map( static function ( $c ) { return $c->slug; }, $cats ) ) : '';
$avg_rating    = (float) $item->get_average_rating();
$review_count  = (int) $item->get_review_count();
$rating        = $avg_rating > 0 ? number_format( $avg_rating, 1 ) : '';
$price_raw     = $item->get_price();
$has_price     = '' !== $price_raw && null !== $price_raw;
$regular_price = (float) $item->get_regular_price();
$sale_price    = (float) $price_raw;
$discount_pct  = vanaveda_discount_pct( $regular_price, $sale_price );
$is_featured   = method_exists( $item, 'is_featured' ) && $item->is_featured();
$meta_badge    = get_post_meta( $pid, '_vv_badge_text', true );
$default_badge = ! empty( $args['default_badge'] ) ? (string) $args['default_badge'] : '';
$badge_text    = $meta_badge ?: ( $is_featured ? __( 'Bestseller', 'vanaveda' ) : ( $default_badge ?: ( $discount_pct > 0 ? sprintf( __( 'Save %d%%', 'vanaveda' ), $discount_pct ) : '' ) ) );
$img_url       = ( function_exists( 'vanaveda_product_hover_url' ) ? vanaveda_product_hover_url( $item ) : '' ) ?: vanaveda_product_image_url( $item, 'medium_large' );
$is_combo      = false !== strpos( ',' . $cat_slug . ',', ',combos,' );
$is_variable   = $item->is_type( 'variable' );
$in_stock      = $item->is_in_stock();
$is_wishlisted = function_exists( 'vanaveda_is_in_wishlist' ) && vanaveda_is_in_wishlist( $pid );
?>
<article
	data-component-id="card-action"
	data-component-type="card"
	data-component-variant="action"
	data-product-id="<?php echo esc_attr( $pid ); ?>"
	data-vv-cat="<?php echo esc_attr( $cat_slug ); ?>"
	data-vv-price="<?php echo esc_attr( (int) round( $sale_price ) ); ?>"
	data-vv-rating="<?php echo esc_attr( $rating ); ?>"
	class="vv-product-card group h-full flex flex-col"
>
	<!-- Square Studio Packshot Well -->
	<div class="vv-card-media">
		<?php if ( $badge_text || ( $discount_pct > 0 && false === stripos( (string) $badge_text, 'save' ) ) ) : ?>
			<div class="vv-card-badges">
				<?php if ( $badge_text ) : ?>
					<span class="vv-card-badge vv-card-badge-orange">
						<?php echo esc_html( $badge_text ); ?>
					</span>
				<?php endif; ?>
				<?php if ( $discount_pct > 0 && false === stripos( (string) $badge_text, 'save' ) ) : ?>
					<span class="vv-card-badge vv-card-badge-green">
						<?php echo esc_html( sprintf( __( 'Save %d%%', 'vanaveda' ), $discount_pct ) ); ?>
					</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" data-wishlisted="<?php echo $is_wishlisted ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Toggle wishlist', 'vanaveda' ); ?>" class="wishlist-btn vv-card-wish">
			<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
			</svg>
		</button>

		<a href="<?php echo esc_url( $permalink ); ?>" class="block relative w-full h-full" aria-label="<?php echo esc_attr( $title ); ?>">
			<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" class="vv-card-img vv-card-img-main vv-card-packshot vv-card-hover-fill">
		</a>
	</div>

	<!-- Card Body -->
	<div class="vv-card-body">
		<?php if ( $cat_label ) : ?>
			<span class="vv-card-cat"><?php echo esc_html( $cat_label ); ?></span>
		<?php endif; ?>

		<h3 class="vv-card-title">
			<a href="<?php echo esc_url( $permalink ); ?>" class="vv-card-title-link">
				<?php echo esc_html( $title ); ?>
			</a>
		</h3>

		<?php if ( $subtitle ) : ?>
			<p class="vv-card-sub">
				<?php echo esc_html( wp_trim_words( $subtitle, 8 ) ); ?>
			</p>
		<?php endif; ?>

		<?php if ( $review_count > 0 && $rating ) : ?>
			<div class="flex items-center gap-1.5 mb-2">
				<span role="img" class="inline-flex items-center text-primary tracking-tight" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %s out of 5', 'vanaveda' ), $rating ) ); ?>">
					<?php for ( $s = 0; $s < 5; $s++ ) : ?>
						<?php echo vanaveda_icon( 'star', 'text-[14px] ' . ( $s < round( $avg_rating ) ? 'text-primary' : 'text-outline' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endfor; ?>
				</span>
				<span class="font-body text-[12px] text-on-surface-variant tabular-nums">(<?php echo esc_html( $review_count ); ?>)</span>
			</div>
		<?php endif; ?>

		<div class="vv-card-price-row">
			<?php if ( $has_price ) : ?>
				<span class="vv-card-price-now tabular-nums"><?php echo esc_html( vanaveda_format_inr( $sale_price ) ); ?></span>
			<?php else : ?>
				<span class="vv-card-price-req"><?php esc_html_e( 'Price on request', 'vanaveda' ); ?></span>
			<?php endif; ?>
			<?php if ( $discount_pct > 0 && $regular_price > $sale_price ) : ?>
				<small class="vv-card-price-was"><s class="tabular-nums"><?php echo esc_html( vanaveda_format_inr( $regular_price ) ); ?></s></small>
				<span class="vv-card-price-off"><?php echo esc_html( $discount_pct . '% ' . __( 'off', 'vanaveda' ) ); ?></span>
			<?php endif; ?>
		</div>

		<!-- Solid Pill Add to Cart Button -->
		<footer class="mt-auto">
			<?php if ( ! $in_stock ) : ?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="mt-1 w-full min-h-[38px] lg:min-h-[40px] inline-flex items-center justify-center px-4 py-2 vv-r-8 border border-outline-variant bg-surface text-on-surface-variant font-semibold text-[12px] lg:text-sm">
					<?php esc_html_e( 'Out of Stock', 'vanaveda' ); ?>
				</a>
			<?php elseif ( ! $has_price || $is_variable ) : ?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="vv-card-cta vv-card-btn-pill">
					<span><?php esc_html_e( 'View Options', 'vanaveda' ); ?></span>
				</a>
			<?php else : ?>
				<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" class="vv-card-cta vv-ajax-add-to-cart add-to-cart-btn vv-card-btn-pill">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
						<line x1="3" y1="6" x2="21" y2="6"></line>
						<path d="M16 10a4 4 0 0 1-8 0"></path>
					</svg>
					<span data-design-text-token="label-md"><?php esc_html_e( 'Add to Cart', 'vanaveda' ); ?></span>
				</button>
			<?php endif; ?>
		</footer>
	</div>
</article>
