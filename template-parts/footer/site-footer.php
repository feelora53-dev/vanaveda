<?php
/**
 * Storefront Footer (Krishna Ayurved style: soft green canvas, 4 columns).
 * Links, categories, contact details and socials are all dynamic.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$brand_name    = vanaveda_get_brand_name();
$tagline       = vanaveda_get_tagline();
$about_text    = trim( (string) vanaveda_setting( 'footer_about', '' ) );
if ( '' === $about_text ) {
	$about_text = $tagline;
}
$shop_url      = vanaveda_shop_url();
$consult_url   = vanaveda_book_appointment_url();
$blog_url      = vanaveda_blog_url();
$support_email = trim( (string) vanaveda_setting( 'support_email', '' ) );
$support_phone = trim( (string) vanaveda_setting( 'support_phone', '' ) );
$office_addr   = trim( (string) vanaveda_setting( 'office_address', '' ) );
$copyright     = trim( (string) vanaveda_setting( 'copyright_text', '' ) );
if ( '' === $copyright ) {
	$copyright = sprintf( __( '© %1$s %2$s. All rights reserved.', 'vanaveda' ), gmdate( 'Y' ), $brand_name );
}

$footer_cats = vanaveda_get_product_categories( 5 );
$socials     = vanaveda_get_social_links();

$policy_links = array();
foreach ( array(
	'shipping-policy'      => __( 'Shipping Policy', 'vanaveda' ),
	'return-refund-policy' => __( 'Return & Refund Policy', 'vanaveda' ),
	'terms-conditions'     => __( 'Terms & Conditions', 'vanaveda' ),
	'privacy-policy'       => __( 'Privacy Policy', 'vanaveda' ),
) as $slug => $label ) {
	$url = ( 'privacy-policy' === $slug && get_privacy_policy_url() ) ? get_privacy_policy_url() : vanaveda_get_page_link_if_exists( $slug );
	if ( $url ) {
		$policy_links[ $label ] = $url;
	}
}

$company_links = array();
/* Skip links already shown in the header navbar: Shop All, Combos, Contact Us, Consult Expert. */
foreach ( array(
	'about-us'    => __( 'About Us', 'vanaveda' ),
	'faq'         => __( 'FAQs', 'vanaveda' ),
	'track-order' => __( 'Track Order', 'vanaveda' ),
) as $slug => $label ) {
	$url = vanaveda_get_page_link_if_exists( $slug );
	if ( $url ) {
		$company_links[ $label ] = $url;
	}
}
$company_links[ __( 'Blogs', 'vanaveda' ) ] = $blog_url;
$combo_slug    = function_exists( 'vanaveda_get_combo_category_slug' ) ? vanaveda_get_combo_category_slug() : '';
?>
<footer class="vv-site-footer text-on-surface pt-10 lg:pt-14 pb-6 lg:pb-8 mt-auto border-t border-outline-variant">
	<div class="vv-min-container">
		<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 pb-10 border-b border-[#EADFD2]">
			<!-- Brand & Contact -->
			<div class="lg:col-span-4 flex flex-col gap-4">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand_name ); ?>" class="inline-flex items-center gap-3 w-fit">
					<span class="vv-footer-mark"><?php echo vanaveda_brand_mark( 'w-16 h-16' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="flex flex-col leading-tight">
						<span class="font-headline font-bold text-primary" style="font-size: 1.55rem;"><?php echo esc_html( $brand_name ); ?></span>
					</span>
				</a>

				<?php if ( $about_text ) : ?>
					<p class="font-body text-body-md text-on-surface-variant max-w-sm"><?php echo esc_html( $about_text ); ?></p>
				<?php endif; ?>

				<?php if ( $support_email || $support_phone || $office_addr ) : ?>
					<div class="pt-1 flex flex-col gap-1 text-on-surface-variant font-body text-label-sm">
						<?php if ( $support_email ) : ?>
							<a href="mailto:<?php echo esc_attr( $support_email ); ?>" class="hover:text-primary transition-colors"><?php echo esc_html( $support_email ); ?></a>
						<?php endif; ?>
						<?php if ( $support_phone ) : ?>
							<span><?php echo esc_html( $support_phone ); ?></span>
						<?php endif; ?>
						<?php if ( $office_addr ) : ?>
							<span><?php echo esc_html( $office_addr ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $socials ) ) : ?>
					<div class="flex flex-wrap items-center gap-4 pt-1 font-body text-label-sm">
						<?php foreach ( $socials as $social ) : ?>
							<a href="<?php echo esc_url( $social['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="text-on-surface hover:text-primary hover:underline transition-colors"><?php echo esc_html( $social['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<!-- Dynamic link columns -->
			<div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 gap-8">
				<div class="flex flex-col gap-3">
					<h3 class="font-headline text-[20px] font-semibold text-primary"><?php esc_html_e( 'Shop', 'vanaveda' ); ?></h3>
					<?php if ( has_nav_menu( 'footer_shop' ) ) : ?>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer_shop',
								'container'      => false,
								'menu_class'     => 'flex flex-col gap-2.5 text-on-surface-variant font-body text-body-md',
								'fallback_cb'    => false,
								'depth'          => 1,
							)
						);
						?>
					<?php else : ?>
						<ul class="flex flex-col gap-2.5 text-on-surface-variant font-body text-body-md">
							<?php foreach ( $footer_cats as $cat ) :
								if ( '' !== $combo_slug && $cat->slug === $combo_slug ) {
									continue;
								}
								$cat_link = get_term_link( $cat );
								if ( is_wp_error( $cat_link ) ) {
									continue;
								}
								?>
								<li><a href="<?php echo esc_url( $cat_link ); ?>" class="hover:text-primary transition-colors"><?php echo esc_html( $cat->name ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<div class="flex flex-col gap-3">
					<h3 class="font-headline text-[20px] font-semibold text-primary"><?php esc_html_e( 'Company', 'vanaveda' ); ?></h3>
					<ul class="flex flex-col gap-2.5 text-on-surface-variant font-body text-body-md">
						<?php foreach ( $company_links as $label => $url ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>" class="hover:text-primary transition-colors"><?php echo esc_html( $label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="flex flex-col gap-3">
					<h3 class="font-headline text-[20px] font-semibold text-primary"><?php esc_html_e( 'Policies', 'vanaveda' ); ?></h3>
					<?php if ( has_nav_menu( 'footer_policies' ) ) : ?>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer_policies',
								'container'      => false,
								'menu_class'     => 'flex flex-col gap-2.5 text-on-surface-variant font-body text-body-md',
								'fallback_cb'    => false,
								'depth'          => 1,
							)
						);
						?>
					<?php elseif ( ! empty( $policy_links ) ) : ?>
						<ul class="flex flex-col gap-2.5 text-on-surface-variant font-body text-body-md">
							<?php foreach ( $policy_links as $label => $url ) : ?>
								<li><a href="<?php echo esc_url( $url ); ?>" class="hover:text-primary transition-colors"><?php echo esc_html( $label ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="pt-4 lg:pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-on-surface-variant font-body text-[13px] lg:text-[13.5px] text-center sm:text-left">
			<span><?php echo esc_html( $copyright ); ?></span>
			<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
				<span class="vv-pay-list" role="img" aria-label="<?php esc_attr_e( 'UPI · Visa · Mastercard · RuPay · Cash on Delivery', 'vanaveda' ); ?>">
					<?php
					$pay_base  = get_template_directory_uri() . '/assets/images/payments/';
					$pay_dir   = get_template_directory() . '/assets/images/payments/';
					$pay_logos = array(
						'upi.webp'        => array( 'UPI', 56, 16 ),
						'visa.webp'       => array( 'Visa', 44, 15 ),
						'mastercard.webp' => array( 'Mastercard', 24, 18 ),
						'rupay.webp'      => array( 'RuPay', 28, 18 ),
					);
					foreach ( $pay_logos as $pay_file => $pay_meta ) :
						$pay_mtime = file_exists( $pay_dir . $pay_file ) ? (string) filemtime( $pay_dir . $pay_file ) : VANAVEDA_VERSION;
						$pay_src   = add_query_arg( 'v', $pay_mtime, $pay_base . $pay_file );
						?>
						<span class="vv-pay-badge">
							<img src="<?php echo esc_url( $pay_src ); ?>" alt="<?php echo esc_attr( $pay_meta[0] ); ?>" width="<?php echo esc_attr( $pay_meta[1] ); ?>" height="<?php echo esc_attr( $pay_meta[2] ); ?>" class="vv-pay-logo" loading="lazy">
						</span>
					<?php endforeach; ?>
					<span class="vv-pay-badge vv-pay-cod-badge" title="<?php esc_attr_e( 'Cash on Delivery', 'vanaveda' ); ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>
						<span><?php esc_html_e( 'COD', 'vanaveda' ); ?></span>
					</span>
				</span>
			<?php endif; ?>
		</div>
	</div>
</footer>
