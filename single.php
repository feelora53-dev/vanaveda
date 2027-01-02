<?php
/**
 * Minimalist Single Journal Article Template (single.php).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<?php while ( have_posts() ) : the_post();
		$thumb        = vanaveda_blog_thumbnail_url( get_the_ID(), 'vanaveda-hero' );
		$cats         = get_the_category();
		$cat_name     = ! empty( $cats ) ? $cats[0]->name : __( 'Ayurveda Journal', 'vanaveda' );
		$article_html = apply_filters( 'the_content', get_the_content() );
		if ( $thumb ) {
			$article_html = preg_replace( '/^\s*(?:<figure\b[^>]*>\s*<img\b[^>]*>\s*(?:<figcaption\b[^>]*>.*?<\/figcaption>\s*)?<\/figure>|<p>\s*<img\b[^>]*>\s*<\/p>)\s*/is', '', $article_html, 1 );
		}
		?>
		<style>
			.vv-article-prose h2 { font-size: 1.375rem; line-height: 1.3; font-weight: 600; color: #305724; margin: 1.75rem 0 0.625rem; }
			.vv-article-prose h3 { font-size: 1.125rem; line-height: 1.35; font-weight: 600; color: #1B2819; margin: 1.25rem 0 0.5rem; }
			.vv-article-prose p { margin: 0 0 1rem; color: #2B332A; line-height: 1.75; }
			.vv-article-prose ul { list-style: disc; padding-left: 1.4rem; margin: 0 0 1.25rem; display: flex; flex-direction: column; gap: 0.45rem; }
			.vv-article-prose ol { list-style: decimal; padding-left: 1.4rem; margin: 0 0 1.25rem; display: flex; flex-direction: column; gap: 0.45rem; }
			.vv-article-prose li { color: #2B332A; line-height: 1.7; }
			.vv-article-prose figure { margin: 1.25rem 0; border-radius: 0.75rem; overflow: hidden; }
			.vv-article-prose figure img { width: 100%; height: auto; display: block; }
		</style>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'vv-min-container py-6 lg:py-10' ); ?>>
			<header class="max-w-3xl flex flex-col gap-3 mb-7 lg:mb-8">
				<span class="vv-min-eyebrow"><?php echo esc_html( $cat_name ); ?></span>
				<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface text-balance">
					<?php the_title(); ?>
				</h1>
				<?php
				$raw_author     = trim( (string) get_the_author() );
				$author_label   = ( '' === $raw_author || in_array( strtolower( $raw_author ), array( 'admin', 'administrator' ), true ) )
					? sprintf( __( '%s Vaidya Desk', 'vanaveda' ), vanaveda_get_brand_name() )
					: $raw_author;
				$word_count     = str_word_count( wp_strip_all_tags( (string) get_the_content() ) );
				$read_minutes   = max( 1, (int) ceil( $word_count / 200 ) );
				?>
				<div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-outline-variant">
					<div class="flex flex-wrap items-center gap-2.5 text-on-surface-variant font-body text-label-sm">
						<span class="font-medium text-on-surface"><?php echo esc_html( $author_label ); ?></span>
						<span aria-hidden="true">·</span>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<span aria-hidden="true">·</span>
						<span><?php echo esc_html( sprintf( _n( '%d min read', '%d min read', $read_minutes, 'vanaveda' ), $read_minutes ) ); ?></span>
					</div>
					<button type="button" data-copy-link="<?php echo esc_url( get_permalink() ); ?>" class="vv-copy-link vv-min-link inline-flex items-center gap-1.5">
						<?php echo vanaveda_icon( 'link', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Copy Link', 'vanaveda' ); ?></span>
					</button>
				</div>
			</header>

			<?php if ( $thumb ) : ?>
				<div class="rounded-2xl overflow-hidden bg-surface-container aspect-[16/10] lg:aspect-[21/9] mb-8 lg:mb-10 shadow-sm">
					<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php the_title_attribute(); ?>" class="w-full h-full object-cover">
				</div>
			<?php endif; ?>

			<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
				<div class="lg:col-span-8 flex flex-col gap-8">
					<div class="vv-article-prose font-body text-body-md lg:text-body-lg text-on-surface">
						<?php echo $article_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>

					<div class="border-t border-outline-variant pt-5 flex flex-wrap items-center justify-between gap-4">
						<div class="flex items-start gap-3 max-w-xl">
							<?php echo vanaveda_icon( 'info', 'text-[19px] text-on-surface-variant shrink-0 mt-0.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<p class="font-body text-label-sm text-on-surface-variant">
								<?php esc_html_e( 'Educational content only — not medical advice. Consult a qualified Vaidya before starting new supplements.', 'vanaveda' ); ?>
							</p>
						</div>
						<a href="<?php echo esc_url( vanaveda_blog_url() ); ?>" class="vv-min-link shrink-0 inline-flex items-center gap-1.5">
							<?php echo vanaveda_icon( 'arrow_back', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'All Blogs', 'vanaveda' ); ?></span>
						</a>
					</div>
				</div>

				<aside class="lg:col-span-4 flex flex-col gap-8 lg:sticky lg:top-28">
					<div class="flex flex-col gap-3">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Formulations', 'vanaveda' ); ?></span>
						<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'Related Products', 'vanaveda' ); ?></h2>
						<?php
						$rel = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 2, 'status' => 'publish' ) ) : array();
						if ( ! empty( $rel ) ) :
							foreach ( $rel as $rp ) :
								$img = vanaveda_product_image_url( $rp, 'vanaveda-thumb' );
								?>
								<a href="<?php echo esc_url( get_permalink( $rp->get_id() ) ); ?>" class="flex items-center gap-3 py-3 border-t border-outline-variant hover:text-primary transition-colors">
									<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $rp->get_name() ); ?>" class="w-14 h-14 rounded object-cover shrink-0 bg-surface-container">
									<div class="min-w-0">
										<p class="font-title text-title-sm text-on-surface truncate"><?php echo esc_html( $rp->get_name() ); ?></p>
										<span class="font-body text-label-md text-primary tabular-nums"><?php echo esc_html( vanaveda_format_inr( $rp->get_price() ) ); ?></span>
									</div>
								</a>
							<?php endforeach;
						else : ?>
							<a href="<?php echo esc_url( vanaveda_shop_url() ); ?>" class="vv-min-link w-fit"><?php esc_html_e( 'Browse Formulations →', 'vanaveda' ); ?></a>
						<?php endif; ?>
					</div>

					<div class="border-t border-outline-variant pt-6 flex flex-col gap-3">
						<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Seasonal Wellness Notes', 'vanaveda' ); ?></h2>
						<form class="vv-newsletter-form flex flex-col gap-2.5" novalidate>
							<input type="email" name="email" required placeholder="<?php esc_attr_e( 'Enter your email address', 'vanaveda' ); ?>" class="vv-min-input w-full h-11">
							<button type="submit" class="vv-min-btn vv-min-btn-primary w-full justify-center"><?php esc_html_e( 'Subscribe', 'vanaveda' ); ?></button>
							<p class="vv-newsletter-msg hidden font-label text-label-sm text-primary"></p>
						</form>
					</div>
				</aside>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer();