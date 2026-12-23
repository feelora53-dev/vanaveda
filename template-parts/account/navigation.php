<?php
/**
 * My Account Navigation: Desktop Sticky Sidebar + Mobile Horizontal Strip.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$current_endpoint = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
$wishlist_url     = vanaveda_get_page_url( 'page-templates/template-wishlist.php', 'wishlist' );
$wishlist_count   = vanaveda_get_wishlist_count();
$order_count      = ( is_user_logged_in() && function_exists( 'wc_get_customer_order_count' ) ) ? wc_get_customer_order_count( get_current_user_id() ) : 0;

$items = array(
	array(
		'key'   => 'dashboard',
		'label' => __( 'Dashboard', 'vanaveda' ),
		'icon'  => 'dashboard',
		'url'   => vanaveda_account_url(),
		'active'=> empty( $current_endpoint ) && ! is_page_template( 'page-templates/template-wishlist.php' ),
	),
	array(
		'key'   => 'edit-account',
		'label' => __( 'My Profile', 'vanaveda' ),
		'icon'  => 'person',
		'url'   => vanaveda_account_url( 'edit-account' ),
		'active'=> 'edit-account' === $current_endpoint,
	),
	array(
		'key'   => 'orders',
		'label' => __( 'My Orders', 'vanaveda' ),
		'icon'  => 'package_2',
		'url'   => vanaveda_account_url( 'orders' ),
		'badge' => $order_count,
		'active'=> in_array( $current_endpoint, array( 'orders', 'view-order', 'return-request' ), true ),
	),
	array(
		'key'   => 'edit-address',
		'label' => __( 'Addresses', 'vanaveda' ),
		'icon'  => 'location_on',
		'url'   => vanaveda_account_url( 'edit-address' ),
		'active'=> 'edit-address' === $current_endpoint,
	),
	array(
		'key'   => 'wishlist',
		'label' => __( 'Wishlist', 'vanaveda' ),
		'icon'  => 'favorite',
		'url'   => $wishlist_url,
		'badge' => $wishlist_count,
		'active'=> is_page_template( 'page-templates/template-wishlist.php' ),
	),
	array(
		'key'   => 'customer-logout',
		'label' => __( 'Logout', 'vanaveda' ),
		'icon'  => 'logout',
		'url'   => function_exists( 'wc_logout_url' ) ? wc_logout_url() : wp_logout_url( home_url( '/' ) ),
		'active'=> false,
		'danger'=> true,
	),
);
?>
<!-- Mobile Account Navigation Strip -->
<nav aria-label="<?php esc_attr_e( 'Account navigation', 'vanaveda' ); ?>" class="lg:hidden mb-4 overflow-x-auto vv-scrollbar-none">
	<ul class="flex items-center gap-2 whitespace-nowrap">
		<?php foreach ( $items as $it ) :
			if ( ! empty( $it['danger'] ) ) {
				continue;
			}
			$pill_cls = $it['active']
				? 'inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-full bg-primary text-on-primary font-label text-label-md'
				: 'inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-full bg-surface-container-low border border-outline-variant text-on-surface font-label text-label-md';
			?>
			<li>
				<a href="<?php echo esc_url( $it['url'] ); ?>" class="<?php echo esc_attr( $pill_cls ); ?>" <?php echo $it['active'] ? 'aria-current="page"' : ''; ?>>
					<?php echo vanaveda_icon( $it['icon'], 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $it['label'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>

<!-- Desktop Account Sidebar -->
<aside aria-label="<?php esc_attr_e( 'Account navigation', 'vanaveda' ); ?>" class="hidden lg:block lg:col-span-3 sticky top-32 rounded-lg bg-surface-container-low border border-outline-variant p-3">
	<nav>
		<ul class="flex flex-col gap-1">
			<?php foreach ( $items as $it ) :
				$is_danger = ! empty( $it['danger'] );
				if ( $is_danger ) {
					$cls = 'flex items-center gap-3 min-h-[44px] px-3.5 py-2 rounded text-error hover:bg-error-container font-label text-label-md';
				} elseif ( $it['active'] ) {
					$cls = 'flex items-center justify-between min-h-[44px] px-3.5 py-2 rounded bg-primary text-on-primary font-label text-label-md';
				} else {
					$cls = 'flex items-center justify-between min-h-[44px] px-3.5 py-2 rounded text-on-surface hover:bg-surface-container font-label text-label-md';
				}
				?>
				<li class="<?php echo $is_danger ? 'border-t border-outline-variant mt-2 pt-2' : ''; ?>">
					<a href="<?php echo esc_url( $it['url'] ); ?>" class="<?php echo esc_attr( $cls ); ?>" <?php echo $it['active'] ? 'aria-current="page"' : ''; ?>>
						<span class="inline-flex items-center gap-3">
							<?php echo vanaveda_icon( $it['icon'], 'text-[20px] ' . ( $it['active'] || $is_danger ? '' : 'text-on-surface-variant' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php echo esc_html( $it['label'] ); ?></span>
						</span>
						<?php if ( isset( $it['badge'] ) ) : ?>
							<span class="px-2 py-0.5 rounded-full <?php echo $it['active'] ? 'bg-surface-container-low text-primary' : 'bg-surface-container text-primary'; ?> font-label text-label-sm tabular-nums"><?php echo esc_html( $it['badge'] ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
</aside>
