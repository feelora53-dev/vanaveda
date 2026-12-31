<?php
/**
 * Template Name: Track Order (Minimalist)
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$order_num   = '';
$email_val   = '';
$order       = null;
$lookup_err  = '';
$is_post     = ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) );
$is_auth_get = ( ! $is_post && is_user_logged_in() && isset( $_GET['order_id'] ) );

if ( ( $is_post || $is_auth_get ) && function_exists( 'nocache_headers' ) ) {
	nocache_headers();
}

if ( $is_post ) {
	$order_num = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
	$email_val = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

	if ( ! isset( $_POST['vv_track_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vv_track_nonce'] ) ), 'vanaveda_track_order' ) ) {
		status_header( 403 );
		$lookup_err = __( 'Security verification failed. Please reload and try again.', 'vanaveda' );
	} elseif ( ! function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		status_header( 503 );
		$lookup_err = __( 'Order tracking is temporarily unavailable. Please try again shortly.', 'vanaveda' );
	} elseif ( vanaveda_enforce_rate_limit( 'track_order', 10, 5 * MINUTE_IN_SECONDS, true ) > 0 ) {
		status_header( 429 );
		$lookup_err = __( 'Too many tracking requests. Please wait a few minutes and try again.', 'vanaveda' );
	} elseif ( $order_num && is_email( $email_val ) && function_exists( 'wc_get_order' ) ) {
		$clean_num = ltrim( trim( $order_num ), '#' );
		$candidate = wc_get_order( absint( $clean_num ) );
		if ( ! $candidate && function_exists( 'wc_get_orders' ) ) {
			$by_meta   = wc_get_orders( array( 'meta_key' => '_vv_order_number', 'meta_value' => $clean_num, 'limit' => 1 ) );
			$candidate = ! empty( $by_meta ) ? $by_meta[0] : false;
		}
		if ( $candidate && 0 === strcasecmp( $candidate->get_billing_email(), $email_val ) ) {
			$order = $candidate;
		} else {
			$lookup_err = __( 'No matching order found for that Order ID and billing email.', 'vanaveda' );
		}
	} else {
		$lookup_err = __( 'No matching order found for that Order ID and billing email.', 'vanaveda' );
	}
} elseif ( $is_auth_get && function_exists( 'wc_get_order' ) ) {
	if ( ! function_exists( 'vanaveda_enforce_rate_limit' ) ) {
		status_header( 503 );
		$lookup_err = __( 'Order tracking is temporarily unavailable. Please try again shortly.', 'vanaveda' );
	} elseif ( vanaveda_enforce_rate_limit( 'track_order_auth', 30, 5 * MINUTE_IN_SECONDS, true ) > 0 ) {
		status_header( 429 );
		$lookup_err = __( 'Too many tracking requests. Please wait a few minutes and try again.', 'vanaveda' );
	} else {
		$order_num = sanitize_text_field( wp_unslash( $_GET['order_id'] ) );
		$clean_num = ltrim( $order_num, '#' );
		$candidate = wc_get_order( absint( $clean_num ) );
		if ( $candidate && (int) $candidate->get_customer_id() === get_current_user_id() ) {
			$order = $candidate;
		} else {
			$lookup_err = __( 'No matching order found for that Order ID and billing email.', 'vanaveda' );
		}
	}
}

get_header();
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="py-8 lg:py-10 border-b border-outline-variant">
		<div class="vv-min-container flex flex-col gap-6">
			<div>
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Order Status', 'vanaveda' ); ?></span>
				<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1"><?php esc_html_e( 'Track Your Order', 'vanaveda' ); ?></h1>
				<p class="font-body text-body-md text-on-surface-variant mt-1"><?php esc_html_e( 'Enter your Order ID and billing email to check live status.', 'vanaveda' ); ?></p>
			</div>

			<form method="post" action="<?php echo esc_url( get_permalink() ); ?>" class="grid grid-cols-1 sm:grid-cols-12 gap-3 max-w-3xl">
				<?php wp_nonce_field( 'vanaveda_track_order', 'vv_track_nonce' ); ?>
				<input type="text" name="order_id" required value="<?php echo esc_attr( $order_num ); ?>" placeholder="<?php esc_attr_e( 'Order ID (e.g. 58429117)', 'vanaveda' ); ?>" class="vv-min-input sm:col-span-4 h-11">
				<input type="email" name="email" required value="<?php echo esc_attr( $email_val ); ?>" placeholder="<?php esc_attr_e( 'Billing email address', 'vanaveda' ); ?>" class="vv-min-input sm:col-span-5 h-11">
				<button type="submit" class="vv-min-btn vv-min-btn-primary sm:col-span-3 justify-center"><?php esc_html_e( 'Track Order', 'vanaveda' ); ?></button>
			</form>

			<?php if ( $lookup_err ) : ?>
				<p role="alert" class="font-body text-body-md text-error"><?php echo esc_html( $lookup_err ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $order ) :
		$status   = $order->get_status();
		$has_awb  = ! empty( $order->get_meta( '_vv_tracking_number' ) );
		$timeline = array(
			array( __( 'Order placed', 'vanaveda' ), true ),
			array( __( 'Order confirmed', 'vanaveda' ), ! in_array( $status, array( 'pending', 'failed', 'cancelled' ), true ) ),
			array( __( 'Packed', 'vanaveda' ), in_array( $status, array( 'processing', 'completed' ), true ) ),
			array( __( 'Shipped', 'vanaveda' ), $has_awb || 'completed' === $status ),
			array( __( 'Out for delivery', 'vanaveda' ), 'completed' === $status ),
			array( __( 'Delivered', 'vanaveda' ), 'completed' === $status ),
		);
		?>
		<section class="vv-min-section">
			<div class="vv-min-container flex flex-col gap-10">
				<div class="pb-8 border-b border-outline-variant flex flex-col gap-6">
					<div class="flex flex-wrap items-center justify-between gap-4">
						<div>
							<span class="vv-min-eyebrow"><?php echo esc_html( sprintf( __( 'Order #%s', 'vanaveda' ), $order->get_order_number() ) ); ?></span>
							<h2 class="font-headline text-headline-sm text-on-surface mt-1"><?php echo esc_html( function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status ) : ucfirst( $status ) ); ?></h2>
						</div>
						<div class="text-left sm:text-right">
							<span class="font-body text-label-sm text-on-surface-variant block"><?php esc_html_e( 'Courier & Tracking', 'vanaveda' ); ?></span>
							<span class="font-body text-body-md text-primary tabular-nums"><?php echo esc_html( ( $order->get_meta( '_vv_courier_name' ) ?: __( 'Standard Carrier', 'vanaveda' ) ) . ' · ' . ( $order->get_meta( '_vv_tracking_number' ) ?: __( 'Pending Dispatch', 'vanaveda' ) ) ); ?></span>
						</div>
					</div>

					<ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
						<?php foreach ( $timeline as $step ) : ?>
							<li class="flex lg:flex-col items-center lg:items-start gap-2.5 border-l-2 lg:border-l-0 lg:border-t-2 <?php echo $step[1] ? 'border-primary' : 'border-outline-variant'; ?> pl-3 lg:pl-0 lg:pt-3">
								<span class="inline-flex items-center gap-1.5 <?php echo $step[1] ? 'text-primary' : 'text-on-surface-variant'; ?>">
									<?php echo vanaveda_icon( $step[1] ? 'check_circle' : 'schedule', 'text-[17px]', $step[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span class="font-body text-label-md"><?php echo esc_html( $step[0] ); ?></span>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>

				<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
					<div class="lg:col-span-7">
						<h2 class="font-title text-title-lg text-on-surface mb-3"><?php esc_html_e( 'Items', 'vanaveda' ); ?></h2>
						<div class="divide-y divide-outline-variant">
							<?php foreach ( $order->get_items() as $item ) : ?>
								<div class="py-3.5 flex justify-between gap-4">
									<span class="font-body text-body-md text-on-surface"><?php echo esc_html( $item->get_name() . ' × ' . $item->get_quantity() ); ?></span>
									<span class="font-body text-label-md text-on-surface tabular-nums"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="lg:col-span-5 flex flex-col gap-2">
						<h2 class="font-title text-title-lg text-on-surface"><?php esc_html_e( 'Delivery Address', 'vanaveda' ); ?></h2>
						<div class="font-body text-body-md text-on-surface-variant"><?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ); ?></div>
					</div>
				</div>
			</div>
		</section>
	<?php else : ?>
		<section class="py-10 lg:py-12 bg-surface-container-low">
			<div class="vv-min-container">
				<div class="grid grid-cols-1 md:grid-cols-3 gap-5">
					<div class="rounded-2xl bg-white border border-outline-variant p-6 flex flex-col gap-2">
						<span class="font-body text-label-sm font-bold text-primary uppercase tracking-wider"><?php esc_html_e( 'Step 01', 'vanaveda' ); ?></span>
						<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Find Your Order ID', 'vanaveda' ); ?></h2>
						<p class="font-body text-body-sm text-on-surface-variant leading-relaxed"><?php esc_html_e( 'Check your order confirmation email or SMS for your numeric Order ID (for example: 1042) and enter the same billing email.', 'vanaveda' ); ?></p>
					</div>
					<div class="rounded-2xl bg-white border border-outline-variant p-6 flex flex-col gap-2">
						<span class="font-body text-label-sm font-bold text-primary uppercase tracking-wider"><?php esc_html_e( 'Step 02', 'vanaveda' ); ?></span>
						<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Dispatch in 24–48 Hours', 'vanaveda' ); ?></h2>
						<p class="font-body text-body-sm text-on-surface-variant leading-relaxed"><?php esc_html_e( 'Orders are packed fresh at our Hanumangarh facility and typically delivered in 3–7 business days across India.', 'vanaveda' ); ?></p>
					</div>
					<div class="rounded-2xl bg-white border border-outline-variant p-6 flex flex-col gap-2.5">
						<span class="font-body text-label-sm font-bold text-primary uppercase tracking-wider"><?php esc_html_e( 'Need Help?', 'vanaveda' ); ?></span>
						<h2 class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Quick Order Support', 'vanaveda' ); ?></h2>
						<p class="font-body text-body-sm text-on-surface-variant leading-relaxed"><?php esc_html_e( 'Can’t find your Order ID or need a delivery update? Reach our team directly.', 'vanaveda' ); ?></p>
						<div class="flex flex-wrap items-center gap-4 pt-1">
							<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" target="_blank" rel="noopener" class="vv-min-link vv-wa-link">
								<?php echo vanaveda_whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'WhatsApp Support', 'vanaveda' ); ?></span>
							</a>
							<a href="<?php echo esc_url( vanaveda_account_url() ); ?>" class="vv-min-link"><?php esc_html_e( 'My Orders →', 'vanaveda' ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php get_footer();