<?php
/**
 * Reusable Stitch Breadcrumb Component.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? array();
if ( empty( $items ) ) {
	$items[] = array( 'label' => __( 'Home', 'vanaveda' ), 'url' => home_url( '/' ) );
	if ( is_singular( 'product' ) ) {
		$items[] = array( 'label' => __( 'Shop', 'vanaveda' ), 'url' => vanaveda_shop_url() );
		$items[] = array( 'label' => get_the_title(), 'url' => '' );
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$items[] = array( 'label' => __( 'All Products', 'vanaveda' ), 'url' => '' );
	} elseif ( is_tax() ) {
		$term = get_queried_object();
		if ( is_tax( 'product_brand' ) ) {
			$items[] = array( 'label' => __( 'All Brands', 'vanaveda' ), 'url' => vanaveda_get_page_url( 'page-templates/template-all-brands.php', 'brands' ) );
		}
		if ( $term && ! is_wp_error( $term ) ) {
			$items[] = array( 'label' => $term->name, 'url' => '' );
		}
	} elseif ( is_search() ) {
		$items[] = array( 'label' => sprintf( __( 'Search: "%s"', 'vanaveda' ), get_search_query() ), 'url' => '' );
	} elseif ( is_home() || is_singular( 'post' ) ) {
		$items[] = array( 'label' => __( 'Ayurveda Journal', 'vanaveda' ), 'url' => is_singular( 'post' ) ? vanaveda_blog_url() : '' );
		if ( is_singular( 'post' ) ) {
			$items[] = array( 'label' => get_the_title(), 'url' => '' );
		}
	} elseif ( is_page() ) {
		$items[] = array( 'label' => get_the_title(), 'url' => '' );
	}
}
$is_dark = ! empty( $args['dark'] );
$wrap_cls = $is_dark ? 'vv-min-container pt-3 lg:pt-4 pb-1' : 'vv-min-container pt-3 lg:pt-5 pb-1 lg:pb-2';
?>
<div class="<?php echo esc_attr( $wrap_cls ); ?>">
	<nav data-component-id="breadcrumb-standard" data-component-type="breadcrumb" data-component-variant="standard" aria-label="<?php esc_attr_e( 'Breadcrumb', 'vanaveda' ); ?>">
		<ol class="flex flex-wrap items-center gap-1 lg:gap-1.5">
			<?php
			$last_idx = count( $items ) - 1;
			foreach ( $items as $idx => $item ) :
				$is_last = ( $idx === $last_idx );
				?>
				<li class="inline-flex items-center gap-1 lg:gap-1.5" <?php echo $is_last ? 'aria-current="page"' : ''; ?>>
					<?php if ( ! $is_last && ! empty( $item['url'] ) ) : ?>
						<a href="<?php echo esc_url( $item['url'] ); ?>" class="font-label text-label-sm <?php echo $is_dark ? 'text-white hover:underline' : 'text-on-surface-variant hover:text-primary'; ?> transition-colors duration-state-change"<?php echo $is_dark ? ' style="color: rgba(255,255,255,0.8);"' : ''; ?>>
							<span data-design-text-token="label-sm"><?php echo esc_html( $item['label'] ); ?></span>
						</a>
						<?php echo vanaveda_icon( 'chevron_right', 'text-[14px] lg:text-[16px] ' . ( $is_dark ? 'text-white' : 'text-on-surface-variant' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<span data-design-text-token="label-sm" class="font-label text-label-sm <?php echo $is_dark ? 'text-white font-medium' : 'text-on-surface'; ?>"><?php echo esc_html( $item['label'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
</div>
