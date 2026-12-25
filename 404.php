<?php
/**
 * Minimalist 404 Error Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();
$shop_url    = vanaveda_shop_url();
$consult_url = vanaveda_book_appointment_url();
?>
<main id="main-content" class="flex-1 vv-min-container w-full py-12 lg:py-20 flex flex-col items-center justify-center gap-12">
	<section class="max-w-lg w-full flex flex-col items-center text-center gap-5">
		<span class="vv-min-eyebrow"><?php esc_html_e( 'Error 404', 'vanaveda' ); ?></span>
		<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Page Not Found', 'vanaveda' ); ?></h1>
		<p class="font-body text-body-md text-on-surface-variant text-pretty">
			<?php esc_html_e( 'The page you are looking for may have moved or is unavailable.', 'vanaveda' ); ?>
		</p>

		<div class="flex flex-wrap items-center justify-center gap-4 pt-2">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="vv-min-btn vv-min-btn-primary">
				<span><?php esc_html_e( 'Back to Homepage', 'vanaveda' ); ?></span>
			</a>
			<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-min-btn vv-min-btn-outline">
				<span><?php esc_html_e( 'Shop Formulations', 'vanaveda' ); ?></span>
			</a>
		</div>
	</section>

	<section aria-label="<?php esc_attr_e( 'Quick links', 'vanaveda' ); ?>" class="max-w-3xl w-full border-t border-outline-variant pt-8">
		<div class="grid grid-cols-2 sm:grid-cols-4 gap-6 text-center">
			<?php $quick_cats = function_exists( 'vanaveda_get_product_categories' ) ? vanaveda_get_product_categories( 3 ) : array(); ?>
			<?php foreach ( $quick_cats as $qc ) : ?>
				<?php $qc_link = get_term_link( $qc ); ?>
				<?php if ( is_wp_error( $qc_link ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<a href="<?php echo esc_url( $qc_link ); ?>" class="font-title text-title-sm text-on-surface hover:text-primary transition-colors"><?php echo esc_html( $qc->name ); ?></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( $shop_url ); ?>" class="font-title text-title-sm text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'All Products', 'vanaveda' ); ?></a>
			<a href="<?php echo esc_url( $consult_url ); ?>" class="font-title text-title-sm text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'Consult Vaidya', 'vanaveda' ); ?></a>
		</div>
	</section>
</main>
<?php get_footer();