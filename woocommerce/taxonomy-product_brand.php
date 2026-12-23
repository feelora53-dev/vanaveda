<?php
/**
 * Multi-Brand Storefront Archive Template (taxonomy-product_brand.php).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$brand       = get_queried_object();
$brand_name  = $brand ? $brand->name : __( 'Ayurvedic Partner Brand', 'vanaveda' );
$brand_desc  = ( $brand && $brand->description ) ? $brand->description : __( 'Regional Ayurvedic formulation house preparing classical tailams, churnas, and herbal blends.', 'vanaveda' );
$brand_url   = $brand ? get_term_link( $brand ) : vanaveda_shop_url();
$origin      = $brand ? ( get_term_meta( $brand->term_id, 'vv_brand_origin', true ) ?: __( 'India', 'vanaveda' ) ) : '';
$prep        = $brand ? ( get_term_meta( $brand->term_id, 'vv_brand_preparation', true ) ?: __( 'Classical Method', 'vanaveda' ) ) : '';
$dispatch    = $brand ? ( get_term_meta( $brand->term_id, 'vv_brand_dispatch', true ) ?: __( 'Direct Brand Fulfilment', 'vanaveda' ) ) : '';
$icon        = $brand ? ( get_term_meta( $brand->term_id, 'vv_brand_icon', true ) ?: 'eco' ) : 'eco';
$banner_url  = $brand ? (string) get_term_meta( $brand->term_id, 'vv_brand_banner_url', true ) : '';
global $wp_query;
$total_found = (int) $wp_query->found_posts;
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<!-- Brand Cover Banner, Logo, Intro & Information Card -->
	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-4">
		<div class="rounded-lg bg-surface-container-low border border-outline-variant overflow-hidden">
			<div class="relative h-44 lg:h-64 bg-surface-container overflow-hidden">
				<img src="<?php echo esc_url( $banner_url ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" class="w-full h-full object-cover">
			</div>

			<div class="p-5 lg:p-8 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
				<div class="lg:col-span-8 flex flex-col sm:flex-row items-start gap-4 lg:gap-5">
					<div class="w-14 h-14 lg:w-16 lg:h-16 rounded-md bg-surface-container border border-outline-variant flex items-center justify-center text-primary shrink-0">
						<?php echo vanaveda_icon( $icon, 'text-[28px] lg:text-[32px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="flex flex-col gap-2">
						<div class="flex flex-wrap items-center gap-2.5">
							<span class="font-label text-label-sm text-primary bg-primary-container px-3 py-1 rounded-full">
								<?php echo esc_html( sprintf( __( 'Verified Storefront · %s', 'vanaveda' ), $origin ) ); ?>
							</span>
							<span class="font-label text-label-sm text-on-surface-variant tabular-nums">
								<?php echo esc_html( sprintf( _n( '%d Formulation', '%d Formulations', $total_found, 'vanaveda' ), $total_found ) ); ?>
							</span>
						</div>
						<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php echo esc_html( $brand_name ); ?></h1>
						<p class="font-body text-body-md lg:text-body-lg text-on-surface-variant max-w-2xl"><?php echo esc_html( $brand_desc ); ?></p>
					</div>
				</div>

				<div class="lg:col-span-4 rounded-md bg-surface-container p-5 border border-outline-variant flex flex-col gap-3">
					<h2 class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'Brand Information', 'vanaveda' ); ?></h2>
					<dl class="flex flex-col gap-2">
						<div class="flex items-center justify-between gap-2"><dt class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'Origin', 'vanaveda' ); ?></dt><dd class="font-label text-label-md text-on-surface"><?php echo esc_html( $origin ); ?></dd></div>
						<div class="flex items-center justify-between gap-2"><dt class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'Preparation', 'vanaveda' ); ?></dt><dd class="font-label text-label-md text-on-surface"><?php echo esc_html( $prep ); ?></dd></div>
						<div class="flex items-center justify-between gap-2"><dt class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'Batch Details', 'vanaveda' ); ?></dt><dd class="font-label text-label-md text-on-surface"><?php esc_html_e( 'Printed on Carton', 'vanaveda' ); ?></dd></div>
						<div class="flex items-center justify-between gap-2"><dt class="font-label text-label-sm text-on-surface-variant"><?php esc_html_e( 'Dispatch', 'vanaveda' ); ?></dt><dd class="font-label text-label-md text-on-surface"><?php echo esc_html( $dispatch ); ?></dd></div>
					</dl>
				</div>
			</div>
		</div>
	</section>

	<!-- Brand Products Workspace -->
	<section id="brand-products" class="max-w-[1280px] mx-auto px-4 lg:px-6 py-6 pb-12">
		<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
			<aside class="vv-filter-sticky hidden lg:flex lg:col-span-3 bg-surface-container-low rounded-md border border-outline-variant p-5 flex-col gap-6">
				<?php get_template_part( 'template-parts/catalog/filter-sidebar', null, array( 'action_url' => $brand_url, 'hide_brand' => true ) ); ?>
			</aside>

			<div class="lg:col-span-9 flex flex-col gap-5">
				<div class="flex flex-wrap items-center justify-between gap-3 bg-surface-container-low px-4 lg:px-5 py-3 rounded-md border border-outline-variant">
					<button id="vv-mobile-filter-open" type="button" class="lg:hidden min-h-10 px-3.5 py-1.5 rounded border border-primary text-primary font-label text-label-md inline-flex items-center gap-1.5">
						<?php echo vanaveda_icon( 'tune', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Filters', 'vanaveda' ); ?></span>
					</button>
					<h2 class="font-title text-title-md text-on-surface"><?php echo esc_html( sprintf( __( 'All %s Products', 'vanaveda' ), $brand_name ) ); ?></h2>
					<form method="get"><select name="orderby" onchange="this.form.submit()" class="min-h-[40px] pl-3 pr-9 py-1.5 rounded bg-surface border border-outline-variant font-label text-label-md">
						<option value="popularity"><?php esc_html_e( 'Popularity', 'vanaveda' ); ?></option>
						<option value="price"><?php esc_html_e( 'Price: Low to High', 'vanaveda' ); ?></option>
						<option value="price-desc"><?php esc_html_e( 'Price: High to Low', 'vanaveda' ); ?></option>
					</select></form>
				</div>

				<?php if ( woocommerce_product_loop() ) : ?>
					<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 lg:gap-6 items-stretch">
						<?php
						while ( have_posts() ) :
							the_post();
							global $product;
							get_template_part( 'template-parts/components/product-card', null, array( 'product' => $product ) );
						endwhile;
						?>
					</div>
					<div class="pt-4"><?php woocommerce_pagination(); ?></div>
				<?php else : ?>
					<?php wc_get_template( 'loop/no-products-found.php' ); ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
</main>
<?php get_footer();
