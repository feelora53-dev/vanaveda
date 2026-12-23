<?php
/**
 * Template Name: Policy & Legal Document (Minimalist)
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$slug        = get_post_field( 'post_name', get_queried_object_id() );
$is_shipping = ( false !== strpos( (string) $slug, 'shipping' ) );
$is_returns  = ( false !== strpos( (string) $slug, 'return' ) );
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="py-8 lg:py-10 border-b border-outline-variant">
		<div class="vv-min-container">
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php the_title(); ?></h1>
			<p class="font-body text-label-sm text-on-surface-variant mt-2"><?php echo esc_html( sprintf( __( 'Last updated: %s', 'vanaveda' ), get_the_modified_date() ) ); ?></p>
		</div>
	</section>

	<?php if ( $is_shipping ) : ?>
		<section class="border-b border-outline-variant py-6">
			<div class="vv-min-container">
				<div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
					<div><h2 class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'Pan-India Delivery', 'vanaveda' ); ?></h2><p class="font-body text-label-sm text-on-surface-variant mt-0.5"><?php esc_html_e( 'Serviceable PIN codes across India', 'vanaveda' ); ?></p></div>
					<?php $threshold = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) ); if ( '' !== $threshold && is_numeric( $threshold ) ) : ?><div><h2 class="font-title text-title-sm text-on-surface"><?php echo esc_html( sprintf( __( 'Free Above %s', 'vanaveda' ), vanaveda_format_inr( $threshold ) ) ); ?></h2><p class="font-body text-label-sm text-on-surface-variant mt-0.5"><?php esc_html_e( 'Standard surface shipping', 'vanaveda' ); ?></p></div><?php endif; ?>
					<div><h2 class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'Direct Dispatch', 'vanaveda' ); ?></h2><p class="font-body text-label-sm text-on-surface-variant mt-0.5"><?php esc_html_e( 'Fresh batch rotation', 'vanaveda' ); ?></p></div>
					<div><h2 class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'Safe Packaging', 'vanaveda' ); ?></h2><p class="font-body text-label-sm text-on-surface-variant mt-0.5"><?php esc_html_e( 'Cushioned glass-safe wrap', 'vanaveda' ); ?></p></div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="vv-min-section">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
				<article class="vv-article-prose lg:col-span-8 font-body text-body-md text-on-surface-variant leading-relaxed">
					<?php
					while ( have_posts() ) :
						the_post();
						if ( trim( get_the_content() ) ) {
							the_content();
						} else {
							echo '<p>' . esc_html__( 'This policy page is editable in the WordPress Block Editor.', 'vanaveda' ) . '</p>';
						}
					endwhile;
					?>
				</article>

				<aside class="lg:col-span-4 flex flex-col gap-8 lg:sticky lg:top-28">
					<div class="flex flex-col gap-3">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Policies', 'vanaveda' ); ?></span>
						<ul class="flex flex-col gap-2.5 font-body text-body-md text-primary">
							<li><a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-policy.php', 'shipping-policy' ) ); ?>" class="hover:underline"><?php esc_html_e( 'Shipping Policy', 'vanaveda' ); ?></a></li>
							<li><a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-policy.php', 'return-refund-policy' ) ); ?>" class="hover:underline"><?php esc_html_e( 'Return & Refund Policy', 'vanaveda' ); ?></a></li>
							<li><a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ); ?>" class="hover:underline"><?php esc_html_e( 'Privacy Policy', 'vanaveda' ); ?></a></li>
							<li><a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-policy.php', 'terms-conditions' ) ); ?>" class="hover:underline"><?php esc_html_e( 'Terms & Conditions', 'vanaveda' ); ?></a></li>
						</ul>
					</div>

					<div class="border-t border-outline-variant pt-6 flex flex-col gap-3">
						<h2 class="font-title text-title-md text-on-surface"><?php echo $is_returns ? esc_html__( 'Return Support', 'vanaveda' ) : esc_html__( 'Policy Desk', 'vanaveda' ); ?></h2>
						<p class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( vanaveda_setting( 'support_email', '' ) ); ?></p>
						<a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' ) ); ?>" class="vv-min-btn vv-min-btn-outline w-fit">
							<?php esc_html_e( 'Contact Support', 'vanaveda' ); ?>
						</a>
					</div>
				</aside>
			</div>
		</div>
	</section>
</main>
<?php get_footer();