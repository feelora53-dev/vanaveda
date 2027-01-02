<?php
/**
 * Floating Bottom-Right AI Ayurvedic Vaidya Consult Assistant.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$img_base    = trailingslashit( VANAVEDA_URI ) . 'assets/images/';
$avatar_url  = file_exists( VANAVEDA_DIR . '/assets/images/vaidya-female-sm.webp' ) ? $img_base . 'vaidya-female-sm.webp' : $img_base . 'vaidya-female.webp';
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
		'id'     => 0,
		'title'  => $fallback_title,
		'price'  => '',
		'canBuy' => false,
		'img'    => $img_base . $fallback_img,
		'url'    => $fallback_url,
	);
	if ( function_exists( 'wc_get_product' ) ) {
		$pobj = get_page_by_path( $slug, OBJECT, 'product' );
		if ( $pobj ) {
			$prod = wc_get_product( $pobj->ID );
			if ( $prod ) {
				$card['id']    = $prod->get_id();
				$card['title'] = $prod->get_name();
				$card['url']   = get_permalink( $prod->get_id() );
				$raw_p         = $prod->get_price();
				if ( '' !== $raw_p && null !== $raw_p && (float) $raw_p > 0 && function_exists( 'vanaveda_format_inr' ) ) {
					$card['price']  = vanaveda_format_inr( $raw_p );
					$card['canBuy'] = $prod->is_in_stock() && $prod->is_type( 'simple' );
				}
				if ( function_exists( 'vanaveda_product_hover_url' ) ) {
					$u = vanaveda_product_hover_url( $prod );
					if ( $u ) {
						$card['img'] = $u;
					}
				}
				if ( $card['img'] === $img_base . $fallback_img && function_exists( 'vanaveda_product_image_url' ) ) {
					$u = vanaveda_product_image_url( $prod, 'medium_large' );
					if ( $u ) {
						$card['img'] = $u;
					}
				}
			}
		}
	}
	return $card;
};

$cur_user  = wp_get_current_user();
$wa_num    = preg_replace( '/[^0-9]/', '', (string) ( function_exists( 'vanaveda_setting' ) ? vanaveda_setting( 'whatsapp_number', '' ) : '' ) );
$page_ctx  = array( 'type' => 'general' );
if ( function_exists( 'is_product' ) && is_product() ) {
	$ctx_prod_id  = get_the_ID();
	$ctx_prod_obj = function_exists( 'wc_get_product' ) ? wc_get_product( $ctx_prod_id ) : null;
	$ctx_prod_img = '';
	if ( $ctx_prod_obj && function_exists( 'vanaveda_product_image_url' ) ) {
		$ctx_prod_img = (string) vanaveda_product_image_url( $ctx_prod_obj, 'medium_large' );
	}
	if ( '' === $ctx_prod_img ) {
		$ctx_prod_img = (string) get_the_post_thumbnail_url( $ctx_prod_id, 'medium_large' );
	}
	$page_ctx = array(
		'type'         => 'product',
		'productId'    => $ctx_prod_id,
		'productTitle' => wp_strip_all_tags( get_the_title() ),
		'productImg'   => $ctx_prod_img,
	);
} elseif ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
	$page_ctx = array(
		'type'      => 'cart',
		'cartCount' => ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0,
	);
}
$ai_specialists = array();
if ( function_exists( 'vanaveda_get_specialists' ) ) {
	foreach ( vanaveda_get_specialists() as $sp ) {
		$ai_specialists[] = array(
			'name'      => $sp['name'],
			'role'      => $sp['role'],
			'specialty' => $sp['specialty'],
		);
	}
}
$ai_config = array(
	'consultUrl'  => esc_url( $consult_url ),
	'homeUrl'     => esc_url( home_url( '/' ) ),
	'shopUrl'     => esc_url( $shop_url ),
	'cartUrl'     => esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ) ),
	'trackUrl'    => esc_url( $track_url ),
	'accountUrl'  => esc_url( function_exists( 'vanaveda_account_url' ) ? vanaveda_account_url() : home_url( '/my-account/' ) ),
	'addToCartUrl'=> esc_url( home_url( '/?wc-ajax=add_to_cart' ) ),
	'waNumber'    => $wa_num,
	'pageContext' => $page_ctx,
	'specialists' => $ai_specialists,
	'savedProfile'=> function_exists( 'vanaveda_ai_get_user_profile' ) ? vanaveda_ai_get_user_profile() : array( 'isLoggedIn' => is_user_logged_in(), 'hasAddress' => false ),
	'checkoutUrl' => esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ) ),
	'isLoggedIn'  => is_user_logged_in(),
	'userName'    => is_user_logged_in() ? ( $cur_user->display_name ?: $cur_user->user_login ) : '',
	'painUrl'     => esc_url( $cat_url( 'pain-relief' ) ),
	'digestUrl'   => esc_url( $cat_url( 'digestive-wellness' ) ),
	'womenUrl'    => esc_url( $cat_url( 'womens-wellness' ) ),
	'comboUrl'    => esc_url( $cat_url( 'combos' ) ),
	'products'   => array(
		'pain'   => array(
			$get_prod_card( 'zero-pain-oil', 'Zero Pain Oil', 'hover/zero-pain-oil.webp', $cat_url( 'pain-relief' ) ),
			$get_prod_card( 'zero-pain-capsule', 'Zero Pain Capsule', 'hover/zero-pain-capsule.webp', $cat_url( 'pain-relief' ) ),
		),
		'digest' => array(
			$get_prod_card( 'kabjkaatu-churn', 'Kabjkaatu Churn', 'hover/kabjkaatu-churn.webp', $cat_url( 'digestive-wellness' ) ),
		),
		'women'  => array(
			$get_prod_card( 'she-feel-capsule', 'She-Feel Capsule', 'hover/she-feel-capsule.webp', $cat_url( 'womens-wellness' ) ),
			$get_prod_card( 'she-feel-combo-ointment-oil', 'She-Feel Combo (Ointment & Oil)', 'hover/she-feel-combo-ointment-oil.webp', $cat_url( 'womens-wellness' ) ),
		),
		'combo'  => array(
			$get_prod_card( 'balina-capsule', 'Balina Capsule', 'hover/balina-capsule.webp', $shop_url ),
			$get_prod_card( 'complete-pain-care-combo', 'Pain Care Combo Kit', 'hover/combo-zero-pain-complete-care.webp', $cat_url( 'combos' ) ),
		),
	),
);
?>
<div id="vv-ai-widget" class="vv-ai-widget" data-ai-config="<?php echo esc_attr( wp_json_encode( $ai_config ) ); ?>">
	<!-- Launcher Smart Hint Pill (Feature 5) -->
	<div id="vv-ai-hint" class="vv-ai-hint" hidden>
		<button type="button" id="vv-ai-hint-open" class="vv-ai-hint-btn">
			<?php
			if ( 'product' === $page_ctx['type'] ) {
				esc_html_e( 'Dosage & Offers?', 'vanaveda' );
			} elseif ( 'cart' === $page_ctx['type'] ) {
				esc_html_e( 'Order / COD Help?', 'vanaveda' );
			} else {
				esc_html_e( 'Ask AI Vaidya ✨', 'vanaveda' );
			}
			?>
		</button>
		<button type="button" id="vv-ai-hint-close" class="vv-ai-hint-close" aria-label="<?php esc_attr_e( 'Dismiss suggestion', 'vanaveda' ); ?>">×</button>
	</div>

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
			<div class="flex items-center gap-1.5">
				<?php if ( '' !== $wa_num ) : ?>
					<button type="button" id="vv-ai-wa-handoff" class="vv-ai-wa-head-btn" title="<?php esc_attr_e( 'Continue this chat on WhatsApp', 'vanaveda' ); ?>"><?php esc_html_e( 'WhatsApp', 'vanaveda' ); ?></button>
				<?php endif; ?>
				<button type="button" id="vv-ai-clear" class="vv-ai-clear-btn" title="<?php esc_attr_e( 'Clear chat history', 'vanaveda' ); ?>"><?php esc_html_e( 'Clear', 'vanaveda' ); ?></button>
				<button type="button" id="vv-ai-close" class="vv-ai-close" aria-label="<?php esc_attr_e( 'Close AI Vaidya chat', 'vanaveda' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
				</button>
			</div>
		</header>

		<div id="vv-ai-messages" class="vv-ai-messages" aria-live="polite">
			<div class="vv-ai-msg is-bot">
				<p>
					<?php
					if ( 'product' === $page_ctx['type'] && ! empty( $page_ctx['productTitle'] ) ) {
						echo esc_html( sprintf( __( 'Namaste! Aap %s dekh rahe hain — iske ingredients, dosage ya combo offer ke baare me poochhein:', 'vanaveda' ), $page_ctx['productTitle'] ) );
					} elseif ( 'cart' === $page_ctx['type'] ) {
						esc_html_e( 'Namaste! Cart ya order me koi madad chahiye? COD, delivery time ya best combo poochhein:', 'vanaveda' );
					} else {
						esc_html_e( 'Namaste! Main aapka Namo Ayurveda AI Vaidya Assistant hoon. Apni health concern select karein ya neeche likhein:', 'vanaveda' );
					}
					?>
				</p>
			</div>
			<div id="vv-ai-chips" class="vv-ai-chips">
				<?php if ( 'product' === $page_ctx['type'] && ! empty( $page_ctx['productTitle'] ) ) : ?>
					<button type="button" class="vv-ai-chip" data-ai-prompt="<?php echo esc_attr( 'Dosage, ingredients & benefits of ' . $page_ctx['productTitle'] ); ?>">
						<?php if ( ! empty( $page_ctx['productImg'] ) ) : ?>
							<img src="<?php echo esc_url( $page_ctx['productImg'] ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
						<?php endif; ?>
						<span><?php echo esc_html( sprintf( __( 'About %s', 'vanaveda' ), $page_ctx['productTitle'] ) ); ?></span>
					</button>
				<?php endif; ?>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Joint &amp; Knee Pain">
					<img src="<?php echo esc_url( function_exists( 'vanaveda_get_category_asset_image_url' ) ? vanaveda_get_category_asset_image_url( 'pain-relief' ) : $img_base . 'categories/pain-relief.webp' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Joint & Knee Pain', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Digestion, Gas &amp; Acidity">
					<img src="<?php echo esc_url( function_exists( 'vanaveda_get_category_asset_image_url' ) ? vanaveda_get_category_asset_image_url( 'digestive-wellness' ) : $img_base . 'categories/digestive-wellness.webp' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Digestion & Gas', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Women's Wellness &amp; Balance">
					<img src="<?php echo esc_url( function_exists( 'vanaveda_get_category_asset_image_url' ) ? vanaveda_get_category_asset_image_url( 'womens-wellness' ) : $img_base . 'categories/womens-wellness.webp' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Women’s Wellness', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Daily Immunity &amp; Combos">
					<img src="<?php echo esc_url( function_exists( 'vanaveda_get_category_asset_image_url' ) ? vanaveda_get_category_asset_image_url( 'combos' ) : $img_base . 'categories/combos.webp' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Immunity & Combos', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip" data-ai-prompt="Book Free Vaidya Consultation">
					<img src="<?php echo esc_url( $img_base . 'vaidya-male.webp' ); ?>" alt="" class="vv-ai-chip-img" width="22" height="22">
					<span><?php esc_html_e( 'Book Free Vaidya Call', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip vv-ai-chip-auth" data-ai-orders>
					<span><?php esc_html_e( 'Order Status & Reorder', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip vv-ai-chip-auth" data-ai-tour>
					<span><?php esc_html_e( 'Page Samjhao (Hindi Tour)', 'vanaveda' ); ?></span>
				</button>
				<button type="button" class="vv-ai-chip vv-ai-chip-auth" data-ai-auth>
					<span><?php echo is_user_logged_in() ? esc_html__( 'My Account / Orders', 'vanaveda' ) : esc_html__( 'Login / Register (OTP)', 'vanaveda' ); ?></span>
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
			<button type="button" id="vv-ai-mic" class="vv-ai-mic" hidden aria-label="<?php esc_attr_e( 'Speak in Hindi or English', 'vanaveda' ); ?>" title="<?php esc_attr_e( 'Voice Input (Hindi / English)', 'vanaveda' ); ?>">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
			</button>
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

	function hideHint(persist) {
		var h = document.getElementById('vv-ai-hint');
		if (h) {
			h.classList.remove('is-visible');
			h.setAttribute('hidden', '');
		}
		if (persist) {
			try { sessionStorage.setItem('vv_ai_hint_dismissed', '1'); } catch (e) {}
		}
	}

	function togglePanel(open) {
		var show = typeof open === 'boolean' ? open : panel.hasAttribute('hidden');
		if (show) {
			hideHint(true);
			panel.removeAttribute('hidden');
			fab.setAttribute('aria-expanded', 'true');
			if (msgs) {
				msgs.scrollTop = msgs.scrollHeight;
				requestAnimationFrame(function() { msgs.scrollTop = msgs.scrollHeight; });
			}
			setTimeout(function() {
				if (msgs) msgs.scrollTop = msgs.scrollHeight;
				if (input) input.focus();
			}, 60);
		} else {
			if (typeof stopPageTour === 'function') stopPageTour();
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
		nIn.name = 'name';
		nIn.autocomplete = 'name';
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
		pIn.name = 'tel';
		pIn.autocomplete = 'tel';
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
			['Vaidya', bookState.specialist || 'Any Available Vaidya'],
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
			fd.append('specialist', bookState.specialist || '');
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
							'Booking Confirmed! Ref: ' + ref + ' — ' + bookState.name + ' (+91 ' + bookState.phone + ' · ' + (bookState.specialist || 'Any Available Vaidya') + ' · ' + bookState.concern + ' · ' + bookState.mode + ' · ' + bookState.slotLabel + '). Hamari Vaidya team aapse connect karegi!',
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

	function matchSpecialistInText(txt) {
		var s = String(txt || '').toLowerCase();
		var specs = Array.isArray(cfg.specialists) ? cfg.specialists : [];
		for (var i = 0; i < specs.length; i++) {
			var nm = String(specs[i].name || '');
			var words = nm.toLowerCase().replace(/\b(vaidya|dr\.?|doctor)\b/g, '').trim().split(/\s+/);
			for (var j = 0; j < words.length; j++) {
				if (words[j].length >= 4 && s.indexOf(words[j]) !== -1) return nm;
			}
		}
		return '';
	}

	function startBookingFlow(presetConcern, presetSpecialist) {
		var preSpec = presetSpecialist || '';
		bookState = {
			step: presetConcern ? (preSpec ? 'mode' : 'specialist') : 'concern',
			concern: presetConcern || '',
			specialist: preSpec,
			mode: '',
			date: '',
			time: '',
			slotLabel: ''
		};
		if (!presetConcern) {
			var msgTxt = preSpec
				? ('Zaroor! ' + preSpec + ' ke saath appointment book karte hain. Kis health concern ke liye consult karna hai?')
				: 'Zaroor! Main aapki Free Vaidya Consultation abhi book kar deta hoon. Kis health concern ke liye consult karna hai?';
			appendBookPrompt(
				msgTxt,
				['Pain Relief', 'Digestive Wellness', 'Women’s Wellness', 'General Wellness'],
				function(pick) {
					var val = pick.label || pick;
					appendMsg(val, 'user');
					bookState.concern = val;
					if (bookState.specialist) {
						askBookingMode();
					} else {
						askBookingSpecialist();
					}
				}
			);
		} else if (!preSpec) {
			askBookingSpecialist();
		} else {
			askBookingMode();
		}
	}

	function askBookingSpecialist() {
		if (bookState && bookState.specialist) {
			askBookingMode();
			return;
		}
		var specs = Array.isArray(cfg.specialists) ? cfg.specialists : [];
		if (!specs.length) {
			askBookingMode();
			return;
		}
		bookState.step = 'specialist';
		var pills = specs.map(function(sp) {
			var sub = sp.specialty || sp.role || '';
			return {
				label: sub ? (sp.name + ' (' + sub + ')') : sp.name,
				value: sp.name
			};
		});
		pills.push({ label: 'Any Available Vaidya', value: '' });
		appendBookPrompt(
			'Kis Vaidya / Specialist ke saath appointment book karna chahenge?',
			pills,
			function(pick) {
				var lbl = pick.label || pick;
				appendMsg(lbl, 'user');
				bookState.specialist = (typeof pick.value === 'string') ? pick.value : lbl;
				askBookingMode();
			}
		);
	}

	function askBookingMode() {
		bookState.step = 'mode';
		var who = bookState.specialist ? (bookState.concern + ' · ' + bookState.specialist) : bookState.concern;
		appendBookPrompt(
			'Great (' + who + ')! Aap kis mode se Vaidya se baat karna chahenge?',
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

	function openWhatsAppSummary() {
		var waNum = (cfg.waNumber || '').replace(/\D/g, '');
		if (!waNum) {
			window.location.href = cfg.consultUrl || cfg.shopUrl || '/';
			return;
		}
		var parts = ['Namaste Namo Ayurveda Team!'];
		if (cfg.pageContext && cfg.pageContext.productTitle) {
			parts.push('Product: ' + cfg.pageContext.productTitle);
		}
		if (bookState && bookState.concern) {
			parts.push('Concern: ' + bookState.concern);
		}
		try {
			var hist = JSON.parse(localStorage.getItem(HIST_KEY) || '[]');
			if (Array.isArray(hist)) {
				var userQs = hist.filter(function(m) { return m && m.who === 'user' && m.text; }).slice(-4).map(function(m) { return m.text; });
				if (userQs.length) {
					parts.push('My questions: ' + userQs.join(' | '));
				}
			}
		} catch (e) {}
		parts.push('Please guide me.');
		var url = 'https://wa.me/' + waNum + '?text=' + encodeURIComponent(parts.join('\n'));
		window.open(url, '_blank', 'noopener');
	}

	function appendMsg(text, who, linkLabel, linkUrl, secLabel, secUrl, prodKey, skipSave, customProds) {
		if (!skipSave) {
			saveHistoryItem({ text: text, who: who, linkLabel: linkLabel || '', linkUrl: linkUrl || '', secLabel: secLabel || '', secUrl: secUrl || '', prodKey: prodKey || '' });
		}
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg ' + (who === 'user' ? 'is-user' : 'is-bot');
		var p = document.createElement('p');
		p.textContent = text;
		wrap.appendChild(p);
		var prods = (Array.isArray(customProds) && customProds.length)
			? customProds
			: ((prodKey && cfg.products && cfg.products[prodKey]) ? cfg.products[prodKey] : []);
		if (prods.length) {
			var list = document.createElement('div');
			list.className = 'vv-ai-prod-list';
			prods.forEach(function(item) {
				var cardWrap = document.createElement('div');
				cardWrap.className = 'vv-ai-prod-card-wrap';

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
				cardWrap.appendChild(card);

				if (item.id && item.canBuy) {
					var pActs = document.createElement('div');
					pActs.className = 'vv-ai-prod-actions';

					var addBtn = document.createElement('button');
					addBtn.type = 'button';
					addBtn.className = 'vv-ai-pbtn';
					addBtn.textContent = '+ Add to Cart';
					addBtn.addEventListener('click', function() {
						addToCartFromChat(item, addBtn);
					});

					var buyBtn = document.createElement('button');
					buyBtn.type = 'button';
					buyBtn.className = 'vv-ai-pbtn is-buy';
					buyBtn.textContent = 'Quick Order (COD)';
					buyBtn.addEventListener('click', function() {
						startQuickOrder(item);
					});

					pActs.appendChild(addBtn);
					pActs.appendChild(buyBtn);
					cardWrap.appendChild(pActs);
				}

				list.appendChild(cardWrap);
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
				} else if (secUrl === '__wa_handoff__') {
					a2.addEventListener('click', function() { openWhatsAppSummary(); });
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

	var HIST_KEY = 'vv_ai_history_v1';
	function saveHistoryItem(entry) {
		try {
			var list = JSON.parse(localStorage.getItem(HIST_KEY) || '[]');
			if (!Array.isArray(list)) list = [];
			list.push(entry);
			if (list.length > 30) list = list.slice(-30);
			localStorage.setItem(HIST_KEY, JSON.stringify(list));
			document.cookie = 'vv_ai_active=1; path=/; max-age=2592000; SameSite=Lax';
		} catch (e) {}
	}
	function restoreHistory() {
		try {
			var list = JSON.parse(localStorage.getItem(HIST_KEY) || '[]');
			if (!Array.isArray(list) || !list.length) return;
			list.forEach(function(m) {
				appendMsg(m.text, m.who, m.linkLabel, m.linkUrl, m.secLabel, m.secUrl, m.prodKey, true);
			});
		} catch (e) {}
	}
	function clearHistory() {
		try {
			localStorage.removeItem(HIST_KEY);
			document.cookie = 'vv_ai_active=; path=/; max-age=0; SameSite=Lax';
		} catch (e) {}
		msgs.querySelectorAll('.vv-ai-msg:not(:first-child)').forEach(function(n) { n.remove(); });
		bookState = null;
	}

	function addToCartFromChat(item, btn) {
		btn.disabled = true;
		btn.textContent = 'Adding...';
		var gCfg = window.vanavedaConfig || {};
		var fd = new FormData();
		fd.append('action', 'vanaveda_cart_drawer_action');
		fd.append('nonce', gCfg.nonce || '');
		fd.append('op', 'add');
		fd.append('product_id', item.id);
		fd.append('quantity', '1');
		fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function(r) { return r.json(); })
			.then(function(res) {
				btn.disabled = false;
				if (res && res.success && res.data) {
					btn.textContent = 'Added ✓';
					if (typeof res.data.cartCount !== 'undefined') {
						document.querySelectorAll('.vv-cart-badge').forEach(function(b) {
							b.textContent = String(res.data.cartCount);
							b.hidden = Number(res.data.cartCount) <= 0;
						});
					}
					if (window.VVCartDrawer && typeof window.VVCartDrawer.open === 'function') {
						if (res.data.fragments && typeof window.VVCartDrawer.applyFragments === 'function') {
							window.VVCartDrawer.applyFragments(res.data.fragments);
						} else if (typeof window.VVCartDrawer.refresh === 'function') {
							window.VVCartDrawer.refresh();
						}
						window.VVCartDrawer.open();
					}
					appendMsg(item.title + ' cart me add ho gaya hai!', 'bot', 'Open Cart / Checkout →', cfg.cartUrl || cfg.shopUrl, '', '', '');
				} else {
					btn.textContent = '+ Add to Cart';
				}
			})
			.catch(function() {
				btn.disabled = false;
				btn.textContent = '+ Add to Cart';
			});
	}

	function startQuickOrder(item) {
		if (!cfg.isLoggedIn) {
			startAuthFlow(function() {
				startQuickOrder(item);
			});
			return;
		}
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = 'Quick Order (COD): ' + item.title + (item.price ? ' (' + item.price + ')' : '') + ' — Delivery details bharein:';
		wrap.appendChild(p);

		var qf = document.createElement('form');
		qf.className = 'vv-ai-book-form';
		qf.noValidate = true;

		var qtyIn = document.createElement('select');
		qtyIn.className = 'vv-ai-book-input';
		[1, 2, 3, 4, 5].forEach(function(n) {
			var opt = document.createElement('option');
			opt.value = String(n);
			opt.textContent = 'Qty: ' + n;
			qtyIn.appendChild(opt);
		});

		var nIn = document.createElement('input');
		nIn.type = 'text';
		nIn.name = 'name';
		nIn.autocomplete = 'name';
		nIn.placeholder = 'Full Name (alphabets only) *';
		nIn.className = 'vv-ai-book-input';
		if (cfg.userName) nIn.value = cfg.userName;
		nIn.addEventListener('input', function() {
			var v = this.value.replace(/[^A-Za-z\s.]/g, '');
			if (v !== this.value) this.value = v;
		});

		var pIn = document.createElement('input');
		pIn.type = 'tel';
		pIn.inputMode = 'numeric';
		pIn.maxLength = 10;
		pIn.name = 'tel';
		pIn.autocomplete = 'tel';
		pIn.placeholder = '10-digit Mobile *';
		pIn.className = 'vv-ai-book-input tabular-nums';
		pIn.addEventListener('input', function() {
			var d = this.value.replace(/\D/g, '').slice(0, 10);
			if (d !== this.value) this.value = d;
		});

		var aIn = document.createElement('input');
		aIn.type = 'text';
		aIn.name = 'street-address';
		aIn.autocomplete = 'street-address';
		aIn.placeholder = 'Full Delivery Address (House, Street, City) *';
		aIn.className = 'vv-ai-book-input';

		var pinIn = document.createElement('input');
		pinIn.type = 'tel';
		pinIn.inputMode = 'numeric';
		pinIn.maxLength = 6;
		pinIn.name = 'postal-code';
		pinIn.autocomplete = 'postal-code';
		pinIn.placeholder = '6-digit PIN Code *';
		pinIn.className = 'vv-ai-book-input tabular-nums';
		pinIn.addEventListener('input', function() {
			var d = this.value.replace(/\D/g, '').slice(0, 6);
			if (d !== this.value) this.value = d;
		});

		var errP = document.createElement('p');
		errP.className = 'vv-ai-book-err';
		errP.hidden = true;

		var sub = document.createElement('button');
		sub.type = 'submit';
		sub.className = 'vv-ai-book-submit';
		sub.textContent = 'Confirm COD Order →';

		qf.appendChild(qtyIn);
		qf.appendChild(nIn);
		qf.appendChild(pIn);
		qf.appendChild(aIn);
		qf.appendChild(pinIn);
		qf.appendChild(errP);
		qf.appendChild(sub);

		qf.addEventListener('submit', function(ev) {
			ev.preventDefault();
			var nm = (nIn.value || '').trim();
			var ph = (pIn.value || '').replace(/\D/g, '');
			var ad = (aIn.value || '').trim();
			var pn = (pinIn.value || '').replace(/\D/g, '');
			errP.hidden = true;
			if (!nm || !/^[A-Za-z\s.]{2,}$/.test(nm)) {
				errP.textContent = 'Please enter a valid name.'; errP.hidden = false; return;
			}
			if (ph.length !== 10) {
				errP.textContent = 'Please enter a valid 10-digit mobile number.'; errP.hidden = false; return;
			}
			if (ad.length < 6) {
				errP.textContent = 'Please enter your delivery address.'; errP.hidden = false; return;
			}
			if (pn.length !== 6) {
				errP.textContent = 'Please enter a valid 6-digit PIN code.'; errP.hidden = false; return;
			}
			sub.disabled = true;
			sub.textContent = 'Placing Order...';
			var gCfg = window.vanavedaConfig || {};
			var fd = new FormData();
			fd.append('action', 'vanaveda_ai_quick_order');
			fd.append('nonce', gCfg.nonce || '');
			fd.append('product_id', item.id);
			fd.append('qty', qtyIn.value || '1');
			fd.append('name', nm);
			fd.append('phone', ph);
			fd.append('address', ad);
			fd.append('pincode', pn);

			fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res && res.success) {
						wrap.remove();
						appendMsg(
							res.data.message || ('Order #' + res.data.orderNumber + ' Confirmed!'),
							'bot',
							'View Order Details →', res.data.thankYouUrl || cfg.accountUrl,
							'Track Order', cfg.trackUrl, ''
						);
					} else {
						sub.disabled = false;
						sub.textContent = 'Confirm COD Order →';
						errP.textContent = (res && res.data && res.data.message) ? res.data.message : 'Order failed. Please try again.';
						errP.hidden = false;
					}
				})
				.catch(function() {
					sub.disabled = false;
					sub.textContent = 'Confirm COD Order →';
					errP.textContent = 'Network error. Please try again.';
					errP.hidden = false;
				});
		});

		wrap.appendChild(qf);
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
		setTimeout(function() { nIn.focus(); }, 60);
	}

	function startAuthFlow(onDone) {
		if (cfg.isLoggedIn) {
			if (typeof onDone === 'function') {
				onDone();
				return;
			}
			appendMsg(
				'Namaste ' + (cfg.userName || 'Friend') + '! Aap pehle se logged in hain. Apne orders ya profile dekhne ke liye neeche click karein:',
				'bot',
				'My Account / Orders →', cfg.accountUrl,
				'Track Order', cfg.trackUrl, ''
			);
			return;
		}
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = (typeof onDone === 'function')
			? 'Order place karne se pehle quick Mobile OTP Login karein (10-digit Mobile):'
			: 'Login / Register (Mobile OTP): Apna 10-digit Mobile number daalein:';
		wrap.appendChild(p);

		var af = document.createElement('form');
		af.className = 'vv-ai-book-form';
		af.noValidate = true;

		var idIn = document.createElement('input');
		idIn.type = 'tel';
		idIn.inputMode = 'numeric';
		idIn.maxLength = 10;
		idIn.name = 'tel';
		idIn.autocomplete = 'tel';
		idIn.placeholder = '10-digit Mobile Number *';
		idIn.className = 'vv-ai-book-input tabular-nums';
		idIn.addEventListener('input', function() {
			this.value = this.value.replace(/\D/g, '').slice(0, 10);
		});

		var otpIn = document.createElement('input');
		otpIn.type = 'tel';
		otpIn.inputMode = 'numeric';
		otpIn.maxLength = 6;
		otpIn.autocomplete = 'one-time-code';
		otpIn.placeholder = 'Enter 6-digit OTP *';
		otpIn.className = 'vv-ai-book-input tabular-nums';
		otpIn.hidden = true;

		var errP = document.createElement('p');
		errP.className = 'vv-ai-book-err';
		errP.hidden = true;

		var sendBtn = document.createElement('button');
		sendBtn.type = 'submit';
		sendBtn.className = 'vv-ai-book-submit';
		sendBtn.textContent = 'Continue →';

		af.appendChild(idIn);
		af.appendChild(otpIn);
		af.appendChild(errP);
		af.appendChild(sendBtn);

		var otpSent = false;
		var sending = false;
		var verifying = false;
		var lastSentMob = '';
		var aiCooldown = null;
		var aiAbort = null;

		function startAiCooldown(secs) {
			clearInterval(aiCooldown);
			var left = secs;
			sendBtn.hidden = false;
			sendBtn.disabled = true;
			sendBtn.textContent = 'Resend OTP in ' + left + 's';
			aiCooldown = setInterval(function() {
				left -= 1;
				if (left <= 0) {
					clearInterval(aiCooldown);
					sendBtn.disabled = false;
					sendBtn.textContent = 'Resend OTP';
				} else {
					sendBtn.textContent = 'Resend OTP in ' + left + 's';
				}
			}, 1000);
		}

		function startAiWebOtp() {
			if (aiAbort) { try { aiAbort.abort(); } catch (e) {} aiAbort = null; }
			if (!('OTPCredential' in window) || !navigator.credentials || typeof AbortController === 'undefined') return;
			aiAbort = new AbortController();
			navigator.credentials.get({ otp: { transport: ['sms'] }, signal: aiAbort.signal })
				.then(function(otp) {
					if (otp && otp.code) {
						var digits = String(otp.code).replace(/\D/g, '').slice(0, 6);
						if (digits.length === 6) {
							otpIn.value = digits;
							doAiVerify();
						}
					}
				}).catch(function() {});
		}

		function doAiSend(force) {
			var gCfg = window.vanavedaConfig || {};
			var ident = (idIn.value || '').trim();
			errP.hidden = true;
			if (sending || !/^[6-9][0-9]{9}$/.test(ident)) {
				if (/^[0-9]{10}$/.test(ident)) {
					errP.textContent = 'Please enter a valid 10-digit Indian mobile number.'; errP.hidden = false;
				}
				return;
			}
			if (!force && lastSentMob === ident) return;
			sending = true;
			sendBtn.hidden = false;
			sendBtn.disabled = true;
			sendBtn.textContent = 'Sending OTP...';
			idIn.readOnly = true;
			var fd = new FormData();
			fd.append('action', 'vanaveda_send_otp');
			fd.append('nonce', gCfg.nonce || '');
			fd.append('identifier', ident);
			fd.append('channel', 'mobile');
			fd.append('context', 'login');
			fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					sending = false;
					if (res && res.success) {
						otpSent = true;
						lastSentMob = ident;
						otpIn.hidden = false;
						p.textContent = (res.data && res.data.message) ? res.data.message : 'OTP sent! Enter 6-digit code below:';
						startAiCooldown(30);
						startAiWebOtp();
						setTimeout(function() { otpIn.focus(); }, 60);
					} else {
						idIn.readOnly = false;
						sendBtn.disabled = false;
						sendBtn.textContent = 'Retry Send OTP →';
						errP.textContent = (res && res.data && res.data.message) ? res.data.message : 'Could not send OTP.';
						errP.hidden = false;
					}
				})
				.catch(function() {
					sending = false;
					idIn.readOnly = false;
					sendBtn.disabled = false;
					sendBtn.textContent = 'Retry Send OTP →';
					errP.textContent = 'Network error. Try again.';
					errP.hidden = false;
				});
		}

		function doAiVerify() {
			var gCfg = window.vanavedaConfig || {};
			var ident = (idIn.value || '').trim();
			var code = (otpIn.value || '').replace(/\D/g, '');
			if (verifying || !/^[6-9][0-9]{9}$/.test(ident) || !/^[0-9]{6}$/.test(code)) return;
			verifying = true;
			errP.hidden = true;
			otpIn.readOnly = true;
			sendBtn.hidden = false;
			sendBtn.disabled = true;
			sendBtn.textContent = 'Verifying...';
			var fd2 = new FormData();
			fd2.append('action', 'vanaveda_verify_otp');
			fd2.append('nonce', gCfg.nonce || '');
			fd2.append('identifier', ident);
			fd2.append('channel', 'mobile');
			fd2.append('code', code);
			fd2.append('context', 'login');
			fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd2, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res && res.success) {
						clearInterval(aiCooldown);
						if (aiAbort) { try { aiAbort.abort(); } catch (e) {} }
						cfg.isLoggedIn = true;
						wrap.remove();
						if (typeof onDone === 'function') {
							appendMsg('Login / Register ho gaya! Ab neeche delivery details bharein:', 'bot', '', '', '', '', '');
							onDone();
						} else {
							appendMsg('Login / Registration Successful! Aap ab apne orders track aur manage kar sakte hain.', 'bot', 'My Account →', cfg.accountUrl, 'Explore Products', cfg.shopUrl, '');
						}
					} else {
						verifying = false;
						otpIn.readOnly = false;
						otpIn.select();
						errP.textContent = (res && res.data && res.data.message) ? res.data.message : 'Invalid OTP. Please check and retry.';
						errP.hidden = false;
						sendBtn.textContent = 'Resend OTP';
					}
				})
				.catch(function() {
					verifying = false;
					otpIn.readOnly = false;
					errP.textContent = 'Network error. Try again.';
					errP.hidden = false;
				});
		}

		idIn.addEventListener('input', function() {
			this.value = this.value.replace(/\D/g, '').slice(0, 10);
			if (this.value.length === 10) doAiSend(false);
		});

		otpIn.addEventListener('input', function() {
			this.value = this.value.replace(/\D/g, '').slice(0, 6);
			if (this.value.length === 6) doAiVerify();
		});

		af.addEventListener('submit', function(ev) {
			ev.preventDefault();
			if (!otpSent) doAiSend(false);
			else if (!sendBtn.disabled) doAiSend(true);
		});

		wrap.appendChild(af);
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
		setTimeout(function() { idIn.focus(); }, 60);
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

	function reorderFromChat(orderId, phone, btn) {
		btn.disabled = true;
		btn.textContent = 'Adding items...';
		var gCfg = window.vanavedaConfig || {};
		var fd = new FormData();
		fd.append('action', 'vanaveda_ai_reorder');
		fd.append('nonce', gCfg.nonce || '');
		fd.append('order_id', String(orderId));
		if (phone) fd.append('phone', phone);
		fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function(r) { return r.json(); })
			.then(function(res) {
				btn.disabled = false;
				if (res && res.success && res.data) {
					btn.textContent = 'Added to Cart ✓';
					if (typeof res.data.cartCount !== 'undefined') {
						document.querySelectorAll('.vv-cart-badge').forEach(function(b) {
							b.textContent = String(res.data.cartCount);
							b.hidden = Number(res.data.cartCount) <= 0;
						});
					}
					if (window.VVCartDrawer && typeof window.VVCartDrawer.open === 'function') {
						if (res.data.fragments && typeof window.VVCartDrawer.applyFragments === 'function') {
							window.VVCartDrawer.applyFragments(res.data.fragments);
						} else if (typeof window.VVCartDrawer.refresh === 'function') {
							window.VVCartDrawer.refresh();
						}
						window.VVCartDrawer.open();
					}
					appendMsg('Order #' + orderId + ' ke items cart me add ho gaye hain!', 'bot', 'Open Cart / Checkout →', cfg.cartUrl || cfg.shopUrl, '', '', '');
				} else {
					btn.textContent = 'Reorder Same Items';
					appendMsg((res && res.data && res.data.message) ? res.data.message : 'Reorder nahi ho paya.', 'bot', '', '', '', '', '');
				}
			})
			.catch(function() {
				btn.disabled = false;
				btn.textContent = 'Reorder Same Items';
			});
	}

	function renderOrderCards(orders, guestPhone) {
		if (!orders || !orders.length) {
			appendMsg('Koi matching order nahi mila. Order # aur billing mobile number check karein ya Track Order page dekhein:', 'bot', 'Track Order Page →', cfg.trackUrl, 'Talk on WhatsApp', '__wa_handoff__', '');
			return;
		}
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = 'Aapke recent order details:';
		wrap.appendChild(p);
		orders.forEach(function(ord) {
			var card = document.createElement('div');
			card.className = 'vv-ai-order-card';
			var top = document.createElement('div');
			top.className = 'vv-ai-order-top';
			var num = document.createElement('strong');
			num.textContent = 'Order #' + ord.orderNumber + ' (' + ord.total + ')';
			var st = document.createElement('span');
			st.className = 'vv-ai-order-status';
			st.textContent = ord.statusLabel || ord.status;
			top.appendChild(num);
			top.appendChild(st);
			card.appendChild(top);

			var itemsTxt = (ord.items || []).map(function(it) { return it.name + ' ×' + it.qty; }).join(', ');
			var meta = document.createElement('div');
			meta.className = 'vv-ai-order-items';
			meta.textContent = (ord.date ? ord.date + ' · ' : '') + itemsTxt;
			card.appendChild(meta);

			var acts = document.createElement('div');
			acts.className = 'vv-ai-prod-actions';
			var viewA = document.createElement('a');
			viewA.href = ord.viewUrl || cfg.accountUrl || cfg.trackUrl;
			viewA.className = 'vv-ai-pbtn';
			viewA.style.textDecoration = 'none';
			viewA.style.textAlign = 'center';
			viewA.textContent = 'View Order';
			acts.appendChild(viewA);

			var reBtn = document.createElement('button');
			reBtn.type = 'button';
			reBtn.className = 'vv-ai-pbtn is-buy';
			reBtn.textContent = 'Reorder Same Items';
			reBtn.addEventListener('click', function() {
				reorderFromChat(ord.id, guestPhone || '', reBtn);
			});
			acts.appendChild(reBtn);
			card.appendChild(acts);
			wrap.appendChild(card);
		});
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
	}

	function startOrderStatusFlow() {
		var gCfg = window.vanavedaConfig || {};
		if (cfg.isLoggedIn) {
			var fd = new FormData();
			fd.append('action', 'vanaveda_ai_order_status');
			fd.append('nonce', gCfg.nonce || '');
			fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res && res.success && res.data) {
						renderOrderCards(res.data.orders || [], '');
					} else {
						appendMsg('Orders load karne me dikkat aayi. Track Order page par check karein:', 'bot', 'Track Order →', cfg.trackUrl, '', '', '');
					}
				})
				.catch(function() {
					appendMsg('Network error. Track Order page par check karein:', 'bot', 'Track Order →', cfg.trackUrl, '', '', '');
				});
			return;
		}
		var wrap = document.createElement('div');
		wrap.className = 'vv-ai-msg is-bot';
		var p = document.createElement('p');
		p.textContent = 'Apna Order Number aur billing Mobile number daalein (status & 1-click reorder ke liye):';
		wrap.appendChild(p);
		var of = document.createElement('form');
		of.className = 'vv-ai-book-form';
		of.noValidate = true;
		var oIn = document.createElement('input');
		oIn.type = 'text';
		oIn.inputMode = 'numeric';
		oIn.placeholder = 'Order Number (e.g. 1024) *';
		oIn.className = 'vv-ai-book-input tabular-nums';
		var mIn = document.createElement('input');
		mIn.type = 'tel';
		mIn.inputMode = 'numeric';
		mIn.maxLength = 10;
		mIn.placeholder = '10-digit Billing Mobile *';
		mIn.className = 'vv-ai-book-input tabular-nums';
		mIn.addEventListener('input', function() { this.value = this.value.replace(/\D/g, '').slice(0, 10); });
		var errP = document.createElement('p');
		errP.className = 'vv-ai-book-err';
		errP.hidden = true;
		var sub = document.createElement('button');
		sub.type = 'submit';
		sub.className = 'vv-ai-book-submit';
		sub.textContent = 'Check Order Status →';
		of.appendChild(oIn);
		of.appendChild(mIn);
		of.appendChild(errP);
		of.appendChild(sub);
		of.addEventListener('submit', function(ev) {
			ev.preventDefault();
			var oid = (oIn.value || '').replace(/\D/g, '');
			var ph = (mIn.value || '').replace(/\D/g, '');
			errP.hidden = true;
			if (!oid) { errP.textContent = 'Order number daalein.'; errP.hidden = false; return; }
			if (ph.length !== 10) { errP.textContent = 'Valid 10-digit mobile number daalein.'; errP.hidden = false; return; }
			sub.disabled = true;
			sub.textContent = 'Checking...';
			var fd2 = new FormData();
			fd2.append('action', 'vanaveda_ai_order_status');
			fd2.append('nonce', gCfg.nonce || '');
			fd2.append('order_id', oid);
			fd2.append('phone', ph);
			fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd2, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					wrap.remove();
					if (res && res.success && res.data) {
						renderOrderCards(res.data.orders || [], ph);
					} else {
						appendMsg('Order nahi mila. Details check karke dubara try karein:', 'bot', 'Track Order →', cfg.trackUrl, 'Talk on WhatsApp', '__wa_handoff__', '');
					}
				})
				.catch(function() {
					sub.disabled = false;
					sub.textContent = 'Check Order Status →';
					errP.textContent = 'Network error. Please try again.';
					errP.hidden = false;
				});
		});
		wrap.appendChild(of);
		msgs.appendChild(wrap);
		msgs.scrollTop = msgs.scrollHeight;
		setTimeout(function() { oIn.focus(); }, 60);
	}

	var chatInFlight = false;

	function handleQuery(text) {
		var clean = (text || '').trim();
		if (!clean || chatInFlight) return;
		appendMsg(clean, 'user');
		if (bookState && bookState.step === 'concern') {
			bookState.concern = clean;
			setTimeout(askBookingSpecialist, 180);
			return;
		}
		var low = clean.toLowerCase();
		if (/(consult|vaidya|doctor|call|book|appointment)/.test(low)) {
			var preSpec = matchSpecialistInText(clean);
			setTimeout(function() { startBookingFlow('', preSpec); }, 180);
			return;
		}
		if (/(login|register|signup|sign in|account)/.test(low)) {
			setTimeout(startAuthFlow, 180);
			return;
		}
		if (/(reorder|order status|my order|track order|mera order)/.test(low)) {
			setTimeout(startOrderStatusFlow, 180);
			return;
		}
		var typing = document.createElement('div');
		typing.className = 'vv-ai-msg is-bot vv-ai-typing';
		typing.textContent = 'Soch raha hoon...';
		msgs.appendChild(typing);
		msgs.scrollTop = msgs.scrollHeight;

		var gCfg = window.vanavedaConfig || {};
		var hist = [];
		try { hist = JSON.parse(localStorage.getItem(HIST_KEY) || '[]').slice(-6); } catch (e) {}
		var pageSummary = '';
		try {
			var mainEl = document.querySelector('main') || document.body;
			if (mainEl) {
				var clone = mainEl.cloneNode(true);
				clone.querySelectorAll('#vv-ai-widget, #vv-cart-drawer, #vv-auth-modal, script, style, noscript').forEach(function(n) { n.remove(); });
				pageSummary = (clone.innerText || clone.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 1800);
			}
		} catch (e) {}
		var liveCtx = Object.assign({}, cfg.pageContext || {}, {
			url: window.location.pathname,
			title: document.title || '',
			pageText: pageSummary,
			persona: (window.VVPersona && typeof window.VVPersona.getSummary === 'function') ? window.VVPersona.getSummary() : {}
		});
		var fd = new FormData();
		fd.append('action', 'vanaveda_ai_chat');
		fd.append('nonce', gCfg.nonce || '');
		fd.append('message', clean);
		fd.append('history', JSON.stringify(hist));
		fd.append('page_context', JSON.stringify(liveCtx));

		chatInFlight = true;
		fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function(r) { return r.json(); })
			.then(function(res) {
				if (typing.parentNode) typing.remove();
				if (res && res.success && res.data && res.data.reply) {
					var d = res.data;
					var act = d.action || {};
					var priLbl = (act.type === 'add_to_cart' && act.executed) ? 'Open Cart / Checkout →' : ((d.products && d.products.length) ? 'Explore All Products →' : 'Explore Products');
					var priUrl = (act.type === 'add_to_cart' && act.executed) ? (cfg.cartUrl || cfg.shopUrl) : cfg.shopUrl;
					var secLbl = d.suggestWhatsapp ? 'Talk on WhatsApp' : (d.suggestBooking ? 'Book Free Vaidya →' : '');
					var secAct = d.suggestWhatsapp ? '__wa_handoff__' : (d.suggestBooking ? '__start_booking__' : '');
					appendMsg(d.reply, 'bot', priLbl, priUrl, secLbl, secAct, '', false, d.products || []);

					try {
						if (typeof d.cartCount !== 'undefined') {
							var cntStr = String(d.cartCount);
							document.querySelectorAll('#cart-count, #mobile-cart-count, .vv-cart-badge').forEach(function(b) {
								b.textContent = cntStr;
								b.hidden = Number(d.cartCount) <= 0;
							});
							document.querySelectorAll('[data-cart-open]').forEach(function(a) {
								a.setAttribute('aria-label', 'Shopping cart (' + cntStr + ' items)');
							});
						}
						if (typeof d.wishlistCount !== 'undefined') {
							document.querySelectorAll('.vv-wishlist-badge, #wishlist-count').forEach(function(b) {
								b.textContent = String(d.wishlistCount);
								b.hidden = Number(d.wishlistCount) <= 0;
							});
						}
						if (d.fragments && window.VVCartDrawer && typeof window.VVCartDrawer.applyFragments === 'function') {
							var frags = (typeof d.fragments === 'string') ? { '#vv-cart-drawer-inner': d.fragments } : d.fragments;
							window.VVCartDrawer.applyFragments(frags);
						}
						if (act.type === 'add_to_cart' && act.executed && window.VVCartDrawer && typeof window.VVCartDrawer.open === 'function') {
							setTimeout(function() { window.VVCartDrawer.open(); }, 350);
						} else if (act.type === 'open_cart' && window.VVCartDrawer && typeof window.VVCartDrawer.open === 'function') {
							setTimeout(function() { window.VVCartDrawer.open(); }, 250);
						} else if (act.type === 'open_checkout') {
							setTimeout(function() {
								if (window.VVCheckoutModal && typeof window.VVCheckoutModal.open === 'function') {
									window.VVCheckoutModal.open(3);
								} else {
									window.location.href = act.url || cfg.checkoutUrl || cfg.cartUrl;
								}
							}, 300);
						} else if (act.type === 'order_product') {
							setTimeout(function() { startGuidedOrderToPayment(act); }, 250);
						} else if (act.type === 'start_auth') {
							setTimeout(function() { startAuthFlow(); }, 250);
						} else if (act.type === 'navigate' && act.url) {
							try { sessionStorage.setItem('vv_ai_reopen', '1'); } catch (e) {}
							setTimeout(function() { window.location.href = act.url; }, 650);
						} else if (act.type === 'start_booking') {
							setTimeout(function() { startBookingFlow('', act.specialist || matchSpecialistInText(clean)); }, 250);
						} else if (act.type === 'check_orders') {
							setTimeout(startOrderStatusFlow, 250);
						} else if (act.type === 'page_tour') {
							setTimeout(startPageTour, 250);
						} else if (act.type === 'scroll_to_section') {
							setTimeout(function() { scrollToPageSection(act.target || clean); }, 250);
						}
					} catch (actErr) {}
					return;
				}
				var fallback = replyFor(clean);
				if (fallback) {
					appendMsg(fallback[0], 'bot', fallback[1], fallback[2], fallback[3], fallback[4], fallback[5]);
				} else {
					appendMsg('Aapki concern samajhkar best Ayurvedic formulation batane ke liye main Free Vaidya Consultation book kar sakta hoon:', 'bot', 'Explore Products', cfg.shopUrl, 'Talk on WhatsApp', '__wa_handoff__', '');
				}
			})
			.catch(function() {
				if (typing.parentNode) typing.remove();
				var fallback = replyFor(clean);
				if (fallback) {
					appendMsg(fallback[0], 'bot', fallback[1], fallback[2], fallback[3], fallback[4], fallback[5]);
				} else {
					appendMsg('Network slow lag raha hai. Aap WhatsApp par seedha Vaidya team se poochh sakte hain:', 'bot', 'Explore Products', cfg.shopUrl, 'Talk on WhatsApp', '__wa_handoff__', '');
				}
			})
			.finally(function() {
				chatInFlight = false;
			});
	}

	function goToPaymentStep() {
		if (window.VVCheckoutModal && typeof window.VVCheckoutModal.open === 'function') {
			window.VVCheckoutModal.open(3);
		} else {
			window.location.href = cfg.checkoutUrl || cfg.cartUrl;
		}
	}

	function startGuidedOrderToPayment(act) {
		var gCfg = window.vanavedaConfig || {};
		function continueWithProfile(prof) {
			if (prof && prof.hasAddress) {
				appendMsg(
					'Aapki saved delivery details (' + prof.name + ' · ' + prof.postcode + ') maine auto-fill kar di hain — ab bas payment method select karke payment complete karein!',
					'bot', 'Open Payment →', cfg.checkoutUrl || cfg.cartUrl, '', '', ''
				);
				setTimeout(goToPaymentStep, 450);
				return;
			}
			var wrap = document.createElement('div');
			wrap.className = 'vv-ai-msg is-bot';
			var p = document.createElement('p');
			p.textContent = 'Ek step baaki hai! Apni delivery details bharein — main inhe save karke aapko seedha Payment page par le jaunga:';
			wrap.appendChild(p);

			var gf = document.createElement('form');
			gf.className = 'vv-ai-book-form';
			gf.noValidate = true;

			var nIn = document.createElement('input');
			nIn.type = 'text';
			nIn.name = 'name';
		nIn.autocomplete = 'name';
		nIn.placeholder = 'Full Name (alphabets only) *';
			nIn.className = 'vv-ai-book-input';
			nIn.value = (prof && prof.name) ? prof.name : (cfg.userName || '');
			nIn.addEventListener('input', function() { this.value = this.value.replace(/[^A-Za-z\s.]/g, ''); });

			var pIn = document.createElement('input');
			pIn.type = 'tel';
			pIn.inputMode = 'numeric';
			pIn.maxLength = 10;
			pIn.name = 'tel';
		pIn.autocomplete = 'tel';
		pIn.placeholder = '10-digit Mobile *';
			pIn.className = 'vv-ai-book-input tabular-nums';
			if (prof && prof.phone) pIn.value = prof.phone;
			pIn.addEventListener('input', function() { this.value = this.value.replace(/\D/g, '').slice(0, 10); });

			var aIn = document.createElement('input');
			aIn.type = 'text';
			aIn.name = 'street-address';
			aIn.autocomplete = 'street-address';
			aIn.placeholder = 'Full Delivery Address (House, Street, Area) *';
			aIn.className = 'vv-ai-book-input';
			if (prof && prof.address) aIn.value = prof.address;

			var pinIn = document.createElement('input');
			pinIn.type = 'tel';
			pinIn.inputMode = 'numeric';
			pinIn.maxLength = 6;
			pinIn.name = 'postal-code';
		pinIn.autocomplete = 'postal-code';
		pinIn.placeholder = '6-digit PIN Code *';
			pinIn.className = 'vv-ai-book-input tabular-nums';
			if (prof && prof.postcode) pinIn.value = prof.postcode;
			pinIn.addEventListener('input', function() { this.value = this.value.replace(/\D/g, '').slice(0, 6); });

			var errP = document.createElement('p');
			errP.className = 'vv-ai-book-err';
			errP.hidden = true;

			var sub = document.createElement('button');
			sub.type = 'submit';
			sub.className = 'vv-ai-book-submit';
			sub.textContent = 'Save & Go to Payment →';

			gf.appendChild(nIn);
			gf.appendChild(pIn);
			gf.appendChild(aIn);
			gf.appendChild(pinIn);
			gf.appendChild(errP);
			gf.appendChild(sub);

			gf.addEventListener('submit', function(ev) {
				ev.preventDefault();
				var nm = (nIn.value || '').trim();
				var ph = (pIn.value || '').replace(/\D/g, '');
				var ad = (aIn.value || '').trim();
				var pn = (pinIn.value || '').replace(/\D/g, '');
				errP.hidden = true;
				if (!nm || !/^[A-Za-z\s.]{2,}$/.test(nm)) { errP.textContent = 'Valid naam daalein.'; errP.hidden = false; return; }
				if (ph.length !== 10) { errP.textContent = 'Valid 10-digit mobile number daalein.'; errP.hidden = false; return; }
				if (ad.length < 6) { errP.textContent = 'Poora delivery address daalein.'; errP.hidden = false; return; }
				if (pn.length !== 6) { errP.textContent = 'Valid 6-digit PIN code daalein.'; errP.hidden = false; return; }

				sub.disabled = true;
				sub.textContent = 'Saving & Opening Payment...';
				var fd = new FormData();
				fd.append('action', 'vanaveda_ai_save_profile');
				fd.append('nonce', gCfg.nonce || '');
				fd.append('name', nm);
				fd.append('phone', ph);
				fd.append('address', ad);
				fd.append('pincode', pn);
				fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						if (res && res.success && res.data) {
							cfg.savedProfile = res.data;
							wrap.remove();
							appendMsg('Aapki details save ho gayi hain! Ab Payment method select karke order complete karein:', 'bot', 'Open Payment →', cfg.checkoutUrl || cfg.cartUrl, '', '', '');
							setTimeout(goToPaymentStep, 350);
						} else {
							sub.disabled = false;
							sub.textContent = 'Save & Go to Payment →';
							errP.textContent = (res && res.data && res.data.message) ? res.data.message : 'Details save nahi ho payi.';
							errP.hidden = false;
						}
					})
					.catch(function() {
						sub.disabled = false;
						sub.textContent = 'Save & Go to Payment →';
						errP.textContent = 'Network error. Please try again.';
						errP.hidden = false;
					});
			});

			wrap.appendChild(gf);
			msgs.appendChild(wrap);
			msgs.scrollTop = msgs.scrollHeight;
			setTimeout(function() { (nIn.value ? (aIn.value ? pinIn : aIn) : nIn).focus(); }, 60);
		}

		if (!cfg.isLoggedIn) {
			startAuthFlow(function() {
				var fd = new FormData();
				fd.append('action', 'vanaveda_ai_get_profile');
				fd.append('nonce', gCfg.nonce || '');
				fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						var prof = (res && res.success && res.data) ? res.data : (cfg.savedProfile || {});
						cfg.savedProfile = prof;
						continueWithProfile(prof);
					})
					.catch(function() { continueWithProfile(cfg.savedProfile || {}); });
			});
			return;
		}
		continueWithProfile(cfg.savedProfile || {});
	}

	fab.addEventListener('click', function() { togglePanel(); });
	closeBtn.addEventListener('click', function() { togglePanel(false); });
	var clearBtn = document.getElementById('vv-ai-clear');
	if (clearBtn) clearBtn.addEventListener('click', clearHistory);
	var waHeadBtn = document.getElementById('vv-ai-wa-handoff');
	if (waHeadBtn) waHeadBtn.addEventListener('click', openWhatsAppSummary);
	var hintWrap = document.getElementById('vv-ai-hint');
	var hintOpen = document.getElementById('vv-ai-hint-open');
	var hintClose = document.getElementById('vv-ai-hint-close');
	if (hintOpen) hintOpen.addEventListener('click', function() { togglePanel(true); });
	if (hintClose) hintClose.addEventListener('click', function() { hideHint(true); });
	try {
		if (hintWrap && sessionStorage.getItem('vv_ai_hint_dismissed') !== '1') {
			setTimeout(function() {
				if (panel.hasAttribute('hidden')) {
					var topInterest = (window.VVPersona && typeof window.VVPersona.getTopConcern === 'function') ? window.VVPersona.getTopConcern(2) : '';
					if (hintOpen && topInterest && (!cfg.pageContext || cfg.pageContext.type !== 'product')) {
						var hintMap = {
							pain: 'Joint Pain Relief Guide ✨',
							digest: 'Gas & Digestion Help ✨',
							women: 'Women’s Wellness Tips ✨',
							combo: 'Save 25% on Combos ✨'
						};
						if (hintMap[topInterest]) hintOpen.textContent = hintMap[topInterest];
					}
					hintWrap.removeAttribute('hidden');
					requestAnimationFrame(function() { hintWrap.classList.add('is-visible'); });
				}
			}, 3500);
			if (cfg.pageContext && cfg.pageContext.type === 'product' && hintOpen) {
				setTimeout(function() {
					if (panel.hasAttribute('hidden')) {
						hintOpen.textContent = 'Dosage ya Combo Offer poochhein?';
						hintWrap.removeAttribute('hidden');
						requestAnimationFrame(function() { hintWrap.classList.add('is-visible'); });
					}
				}, 20000);
			}
		}
	} catch (e) {}

	var micBtn = document.getElementById('vv-ai-mic');
	var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
	if (micBtn && SpeechRec) {
		micBtn.removeAttribute('hidden');
		var rec = null;
		var listening = false;
		micBtn.addEventListener('click', function() {
			if (listening && rec) {
				try { rec.stop(); } catch (e) {}
				return;
			}
			rec = new SpeechRec();
			rec.lang = 'hi-IN';
			rec.interimResults = false;
			rec.maxAlternatives = 1;
			listening = true;
			micBtn.classList.add('is-listening');
			var origPh = input.placeholder;
			input.placeholder = 'Sun raha hoon... boliye';
			rec.onresult = function(ev) {
				var txt = ev.results && ev.results[0] && ev.results[0][0] ? ev.results[0][0].transcript : '';
				if (txt) {
					input.value = '';
					handleQuery(txt);
				}
			};
			rec.onerror = function() {};
			rec.onend = function() {
				listening = false;
				micBtn.classList.remove('is-listening');
				input.placeholder = origPh;
			};
			try { rec.start(); } catch (e) { listening = false; micBtn.classList.remove('is-listening'); input.placeholder = origPh; }
		});
	}

	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape' && !panel.hasAttribute('hidden')) togglePanel(false);
	});
	root.querySelectorAll('[data-ai-prompt]').forEach(function(chip) {
		chip.addEventListener('click', function() {
			handleQuery(chip.getAttribute('data-ai-prompt'));
		});
	});
	root.querySelectorAll('[data-ai-orders]').forEach(function(chip) {
		chip.addEventListener('click', function() {
			startOrderStatusFlow();
		});
	});
	var tourTimer = null;
	var tourActiveEl = null;
	var tourInFlight = false;
	var tourToken = 0;
	var tourAbort = null;
	var tourTypingEl = null;

	function stopPageTour() {
		tourToken += 1;
		tourInFlight = false;
		if (tourAbort) {
			try { tourAbort.abort(); } catch (e) {}
			tourAbort = null;
		}
		if (tourTypingEl && tourTypingEl.parentNode) {
			tourTypingEl.remove();
			tourTypingEl = null;
		}
		if (tourTimer) {
			clearTimeout(tourTimer);
			tourTimer = null;
		}
		if (tourActiveEl) {
			tourActiveEl.classList.remove('vv-ai-tour-highlight');
			tourActiveEl = null;
		}
		if (window.speechSynthesis) {
			try { window.speechSynthesis.cancel(); } catch (e) {}
		}
	}

	function speakHinglish(txt) {
		if (!window.speechSynthesis || !txt) return;
		try {
			window.speechSynthesis.cancel();
			var u = new SpeechSynthesisUtterance(txt);
			u.lang = 'hi-IN';
			u.rate = 1.0;
			window.speechSynthesis.speak(u);
		} catch (e) {}
	}

	function collectPageSections() {
		var mainEl = document.querySelector('main') || document.body;
		var candidates = Array.prototype.slice.call(mainEl.querySelectorAll(':scope > section, :scope > div > section, :scope > div'));
		if (!candidates.length) {
			candidates = Array.prototype.slice.call(document.querySelectorAll('main section'));
		}
		var out = [];
		var seen = [];
		candidates.forEach(function(el) {
			if (out.length >= 6) return;
			if (!el || el.closest('#vv-ai-widget, #vv-cart-drawer, #vv-auth-modal') || el.hasAttribute('hidden')) return;
			var rect = el.getBoundingClientRect();
			if (rect.height < 60) return;
			if (seen.some(function(prev) { return prev.contains(el) || el.contains(prev); })) return;
			var hEl = el.querySelector('h1, h2, h3');
			var title = hEl ? (hEl.innerText || hEl.textContent || '').replace(/\s+/g, ' ').trim() : '';
			var txt = (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim();
			if (txt.length < 35) return;
			seen.push(el);
			out.push({
				el: el,
				title: title || ('Section ' + (out.length + 1)),
				text: txt.slice(0, 320)
			});
		});
		return out;
	}

	function startPageTour() {
		if (tourInFlight) return;
		stopPageTour();
		var items = collectPageSections();
		if (!items.length) {
			appendMsg('Is page par scroll karne layak sections nahi mile — par aap mujhse koi bhi sawaal poochh sakte hain!', 'bot', '', '', '', '', '');
			return;
		}
		var myToken = ++tourToken;
		tourInFlight = true;
		tourAbort = (typeof AbortController !== 'undefined') ? new AbortController() : null;

		var typing = document.createElement('div');
		typing.className = 'vv-ai-msg is-bot vv-ai-typing';
		typing.textContent = 'Page padh kar Hinglish me samjha raha hoon...';
		tourTypingEl = typing;
		msgs.appendChild(typing);
		msgs.scrollTop = msgs.scrollHeight;

		var gCfg = window.vanavedaConfig || {};
		var payload = items.map(function(it) { return { title: it.title, text: it.text }; });
		var fd = new FormData();
		fd.append('action', 'vanaveda_ai_explain_sections');
		fd.append('nonce', gCfg.nonce || '');
		fd.append('sections', JSON.stringify(payload));
		fd.append('page_path', (window.location && window.location.pathname) ? window.location.pathname : '/');

		var fetchOpts = { method: 'POST', body: fd, credentials: 'same-origin' };
		if (tourAbort) fetchOpts.signal = tourAbort.signal;

		fetch(gCfg.ajaxUrl || '/wp-admin/admin-ajax.php', fetchOpts)
			.then(function(r) { return r.json(); })
			.then(function(res) {
				if (myToken !== tourToken) return;
				if (typing.parentNode) typing.remove();
				if (tourTypingEl === typing) tourTypingEl = null;
				var explained = (res && res.success && res.data && Array.isArray(res.data.sections)) ? res.data.sections : payload;
				var autoOn = false;

				function renderTourStep(idx) {
					if (tourTimer) { clearTimeout(tourTimer); tourTimer = null; }
					if (idx >= items.length) {
						stopPageTour();
						appendMsg('Poora page tour complete ho gaya! Ab kisi bhi product ko cart me add karwana ho ya order karna ho toh bas bolo.', 'bot', '', '', '', '', '');
						return;
					}
					if (tourActiveEl) tourActiveEl.classList.remove('vv-ai-tour-highlight');
					tourActiveEl = items[idx].el;
					tourActiveEl.classList.add('vv-ai-tour-highlight');
					try { tourActiveEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}

					var summary = (explained[idx] && explained[idx].summary) ? explained[idx].summary : (items[idx].title + ' — ' + items[idx].text.slice(0, 140));
					var wrap = document.createElement('div');
					wrap.className = 'vv-ai-msg is-bot';
					var badge = document.createElement('span');
					badge.className = 'vv-ai-tour-badge';
					badge.textContent = 'Section ' + (idx + 1) + ' / ' + items.length + ' · ' + items[idx].title.slice(0, 32);
					var p = document.createElement('p');
					p.textContent = summary;
					wrap.appendChild(badge);
					wrap.appendChild(p);

					var acts = document.createElement('div');
					acts.className = 'vv-ai-prod-actions';

					var nextBtn = document.createElement('button');
					nextBtn.type = 'button';
					nextBtn.className = 'vv-ai-pbtn is-buy';
					nextBtn.textContent = (idx + 1 < items.length) ? 'Next Section →' : 'Finish Tour ✓';
					nextBtn.addEventListener('click', function() {
						autoOn = false;
						renderTourStep(idx + 1);
					});

					var autoBtn = document.createElement('button');
					autoBtn.type = 'button';
					autoBtn.className = 'vv-ai-pbtn';
					autoBtn.textContent = autoOn ? 'Pause Auto' : 'Auto Tour ▶';
					autoBtn.addEventListener('click', function() {
						autoOn = !autoOn;
						autoBtn.textContent = autoOn ? 'Pause Auto' : 'Auto Tour ▶';
						if (autoOn) {
							tourTimer = setTimeout(function() { renderTourStep(idx + 1); }, 4500);
						} else if (tourTimer) {
							clearTimeout(tourTimer);
							tourTimer = null;
						}
					});

					var voiceBtn = document.createElement('button');
					voiceBtn.type = 'button';
					voiceBtn.className = 'vv-ai-pbtn';
					voiceBtn.textContent = '🔊 Suno';
					voiceBtn.addEventListener('click', function() { speakHinglish(summary); });

					var stopBtn = document.createElement('button');
					stopBtn.type = 'button';
					stopBtn.className = 'vv-ai-pbtn';
					stopBtn.textContent = 'Stop';
					stopBtn.addEventListener('click', function() {
						autoOn = false;
						stopPageTour();
					});

					acts.appendChild(nextBtn);
					acts.appendChild(autoBtn);
					if (window.speechSynthesis) acts.appendChild(voiceBtn);
					acts.appendChild(stopBtn);
					wrap.appendChild(acts);
					msgs.appendChild(wrap);
					msgs.scrollTop = msgs.scrollHeight;

					if (autoOn && idx + 1 < items.length) {
						tourTimer = setTimeout(function() { renderTourStep(idx + 1); }, 5500);
					}
				}

				renderTourStep(0);
			})
			.catch(function(err) {
				if (myToken !== tourToken || (err && err.name === 'AbortError')) return;
				if (typing.parentNode) typing.remove();
				if (tourTypingEl === typing) tourTypingEl = null;
				appendMsg('Page tour start nahi ho paya, par aap kisi bhi section ke baare me poochh sakte hain!', 'bot', '', '', '', '', '');
			})
			.finally(function() {
				if (myToken === tourToken) {
					tourInFlight = false;
					tourAbort = null;
					if (tourTypingEl === typing) tourTypingEl = null;
				}
			});
	}

	function scrollToPageSection(rawTarget) {
		stopPageTour();
		var q = String(rawTarget || '').toLowerCase().trim();
		var aliasMap = [
			{ re: /(blog|article|lekh|post)/, id: 'latest-articles' },
			{ re: /(footer|bottom|neeche|policy|policies)/, id: 'footer', sel: 'footer:not(article footer)' },
			{ re: /(combo|deal|kit)/, id: 'vv-combos' },
			{ re: /(categor|shreni)/, id: 'categories' },
			{ re: /(bestseller|best seller|featured|popular)/, id: 'bestsellers' },
			{ re: /(concern|problem|need)/, id: 'shop-by-concern' },
			{ re: /(review|testimonial|customer|feedback)/, id: 'testimonials' },
			{ re: /(video|reel)/, id: 'official-videos' },
			{ re: /(top|hero|banner|uppar|start)/, id: 'top', sel: '#vv-hero-slider, main, header' }
		];
		var mappedId = q.replace(/^#/, '');
		var el = null;
		for (var i = 0; i < aliasMap.length; i++) {
			if (aliasMap[i].re.test(q) || mappedId === aliasMap[i].id) {
				mappedId = aliasMap[i].id;
				if (aliasMap[i].sel) el = document.querySelector(aliasMap[i].sel);
				if (!el && mappedId !== 'footer' && mappedId !== 'top') el = document.getElementById(mappedId);
				break;
			}
		}
		if (!el && mappedId) {
			el = document.getElementById(mappedId);
		}
		if (!el && q) {
			var secs = Array.prototype.slice.call(document.querySelectorAll('main section, footer'));
			for (var j = 0; j < secs.length; j++) {
				var h = secs[j].querySelector('h1, h2, h3');
				var ht = h ? (h.innerText || h.textContent || '').toLowerCase() : '';
				if (ht && ht.indexOf(q) !== -1) { el = secs[j]; break; }
			}
		}
		if (el) {
			if (mappedId === 'top') {
				window.scrollTo({ top: 0, behavior: 'smooth' });
			} else {
				try { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}
				tourActiveEl = el;
				el.classList.add('vv-ai-tour-highlight');
				setTimeout(function() {
					if (tourActiveEl === el) {
						el.classList.remove('vv-ai-tour-highlight');
						tourActiveEl = null;
					}
				}, 4000);
			}
			return;
		}
		if (cfg.homeUrl && mappedId) {
			try {
				sessionStorage.setItem('vv_ai_reopen', '1');
				sessionStorage.setItem('vv_ai_scroll_target', mappedId);
			} catch (e) {}
			window.location.href = cfg.homeUrl + (mappedId === 'top' ? '' : '#' + mappedId);
		}
	}

	root.querySelectorAll('[data-ai-tour]').forEach(function(chip) {
		chip.addEventListener('click', function() {
			startPageTour();
		});
	});
	root.querySelectorAll('[data-ai-auth]').forEach(function(chip) {
		chip.addEventListener('click', function() {
			startAuthFlow();
		});
	});
	restoreHistory();
	try {
		if (sessionStorage.getItem('vv_ai_reopen') === '1') {
			sessionStorage.removeItem('vv_ai_reopen');
			var pendingScroll = sessionStorage.getItem('vv_ai_scroll_target') || '';
			sessionStorage.removeItem('vv_ai_scroll_target');
			setTimeout(function() {
				togglePanel(true);
				if (pendingScroll) scrollToPageSection(pendingScroll);
			}, 300);
		}
	} catch (e) {}
	form.addEventListener('submit', function(e) {
		e.preventDefault();
		var val = input.value;
		input.value = '';
		handleQuery(val);
	});
})();
</script>
