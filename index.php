<?php
/**
 * Generic fallback index template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" class="flex-1 max-w-[1280px] w-full mx-auto px-4 lg:px-6 py-8">
	<?php if ( have_posts() ) : ?>
		<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'h-full flex flex-col bg-surface-container-low rounded-md border border-outline-variant overflow-hidden hover:border-primary transition-colors' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" class="aspect-[16/10] bg-surface-container overflow-hidden block">
							<?php the_post_thumbnail( 'vanaveda-article', array( 'class' => 'w-full h-full object-cover' ) ); ?>
						</a>
					<?php endif; ?>
					<div class="p-5 flex flex-col gap-2 flex-1">
						<span class="font-label text-label-sm text-secondary"><?php echo esc_html( get_the_date() ); ?></span>
						<h2 class="font-title text-title-md text-on-surface"><a href="<?php the_permalink(); ?>" class="hover:text-primary"><?php the_title(); ?></a></h2>
						<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<div class="mt-8"><?php the_posts_pagination(); ?></div>
	<?php else : ?>
		<?php get_template_part( 'template-parts/components/empty-state', null, array( 'title' => __( 'No content found', 'vanaveda' ), 'description' => __( 'Try browsing our Ayurvedic product catalog.', 'vanaveda' ) ) ); ?>
	<?php endif; ?>
</main>
<?php get_footer();
