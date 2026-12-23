<?php
/**
 * Standard Minimalist Page Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	get_footer();
	return;
}
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<div class="vv-min-container py-8 lg:py-12">
		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'max-w-3xl' ); ?>>
				<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface pb-6 mb-6 border-b border-outline-variant">
					<?php the_title(); ?>
				</h1>
				<div class="prose max-w-none font-body text-body-md text-on-surface-variant space-y-5 leading-relaxed">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php get_footer();