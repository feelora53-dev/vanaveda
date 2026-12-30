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
							<a href="mailto:<?php echo esc_attr( $support_email ); ?>" class="inline-flex items-center gap-2 hover:text-primary transition-colors w-fit">
								<svg width="16" height="12" viewBox="0 0 24 18" aria-hidden="true"><path fill="#4285F4" d="M1.64 18h3.82V8.73L0 4.64V16.36C0 17.27.73 18 1.64 18z"/><path fill="#34A853" d="M18.55 18h3.82c.9 0 1.63-.73 1.63-1.64V4.64l-5.45 4.09V18z"/><path fill="#FBBC05" d="M18.55 1.64v7.09L24 4.64V2.45C24 .43 21.69-.72 20.07.49l-1.52 1.15z"/><path fill="#EA4335" d="M5.45 8.73V1.64L12 6.55l6.55-4.91v7.09L12 13.64 5.45 8.73z"/><path fill="#C5221F" d="M0 2.45v2.19l5.45 4.09V1.64L3.93.49C2.31-.72 0 .43 0 2.45z"/></svg>
								<span><?php echo esc_html( $support_email ); ?></span>
							</a>
						<?php endif; ?>
						<?php if ( $support_phone ) : ?>
							<span class="inline-flex items-center gap-2">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#1E3A1F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
								<span><?php echo esc_html( $support_phone ); ?></span>
							</span>
						<?php endif; ?>
						<?php if ( $office_addr ) : ?>
							<span class="inline-flex items-start gap-2">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="#DC2626" class="shrink-0 mt-0.5" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/></svg>
								<span><?php echo esc_html( $office_addr ); ?></span>
							</span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $socials ) ) : ?>
					<div class="flex flex-wrap items-center gap-2.5 pt-2">
						<?php foreach ( $socials as $social ) :
							$s_key = $social['key'] ?? '';
							?>
							<a
								href="<?php echo esc_url( $social['url'] ); ?>"
								target="_blank"
								rel="noopener noreferrer"
								aria-label="<?php echo esc_attr( $social['label'] ); ?>"
								title="<?php echo esc_attr( $social['label'] ); ?>"
								class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-white border border-[#DCE5D5] text-[#1E3A1F] hover:bg-[#1E3A1F] hover:text-white hover:border-[#1E3A1F] transition-colors shadow-xs"
							>
								<?php if ( 'instagram' === $s_key ) : ?>
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
								<?php elseif ( 'facebook' === $s_key ) : ?>
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
								<?php elseif ( 'youtube' === $s_key ) : ?>
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="currentColor" stroke="none"/></svg>
								<?php elseif ( 'twitter' === $s_key ) : ?>
									<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
								<?php elseif ( 'whatsapp' === $s_key ) : ?>
									<svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.52 14.95L2 22l5.2-1.36A9.9 9.9 0 1 0 12.04 2zm5.77 14.02c-.24.68-1.4 1.3-1.94 1.38-.52.08-1.17.11-1.89-.12-.44-.14-1-.33-1.72-.64-3.02-1.31-4.99-4.35-5.14-4.55-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.52.28-.3.61-.38.81-.38h.58c.19 0 .44-.07.69.53.25.6.86 2.1.94 2.25.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.3.32-.13.62.17.3.76 1.25 1.63 2.02 1.12 1 2.07 1.31 2.37 1.46.3.15.47.13.65-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.28.1 1.75.83 2.05.98.3.15.5.22.58.35.07.12.07.72-.17 1.4z"/></svg>
								<?php elseif ( 'email' === $s_key ) : ?>
									<svg width="17" height="13" viewBox="0 0 24 18" aria-hidden="true"><path fill="#4285F4" d="M1.64 18h3.82V8.73L0 4.64V16.36C0 17.27.73 18 1.64 18z"/><path fill="#34A853" d="M18.55 18h3.82c.9 0 1.63-.73 1.63-1.64V4.64l-5.45 4.09V18z"/><path fill="#FBBC05" d="M18.55 1.64v7.09L24 4.64V2.45C24 .43 21.69-.72 20.07.49l-1.52 1.15z"/><path fill="#EA4335" d="M5.45 8.73V1.64L12 6.55l6.55-4.91v7.09L12 13.64 5.45 8.73z"/><path fill="#C5221F" d="M0 2.45v2.19l5.45 4.09V1.64L3.93.49C2.31-.72 0 .43 0 2.45z"/></svg>
								<?php else : ?>
									<span class="text-xs font-semibold"><?php echo esc_html( $social['label'] ); ?></span>
								<?php endif; ?>
							</a>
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
