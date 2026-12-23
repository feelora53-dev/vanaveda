<?php
/**
 * Side Shopping Bag drawer shell.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'WC' ) ) {
	return;
}
?>
<div id="vv-cart-drawer" class="vv-cd" hidden aria-hidden="true">
	<div class="vv-cd-overlay" data-vv-cd-close aria-hidden="true"></div>
	<aside id="vv-cart-drawer-panel" class="vv-cd-panel" role="dialog" aria-modal="true" aria-labelledby="vv-cd-title" tabindex="-1">
		<?php echo vanaveda_cart_drawer_inner_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</aside>
</div>
