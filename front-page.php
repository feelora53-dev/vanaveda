<?php
/**
 * Dynamic D2C Storefront Homepage (Krishna Ayurved layout language).
 * All content comes from WordPress, WooCommerce and the Customizer.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$brand_name  = vanaveda_get_brand_name();
$shop_url    = vanaveda_shop_url();
$consult_url = vanaveda_book_appointment_url();
$blog_url    = vanaveda_blog_url();
$can_manage  = current_user_can( 'edit_theme_options' );
$customize   = admin_url( 'customize.php?autofocus[section]=vanaveda_homepage_settings' );

/**
 * Small helper: show a setup hint to admins when a section has no data yet.
 */
$vv_admin_hint = static function ( $message ) use ( $can_manage, $customize ) {
	if ( ! $can_manage ) {
		return;
	}
	printf(
		'<p class="font-body text-label-sm text-on-surface-variant border border-dashed border-outline rounded-xl px-4 py-3 my-2">%s <a href="%s" class="text-primary underline">%s</a></p>',
		esc_html( $message ),
		esc_url( $customize ),
		esc_html__( 'Open Homepage settings', 'vanaveda' )
	);
};

$hero_slides = vanaveda_get_hero_slides();
$usp_items   = vanaveda_get_usp_items();
$marquee     = vanaveda_get_marquee_items();
$categories  = vanaveda_get_product_categories( (int) vanaveda_setting( 'categories_count', 8 ) );
$combo_slug  = vanaveda_get_combo_category_slug();
$concern_cats = array_values(
	array_filter(
		vanaveda_get_product_categories( 8 ),
		static function ( $cat ) use ( $combo_slug ) {
			return $cat->slug !== $combo_slug;
		}
	)
);

/* Concern products: live WooCommerce products from the concern categories. */
$concern_products = array();
if ( vanaveda_wc_active() && ! empty( $concern_cats ) ) {
	$seen = array();
	foreach ( $concern_cats as $cat ) {
		$cat_products = wc_get_products(
			array(
				'limit'    => 4,
				'status'   => 'publish',
				'category' => array( $cat->slug ),
				'orderby'  => 'popularity',
			)
		);
		foreach ( $cat_products as $p ) {
			if ( ! isset( $seen[ $p->get_id() ] ) ) {
				$seen[ $p->get_id() ] = true;
				$concern_products[]   = $p;
			}
		}
		if ( count( $concern_products ) >= 12 ) {
			break;
		}
	}
}

/* Bestsellers: live WooCommerce products by popularity (combo packs are shown in their own section). */
$bestsellers = array();
if ( vanaveda_wc_active() ) {
	$bestsellers = wc_get_products(
		array(
			'limit'   => max( 1, (int) vanaveda_setting( 'bestsellers_count', 8 ) ) + 4,
			'status'  => 'publish',
			'orderby' => 'popularity',
		)
	);
	$bestsellers = array_slice(
		array_values(
			array_filter(
				$bestsellers,
				static function ( $p ) use ( $combo_slug ) {
					return ! in_array( $combo_slug, $p->get_category_ids() ? wp_get_post_terms( $p->get_id(), 'product_cat', array( 'fields' => 'slugs' ) ) : array(), true );
				}
			)
		),
		0,
		max( 1, (int) vanaveda_setting( 'bestsellers_count', 8 ) )
	);
}

/* Combo deals: live products from the configured combo category. */
$combo_products = array();
if ( vanaveda_wc_active() && '' !== $combo_slug ) {
	$combo_products = wc_get_products(
		array(
			'limit'    => max( 1, (int) vanaveda_setting( 'combos_count', 4 ) ),
			'status'   => 'publish',
			'category' => array( $combo_slug ),
			'orderby'  => 'popularity',
		)
	);
}

/* Reviews: live approved WooCommerce product reviews. */
$reviews = array();
if ( vanaveda_wc_active() ) {
	$reviews = get_comments(
		array(
			'status'    => 'approve',
			'post_type' => 'product',
			'type'      => 'review',
			'number'    => max( 1, (int) vanaveda_setting( 'testimonials_count', 6 ) ),
		)
	);
}
$store_stats = vanaveda_get_store_stats();

/* Blog posts: latest published posts. */
$blog_posts = get_posts(
	array(
		'numberposts' => max( 1, (int) vanaveda_setting( 'blogs_count', 4 ) ),
		'post_status' => 'publish',
	)
);

$videos      = vanaveda_get_home_videos();
$press_links = vanaveda_get_press_links();

