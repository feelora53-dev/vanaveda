<?php
/**
 * Template Name: Frequently Asked Questions
 * FAQs are managed from Customizer → Homepage Sections → FAQs (one per line: Category|Question|Answer),
 * or from the page content when no custom FAQ rows exist.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$faq_rows = vanaveda_parse_lines( (string) vanaveda_setting( 'faqs', '' ) );
$faqs     = array();
$faq_cats = array();
if ( empty( $faq_rows ) && ! trim( (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) {
	$faq_rows = array(
		array( __( 'Products & Quality', 'vanaveda' ), __( 'Are all Ayurvedic formulations 100% pure and authentic?', 'vanaveda' ), __( 'Yes. Every formulation is crafted following classical Ayurvedic principles using traceably sourced herbs and clean botanical processing without steroids, parabens, or harsh additives.', 'vanaveda' ) ),
		array( __( 'Products & Quality', 'vanaveda' ), __( 'How long does it take to see results with Ayurvedic care?', 'vanaveda' ), __( 'Topical pain-relief oils often provide soothing comfort from the first few applications, while internal capsules and churnas typically show steady benefits over 3–6 weeks of consistent daily use.', 'vanaveda' ) ),
		array( __( 'Products & Quality', 'vanaveda' ), __( 'Can I take multiple Namo Ayurveda products together?', 'vanaveda' ), __( 'Yes, our combo kits are designed to work together safely. If you are taking prescription medication or have a specific condition, our Vaidyas can guide your exact timing for free.', 'vanaveda' ) ),
		array( __( 'Consultation', 'vanaveda' ), __( 'How do I book an Ayurvedic consultation?', 'vanaveda' ), __( 'Visit our Consult Expert / Book Appointment page, choose your preferred Vaidya, health concern, and time slot, and our Vaidya team will connect via Video Call, Phone, or WhatsApp.', 'vanaveda' ) ),
		array( __( 'Consultation', 'vanaveda' ), __( 'Is the Vaidya consultation really free?', 'vanaveda' ), __( 'Yes. A 15-minute consultation with our qualified Ayurvedic Vaidyas is completely free with no obligation to purchase.', 'vanaveda' ) ),
		array( __( 'Shipping & Orders', 'vanaveda' ), __( 'How long does order delivery take and is COD available?', 'vanaveda' ), __( 'Orders are dispatched within 24–48 business hours from our Hanumangarh facility and typically arrive in 3–7 business days across India. Cash on Delivery (COD) and online payments are both available.', 'vanaveda' ) ),
		array( __( 'Shipping & Orders', 'vanaveda' ), __( 'How can I track my order after placing it?', 'vanaveda' ), __( 'Once dispatched, you receive your courier tracking number via Email/SMS. You can also check live status anytime on our Track Order page using your Order ID and billing email.', 'vanaveda' ) ),
		array( __( 'Returns & Support', 'vanaveda' ), __( 'What is the return or replacement policy?', 'vanaveda' ), __( 'If you receive a damaged, leaked, or incorrect item, you can request a free replacement or refund within 7 days of delivery with an intact batch seal and order photos.', 'vanaveda' ) ),
		array( __( 'Returns & Support', 'vanaveda' ), __( 'How do I contact customer support quickly?', 'vanaveda' ), __( 'You can message us directly on WhatsApp or email namoayurvedapvtltd@gmail.com (Mon–Sat, 10:00 AM – 6:30 PM IST) for fast assistance.', 'vanaveda' ) ),
	);
}
foreach ( $faq_rows as $row ) {
	if ( count( $row ) < 3 ) {
		continue;
	}
	$cat_label = $row[0] ?: __( 'General', 'vanaveda' );
	$cat_slug  = sanitize_title( $cat_label );
	$faqs[]    = array(
		'cat'  => $cat_slug,
		'q'    => $row[1],
		'a'    => $row[2],
	);
	if ( ! isset( $faq_cats[ $cat_slug ] ) ) {
		$faq_cats[ $cat_slug ] = $cat_label;
	}
}
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="py-8 lg:py-10 border-b border-outline-variant">
		<div class="vv-min-container">
			<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
				<div>
					<span class="vv-min-eyebrow"><?php echo esc_html( vanaveda_get_brand_name() ); ?></span>
					<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1"><?php the_title(); ?></h1>
				</div>
				<?php if ( ! empty( $faqs ) ) : ?>
					<div class="w-full lg:max-w-xs relative flex items-center">
						<?php echo vanaveda_icon( 'search', 'text-[19px] text-on-surface-variant absolute left-3.5 pointer-events-none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<input id="vv-faq-search" type="search" placeholder="<?php esc_attr_e( 'Search questions...', 'vanaveda' ); ?>" class="vv-min-input w-full h-11" style="padding-left: 2.6rem;">
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="vv-min-section">
		<div class="vv-min-container">
			<?php if ( ! empty( $faqs ) ) : ?>
				<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
					<aside aria-label="<?php esc_attr_e( 'FAQ categories', 'vanaveda' ); ?>" class="lg:col-span-3 lg:sticky lg:top-28">
						<ul class="flex lg:flex-col gap-1 overflow-x-auto vv-scrollbar-none">
							<li>
								<button type="button" data-faq-cat="all" class="vv-faq-cat-btn w-full text-left whitespace-nowrap py-2 px-3 rounded font-body text-body-md transition-colors bg-primary text-on-primary">
									<?php esc_html_e( 'All Questions', 'vanaveda' ); ?>
								</button>
							</li>
							<?php foreach ( $faq_cats as $slug => $label ) : ?>
								<li>
									<button type="button" data-faq-cat="<?php echo esc_attr( $slug ); ?>" class="vv-faq-cat-btn w-full text-left whitespace-nowrap py-2 px-3 rounded font-body text-body-md transition-colors text-on-surface-variant hover:text-on-surface">
										<?php echo esc_html( $label ); ?>
									</button>
								</li>
							<?php endforeach; ?>
						</ul>
					</aside>

					<div class="lg:col-span-9 flex flex-col">
						<?php foreach ( $faqs as $idx => $faq ) : ?>
							<details name="vv-faq" data-faq-item data-cat="<?php echo esc_attr( $faq['cat'] ); ?>" class="group border-b border-outline-variant py-5" <?php echo 0 === $idx ? 'open' : ''; ?>>
								<summary class="cursor-pointer list-none flex items-center justify-between gap-4 font-title text-title-md text-on-surface">
									<span><?php echo esc_html( $faq['q'] ); ?></span>
									<?php echo vanaveda_icon( 'expand_more', 'text-[22px] text-primary transition-transform group-open:rotate-180 shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</summary>
								<p class="font-body text-body-md text-on-surface-variant mt-3 leading-relaxed">
									<?php echo esc_html( $faq['a'] ); ?>
								</p>
							</details>
						<?php endforeach; ?>

						<div id="faq-empty" hidden class="py-10 text-center">
							<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'No matching questions found', 'vanaveda' ); ?></h2>
							<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Try another keyword or contact our support desk.', 'vanaveda' ); ?></p>
						</div>
					</div>
				</div>
			<?php else : ?>
				<div class="max-w-3xl font-body text-body-md text-on-surface-variant">
					<?php
					while ( have_posts() ) :
						the_post();
						if ( trim( get_the_content() ) ) {
							the_content();
						} else {
							echo '<p>' . esc_html__( 'FAQ entries can be managed from Customizer → Homepage Sections → FAQs (format: Category|Question|Answer, one per line).', 'vanaveda' ) . '</p>';
						}
					endwhile;
					?>
				</div>
			<?php endif; ?>

			<div class="mt-8 pt-6 border-t border-outline-variant flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
				<div>
					<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Still need help?', 'vanaveda' ); ?></h2>
					<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'Message our team directly on WhatsApp or email.', 'vanaveda' ); ?></p>
				</div>
				<div class="flex flex-wrap items-center gap-3">
					<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" target="_blank" rel="noopener" class="vv-min-btn vv-min-btn-primary">
						<?php echo vanaveda_whatsapp_icon( 'vv-wa-ico' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Chat on WhatsApp', 'vanaveda' ); ?></span>
					</a>
					<a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' ) ); ?>" class="vv-min-btn vv-min-btn-outline">
						<?php esc_html_e( 'Contact Support', 'vanaveda' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>
	<script>
	(function () {
		var items = document.querySelectorAll('[data-faq-item]');
		items.forEach(function (el) {
			el.addEventListener('toggle', function () {
				if (!el.open) return;
				items.forEach(function (other) {
					if (other !== el && other.open) {
						other.removeAttribute('open');
					}
				});
			});
		});
	})();
	</script>
</main>
<?php get_footer(); ?>
