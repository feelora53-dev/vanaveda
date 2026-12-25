<?php
/**
 * WooCommerce My Orders List Template (Search, Status Filter & Empty State).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$has_orders = ! empty( $customer_orders->orders );
$track_url  = vanaveda_get_page_url( 'page-templates/template-track-order.php', 'track-order' );
?>
<div class="flex flex-col gap-6">
	<div class="flex flex-wrap items-center justify-between gap-4">
		<div>
			<h1 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface"><?php esc_html_e( 'My Orders', 'vanaveda' ); ?></h1>
			<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'View past orders, track shipments, or request a cancellation/return.', 'vanaveda' ); ?></p>
		</div>
		<div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
			<input id="vv-orders-search" type="search" placeholder="<?php esc_attr_e( 'Search order # or item...', 'vanaveda' ); ?>" class="vv-min-input flex-1 sm:w-56">
			<select id="vv-orders-status-filter" aria-label="<?php esc_attr_e( 'Filter by status', 'vanaveda' ); ?>" class="vv-min-input">
				<option value="all"><?php esc_html_e( 'All Statuses', 'vanaveda' ); ?></option>
				<option value="pending"><?php esc_html_e( 'Pending', 'vanaveda' ); ?></option>
				<option value="processing"><?php esc_html_e( 'Processing', 'vanaveda' ); ?></option>
				<option value="completed"><?php esc_html_e( 'Delivered', 'vanaveda' ); ?></option>
				<option value="cancelled"><?php esc_html_e( 'Cancelled', 'vanaveda' ); ?></option>
			</select>
		</div>
	</div>

	<?php if ( $has_orders ) : ?>
		<div id="vv-orders-list" class="divide-y divide-outline-variant border-t border-b border-outline-variant">
			<?php foreach ( $customer_orders->orders as $customer_order ) :
				$order      = wc_get_order( $customer_order );
				$items      = $order->get_items();
				$first_item = reset( $items );
				$first_prod = $first_item ? $first_item->get_product() : null;
				$img_url    = $first_prod ? vanaveda_product_image_url( $first_prod, 'vanaveda-thumb' ) : vanaveda_placeholder_img_url( 'vanaveda-thumb' );
				$item_count = $order->get_item_count();
				$extra      = $item_count > 1 ? sprintf( __( ' + %d more', 'vanaveda' ), $item_count - 1 ) : '';
				$title      = ( $first_item ? $first_item->get_name() : __( 'Order Items', 'vanaveda' ) ) . $extra;
				$status     = $order->get_status();
				?>
				<article data-order-card data-status="<?php echo esc_attr( $status ); ?>" class="py-5 flex flex-col gap-4">
					<div class="flex flex-wrap items-center justify-between gap-3">
						<div class="flex items-center gap-3">
							<span class="font-label text-label-md text-on-surface tabular-nums"><?php echo esc_html( sprintf( __( 'Order #%s', 'vanaveda' ), $order->get_order_number() ) ); ?></span>
							<span class="font-label text-label-sm text-on-surface-variant"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
						</div>
						<span class="px-2.5 py-0.5 rounded-full bg-surface-container text-primary font-label text-label-sm"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></span>
					</div>

					<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
						<div class="flex items-center gap-4">
							<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" class="w-16 h-16 rounded object-contain bg-white p-1 border border-outline-variant/40 shrink-0">
							<div>
								<h2 class="font-title text-title-md text-on-surface"><?php echo esc_html( $title ); ?></h2>
								<span class="font-title text-title-sm text-primary tabular-nums"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
							</div>
						</div>

						<div class="flex flex-wrap items-center gap-2.5">
							<button type="button" data-vv-reorder="<?php echo esc_attr( $order->get_id() ); ?>" class="vv-min-btn vv-min-btn-primary"><?php esc_html_e( 'Reorder', 'vanaveda' ); ?></button>
							<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="vv-min-btn vv-min-btn-outline"><?php esc_html_e( 'View Details', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( add_query_arg( array( 'order_id' => $order->get_order_number(), 'email' => $order->get_billing_email() ), $track_url ) ); ?>" class="vv-min-btn vv-min-btn-outline"><?php esc_html_e( 'Track', 'vanaveda' ); ?></a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<div id="orders-empty" hidden class="py-10 text-center border-b border-outline-variant">
			<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'No Orders Found', 'vanaveda' ); ?></h2>
			<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Try clearing your search or status filter.', 'vanaveda' ); ?></p>
		</div>
	<?php else : ?>
		<?php
		get_template_part(
			'template-parts/components/empty-state',
			null,
			array(
				'icon'        => 'package_2',
				'title'       => __( 'No Orders Found', 'vanaveda' ),
				'description' => __( 'You have not placed an order yet. Browse our Ayurvedic formulations to get started.', 'vanaveda' ),
				'cta_label'   => __( 'Browse Products', 'vanaveda' ),
				'cta_url'     => vanaveda_shop_url(),
			)
		);
		?>
	<?php endif; ?>
</div>
<?php
