<?php
/**
 * Template Name: Contact Us (Minimalist)
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$support_email = trim( (string) vanaveda_setting( 'support_email', '' ) );
$support_phone = trim( (string) vanaveda_setting( 'support_phone', '' ) );
$office_addr   = trim( (string) vanaveda_setting( 'office_address', '' ) );
$support_hours = trim( (string) vanaveda_setting( 'support_hours', '' ) );
$faq_url       = vanaveda_get_page_url( 'page-templates/template-faq.php', 'faq' );
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="py-8 lg:py-10 border-b border-outline-variant">
		<div class="vv-min-container">
			<span class="vv-min-eyebrow"><?php esc_html_e( 'Support Desk', 'vanaveda' ); ?></span>
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1"><?php esc_html_e( 'Contact Us', 'vanaveda' ); ?></h1>
			<p class="font-body text-body-md text-on-surface-variant mt-2 max-w-xl">
				<?php esc_html_e( 'Order help, product questions, or Vaidya consultation inquiries.', 'vanaveda' ); ?>
			</p>
		</div>
	</section>

	<section class="vv-min-section">
		<div class="vv-min-container">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
				<!-- Contact Form (7 Cols) -->
				<div class="lg:col-span-7 flex flex-col gap-5">
					<h2 data-design-text-token="headline-sm" class="font-headline text-headline-sm text-on-surface"><?php esc_html_e( 'Send a Message', 'vanaveda' ); ?></h2>

					<div id="contact-success" hidden role="status" class="rounded bg-surface-container border border-primary p-4 flex items-start gap-3">
						<?php echo vanaveda_icon( 'check_circle', 'text-[20px] text-primary shrink-0 mt-0.5', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<p id="contact-success-text" class="font-body text-body-md text-on-surface"><?php esc_html_e( 'Thank you. Our support desk has received your message.', 'vanaveda' ); ?></p>
					</div>

					<form id="vv-contact-form" class="flex flex-col gap-4" novalidate>
						<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
							<div class="flex flex-col gap-1.5">
								<label for="contact-name" class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Full Name', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
								<input id="contact-name" name="name" type="text" inputmode="text" autocomplete="name" pattern="[A-Za-z\s.]+" required placeholder="<?php esc_attr_e( 'Your name', 'vanaveda' ); ?>" class="vv-min-input w-full h-11">
							</div>
							<div class="flex flex-col gap-1.5">
								<label for="contact-phone" class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Mobile Number', 'vanaveda' ); ?></label>
								<input id="contact-phone" name="phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel" pattern="[0-9]{10}" placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="vv-min-input w-full h-11 tabular-nums">
							</div>
						</div>

						<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
							<div class="flex flex-col gap-1.5">
								<label for="contact-email" class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Email Address', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
								<input id="contact-email" name="email" type="email" inputmode="email" autocomplete="email" required placeholder="you@domain.in" class="vv-min-input w-full h-11">
							</div>
							<div class="flex flex-col gap-1.5">
								<label for="contact-topic" class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Topic', 'vanaveda' ); ?></label>
								<select id="contact-topic" name="topic" class="vv-min-input w-full h-11" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; padding-right: 2.25rem;">
									<option value="Order Support"><?php esc_html_e( 'Order & Delivery Support', 'vanaveda' ); ?></option>
									<option value="Product Question"><?php esc_html_e( 'Product & Ingredient Question', 'vanaveda' ); ?></option>
									<option value="Return / Damaged Parcel"><?php esc_html_e( 'Return or Damaged Item', 'vanaveda' ); ?></option>
									<option value="Vaidya Consultation Inquiry"><?php esc_html_e( 'Vaidya Consultation Inquiry', 'vanaveda' ); ?></option>
									<option value="__custom__"><?php esc_html_e( 'Other / Custom Topic', 'vanaveda' ); ?></option>
								</select>
								<input id="contact-topic-custom" type="text" placeholder="<?php esc_attr_e( 'Type your topic...', 'vanaveda' ); ?>" class="vv-min-input w-full h-11 mt-1" hidden>
							</div>
						</div>

						<div class="flex flex-col gap-1.5">
							<div class="flex items-center justify-between gap-2">
								<label for="contact-message" class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Message', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
								<span id="contact-msg-count" class="font-body text-[11.5px] text-on-surface-variant tabular-nums">0/500</span>
							</div>
							<textarea id="contact-message" name="message" rows="4" maxlength="500" required placeholder="<?php esc_attr_e( 'Include your order number if applicable (up to 500 characters)...', 'vanaveda' ); ?>" class="vv-min-input w-full" style="resize: none; height: auto; min-height: 110px;"></textarea>
						</div>

						<p id="contact-error" hidden role="alert" class="font-body text-body-sm" style="color: #DC2626;"></p>

						<button type="submit" class="vv-min-btn vv-min-btn-primary w-fit">
							<span><?php esc_html_e( 'Send Message', 'vanaveda' ); ?></span>
							<?php echo vanaveda_icon( 'arrow_forward', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					</form>
				</div>

				<!-- Direct Channels (5 Cols) -->
				<div class="lg:col-span-5 flex flex-col gap-6 pt-1">
					<?php if ( $support_email ) : ?>
					<div class="border-t border-outline-variant pt-5 flex flex-col gap-2">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Email', 'vanaveda' ); ?></span>
						<a href="mailto:<?php echo esc_attr( $support_email ); ?>" class="font-title text-title-md text-primary hover:underline"><?php echo esc_html( $support_email ); ?></a>
					</div>
					<?php endif; ?>

					<?php
					$wa_num = trim( (string) vanaveda_setting( 'whatsapp_number', '' ) );
					if ( $support_phone || $support_hours || $wa_num ) :
					?>
					<div id="whatsapp-support" class="border-t border-outline-variant pt-5 flex flex-col gap-1.5">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Support Desk', 'vanaveda' ); ?></span>
						<?php if ( $support_phone ) : ?>
							<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $support_phone ) ); ?>" class="font-title text-title-md text-on-surface hover:text-primary tabular-nums"><?php echo esc_html( $support_phone ); ?></a>
						<?php endif; ?>
						<?php if ( $support_hours ) : ?>
							<span class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( $support_hours ); ?></span>
						<?php endif; ?>
						<div class="flex flex-wrap items-center gap-4 mt-2">
							<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" class="vv-min-link vv-wa-link w-fit" target="_blank" rel="noopener">
								<?php echo vanaveda_whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Chat on WhatsApp', 'vanaveda' ); ?></span>
							</a>
							<a href="#vv-contact-form" class="vv-min-link w-fit">
								<span><?php esc_html_e( 'Write a Message', 'vanaveda' ); ?></span>
							</a>
						</div>
					</div>
					<?php endif; ?>

					<?php if ( $office_addr ) : ?>
					<div class="border-t border-outline-variant pt-5 flex flex-col gap-1">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Registered Office', 'vanaveda' ); ?></span>
						<p class="font-body text-body-md font-semibold text-on-surface"><?php echo esc_html( vanaveda_get_brand_name() ); ?></p>
						<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( $office_addr ); ?></p>
					</div>
					<?php endif; ?>

					<div class="border-t border-outline-variant pt-5 flex flex-col gap-2">
						<span class="vv-min-eyebrow"><?php esc_html_e( 'Quick Answers', 'vanaveda' ); ?></span>
						<a href="<?php echo esc_url( $faq_url ); ?>" class="vv-min-link w-fit"><?php esc_html_e( 'Visit FAQ Center →', 'vanaveda' ); ?></a>
					</div>
				</div>
			</div>
		</div>
	</section>
</main>
<script>
(function(){
	var nameEl = document.getElementById('contact-name');
	if (nameEl) {
		nameEl.addEventListener('input', function() {
			var v = this.value.replace(/[^A-Za-z\s.]/g, '');
			if (v !== this.value) this.value = v;
		});
	}
	var phoneEl = document.getElementById('contact-phone');
	if (phoneEl) {
		phoneEl.addEventListener('input', function() {
			var d = this.value.replace(/\D/g, '').slice(0, 10);
			if (d !== this.value) this.value = d;
		});
	}
	var msgEl = document.getElementById('contact-message');
	var cntEl = document.getElementById('contact-msg-count');
	if (msgEl && cntEl) {
		var syncCnt = function() { cntEl.textContent = msgEl.value.length + '/500'; };
		msgEl.addEventListener('input', syncCnt);
		syncCnt();
	}
	var topicSel = document.getElementById('contact-topic');
	var topicCustom = document.getElementById('contact-topic-custom');
	if (topicSel && topicCustom) {
		var syncTopic = function() {
			var isCustom = topicSel.value === '__custom__';
			topicCustom.hidden = !isCustom;
			topicCustom.required = isCustom;
			if (!isCustom) topicCustom.value = '';
		};
		topicSel.addEventListener('change', syncTopic);
		syncTopic();
	}
})();
</script>
<?php get_footer();