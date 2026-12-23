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
				var a2 = document.createElement('a');
				a2.href = secUrl;
				a2.className = 'vv-ai-action-btn';
				a2.textContent = secLabel;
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
				'Free Vaidya Consult', cfg.consultUrl, 'pain'
			];
		}
		if (/(gas|acid|constipat|kabj|pet|digest|bloating|stomach|churn)/.test(s)) {
			return [
				'Digestion, gas aur subah ki regularity ke liye raat ko sone se pehle Kabjkaatu Churn gungune paani ke saath lena best rehta hai:',
				'Shop Digestive Care →', cfg.digestUrl || cfg.shopUrl,
				'Free Vaidya Consult', cfg.consultUrl, 'digest'
			];
		}
		if (/(women|period|cycle|hormon|pcos|she-feel|lady|mahila)/.test(s)) {
			return [
				'Women’s wellness aur cycle balance ke liye She-Feel Capsule & Ointment/Oil routine natural herbal support deta hai:',
				'Shop Women’s Care →', cfg.womenUrl || cfg.shopUrl,
				'Free Vaidya Consult', cfg.consultUrl, 'women'
			];
		}
		if (/(combo|kit|immun|energy|vitality|weak|balina|awaji|offer|save)/.test(s)) {
			return [
				'Inside-out results aur 20–25% savings ke liye humare curated Ayurvedic Combo Kits sabse best hain:',
				'Explore Combo Kits →', cfg.comboUrl || cfg.shopUrl,
				'View All Products', cfg.shopUrl, 'combo'
			];
		}
		if (/(track|order|delivery|ship|cod|status)/.test(s)) {
			return [
				'Orders 24–48 ghante me dispatch hote hain aur 3–7 din me deliver ho jate hain (COD & Online payment available). Live status aap Track Order page par dekh sakte hain.',
				'Track Your Order →', cfg.trackUrl,
				'Shop Now', cfg.shopUrl, ''
			];
		}
		if (/(consult|vaidya|doctor|call|book|appointment)/.test(s)) {
			return [
				'Aap humare qualified B.A.M.S. Ayurvedic Vaidyas se bilkul FREE 15-minute Video, Phone, ya WhatsApp consultation book kar sakte hain.',
				'Book Free Vaidya Slot →', cfg.consultUrl,
				'', '', ''
			];
		}
		return [
			'Aapki concern samajhkar best Ayurvedic formulation aur dosage batane ke liye humare certified Vaidyas 1-on-1 free guidance dete hain. Aap products bhi explore kar sakte hain.',
			'Book Free Consultation →', cfg.consultUrl,
			'Explore Products', cfg.shopUrl, ''
		];
	}

	function handleQuery(text) {
		var clean = (text || '').trim();
		if (!clean) return;
		appendMsg(clean, 'user');
		setTimeout(function() {
			var res = replyFor(clean);
			appendMsg(res[0], 'bot', res[1], res[2], res[3], res[4], res[5]);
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
