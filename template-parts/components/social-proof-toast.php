<?php
/**
 * Real-Orders Live Social Proof Toast (Privacy-safe: First Name + City + Product).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_orders' ) || is_cart() || is_checkout() || is_account_page() ) {
	return;
}

$proofs = get_transient( 'vv_recent_order_proofs_v1' );
if ( false === $proofs ) {
	$proofs = array();
	$orders = wc_get_orders(
		array(
			'limit'   => 8,
			'status'  => array( 'processing', 'completed', 'on-hold' ),
			'orderby' => 'date',
			'order'   => 'DESC',
		)
	);

	foreach ( $orders as $ord ) {
		if ( ! $ord instanceof WC_Order ) {
			continue;
		}
		$items = $ord->get_items();
		$first = reset( $items );
		if ( ! $first ) {
			continue;
		}
		$prod = $first->get_product();
		if ( ! $prod ) {
			continue;
		}
		$fname = trim( (string) $ord->get_billing_first_name() );
		if ( '' === $fname || 0 === strpos( $fname, 'vv_' ) ) {
			$fname = __( 'A customer', 'vanaveda' );
		}
		$city = trim( (string) $ord->get_billing_city() );
		$ts   = $ord->get_date_created() ? $ord->get_date_created()->getTimestamp() : current_time( 'timestamp' );
		$ago  = sprintf( __( '%s ago', 'vanaveda' ), human_time_diff( $ts, current_time( 'timestamp' ) ) );

		$proofs[] = array(
			'who'     => $city ? sprintf( '%s from %s', $fname, $city ) : $fname,
			'product' => $prod->get_name(),
			'url'     => get_permalink( $prod->get_id() ),
			'image'   => vanaveda_product_image_url( $prod, 'vanaveda-thumb' ),
			'ago'     => $ago,
		);
	}
	set_transient( 'vv_recent_order_proofs_v1', $proofs, 5 * MINUTE_IN_SECONDS );
}

if ( empty( $proofs ) ) {
	return;
}
?>
<div id="vv-proof-toast" class="vv-proof-toast" hidden role="status" aria-live="polite">
	<a id="vv-proof-link" href="#" class="vv-proof-inner">
		<img id="vv-proof-img" src="" alt="" class="vv-proof-img">
		<div class="vv-proof-copy">
			<p id="vv-proof-who" class="vv-proof-who"></p>
			<p id="vv-proof-prod" class="vv-proof-prod"></p>
			<p id="vv-proof-ago" class="vv-proof-ago"></p>
		</div>
	</a>
	<button type="button" id="vv-proof-close" class="vv-proof-close" aria-label="<?php esc_attr_e( 'Dismiss notification', 'vanaveda' ); ?>">&times;</button>
</div>
<script>
(function(){
	var data = <?php echo wp_json_encode( $proofs ); ?>;
	var toast = document.getElementById('vv-proof-toast');
	if (!toast || !Array.isArray(data) || !data.length) return;
	try { if (window.sessionStorage.getItem('vv_proof_closed') === '1') return; } catch (e) {}

	var linkEl = document.getElementById('vv-proof-link');
	var imgEl  = document.getElementById('vv-proof-img');
	var whoEl  = document.getElementById('vv-proof-who');
	var prodEl = document.getElementById('vv-proof-prod');
	var agoEl  = document.getElementById('vv-proof-ago');
	var closeEl = document.getElementById('vv-proof-close');
	var idx = 0;
	var hideTimer = null;

	function showNext() {
		if (document.querySelector('#vv-cart-drawer:not([hidden]), #vv-cm-modal:not([hidden]), #vv-auth-modal:not([hidden]), #vv-ai-panel:not([hidden])')) {
			window.setTimeout(showNext, 8000);
			return;
		}
		var item = data[idx % data.length];
		idx += 1;
		if (linkEl) linkEl.href = item.url || '#';
		if (imgEl) { imgEl.src = item.image || ''; imgEl.alt = item.product || ''; }
		if (whoEl) whoEl.textContent = item.who || '';
		if (prodEl) prodEl.textContent = 'Ordered ' + (item.product || '');
		if (agoEl) agoEl.textContent = (item.ago || 'Recently') + ' · Verified ✓';

		toast.hidden = false;
		window.requestAnimationFrame(function(){ toast.classList.add('is-visible'); });
		window.clearTimeout(hideTimer);
		hideTimer = window.setTimeout(function(){
			toast.classList.remove('is-visible');
			window.setTimeout(function(){ toast.hidden = true; }, 280);
		}, 5500);
	}

	if (closeEl) {
		closeEl.addEventListener('click', function(){
			window.clearTimeout(hideTimer);
			toast.classList.remove('is-visible');
			toast.hidden = true;
			try { window.sessionStorage.setItem('vv_proof_closed', '1'); } catch (e) {}
		});
	}

	window.setTimeout(function(){
		showNext();
		window.setInterval(showNext, 24000);
	}, 8000);
})();
</script>
