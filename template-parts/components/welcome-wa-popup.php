<?php
/**
 * First-Visit Welcome Popup (10% OFF + Free Vaidya Guide on WhatsApp).
 *
 * Opens once per visitor after 6 seconds on first visit (stored in localStorage).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$welcome_coupon = trim( (string) vanaveda_setting( 'whatsapp_welcome_coupon', 'NAMO10' ) );
if ( '' === $welcome_coupon ) {
	$welcome_coupon = 'NAMO10';
}
$wa_logo = trailingslashit( VANAVEDA_URI ) . 'assets/images/vaidya-female.webp';
?>
<div id="vv-wa-welcome-modal" class="vv-wa-modal" hidden role="dialog" aria-modal="true" aria-labelledby="vv-wa-modal-title">
	<div class="vv-wa-modal-backdrop" data-wa-welcome-close></div>
	<div class="vv-wa-modal-box">
		<button type="button" class="vv-wa-modal-close" data-wa-welcome-close aria-label="<?php esc_attr_e( 'Close welcome offer', 'vanaveda' ); ?>">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
		</button>

		<div class="vv-wa-modal-top">
			<span class="vv-wa-modal-pill"><?php esc_html_e( 'Welcome to Namo Ayurveda', 'vanaveda' ); ?></span>
			<h2 id="vv-wa-modal-title" class="vv-wa-modal-title">
				<?php esc_html_e( 'Get 10% OFF + Free Vaidya Guide on WhatsApp', 'vanaveda' ); ?>
			</h2>
			<p class="vv-wa-modal-desc">
				<?php esc_html_e( 'Enter your 10-digit WhatsApp number to unlock your welcome discount code and Ayurvedic routine tips.', 'vanaveda' ); ?>
			</p>
		</div>

		<form id="vv-wa-welcome-form" class="vv-wa-modal-form" novalidate>
			<div class="vv-wa-input-group">
				<span class="vv-wa-prefix">+91</span>
				<input
					id="vv-wa-welcome-phone"
					name="phone"
					type="tel"
					inputmode="numeric"
					maxlength="10"
					autocomplete="tel"
					pattern="[0-9]{10}"
					required
					placeholder="<?php esc_attr_e( '10-digit WhatsApp number', 'vanaveda' ); ?>"
					class="vv-wa-phone-input tabular-nums"
				>
			</div>
			<p id="vv-wa-welcome-err" hidden role="alert" class="vv-wa-err"></p>
			<button type="submit" id="vv-wa-welcome-submit" class="vv-wa-submit-btn">
				<?php echo function_exists( 'vanaveda_whatsapp_icon' ) ? vanaveda_whatsapp_icon( 'vv-wa-ico' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'Unlock 10% OFF →', 'vanaveda' ); ?></span>
			</button>
			<button type="button" class="vv-wa-skip-btn" data-wa-welcome-close>
				<?php esc_html_e( 'No thanks, continue browsing', 'vanaveda' ); ?>
			</button>
		</form>

		<div id="vv-wa-welcome-done" hidden class="vv-wa-done">
			<p id="vv-wa-done-msg" class="vv-wa-done-msg"></p>
			<div class="vv-wa-coupon-box">
				<code id="vv-wa-coupon-code"><?php echo esc_html( $welcome_coupon ); ?></code>
				<button type="button" id="vv-wa-copy-btn" class="vv-wa-copy-btn"><?php esc_html_e( 'Copy Code', 'vanaveda' ); ?></button>
			</div>
		</div>
	</div>
</div>
<script>
(function(){
	var modal = document.getElementById('vv-wa-welcome-modal');
	if (!modal) return;
	var form = document.getElementById('vv-wa-welcome-form');
	var phoneEl = document.getElementById('vv-wa-welcome-phone');
	var errEl = document.getElementById('vv-wa-welcome-err');
	var doneBox = document.getElementById('vv-wa-welcome-done');
	var doneMsg = document.getElementById('vv-wa-done-msg');
	var couponEl = document.getElementById('vv-wa-coupon-code');
	var copyBtn = document.getElementById('vv-wa-copy-btn');
	var submitBtn = document.getElementById('vv-wa-welcome-submit');
	var STORAGE_KEY = 'vv_wa_welcome_seen_v1';

	function closeWelcome() {
		modal.setAttribute('hidden', '');
		document.body.style.overflow = '';
		try { localStorage.setItem(STORAGE_KEY, '1'); } catch (e) {}
	}

	var alreadySeen = false;
	try { alreadySeen = !!localStorage.getItem(STORAGE_KEY); } catch (e) {}
	if (!alreadySeen) {
		setTimeout(function() {
			// Only show if no other modal is open.
			if (!document.querySelector('.vv-video-modal:not([hidden]), #vv-appt-modal:not([hidden])')) {
				modal.removeAttribute('hidden');
				try { localStorage.setItem(STORAGE_KEY, '1'); } catch (e) {}
			}
		}, 6000);
	}

	modal.querySelectorAll('[data-wa-welcome-close]').forEach(function(btn) {
		btn.addEventListener('click', closeWelcome);
	});
	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeWelcome();
	});

	if (phoneEl) {
		phoneEl.addEventListener('input', function() {
			var d = this.value.replace(/\D/g, '').slice(0, 10);
			if (d !== this.value) this.value = d;
		});
	}

	if (form) {
		form.addEventListener('submit', function(e) {
			e.preventDefault();
			var digits = (phoneEl && phoneEl.value ? phoneEl.value : '').replace(/\D/g, '');
			if (errEl) { errEl.hidden = true; errEl.textContent = ''; }
			if (digits.length !== 10) {
				if (errEl) {
					errEl.textContent = 'Please enter a valid 10-digit WhatsApp number.';
					errEl.hidden = false;
				}
				return;
			}
			var cfg = window.vanavedaConfig || {};
			if (submitBtn) submitBtn.disabled = true;
			var fd = new FormData();
			fd.append('action', 'vanaveda_wa_welcome');
			fd.append('nonce', cfg.nonce || '');
			fd.append('phone', digits);
			fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (submitBtn) submitBtn.disabled = false;
					if (res && res.success) {
						form.hidden = true;
						if (doneMsg) doneMsg.textContent = res.data.message || 'Your 10% OFF welcome code is unlocked!';
						if (couponEl && res.data.couponCode) couponEl.textContent = res.data.couponCode;
						if (doneBox) doneBox.hidden = false;
					} else {
						if (errEl) {
							errEl.textContent = (res && res.data && res.data.message) ? res.data.message : 'Something went wrong. Please try again.';
							errEl.hidden = false;
						}
					}
				})
				.catch(function() {
					if (submitBtn) submitBtn.disabled = false;
					form.hidden = true;
					if (doneMsg) doneMsg.textContent = 'Your 10% OFF welcome code is unlocked!';
					if (doneBox) doneBox.hidden = false;
				});
		});
	}

	if (copyBtn && couponEl) {
		copyBtn.addEventListener('click', function() {
			if (navigator.clipboard) {
				navigator.clipboard.writeText(couponEl.textContent.trim());
				copyBtn.textContent = 'Copied!';
				setTimeout(function() { copyBtn.textContent = 'Copy Code'; }, 1600);
			}
		});
	}
})();
</script>