/* Real brand identity (logo + contact) shown when no hero banners or products exist yet. */
$brand_logo_url = ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' ) : '';
if ( ! $brand_logo_url && file_exists( get_template_directory() . '/assets/images/namo-ayurveda-logo.webp' ) ) {
	$brand_logo_url = get_template_directory_uri() . '/assets/images/namo-ayurveda-logo.webp';
}
$brand_tagline  = vanaveda_get_tagline();
$brand_address  = trim( (string) vanaveda_setting( 'office_address', '' ) );
$contact_url    = vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' );
?>
<main id="main-content" class="flex-1">

	<!-- 1. Full-Width Edge-to-Edge Hero Banner (Pure Visual Graphic Stage + Crisp HTML/SVG Overlay & Clickable CTA) -->
	<?php if ( ! empty( $hero_slides ) ) : ?>
		<?php
		$cat_total    = count( $categories );
		$hero_presets = array(
			0 => array(
				'line1'  => __( 'Ancient Herbs', 'vanaveda' ),
				'pre'    => __( 'Modern', 'vanaveda' ),
				'hl'     => __( 'Care', 'vanaveda' ),
				'desc'   => __( 'Authentic Ayurvedic oils, capsules & churna — made in Hanumangarh, Rajasthan', 'vanaveda' ),
				'cta'    => __( 'Shop Now', 'vanaveda' ),
				'badges' => array(
					array( 'mortar', __( 'Pure', 'vanaveda' ), __( 'Ayurveda', 'vanaveda' ) ),
					array( 'lotus', __( 'Natural', 'vanaveda' ), __( 'Wellness', 'vanaveda' ) ),
					array( 'shield', __( 'Better', 'vanaveda' ), __( 'Health', 'vanaveda' ) ),
				),
			),
			1 => array(
				'line1'  => __( 'Move Free', 'vanaveda' ),
				'pre'    => __( 'Live', 'vanaveda' ),
				'hl'     => __( 'Pain Free', 'vanaveda' ),
				'desc'   => __( 'Ayurvedic oils & capsules crafted for daily joint, knee, back & muscle comfort', 'vanaveda' ),
				'cta'    => __( 'Shop Zero Pain', 'vanaveda' ),
				'badges' => array(
					array( 'mortar', __( 'Classical', 'vanaveda' ), __( 'Herbs', 'vanaveda' ) ),
					array( 'lotus', __( 'Targeted', 'vanaveda' ), __( 'Relief', 'vanaveda' ) ),
					array( 'shield', __( 'Trusted', 'vanaveda' ), __( 'Since 2013', 'vanaveda' ) ),
				),
			),
			2 => array(
				'line1'  => __( 'Balance', 'vanaveda' ),
				'pre'    => __( 'Daily', 'vanaveda' ),
				'hl'     => __( 'Wellness', 'vanaveda' ),
				'desc'   => __( 'Gentle herbal formulations for digestive balance, vitality & women\'s daily care', 'vanaveda' ),
				'cta'    => __( 'Explore Range', 'vanaveda' ),
				'badges' => array(
					array( 'mortar', __( 'Pure', 'vanaveda' ), __( 'Botanicals', 'vanaveda' ) ),
					array( 'lotus', __( 'Daily', 'vanaveda' ), __( 'Vitality', 'vanaveda' ) ),
					array( 'shield', __( 'Safe', 'vanaveda' ), __( 'Formulation', 'vanaveda' ) ),
				),
			),
		);
		?>
		<section aria-label="<?php esc_attr_e( 'Featured banners', 'vanaveda' ); ?>" class="vv-hero-edge-wrap bg-[#F5F0E8]">
			<div id="vv-hero-slider" class="relative w-full overflow-hidden">
				<div class="vv-hero-track relative w-full">
					<?php foreach ( $hero_slides as $sidx => $slide ) : ?>
						<?php
						$preset     = isset( $hero_presets[ $sidx % 3 ] ) ? $hero_presets[ $sidx % 3 ] : $hero_presets[0];
						$slide_link = ! empty( $slide['link'] ) ? $slide['link'] : $shop_url;
						$s_title    = rtrim( trim( (string) ( $slide['title'] ?? '' ) ), '.' );
						$s_desc     = rtrim( trim( (string) ( $slide['desc'] ?? '' ) ), '.' ) ?: $preset['desc'];
						$s_cta      = trim( (string) ( $slide['cta_text'] ?? '' ) ) ?: $preset['cta'];

						if ( '' !== $s_title ) {
							$parts   = preg_split( '/\s+/', $s_title );
							$hl_word = array_pop( $parts );
							$mid     = (int) ceil( count( $parts ) / 2 );
							$line1   = rtrim( implode( ' ', array_slice( $parts, 0, $mid ) ), '.' );
							$pre     = rtrim( implode( ' ', array_slice( $parts, $mid ) ), '.' );
							$hl_word = rtrim( $hl_word, '.' );
						} else {
							$line1   = $preset['line1'];
							$pre     = $preset['pre'];
							$hl_word = $preset['hl'];
						}
						?>
						<div class="vv-hero-slide relative w-full" data-hero-slide="<?php echo esc_attr( $sidx ); ?>" <?php echo 0 === $sidx ? '' : 'hidden'; ?>>
							<picture>
								<?php if ( ! empty( $slide['mobile_image'] ) ) : ?>
									<source media="(max-width: 767px)" srcset="<?php echo esc_url( $slide['mobile_image'] ); ?>">
								<?php endif; ?>
								<img src="<?php echo esc_url( $slide['image'] ); ?>" alt="<?php echo esc_attr( $s_title ?: ( $line1 . ' ' . $pre . ' ' . $hl_word ) ); ?>" class="block w-full h-auto aspect-[2/3] md:aspect-[1400/642] object-cover" loading="eager" <?php echo 0 === $sidx ? 'fetchpriority="high"' : ''; ?>>
							</picture>

							<div class="vv-hero-ref-overlay">
								<div class="vv-min-container vv-hero-ref-container">
									<div class="vv-hero-ref-content">
										<!-- Display Headline with Brush Highlight -->
										<?php $h_tag = 0 === $sidx ? 'h1' : 'h2'; ?>
										<<?php echo $h_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="vv-hero-ref-title">
											<?php if ( '' !== $line1 ) : ?>
												<span class="vv-hero-ref-line1"><?php echo esc_html( $line1 ); ?></span>
											<?php endif; ?>
											<span class="vv-hero-ref-line2">
												<?php if ( '' !== $pre ) : ?>
													<span><?php echo esc_html( $pre ); ?></span>
												<?php endif; ?>
												<span class="vv-hero-ref-brush"><?php echo esc_html( $hl_word ); ?></span>
											</span>
										</<?php echo $h_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

										<?php if ( $s_desc ) : ?>
											<p class="vv-hero-ref-desc"><?php echo esc_html( $s_desc ); ?></p>
										<?php endif; ?>

										<!-- 3 Glossy Ayurvedic Trust Badges -->
										<div class="vv-hero-ref-badges">
											<?php foreach ( $preset['badges'] as $bidx => $badge ) : ?>
												<?php if ( $bidx > 0 ) : ?>
													<span class="vv-hero-ref-bsep" aria-hidden="true"></span>
												<?php endif; ?>
												<div class="vv-hero-ref-badge">
													<span class="vv-hero-ref-bic" aria-hidden="true">
														<?php if ( 'mortar' === $badge[0] ) : ?>
															<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11h16a7 7 0 0 1-7 7h-2a7 7 0 0 1-7-7Z"/><path d="M9 18l-1 3h8l-1-3"/><path d="m14 11 4-7"/><path d="M8 11c0-2 1.5-3.5 3-4"/></svg>
														<?php elseif ( 'lotus' === $badge[0] ) : ?>
															<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20c4-3 6-7 6-11-2.5 1-4.5 3-6 6-1.5-3-3.5-5-6-6 0 4 2 8 6 11Z"/><path d="M12 15c1.6-3.5 1.6-7.5 0-11-1.6 3.5-1.6 7.5 0 11Z"/><path d="M4 16c2 2 5 3 8 4 3-1 6-2 8-4"/></svg>
														<?php else : ?>
															<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
														<?php endif; ?>
													</span>
													<span class="vv-hero-ref-btxt">
														<strong><?php echo esc_html( $badge[1] ); ?></strong>
														<span><?php echo esc_html( $badge[2] ); ?></span>
													</span>
												</div>
											<?php endforeach; ?>
										</div>

										<!-- Clickable Glossy Green & Gold CTA Button -->
										<a href="<?php echo esc_url( $slide_link ); ?>" class="vv-hero-ref-cta">
											<span><?php echo esc_html( $s_cta ); ?></span>
										</a>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( count( $hero_slides ) > 1 ) : ?>
					<div class="vv-hero-edge-dots">
						<?php foreach ( $hero_slides as $sidx => $slide ) : ?>
							<button type="button" data-hero-dot="<?php echo esc_attr( $sidx ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Go to slide %d', 'vanaveda' ), $sidx + 1 ) ); ?>" class="vv-hero-dot h-2 rounded-full transition-all <?php echo 0 === $sidx ? 'bg-[#4F8236] w-6' : 'bg-[#4F8236]/30 w-2'; ?>"></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

		</section>
		<script>
		(function(){
			var root = document.getElementById('vv-hero-slider');
			if (!root) return;
			var slides = root.querySelectorAll('[data-hero-slide]');
			var dots = root.querySelectorAll('[data-hero-dot]');
			var prevBtns = root.querySelectorAll('[data-hero-prev]');
			var nextBtns = root.querySelectorAll('[data-hero-next]');
			if (slides.length < 2) return;
			var current = 0, timer = null;
			function go(i) {
				current = (i + slides.length) % slides.length;
				slides.forEach(function(s, idx){ idx === current ? s.removeAttribute('hidden') : s.setAttribute('hidden', ''); });
				dots.forEach(function(d, idx){
					d.classList.toggle('bg-[#4F8236]', idx === current);
					d.classList.toggle('w-6', idx === current);
					d.classList.toggle('bg-[#4F8236]/30', idx !== current);
					d.classList.toggle('w-2', idx !== current);
				});
			}
			function start(){ stop(); timer = setInterval(function(){ go(current + 1); }, 5500); }
			function stop(){ if (timer) { clearInterval(timer); timer = null; } }
			dots.forEach(function(d, idx){ d.addEventListener('click', function(){ go(idx); start(); }); });
			prevBtns.forEach(function(b){ b.addEventListener('click', function(){ go(current - 1); start(); }); });
			nextBtns.forEach(function(b){ b.addEventListener('click', function(){ go(current + 1); start(); }); });
			root.addEventListener('mouseenter', stop);
			root.addEventListener('mouseleave', start);
			start();
		})();
		</script>
	<?php else : ?>

		<section aria-label="<?php echo esc_attr( $brand_name ); ?>" class="bg-[#F5F0E8] py-6 lg:py-10">
			<div class="vv-min-container">
				<div class="rounded-3xl bg-primary text-white px-6 py-10 sm:px-10 lg:px-14 flex flex-col lg:flex-row items-center gap-8">
					<?php if ( $brand_logo_url ) : ?>
						<img src="<?php echo esc_url( $brand_logo_url ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" class="w-28 h-28 sm:w-36 sm:h-36 object-contain bg-white rounded-2xl p-3 shrink-0">
					<?php endif; ?>
					<div class="flex flex-col gap-3 text-center lg:text-left items-center lg:items-start">
						<?php if ( $brand_tagline ) : ?>
							<span class="font-body text-label-sm uppercase tracking-[0.16em] text-[#C6E7BC]"><?php echo esc_html( $brand_tagline ); ?></span>
						<?php endif; ?>
						<h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-white"><?php echo esc_html( $brand_name ); ?></h1>
						<?php if ( $brand_address ) : ?>
							<p class="font-body text-body-md text-white/80 max-w-xl"><?php echo esc_html( $brand_address ); ?></p>
						<?php endif; ?>
						<div class="flex flex-wrap items-center justify-center lg:justify-start gap-3 pt-2">
							<?php if ( $contact_url ) : ?>
								<a href="<?php echo esc_url( $contact_url ); ?>" class="vv-min-btn vv-min-btn-outline"><?php esc_html_e( 'Contact Us', 'vanaveda' ); ?></a>
							<?php endif; ?>
							<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-min-btn vv-min-btn-accent"><?php esc_html_e( 'View Products', 'vanaveda' ); ?></a>
						</div>
					</div>
				</div>
				<?php if ( $can_manage ) : ?>
					<div class="pt-4">
						<?php $vv_admin_hint( __( 'Hero carousel is empty. Add hero slide images in the Customizer or publish products. Showing the brand card until then.', 'vanaveda' ) ); ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- Store Highlights Card (static, no scrolling) -->
	<?php if ( ! empty( $marquee ) ) : ?>
		<section aria-label="<?php esc_attr_e( 'Store highlights', 'vanaveda' ); ?>" class="vv-marquee-wrap">
			<div class="vv-min-container">
				<div class="vv-highlights-card">
					<?php foreach ( $marquee as $m ) : ?>
						<div class="vv-highlight-item">
							<span class="vv-highlight-icon" aria-hidden="true">
								<?php echo vanaveda_icon( $m['icon'], 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
							<span class="vv-highlight-text"><?php echo esc_html( $m['text'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 4. Shop By Concern (dynamic categories + products, Krishna Ayurved layout) -->
	<?php if ( ! empty( $concern_products ) ) : ?>
		<?php
		$concern_title      = vanaveda_setting( 'concern_title', __( 'Shop By Concern', 'vanaveda' ) );
		if ( 'Shop By Concern?' === $concern_title ) {
			$concern_title = __( 'Shop By Concern', 'vanaveda' );
		}
		$concern_title_html = esc_html( $concern_title );
		if ( false !== stripos( $concern_title, 'Concern?' ) ) {
			$concern_title_html = preg_replace( '/(Concern\?)/i', '<span class="italic font-semibold" style="color:#C2410C;font-size:90%;">$1</span>', $concern_title_html );
		}
		$concern_subtitle = vanaveda_setting( 'concern_subtitle', __( 'Browse products by your health need', 'vanaveda' ) );
		?>
		<section id="shop-by-concern" class="vv-min-section bg-white">
			<div class="vv-min-container">
				<div class="flex items-start justify-between gap-4 mb-5 lg:mb-4">
					<div>
						<h2 class="font-headline font-semibold text-[#305724] text-[24px] lg:text-[32px] leading-[1.25]">
							<?php echo wp_kses_post( $concern_title_html ); ?>
						</h2>
						<?php if ( $concern_subtitle ) : ?>
							<p class="font-body text-[13px] lg:text-sm text-[#525151] mt-2"><?php echo esc_html( $concern_subtitle ); ?></p>
						<?php endif; ?>
					</div>
					<a id="vv-concern-viewall" href="<?php echo esc_url( $shop_url ); ?>" data-shop-url="<?php echo esc_url( $shop_url ); ?>" class="shrink-0 inline-flex items-center gap-1.5 border border-[#305724] text-[#305724] font-medium text-sm whitespace-nowrap vv-r-8 px-5 py-2 hover:bg-[#ECF3E9] transition-colors">
						<span><?php esc_html_e( 'View All', 'vanaveda' ); ?></span><span aria-hidden="true">→</span>
					</a>
				</div>

				<div id="vv-concern-tabs" class="flex flex-row flex-nowrap md:flex-wrap items-center gap-4 overflow-x-auto md:overflow-visible mb-5 py-1 vv-scrollbar-none" role="tablist" aria-label="<?php esc_attr_e( 'Filter products by health concern', 'vanaveda' ); ?>">
					<button type="button" role="tab" aria-selected="true" data-concern-filter="all" data-viewall-url="<?php echo esc_url( $shop_url ); ?>" class="vv-concern-tab is-active">
						<?php esc_html_e( 'All', 'vanaveda' ); ?>
					</button>
					<?php foreach ( $concern_cats as $cat ) : ?>
						<?php $cat_link = get_term_link( $cat ); ?>
						<button type="button" role="tab" aria-selected="false" data-concern-filter="<?php echo esc_attr( $cat->slug ); ?>" data-viewall-url="<?php echo esc_url( is_wp_error( $cat_link ) ? $shop_url : $cat_link ); ?>" class="vv-concern-tab">
							<?php echo esc_html( $cat->name ); ?>
						</button>
					<?php endforeach; ?>
				</div>

				<div id="vv-concern-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5 items-stretch">
					<?php
					foreach ( $concern_products as $c_index => $prod ) {
						echo '<div class="vv-concern-item"' . ( $c_index >= 4 ? ' hidden' : '' ) . '>';
						get_template_part( 'template-parts/components/product-card', null, array( 'product' => $prod ) );
						echo '</div>';
					}
					?>
				</div>
			</div>

			<script>
			(function(){
				var tabs = document.querySelectorAll('#vv-concern-tabs [data-concern-filter]');
				var items = document.querySelectorAll('#vv-concern-grid .vv-concern-item');
				var viewAll = document.getElementById('vv-concern-viewall');
				if (!tabs.length || !items.length) return;
				var LIMIT = 4;
				function apply(btn) {
					var target = btn.getAttribute('data-concern-filter');
					tabs.forEach(function(t){
						var on = t === btn;
						t.classList.toggle('is-active', on);
						t.setAttribute('aria-selected', on ? 'true' : 'false');
					});
					if (viewAll) {
						var url = btn.getAttribute('data-viewall-url') || viewAll.getAttribute('data-shop-url');
						if (url) viewAll.setAttribute('href', url);
					}
					var shown = 0;
					items.forEach(function(wrap){
						var card = wrap.querySelector('[data-vv-cat]');
						var cats = card ? (card.getAttribute('data-vv-cat') || '').toLowerCase().split(',') : [];
						var match = (target === 'all') || cats.indexOf(target) !== -1;
						if (match && shown < LIMIT) { wrap.removeAttribute('hidden'); shown++; } else { wrap.setAttribute('hidden', ''); }
					});
				}
				tabs.forEach(function(btn){
					btn.addEventListener('click', function(){ apply(btn); });
				});
			})();
			</script>
		</section>
	<?php endif; ?>

	<!-- 5. Our Bestsellers -->
	<?php if ( ! empty( $bestsellers ) ) : ?>
		<?php $has_more_bestsellers = count( $bestsellers ) > 4; ?>
		<section id="bestsellers" class="vv-min-section vv-min-divider vv-curve-top vv-curve-soft">
			<div class="vv-min-container">
				<div class="flex flex-wrap items-end justify-between gap-4 mb-7">
					<div>
						<h2 class="font-headline text-headline-sm lg:text-headline-md text-on-surface">
							<?php echo esc_html( vanaveda_setting( 'bestsellers_title', __( 'Our Bestsellers', 'vanaveda' ) ) ); ?>
						</h2>
						<?php if ( vanaveda_setting( 'bestsellers_subtitle', '' ) ) : ?>
							<p class="font-body text-body-md text-on-surface-variant mt-1"><?php echo esc_html( vanaveda_setting( 'bestsellers_subtitle', '' ) ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( $has_more_bestsellers ) : ?>
						<button type="button" id="vv-bestsellers-toggle" aria-expanded="false" class="vv-min-btn vv-min-btn-outline shrink-0">
							<span class="vv-bestsellers-toggle-label"><?php esc_html_e( 'View All', 'vanaveda' ); ?></span>
							<?php echo vanaveda_icon( 'arrow_forward', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					<?php else : ?>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-min-btn vv-min-btn-outline shrink-0">
							<span><?php esc_html_e( 'View All', 'vanaveda' ); ?></span>
							<?php echo vanaveda_icon( 'arrow_forward', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php endif; ?>
				</div>
				<div id="vv-bestsellers-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6 items-stretch">
					<?php
					foreach ( $bestsellers as $b_index => $prod ) {
						echo '<div class="vv-bestseller-item h-full"' . ( $b_index >= 4 ? ' hidden' : '' ) . '>';
						get_template_part( 'template-parts/components/product-card', null, array( 'product' => $prod ) );
						echo '</div>';
					}
					?>
				</div>
			</div>
			<?php if ( $has_more_bestsellers ) : ?>
				<script>
				(function(){
					var btn = document.getElementById('vv-bestsellers-toggle');
					var items = document.querySelectorAll('#vv-bestsellers-grid .vv-bestseller-item');
					if (!btn || !items.length) return;
					var lbl = btn.querySelector('.vv-bestsellers-toggle-label');
					var expanded = false;
					btn.addEventListener('click', function(){
						expanded = !expanded;
						btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
						if (lbl) lbl.textContent = expanded ? '<?php echo esc_js( __( 'Show Less', 'vanaveda' ) ); ?>' : '<?php echo esc_js( __( 'View All', 'vanaveda' ) ); ?>';
						items.forEach(function(item, idx){
							if (idx >= 4) {
								if (expanded) item.removeAttribute('hidden');
								else item.setAttribute('hidden', '');
							}
						});
					});
				})();
				</script>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<!-- 6. Shop by Categories (Krishna Ayurved dark green category tiles) -->
	<?php if ( ! empty( $categories ) ) : ?>
		<section id="categories" class="vv-cat-section vv-curve-top">
			<div class="vv-min-container">
				<div class="flex items-center justify-between gap-4 mb-6 md:mb-8">
					<h2 class="vv-cat-heading">
						<?php echo esc_html( vanaveda_setting( 'categories_title', __( 'Shop by Categories', 'vanaveda' ) ) ); ?>
					</h2>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-cat-viewall" aria-label="<?php esc_attr_e( 'View All', 'vanaveda' ); ?>">
						<span class="vv-cat-lbl-desk"><?php esc_html_e( 'All categories', 'vanaveda' ); ?></span>
						<span class="vv-cat-lbl-mob"><?php esc_html_e( 'All', 'vanaveda' ); ?></span>
						<span aria-hidden="true">→</span>
					</a>
				</div>

				<div class="vv-cat-grid" style="--vv-cat-cols: <?php echo esc_attr( (string) min( 6, max( 1, count( $categories ) ) ) ); ?>;">
					<?php foreach ( $categories as $cat ) : ?>
						<?php
						$cat_link = get_term_link( $cat );
						if ( is_wp_error( $cat_link ) ) {
							continue;
						}
						$cat_rel = 'assets/images/categories/' . sanitize_file_name( $cat->slug ) . '.jpg';
						$cat_abs = get_template_directory() . '/' . $cat_rel;
						$cat_img = '';
						if ( file_exists( $cat_abs ) ) {
							$cat_img = add_query_arg( 'v', (string) filemtime( $cat_abs ), get_template_directory_uri() . '/' . $cat_rel );
						}
						if ( ! $cat_img ) {
							$cat_img = vanaveda_term_image_url( $cat, 'woocommerce_thumbnail' );
						}
						// Fallback: first product photo in this category (covers custom category slugs).
						if ( ! $cat_img && vanaveda_wc_active() ) {
							$cat_prods = wc_get_products(
								array(
									'limit'    => 1,
									'status'   => 'publish',
									'category' => array( $cat->slug ),
								)
							);
							if ( ! empty( $cat_prods ) ) {
								$cat_img = vanaveda_product_image_url( $cat_prods[0], 'woocommerce_thumbnail' );
							}
						}
						?>
						<a href="<?php echo esc_url( $cat_link ); ?>" class="vv-cat-card">
							<?php if ( $cat_img ) : ?>
								<img src="<?php echo esc_url( $cat_img ); ?>" alt="<?php echo esc_attr( $cat->name ); ?>" width="108" height="108" class="vv-cat-icon">
							<?php else : ?>
								<?php echo vanaveda_icon( 'spa', 'vv-cat-icon text-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
							<p class="vv-cat-title"><?php echo esc_html( $cat->name ); ?></p>
							<p class="vv-cat-count"><?php echo esc_html( sprintf( _n( '%d product', '%d products', $cat->count, 'vanaveda' ), $cat->count ) ); ?></p>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 7. Combo Deals (Krishna Ayurved horizontal cards on cream background) -->
	<?php if ( ! empty( $combo_products ) ) : ?>
		<?php
		$combo_title      = vanaveda_setting( 'combos_title', __( 'Combo Deals', 'vanaveda' ) );
		$combo_title_html = esc_html( $combo_title );
		if ( false !== stripos( $combo_title, 'Deals' ) ) {
			$combo_title_html = preg_replace( '/(Deals)/i', '<span style="color:#C2410C;font-style:italic;font-weight:600;font-size:90%;">$1</span>', $combo_title_html );
		}
		$combo_subtitle = vanaveda_setting( 'combos_subtitle', __( 'Better together — save more', 'vanaveda' ) );
		?>
		<section id="vv-combos" class="vv-combo-section vv-curve-top">
			<div class="vv-min-container">
				<div class="mb-6 md:mb-8">
					<div class="flex items-start justify-between gap-4">
						<div class="flex-auto">
							<h2 class="vv-combo-heading">
								<?php echo wp_kses_post( $combo_title_html ); ?>
							</h2>
							<?php if ( $combo_subtitle ) : ?>
								<p class="vv-combo-sub"><?php echo esc_html( $combo_subtitle ); ?></p>
							<?php endif; ?>
						</div>
						<a href="<?php echo esc_url( vanaveda_cat_url( $combo_slug ) ); ?>" class="vv-combo-viewall">
							<span class="vv-combo-lbl-desk"><?php esc_html_e( 'View All', 'vanaveda' ); ?></span>
							<span class="vv-combo-lbl-mob"><?php esc_html_e( 'All', 'vanaveda' ); ?></span>
							<span aria-hidden="true">→</span>
						</a>
					</div>
				</div>

				<div class="vv-combo-grid" style="--vv-combo-cols: <?php echo esc_attr( (string) min( 2, max( 1, count( $combo_products ) ) ) ); ?>">
					<?php foreach ( $combo_products as $combo ) : ?>
						<?php
						$c_img     = ( function_exists( 'vanaveda_product_hover_url' ) ? vanaveda_product_hover_url( $combo ) : '' ) ?: vanaveda_product_image_url( $combo, 'medium_large' );
						$c_reg     = (float) $combo->get_regular_price();
						$c_sale    = (float) $combo->get_price();
						$c_has     = '' !== $combo->get_price();
						$c_disc    = $c_has ? vanaveda_discount_pct( $c_reg, $c_sale ) : 0;
						$c_desc    = $combo->get_short_description() ?: $combo->get_description();
						$c_summary = wp_trim_words( wp_strip_all_tags( $c_desc ), 12 );
						?>
						<div class="vv-combo-card">
							<a href="<?php echo esc_url( $combo->get_permalink() ); ?>" class="vv-combo-img">
								<img src="<?php echo esc_url( $c_img ); ?>" alt="<?php echo esc_attr( $combo->get_name() ); ?>" class="vv-card-img vv-card-img-main vv-card-hover-fill" width="100" height="100">
							</a>
							<div class="vv-combo-body">
								<?php if ( $c_disc > 0 ) : ?>
									<p class="vv-combo-save"><?php echo esc_html( sprintf( __( 'SAVE %d%%', 'vanaveda' ), $c_disc ) ); ?></p>
								<?php endif; ?>
								<p class="vv-combo-title">
									<a href="<?php echo esc_url( $combo->get_permalink() ); ?>"><?php echo esc_html( $combo->get_name() ); ?></a>
								</p>
								<?php if ( $c_summary ) : ?>
									<p class="vv-combo-desc"><?php echo esc_html( $c_summary ); ?></p>
								<?php endif; ?>
								<div class="vv-combo-pricerow">
									<div class="vv-combo-prices">
										<?php if ( $c_has ) : ?>
											<span class="vv-combo-now"><?php echo esc_html( vanaveda_format_inr( $c_sale ) ); ?></span>
											<?php if ( $c_reg > $c_sale ) : ?>
												<span class="vv-combo-was"><?php echo esc_html( vanaveda_format_inr( $c_reg ) ); ?></span>
											<?php endif; ?>
										<?php else : ?>
											<span class="vv-combo-now" style="font-size:16px;"><?php esc_html_e( 'Price on request', 'vanaveda' ); ?></span>
										<?php endif; ?>
									</div>
									<a href="<?php echo esc_url( $combo->get_permalink() ); ?>" class="vv-combo-btn" aria-label="<?php echo esc_attr( sprintf( __( 'Shop combo: %s', 'vanaveda' ), $combo->get_name() ) ); ?>">
										<span><?php esc_html_e( 'Shop combo', 'vanaveda' ); ?></span><span aria-hidden="true">→</span>
									</a>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 8. Customer Testimonials (Krishna-style green banner, real reviews) -->
	<?php
	$review_items = array();
	foreach ( $reviews as $rev ) {
		$r_prod = function_exists( 'wc_get_product' ) ? wc_get_product( $rev->comment_post_ID ) : null;
		if ( ! $r_prod ) {
			continue;
		}
		$author           = trim( (string) $rev->comment_author );
		$review_items[] = array(
			'quote'   => wp_trim_words( wp_strip_all_tags( $rev->comment_content ), 40 ),
			'author'  => $author,
			'initial' => function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $author, 0, 1 ) ) : strtoupper( substr( $author, 0, 1 ) ),
			'product' => $r_prod->get_name(),
			'rating'  => (int) get_comment_meta( $rev->comment_ID, 'rating', true ),
		);
	}
	$review_items    = array_slice( $review_items, 0, 5 );
	$using_sample    = false;
	if ( empty( $review_items ) ) {
		$sample_rows = vanaveda_parse_lines( (string) vanaveda_setting( 'testimonials_sample', '' ) );
		if ( empty( $sample_rows ) ) {
			$sample_rows = array(
				array( 'Priya Sharma', 'She-Feel Capsule', '5', 'I used She-Feel Capsule for two months as guided. The results are gentle and visible. Happy with the quality and quick delivery.', 'priya-sharma.jpg' ),
				array( 'Rakesh Verma', 'Zero Pain Oil', '5', 'After long hours of driving my knee pain was daily. Regular massage with Zero Pain Oil gave real relief. Packaging was sealed and neat.', 'rakesh-verma.jpg' ),
				array( 'Neha Gupta', 'She-Feel Combo (Ointment & Oil)', '5', 'The She-Feel combo is easy to use and came well packed. I have been following it for six weeks and I am happy with the results and guidance.', 'neha-gupta.jpg' ),
				array( 'Sunita Devi', 'Kabjkaatu Churn', '4', 'Kabjkaatu Churn helped my digestion and morning routine. Taste is herbal but easy to take with warm water.', 'sunita-devi.jpg' ),
				array( 'Amit Kumar', 'Zero Pain Capsule', '5', 'Ordered Zero Pain Capsule for my father. He felt better within a few weeks. Support team also guided dosage on WhatsApp.', 'amit-kumar.jpg' ),
			);
		}
		foreach ( array_slice( $sample_rows, 0, 5 ) as $srow ) {
			$s_name  = trim( (string) ( $srow[0] ?? '' ) );
			$s_prod  = trim( (string) ( $srow[1] ?? '' ) );
			$s_rate  = max( 1, min( 5, (int) ( $srow[2] ?? 5 ) ) );
			$s_quote = trim( (string) ( $srow[3] ?? '' ) );
			$s_photo = trim( (string) ( $srow[4] ?? '' ) );
			if ( '' === $s_name || '' === $s_quote ) {
				continue;
			}
			$s_photo_url = '';
			if ( '' !== $s_photo ) {
				$s_photo_url = preg_match( '#^https?://#i', $s_photo ) ? $s_photo : VANAVEDA_URI . '/assets/images/testimonials/' . basename( $s_photo );
			}
			$review_items[] = array(
				'quote'   => $s_quote,
				'author'  => $s_name,
				'initial' => function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $s_name, 0, 1 ) ) : strtoupper( substr( $s_name, 0, 1 ) ),
				'product' => $s_prod,
				'rating'  => $s_rate,
				'photo'   => $s_photo_url,
				'sample'  => true,
			);
		}
		$using_sample = ! empty( $review_items );
	}
	$source_label    = trim( (string) vanaveda_setting( 'reviews_source_label', '' ) );
	$source_rating   = trim( (string) vanaveda_setting( 'reviews_source_rating', '' ) );
	$source_count    = (int) vanaveda_setting( 'reviews_source_count', 0 );
	$source_url      = trim( (string) vanaveda_setting( 'reviews_source_url', '' ) );
	$has_ext_reviews = ( '' !== $source_label && '' !== $source_rating );
	?>
	<?php if ( ! empty( $review_items ) || $has_ext_reviews ) : ?>
		<section id="testimonials" aria-label="<?php esc_attr_e( 'Customer reviews', 'vanaveda' ); ?>" class="bg-primary text-white py-14 sm:py-16 lg:py-20 vv-curve-top">
			<div class="vv-min-container text-center">
				<h2 class="font-headline font-semibold text-white text-[24px] sm:text-[28px] lg:text-[32px] leading-[1.25]">
					<?php echo esc_html( vanaveda_setting( 'testimonials_title', __( 'What Our Customers Say', 'vanaveda' ) ) ); ?>
				</h2>
				<?php $testimonials_subtitle = vanaveda_setting( 'testimonials_subtitle', __( 'Rated 4.0 out of 5 on Justdial · Trusted Ayurvedic care since 2013', 'vanaveda' ) ); ?>
				<?php if ( $testimonials_subtitle ) : ?>
					<p class="font-body text-[14px] sm:text-[16px] leading-relaxed text-[#C8DFC8] max-w-[620px] mx-auto mt-3">
						<?php echo esc_html( $testimonials_subtitle ); ?>
					</p>
				<?php endif; ?>

				<?php if ( ! empty( $review_items ) ) : ?>
					<div id="vv-testimonials" class="vv-tav mx-auto" data-n="<?php echo esc_attr( count( $review_items ) ); ?>">
						<!-- Avatar strip (Krishna style: centre big, sides smaller) -->
						<div class="vv-tav-stage relative mx-auto my-7 sm:my-9" data-tav-stage>
							<?php foreach ( $review_items as $idx => $item ) : ?>
								<button type="button" class="vv-tav-avatar absolute left-1/2 top-1/2 rounded-full overflow-hidden bg-[#4A7A44] text-white flex items-center justify-center font-bold cursor-pointer border-0 p-0" data-tav-idx="<?php echo esc_attr( $idx ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Show review by %s', 'vanaveda' ), $item['author'] ) ); ?>">
									<?php if ( ! empty( $item['photo'] ) ) : ?>
										<img src="<?php echo esc_url( $item['photo'] ); ?>" alt="<?php echo esc_attr( $item['author'] ); ?>" width="400" height="400" class="w-full h-full object-cover" decoding="async">
									<?php else : ?>
										<span class="text-[28px] leading-none" aria-hidden="true"><?php echo esc_html( $item['initial'] ); ?></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>

						<!-- Quotes -->
						<div class="vv-tav-body relative max-w-[680px] mx-auto" data-tav-body>
							<?php foreach ( $review_items as $idx => $item ) : ?>
								<div class="vv-tav-slide <?php echo 0 === $idx ? 'is-active' : ''; ?> absolute left-0 top-0 w-full" data-tav-slide="<?php echo esc_attr( $idx ); ?>">
									<?php if ( $item['rating'] > 0 ) : ?>
										<span role="img" class="inline-flex items-center gap-0.5 text-[#F7C948] mb-2" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %d out of 5', 'vanaveda' ), $item['rating'] ) ); ?>">
											<?php for ( $s = 0; $s < 5; $s++ ) : ?>
												<?php echo vanaveda_icon( 'star', 'text-[18px]', $s < $item['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<?php endfor; ?>
										</span>
									<?php endif; ?>
									<p class="font-body text-[16px] md:text-[17px] leading-[1.7] text-[#C8DFC8] max-w-[640px] mx-auto mb-5">“<?php echo esc_html( $item['quote'] ); ?>”</p>
									<p class="font-title text-[16px] font-bold text-white leading-snug">
										<?php echo esc_html( $item['author'] ); ?>
									</p>
									<p class="font-body text-[14px] mt-1" style="color:#EAF3E8;"><?php echo esc_html( $item['product'] ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>

						<!-- Dashes -->
						<?php if ( count( $review_items ) > 1 ) : ?>
							<div class="flex items-center justify-center gap-2 mt-9" role="group" aria-label="<?php esc_attr_e( 'Review slides', 'vanaveda' ); ?>">
								<?php foreach ( $review_items as $idx => $item ) : ?>
									<button type="button" class="vv-tav-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-tav-dot="<?php echo esc_attr( $idx ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Show review %d', 'vanaveda' ), $idx + 1 ) ); ?>"></button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<style>
					.vv-tav-stage{width:100%;max-width:760px;height:150px}
					@media (min-width:640px){.vv-tav-stage{height:180px}}
					.vv-tav-avatar{transform:translate(-50%,-50%);transition:width 450ms ease,height 450ms ease,opacity 450ms ease,transform 450ms ease;will-change:transform,width,height,opacity}
					.vv-tav-avatar:focus-visible{outline:2px solid #fff;outline-offset:3px}
					.vv-tav-body{height:230px}
					@media (min-width:640px){.vv-tav-body{height:190px}}
					.vv-tav-slide{opacity:0;visibility:hidden;pointer-events:none;transition:opacity 450ms ease,visibility 0s linear 450ms}
					.vv-tav-slide.is-active{opacity:1;visibility:visible;pointer-events:auto;transition:opacity 450ms ease,visibility 0s}
					.vv-tav-dot{height:24px;width:28px;background:transparent;border:0;padding:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:width 450ms ease}
					.vv-tav-dot.is-active{width:48px}
					.vv-tav-dot::before{content:"";display:block;width:100%;height:3px;border-radius:1px;background-color:#5C8A56;transition:background-color 450ms ease}
					.vv-tav-dot.is-active::before{background-color:#fff}
					</style>
					<script>
					(function(){
						var root = document.getElementById('vv-testimonials');
						if (!root) return;
						var n = parseInt(root.getAttribute('data-n'), 10) || 0;
						if (n < 1) return;
						var avatars = root.querySelectorAll('[data-tav-idx]');
						var slides = root.querySelectorAll('[data-tav-slide]');
						var dots = root.querySelectorAll('[data-tav-dot]');
						var stage = root.querySelector('[data-tav-stage]');
						var active = 0, timer = null;
						var mobile = window.matchMedia('(max-width: 639px)').matches;
						var sp = 0;
						var sz0 = mobile ? 96 : 140, sz1 = mobile ? 64 : 92, sz2 = mobile ? 48 : 72;
						function spacing() {
							var base = n <= 3 ? (mobile ? 115 : 200) : (n === 4 ? (mobile ? 85 : 130) : (mobile ? 70 : 144));
							var stageW = stage ? stage.clientWidth : root.clientWidth;
							if (!stageW) return base;
							var outer = n <= 3 ? sz1 : sz2;
							var maxD = n <= 3 ? 1 : 2;
							var fit = Math.max(32, (stageW / 2 - outer / 2 - 6) / maxD);
							return Math.min(base, fit);
						}
						function diff(i, from) { var d = i - from; if (d > n / 2) d -= n; if (d < -(n / 2)) d += n; return d; }
						function render() {
							sp = spacing();
							avatars.forEach(function(el, i) {
								var d = diff(i, active), ad = Math.abs(d), size = ad === 0 ? sz0 : ad === 1 ? sz1 : ad === 2 ? sz2 : 0;
								var op = ad === 0 ? 1 : ad === 1 ? 0.6 : ad === 2 ? 0.3 : 0;
								el.style.width = size + 'px';
								el.style.height = size + 'px';
								el.style.opacity = op;
								el.style.transform = 'translate(-50%,-50%) translateX(' + (d * sp) + 'px)';
								el.style.zIndex = String(10 - ad);
								el.style.pointerEvents = size ? 'auto' : 'none';
							});
							slides.forEach(function(s, i) { s.classList.toggle('is-active', i === active); });
							dots.forEach(function(d, i) { d.classList.toggle('is-active', i === active); });
						}
						function go(next) { active = ((next % n) + n) % n; render(); }
						function start() { stop(); if (n > 1) timer = setInterval(function(){ go(active + 1); }, 4000); }
						function stop() { if (timer) { clearInterval(timer); timer = null; } }
						avatars.forEach(function(el, i) { el.addEventListener('click', function(){ go(i); start(); }); });
						dots.forEach(function(el, i) { el.addEventListener('click', function(){ go(i); start(); }); });
						if (stage) {
							stage.addEventListener('mouseenter', stop);
							stage.addEventListener('mouseleave', start);
						}
						window.addEventListener('resize', function(){ mobile = window.matchMedia('(max-width: 639px)').matches; sz0 = mobile ? 96 : 140; sz1 = mobile ? 64 : 92; sz2 = mobile ? 48 : 72; render(); });
						render();
						start();
					})();
					</script>
				<?php endif; ?>

				<?php if ( $has_ext_reviews && ! $using_sample ) : ?>
					<div class="<?php echo ! empty( $review_items ) ? 'mt-10 pt-8 border-t border-white/15 ' : 'mt-8 '; ?>flex flex-col items-center gap-3">
						<div class="flex items-center gap-2.5">
							<span class="inline-flex items-center gap-0.5 text-[#F7C948]" aria-hidden="true">
								<?php for ( $s = 0; $s < 5; $s++ ) : ?>
									<?php echo vanaveda_icon( 'star', 'text-[24px]', $s < (int) round( (float) $source_rating ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php endfor; ?>
							</span>
							<span class="font-headline font-bold text-[26px] sm:text-[30px] text-white tabular-nums"><?php echo esc_html( $source_rating ); ?> / 5</span>
						</div>
						<p class="font-body text-[15px] sm:text-[16px] text-[#C8DFC8] max-w-xl">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: rating, 2: source name, 3: review count. */
									_n( 'Rated %1$s out of 5 on %2$s based on %3$s customer rating.', 'Rated %1$s out of 5 on %2$s based on %3$s customer ratings.', max( 1, $source_count ), 'vanaveda' ),
									$source_rating,
									$source_label,
									number_format_i18n( $source_count )
								)
							);
							?>
						</p>
						<?php if ( $source_url ) : ?>
							<a href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener noreferrer" class="vv-min-btn vv-min-btn-accent mt-1">
								<span><?php echo esc_html( sprintf( __( 'Read Reviews on %s', 'vanaveda' ), $source_label ) ); ?></span>
								<?php echo vanaveda_icon( 'arrow_forward', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- 9. Blogs (latest published posts) -->
	<?php if ( ! empty( $blog_posts ) ) : ?>
		<section id="latest-articles" class="vv-min-section vv-min-divider bg-[#F7F4EE] vv-curve-top">
			<div class="vv-min-container">
				<div class="text-center mb-8 lg:mb-10">
					<h2 class="font-headline font-semibold text-primary text-[24px] sm:text-[28px] lg:text-[32px] leading-tight">
						<?php echo esc_html( vanaveda_setting( 'blogs_title', __( 'Blogs', 'vanaveda' ) ) ); ?>
					</h2>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7 items-stretch">
					<?php foreach ( array_slice( $blog_posts, 0, 3 ) as $rp ) : ?>
						<?php
						$thumb = vanaveda_blog_thumbnail_url( $rp->ID, 'vanaveda-article' );
						$cats  = get_the_category( $rp->ID );
						?>
						<a href="<?php echo esc_url( get_permalink( $rp->ID ) ); ?>" class="group rounded-2xl bg-white border border-outline-variant overflow-hidden flex flex-col hover:border-primary/40 hover:shadow-md transition-all">
							<?php if ( $thumb ) : ?>
								<div class="aspect-[16/10] bg-surface-container overflow-hidden">
									<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( get_the_title( $rp->ID ) ); ?>" width="400" height="250" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
								</div>
							<?php endif; ?>
							<div class="p-5 lg:p-6 flex flex-col gap-2.5 flex-1">
								<?php if ( ! empty( $cats ) ) : ?>
									<span class="font-body text-[13px] font-medium text-[#2D5A27]"><?php echo esc_html( $cats[0]->name ); ?></span>
								<?php endif; ?>
								<h3 class="font-title font-semibold text-[17px] lg:text-[20px] leading-snug text-on-surface group-hover:text-primary transition-colors"><?php echo esc_html( get_the_title( $rp->ID ) ); ?></h3>
								<?php
								$excerpt = $rp->post_excerpt ? $rp->post_excerpt : wp_trim_words( wp_strip_all_tags( $rp->post_content ), 24 );
								if ( $excerpt ) :
									?>
									<p class="font-body text-[14px] lg:text-[14.5px] leading-relaxed text-on-surface-variant line-clamp-3"><?php echo esc_html( $excerpt ); ?></p>
								<?php endif; ?>
							</div>
						</a>
					<?php endforeach; ?>
				</div>

				<div class="mt-8 lg:mt-10 flex justify-center">
					<a href="<?php echo esc_url( $blog_url ); ?>" class="vv-min-btn vv-min-btn-outline">
						<span><?php esc_html_e( 'View All Blogs', 'vanaveda' ); ?></span>
						<?php echo vanaveda_icon( 'arrow_forward', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 10. Shoppable Video Reels (Muted Autoplay + Bottom Product Banner + Quick-Buy Modal) -->
	<?php if ( ! empty( $videos ) ) : ?>
		<?php
		$fallback_pool = ! empty( $bestsellers ) ? $bestsellers : array();
		$video_cards   = array();
		foreach ( $videos as $vidx => $video ) {
			$vp = null;
			if ( ! empty( $video['product_slug'] ) && function_exists( 'wc_get_product' ) ) {
				$vpost = get_page_by_path( $video['product_slug'], OBJECT, 'product' );
				if ( $vpost ) {
					$vp = wc_get_product( $vpost->ID );
				}
			}
			if ( ! $vp && ! empty( $fallback_pool ) ) {
				$vp = $fallback_pool[ $vidx % count( $fallback_pool ) ];
			}
			$prod_payload = array(
				'id'         => 0,
				'title'      => $video['title'] ?: __( 'Ayurvedic Formulation', 'vanaveda' ),
				'url'        => vanaveda_shop_url(),
				'image'      => '',
				'price'      => __( 'View Product', 'vanaveda' ),
				'has_price'  => false,
				'desc'       => __( 'Pure classical Ayurvedic formulation crafted in small batches by Namo Ayurveda.', 'vanaveda' ),
				'highlights' => array(),
				'checkout'   => vanaveda_shop_url(),
			);
			if ( $vp && is_a( $vp, 'WC_Product' ) ) {
				$vp_id       = $vp->get_id();
				$vp_raw      = $vp->get_price();
				$vp_has      = '' !== $vp_raw && null !== $vp_raw && (float) $vp_raw > 0;
				$vp_ed       = function_exists( 'vanaveda_get_product_editorial_data' ) ? vanaveda_get_product_editorial_data( $vp ) : array();
				$vp_short    = $vp_ed['short_desc'] ?? wp_strip_all_tags( (string) $vp->get_short_description() );
				$vp_hl       = array_slice( $vp_ed['highlights'] ?? array(), 0, 3 );
				$vp_gallery  = array();
				if ( function_exists( 'vanaveda_get_product_gallery_slides' ) ) {
					foreach ( array_slice( vanaveda_get_product_gallery_slides( $vp ), 0, 4 ) as $gslide ) {
						if ( ! empty( $gslide['img'] ) ) {
							$vp_gallery[] = $gslide['img'];
						}
					}
				}
				$vp_thumb = vanaveda_product_image_url( $vp, 'woocommerce_thumbnail' );
				if ( empty( $vp_gallery ) && $vp_thumb ) {
					$vp_gallery[] = $vp_thumb;
				}
				$prod_payload = array(
					'id'         => $vp_id,
					'title'      => $vp->get_name(),
					'url'        => get_permalink( $vp_id ),
					'image'      => $vp_gallery[0] ?? $vp_thumb,
					'gallery'    => $vp_gallery,
					'price'      => $vp_has ? vanaveda_format_inr( $vp_raw ) : __( 'Price on request', 'vanaveda' ),
					'has_price'  => $vp_has && $vp->is_in_stock() && $vp->is_type( 'simple' ),
					'desc'       => $vp_short ?: __( 'Pure classical Ayurvedic formulation crafted in small batches by Namo Ayurveda.', 'vanaveda' ),
					'highlights' => $vp_hl,
					'checkout'   => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : get_permalink( $vp_id ),
				);
			}
			$video['product'] = $prod_payload;
			$video_cards[]    = $video;
		}
		?>
		<section id="official-videos" class="vv-min-section vv-min-divider vv-curve-top vv-curve-mint">
			<div class="vv-min-container">
				<div class="vv-video-head">
					<div class="vv-video-head-copy">
						<span class="vv-video-eyebrow"><?php esc_html_e( 'Watch & Learn', 'vanaveda' ); ?></span>
						<h2 class="font-headline font-semibold text-primary text-[24px] sm:text-[28px] lg:text-[32px] leading-tight mt-2">
							<?php echo esc_html( vanaveda_setting( 'videos_title', __( 'Ayurveda Tips in Minutes', 'vanaveda' ) ) ); ?>
						</h2>
						<p class="font-body text-body-md text-on-surface-variant mt-2">
							<?php esc_html_e( 'Short videos on everyday wellness, digestion and seasonal care.', 'vanaveda' ); ?>
						</p>
					</div>
				</div>

				<div class="vv-video-rail-wrap">
					<div class="vv-video-rail" data-video-rail tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Ayurveda videos', 'vanaveda' ); ?>">
						<?php foreach ( $video_cards as $vidx => $video ) : ?>
							<?php
							$video_title = $video['title'] ? $video['title'] : __( 'Ayurveda video', 'vanaveda' );
							$vp_data     = $video['product'];
							?>
							<article class="vv-video-card" data-video-card data-video-idx="<?php echo esc_attr( $vidx ); ?>">
								<div class="vv-video-frame" data-video-frame data-autoplay-embed="<?php echo esc_url( $video['embed'] ); ?>" data-video-title="<?php echo esc_attr( $video_title ); ?>">
									<?php if ( ! empty( $video['poster'] ) ) : ?>
										<img class="vv-video-poster" src="<?php echo esc_url( $video['poster'] ); ?>" alt="<?php echo esc_attr( $video_title ); ?>" loading="lazy" decoding="async" width="360" height="640" onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src=this.src.replace('/vi_webp/','/vi/').replace('/oar2.webp','/hqdefault.jpg');}">
									<?php endif; ?>
									<span class="vv-video-shade" aria-hidden="true"></span>
									<span class="vv-video-play" aria-hidden="true">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
									</span>

									<!-- Click area to open Shoppable Reel Modal -->
									<button type="button" class="vv-video-open-hit" data-video-modal-open data-modal-embed="<?php echo esc_url( $video['embed_modal'] ); ?>" data-modal-title="<?php echo esc_attr( $video_title ); ?>" data-modal-product="<?php echo esc_attr( wp_json_encode( $vp_data ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Watch %s and shop %s', 'vanaveda' ), $video_title, $vp_data['title'] ) ); ?>"></button>

									<!-- Bottom Shoppable Product Banner Overlay -->
									<div class="vv-video-shop-bar">
										<?php if ( ! empty( $vp_data['image'] ) ) : ?>
											<span class="vv-video-shop-thumb">
												<img src="<?php echo esc_url( $vp_data['image'] ); ?>" alt="" width="40" height="40" loading="lazy">
											</span>
										<?php endif; ?>
										<div class="min-w-0 flex-1">
											<p class="vv-video-shop-name"><?php echo esc_html( $vp_data['title'] ); ?></p>
											<p class="vv-video-shop-price"><?php echo esc_html( $vp_data['price'] ); ?></p>
										</div>
										<button type="button" class="vv-video-buy-btn" data-video-modal-open data-modal-embed="<?php echo esc_url( $video['embed_modal'] ); ?>" data-modal-title="<?php echo esc_attr( $video_title ); ?>" data-modal-product="<?php echo esc_attr( wp_json_encode( $vp_data ) ); ?>">
											<?php esc_html_e( 'Buy Now', 'vanaveda' ); ?>
										</button>
									</div>
								</div>
								<div class="vv-video-meta">
									<?php if ( ! empty( $video['tag'] ) ) : ?>
										<span class="vv-video-tag"><?php echo esc_html( $video['tag'] ); ?></span>
									<?php endif; ?>
									<h3 class="vv-video-title font-title font-semibold"><?php echo esc_html( $video_title ); ?></h3>
									<?php if ( ! empty( $video['author'] ) ) : ?>
										<p class="vv-video-author"><?php echo esc_html( sprintf( __( 'by %s', 'vanaveda' ), $video['author'] ) ); ?></p>
									<?php endif; ?>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Hero-Style Capsule Pagination Dots -->
				<?php if ( count( $video_cards ) > 1 ) : ?>
					<div class="vv-video-dots" role="group" aria-label="<?php esc_attr_e( 'Video slide pagination', 'vanaveda' ); ?>">
						<?php foreach ( $video_cards as $vidx => $video ) : ?>
							<button type="button" class="vv-video-dot<?php echo 0 === $vidx ? ' is-active' : ''; ?>" data-video-dot="<?php echo esc_attr( $vidx ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Go to video %d', 'vanaveda' ), $vidx + 1 ) ); ?>" aria-current="<?php echo 0 === $vidx ? 'true' : 'false'; ?>"></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>

		<!-- Shoppable Video Reel Modal (outside section stacking context) -->
		<div id="vv-video-modal" class="vv-video-modal" hidden role="dialog" aria-modal="true" aria-labelledby="vv-vm-prod-title">
			<div class="vv-video-modal-backdrop" data-video-modal-close></div>
			<div class="vv-video-modal-dialog">
				<button type="button" class="vv-video-modal-close" data-video-modal-close aria-label="<?php esc_attr_e( 'Close video modal', 'vanaveda' ); ?>">
					<?php echo vanaveda_icon( 'close', 'text-[20px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<div class="vv-video-modal-media">
					<div id="vv-vm-player" class="vv-video-modal-player"></div>
				</div>
				<div class="vv-video-modal-info">
					<div id="vv-vm-prod-thumb-wrap" class="vv-vm-media-box">
						<div class="vv-vm-main-img">
							<img id="vv-vm-prod-img" src="" alt="">
						</div>
						<div id="vv-vm-prod-thumbs" class="vv-vm-thumbs"></div>
					</div>
					<div>
						<span class="vv-vm-eyebrow"><?php esc_html_e( 'Featured Formulation', 'vanaveda' ); ?></span>
						<h3 id="vv-vm-prod-title" class="vv-vm-title"></h3>
						<p id="vv-vm-prod-price" class="vv-vm-price"></p>
					</div>
					<p id="vv-vm-prod-desc" class="vv-vm-desc"></p>
					<ul id="vv-vm-prod-highlights" class="vv-vm-highlights"></ul>
					<form id="vv-vm-buy-form" method="post" action="" class="vv-vm-actions">
						<input type="hidden" id="vv-vm-add-input" name="add-to-cart" value="">
						<div id="vv-vm-qty-row" class="vv-vm-qty-row">
							<div class="vv-pdp-qty-box">
								<button type="button" id="vv-vm-qty-dec" class="vv-pdp-qty-btn" aria-label="<?php esc_attr_e( 'Decrease quantity', 'vanaveda' ); ?>">−</button>
								<input type="number" id="vv-vm-qty-input" name="quantity" value="1" min="1" max="20" class="vv-pdp-qty-input">
								<button type="button" id="vv-vm-qty-inc" class="vv-pdp-qty-btn" aria-label="<?php esc_attr_e( 'Increase quantity', 'vanaveda' ); ?>">+</button>
							</div>
							<button type="submit" id="vv-vm-add-btn" class="vv-pdp-cta-outline flex-1"><?php esc_html_e( 'Add to Cart', 'vanaveda' ); ?></button>
						</div>
						<button type="submit" id="vv-vm-buy-btn" name="vv_buy_now" value="1" class="vv-pdp-cta-solid w-full"><?php esc_html_e( 'BUY NOW', 'vanaveda' ); ?></button>
						<a id="vv-vm-view-link" href="#" class="vv-vm-full-link"><?php esc_html_e( 'View Full Product Details →', 'vanaveda' ); ?></a>
					</form>
				</div>
			</div>
		</div>
		<script>
		(function(){
			var root = document.getElementById('official-videos');
			if (!root) return;
			var rail = root.querySelector('[data-video-rail]');
			if (!rail) return;
			var cards = Array.prototype.slice.call(root.querySelectorAll('[data-video-card]'));
			var prev = root.querySelector('[data-video-prev]');
			var next = root.querySelector('[data-video-next]');
			var dots = Array.prototype.slice.call(root.querySelectorAll('[data-video-dot]'));
			var loadedAuto = false;

			function loadAutoplayReels() {
				if (loadedAuto) return;
				loadedAuto = true;
				var originParam = window.location && window.location.origin ? '&origin=' + encodeURIComponent(window.location.origin) : '';
				root.querySelectorAll('[data-video-frame]').forEach(function(frame, idx) {
					var src = frame.getAttribute('data-autoplay-embed');
					if (!src || frame.querySelector('iframe')) return;
					var iframe = document.createElement('iframe');
					iframe.className = 'vv-video-iframe is-bg-reel';
					iframe.id = 'vv-reel-iframe-' + idx;
					iframe.setAttribute('width', String(Math.round(frame.clientWidth) || 258));
					iframe.setAttribute('height', String(Math.round(frame.clientHeight) || 458));
					iframe.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;border:0;';
					iframe.src = src + originParam;
					iframe.title = frame.getAttribute('data-video-title') || 'Video';
					iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
					iframe.setAttribute('tabindex', '-1');
					iframe.addEventListener('load', function() {
						try {
							iframe.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: iframe.id }), '*');
						} catch (err) {}
					});
					frame.insertBefore(iframe, frame.firstChild);
				});
			}

			window.addEventListener('message', function(ev) {
				if (!ev.origin || ev.origin.indexOf('youtube') === -1) return;
				var data;
				try {
					data = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data;
				} catch (err) {
					return;
				}
				if (!data || !data.id) return;
				var targetIframe = document.getElementById(data.id);
				var frame = targetIframe ? targetIframe.closest('[data-video-frame]') : null;
				if (!frame) return;
				// Fade in iframe ONLY when YouTube reports state=1 (PLAYING), preventing black screens or paused UI.
				var st = (data.event === 'infoDelivery' && data.info) ? data.info.playerState : (data.event === 'onStateChange' ? data.info : null);
				if (st === 1) {
					frame.classList.add('is-playing');
				} else if (st === 2) {
					frame.classList.remove('is-playing');
				}
			});

			if ('IntersectionObserver' in window) {
				var io = new IntersectionObserver(function(entries) {
					entries.forEach(function(entry) {
						if (entry.isIntersecting) {
							loadAutoplayReels();
							io.disconnect();
						}
					});
				}, { rootMargin: '250px 0px' });
				io.observe(root);
			} else {
				loadAutoplayReels();
			}

			// Shoppable Video Modal
			var modal = document.getElementById('vv-video-modal');
			if (modal && modal.parentNode !== document.body) {
				document.body.appendChild(modal);
			}
			var vmPlayer = document.getElementById('vv-vm-player');
			var vmImg = document.getElementById('vv-vm-prod-img');
			var vmThumbWrap = document.getElementById('vv-vm-prod-thumb-wrap');
			var vmThumbs = document.getElementById('vv-vm-prod-thumbs');
			var vmTitle = document.getElementById('vv-vm-prod-title');
			var vmPrice = document.getElementById('vv-vm-prod-price');
			var vmDesc = document.getElementById('vv-vm-prod-desc');
			var vmHighlights = document.getElementById('vv-vm-prod-highlights');
			var vmForm = document.getElementById('vv-vm-buy-form');
			var vmAddInput = document.getElementById('vv-vm-add-input');
			var vmQtyRow = document.getElementById('vv-vm-qty-row');
			var vmBuyBtn = document.getElementById('vv-vm-buy-btn');
			var vmViewLink = document.getElementById('vv-vm-view-link');
			var vmQtyInput = document.getElementById('vv-vm-qty-input');
			var vmQtyDec = document.getElementById('vv-vm-qty-dec');
			var vmQtyInc = document.getElementById('vv-vm-qty-inc');

			function closeModal() {
				if (!modal) return;
				modal.setAttribute('hidden', '');
				document.body.style.overflow = '';
				if (vmPlayer) vmPlayer.innerHTML = '';
			}

			function openModal(trigger) {
				if (!modal || !trigger) return;
				var embed = trigger.getAttribute('data-modal-embed') || '';
				var title = trigger.getAttribute('data-modal-title') || 'Video';
				var prod = {};
				try { prod = JSON.parse(trigger.getAttribute('data-modal-product') || '{}'); } catch (err) {}

				if (vmPlayer) {
					vmPlayer.innerHTML = '';
					if (embed) {
						var ifr = document.createElement('iframe');
						ifr.src = embed;
						ifr.title = title;
						ifr.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
						ifr.setAttribute('allowfullscreen', '');
						vmPlayer.appendChild(ifr);
					}
				}
				var gallery = Array.isArray(prod.gallery) && prod.gallery.length ? prod.gallery : (prod.image ? [prod.image] : []);
				if (vmImg && vmThumbWrap) {
					if (gallery.length) {
						vmImg.src = gallery[0];
						vmImg.alt = prod.title || title;
						vmThumbWrap.hidden = false;
					} else {
						vmThumbWrap.hidden = true;
					}
				}
				if (vmThumbs) {
					vmThumbs.innerHTML = '';
					if (gallery.length > 1) {
						gallery.forEach(function(src, gidx) {
							var tb = document.createElement('button');
							tb.type = 'button';
							tb.className = 'vv-vm-thumb-btn' + (gidx === 0 ? ' is-active' : '');
							tb.setAttribute('aria-label', 'Product image ' + (gidx + 1));
							var ti = document.createElement('img');
							ti.src = src;
							ti.alt = '';
							tb.appendChild(ti);
							tb.addEventListener('click', function() {
								if (vmImg) vmImg.src = src;
								Array.prototype.forEach.call(vmThumbs.querySelectorAll('.vv-vm-thumb-btn'), function(b) {
									b.classList.toggle('is-active', b === tb);
								});
							});
							vmThumbs.appendChild(tb);
						});
						vmThumbs.hidden = false;
					} else {
						vmThumbs.hidden = true;
					}
				}
				if (vmTitle) vmTitle.textContent = prod.title || title;
				if (vmPrice) vmPrice.textContent = prod.price || '';
				if (vmDesc) vmDesc.textContent = prod.desc || '';
				if (vmHighlights) {
					vmHighlights.innerHTML = '';
					var hls = Array.isArray(prod.highlights) ? prod.highlights : [];
					hls.forEach(function(h) {
						var li = document.createElement('li');
						li.textContent = h;
						vmHighlights.appendChild(li);
					});
					vmHighlights.hidden = !hls.length;
				}
				if (vmQtyInput) vmQtyInput.value = '1';
				if (vmForm) vmForm.action = prod.url || '#';
				if (vmAddInput) vmAddInput.value = prod.id ? String(prod.id) : '';
				if (vmQtyRow) vmQtyRow.hidden = !prod.has_price;
				if (vmBuyBtn) vmBuyBtn.hidden = !prod.has_price;
				if (vmViewLink) vmViewLink.href = prod.url || '#';

				modal.removeAttribute('hidden');
				document.body.style.overflow = 'hidden';
			}

			root.addEventListener('click', function(e) {
				var openTrigger = e.target && e.target.closest ? e.target.closest('[data-video-modal-open]') : null;
				if (openTrigger) {
					e.preventDefault();
					openModal(openTrigger);
				}
			});
			if (modal) {
				modal.addEventListener('click', function(e) {
					var closeTrigger = e.target && e.target.closest ? e.target.closest('[data-video-modal-close]') : null;
					if (closeTrigger) closeModal();
				});
			}
			if (vmForm) {
				vmForm.addEventListener('submit', function(e) {
					if (e.submitter && e.submitter.name === 'vv_buy_now') return;
					var cfg = window.vanavedaConfig || {};
					var pid = vmAddInput ? vmAddInput.value : '';
					var qty = vmQtyInput ? (parseInt(vmQtyInput.value || '1', 10) || 1) : 1;
					if (!pid || !cfg.wcCartAjaxUrl || !window.VVCartDrawer) return;
					e.preventDefault();
					var addBtn = document.getElementById('vv-vm-add-btn');
					if (addBtn) addBtn.disabled = true;
					var fd = new FormData();
					fd.append('product_id', pid);
					fd.append('quantity', String(qty));
					fetch(cfg.wcCartAjaxUrl.replace('%%endpoint%%', 'add_to_cart'), {
						method: 'POST',
						body: fd,
						credentials: 'same-origin'
					})
						.then(function(r) { return r.json(); })
						.then(function(res) {
							if (addBtn) addBtn.disabled = false;
							if (!res || res.error) {
								vmForm.submit();
								return;
							}
							closeModal();
							if (typeof window.VVCartDrawer.refresh === 'function') {
								window.VVCartDrawer.refresh().then(function() {
									window.VVCartDrawer.open();
								});
							} else {
								window.VVCartDrawer.open();
							}
						})
						.catch(function() {
							if (addBtn) addBtn.disabled = false;
							vmForm.submit();
						});
				});
			}
			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape' && modal && !modal.hasAttribute('hidden')) closeModal();
			});
			if (vmQtyDec && vmQtyInput) {
				vmQtyDec.addEventListener('click', function() {
					var v = parseInt(vmQtyInput.value || '1', 10);
					if (v > 1) vmQtyInput.value = String(v - 1);
				});
			}
			if (vmQtyInc && vmQtyInput) {
				vmQtyInc.addEventListener('click', function() {
					var v = parseInt(vmQtyInput.value || '1', 10);
					if (v < 20) vmQtyInput.value = String(v + 1);
				});
			}

			function step(){
				if (!cards.length) return 260;
				var gap = parseFloat(getComputedStyle(rail).columnGap || getComputedStyle(rail).gap) || 18;
				return cards[0].getBoundingClientRect().width + gap;
			}
			function setActiveDot(idx) {
				dots.forEach(function(d, i) {
					var on = i === idx;
					d.classList.toggle('is-active', on);
					d.setAttribute('aria-current', on ? 'true' : 'false');
				});
			}
			function sync(){
				var max = Math.max(0, rail.scrollWidth - rail.clientWidth);
				if (prev) prev.disabled = rail.scrollLeft <= 8;
				if (next) next.disabled = max <= 8 || rail.scrollLeft >= max - 4;
				root.classList.toggle('vv-video-static', max <= 8);
				if (dots.length) {
					var idx = 0;
					if (max > 8 && dots.length > 1) {
						var ratio = Math.max(0, Math.min(1, rail.scrollLeft / max));
						idx = Math.round(ratio * (dots.length - 1));
					}
					setActiveDot(idx);
				}
			}
			dots.forEach(function(dot) {
				dot.addEventListener('click', function() {
					var idx = parseInt(dot.getAttribute('data-video-dot') || '0', 10);
					var max = Math.max(0, rail.scrollWidth - rail.clientWidth);
					var targetLeft = dots.length > 1 ? (idx / (dots.length - 1)) * max : 0;
					rail.scrollTo({ left: targetLeft, behavior: 'smooth' });
				});
			});
			if (prev) prev.addEventListener('click', function(){ rail.scrollBy({ left: -step(), behavior: 'smooth' }); });
			if (next) next.addEventListener('click', function(){ rail.scrollBy({ left: step(), behavior: 'smooth' }); });
			var ticking = false;
			rail.addEventListener('scroll', function(){
				if (ticking) return;
				ticking = true;
				window.requestAnimationFrame(function(){ ticking = false; sync(); });
			}, { passive: true });
			window.addEventListener('resize', sync);
			sync();
		})();
		</script>
	<?php endif; ?>

	<!-- 11. Press / Media Links (Customizer) -->
	<?php if ( ! empty( $press_links ) ) : ?>
		<section class="vv-min-section vv-min-divider vv-curve-top vv-curve-white">
			<div class="vv-min-container">
				<h2 class="font-headline text-headline-sm text-on-surface text-center mb-6">
					<?php echo esc_html( vanaveda_setting( 'press_title', __( 'In the Media', 'vanaveda' ) ) ); ?>
				</h2>
				<div class="flex flex-wrap items-center justify-center gap-3">
					<?php foreach ( $press_links as $link ) : ?>
						<a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-xl border border-outline-variant bg-white font-body text-label-md text-on-surface-variant hover:text-primary hover:border-primary transition-colors">
							<?php echo esc_html( $link['label'] ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( is_page() && have_posts() ) : while ( have_posts() ) : the_post(); if ( trim( get_the_content() ) ) : ?>
		<section class="vv-min-section vv-min-divider vv-curve-top vv-curve-white">
			<div class="vv-min-container font-body text-body-md text-on-surface-variant">
				<?php the_content(); ?>
			</div>
		</section>
	<?php endif; endwhile; endif; ?>

	<?php get_template_part( 'template-parts/components/newsletter-whatsapp' ); ?>
</main>
<?php get_footer(); ?>
