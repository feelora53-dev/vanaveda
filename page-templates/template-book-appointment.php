<?php
/**
 * Template Name: Book Appointment (Minimalist)
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

$fee_label   = trim( (string) vanaveda_setting( 'consultation_fee', '' ) );
$dur_label   = trim( (string) vanaveda_setting( 'consultation_duration', '' ) );
$hours_label = trim( (string) vanaveda_setting( 'consultation_hours', '' ) );
if ( '' === $hours_label ) {
	$hours_label = __( 'Mon–Sat, 10am to 6pm', 'vanaveda' );
}
$specialists = function_exists( 'vanaveda_get_specialists' ) ? vanaveda_get_specialists() : array();
$concerns    = function_exists( 'vanaveda_get_consultation_specialties' ) ? vanaveda_get_consultation_specialties() : array();
$today_iso   = gmdate( 'Y-m-d' );
$time_slots  = array( '10:00 AM', '11:30 AM', '01:00 PM', '03:00 PM', '04:30 PM', '05:30 PM' );
?>
<main id="main-content" class="flex-1">
	<!-- Full-Width Edge-to-Edge Consultation Hero Slider -->
	<?php
	$consult_slides = array();
	$consult_meta   = implode( ' · ', array_filter( array( $fee_label, $dur_label, $hours_label ) ) );
	$consult_image_1 = trim( (string) vanaveda_setting( 'consult_image_1', '' ) );
	$consult_image_2 = trim( (string) vanaveda_setting( 'consult_image_2', '' ) );
	if ( '' === $consult_image_1 ) {
		$rel_c1          = '/assets/images/consult/consult-banner-1.webp';
		$consult_image_1 = add_query_arg( 'v', (string) @filemtime( get_template_directory() . $rel_c1 ), get_template_directory_uri() . $rel_c1 );
	}
	if ( '' === $consult_image_2 ) {
		$rel_c2          = '/assets/images/consult/consult-banner-2.webp';
		$consult_image_2 = add_query_arg( 'v', (string) @filemtime( get_template_directory() . $rel_c2 ), get_template_directory_uri() . $rel_c2 );
	}
	$consult_slides[] = array(
		'eyebrow'  => __( 'Ayurvedic Consultation', 'vanaveda' ),
		'title'    => __( 'Talk to an Ayurvedic Expert', 'vanaveda' ),
		'desc'     => $consult_meta !== '' ? $consult_meta : __( 'Personal guidance for your health concerns.', 'vanaveda' ),
		'cta_text' => __( 'Book Your Slot', 'vanaveda' ),
		'cta_url'  => '#vv-appointment-form-section',
		'sec_text' => __( 'WhatsApp Desk', 'vanaveda' ),
		'sec_url'  => vanaveda_whatsapp_url(),
		'image'    => $consult_image_1,
	);
	$consult_slides[] = array(
		'eyebrow'  => __( 'Personalised Care', 'vanaveda' ),
		'title'    => __( 'Ayurveda, Tailored to You', 'vanaveda' ),
		'desc'     => __( 'A personal diet, lifestyle and herbal plan from experienced Vaidyas.', 'vanaveda' ),
		'cta_text' => __( 'Book Your Slot', 'vanaveda' ),
		'cta_url'  => '#vv-appointment-form-section',
		'sec_text' => __( 'WhatsApp Desk', 'vanaveda' ),
		'sec_url'  => vanaveda_whatsapp_url(),
		'image'    => $consult_image_2,
	);
	?>
	<style>
		.vv-consult-banner { position: relative; width: 100%; overflow: hidden; background-color: #252D27; touch-action: pan-y; }
		.vv-consult-slide { position: relative; width: 100%; display: flex; flex-direction: column; }
		.vv-consult-img { width: 100%; aspect-ratio: 16 / 10; object-fit: cover; object-position: center top; display: block; }
		.vv-consult-overlay { display: none; }
		.vv-consult-content { position: relative; z-index: 10; display: flex; align-items: center; padding: 1.5rem 0 3.25rem; }
		.vv-consult-arrow { position: absolute; top: 50%; transform: translateY(-50%); z-index: 20; width: 40px; height: 40px; border-radius: 9999px; background: rgba(255, 255, 255, 0.9); color: #252D27; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.16); transition: background 0.2s ease; }
		.vv-consult-arrow:hover { background: #FFFFFF; }
		@media (max-width: 767px) {
			.vv-consult-arrow { display: none; }
			.vv-consult-slide:not([hidden]) { display: flex; }
		}
		@media (min-width: 768px) {
			.vv-consult-slide { display: block; min-height: 440px; }
			.vv-consult-img { position: absolute; inset: 0; width: 100%; height: 100%; aspect-ratio: auto; object-position: 72% center; }
			.vv-consult-overlay { display: block; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(20, 32, 22, 0.84) 0%, rgba(20, 32, 22, 0.54) 55%, rgba(20, 32, 22, 0.22) 100%); }
			.vv-consult-content { min-height: 440px; padding: 3.5rem 2.75rem 4.25rem; }
		}
		@media (min-width: 1024px) {
			.vv-consult-slide, .vv-consult-content { min-height: 480px; }
			.vv-consult-overlay { background: linear-gradient(90deg, rgba(25, 34, 28, 0.72) 0%, rgba(25, 34, 28, 0.34) 55%, rgba(25, 34, 28, 0.08) 100%); }
			.vv-consult-content { padding: 4rem 3.5rem 4.75rem; }
			.vv-consult-arrow { width: 44px; height: 44px; }
		}
	</style>

	<?php if ( ! empty( $consult_slides ) ) : ?>
	<section class="w-full">
		<div id="vv-consult-slider" class="vv-consult-banner">
			<div style="position: absolute; top: 0; left: 0; right: 0; z-index: 15;">
				<?php get_template_part( 'template-parts/components/breadcrumb', null, array( 'dark' => true ) ); ?>
			</div>
			<?php foreach ( $consult_slides as $sidx => $slide ) : ?>
				<div data-consult-slide="<?php echo esc_attr( $sidx ); ?>" <?php echo 0 === $sidx ? '' : 'hidden'; ?> class="vv-consult-slide">
					<img
						src="<?php echo esc_url( $slide['image'] ); ?>"
						alt="<?php echo esc_attr( $slide['title'] ); ?>"
						class="vv-consult-img"
					/>
					<div class="vv-consult-overlay" aria-hidden="true"></div>

					<div class="vv-min-container">
						<div class="vv-consult-content">
							<div class="flex flex-col gap-4" style="max-width: 520px;">
								<span class="font-body text-label-sm" style="color: #EDE4D5; letter-spacing: 0.14em; text-transform: uppercase;">
									<?php echo esc_html( $slide['eyebrow'] ); ?>
								</span>
								<?php if ( 0 === $sidx ) : ?>
									<h1 class="font-headline text-white" style="font-size: clamp(1.65rem, 5.2vw, 3rem); line-height: 1.15; font-weight: 700; margin: 0;">
										<?php echo esc_html( $slide['title'] ); ?>
									</h1>
								<?php else : ?>
									<h2 class="font-headline text-white" style="font-size: clamp(1.5rem, 4.5vw, 2.25rem); line-height: 1.2; font-weight: 600; margin: 0;">
										<?php echo esc_html( $slide['title'] ); ?>
									</h2>
								<?php endif; ?>
								<p class="font-body text-body-md" style="color: rgba(248, 245, 236, 0.92); font-size: clamp(0.92rem, 3.3vw, 1.05rem); margin: 0;">
									<?php echo esc_html( $slide['desc'] ); ?>
								</p>
								<div class="flex flex-wrap items-center gap-4 sm:gap-5" style="padding-top: 0.5rem;">
									<a href="#vv-appt-modal" data-appt-open class="vv-min-btn" style="background: #F8F5EC; color: #252D27; border: 1px solid #F8F5EC; font-weight: 500;">
										<span><?php echo esc_html( $slide['cta_text'] ); ?></span>
										<?php echo vanaveda_icon( 'arrow_forward', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</a>
									<a href="<?php echo esc_url( $slide['sec_url'] ); ?>" class="font-body text-body-md" style="color: #F8F5EC; border-bottom: 1px solid rgba(248, 245, 236, 0.55); padding-bottom: 2px; text-decoration: none;">
										<?php echo esc_html( $slide['sec_text'] ); ?>
									</a>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>

			<!-- Edge-Mounted Left & Right Arrows -->
			<button type="button" id="vv-consult-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'vanaveda' ); ?>" class="vv-consult-arrow" style="left: 16px;">
				<?php echo vanaveda_icon( 'chevron_left', 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<button type="button" id="vv-consult-next" aria-label="<?php esc_attr_e( 'Next slide', 'vanaveda' ); ?>" class="vv-consult-arrow" style="right: 16px;">
				<?php echo vanaveda_icon( 'chevron_right', 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<!-- Centered Bottom Dots -->
			<div class="flex items-center justify-center gap-2" style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 20;">
				<?php foreach ( $consult_slides as $sidx => $slide ) : ?>
					<button
						type="button"
						data-consult-dot="<?php echo esc_attr( $sidx ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Slide %d', 'vanaveda' ), $sidx + 1 ) ); ?>"
						style="height: 7px; border: none; border-radius: 9999px; cursor: pointer; transition: width 200ms ease, background-color 200ms ease; width: <?php echo 0 === $sidx ? '28px' : '8px'; ?>; background-color: <?php echo 0 === $sidx ? '#FFFFFF' : 'rgba(255, 255, 255, 0.45)'; ?>;"
					></button>
				<?php endforeach; ?>
			</div>
		</div>

		<script>
		(function(){
			var root = document.getElementById('vv-consult-slider');
			if (!root) return;
			var slides = root.querySelectorAll('[data-consult-slide]');
			var dots = root.querySelectorAll('[data-consult-dot]');
			var prev = document.getElementById('vv-consult-prev');
			var next = document.getElementById('vv-consult-next');
			var current = 0, timer = null;
			function go(i) {
				current = (i + slides.length) % slides.length;
				slides.forEach(function(s, idx){ idx === current ? s.removeAttribute('hidden') : s.setAttribute('hidden', ''); });
				dots.forEach(function(d, idx){
					d.style.width = idx === current ? '28px' : '8px';
					d.style.backgroundColor = idx === current ? '#FFFFFF' : 'rgba(255, 255, 255, 0.45)';
				});
			}
			function start(){ stop(); timer = setInterval(function(){ go(current + 1); }, 3000); }
			function stop(){ if (timer) { clearInterval(timer); timer = null; } }
			if (prev) prev.addEventListener('click', function(){ go(current - 1); start(); });
			if (next) next.addEventListener('click', function(){ go(current + 1); start(); });
			dots.forEach(function(d, idx){ d.addEventListener('click', function(){ go(idx); start(); }); });
			root.addEventListener('mouseenter', stop);
			root.addEventListener('mouseleave', start);
			var sx = 0, sy = 0;
			root.addEventListener('touchstart', function(e){
				if (!e.touches || !e.touches.length) return;
				sx = e.touches[0].clientX; sy = e.touches[0].clientY;
			}, { passive: true });
			root.addEventListener('touchend', function(e){
				if (!e.changedTouches || !e.changedTouches.length) return;
				var dx = e.changedTouches[0].clientX - sx;
				var dy = e.changedTouches[0].clientY - sy;
				if (Math.abs(dx) >= 35 && Math.abs(dx) > Math.abs(dy)) {
					go(dx < 0 ? current + 1 : current - 1);
					start();
				}
			}, { passive: true });
			start();
		})();
		</script>
	</section>
	<?php endif; ?>

	<!-- Dynamic Vaidya / Specialist Profiles Grid -->
	<?php if ( ! empty( $specialists ) || current_user_can( 'edit_posts' ) ) : ?>
		<section class="py-10 lg:py-14 border-b border-outline-variant bg-surface-container">
			<div class="vv-min-container">
				<div class="text-center mb-8 flex flex-col items-center gap-2">
					<span class="vv-min-eyebrow"><?php esc_html_e( 'Our Ayurvedic Experts', 'vanaveda' ); ?></span>
					<h2 class="font-headline text-headline-md lg:text-headline-lg text-on-surface">
						<?php esc_html_e( 'Consult with Experienced Ayurvedic Vaidyas', 'vanaveda' ); ?>
					</h2>
				</div>

				<div class="max-w-[960px] mx-auto bg-surface rounded-2xl shadow-sm border border-outline-variant p-6 sm:p-10">
					<p class="font-body text-body-md text-on-surface-variant text-center mb-8 max-w-xl mx-auto">
						<?php esc_html_e( 'Choose a specialist below for personalised Ayurvedic guidance tailored to your concern.', 'vanaveda' ); ?>
					</p>

					<?php if ( ! empty( $specialists ) ) : ?>
						<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
							<?php
							foreach ( $specialists as $sp ) :
								$sp_fee      = '' !== $sp['fee'] ? $sp['fee'] : $fee_label;
								$sp_dur      = '' !== $sp['duration'] ? $sp['duration'] : $dur_label;
								$sp_concerns = array_filter( array_map( 'trim', explode( ',', $sp['specialty'] ) ) );
								$primary_c   = ! empty( $sp_concerns ) ? $sp_concerns[0] : '';
								$raw_mode    = strtolower( trim( (string) ( $sp['modes'] ?: $sp['duration'] ) ) );
								$sp_modes    = array();
								if ( false !== strpos( $raw_mode, 'video' ) ) {
									$sp_modes[] = 'Video Call';
								}
								if ( false !== strpos( $raw_mode, 'phone' ) || preg_match( '/\bcall\b/', $raw_mode ) ) {
									$sp_modes[] = 'Phone Call';
								}
								if ( false !== strpos( $raw_mode, 'whatsapp' ) ) {
									$sp_modes[] = 'WhatsApp Chat';
								}
								if ( false !== strpos( $raw_mode, 'clinic' ) ) {
									$sp_modes[] = 'In-Clinic';
								}
								if ( empty( $sp_modes ) ) {
									$sp_modes = array( 'Video Call', 'Phone Call' );
								}
								$words       = preg_split( '/\s+/', trim( $sp['name'] ) );
								$initials    = '';
								foreach ( array_slice( $words, 0, 2 ) as $w ) {
									$initials .= strtoupper( mb_substr( $w, 0, 1 ) );
								}
								?>
								<article
									class="vv-specialist-card group rounded-xl bg-surface border border-outline-variant p-5 flex flex-col gap-3.5 hover:border-primary transition-colors"
									data-specialist-name="<?php echo esc_attr( $sp['name'] ); ?>"
									data-specialist-role="<?php echo esc_attr( $sp['role'] ); ?>"
									data-specialist-photo="<?php echo esc_url( $sp['photo'] ); ?>"
									data-specialist-initials="<?php echo esc_attr( $initials ?: 'V' ); ?>"
									data-specialist-concern="<?php echo esc_attr( $primary_c ); ?>"
									data-specialist-modes="<?php echo esc_attr( implode( ',', $sp_modes ) ); ?>"
								>
									<div class="flex items-start gap-3.5">
										<?php if ( '' !== $sp['photo'] ) : ?>
											<img
												src="<?php echo esc_url( $sp['photo'] ); ?>"
												alt="<?php echo esc_attr( $sp['name'] ); ?>"
												class="vv-spec-avatar rounded-full object-cover border border-outline-variant shrink-0 bg-surface-container"
												style="width: 68px; height: 68px; min-width: 68px; min-height: 68px; object-fit: cover; object-position: center center; border-radius: 9999px;"
											/>
										<?php else : ?>
											<div class="vv-spec-avatar rounded-full bg-primary-container text-primary font-headline font-semibold text-title-lg flex items-center justify-center shrink-0 border border-outline-variant" style="width: 68px; height: 68px; min-width: 68px; min-height: 68px; border-radius: 9999px;">
												<?php echo esc_html( $initials ?: 'V' ); ?>
											</div>
										<?php endif; ?>

										<div class="min-w-0 flex-1">
											<div class="flex items-start justify-between gap-2">
												<h4 class="font-title font-semibold text-title-md text-on-surface leading-snug">
													<?php echo esc_html( $sp['name'] ); ?>
												</h4>
												<?php if ( '' !== $sp_fee ) : ?>
													<span class="font-title font-semibold text-title-sm text-primary shrink-0">
														<?php echo esc_html( $sp_fee ); ?>
													</span>
												<?php endif; ?>
											</div>
											<?php if ( '' !== $sp['role'] ) : ?>
												<p class="font-body text-label-sm text-primary font-medium mt-0.5">
													<?php echo esc_html( $sp['role'] ); ?>
												</p>
											<?php endif; ?>
											<?php if ( '' !== $sp['exp'] || '' !== $sp['langs'] ) : ?>
												<div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-body text-[12px] text-on-surface-variant mt-1.5">
													<?php if ( '' !== $sp['exp'] ) : ?>
														<span class="inline-flex items-center gap-1">
															<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary shrink-0" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
															<span><?php echo esc_html( $sp['exp'] ); ?></span>
														</span>
													<?php endif; ?>
													<?php if ( '' !== $sp['langs'] ) : ?>
														<span class="inline-flex items-center gap-1">
															<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary shrink-0" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
															<span><?php echo esc_html( $sp['langs'] ); ?></span>
														</span>
													<?php endif; ?>
												</div>
											<?php endif; ?>
										</div>
									</div>

									<?php if ( ! empty( $sp_concerns ) ) : ?>
										<div class="flex flex-wrap items-center gap-1.5 text-[12px] font-body">
											<span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant mr-1"><?php esc_html_e( 'Specializes in:', 'vanaveda' ); ?></span>
											<?php foreach ( array_slice( $sp_concerns, 0, 3 ) as $c_tag ) : ?>
												<span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface font-medium border border-outline-variant">
													<?php echo esc_html( $c_tag ); ?>
												</span>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>

									<div class="flex flex-wrap items-center gap-1.5 text-[12px] font-body">
										<span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant mr-1"><?php esc_html_e( 'Session:', 'vanaveda' ); ?></span>
											<?php
											$sp_dur_only = trim( (string) preg_replace( '/\s*[·|]\s*.*$/u', '', (string) $sp_dur ) );
											if ( preg_match( '/^(video|phone|whatsapp|in-clinic|clinic|call)\b/i', $sp_dur_only ) ) {
												$sp_dur_only = '';
											}
											if ( '' !== $sp_dur_only ) :
												?>
												<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-container text-primary font-medium">
													<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
													<span><?php echo esc_html( $sp_dur_only ); ?></span>
												</span>
											<?php endif; ?>
											<?php
											$card_mode_icons = array(
												'Video Call'    => array( 'Video', '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary shrink-0" aria-hidden="true"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>' ),
												'Phone Call'    => array( 'Phone', '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary shrink-0" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>' ),
												'WhatsApp Chat' => array( 'WhatsApp', function_exists( 'vanaveda_whatsapp_icon' ) ? vanaveda_whatsapp_icon( 'vv-wa-ico-12' ) : '' ),
												'In-Clinic'     => array( 'In-Clinic', '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary shrink-0" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>' ),
											);
											?>
											<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-medium border border-outline-variant">
												<?php foreach ( $sp_modes as $midx => $mname ) : ?>
													<?php if ( $midx > 0 ) : ?>
														<span class="text-outline" aria-hidden="true">/</span>
													<?php endif; ?>
													<?php if ( isset( $card_mode_icons[ $mname ] ) ) : ?>
														<span class="inline-flex items-center gap-1">
															<?php echo $card_mode_icons[ $mname ][1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
															<span><?php echo esc_html( $card_mode_icons[ $mname ][0] ); ?></span>
														</span>
													<?php else : ?>
														<span><?php echo esc_html( $mname ); ?></span>
													<?php endif; ?>
												<?php endforeach; ?>
											</span>
										</div>

									<?php if ( '' !== $sp['bio'] ) : ?>
										<p class="font-body text-label-sm text-on-surface-variant leading-relaxed line-clamp-3">
											<?php echo esc_html( wp_trim_words( $sp['bio'], 26 ) ); ?>
										</p>
									<?php endif; ?>

									<button
										type="button"
										data-appt-open
										class="w-full mt-auto py-2.5 px-4 rounded-lg border border-primary bg-surface inline-flex items-center justify-center gap-2 font-label text-label-md text-primary hover:bg-primary hover:text-white transition-colors"
									>
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
										<span><?php esc_html_e( 'Book Consultation', 'vanaveda' ); ?></span>
									</button>
								</article>
							<?php endforeach; ?>
						</div>
					<?php elseif ( current_user_can( 'edit_posts' ) ) : ?>
						<div class="border border-dashed border-outline rounded-xl p-6 text-center bg-surface-container/40">
							<p class="font-body text-body-md text-on-surface-variant mb-3">
								<?php esc_html_e( 'No Vaidya / Specialist profiles added yet. Add specialist profiles from WordPress Admin to display them here.', 'vanaveda' ); ?>
							</p>
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=vv_specialist' ) ); ?>" class="vv-min-btn vv-min-btn-outline">
								<?php esc_html_e( 'Add Specialist Profile', 'vanaveda' ); ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- Consultation Booking Modal (opened by Book Consultation / Book Your Slot) -->
	<div id="vv-appt-modal" hidden role="dialog" aria-modal="true" aria-labelledby="vv-appt-modal-title" style="position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 20px;">
		<div data-appt-close style="position: absolute; inset: 0; background: rgba(14, 26, 13, 0.72); backdrop-filter: blur(4px);"></div>
		<div class="vv-appt-dialog relative z-10 overflow-y-auto rounded-2xl bg-white border border-outline-variant p-4 sm:p-5 shadow-2xl" style="width: 100%; max-width: 600px; max-height: calc(100vh - 28px); overscroll-behavior: contain;">
			<button type="button" data-appt-close aria-label="<?php esc_attr_e( 'Close booking modal', 'vanaveda' ); ?>" style="position: absolute; top: 12px; right: 12px; width: 34px; height: 34px; border-radius: 9999px; border: 1px solid #DCE3D7; background: #FFFFFF; color: #1E3A1F; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
				<?php echo vanaveda_icon( 'close', 'text-[19px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<span class="vv-min-eyebrow"><?php esc_html_e( 'Book Slot', 'vanaveda' ); ?></span>
			<h2 id="vv-appt-modal-title" class="font-headline text-headline-sm text-on-surface mt-0.5 mb-2.5 pr-10"><?php esc_html_e( 'Pick Date & Time', 'vanaveda' ); ?></h2>

			<form id="vv-book-appointment-form" class="space-y-2.5" novalidate>
				<input type="hidden" id="vv-appt-specialist" name="specialist" value="">
				<div id="vv-appt-specialist-card" class="flex items-center gap-3 p-3 rounded-xl bg-[#FAF8F3] border border-[#DCE3D7]">
					<div id="vv-appt-spec-avatar" class="w-12 h-12 rounded-full overflow-hidden bg-[#EEF4EA] text-[#1E3A1F] font-semibold text-base flex items-center justify-center shrink-0 border border-[#DCE3D7]">
						<img id="vv-appt-spec-img" src="" alt="" class="w-full h-full object-cover object-top" hidden>
						<span id="vv-appt-spec-init">V</span>
					</div>
					<div class="min-w-0 flex-1">
						<span class="block text-[11px] font-bold uppercase tracking-[0.06em] text-[#BA862E]"><?php esc_html_e( 'Consulting Specialist', 'vanaveda' ); ?></span>
						<p id="vv-appt-spec-name" class="font-semibold text-[15px] text-[#1E3A1F] leading-tight truncate"><?php esc_html_e( 'Any Available Vaidya', 'vanaveda' ); ?></p>
						<p id="vv-appt-spec-role" class="text-[12px] text-[#5A6B57] leading-tight mt-0.5 truncate"></p>
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
					<div>
						<label for="vv-appt-specialty" class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Concern', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
						<select id="vv-appt-specialty" name="specialty" required class="vv-min-input w-full h-10">
							<?php
							$has_gen = in_array( 'general-wellness', wp_list_pluck( $concerns, 'slug' ), true ) || in_array( 'general-ayurvedic-wellness', wp_list_pluck( $concerns, 'slug' ), true );
							foreach ( $concerns as $cn ) :
							?>
								<option value="<?php echo esc_attr( $cn['title'] ); ?>"><?php echo esc_html( $cn['title'] ); ?></option>
							<?php endforeach; ?>
							<?php if ( ! $has_gen ) : ?>
								<option value="General Ayurvedic Wellness"><?php esc_html_e( 'General Wellness', 'vanaveda' ); ?></option>
							<?php endif; ?>
							<option value="__custom__"><?php esc_html_e( 'Other / Custom Concern', 'vanaveda' ); ?></option>
						</select>
						<input id="vv-appt-specialty-custom" type="text" placeholder="<?php esc_attr_e( 'Type your health concern...', 'vanaveda' ); ?>" class="vv-min-input w-full h-10 mt-2" hidden />
					</div>

					<div>
						<label class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Mode', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
						<div class="grid grid-cols-2 gap-1.5">
							<?php
							$modes = array(
								'Video Call'    => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#2D5A27]" aria-hidden="true"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>',
								'Phone Call'    => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#2D5A27]" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
								'WhatsApp Chat' => function_exists( 'vanaveda_whatsapp_icon' ) ? vanaveda_whatsapp_icon( 'vv-wa-ico-14' ) : '',
								'In-Clinic'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#2D5A27]" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h.01"/><path d="M9 13h.01"/><path d="M9 17h.01"/></svg>',
							);
							$idx   = 0;
							foreach ( $modes as $mode => $mode_svg ) :
								?>
								<label class="flex items-center gap-1.5 px-2 py-1.5 rounded border border-outline-variant bg-surface cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-surface-container">
									<input type="radio" name="consult_mode" value="<?php echo esc_attr( $mode ); ?>" <?php checked( 0 === $idx ); ?> class="sr-only" />
									<?php echo $mode_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span class="font-body text-[12px] text-on-surface truncate"><?php echo esc_html( $mode ); ?></span>
								</label>
								<?php
								$idx++;
							endforeach;
							?>
						</div>
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
					<div>
						<label for="vv-appt-date" class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Date', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
						<input id="vv-appt-date" name="preferred_date" type="date" min="<?php echo esc_attr( $today_iso ); ?>" value="<?php echo esc_attr( $today_iso ); ?>" required class="vv-min-input w-full h-10 cursor-pointer" />
					</div>

					<div>
						<span class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Time Slot', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></span>
						<div class="grid grid-cols-3 gap-1.5">
							<?php foreach ( $time_slots as $sidx => $slot ) : ?>
								<label class="flex items-center justify-center px-1.5 py-1.5 rounded border border-outline-variant bg-surface cursor-pointer text-center has-[:checked]:border-primary has-[:checked]:bg-primary has-[:checked]:text-on-primary transition-colors">
									<input type="radio" name="preferred_time" value="<?php echo esc_attr( $slot ); ?>" <?php checked( 0 === $sidx ); ?> class="sr-only" />
									<span class="font-body text-[11.5px]"><?php echo esc_html( $slot ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
					<div class="sm:col-span-2">
						<label for="vv-appt-name" class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Full Name', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
						<input id="vv-appt-name" name="patient_name" type="text" inputmode="text" autocomplete="name" pattern="[A-Za-z\s.]+" required placeholder="<?php esc_attr_e( 'Your name', 'vanaveda' ); ?>" class="vv-min-input w-full h-10" />
					</div>
					<div>
						<label for="vv-appt-age" class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Age', 'vanaveda' ); ?></label>
						<input id="vv-appt-age" name="patient_age" type="number" inputmode="numeric" min="1" max="110" placeholder="28" class="vv-min-input w-full h-10" />
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
					<div>
						<label for="vv-appt-phone" class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Phone / WhatsApp', 'vanaveda' ); ?> <span style="color: #DC2626; font-weight: 600;" aria-hidden="true">*</span></label>
						<input id="vv-appt-phone" name="patient_phone" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel" pattern="[0-9]{10}" required placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="vv-min-input w-full h-10 tabular-nums" />
					</div>
					<div>
						<label for="vv-appt-email" class="block font-body text-label-sm text-on-surface-variant mb-1"><?php esc_html_e( 'Email (Optional)', 'vanaveda' ); ?></label>
						<input id="vv-appt-email" name="patient_email" type="email" inputmode="email" autocomplete="email" placeholder="name@example.com" class="vv-min-input w-full h-10" />
					</div>
				</div>

				<div>
					<div class="flex items-center justify-between gap-2 mb-1">
						<label for="vv-appt-notes" class="block font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Notes (Optional)', 'vanaveda' ); ?></label>
						<span id="vv-appt-notes-count" class="font-body text-[11.5px] text-on-surface-variant tabular-nums">0/250</span>
					</div>
					<textarea id="vv-appt-notes" name="concern_notes" rows="4" maxlength="250" placeholder="<?php esc_attr_e( 'Briefly mention your concern (up to 250 characters)...', 'vanaveda' ); ?>" class="vv-min-input w-full" style="resize: none; height: auto; min-height: 96px;"></textarea>
				</div>

				<div id="vv-appointment-feedback" class="hidden rounded p-3 text-body-md"></div>

				<button type="submit" class="vv-min-btn vv-min-btn-primary w-full">
					<span><?php esc_html_e( 'Confirm Appointment', 'vanaveda' ); ?></span>
					<span class="material-symbols-outlined text-[17px]">arrow_forward</span>
				</button>
			</form>
		</div>
	</div>
	<script>
	(function(){
		var modal = document.getElementById('vv-appt-modal');
		if (!modal) return;
		if (modal.parentNode !== document.body) document.body.appendChild(modal);
		function openModal(trigger) {
			var card = trigger ? trigger.closest('[data-specialist-name]') : null;
			var spInput = document.getElementById('vv-appt-specialist');
			var spImg = document.getElementById('vv-appt-spec-img');
			var spInit = document.getElementById('vv-appt-spec-init');
			var spNameEl = document.getElementById('vv-appt-spec-name');
			var spRoleEl = document.getElementById('vv-appt-spec-role');
			var cSel = document.getElementById('vv-appt-specialty');
			var cCustom = document.getElementById('vv-appt-specialty-custom');
			function syncCustomConcern() {
				if (!cSel || !cCustom) return;
				var isCustom = cSel.value === '__custom__';
				cCustom.hidden = !isCustom;
				cCustom.required = isCustom;
				if (!isCustom) cCustom.value = '';
			}
			if (cSel && !cSel.dataset.customBound) {
				cSel.dataset.customBound = '1';
				cSel.addEventListener('change', syncCustomConcern);
			}

			var name = card ? (card.getAttribute('data-specialist-name') || '') : '';
			var role = card ? (card.getAttribute('data-specialist-role') || '') : '';
			var photo = card ? (card.getAttribute('data-specialist-photo') || '') : '';
			var init = card ? (card.getAttribute('data-specialist-initials') || 'V') : 'V';

			if (spInput) spInput.value = name;
			if (spNameEl) spNameEl.textContent = name || 'Any Available Vaidya';
			if (spRoleEl) {
				spRoleEl.textContent = role || 'Personalized 1-on-1 Ayurvedic consultation';
			}
			if (spImg && spInit) {
				if (photo) {
					spImg.src = photo;
					spImg.alt = name;
					spImg.hidden = false;
					spInit.hidden = true;
				} else {
					spImg.hidden = true;
					spInit.textContent = init;
					spInit.hidden = false;
				}
			}
			if (card && cSel) {
				var pc = card.getAttribute('data-specialist-concern');
				if (pc) {
					for (var i = 0; i < cSel.options.length; i++) {
						if (cSel.options[i].value === pc) { cSel.selectedIndex = i; break; }
					}
				}
				syncCustomConcern();
			}
			var modesRaw = card ? (card.getAttribute('data-specialist-modes') || '') : '';
			var allowedModes = modesRaw ? modesRaw.split(',').map(function(s) { return s.trim(); }) : [];
			var modeInputs = modal.querySelectorAll('input[name="consult_mode"]');
			var firstVisible = null;
			modeInputs.forEach(function(inp) {
				var lbl = inp.closest('label');
				var show = !allowedModes.length || allowedModes.indexOf(inp.value) !== -1;
				if (lbl) lbl.hidden = !show;
				inp.checked = false;
				if (show && !firstVisible) firstVisible = inp;
			});
			if (firstVisible) firstVisible.checked = true;
			modal.removeAttribute('hidden');
			document.body.style.overflow = 'hidden';
		}
		function closeModal() {
			modal.setAttribute('hidden', '');
			document.body.style.overflow = '';
		}
		document.querySelectorAll('[data-appt-open]').forEach(function(btn) {
			btn.addEventListener('click', function(e) {
				e.preventDefault();
				openModal(btn);
			});
		});
		modal.addEventListener('click', function(e) {
			if (e.target && e.target.closest('[data-appt-close]')) closeModal();
		});
		document.addEventListener('keydown', function(e) {
			if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
		});
		var dateInput = document.getElementById('vv-appt-date');
		if (dateInput && typeof dateInput.showPicker === 'function') {
			dateInput.addEventListener('click', function() {
				try { dateInput.showPicker(); } catch (err) {}
			});
		}
		var nameInput = document.getElementById('vv-appt-name');
		if (nameInput) {
			nameInput.addEventListener('input', function() {
				var cleaned = this.value.replace(/[^A-Za-z\s.]/g, '');
				if (cleaned !== this.value) this.value = cleaned;
			});
		}
		var phoneInput = document.getElementById('vv-appt-phone');
		if (phoneInput) {
			phoneInput.addEventListener('input', function() {
				var digitsOnly = this.value.replace(/\D/g, '').slice(0, 10);
				if (digitsOnly !== this.value) this.value = digitsOnly;
			});
		}
		var notesInput = document.getElementById('vv-appt-notes');
		var notesCount = document.getElementById('vv-appt-notes-count');
		if (notesInput && notesCount) {
			var updateNotesCount = function() {
				var len = notesInput.value.length;
				notesCount.textContent = len + '/250';
			};
			notesInput.addEventListener('input', updateNotesCount);
			updateNotesCount();
		}
	})();
	</script>
</main>
<?php get_footer(); ?>