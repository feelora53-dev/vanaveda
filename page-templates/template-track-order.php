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
		$clean_num = ltrim( trim( $order_num ), '#' );
		$candidate = wc_get_order( absint( $clean_num ) );
		if ( ! $candidate && function_exists( 'wc_get_orders' ) ) {
			$by_meta   = wc_get_orders( array( 'meta_key' => '_vv_order_number', 'meta_value' => $clean_num, 'limit' => 1 ) );
			$candidate = ! empty( $by_meta ) ? $by_meta[0] : false;
		}
		if ( $candidate && (int) $candidate->get_customer_id() === get_current_user_id() ) {
			$order     = $candidate;
			$order_num = $order->get_order_number();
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
		$status      = $order->get_status();
		$courier     = trim( (string) $order->get_meta( '_vv_courier_name' ) );
		$awb         = trim( (string) $order->get_meta( '_vv_tracking_number' ) );
		$has_awb     = '' !== $awb;
		$cur_loc     = trim( (string) $order->get_meta( '_vv_current_location' ) );
		$ship_stage  = (string) $order->get_meta( '_vv_ship_stage' );
		$exp_raw     = trim( (string) $order->get_meta( '_vv_expected_delivery' ) );
		$logs_raw    = trim( (string) $order->get_meta( '_vv_tracking_logs' ) );
		$date_created = $order->get_date_created();
		$placed_str   = $date_created ? $date_created->date_i18n( 'd M Y, h:i A' ) : '';
		$dest_city    = trim( $order->get_shipping_city() . ( $order->get_shipping_state() ? ', ' . $order->get_shipping_state() : '' ) );
		if ( '' === $dest_city ) {
			$dest_city = trim( $order->get_billing_city() . ( $order->get_billing_state() ? ', ' . $order->get_billing_state() : '' ) );
		}

		// Expected delivery date (stored date or order_date + 4 days).
		$exp_ts = '' !== $exp_raw ? strtotime( $exp_raw ) : ( $date_created ? ( $date_created->getTimestamp() + 4 * DAY_IN_SECONDS ) : ( time() + 4 * DAY_IN_SECONDS ) );
		$exp_display = $exp_ts ? wp_date( 'D, d M Y', $exp_ts ) : '';

		// Resolve effective stage index (0=Placed, 1=Confirmed, 2=Packed, 3=Shipped, 4=In Transit, 5=Out for Delivery, 6=Delivered).
		$stage_idx = 0;
		if ( 'completed' === $status || 'delivered' === $ship_stage ) {
			$stage_idx = 6;
		} elseif ( 'out_for_delivery' === $ship_stage ) {
			$stage_idx = 5;
		} elseif ( 'in_transit' === $ship_stage || ( '' !== $cur_loc && $has_awb ) ) {
			$stage_idx = 4;
		} elseif ( 'shipped' === $ship_stage || $has_awb ) {
			$stage_idx = 3;
		} elseif ( 'packed' === $ship_stage || 'processing' === $status ) {
			$stage_idx = 2;
		} elseif ( ! in_array( $status, array( 'pending', 'failed', 'cancelled' ), true ) ) {
			$stage_idx = 1;
		}

		$stage_titles = array(
			0 => __( 'Order Placed', 'vanaveda' ),
			1 => __( 'Order Confirmed', 'vanaveda' ),
			2 => __( 'Packed at Warehouse', 'vanaveda' ),
			3 => __( 'Shipped', 'vanaveda' ),
			4 => __( 'In Transit', 'vanaveda' ),
			5 => __( 'Out for Delivery', 'vanaveda' ),
			6 => __( 'Delivered', 'vanaveda' ),
		);
		$headline_status = in_array( $status, array( 'cancelled', 'failed', 'refunded' ), true )
			? wc_get_order_status_name( $status )
			: ( $stage_titles[ $stage_idx ] ?? wc_get_order_status_name( $status ) );

		// External courier tracking URL helper.
		$courier_url = '';
		if ( $has_awb ) {
			$cl = strtolower( $courier );
			$ewb = rawurlencode( $awb );
			if ( false !== strpos( $cl, 'delhivery' ) ) {
				$courier_url = 'https://www.delhivery.com/track/package/' . $ewb;
			} elseif ( false !== strpos( $cl, 'blue' ) ) {
				$courier_url = 'https://www.bluedart.com/tracking?trackFor=0&trackNo=' . $ewb;
			} elseif ( false !== strpos( $cl, 'dtdc' ) ) {
				$courier_url = 'https://www.dtdc.in/tracking.asp?strCnno=' . $ewb;
			} elseif ( false !== strpos( $cl, 'shiprocket' ) ) {
				$courier_url = 'https://shiprocket.co/tracking/' . $ewb;
			} elseif ( false !== strpos( $cl, 'xpress' ) ) {
				$courier_url = 'https://www.xpressbees.com/track?awb=' . $ewb;
			} elseif ( false !== strpos( $cl, 'india post' ) ) {
				$courier_url = 'https://www.indiapost.gov.in/_layouts/15/dop.portal.tracking/trackconsignment.aspx';
			}
		}

		// Parse admin hub logs ("31 Dec, 02:55 PM | Jaipur Hub | Reached Jaipur sorting facility").
		$hub_logs = array();
		if ( '' !== $logs_raw ) {
			foreach ( explode( "\n", $logs_raw ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				$parts      = array_map( 'trim', explode( '|', $line ) );
				$hub_logs[] = array(
					'time' => $parts[0] ?? '',
					'loc'  => $parts[1] ?? '',
					'msg'  => $parts[2] ?? ( $parts[1] ?? $line ),
				);
			}
		}

		$timeline = array(
			array(
				'title' => __( 'Order Placed', 'vanaveda' ),
				'sub'   => $placed_str ? sprintf( __( 'Order #%1$s received on %2$s', 'vanaveda' ), $order->get_order_number(), $placed_str ) : __( 'Order received by Namo Ayurveda', 'vanaveda' ),
				'done'  => true,
				'curr'  => ( 0 === $stage_idx ),
			),
			array(
				'title' => __( 'Packed & Ready for Dispatch', 'vanaveda' ),
				'sub'   => __( 'Hanumangarh Warehouse, Rajasthan · Quality checked & packed', 'vanaveda' ),
				'done'  => ( $stage_idx >= 2 ),
				'curr'  => ( 1 === $stage_idx || 2 === $stage_idx ),
			),
			array(
				'title' => __( 'Shipped', 'vanaveda' ),
				'sub'   => $has_awb
					? sprintf( __( 'Picked up by %1$s · AWB %2$s', 'vanaveda' ), $courier ?: __( 'Courier Partner', 'vanaveda' ), $awb )
					: __( 'Waiting for courier pickup', 'vanaveda' ),
				'done'  => ( $stage_idx >= 3 ),
				'curr'  => ( 3 === $stage_idx ),
			),
			array(
				'title' => $cur_loc ? sprintf( __( 'In Transit · %s', 'vanaveda' ), $cur_loc ) : __( 'In Transit', 'vanaveda' ),
				'sub'   => $cur_loc
					? sprintf( __( 'Currently at %s', 'vanaveda' ), $cur_loc )
					: ( $stage_idx >= 3 ? __( 'Moving towards destination city hub', 'vanaveda' ) : __( 'Parcel will move through transit hubs after dispatch', 'vanaveda' ) ),
				'done'  => ( $stage_idx >= 4 ),
				'curr'  => ( 4 === $stage_idx ),
				'logs'  => $hub_logs,
			),
			array(
				'title' => __( 'Out for Delivery', 'vanaveda' ),
				'sub'   => $dest_city
					? sprintf( __( 'Local delivery agent in %s', 'vanaveda' ), $dest_city )
					: __( 'Courier delivery executive on the way', 'vanaveda' ),
				'done'  => ( $stage_idx >= 5 ),
				'curr'  => ( 5 === $stage_idx ),
			),
			array(
				'title' => $stage_idx >= 6 ? __( 'Delivered', 'vanaveda' ) : ( $exp_display ? sprintf( __( 'Expected Delivery by %s', 'vanaveda' ), $exp_display ) : __( 'Delivered', 'vanaveda' ) ),
				'sub'   => $stage_idx >= 6
					? ( $dest_city ? sprintf( __( 'Delivered safely in %s', 'vanaveda' ), $dest_city ) : __( 'Delivered safely to customer', 'vanaveda' ) )
					: __( 'Standard prepaid & COD delivery', 'vanaveda' ),
				'done'  => ( $stage_idx >= 6 ),
				'curr'  => ( 6 === $stage_idx ),
			),
		);
		?>
		<section class="vv-min-section">
			<div class="vv-min-container flex flex-col gap-8">
				<!-- Meesho-Style Top Status & Expected Delivery Card -->
				<div class="rounded-2xl border border-outline-variant bg-white p-5 sm:p-6 flex flex-col gap-6 shadow-sm">
					<div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-outline-variant">
						<div class="flex flex-col gap-1.5">
							<span class="vv-min-eyebrow"><?php echo esc_html( sprintf( __( 'Order #%s', 'vanaveda' ), $order->get_order_number() ) ); ?></span>
							<div class="flex flex-wrap items-center gap-2.5">
								<h2 class="font-headline text-headline-sm text-on-surface"><?php echo esc_html( $headline_status ); ?></h2>
								<?php if ( $stage_idx < 6 && $exp_display && ! in_array( $status, array( 'cancelled', 'failed', 'refunded' ), true ) ) : ?>
									<span class="px-2.5 py-1 rounded-full bg-[#EEF5EA] text-[#1E3A1F] font-label text-label-sm font-semibold">
										<?php echo esc_html( sprintf( __( 'Delivery by %s', 'vanaveda' ), $exp_display ) ); ?>
									</span>
								<?php endif; ?>
							</div>
							<?php if ( $cur_loc ) : ?>
								<p class="font-body text-body-sm text-primary font-medium mt-0.5">
									<?php echo esc_html( sprintf( __( 'Latest Location: %s', 'vanaveda' ), $cur_loc ) ); ?>
								</p>
							<?php endif; ?>
						</div>

						<div class="flex flex-col items-start sm:items-end gap-1.5">
							<span class="font-body text-label-sm text-on-surface-variant"><?php esc_html_e( 'Courier & Tracking', 'vanaveda' ); ?></span>
							<div class="flex flex-wrap items-center gap-2">
								<span class="font-body text-body-md font-semibold text-primary tabular-nums">
									<?php echo esc_html( ( $courier ?: __( 'Standard Carrier', 'vanaveda' ) ) . ' · ' . ( $awb ?: __( 'Pending Dispatch', 'vanaveda' ) ) ); ?>
								</span>
								<?php if ( $has_awb ) : ?>
									<button type="button" data-copy-awb="<?php echo esc_attr( $awb ); ?>" class="px-2.5 py-1 rounded border border-outline-variant text-xs font-semibold text-on-surface hover:border-primary hover:text-primary transition-colors">
										<?php esc_html_e( 'Copy AWB', 'vanaveda' ); ?>
									</button>
								<?php endif; ?>
							</div>
							<?php if ( $courier_url ) : ?>
								<a href="<?php echo esc_url( $courier_url ); ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-primary underline hover:opacity-80">
									<?php echo esc_html( sprintf( __( 'Track live on %s →', 'vanaveda' ), $courier ?: 'Courier' ) ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>

					<!-- Meesho-Style 3-Column Connected Timeline (Namo Ayurveda Forest-Green Palette) -->
					<?php
					$short_placed_date = $date_created ? $date_created->date_i18n( 'd M' ) : '';
					$short_placed_time = $date_created ? $date_created->date_i18n( 'g:i A' ) : '';
					$short_exp_date    = $exp_ts ? wp_date( 'd M', $exp_ts ) : '';

					// Build flat chronological rows matching real eCommerce hub updates.
					$rows = array(
						array(
							'date'  => $short_placed_date,
							'pill'  => __( 'Order Placed', 'vanaveda' ),
							'time'  => $short_placed_time,
							'title' => sprintf( __( 'Order #%s has been placed.', 'vanaveda' ), $order->get_order_number() ),
							'done'  => true,
							'truck' => ( $stage_idx <= 2 ),
						),
					);
					if ( $stage_idx >= 2 ) {
						$rows[] = array(
							'date'  => $short_placed_date,
							'pill'  => '',
							'time'  => '',
							'title' => __( 'Packed & ready at Hanumangarh Warehouse, Rajasthan.', 'vanaveda' ),
							'done'  => true,
							'truck' => false,
						);
					}
					$rows[] = array(
						'date'  => $stage_idx >= 3 ? ( ! empty( $hub_logs ) ? ( explode( ',', $hub_logs[ count( $hub_logs ) - 1 ]['time'] )[0] ?? $short_placed_date ) : $short_placed_date ) : '',
						'pill'  => __( 'Shipped', 'vanaveda' ),
						'time'  => '',
						'title' => $has_awb
							? sprintf( __( 'Your item has been shipped via %1$s (%2$s).', 'vanaveda' ), $courier ?: __( 'Courier', 'vanaveda' ), $awb )
							: __( 'Awaiting courier pickup from warehouse.', 'vanaveda' ),
						'done'  => ( $stage_idx >= 3 ),
						'truck' => ( 3 === $stage_idx ),
					);

					// Chronological hub scans (oldest -> newest so active hub is right above Out for Delivery).
					if ( ! empty( $hub_logs ) ) {
						$ordered_logs = array_reverse( $hub_logs );
						$last_log_idx = count( $ordered_logs ) - 1;
						foreach ( $ordered_logs as $l_idx => $hl ) {
							$t_parts = array_map( 'trim', explode( ',', (string) $hl['time'] ) );
							$rows[]  = array(
								'date'  => $t_parts[0] ?? '',
								'pill'  => '',
								'time'  => $t_parts[1] ?? '',
								'title' => $hl['loc'] ? sprintf( __( 'Reached at %s', 'vanaveda' ), $hl['loc'] ) : $hl['msg'],
								'done'  => true,
								'truck' => ( 4 === $stage_idx && $l_idx === $last_log_idx ),
							);
						}
					} elseif ( '' !== $cur_loc ) {
						$rows[] = array(
							'date'  => wp_date( 'd M' ),
							'pill'  => '',
							'time'  => '',
							'title' => sprintf( __( 'Reached at %s', 'vanaveda' ), $cur_loc ),
							'done'  => ( $stage_idx >= 4 ),
							'truck' => ( 4 === $stage_idx ),
						);
					}

					$rows[] = array(
						'date'  => $short_exp_date,
						'pill'  => '',
						'time'  => '',
						'title' => $dest_city ? sprintf( __( 'Out for Delivery (%s)', 'vanaveda' ), $dest_city ) : __( 'Out for Delivery', 'vanaveda' ),
						'done'  => ( $stage_idx >= 5 ),
						'truck' => ( 5 === $stage_idx ),
					);
					$rows[] = array(
						'date'  => $short_exp_date,
						'pill'  => $stage_idx >= 6 ? __( 'Delivered', 'vanaveda' ) : '',
						'time'  => '',
						'title' => $stage_idx >= 6 ? __( 'Delivered', 'vanaveda' ) : ( $short_exp_date ? sprintf( __( 'Expected Delivery (%s)', 'vanaveda' ), $short_exp_date ) : __( 'Delivered', 'vanaveda' ) ),
						'done'  => ( $stage_idx >= 6 ),
						'truck' => false,
					);
					?>

					<ol class="flex flex-col">
						<?php
						$total_rows = count( $rows );
						foreach ( $rows as $r_idx => $row ) :
							$is_last = ( $r_idx === $total_rows - 1 );
							$done    = ! empty( $row['done'] );
							$truck   = ! empty( $row['truck'] );
							?>
							<li class="relative flex items-start gap-3 sm:gap-4 <?php echo $is_last ? '' : 'pb-5'; ?>">
								<!-- Left Date Column -->
								<span class="w-12 sm:w-14 shrink-0 pt-0.5 text-right font-body text-xs sm:text-[13px] font-medium <?php echo $done ? 'text-on-surface' : 'text-on-surface-variant'; ?> tabular-nums">
									<?php echo esc_html( $row['date'] ); ?>
								</span>

								<!-- Center Line & Icon -->
								<div class="relative flex flex-col items-center shrink-0">
									<?php if ( ! $is_last ) : ?>
										<span aria-hidden="true" class="absolute top-6 bottom-[-20px] w-0.5 <?php echo $done ? 'bg-[#2D5A27]' : 'bg-[#DCE3D7]'; ?>"></span>
									<?php endif; ?>
									<?php if ( $truck ) : ?>
										<span class="relative z-10 w-6 h-6 rounded-full bg-[#EEF5EA] border border-[#2D5A27] text-[#2D5A27] flex items-center justify-center">
											<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
										</span>
									<?php elseif ( $done ) : ?>
										<span class="relative z-10 w-6 h-6 rounded-full bg-[#2D5A27] text-white flex items-center justify-center">
											<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
										</span>
									<?php else : ?>
										<span class="relative z-10 w-6 h-6 rounded-full bg-[#E5EBE1] text-[#8B9787] flex items-center justify-center">
											<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
										</span>
									<?php endif; ?>
								</div>

								<!-- Right Status Pill, Time & Location Detail -->
								<div class="flex flex-col gap-1 min-w-0 flex-1 pt-0.5">
									<?php if ( '' !== $row['pill'] ) : ?>
										<span class="w-fit px-2.5 py-0.5 rounded-full bg-[#EEF5EA] text-[#1E3A1F] font-label text-xs font-semibold">
											<?php echo esc_html( $row['pill'] ); ?>
										</span>
									<?php endif; ?>
									<p class="font-body text-sm <?php echo ( $done || $truck ) ? 'text-on-surface font-medium' : 'text-on-surface-variant'; ?>">
										<?php echo esc_html( $row['title'] ); ?>
									</p>
									<?php if ( '' !== $row['time'] ) : ?>
										<span class="font-body text-xs text-on-surface-variant tabular-nums"><?php echo esc_html( $row['time'] ); ?></span>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>

					<!-- Bottom Action Buttons (Open Tracking Link + Go Back) -->
					<div class="pt-4 border-t border-outline-variant flex flex-col sm:flex-row gap-3">
						<?php if ( $courier_url ) : ?>
							<a href="<?php echo esc_url( $courier_url ); ?>" target="_blank" rel="noopener noreferrer" class="vv-min-btn vv-min-btn-outline flex-1 justify-center">
								<?php echo vanaveda_icon( 'open_in_new', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Open Tracking Link', 'vanaveda' ); ?></span>
							</a>
						<?php endif; ?>
						<button type="button" onclick="if(window.history.length>1){window.history.back();}else{window.location.href='<?php echo esc_url( vanaveda_account_url( 'orders' ) ); ?>';}" class="vv-min-btn vv-min-btn-primary flex-1 justify-center">
							<span><?php esc_html_e( 'Go Back', 'vanaveda' ); ?></span>
						</button>
					</div>
				</div>
				<script>
				(function(){
					document.querySelectorAll('[data-copy-awb]').forEach(function(btn){
						btn.addEventListener('click', function(){
							var val = btn.getAttribute('data-copy-awb') || '';
							if (!val || !navigator.clipboard) return;
							navigator.clipboard.writeText(val).then(function(){
								var orig = btn.textContent;
								btn.textContent = 'Copied ✓';
								setTimeout(function(){ btn.textContent = orig; }, 1600);
							});
						});
					});
				})();
				</script>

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