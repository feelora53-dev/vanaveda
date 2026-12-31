<?php
/**
 * WooCommerce Minimalist My Account Dashboard Template.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$user         = wp_get_current_user();
$orders       = function_exists( 'wc_get_orders' ) ? wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => 2 ) ) : array();
$total_orders = function_exists( 'wc_get_customer_order_count' ) ? wc_get_customer_order_count( $user->ID ) : 0;
$addresses    = vanaveda_get_saved_addresses( $user->ID );
$wishlist_ids = vanaveda_get_wishlist_ids();

$bill_name = trim( get_user_meta( $user->ID, 'billing_first_name', true ) . ' ' . get_user_meta( $user->ID, 'billing_last_name', true ) );
$wp_name   = trim( $user->first_name . ' ' . $user->last_name );
$raw_phone = preg_replace( '/\D+/', '', (string) get_user_meta( $user->ID, 'billing_phone', true ) );
$mob10     = strlen( $raw_phone ) >= 10 ? substr( $raw_phone, -10 ) : '';
$friendly_name = '' !== $wp_name ? $wp_name : ( '' !== $bill_name ? $bill_name : $user->display_name );
if ( 0 === strpos( $friendly_name, 'vv_' ) || '' === trim( $friendly_name ) ) {
	$friendly_name = $mob10 ? ( '+91 ' . $mob10 ) : __( 'Valued Customer', 'vanaveda' );
}
$is_synth_email   = false !== strpos( (string) $user->user_email, '@phone.namoayurveda.local' );
$friendly_contact = ( ! $is_synth_email && '' !== $user->user_email ) ? $user->user_email : ( $mob10 ? ( '+91 ' . $mob10 ) : '' );
?>
<div class="flex flex-col gap-8">
	<!-- Welcome Header -->
	<section class="pb-6 border-b border-outline-variant flex flex-col sm:flex-row sm:items-end justify-between gap-4">
		<div>
			<span class="vv-min-eyebrow"><?php esc_html_e( 'Account', 'vanaveda' ); ?></span>
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1">
				<?php echo esc_html( sprintf( __( 'Welcome, %s', 'vanaveda' ), $friendly_name ) ); ?>
			</h1>
			<?php if ( '' !== $friendly_contact ) : ?>
				<p class="font-body text-body-md text-on-surface-variant mt-1"><?php echo esc_html( $friendly_contact ); ?></p>
			<?php endif; ?>
		</div>
		<a href="<?php echo esc_url( vanaveda_account_url( 'edit-account' ) ); ?>" class="vv-min-btn vv-min-btn-outline w-fit">
			<span><?php esc_html_e( 'Edit Profile', 'vanaveda' ); ?></span>
		</a>
	</section>

	<!-- Clean Overview Stats -->
	<div class="grid grid-cols-3 gap-6 pb-6 border-b border-outline-variant">
		<div>
			<span class="font-body text-label-sm text-on-surface-variant block"><?php esc_html_e( 'Total Orders', 'vanaveda' ); ?></span>
			<span class="font-headline text-headline-md text-on-surface tabular-nums"><?php echo esc_html( $total_orders ); ?></span>
		</div>
		<div>
			<span class="font-body text-label-sm text-on-surface-variant block"><?php esc_html_e( 'Saved Addresses', 'vanaveda' ); ?></span>
			<span class="font-headline text-headline-md text-on-surface tabular-nums"><?php echo esc_html( count( $addresses ) ); ?></span>
		</div>
		<div>
			<span class="font-body text-label-sm text-on-surface-variant block"><?php esc_html_e( 'Wishlist Items', 'vanaveda' ); ?></span>
			<span class="font-headline text-headline-md text-on-surface tabular-nums"><?php echo esc_html( count( $wishlist_ids ) ); ?></span>
		</div>
	</div>

	<!-- Recent Orders -->
	<section class="pb-6 border-b border-outline-variant flex flex-col gap-4">
		<div class="flex items-center justify-between">
			<h2 class="font-headline text-headline-sm text-on-surface"><?php esc_html_e( 'Recent Orders', 'vanaveda' ); ?></h2>
			<a href="<?php echo esc_url( vanaveda_account_url( 'orders' ) ); ?>" class="vv-min-link"><?php esc_html_e( 'View All', 'vanaveda' ); ?></a>
		</div>
		<?php if ( ! empty( $orders ) ) : ?>
			<div class="divide-y divide-outline-variant">
				<?php foreach ( $orders as $ord ) : ?>
					<div class="py-4 flex flex-wrap items-center justify-between gap-4">
						<div>
							<p class="font-title text-title-sm text-on-surface tabular-nums"><?php echo esc_html( '#' . $ord->get_order_number() ); ?></p>
							<span class="font-body text-label-sm text-on-surface-variant"><?php echo esc_html( wc_format_datetime( $ord->get_date_created() ) ); ?></span>
						</div>
						<div class="flex items-center gap-4">
							<span class="font-body text-label-sm text-primary"><?php echo esc_html( wc_get_order_status_name( $ord->get_status() ) ); ?></span>
							<span class="font-title text-title-sm text-on-surface tabular-nums"><?php echo wp_kses_post( $ord->get_formatted_order_total() ); ?></span>
							<a href="<?php echo esc_url( $ord->get_view_order_url() ); ?>" class="vv-min-link"><?php esc_html_e( 'Details', 'vanaveda' ); ?></a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'You have not placed any orders yet.', 'vanaveda' ); ?></p>
		<?php endif; ?>
	</section>

	<!-- Saved Addresses & Support -->
	<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
		<section class="flex flex-col gap-2">
			<span class="vv-min-eyebrow"><?php esc_html_e( 'Address Book', 'vanaveda' ); ?></span>
			<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'Primary Address', 'vanaveda' ); ?></h2>
			<?php if ( ! empty( $addresses ) ) : $primary = $addresses[0]; ?>
				<p class="font-title text-title-sm text-on-surface"><?php echo esc_html( $primary['name'] ); ?></p>
				<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( trim( $primary['address'] . ', ' . $primary['city'] . ', ' . $primary['state'] . ' ' . $primary['postcode'] ) ); ?></p>
			<?php else : ?>
				<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'No saved addresses yet.', 'vanaveda' ); ?></p>
			<?php endif; ?>
			<a href="<?php echo esc_url( vanaveda_account_url( 'edit-address' ) ); ?>" class="vv-min-link w-fit mt-1"><?php esc_html_e( 'Manage Addresses →', 'vanaveda' ); ?></a>
		</section>

		<section class="flex flex-col gap-2">
			<span class="vv-min-eyebrow"><?php esc_html_e( 'Support', 'vanaveda' ); ?></span>
			<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'Customer Desk', 'vanaveda' ); ?></h2>
			<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( vanaveda_setting( 'support_email', 'ayurveda_yoga@hotmail.com' ) . ' · ' . vanaveda_setting( 'support_phone', '+91 80475 19539' ) ); ?></p>
			<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" class="vv-min-link vv-wa-link w-fit mt-1" target="_blank" rel="noopener"><?php echo vanaveda_whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Chat on WhatsApp', 'vanaveda' ); ?></a>
		</section>
	</div>
</div>
<?php