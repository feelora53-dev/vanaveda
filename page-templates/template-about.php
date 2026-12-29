<?php
/**
 * Template Name: About Us
 * Hybrid editorial & conversion-focused About Us page for Namo Ayurveda.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$brand_name    = vanaveda_get_brand_name();
$shop_url      = vanaveda_shop_url();
$consult_url   = vanaveda_book_appointment_url();
$contact_url   = function_exists( 'vanaveda_contact_url' ) ? vanaveda_contact_url() : home_url( '/contact-us/' );
$img_base      = trailingslashit( VANAVEDA_URI ) . 'assets/images/';
$hero_img      = get_the_post_thumbnail_url( get_queried_object_id(), 'vanaveda-hero' );
if ( ! $hero_img ) {
	$hero_img = $img_base . 'about/about-hero.webp';
}

$office_addr   = trim( (string) vanaveda_setting( 'office_address', '' ) );
if ( '' === $office_addr ) {
	$office_addr = 'Near Rajasthan Bank HMO, Hanumangarh, Rajasthan 335513, India';
}
$support_email = trim( (string) vanaveda_setting( 'support_email', '' ) );
if ( ! is_email( $support_email ) ) {
	$support_email = 'namoayurvedapvtltd@gmail.com';
}
$support_hours = trim( (string) vanaveda_setting( 'support_hours', '' ) );
if ( '' === $support_hours ) {
	$support_hours = 'Mon – Sat · 10:00 AM – 6:30 PM IST';
}

$cat_url = static function ( $slug ) use ( $shop_url ) {
	if ( function_exists( 'vanaveda_category_url' ) ) {
		return vanaveda_category_url( $slug );
	}
	return $shop_url;
};

$stats = array(
	array(
		'num'   => __( 'Est. 2013', 'vanaveda' ),
		'label' => __( '13+ Years of Ayurvedic Heritage', 'vanaveda' ),
		'desc'  => __( 'Incorporated in Hanumangarh, Rajasthan with deep roots in classical formulations.', 'vanaveda' ),
	),
	array(
		'num'   => __( 'AYUSH & GMP', 'vanaveda' ),
		'label' => __( 'Certified Hygienic Production', 'vanaveda' ),
		'desc'  => __( 'Every oil, churna, and capsule is prepared in strict GMP-compliant facilities.', 'vanaveda' ),
	),
	array(
		'num'   => __( '100% Herbal', 'vanaveda' ),
		'label' => __( 'Clean Botanical Actives', 'vanaveda' ),
		'desc'  => __( 'Zero steroids, zero parabens, and no hidden synthetic painkillers.', 'vanaveda' ),
	),
	array(
		'num'   => __( 'Free Vaidya', 'vanaveda' ),
		'label' => __( 'Personalized Expert Guidance', 'vanaveda' ),
		'desc'  => __( 'Consult certified Ayurvedic doctors online before choosing your routine.', 'vanaveda' ),
	),
);

$certifications = array(
	array(
		'title' => __( 'AYUSH Compliant', 'vanaveda' ),
		'desc'  => __( 'Formulated in line with classical Ayurvedic texts & guidelines.', 'vanaveda' ),
		'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
	),
	array(
		'title' => __( 'GMP Certified', 'vanaveda' ),
		'desc'  => __( 'Prepared under Good Manufacturing Practices for consistent hygiene.', 'vanaveda' ),
		'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>',
	),
	array(
		'title' => __( 'ISO 9001:2015', 'vanaveda' ),
		'desc'  => __( 'Standardized quality management & full batch traceability.', 'vanaveda' ),
		'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>',
	),
	array(
		'title' => __( 'Lab-Tested Purity', 'vanaveda' ),
		'desc'  => __( 'Every batch checked for safety, potency, and botanical purity.', 'vanaveda' ),
		'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6"/><path d="M10 3v6l-4.5 8.5A2 2 0 0 0 7.25 20h9.5a2 2 0 0 0 1.75-2.5L14 9V3"/><path d="M8.5 14h7"/></svg>',
	),
	array(
		'title' => __( 'Cruelty Free', 'vanaveda' ),
		'desc'  => __( '100% plant-derived care crafted without animal testing.', 'vanaveda' ),
		'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>',
	),
);

$pillars = array(
	array(
		'num'   => '01',
		'title' => __( 'Pure Botanical Sourcing', 'vanaveda' ),
		'desc'  => __( 'We source whole roots, barks, leaves, and seeds directly from trusted Indian growers at peak potency — never stale or diluted extracts.', 'vanaveda' ),
		'img'   => $img_base . 'blogs/zero-pain-oil-guide.webp',
		'alt'   => __( 'Raw Ayurvedic herbs and botanicals', 'vanaveda' ),
	),
	array(
		'num'   => '02',
		'title' => __( 'Slow & Authentic Preparation', 'vanaveda' ),
		'desc'  => __( 'Our pain-relief oils and traditional churnas follow classical Taila Pak and Churna Vidhi so active natural compounds stay intact.', 'vanaveda' ),
		'img'   => $img_base . 'blogs/ayurvedic-morning-routine.webp',
		'alt'   => __( 'Traditional Ayurvedic oil preparation and application', 'vanaveda' ),
	),
	array(
		'num'   => '03',
		'title' => __( 'Targeted Daily Formulations', 'vanaveda' ),
		'desc'  => __( 'Instead of one-size-fits-all mixes, every product is designed for a specific need — joint comfort, gut balance, women’s wellness, or vitality.', 'vanaveda' ),
		'img'   => $img_base . 'blogs/she-feel-capsule-womens-wellness.webp',
		'alt'   => __( 'Targeted Ayurvedic wellness herbs', 'vanaveda' ),
	),
	array(
		'num'   => '04',
		'title' => __( 'Transparent Labels & Guidance', 'vanaveda' ),
		'desc'  => __( 'Full ingredient disclosure, clear dosage instructions, and free Vaidya support ensure you know exactly what goes into your routine.', 'vanaveda' ),
		'img'   => $img_base . 'blogs/kabjkaatu-churn-digestion.webp',
		'alt'   => __( 'Daily Ayurvedic capsule routine', 'vanaveda' ),
	),
);

$care_areas = array(
	array(
		'title' => __( 'Pain & Joint Care', 'vanaveda' ),
		'desc'  => __( 'Fast-absorbing oils & capsules for knees, back, neck, and stiffness.', 'vanaveda' ),
		'img'   => $img_base . 'categories/pain-relief.webp',
		'url'   => $cat_url( 'pain-relief' ),
	),
	array(
		'title' => __( 'Digestive Wellness', 'vanaveda' ),
		'desc'  => __( 'Gentle herbal churnas for acidity, bloating, and daily gut comfort.', 'vanaveda' ),
		'img'   => $img_base . 'categories/digestive-wellness.webp',
		'url'   => $cat_url( 'digestive-wellness' ),
	),
	array(
		'title' => __( 'Women’s Wellness', 'vanaveda' ),
		'desc'  => __( 'Hormonal balance, cycle comfort, and natural daily vitality.', 'vanaveda' ),
		'img'   => $img_base . 'categories/womens-wellness.webp',
		'url'   => $cat_url( 'womens-wellness' ),
	),
	array(
		'title' => __( 'Value Combos & Kits', 'vanaveda' ),
		'desc'  => __( 'Curated inside-out routines that save more and work better together.', 'vanaveda' ),
		'img'   => $img_base . 'categories/combos.webp',
		'url'   => $cat_url( 'combos' ),
	),
);
?>
<main id="main-content" class="flex-1 bg-surface">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<!-- 1. Editorial Hero Banner -->
	<section class="py-10 lg:py-16 border-b border-outline-variant bg-surface-container-low">
		<div class="vv-min-container">
			<div class="vv-about-hero-grid">
				<div class="flex flex-col gap-5">
					<span class="vv-min-eyebrow">
						<?php echo esc_html( sprintf( __( 'About %s · Est. 2013', 'vanaveda' ), $brand_name ) ); ?>
					</span>
					<h1 class="font-headline text-headline-lg-mobile lg:text-display-sm text-on-surface text-balance leading-tight">
						<?php esc_html_e( 'Pure Ayurveda, Crafted for Everyday Healing', 'vanaveda' ); ?>
					</h1>
					<p class="font-body text-body-md lg:text-body-lg text-on-surface-variant leading-relaxed max-w-xl">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: brand name */
								__( 'Founded in Hanumangarh, Rajasthan in 2013, %s blends time-tested Ayurvedic Grantha wisdom with modern lab-tested purity — so you get safe, dependable relief for daily life.', 'vanaveda' ),
								$brand_name
							)
						);
						?>
					</p>
					<div class="flex flex-wrap items-center gap-4 pt-2">
						<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-min-btn vv-min-btn-primary">
							<?php esc_html_e( 'Explore Formulations', 'vanaveda' ); ?>
						</a>
						<a href="<?php echo esc_url( $consult_url ); ?>" class="vv-min-btn vv-min-btn-outline">
							<?php esc_html_e( 'Consult a Vaidya (Free)', 'vanaveda' ); ?>
						</a>
					</div>
				</div>

				<div>
					<div class="vv-about-hero-media bg-surface-container border border-outline-variant shadow-sm">
						<img src="<?php echo esc_url( $hero_img ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" loading="eager">
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- 2. At-a-Glance Trust Stats Strip -->
	<section class="py-10 lg:py-12 border-b border-outline-variant bg-surface">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
				<?php foreach ( $stats as $st ) : ?>
					<div class="rounded-2xl border border-outline-variant bg-surface-container-low p-6 flex flex-col gap-2">
						<span class="font-headline text-headline-sm text-primary font-bold"><?php echo esc_html( $st['num'] ); ?></span>
						<h2 class="font-body text-title-sm font-semibold text-on-surface"><?php echo esc_html( $st['label'] ); ?></h2>
						<p class="font-body text-body-sm text-on-surface-variant leading-relaxed"><?php echo esc_html( $st['desc'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 3. Our Philosophy & Origin Story (Editorial 2-Column) -->
	<section class="py-12 lg:py-16 border-b border-outline-variant">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
				<div class="lg:col-span-5 order-2 lg:order-1">
					<div class="aspect-[4/3] rounded-3xl overflow-hidden bg-surface-container border border-outline-variant">
						<img src="<?php echo esc_url( $img_base . 'about/about-philosophy.webp' ); ?>" alt="<?php esc_attr_e( 'Classical Ayurvedic herbal formulations', 'vanaveda' ); ?>" class="w-full h-full object-cover" loading="lazy">
					</div>
				</div>
				<div class="lg:col-span-7 order-1 lg:order-2 flex flex-col gap-4">
					<span class="vv-min-eyebrow"><?php esc_html_e( 'Our Philosophy', 'vanaveda' ); ?></span>
					<h2 class="font-headline text-headline-md lg:text-headline-lg text-on-surface text-balance">
						<?php esc_html_e( 'Ancient Grantha Wisdom, Tested for Modern Families', 'vanaveda' ); ?>
					</h2>
					<p class="font-body text-body-md lg:text-body-lg text-on-surface-variant leading-relaxed">
						<?php esc_html_e( 'Too many wellness products today hide behind vague "herbal" claims or deliver temporary relief using harsh synthetic additives. Namo Ayurveda was incorporated on 5 October 2013 with a clear promise: bring honest, classical Ayurveda into everyday Indian homes without compromising on purity or safety.', 'vanaveda' ); ?>
					</p>
					<p class="font-body text-body-md lg:text-body-lg text-on-surface-variant leading-relaxed">
						<?php esc_html_e( 'Whether it is chronic joint discomfort, sluggish digestion, or women’s hormonal care, every formulation is crafted to address the root cause gently — backed by real Vaidya guidance so you never have to guess what works for your body.', 'vanaveda' ); ?>
					</p>
				</div>
			</div>
		</div>
	</section>

	<!-- 5. Farm to Formulation — 4 Clear Pillars -->
	<section class="py-12 lg:py-16 border-b border-outline-variant">
		<div class="vv-min-container">
			<div class="max-w-2xl mb-10" style="margin-bottom: 2rem;">
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Farm To Formulation', 'vanaveda' ); ?></span>
				<h2 class="font-headline text-headline-md lg:text-headline-lg text-on-surface mt-2">
					<?php esc_html_e( 'How Every Formulation Is Crafted', 'vanaveda' ); ?>
				</h2>
				<p class="font-body text-body-md text-on-surface-variant mt-2">
					<?php esc_html_e( 'From raw herb selection to your doorstep, four simple principles guide everything we make.', 'vanaveda' ); ?>
				</p>
			</div>

			<div class="vv-about-pillars-grid">
				<?php foreach ( $pillars as $pillar ) : ?>
					<article class="vv-about-pillar-card rounded-3xl border border-outline-variant bg-surface-container-low overflow-hidden">
						<div class="vv-about-pillar-media bg-surface-container">
							<img src="<?php echo esc_url( $pillar['img'] ); ?>" alt="<?php echo esc_attr( $pillar['alt'] ); ?>" loading="lazy">
						</div>
						<div class="p-6 flex flex-col justify-center gap-2.5">
							<span class="inline-flex items-center w-fit px-2.5 py-0.5 rounded-full bg-primary-container text-primary font-body text-label-sm font-bold">
								<?php echo esc_html( $pillar['num'] ); ?>
							</span>
							<h3 class="font-headline text-title-lg text-on-surface"><?php echo esc_html( $pillar['title'] ); ?></h3>
							<p class="font-body text-body-sm lg:text-body-md text-on-surface-variant leading-relaxed">
								<?php echo esc_html( $pillar['desc'] ); ?>
							</p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 6. What We Help With — Care Areas -->
	<section class="py-12 lg:py-16 bg-surface-container-low border-b border-outline-variant">
		<div class="vv-min-container">
			<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8" style="margin-bottom: 2rem;">
				<div>
					<span class="vv-min-eyebrow"><?php esc_html_e( 'What We Help With', 'vanaveda' ); ?></span>
					<h2 class="font-headline text-headline-md text-on-surface mt-2">
						<?php esc_html_e( 'Explore Our Core Care Areas', 'vanaveda' ); ?>
					</h2>
				</div>
				<a href="<?php echo esc_url( $shop_url ); ?>" class="vv-min-link shrink-0">
					<?php esc_html_e( 'View All Products →', 'vanaveda' ); ?>
				</a>
			</div>

			<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
				<?php foreach ( $care_areas as $area ) : ?>
					<a href="<?php echo esc_url( $area['url'] ); ?>" class="group rounded-2xl bg-white border border-outline-variant overflow-hidden flex flex-col transition-all hover:border-primary hover:shadow-md">
						<div class="aspect-[4/3] bg-surface-container overflow-hidden">
							<img src="<?php echo esc_url( $area['img'] ); ?>" alt="<?php echo esc_attr( $area['title'] ); ?>" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
						</div>
						<div class="p-5 flex flex-col gap-1.5 flex-1">
							<h3 class="font-headline text-title-md text-on-surface group-hover:text-primary transition-colors"><?php echo esc_html( $area['title'] ); ?></h3>
							<p class="font-body text-body-sm text-on-surface-variant leading-relaxed"><?php echo esc_html( $area['desc'] ); ?></p>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 7. Free Vaidya Consultation CTA Banner -->
	<section class="py-12 lg:py-16 border-b border-outline-variant">
		<div class="vv-min-container">
			<div class="rounded-3xl bg-primary text-white p-8 lg:p-12 vv-about-consult-grid">
				<div class="flex flex-col gap-4">
					<span class="font-body text-label-md uppercase tracking-widest text-white/80 font-semibold">
						<?php esc_html_e( 'Ayurvedic Expert Desk', 'vanaveda' ); ?>
					</span>
					<h2 class="font-headline text-headline-md lg:text-headline-lg text-white text-balance">
						<?php esc_html_e( 'Not Sure Which Formulation Fits Your Routine?', 'vanaveda' ); ?>
					</h2>
					<p class="font-body text-body-md lg:text-body-lg text-white/85 leading-relaxed max-w-xl">
						<?php esc_html_e( 'Speak directly with our qualified Ayurvedic Vaidyas via Video Call, Phone, or WhatsApp — completely free. Get clear dosage and routine advice tailored to your health concern.', 'vanaveda' ); ?>
					</p>
					<div class="flex flex-wrap items-center gap-4 pt-2">
						<a href="<?php echo esc_url( $consult_url ); ?>" class="inline-flex items-center justify-center px-6 py-3 rounded-lg bg-white text-primary font-body text-label-lg font-semibold hover:bg-primary-container transition-colors" style="border-radius: 10px;">
							<?php esc_html_e( 'Book Free Consultation', 'vanaveda' ); ?>
						</a>
						<a href="<?php echo esc_url( $contact_url ); ?>" class="inline-flex items-center justify-center px-6 py-3 rounded-lg border border-white/40 text-white font-body text-label-lg font-medium hover:bg-white/10 transition-colors" style="border-radius: 10px;">
							<?php esc_html_e( 'Contact Support', 'vanaveda' ); ?>
						</a>
					</div>
				</div>

				<div class="grid grid-cols-2 gap-4">
					<div class="rounded-2xl bg-white/10 border border-white/20 p-4 flex flex-col items-center text-center gap-2.5">
						<img src="<?php echo esc_url( $img_base . 'vaidya-male.webp' ); ?>" alt="<?php esc_attr_e( 'Senior Ayurvedic Vaidya', 'vanaveda' ); ?>" class="vv-about-vaidya-avatar" style="object-position: center center;" loading="lazy">
						<div>
							<p class="font-body font-semibold text-white" style="font-size: 1.125rem; line-height: 1.35;"><?php esc_html_e( 'Vaidya Rajesh Sharma', 'vanaveda' ); ?></p>
							<p class="font-body text-label-sm text-white/80"><?php esc_html_e( 'Joint & Pain Care', 'vanaveda' ); ?></p>
						</div>
					</div>
					<div class="rounded-2xl bg-white/10 border border-white/20 p-4 flex flex-col items-center text-center gap-2.5">
						<img src="<?php echo esc_url( $img_base . 'vaidya-female.webp' ); ?>" alt="<?php esc_attr_e( 'Women Wellness Vaidya', 'vanaveda' ); ?>" class="vv-about-vaidya-avatar" style="object-position: center center;" loading="lazy">
						<div>
							<p class="font-body font-semibold text-white" style="font-size: 1.125rem; line-height: 1.35;"><?php esc_html_e( 'Dr. Ananya Verma', 'vanaveda' ); ?></p>
							<p class="font-body text-label-sm text-white/80"><?php esc_html_e( 'Women’s & Gut Health', 'vanaveda' ); ?></p>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- 8. Company Credentials & Registered Office -->
	<section class="py-10 lg:py-12 bg-surface-container-low">
		<div class="vv-min-container">
			<div class="rounded-2xl bg-white border border-outline-variant p-6 lg:p-8 vv-about-creds-grid">
				<div>
					<span class="font-body text-label-sm uppercase tracking-wider text-primary font-semibold"><?php esc_html_e( 'Legal Entity', 'vanaveda' ); ?></span>
					<p class="font-body text-title-sm font-semibold text-on-surface mt-1"><?php esc_html_e( 'Namo Ayurveda Private Limited', 'vanaveda' ); ?></p>
					<p class="font-body text-body-sm text-on-surface-variant mt-1"><?php esc_html_e( 'CIN: U24232RJ2013PTC044005 · Est. 5 Oct 2013', 'vanaveda' ); ?></p>
				</div>
				<div>
					<span class="font-body text-label-sm uppercase tracking-wider text-primary font-semibold"><?php esc_html_e( 'Registered Office', 'vanaveda' ); ?></span>
					<p class="font-body text-body-sm text-on-surface mt-1 leading-relaxed"><?php echo esc_html( $office_addr ); ?></p>
				</div>
				<div>
					<span class="font-body text-label-sm uppercase tracking-wider text-primary font-semibold"><?php esc_html_e( 'Customer Care', 'vanaveda' ); ?></span>
					<p class="font-body text-body-sm text-on-surface mt-1">
						<a href="mailto:<?php echo esc_attr( $support_email ); ?>" class="text-primary underline hover:no-underline"><?php echo esc_html( $support_email ); ?></a>
					</p>
					<p class="font-body text-body-sm text-on-surface-variant mt-1"><?php echo esc_html( $support_hours ); ?></p>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
