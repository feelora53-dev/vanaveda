<?php
/**
 * Template Name: All Ayurvedic Brands Directory
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$brand_terms = taxonomy_exists( 'product_brand' )
	? get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) )
	: array();

$brands_data = array();
if ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) {
	foreach ( $brand_terms as $bt ) {
		$brands_data[] = array(
			'name'        => $bt->name,
			'count_label' => sprintf( _n( '%d Product', '%d Products', $bt->count, 'vanaveda' ), $bt->count ),
			'description' => $bt->description ?: __( 'Trusted Ayurvedic formulation house.', 'vanaveda' ),
			'icon'        => get_term_meta( $bt->term_id, 'vv_brand_icon', true ) ?: 'eco',
			'category'    => get_term_meta( $bt->term_id, 'vv_brand_category', true ) ?: 'all',
			'featured'    => '1' === get_term_meta( $bt->term_id, 'vv_brand_featured', true ),
			'url'         => get_term_link( $bt ),
		);
	}
}
$featured = array_values( array_filter( $brands_data, fn( $b ) => ! empty( $b['featured'] ) ) );
if ( empty( $featured ) ) {
	$featured = array_slice( $brands_data, 0, 4 );
}
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<!-- Page Heading & Brand Search -->
	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-4">
		<div class="rounded-lg bg-surface-container border border-outline-variant p-6 lg:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
			<div class="flex flex-col gap-2 max-w-2xl">
				<span class="font-label text-label-sm text-primary bg-surface-container-low px-3 py-1 rounded-full border border-outline-variant w-fit tabular-nums">
					<?php echo esc_html( sprintf( _n( '%d Curated Ayurvedic House', '%d Curated Ayurvedic Houses', count( $brands_data ), 'vanaveda' ), count( $brands_data ) ) ); ?>
				</span>
				<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Explore Ayurvedic Brands', 'vanaveda' ); ?></h1>
				<p class="font-body text-body-md lg:text-body-lg text-on-surface-variant"><?php esc_html_e( 'Discover classical Indian formulation houses and botanical apothecaries organized by specialty and alphabet.', 'vanaveda' ); ?></p>
			</div>

			<div class="w-full lg:max-w-md">
				<label class="block">
					<span class="font-label text-label-md text-on-surface mb-1.5 block"><?php esc_html_e( 'Find a brand', 'vanaveda' ); ?></span>
					<div class="relative flex items-center">
						<?php echo vanaveda_icon( 'search', 'text-[20px] text-on-surface-variant absolute left-3.5 pointer-events-none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<input id="brand-search-input" type="search" placeholder="<?php esc_attr_e( 'Search brands by name or specialty...', 'vanaveda' ); ?>" class="w-full min-h-[44px] pl-11 pr-4 py-2.5 rounded bg-surface-container-low border border-outline-variant font-body text-body-md focus:border-primary focus:ring-1 focus:ring-primary">
					</div>
				</label>
			</div>
		</div>
	</section>

	<!-- Featured Brands -->
	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-6">
		<h2 data-design-text-token="headline-md" class="font-headline text-headline-sm lg:text-headline-md text-on-surface mb-4"><?php esc_html_e( 'Featured Brands', 'vanaveda' ); ?></h2>
		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 items-stretch">
			<?php foreach ( array_slice( $featured, 0, 4 ) as $fb ) {
				get_template_part( 'template-parts/components/brand-card', null, array( 'brand' => $fb ) );
			} ?>
		</div>
	</section>

	<!-- All Brands Directory with Category & Alphabetical Filter -->
	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-6 pb-12">
		<div class="flex flex-col gap-4 mb-6">
			<div class="flex flex-wrap items-center justify-between gap-4">
				<h2 data-design-text-token="headline-md" class="font-headline text-headline-sm lg:text-headline-md text-on-surface"><?php esc_html_e( 'All Ayurvedic Brands', 'vanaveda' ); ?></h2>
				<span id="brand-result-count" class="font-label text-label-md text-on-surface-variant tabular-nums">
					<?php echo esc_html( sprintf( _n( 'Showing %d brand', 'Showing %d brands', count( $brands_data ), 'vanaveda' ), count( $brands_data ) ) ); ?>
				</span>
			</div>

			<div class="flex flex-wrap items-center gap-2">
				<?php
				$brand_cats = array( 'all' => __( 'All Specialties', 'vanaveda' ), 'hair' => __( 'Hair Care', 'vanaveda' ), 'skin' => __( 'Skin Care', 'vanaveda' ), 'digestive' => __( 'Digestive', 'vanaveda' ), 'wellness' => __( 'Wellness', 'vanaveda' ) );
				foreach ( $brand_cats as $cslug => $clbl ) :
					?>
					<button type="button" data-cat="<?php echo esc_attr( $cslug ); ?>" class="brand-cat-btn min-h-10 px-4 py-1.5 vv-r-8 font-label text-label-md <?php echo 'all' === $cslug ? 'bg-primary text-on-primary' : 'bg-surface-container-low border border-outline-variant text-on-surface'; ?>">
						<?php echo esc_html( $clbl ); ?>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="flex items-center gap-1 overflow-x-auto vv-scrollbar-none py-1">
				<button type="button" data-letter="all" class="alpha-btn min-w-9 h-9 px-2.5 rounded bg-primary text-on-primary font-label text-label-sm"><?php esc_html_e( 'All', 'vanaveda' ); ?></button>
				<?php foreach ( range( 'A', 'Z' ) as $ch ) : ?>
					<button type="button" data-letter="<?php echo esc_attr( $ch ); ?>" class="alpha-btn min-w-9 h-9 px-2 rounded text-on-surface hover:bg-surface-container font-label text-label-sm"><?php echo esc_html( $ch ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( empty( $brands_data ) ) : ?>
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'No brands have been added yet.', 'vanaveda' ); ?></p>
		<?php else : ?>
			<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 items-stretch">
				<?php foreach ( $brands_data as $b ) {
					get_template_part( 'template-parts/components/brand-card', null, array( 'brand' => $b ) );
				} ?>
			</div>
		<?php endif; ?>
	</section>
</main>
<?php get_footer();
