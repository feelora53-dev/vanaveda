<?php
/**
 * Minimalist Newsletter & WhatsApp Support Strip.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
?>
<section id="whatsapp-support" class="vv-min-section vv-min-divider vv-curve-top vv-curve-white">
	<div class="vv-min-container">
		<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
			<!-- Minimal Newsletter -->
			<div class="lg:col-span-7 flex flex-col gap-4">
				<div>
					<span class="vv-min-eyebrow"><?php esc_html_e( 'Stay Updated', 'vanaveda' ); ?></span>
					<h2 class="font-headline text-headline-sm text-on-surface mt-1"><?php esc_html_e( 'Seasonal Ayurveda Notes & New Launches', 'vanaveda' ); ?></h2>
					<p class="font-body text-body-md text-on-surface-variant mt-1">
						<?php esc_html_e( 'Routine guides, restock alerts, and new formulations. No spam.', 'vanaveda' ); ?>
					</p>
				</div>

				<form class="vv-newsletter-form flex flex-col sm:flex-row items-stretch sm:items-center gap-3 max-w-xl" novalidate>
					<label class="flex-1">
						<span class="sr-only"><?php esc_html_e( 'Email address for newsletter', 'vanaveda' ); ?></span>
						<input type="email" name="email" required placeholder="<?php esc_attr_e( 'Enter your email address', 'vanaveda' ); ?>" class="vv-min-input w-full min-h-[44px]">
					</label>
					<button type="submit" class="vv-min-btn vv-min-btn-primary min-h-[44px] shrink-0">
						<?php esc_html_e( 'Subscribe', 'vanaveda' ); ?>
					</button>
				</form>
				<p class="vv-newsletter-msg hidden font-body text-label-sm text-primary" role="status"></p>
			</div>

			<!-- Quiet WhatsApp Desk -->
			<div class="lg:col-span-5 rounded-2xl bg-white border border-outline-variant p-6 flex flex-col gap-3">
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Support Desk', 'vanaveda' ); ?></span>
				<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'Need Help Choosing?', 'vanaveda' ); ?></h2>
				<p class="font-body text-body-md text-on-surface-variant">
					<?php esc_html_e( 'Message us on WhatsApp for order tracking, pack sizes, or ingredient questions.', 'vanaveda' ); ?>
				</p>
				<div class="flex flex-wrap items-center justify-between gap-3 pt-2">
					<span class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( vanaveda_setting( 'support_hours', '' ) ); ?></span>
					<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" class="vv-min-link vv-wa-link" target="_blank" rel="noopener">
						<?php echo vanaveda_whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Chat on WhatsApp', 'vanaveda' ); ?></span>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>