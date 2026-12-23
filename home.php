<?php
/**
 * Minimalist Ayurveda Journal Listing Template (home.php / archive.php).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$categories  = get_categories( array( 'hide_empty' => false, 'number' => 6 ) );
$current_cat = is_category() ? get_queried_object_id() : 0;
$journal_url = vanaveda_blog_url();
$blog_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<!-- Minimal Editorial Header -->
	<section class="py-8 lg:py-10 border-b border-outline-variant">
		<div class="vv-min-container">
			<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
				<div class="max-w-2xl flex flex-col gap-2">
					<span class="vv-min-eyebrow"><?php esc_html_e( 'Reading', 'vanaveda' ); ?></span>
					<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Ayurveda Journal', 'vanaveda' ); ?></h1>
					<p class="font-body text-body-md text-on-surface-variant">
						<?php esc_html_e( 'Simple guides on herbs, daily routines & classical Ayurveda.', 'vanaveda' ); ?>
					</p>
				</div>
				<form action="<?php echo esc_url( $journal_url ); ?>" method="get" class="w-full lg:max-w-xs">
					<div class="relative flex items-center">
						<?php echo vanaveda_icon( 'search', 'text-[19px] text-on-surface-variant absolute left-3.5 pointer-events-none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<input type="search" name="s" value="<?php echo esc_attr( $blog_search ); ?>" placeholder="<?php esc_attr_e( 'Search articles...', 'vanaveda' ); ?>" class="vv-min-input w-full h-11" style="padding-left: 2.6rem;">
					</div>
				</form>
			</div>

			<!-- Flat Underline Category Tabs -->
			<div class="flex items-center gap-6 overflow-x-auto vv-scrollbar-none pt-6">
				<a href="<?php echo esc_url( $journal_url ); ?>" class="font-body text-body-md whitespace-nowrap pb-2 border-b-2 transition-colors <?php echo 0 === $current_cat ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-on-surface'; ?>">
					<?php esc_html_e( 'All Articles', 'vanaveda' ); ?>
				</a>
				<?php foreach ( $categories as $cat ) : ?>
					<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="font-body text-body-md whitespace-nowrap pb-2 border-b-2 transition-colors <?php echo $current_cat === (int) $cat->term_id ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-on-surface'; ?>">
						<?php echo esc_html( $cat->name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Frameless Article Grid (8 Cols) + Clean Sidebar (4 Cols) -->
	<section class="vv-min-section">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
				<div class="lg:col-span-8 flex flex-col gap-8">
					<?php if ( have_posts() ) : ?>
						<div class="grid grid-cols-1 sm:grid-cols-2 gap-8 items-stretch">
							<?php while ( have_posts() ) : the_post();
								$thumb = vanaveda_blog_thumbnail_url( get_the_ID(), 'vanaveda-article' );
								$cats  = get_the_category();
								?>
								<article <?php post_class( 'group flex flex-col gap-3' ); ?>>
									<?php if ( $thumb ) : ?>
										<a href="<?php the_permalink(); ?>" class="aspect-[16/10] rounded bg-surface-container overflow-hidden block">
											<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" class="w-full h-full object-cover">
										</a>
									<?php endif; ?>
									<div class="flex flex-col gap-1.5">
										<span class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( ( ! empty( $cats ) ? $cats[0]->name . ' · ' : '' ) . get_the_date() ); ?></span>
										<h2 class="font-title text-title-md text-on-surface group-hover:text-primary transition-colors"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
										<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 14 ) ); ?></p>
									</div>
								</article>
							<?php endwhile; ?>
						</div>
						<div class="pt-4"><?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?></div>
					<?php else : ?>
						<div class="border border-dashed border-outline rounded-2xl p-8 text-center">
							<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'No articles published yet', 'vanaveda' ); ?></h2>
							<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Publish WordPress posts to populate this page automatically.', 'vanaveda' ); ?></p>
						</div>
					<?php endif; ?>
				</div>

				<aside class="lg:col-span-4 flex flex-col gap-8 lg:sticky lg:top-28">
					<div class="flex flex-col gap-4">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Popular', 'vanaveda' ); ?></span>
						<ul class="flex flex-col gap-3">
							<?php
							$pop = get_posts( array( 'numberposts' => 4, 'orderby' => 'comment_count' ) );
							foreach ( $pop as $p ) :
								?>
								<li class="border-t border-outline-variant pt-3">
									<a href="<?php echo esc_url( get_permalink( $p->ID ) ); ?>" class="font-title text-title-sm text-on-surface hover:text-primary block"><?php echo esc_html( get_the_title( $p->ID ) ); ?></a>
									<span class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( get_the_date( '', $p->ID ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="border-t border-outline-variant pt-6 flex flex-col gap-3">
						<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Seasonal Wellness Notes', 'vanaveda' ); ?></h2>
						<form class="vv-newsletter-form flex flex-col gap-2.5" novalidate>
							<input type="email" name="email" required placeholder="<?php esc_attr_e( 'Your email address', 'vanaveda' ); ?>" class="vv-min-input w-full h-11">
							<button type="submit" class="vv-min-btn vv-min-btn-primary w-full justify-center"><?php esc_html_e( 'Subscribe', 'vanaveda' ); ?></button>
							<p class="vv-newsletter-msg hidden font-label text-label-sm text-primary"></p>
						</form>
					</div>
				</aside>
			</div>
		</div>
	</section>
</main>
<?php get_footer();