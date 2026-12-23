<?php
/**
 * Floating Bottom-Right AI Ayurvedic Vaidya Consult Assistant.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$img_base    = trailingslashit( VANAVEDA_URI ) . 'assets/images/';
$avatar_url  = $img_base . 'vaidya-female.jpg';
$consult_url = function_exists( 'vanaveda_book_appointment_url' ) ? vanaveda_book_appointment_url() : home_url( '/book-appointment/' );
$shop_url    = function_exists( 'vanaveda_shop_url' ) ? vanaveda_shop_url() : home_url( '/shop/' );
$track_url   = home_url( '/track-order/' );

$cat_url = static function ( $slug ) use ( $shop_url ) {
	if ( function_exists( 'vanaveda_cat_url' ) ) {
		return vanaveda_cat_url( $slug );
	}
	return $shop_url;
};

$get_prod_card = static function ( $slug, $fallback_title, $fallback_img, $fallback_url ) use ( $img_base ) {
	$card = array(
		'title' => $fallback_title,
		'price' => '',
		'img'   => $img_base . $fallback_img,
		'url'   => $fallback_url,
	);
	if ( function_exists( 'wc_get_product' ) ) {
		$pobj = get_page_by_path( $slug, OBJECT, 'product' );
		if ( $pobj ) {
			$prod = wc_get_product( $pobj->ID );
			if ( $prod ) {
				$card['title'] = $prod->get_name();
				$card['url']   = get_permalink( $prod->get_id() );
				$raw_p         = $prod->get_price();
				if ( '' !== $raw_p && null !== $raw_p && (float) $raw_p > 0 && function_exists( 'vanaveda_format_inr' ) ) {
					$card['price'] = vanaveda_format_inr( $raw_p );
				}
				if ( function_exists( 'vanaveda_product_image_url' ) ) {
					$u = vanaveda_product_image_url( $prod, 'woocommerce_thumbnail' );
					if ( $u ) {
						$card['img'] = $u;
					}
				}
			}
		}
	}
	return $card;
};

$ai_config = array(
	'consultUrl' => esc_url( $consult_url ),
	'shopUrl'    => esc_url( $shop_url ),
	'trackUrl'   => esc_url( $track_url ),
	'painUrl'    => esc_url( $cat_url( 'pain-relief' ) ),
	'digestUrl'  => esc_url( $cat_url( 'digestive-wellness' ) ),
	'womenUrl'   => esc_url( $cat_url( 'womens-wellness' ) ),
	'comboUrl'   => esc_url( $cat_url( 'combos' ) ),
	'products'   => array(
		'pain'   => array(
			$get_prod_card( 'zero-pain-oil', 'Zero Pain Oil', 'products/zero-pain-oil.webp', $cat_url( 'pain-relief' ) ),
			$get_prod_card( 'zero-pain-capsule', 'Zero Pain Capsule', 'products/zero-pain-capsule.webp', $cat_url( 'pain-relief' ) ),
		),
		'digest' => array(
			$get_prod_card( 'kabjkaatu-churn', 'Kabjkaatu Churn', 'products/kabjkaatu-churn.webp', $cat_url( 'digestive-wellness' ) ),
		),
		'women'  => array(
			$get_prod_card( 'she-feel-capsule', 'She-Feel Capsule', 'products/she-feel-capsule.webp', $cat_url( 'womens-wellness' ) ),
			$get_prod_card( 'she-feel-combo-ointment-oil', 'She-Feel Combo (Ointment & Oil)', 'products/she-feel-combo.webp', $cat_url( 'womens-wellness' ) ),
		),
		'combo'  => array(
			$get_prod_card( 'balina-capsule', 'Balina Capsule', 'products/balina-capsule.webp', $shop_url ),
			$get_prod_card( 'complete-pain-care-combo', 'Pain Care Combo Kit', 'combos/combo-zero-pain-complete-care.webp', $cat_url( 'combos' ) ),
		),
	),
);
?>
<div id="vv-ai-widget" class="vv-ai-widget" data-ai-config="<?php echo esc_attr( wp_json_encode( $ai_config ) ); ?>">
	<!-- Floating Circular Vaidya Avatar Launcher -->
	<button
		type="button"
		id="vv-ai-fab"
		class="vv-ai-fab"
		aria-label="<?php esc_attr_e( 'Open AI Ayurvedic Vaidya Consult', 'vanaveda' ); ?>"
		aria-expanded="false"
		aria-controls="vv-ai-panel"
	>
		<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php esc_attr_e( 'AI Ayurvedic Vaidya', 'vanaveda' ); ?>" class="vv-ai-fab-img" width="60" height="60" loading="lazy">
		<span class="vv-ai-online-dot" aria-hidden="true"></span>
	</button>

	<!-- Compact AI Vaidya Chat Drawer -->
	<section id="vv-ai-panel" class="vv-ai-panel" hidden role="dialog" aria-label="<?php esc_attr_e( 'AI Ayurvedic Vaidya Assistant', 'vanaveda' ); ?>">
		<header class="vv-ai-head">
			<div class="vv-ai-head-info">
				<div class="vv-ai-head-avatar">
					<img src="<?php echo esc_url( $avatar_url ); ?>" alt="" width="38" height="38">
					<span class="vv-ai-online-dot-sm" aria-hidden="true"></span>
				</div>
				<div>
					<h2 class="vv-ai-title"><?php esc_html_e( 'Namo AI Vaidya', 'vanaveda' ); ?></h2>
					<p class="vv-ai-status"><?php esc_html_e( 'Online · Instant Ayurvedic Guidance', 'vanaveda' ); ?></p>
				</div>
			</div>
			<button type="button" id="vv-ai-close" class="vv-ai-close" aria-label="<?php esc_attr_e( 'Close AI Vaidya chat', 'vanaveda' ); ?>">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
			</button>
		</header>

		<div id="vv-ai-messages" class="vv-ai-messages" aria-live="polite">
			<div class="vv-ai-msg is-bot">
				<p><?php esc_html_e( 'Namaste! Main aapka Namo Ayurveda AI Vaidya Assistant hoon. Apni health concern select karein ya neeche likhein:', 'vanaveda' ); ?></p>
			</div>
			<div id="vv-ai-chips" class="vv-ai-chips">
				<button type="button" class="vv-ai-chip" data-ai-prompt="Joint &amp; Knee Pain">
					<img src="<?php echo esc_url( $img_base . 'categories/pain-relief.jpg' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Joint & Knee Pain', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Digestion, Gas &amp; Acidity">
					<img src="<?php echo esc_url( $img_base . 'categories/digestive-wellness.jpg' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Digestion & Gas', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Women's Wellness &amp; Balance">
					<img src="<?php echo esc_url( $img_base . 'categories/womens-wellness.jpg' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Women’s Wellness', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Daily Immunity &amp; Combos">
					<img src="<?php echo esc_url( $img_base . 'categories/combos.jpg' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Immunity & Combos', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Book Free Vaidya Consultation">
					<img src="<?php echo esc_url( $img_base . 'vaidya-male.jpg' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Book Free Vaidya Call', 'vanaveda' ); ?></span>
				</button>
			</div>
		</div>

		<form id="vv-ai-form" class="vv-ai-form" autocomplete="off">
			<input
				id="vv-ai-input"
				type="text"
				maxlength="200"
				placeholder="<?php esc_attr_e( 'Ask about pain, digestion, dosage...', 'vanaveda' ); ?>"
				class="vv-ai-input"
			>
			<button type="submit" class="vv-ai-send" aria-label="<?php esc_attr_e( 'Send message', 'vanaveda' ); ?>">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
			</button>
		</form>
	</section>
</div>
<script>
(function(){
	var root = document.getElementById('vv-ai-widget');
	if (!root) return;
	var fab = document.getElementById('vv-ai-fab');
	var panel = document.getElementById('vv-ai-panel');
	var closeBtn = document.getElementById('vv-ai-close');
	var msgs = document.getElementById('vv-ai-messages');
	var form = document.getElementById('vv-ai-form');
	var input = document.getElementById('vv-ai-input');
	var cfg = {};
	try { cfg = JSON.parse(root.getAttribute('data-ai-config') || '{}'); } catch (e) {}

	function togglePanel(open) {
		var show = typeof open === 'boolean' ? open : panel.hasAttribute('hidden');
		if (show) {
			panel.removeAttribute('hidden');
			fab.setAttribute('aria-expanded', 'true');
			setTimeout(function() { if (input) input.focus(); }, 60);
		} else {
			panel.setAttribute('hidden', '');
			fab.setAttribute('aria-expanded', 'false');
		}
	}

	var bookState = null;

	function fmtDateISO(offsetDays) {
		var d = new Date(Date.now() + offsetDays * 86400000);
		var m = String(d.getMonth() + 1).padStart(2, '0');
		var day = String(d.getDate()).padStart(2, '0');
		return d.getFullYear() + '-' + m + '-' + day;
	}

	function appendBookPrompt(text, pills, onPick) {
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = text;
		wrap.appendChild(p);
		if (pills && pills.length) {
			var box = document.createElement('div');
			box.className = 'vv-ai-book-pills';
			pills.forEach(function(item) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'vv-ai-book-pill';
				btn.textContent = item.label || item;
				btn.addEventListener('click', function() {
					box.querySelectorAll('button').forEach(function(b) { b.disabled = true; });
					onPick(item);
				});
				box.appendChild(btn);
			});
			wrap.appendChild(box);
		}
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
	}

	function showBookFormStep(prefillName, prefillPhone) {
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = 'Last step! Apna Naam aur 10-digit WhatsApp / Mobile number bharein:';
		wrap.appendChild(p);

		var bf = document.createElement('form');
		bf.className = 'vv-ai-book-form';
		bf.noValidate = true;

		var nIn = document.createElement('input');
		nIn.type = 'text';
		nIn.inputMode = 'text';
		nIn.placeholder = 'Full Name (alphabets only) *';
		nIn.className = 'vv-ai-book-input';
		if (prefillName) nIn.value = prefillName;
		nIn.addEventListener('input', function() {
			var v = this.value.replace(/[^A-Za-z\s.]/g, '');
			if (v !== this.value) this.value = v;
		});

		var pIn = document.createElement('input');
		pIn.type = 'tel';
		pIn.inputMode = 'numeric';
		pIn.maxLength = 10;
		pIn.placeholder = '10-digit WhatsApp / Mobile *';
		pIn.className = 'vv-ai-book-input tabular-nums';
		if (prefillPhone) pIn.value = prefillPhone;
		pIn.addEventListener('input', function() {
			var d = this.value.replace(/\D/g, '').slice(0, 10);
			if (d !== this.value) this.value = d;
		});

		var errP = document.createElement('p');
		errP.className = 'vv-ai-book-err';
		errP.hidden = true;

		var sub = document.createElement('button');
		sub.type = 'submit';
		sub.className = 'vv-ai-book-submit';
		sub.textContent = 'Review Details →';

		bf.appendChild(nIn);
		bf.appendChild(pIn);
		bf.appendChild(errP);
		bf.appendChild(sub);

		bf.addEventListener('submit', function(ev) {
			ev.preventDefault();
			var nm = (nIn.value || '').trim();
			var ph = (pIn.value || '').replace(/\D/g, '');
			errP.hidden = true;
			if (!nm || !/^[A-Za-z\s.]{2,}$/.test(nm)) {
				errP.textContent = 'Please enter a valid name (alphabets only).';
				errP.hidden = false;
				return;
			}
			if (ph.length !== 10) {
				errP.textContent = 'Please enter a valid 10-digit mobile number.';
				errP.hidden = false;
				return;
			}
			bookState.name = nm;
			bookState.phone = ph;
			wrap.remove();
			showBookingPreview();
		});

		wrap.appendChild(bf);
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
		setTimeout(function() { nIn.focus(); }, 60);
	}

	function showBookingPreview() {
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = 'Kripya apni details check karein — kya ye sab sahi hai?';
		wrap.appendChild(p);

		var box = document.createElement('div');
		box.className = 'vv-ai-preview-list';
		var rows = [
			['Name', bookState.name],
			['Mobile', '+91 ' + bookState.phone],
			['Concern', bookState.concern],
			['Mode', bookState.mode],
			['Slot', bookState.slotLabel]
		];
		rows.forEach(function(r) {
			var row = document.createElement('div');
			row.className = 'vv-ai-preview-row';
			var k = document.createElement('span');
			k.textContent = r[0] + ':';
			var v = document.createElement('strong');
			v.textContent = r[1];
			row.appendChild(k);
			row.appendChild(v);
			box.appendChild(row);
		});
		wrap.appendChild(box);

		var errP = document.createElement('p');
		errP.className = 'vv-ai-book-err';
		errP.hidden = true;
		wrap.appendChild(errP);

		var btnRow = document.createElement('div');
		btnRow.className = 'vv-ai-btn-row';

		var confirmBtn = document.createElement('button');
		confirmBtn.type = 'button';
		confirmBtn.className = 'vv-ai-book-submit';
		confirmBtn.textContent = 'Confirm Booking ✓';

		var editBtn = document.createElement('button');
		editBtn.type = 'button';
		editBtn.className = 'vv-ai-book-edit';
		editBtn.textContent = 'Edit Number / Details';

		var restartBtn = document.createElement('button');
		restartBtn.type = 'button';
		restartBtn.className = 'vv-ai-book-restart';
		restartBtn.textContent = 'Change Concern / Slot';

		btnRow.appendChild(confirmBtn);
		btnRow.appendChild(editBtn);
		wrap.appendChild(btnRow);
		wrap.appendChild(restartBtn);

		editBtn.addEventListener('click', function() {
			wrap.remove();
			showBookFormStep(bookState.name, bookState.phone);
		});

		restartBtn.addEventListener('click', function() {
			wrap.remove();
			startBookingFlow();
		});

		confirmBtn.addEventListener('click', function() {
			confirmBtn.disabled = true;
			editBtn.disabled = true;
			confirmBtn.textContent = 'Confirming...';
			errP.hidden = true;
			var gCfg = window.vanavedaConfig || {};
			var fd = new FormData();
			fd.append('action', 'vanaveda_book_appointment');
			fd.append('nonce', gCfg.nonce || '');
			fd.append('patient_name', bookState.name);
			fd.append('patient_phone', bookState.phone);
			fd.append('specialty', bookState.concern || 'General Wellness');
			fd.append('consult_mode', bookState.mode || 'Video Call');
			fd.append('preferred_date', bookState.date || fmtDateISO(0));
			fd.append('preferred_time', bookState.time || '10:00 AM');
			fd.append('concern_notes', 'Booked via Namo AI Vaidya Chat');

			fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res && res.success) {
						wrap.remove();
						var ref = (res.data && res.data.referenceId) ? res.data.referenceId : 'CONFIRMED';
						appendMsg(
							'Booking Confirmed! Ref: ' + ref + ' — ' + bookState.name + ' (+91 ' + bookState.phone + ' · ' + bookState.concern + ' · ' + bookState.mode + ' · ' + bookState.slotLabel + '). Hamari Vaidya team aapse connect karegi!',
							'bot',
							'View Consult Page', cfg.consultUrl,
							'Book Another Slot', '__start_booking__', ''
						);
						bookState = null;
					} else {
						confirmBtn.disabled = false;
						editBtn.disabled = false;
						confirmBtn.textContent = 'Confirm Booking ✓';
						errP.textContent = (res && res.data && res.data.message) ? res.data.message : 'Booking failed. Please edit details and retry.';
						errP.hidden = false;
					}
				})
				.catch(function() {
					confirmBtn.disabled = false;
					editBtn.disabled = false;
					confirmBtn.textContent = 'Confirm Booking ✓';
					errP.textContent = 'Network error. Please try again.';
					errP.hidden = false;
				});
		});

		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
	}

	function startBookingFlow(presetConcern) {
		bookState = {
			step: presetConcern ? 'mode' : 'concern',
			concern: presetConcern || '',
			mode: '',
			date: '',
			time: '',
			slotLabel: ''
		};
		if (!presetConcern) {
			appendBookPrompt(
				'Zaroor! Main aapki Free Vaidya Consultation abhi book kar deta hoon. Kis health concern ke liye consult karna hai?',
				['Pain Relief', 'Digestive Wellness', 'Women’s Wellness', 'General Wellness'],
				function(pick) {
					var val = pick.label || pick;
					appendMsg(val, 'user');
					bookState.concern = val;
					askBookingMode();
				}
			);
		} else {
			askBookingMode();
		}
	}

	function askBookingMode() {
		bookState.step = 'mode';
		appendBookPrompt(
			'Great (' + bookState.concern + ')! Aap kis mode se Vaidya se baat karna chahenge?',
			['Video Call', 'Phone Call', 'WhatsApp Chat'],
			function(pick) {
				var val = pick.label || pick;
				appendMsg(val, 'user');
				bookState.mode = val;
				askBookingSlot();
			}
		);
	}

	function askBookingSlot() {
		bookState.step = 'slot';
		var today = fmtDateISO(0);
		var tomorrow = fmtDateISO(1);
		appendBookPrompt(
			'Kaunsa date & time slot aapke liye convenient rahega?',
			[
				{ label: 'Today · 10:00 AM', date: today, time: '10:00 AM' },
				{ label: 'Today · 01:00 PM', date: today, time: '01:00 PM' },
				{ label: 'Today · 04:30 PM', date: today, time: '04:30 PM' },
				{ label: 'Tomorrow · 10:00 AM', date: tomorrow, time: '10:00 AM' },
				{ label: 'Tomorrow · 03:00 PM', date: tomorrow, time: '03:00 PM' }
			],
			function(pick) {
				appendMsg(pick.label, 'user');
				bookState.date = pick.date;
				bookState.time = pick.time;
				bookState.slotLabel = pick.label;
				bookState.step = 'details';
				showBookFormStep();
			}
		);
	}

	function appendMsg(text, who, linkLabel, linkUrl, secLabel, secUrl, prodKey) {
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg ' + (who === 'user' ? 'is-user' : 'is-bot');
		var p = document.createElement('p');
		p.textContent = text;
		wrap.appendChild(p);
		var prods = (prodKey && cfg.products && cfg.products[prodKey]) ? cfg.products[prodKey] : [];
		if (prods.length) {
			var list = document.createElement('div');
			list.className = 'vv-ai-prod-list';
			prods.forEach(function(item) {
				var card = document.createElement('a');
				card.href = item.url || cfg.shopUrl || '#';
				card.className = 'vv-ai-prod-card';
				if (item.img) {
					var img = document.createElement('img');
					img.src = item.img;
					img.alt = item.title || '';
					img.className = 'vv-ai-prod-thumb';
					img.loading = 'lazy';
					card.appendChild(img);
				}
				var info = document.createElement('div');
				info.className = 'vv-ai-prod-info';
				var t = document.createElement('span');
				t.className = 'vv-ai-prod-title';
				t.textContent = item.title || '';
				info.appendChild(t);
				if (item.price) {
					var pr = document.createElement('span');
					pr.className = 'vv-ai-prod-price';
					pr.textContent = item.price;
					info.appendChild(pr);
				}
				card.appendChild(info);
				var go = document.createElement('span');
				go.className = 'vv-ai-prod-go';
				go.textContent = 'View →';
				card.appendChild(go);
				list.appendChild(card);
			});
			wrap.appendChild(list);
		}
		if (linkLabel && linkUrl) {
			var actions = document.createElement('div');
			actions.className = 'vv-ai-msg-actions';
			var a1 = document.createElement('a');
			a1.href = linkUrl;
			a1.className = 'vv-ai-action-btn is-primary';
			a1.textContent = linkLabel;
			actions.appendChild(a1);
			if (secLabel && secUrl) {
				var a2 = document.createElement('button');
				a2.type = 'button';
				a2.className = 'vv-ai-action-btn';
				a2.textContent = secLabel;
				if (secUrl === '__start_booking__') {
					a2.addEventListener('click', function() { startBookingFlow(); });
				} else {
					a2.addEventListener('click', function() { window.location.href = secUrl; });
				}
				actions.appendChild(a2);
			}
			wrap.appendChild(actions);
		}
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
	}

	function replyFor(q) {
		var s = (q || '').toLowerCase();
		if (/(pain|joint|knee|back|neck|dard|ghutn|kamar|stiff|oil)/.test(s)) {
			return [
				'Joint ya muscle pain ke liye halka gunguna Zero Pain Oil din me 2 baar gently massage karein aur gehre aaram ke liye Zero Pain Capsule routine follow karein:',
				'Shop Pain Care →', cfg.painUrl || cfg.shopUrl,
				'Book Free Vaidya', '__start_booking__', 'pain'
			];
		}
		if (/(gas|acid|constipat|kabj|pet|digest|bloating|stomach|churn)/.test(s)) {
			return [
				'Digestion, gas aur subah ki regularity ke liye raat ko sone se pehle Kabjkaatu Churn gungune paani ke saath lena best rehta hai:',
				'Shop Digestive Care →', cfg.digestUrl || cfg.shopUrl,
				'Book Free Vaidya', '__start_booking__', 'digest'
			];
		}
		if (/(women|period|cycle|hormon|pcos|she-feel|lady|mahila)/.test(s)) {
			return [
				'Women’s wellness aur cycle balance ke liye She-Feel Capsule & Ointment/Oil routine natural herbal support deta hai:',
				'Shop Women’s Care →', cfg.womenUrl || cfg.shopUrl,
				'Book Free Vaidya', '__start_booking__', 'women'
			];
		}
		if (/(combo|kit|immun|energy|vitality|weak|balina|awaji|offer|save)/.test(s)) {
			return [
				'Inside-out results aur 20–25% savings ke liye humare curated Ayurvedic Combo Kits sabse best hain:',
				'Explore Combo Kits →', cfg.comboUrl || cfg.shopUrl,
				'Book Free Vaidya', '__start_booking__', 'combo'
			];
		}
		if (/(track|order|delivery|ship|cod|status)/.test(s)) {
			return [
				'Orders 24–48 ghante me dispatch hote hain aur 3–7 din me deliver ho jate hain (COD & Online payment available). Live status aap Track Order page par dekh sakte hain.',
				'Track Your Order →', cfg.trackUrl,
				'Shop Now', cfg.shopUrl, ''
			];
		}
		return null;
	}

	function handleQuery(text) {
		var clean = (text || '').trim();
		if (!clean) return;
		appendMsg(clean, 'user');
		if (bookState && bookState.step === 'concern') {
			bookState.concern = clean;
			setTimeout(askBookingMode, 180);
			return;
		}
		if (/(consult|vaidya|doctor|call|book|appointment)/.test(clean.toLowerCase())) {
			setTimeout(function() { startBookingFlow(); }, 180);
			return;
		}
		setTimeout(function() {
			var res = replyFor(clean);
			if (res) {
				appendMsg(res[0], 'bot', res[1], res[2], res[3], res[4], res[5]);
			} else {
				appendMsg(
					'Aapki concern samajhkar best Ayurvedic formulation aur dosage batane ke liye main abhi aapki Free Vaidya Consultation book kar sakta hoon:',
					'bot',
					'Explore Products', cfg.shopUrl,
					'Book Free Vaidya →', '__start_booking__', ''
				);
			}
		}, 220);
	}

	fab.addEventListener('click', function() { togglePanel(); });
	closeBtn.addEventListener('click', function() { togglePanel(false); });
	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape' && !panel.hasAttribute('hidden')) togglePanel(false);
	});
	root.querySelectorAll('[data-ai-prompt]').forEach(function(chip) {
		chip.addEventListener('click', function() {
			handleQuery(chip.getAttribute('data-ai-prompt'));
		});
	});
	form.addEventListener('submit', function(e) {
		e.preventDefault();
		var val = input.value;
		input.value = '';
		handleQuery(val);
	});
})();
</script>
