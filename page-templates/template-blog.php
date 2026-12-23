<?php
/**
 * Template Name: Blog Listing
 *
 * Lists the latest published blog posts with a simple editorial grid.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 12,
		'paged'          => $paged,
	)
);
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="pt-8 lg:pt-12 pb-6 bg-[#F7F4EE]">
		<div class="vv-min-container text-center">
			<h1 class="font-headline font-bold text-primary text-[30px] sm:text-[38px] lg:text-[44px] leading-tight">
				<?php esc_html_e( 'Blogs', 'vanaveda' ); ?>
			</h1>
			<p class="font-body text-body-md text-on-surface-variant mt-2 max-w-2xl mx-auto">
				<?php esc_html_e( 'Simple guides on herbs, daily routines and Ayurvedic wellness.', 'vanaveda' ); ?>
			</p>
		</div>
	</section>

	<section class="pb-14 lg:pb-20 bg-[#F7F4EE]">
		<div class="vv-min-container">
			<?php if ( $query->have_posts() ) : ?>
				<?php $blog_grid_cls = ( (int) $query->post_count <= 4 ) ? 'grid grid-cols-1 sm:grid-cols-2 gap-6 lg:gap-8 items-stretch' : 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch'; ?>
				<div class="<?php echo esc_attr( $blog_grid_cls ); ?>">
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						$thumb = vanaveda_blog_thumbnail_url( get_the_ID(), 'vanaveda-article' );
						$cats  = get_the_category();
						?>
						<a href="<?php the_permalink(); ?>" class="group rounded-2xl bg-white border border-outline-variant overflow-hidden flex flex-col hover:border-primary/40 hover:shadow-md transition-all">
							<?php if ( $thumb ) : ?>
								<div class="aspect-[16/10] bg-surface-container overflow-hidden">
									<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php the_title_attribute(); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
								</div>
							<?php endif; ?>
							<div class="p-5 flex flex-col gap-2 flex-1">
								<div class="flex items-center justify-between gap-2 text-[12px] font-body text-on-surface-variant">
									<span><?php echo ! empty( $cats ) ? esc_html( $cats[0]->name ) : esc_html__( 'Ayurveda Guide', 'vanaveda' ); ?></span>
									<span><?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></span>
								</div>
								<h2 class="font-title font-semibold text-[18px] leading-snug text-on-surface group-hover:text-primary transition-colors"><?php the_title(); ?></h2>
								<p class="font-body text-[14px] leading-relaxed text-on-surface-variant line-clamp-3 flex-1"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
								<span class="font-body text-[13px] font-semibold text-primary mt-2 inline-flex items-center gap-1"><?php esc_html_e( 'Read Article →', 'vanaveda' ); ?></span>
							</div>
						</a>
					<?php endwhile; ?>
				</div>

				<div class="pt-10 flex justify-center vv-blog-pagination">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'total'     => $query->max_num_pages,
								'current'   => $paged,
								'prev_text' => __( 'Previous', 'vanaveda' ),
								'next_text' => __( 'Next', 'vanaveda' ),
							)
						)
					);
					?>
				</div>
				<?php wp_reset_postdata(); ?>
			<?php else : ?>
				<div class="border border-dashed border-outline rounded-2xl p-8 text-center bg-white">
					<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'No articles published yet', 'vanaveda' ); ?></h2>
					<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Publish WordPress posts to populate this page automatically.', 'vanaveda' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php get_footer(); ?>
