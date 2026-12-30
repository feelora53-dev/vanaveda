<?php
/**
 * WooCommerce Single Product Template (Ayusensia-Inspired Editorial Layout in Namo Ayurveda Palette + Dedicated Customer Reviews View).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	global $product;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		continue;
	}

	// Route to full Customer Reviews view when ?view=reviews is requested.
	if ( isset( $_GET['view'] ) && 'reviews' === sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
		get_template_part( 'template-parts/product/reviews-page', null, array( 'product' => $product ) );
		continue;
	}

	$pid           = $product->get_id();
	$cats          = get_the_terms( $pid, 'product_cat' );
	$cat_term      = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? $cats[0] : null;
	$review_count  = $product->get_review_count();
	$avg_rating    = (float) $product->get_average_rating();
	$rating        = ( $review_count > 0 && $avg_rating > 0 ) ? number_format( $avg_rating, 1 ) : '';
	$price_raw     = $product->get_price();
	$has_price     = '' !== $price_raw && null !== $price_raw;
	$regular_price = (float) $product->get_regular_price();
	$sale_price    = (float) $price_raw;
	$discount_pct  = vanaveda_discount_pct( $regular_price, $sale_price );
	$is_wishlisted = vanaveda_is_in_wishlist( $pid );
	$in_stock      = $product->is_in_stock();
	$free_thresh   = vanaveda_free_shipping_threshold();

	$ed           = function_exists( 'vanaveda_get_product_editorial_data' ) ? vanaveda_get_product_editorial_data( $product ) : array();
	$highlights   = $ed['highlights'] ?? array();
	$ingredients  = $ed['ingredients'] ?? array();
	$how_to_use   = $ed['how_to_use'] ?? array();
	$short_desc   = $ed['short_desc'] ?? '';
	$faqs         = $ed['faqs'] ?? array();
	$precautions  = get_post_meta( $pid, '_vv_precautions', true ) ?: __( 'Store in a cool, dry place away from direct sunlight. Consult an Ayurvedic practitioner if pregnant or nursing.', 'vanaveda' );
	$net_qty      = get_post_meta( $pid, '_vv_net_quantity', true );
	$manufacturer = get_post_meta( $pid, '_vv_manufacturer', true ) ?: vanaveda_get_brand_name();
	$batch_expiry = get_post_meta( $pid, '_vv_batch_expiry', true ) ?: __( 'Printed on every sealed pack', 'vanaveda' );
	$licence_info = get_post_meta( $pid, '_vv_licence_info', true ) ?: __( 'Licence no. & MRP printed on pack', 'vanaveda' );
	$return_note  = get_post_meta( $pid, '_vv_return_note', true ) ?: __( '7-day return on unopened packs', 'vanaveda' );
	$questions    = vanaveda_get_product_questions( $pid, 5 );
	$reviews          = function_exists( 'vanaveda_get_product_reviews' ) ? vanaveda_get_product_reviews( $pid, 3 ) : get_comments( array( 'post_id' => $pid, 'status' => 'approve', 'type' => 'review', 'number' => 3, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
	$rating_breakdown = function_exists( 'vanaveda_get_rating_breakdown' ) ? vanaveda_get_rating_breakdown( $pid ) : array( 'counts' => array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 ), 'total' => 0, 'percentages' => array(), 'verified_total' => 0 );
	$gallery_slides = function_exists( 'vanaveda_get_product_gallery_slides' ) ? vanaveda_get_product_gallery_slides( $product ) : array();
	$showcase_img   = vanaveda_product_hover_url( $product ) ?: vanaveda_product_image_url( $product, 'vanaveda-hero' );
	$wa_url         = vanaveda_whatsapp_url( sprintf( __( 'Hello Vaidya Desk, I would like confidential guidance for %s.', 'vanaveda' ), $product->get_name() ) );

	$crumbs = array(
		array( 'label' => __( 'Home', 'vanaveda' ), 'url' => home_url( '/' ) ),
	);
	if ( $cat_term ) {
		$crumbs[] = array( 'label' => $cat_term->name, 'url' => get_term_link( $cat_term ) );
	}
	$crumbs[] = array( 'label' => $product->get_name(), 'url' => '' );
	?>
	<main id="main-content" class="flex-1 vv-pdp-page pb-20 lg:pb-0">
		<?php get_template_part( 'template-parts/components/breadcrumb', null, array( 'items' => $crumbs ) ); ?>

		<div class="vv-min-container"><?php wc_print_notices(); ?></div>

		<!-- Above-the-Fold Product Hero: Left Sticky All-Image Gallery + Amazon Zoom Lens | Right Purchase Panel -->
		<section class="vv-min-container pt-2 pb-10 lg:pt-4 lg:pb-14">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-10 items-start">

				<!-- Left: Wide Image Card + Horizontal Thumbnail Row Underneath -->
				<div class="lg:col-span-7 vv-pdp-gallery" data-pdp-gallery>
					<div class="vv-pdp-stage">
						<div class="vv-pdp-stage-viewport">
							<div class="vv-zoom-lens" hidden aria-hidden="true"></div>

							<?php foreach ( $gallery_slides as $sidx => $gslide ) :
								$is_cover = ( isset( $gslide['fit'] ) && 'cover' === $gslide['fit'] );
								?>
								<div
									class="pdp-slide vv-pdp-slide<?php echo 0 === $sidx ? ' is-active' : ''; ?>"
									data-slide-idx="<?php echo esc_attr( $sidx ); ?>"
									data-slide-type="image"
									<?php echo 0 === $sidx ? '' : 'hidden'; ?>
								>
									<img
										<?php echo 0 === $sidx ? 'id="main-product-img"' : ''; ?>
										src="<?php echo esc_url( $gslide['url'] ); ?>"
										alt="<?php echo esc_attr( $gslide['alt'] ); ?>"
										class="pdp-slide-img w-full h-full <?php echo $is_cover ? 'object-cover' : 'object-contain p-4 lg:p-6'; ?> transition-transform duration-300"
									>
								</div>
							<?php endforeach; ?>
						</div>

						<!-- Amazon-style Floating Flyout Zoom Window (Desktop hover) -->
						<div class="vv-zoom-flyout" hidden aria-hidden="true"></div>
					</div>

					<?php
					$total_slides = count( $gallery_slides );
					$extra_count  = max( 0, $total_slides - 5 );
					if ( $total_slides > 1 ) :
						?>
						<div class="vv-pdp-rail" role="tablist" aria-label="<?php esc_attr_e( 'Product gallery images', 'vanaveda' ); ?>">
							<?php foreach ( $gallery_slides as $sidx => $gslide ) :
								$is_extra     = ( $sidx >= 5 );
								$is_more_tile = ( 4 === $sidx && $extra_count > 0 );
								?>
								<button
									type="button"
									data-slide-idx="<?php echo esc_attr( $sidx ); ?>"
									<?php echo $is_more_tile ? 'data-expand-more="1"' : ''; ?>
									class="thumb-btn vv-pdp-thumb<?php echo 0 === $sidx ? ' is-active' : ''; ?><?php echo $is_extra ? ' vv-pdp-thumb-extra' : ''; ?>"
									<?php echo $is_extra ? 'hidden' : ''; ?>
									aria-label="<?php echo esc_attr( sprintf( __( 'Show image %1$d of %2$d', 'vanaveda' ), $sidx + 1, $total_slides ) ); ?>"
								>
									<img src="<?php echo esc_url( $gslide['thumb_url'] ); ?>" alt="<?php echo esc_attr( $gslide['alt'] ); ?>" class="w-full h-full object-contain rounded-[6px]">
									<?php if ( $is_more_tile ) : ?>
										<span class="vv-pdp-thumb-more" aria-hidden="true"><?php echo esc_html( $extra_count . '+' ); ?></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<!-- Right Column: Ayusensia Editorial Purchase Flow in Namo Ayurveda Forest Green & Cream -->
				<div class="lg:col-span-5 flex flex-col gap-5">
					<div class="flex flex-col gap-2">
						<div class="flex items-center justify-between gap-3">
							<div class="flex items-center gap-2 flex-wrap">
								<?php if ( $cat_term ) : ?>
									<a href="<?php echo esc_url( get_term_link( $cat_term ) ); ?>" class="text-xs font-semibold uppercase tracking-[0.08em] text-[#2D5A27] hover:underline"><?php echo esc_html( $cat_term->name ); ?></a>
								<?php else : ?>
									<span class="text-xs font-semibold uppercase tracking-[0.08em] text-[#2D5A27]"><?php echo esc_html( vanaveda_get_brand_name() ); ?></span>
								<?php endif; ?>
								<span class="text-xs text-[#6B7A67]">·</span>
								<span class="text-xs font-semibold <?php echo $in_stock ? 'text-[#2D5A27]' : 'text-error'; ?>">
									<?php echo $in_stock ? esc_html__( 'In Stock', 'vanaveda' ) : esc_html__( 'Out of Stock', 'vanaveda' ); ?>
								</span>
							</div>

							<button type="button" data-product-id="<?php echo esc_attr( $pid ); ?>" data-wishlisted="<?php echo $is_wishlisted ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Save to wishlist', 'vanaveda' ); ?>" class="wishlist-btn w-9 h-9 rounded-full border border-[#DCE3D7] bg-white flex items-center justify-center shrink-0 <?php echo $is_wishlisted ? 'text-[#2D5A27]' : 'text-[#5C6B59]'; ?> hover:border-[#2D5A27] hover:text-[#2D5A27]">
								<?php echo vanaveda_icon( 'favorite', 'text-[18px]', $is_wishlisted ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>

						<h1 class="font-headline text-[30px] sm:text-[38px] lg:text-[44px] leading-[1.15] font-bold text-[#1E3A1F] text-balance"><?php the_title(); ?></h1>

						<?php if ( $rating || $review_count > 0 ) : ?>
							<div class="flex items-center gap-2.5 text-sm text-[#485C45]">
								<?php if ( $rating ) : ?>
									<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#EEF4EA] text-[#1E3A1F] font-semibold tabular-nums">
										<?php echo vanaveda_icon( 'star', 'text-[14px] text-[#BA862E]', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php echo esc_html( $rating ); ?>
									</span>
								<?php endif; ?>
								<a href="#reviews" class="text-xs sm:text-sm text-[#485C45] hover:text-[#2D5A27] hover:underline tabular-nums">
									<?php echo esc_html( sprintf( __( '%d Reviews · %d Q&As', 'vanaveda' ), $review_count, count( $questions ) ) ); ?>
								</a>
							</div>
						<?php endif; ?>
					</div>

					<!-- Price + Strikethrough MRP + Save Badge -->
					<div class="flex flex-col gap-1">
						<?php if ( $has_price ) : ?>
							<div class="flex items-center flex-wrap gap-3">
								<span id="product-price" class="font-headline text-[30px] leading-none font-bold text-[#1E3A1F] tabular-nums"><?php echo esc_html( vanaveda_format_inr( $sale_price ) ); ?></span>
								<?php if ( $discount_pct > 0 && $regular_price > $sale_price ) : ?>
									<span id="product-mrp" class="text-lg text-[#7D8A78] line-through tabular-nums"><?php echo esc_html( vanaveda_format_inr( $regular_price ) ); ?></span>
									<span id="product-discount" class="vv-pdp-save-pill"><?php echo esc_html( $discount_pct . '% ' . __( 'off', 'vanaveda' ) ); ?></span>
								<?php else : ?>
									<span id="product-mrp" class="text-lg text-[#7D8A78] line-through tabular-nums" hidden></span>
									<span id="product-discount" class="vv-pdp-save-pill" hidden></span>
								<?php endif; ?>
							</div>
							<span class="text-xs text-[#5A6B57]">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: free shipping threshold */
										__( 'Inclusive of all taxes · Free shipping above %s', 'vanaveda' ),
										vanaveda_format_inr( $free_thresh )
									)
								);
								?>
							</span>
						<?php else : ?>
							<span id="product-price" class="font-headline text-[26px] font-bold text-[#2D5A27]"><?php esc_html_e( 'Price on request', 'vanaveda' ); ?></span>
							<span class="text-xs text-[#5A6B57]"><?php esc_html_e( 'Contact Namo Ayurveda for pricing, pack sizes, and bulk dispatch.', 'vanaveda' ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( $has_price ) : ?>
					<form id="vv-pdp-cart-form" class="cart flex flex-col gap-4" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data">
						<?php
						if ( $product->is_type( 'variable' ) ) :
							$variations = $product->get_available_variations();
							if ( ! empty( $variations ) ) :
								?>
								<div class="flex flex-col gap-2">
									<span class="text-sm font-semibold text-[#1E3A1F]"><?php esc_html_e( 'Choose your pack', 'vanaveda' ); ?></span>
									<div class="vv-pdp-pack-grid">
										<?php foreach ( $variations as $v_idx => $var ) :
											$v_label  = implode( ' / ', array_filter( $var['attributes'] ) );
											$v_price  = $var['display_price'];
											$v_reg    = $var['display_regular_price'];
											$v_off    = vanaveda_discount_pct( $v_reg, $v_price );
											$is_first = ( 0 === $v_idx );
											?>
											<button
												type="button"
												data-variation-id="<?php echo esc_attr( $var['variation_id'] ); ?>"
												data-price="<?php echo esc_attr( vanaveda_format_inr( $v_price ) ); ?>"
												data-mrp="<?php echo esc_attr( $v_reg > $v_price ? vanaveda_format_inr( $v_reg ) : '' ); ?>"
												data-off="<?php echo esc_attr( $v_off > 0 ? $v_off . '% off' : '' ); ?>"
												aria-pressed="<?php echo $is_first ? 'true' : 'false'; ?>"
												class="pack-btn vv-pdp-pack-btn<?php echo $is_first ? ' is-selected' : ''; ?>"
											>
												<span class="text-xs font-semibold text-[#1E3A1F]"><?php echo esc_html( $v_label ?: __( 'Standard Pack', 'vanaveda' ) ); ?></span>
												<span class="text-xs font-bold text-[#2D5A27] mt-0.5 tabular-nums"><?php echo esc_html( vanaveda_format_inr( $v_price ) ); ?></span>
											</button>
										<?php endforeach; ?>
									</div>
									<input type="hidden" name="variation_id" id="vv-variation-id" value="<?php echo esc_attr( $variations[0]['variation_id'] ); ?>">
									<input type="hidden" name="product_id" value="<?php echo esc_attr( $pid ); ?>">
								</div>
								<?php
							endif;
						else :
							?>
							<div class="vv-pdp-qty-row">
								<div class="vv-pdp-qty-box">
									<button id="qty-dec" type="button" aria-label="<?php esc_attr_e( 'Decrease quantity', 'vanaveda' ); ?>" class="vv-pdp-qty-btn">−</button>
									<input id="pdp-qty-input" type="number" name="quantity" value="1" min="1" max="<?php echo esc_attr( $product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : 99 ); ?>" aria-label="<?php esc_attr_e( 'Quantity', 'vanaveda' ); ?>" class="vv-pdp-qty-input">
									<button id="qty-inc" type="button" aria-label="<?php esc_attr_e( 'Increase quantity', 'vanaveda' ); ?>" class="vv-pdp-qty-btn">+</button>
								</div>
								<button type="submit" <?php disabled( ! $in_stock ); ?> class="vv-pdp-cta-outline vv-pdp-cta-add disabled:opacity-50">
									<span><?php echo $in_stock ? esc_html__( 'Add to cart', 'vanaveda' ) : esc_html__( 'Out of Stock', 'vanaveda' ); ?></span>
								</button>
							</div>
						<?php endif; ?>

						<?php if ( $product->is_type( 'variable' ) ) : ?>
							<input id="pdp-qty-input" type="hidden" name="quantity" value="1">
							<button type="submit" <?php disabled( ! $in_stock ); ?> class="vv-pdp-cta-outline vv-pdp-cta-add w-full disabled:opacity-50">
								<span><?php echo $in_stock ? esc_html__( 'Add to cart', 'vanaveda' ) : esc_html__( 'Out of Stock', 'vanaveda' ); ?></span>
							</button>
						<?php endif; ?>

						<!-- Add to Cart (Outlined) + BUY NOW (Solid Namo Forest Green) + WhatsApp Expert CTA -->
						<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $pid ); ?>">
						<div class="flex flex-col gap-3">
							<button type="submit" name="vv_buy_now" value="1" <?php disabled( ! $in_stock ); ?> class="vv-pdp-cta-solid vv-pdp-cta-buy disabled:opacity-50">
								<span><?php esc_html_e( 'BUY NOW', 'vanaveda' ); ?></span>
							</button>
							<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" class="vv-pdp-wa-btn">
								<?php echo vanaveda_whatsapp_icon( 'vv-wa-ico' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Talk to Ayurvedic Expert', 'vanaveda' ); ?></span>
								<span aria-hidden="true">→</span>
							</a>
						</div>
					</form>
					<?php else : ?>
						<div class="flex flex-col gap-3">
							<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
								<a href="<?php echo esc_url( vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' ) ); ?>" class="vv-pdp-cta-solid">
									<?php echo vanaveda_icon( 'call', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span><?php esc_html_e( 'Enquire for Price', 'vanaveda' ); ?></span>
								</a>
								<a href="<?php echo esc_url( vanaveda_book_appointment_url() ); ?>" class="vv-pdp-cta-outline">
									<?php esc_html_e( 'Consult Vaidya', 'vanaveda' ); ?>
								</a>
							</div>
							<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" class="vv-pdp-wa-btn">
								<?php echo vanaveda_whatsapp_icon( 'vv-wa-ico' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Talk to Ayurvedic Expert on WhatsApp', 'vanaveda' ); ?></span>
								<span aria-hidden="true">→</span>
							</a>
						</div>
					<?php endif; ?>

					<!-- 4-Card Trust Strip -->
					<div class="vv-pdp-trust-grid">
						<div class="vv-pdp-trust-card">
							<span class="vv-pdp-trust-ic"><?php echo vanaveda_icon( 'local_shipping', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="text-[11.5px] font-medium text-[#2A3B28] leading-tight"><?php echo esc_html( sprintf( __( 'Free shipping over %s', 'vanaveda' ), vanaveda_format_inr( $free_thresh ) ) ); ?></span>
						</div>
						<div class="vv-pdp-trust-card">
							<span class="vv-pdp-trust-ic"><?php echo vanaveda_icon( 'payments', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="text-[11.5px] font-medium text-[#2A3B28] leading-tight"><?php esc_html_e( 'Cash on delivery', 'vanaveda' ); ?></span>
						</div>
						<div class="vv-pdp-trust-card">
							<span class="vv-pdp-trust-ic" aria-hidden="true">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
							</span>
							<span class="text-[11.5px] font-medium text-[#2A3B28] leading-tight"><?php esc_html_e( '7 day returns', 'vanaveda' ); ?></span>
						</div>
						<div class="vv-pdp-trust-card">
							<span class="vv-pdp-trust-ic"><?php echo vanaveda_icon( 'verified_user', 'text-[17px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="text-[11.5px] font-medium text-[#2A3B28] leading-tight"><?php esc_html_e( 'Secure payment', 'vanaveda' ); ?></span>
						</div>
					</div>

					<!-- Slim PIN Delivery Check -->
					<div class="rounded-xl bg-white border border-[#E2E9DF] px-4 py-3 flex flex-col gap-2">
						<div class="flex items-center gap-2">
							<input id="pincode-input" type="text" maxlength="6" placeholder="<?php esc_attr_e( 'Enter 6-digit PIN code', 'vanaveda' ); ?>" class="min-w-0 flex-1 h-9 px-3 rounded-lg border border-[#DCE3D7] bg-[#FAF8F3] text-xs sm:text-sm text-[#1E3A1F] tabular-nums focus:outline-none focus:border-[#2D5A27]">
							<button id="pincode-check-btn" type="button" class="shrink-0 h-9 px-4 rounded-lg border border-[#1E3A1F] text-xs font-semibold text-[#1E3A1F] hover:bg-[#EEF4EA] transition-colors">
								<?php esc_html_e( 'Check', 'vanaveda' ); ?>
							</button>
						</div>
						<p id="pincode-result" class="text-[11.5px] text-[#5A6B57]" hidden></p>
					</div>

					<!-- 5 Collapsible Accordions (Overview, Description, Benefits, How to Use, Ingredients) -->
					<div class="vv-pdp-acc">
						<div class="vv-pdp-acc-item is-open">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="true">
								<span><?php esc_html_e( 'Overview', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body">
								<p><?php echo esc_html( $short_desc ); ?></p>
							</div>
						</div>

						<div class="vv-pdp-acc-item">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="false">
								<span><?php esc_html_e( 'Description', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body" hidden>
								<div class="space-y-2">
									<?php
									$full_desc = trim( (string) get_the_content() );
									echo '' !== $full_desc ? wp_kses_post( wpautop( $full_desc ) ) : '<p>' . esc_html( $short_desc ) . '</p>';
									?>
								</div>
							</div>
						</div>

						<div class="vv-pdp-acc-item">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="false">
								<span><?php esc_html_e( 'Benefits', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body" hidden>
								<ul class="space-y-1.5 list-disc pl-5">
									<?php foreach ( $highlights as $hl ) : ?>
										<li><?php echo esc_html( $hl ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						</div>

						<div class="vv-pdp-acc-item">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="false">
								<span><?php esc_html_e( 'How to use', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body" hidden>
								<ol class="space-y-1.5 list-decimal pl-5">
									<?php foreach ( $how_to_use as $st ) : ?>
										<li><?php echo esc_html( $st ); ?></li>
									<?php endforeach; ?>
								</ol>
							</div>
						</div>

						<div class="vv-pdp-acc-item">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="false">
								<span><?php esc_html_e( 'Ingredients', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body" hidden>
								<ul class="space-y-1.5 list-disc pl-5">
									<?php foreach ( $ingredients as $ing_line ) : ?>
										<li><?php echo esc_html( str_replace( ' | ', ' — ', $ing_line ) ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						</div>

						<div class="vv-pdp-acc-item">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="false">
								<span><?php esc_html_e( 'Manufactured By', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body" hidden>
								<p><?php echo esc_html( $manufacturer ); ?></p>
							</div>
						</div>

						<div class="vv-pdp-acc-item">
							<button type="button" class="vv-pdp-acc-btn" data-acc-toggle aria-expanded="false">
								<span><?php esc_html_e( 'Batch & Licence', 'vanaveda' ); ?></span>
								<svg class="vv-pdp-acc-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
							</button>
							<div class="vv-pdp-acc-body" hidden>
								<p><?php echo esc_html( $batch_expiry ); ?></p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- Ayusensia-Style 4-Column Feature Highlight Strip -->
		<section class="vv-pdp-feature-strip py-7 lg:py-9">
			<div class="vv-min-container">
				<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 text-center">
					<?php
					$strip = array(
						array( 'eco', __( '100% Herbal Actives', 'vanaveda' ), __( 'Pure Ayurvedic Botanicals', 'vanaveda' ) ),
						array( 'science', __( 'Small-Batch Craft', 'vanaveda' ), __( 'Hygienic Batch Quality', 'vanaveda' ) ),
						array( 'verified', __( 'Classical Formula', 'vanaveda' ), __( 'Authentic Since 2013', 'vanaveda' ) ),
						array( 'local_shipping', __( 'Pan-India Dispatch', 'vanaveda' ), __( 'Hanumangarh, Rajasthan', 'vanaveda' ) ),
					);
					foreach ( $strip as $sitem ) :
						?>
						<div class="flex flex-col items-center gap-2">
							<span class="w-11 h-11 rounded-full bg-[#EEF4EA] text-[#2D5A27] flex items-center justify-center">
								<?php echo vanaveda_icon( $sitem[0], 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
							<p class="font-semibold text-sm text-[#1E3A1F]"><?php echo esc_html( $sitem[1] ); ?></p>
							<p class="text-xs text-[#5A6B57]"><?php echo esc_html( $sitem[2] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- Centered Editorial "In Short:" Block -->
		<section class="max-w-[920px] mx-auto px-4 lg:px-6 py-10 text-center">
			<span class="inline-block text-xs font-bold uppercase tracking-[0.12em] text-[#BA862E] mb-2"><?php esc_html_e( 'In short', 'vanaveda' ); ?></span>
			<p class="font-headline text-[22px] sm:text-[28px] leading-[1.35] text-[#1E3A1F]">
				<?php echo esc_html( $short_desc ); ?>
			</p>
		</section>

		<!-- "What is Inside" Botanical Showcase + Ingredient Cards -->
		<section class="vv-min-container pb-12 lg:pb-16">
			<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
				<div class="lg:col-span-5">
					<div class="aspect-square rounded-2xl overflow-hidden border border-[#DCE3D7] bg-white shadow-sm">
						<img src="<?php echo esc_url( $showcase_img ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" class="w-full h-full object-cover">
					</div>
				</div>
				<div class="lg:col-span-7 flex flex-col gap-5">
					<div>
						<span class="text-xs font-bold uppercase tracking-[0.1em] text-[#2D5A27]"><?php esc_html_e( 'Ayurvedic Formulation Breakdown', 'vanaveda' ); ?></span>
						<h2 class="font-headline text-[24px] sm:text-[32px] leading-[1.2] font-semibold text-[#1E3A1F] mt-1">
							<?php echo esc_html( sprintf( __( 'What is inside %s?', 'vanaveda' ), $product->get_name() ) ); ?>
						</h2>
						<p class="text-sm sm:text-base text-[#485C45] mt-2">
							<?php esc_html_e( 'Crafted cleanly using classical Ayurvedic herbs blended in balanced proportions for dependable everyday wellness.', 'vanaveda' ); ?>
						</p>
					</div>
					<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
						<?php foreach ( array_slice( $ingredients, 0, 4 ) as $ing_line ) :
							$parts = array_map( 'trim', explode( '|', $ing_line, 2 ) );
							?>
							<div class="rounded-2xl bg-white border border-[#DCE3D7] p-5 flex flex-col gap-2">
								<span class="w-9 h-9 rounded-full bg-[#EEF4EA] text-[#2D5A27] inline-flex items-center justify-center">
									<?php echo vanaveda_icon( 'eco', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<h3 class="font-semibold text-[18px] text-[#1E3A1F]"><?php echo esc_html( $parts[0] ); ?></h3>
								<?php if ( ! empty( $parts[1] ) ) : ?>
									<p class="text-xs sm:text-sm text-[#5A6B57] leading-relaxed"><?php echo esc_html( $parts[1] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>

		<!-- Questions About Product + Customer Reviews & Q&A -->
		<section id="reviews" class="vv-min-container py-12 flex flex-col gap-10">
			<div class="max-w-[820px] mx-auto w-full flex flex-col gap-3 vv-pdp-faq-list">
				<h2 class="font-headline text-[24px] sm:text-[32px] leading-[1.2] font-semibold text-[#1E3A1F] text-center mb-1">
					<?php echo esc_html( sprintf( __( 'Questions about %s', 'vanaveda' ), $product->get_name() ) ); ?>
				</h2>
				<?php foreach ( array_values( $faqs ) as $fidx => $fq ) :
					$is_open = ( 0 === $fidx );
					?>
					<div class="vv-pdp-acc-item vv-pdp-faq-item<?php echo $is_open ? ' is-open' : ''; ?>">
						<button type="button" class="vv-pdp-faq-btn" data-acc-toggle aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
							<span><?php echo esc_html( $fq['q'] ); ?></span>
							<svg class="vv-pdp-acc-chevron shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</button>
						<div class="vv-pdp-acc-body"<?php echo $is_open ? '' : ' hidden'; ?>>
							<p class="text-[15px] leading-relaxed text-[#485C45]"><?php echo esc_html( $fq['a'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="grid grid-cols-1 gap-6">
				<div class="rounded-2xl bg-white border border-[#DCE3D7] p-6 flex flex-col gap-5">
					<div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2E9DF] pb-4">
						<div>
							<h2 class="font-headline text-[24px] sm:text-[32px] leading-[1.2] font-semibold text-[#1E3A1F]"><?php esc_html_e( 'Customer Ratings & Reviews', 'vanaveda' ); ?></h2>
							<p class="text-sm text-[#5A6B57] tabular-nums">
								<?php
								if ( $rating ) {
									echo esc_html( sprintf( __( '%s out of 5 based on %d customer reviews', 'vanaveda' ), $rating, $review_count ) );
								} else {
									esc_html_e( 'Be the first to review this product', 'vanaveda' );
								}
								?>
							</p>
						</div>
						<a href="<?php echo esc_url( add_query_arg( 'view', 'reviews', get_permalink( $pid ) ) ); ?>" class="min-h-10 px-4 py-2 vv-r-8 border border-[#1E3A1F] text-[#1E3A1F] text-xs font-semibold hover:bg-[#EEF4EA] inline-flex items-center">
							<?php esc_html_e( 'All Reviews & Write Review', 'vanaveda' ); ?>
						</a>
					</div>

					<?php
					$rev_total   = max( 0, (int) $rating_breakdown['total'] );
					$rev_pct     = $rating_breakdown['percentages'];
					$rev_counts  = $rating_breakdown['counts'];
					$stars_on    = (int) round( $avg_rating );
					$reviews_url = add_query_arg( 'view', 'reviews', get_permalink( $pid ) );
					?>
					<!-- Justdial-style rating summary -->
					<div class="vv-rev-summary">
						<div class="vv-rev-score">
							<span class="vv-rev-big font-headline tabular-nums"><?php echo $rating ? esc_html( $rating ) : '0.0'; ?></span>
							<span class="vv-rev-stars" aria-hidden="true">
								<?php for ( $s = 1; $s <= 5; $s++ ) : ?><span class="<?php echo ( $rating && $s <= $stars_on ) ? 'is-on' : ''; ?>">★</span><?php endfor; ?>
							</span>
							<span class="text-xs text-[#5A6B57] tabular-nums">
								<?php
								if ( $rev_total > 0 ) {
									echo esc_html( sprintf( _n( '%d review', '%d reviews', $rev_total, 'vanaveda' ), $rev_total ) );
								} else {
									esc_html_e( 'No reviews yet', 'vanaveda' );
								}
								?>
							</span>
						</div>
						<div class="vv-rev-bars">
							<?php for ( $star = 5; $star >= 1; $star-- ) :
								$cnt = isset( $rev_counts[ $star ] ) ? (int) $rev_counts[ $star ] : 0;
								$pct = isset( $rev_pct[ $star ] ) ? (int) $rev_pct[ $star ] : 0;
								?>
								<div class="vv-rev-bar-row">
									<span class="vv-rev-bar-lbl"><?php echo esc_html( $star . ' ★' ); ?></span>
									<span class="vv-rev-bar"><span class="vv-rev-bar-fill" style="width:<?php echo esc_attr( $pct ); ?>%"></span></span>
									<span class="vv-rev-bar-num"><?php echo esc_html( (string) $cnt ); ?></span>
								</div>
							<?php endfor; ?>
						</div>
					</div>

					<?php if ( ! empty( $reviews ) ) : ?>
						<div class="flex flex-col">
							<?php foreach ( $reviews as $rev ) :
								$r_val   = (int) get_comment_meta( $rev->comment_ID, 'rating', true ) ?: 5;
								$author  = trim( (string) $rev->comment_author );
								$initial = '' !== $author ? strtoupper( mb_substr( $author, 0, 1 ) ) : '?';
								$is_verif = (bool) get_comment_meta( $rev->comment_ID, 'verified', true );
								?>
								<article class="vv-rev-item">
									<span class="vv-rev-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
									<div class="flex-1 min-w-0 flex flex-col gap-1">
										<div class="flex flex-wrap items-center justify-between gap-2">
											<span class="font-semibold text-sm text-[#1E3A1F]"><?php echo esc_html( $author ); ?></span>
											<span class="text-xs text-[#7D8A78]"><?php echo esc_html( get_comment_date( 'M j, Y', $rev ) ); ?></span>
										</div>
										<span class="vv-rev-stars vv-rev-stars-sm" aria-label="<?php echo esc_attr( $r_val . ' out of 5' ); ?>">
											<?php for ( $s = 1; $s <= 5; $s++ ) : ?><span class="<?php echo $s <= $r_val ? 'is-on' : ''; ?>">★</span><?php endfor; ?>
										</span>
										<?php if ( '0' === (string) $rev->comment_approved ) : ?>
											<span class="text-[11px] font-semibold text-[#8C5A00] bg-[#FEF3C7] rounded-full px-2 py-0.5 w-fit"><?php esc_html_e( 'Pending Approval', 'vanaveda' ); ?></span>
										<?php elseif ( $is_verif ) : ?>
											<span class="text-[11px] font-semibold text-[#2D5A27] bg-[#EEF4EA] rounded-full px-2 py-0.5 w-fit"><?php esc_html_e( 'Verified Purchase', 'vanaveda' ); ?></span>
										<?php endif; ?>
										<p class="text-[15px] text-[#485C45] leading-relaxed mt-1"><?php echo esc_html( $rev->comment_content ); ?></p>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<div class="vv-rev-empty">
							<span class="vv-rev-empty-stars" aria-hidden="true">★★★★★</span>
							<div class="flex-1 min-w-0">
								<p class="font-semibold text-sm text-[#1E3A1F]"><?php esc_html_e( 'No customer reviews yet', 'vanaveda' ); ?></p>
								<p class="text-sm text-[#5A6B57] mt-0.5"><?php esc_html_e( 'Be the first verified buyer to share feedback for this formulation.', 'vanaveda' ); ?></p>
							</div>
							<a href="<?php echo esc_url( $reviews_url . '#write-review-box' ); ?>" class="vv-rev-empty-btn"><?php esc_html_e( 'Write a Review', 'vanaveda' ); ?></a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>

		<!-- Related Products ("You may also like") -->
		<?php
		$related_ids = wc_get_related_products( $pid, 4 );
		if ( count( $related_ids ) < 4 ) {
			$extra_ids = wc_get_products(
				array(
					'status'  => 'publish',
					'limit'   => 12,
					'exclude' => array_merge( array( $pid ), $related_ids ),
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'ids',
				)
			);
			if ( ! empty( $extra_ids ) ) {
				$related_ids = array_slice( array_merge( $related_ids, $extra_ids ), 0, 4 );
			}
		}
		if ( ! empty( $related_ids ) ) :
			?>
			<section aria-labelledby="related-products-heading" class="vv-min-container pb-14">
				<h2 id="related-products-heading" class="font-headline text-[24px] sm:text-[32px] leading-[1.2] font-semibold text-[#1E3A1F] mb-6"><?php esc_html_e( 'You may also like', 'vanaveda' ); ?></h2>
				<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 items-stretch">
					<?php foreach ( $related_ids as $rid ) {
						$rp = wc_get_product( $rid );
						if ( $rp ) {
							get_template_part( 'template-parts/components/product-card', null, array( 'product' => $rp ) );
						}
					} ?>
				</div>
			</section>
		<?php endif; ?>

		<!-- Mobile Sticky Dual Action Bar (< 1024px) -->
		<div class="vv-pdp-mobile-bar">
			<?php if ( $has_price && $in_stock ) : ?>
				<button type="submit" form="vv-pdp-cart-form" class="vv-pdp-cta-outline !min-h-[42px] !text-xs">
					<?php esc_html_e( 'Add to cart', 'vanaveda' ); ?>
				</button>
				<button type="submit" form="vv-pdp-cart-form" name="vv_buy_now" value="1" class="vv-pdp-cta-solid !min-h-[42px] !text-xs">
					<?php esc_html_e( 'BUY NOW', 'vanaveda' ); ?>
				</button>
			<?php else : ?>
				<a href="<?php echo esc_url( vanaveda_shop_url() ); ?>" class="vv-pdp-cta-outline !min-h-[42px] !text-xs">
					<?php esc_html_e( 'Browse Shop', 'vanaveda' ); ?>
				</a>
				<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" class="vv-pdp-wa-btn !min-h-[42px] !text-xs">
					<?php echo vanaveda_whatsapp_icon( 'vv-wa-ico' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'WhatsApp Expert', 'vanaveda' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</main>
	<?php
endwhile;
get_footer();
