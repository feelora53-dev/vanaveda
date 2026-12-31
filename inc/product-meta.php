<?php
/**
 * Ayurvedic product metadata fields & WooCommerce product data tab.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_product_data_tabs', 'vanaveda_add_product_data_tab' );
function vanaveda_add_product_data_tab( $tabs ) {
	$tabs['vanaveda_ayurveda'] = array(
		'label'    => __( 'Ayurvedic Details', 'vanaveda' ),
		'target'   => 'vanaveda_ayurveda_product_data',
		'priority' => 25,
	);
	return $tabs;
}

add_action( 'woocommerce_product_data_panels', 'vanaveda_render_product_data_panel' );
function vanaveda_render_product_data_panel() {
	global $post;
	?>
	<div id="vanaveda_ayurveda_product_data" class="panel woocommerce_options_panel">
		<div class="options_group">
			<?php
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_subtitle',
					'label'       => __( 'Card Subtitle / Pack Note', 'vanaveda' ),
					'placeholder' => __( 'e.g. 200 ml · Cold-pressed sesame base', 'vanaveda' ),
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_badge_text',
					'label'       => __( 'Card Badge Label', 'vanaveda' ),
					'placeholder' => __( 'e.g. Bestseller or Pure Herb', 'vanaveda' ),
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => '_vv_highlights',
					'label'       => __( 'Key Highlights (One per line)', 'vanaveda' ),
					'description' => __( 'Displayed as checkmark bullets on the product page.', 'vanaveda' ),
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => '_vv_ingredients',
					'label'       => __( 'Key Ingredients (Name | Description per line)', 'vanaveda' ),
					'placeholder' => "Bhringraj (Eclipta alba) | Whole-plant decoction · Traditional scalp herb",
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => '_vv_how_to_use',
					'label'       => __( 'How to Use Steps (One per line)', 'vanaveda' ),
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'    => '_vv_precautions',
					'label' => __( 'Precautions & Storage', 'vanaveda' ),
				)
			);
			?>
		</div>
		<div class="options_group">
			<?php
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_net_quantity',
					'label'       => __( 'Net Quantity', 'vanaveda' ),
					'placeholder' => '200 ml (Amber Glass Bottle)',
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_manufacturer',
					'label'       => __( 'Manufacturer Details', 'vanaveda' ),
					'placeholder' => 'Manufacturer Name & Location',
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_batch_expiry',
					'label'       => __( 'Batch & Shelf Life', 'vanaveda' ),
					'placeholder' => 'Printed on outer carton · 24 months shelf life',
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_licence_info',
					'label'       => __( 'Quality & Licence Note', 'vanaveda' ),
					'placeholder' => 'Licence no. & MRP printed on pack',
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_return_note',
					'label'       => __( 'Shipping & Return Note', 'vanaveda' ),
					'placeholder' => '7-day return on unopened packs',
				)
			);
			?>
		</div>
		<div class="options_group">
			<?php
			woocommerce_wp_text_input(
				array(
					'id'          => '_vv_seo_title',
					'label'       => __( 'SEO Meta Title', 'vanaveda' ),
					'placeholder' => __( 'e.g. Zero Pain Oil – Ayurvedic Joint & Knee Pain Relief Oil | Namo Ayurveda', 'vanaveda' ),
					'description' => __( 'Optional custom title for Google Search (50–60 chars recommended).', 'vanaveda' ),
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => '_vv_seo_desc',
					'label'       => __( 'SEO Meta Description', 'vanaveda' ),
					'placeholder' => __( 'Concise 140–155 character summary with key benefits and ingredients for Google.', 'vanaveda' ),
				)
			);
			?>
		</div>
	</div>
	<?php
}

add_action( 'woocommerce_process_product_meta', 'vanaveda_save_product_meta' );
function vanaveda_save_product_meta( $post_id ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$text_keys = array(
		'_vv_subtitle',
		'_vv_badge_text',
		'_vv_net_quantity',
		'_vv_manufacturer',
		'_vv_batch_expiry',
		'_vv_licence_info',
		'_vv_return_note',
		'_vv_seo_title',
	);
	foreach ( $text_keys as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	$textarea_keys = array( '_vv_highlights', '_vv_ingredients', '_vv_how_to_use', '_vv_precautions', '_vv_seo_desc' );
	foreach ( $textarea_keys as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}

/**
 * Admin Tool: Tools -> Sync Product Images.
 * Imports local theme studio WebP images directly into WordPress Media Library
 * and attaches them to WooCommerce products (no HTTP loopback or CSV needed).
 */
add_action( 'admin_menu', 'vanaveda_register_sync_images_tool' );
function vanaveda_register_sync_images_tool() {
	add_management_page(
		__( 'Sync Studio Product Images', 'vanaveda' ),
		__( 'Sync Product Images', 'vanaveda' ),
		'manage_options',
		'vv-sync-product-images',
		'vanaveda_render_sync_product_images_page'
	);
}

/**
 * Import or reuse a local theme image file as a WordPress Media Library attachment.
 *
 * @param string $rel_path Relative path inside theme directory.
 * @param int    $parent_id Product post ID.
 * @param string $alt_text Image alt text.
 * @return int Attachment ID or 0 on failure.
 */
function vanaveda_import_theme_image_attachment( $rel_path, $parent_id = 0, $alt_text = '' ) {
	$abs_path = VANAVEDA_DIR . $rel_path;
	if ( ! file_exists( $abs_path ) ) {
		return 0;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_vv_source_rel',
			'meta_value'     => $rel_path,
		)
	);
	if ( ! empty( $existing ) ) {
		return (int) $existing[0];
	}

	$bits = file_get_contents( $abs_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $bits ) {
		return 0;
	}
	$filename = wp_basename( $abs_path );
	$upload   = wp_upload_bits( $filename, null, $bits );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return 0;
	}

	$filetype = wp_check_filetype( $upload['file'], null );
	$attach_id = wp_insert_attachment(
		array(
			'guid'           => $upload['url'],
			'post_mime_type' => $filetype['type'] ?: 'image/webp',
			'post_title'     => preg_replace( '/\.[^.]+$/', '', $filename ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$parent_id
	);
	if ( is_wp_error( $attach_id ) || ! $attach_id ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
	if ( is_array( $attach_data ) ) {
		wp_update_attachment_metadata( $attach_id, $attach_data );
	}
	update_post_meta( $attach_id, '_vv_source_rel', $rel_path );
	if ( '' !== $alt_text ) {
		update_post_meta( $attach_id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
	}
	return (int) $attach_id;
}

function vanaveda_render_sync_product_images_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$results = array();
	if ( isset( $_POST['vv_sync_images_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vv_sync_images_nonce'] ) ), 'vv_sync_images_action' ) ) {
		if ( function_exists( 'wc_get_products' ) ) {
			$catalog_map = array(
				'VV-01'       => array( '/assets/images/products/she-feel-combo.webp', '/assets/images/hover/she-feel-combo-ointment-oil.webp', '/assets/images/gallery/she-feel-combo-ointment-oil-benefits.webp', '/assets/images/gallery/herbs-women.webp' ),
				'VV-02'       => array( '/assets/images/products/zero-pain-oil.webp', '/assets/images/hover/zero-pain-oil.webp', '/assets/images/gallery/zero-pain-oil-benefits.webp', '/assets/images/gallery/usage-oil.webp', '/assets/images/gallery/herbs-pain.webp' ),
				'VV-03'       => array( '/assets/images/products/she-feel-capsule.webp', '/assets/images/hover/she-feel-capsule.webp', '/assets/images/gallery/she-feel-capsule-benefits.webp', '/assets/images/gallery/usage-capsule.webp', '/assets/images/gallery/herbs-women.webp' ),
				'VV-04'       => array( '/assets/images/products/kabjkaatu-churn.webp', '/assets/images/hover/kabjkaatu-churn.webp', '/assets/images/gallery/kabjkaatu-churn-benefits.webp', '/assets/images/gallery/usage-churn.webp', '/assets/images/gallery/herbs-digestive.webp' ),
				'VV-05'       => array( '/assets/images/products/ayurvedic-pain-oil.webp', '/assets/images/hover/ayurvedic-pain-oil.webp', '/assets/images/gallery/ayurvedic-pain-oil-benefits.webp', '/assets/images/gallery/usage-oil.webp', '/assets/images/gallery/herbs-pain.webp' ),
				'VV-06'       => array( '/assets/images/products/awaji-x-capsule.webp', '/assets/images/hover/awaji-x-capsule.webp', '/assets/images/gallery/awaji-x-capsule-benefits.webp', '/assets/images/gallery/usage-capsule.webp', '/assets/images/gallery/herbs-vitality.webp' ),
				'VV-07'       => array( '/assets/images/products/balina-capsule.webp', '/assets/images/hover/balina-capsule.webp', '/assets/images/gallery/balina-capsule-benefits.webp', '/assets/images/gallery/usage-capsule.webp', '/assets/images/gallery/herbs-vitality.webp' ),
				'VV-08'       => array( '/assets/images/products/zero-pain-capsule.webp', '/assets/images/hover/zero-pain-capsule.webp', '/assets/images/gallery/zero-pain-capsule-benefits.webp', '/assets/images/gallery/zero-pain-capsule-why.webp', '/assets/images/gallery/zero-pain-capsule-who.webp' ),
				'VV-COMBO-01' => array( '/assets/images/combos/combo-zero-pain-complete-care.webp', '/assets/images/hover/combo-zero-pain-complete-care.webp', '/assets/images/gallery/combo-zero-pain-complete-care-benefits.webp', '/assets/images/gallery/herbs-combo.webp' ),
				'VV-COMBO-02' => array( '/assets/images/combos/combo-she-feel-hair-free.webp', '/assets/images/hover/combo-she-feel-hair-free.webp', '/assets/images/gallery/combo-she-feel-hair-free-benefits.webp', '/assets/images/gallery/herbs-women.webp' ),
				'VV-COMBO-03' => array( '/assets/images/combos/combo-zero-pain-twin-pack.webp', '/assets/images/hover/combo-zero-pain-twin-pack.webp', '/assets/images/gallery/combo-zero-pain-twin-pack-benefits.webp', '/assets/images/gallery/herbs-pain.webp' ),
				'VV-COMBO-04' => array( '/assets/images/combos/combo-pain-relief-power.webp', '/assets/images/hover/combo-pain-relief-power.webp', '/assets/images/gallery/combo-pain-relief-power-benefits.webp', '/assets/images/gallery/herbs-pain.webp' ),
				'VV-COMBO-05' => array( '/assets/images/combos/combo-digestive-wellness.webp', '/assets/images/hover/combo-digestive-wellness.webp', '/assets/images/gallery/combo-digestive-wellness-benefits.webp', '/assets/images/gallery/herbs-digestive.webp' ),
			);
			$slug_to_sku = array(
				'she-feel-combo'                    => 'VV-01',
				'she-feel-combo-ointment-oil'       => 'VV-01',
				'zero-pain-oil'                     => 'VV-02',
				'she-feel-capsule'                  => 'VV-03',
				'kabjkaatu-churn'                   => 'VV-04',
				'ayurvedic-pain-oil'                => 'VV-05',
				'awaji-x-capsule'                   => 'VV-06',
				'balina-capsule'                    => 'VV-07',
				'zero-pain-capsule'                 => 'VV-08',
				'combo-zero-pain-complete-care'     => 'VV-COMBO-01',
				'zero-pain-complete-care-combo'     => 'VV-COMBO-01',
				'combo-she-feel-hair-free'          => 'VV-COMBO-02',
				'she-feel-hair-free-complete-combo' => 'VV-COMBO-02',
				'combo-zero-pain-twin-pack'         => 'VV-COMBO-03',
				'zero-pain-oil-twin-pack'           => 'VV-COMBO-03',
				'combo-pain-relief-power'           => 'VV-COMBO-04',
				'pain-relief-power-combo'           => 'VV-COMBO-04',
				'combo-digestive-wellness'          => 'VV-COMBO-05',
				'digestive-wellness-combo'          => 'VV-COMBO-05',
			);

			$products = wc_get_products( array( 'limit' => -1, 'status' => 'any' ) );
			foreach ( $products as $prod ) {
				$sku  = strtoupper( trim( (string) $prod->get_sku() ) );
				$slug = strtolower( trim( (string) $prod->get_slug() ) );
				$key  = isset( $catalog_map[ $sku ] ) ? $sku : ( $slug_to_sku[ $slug ] ?? '' );
				if ( '' === $key || empty( $catalog_map[ $key ] ) ) {
					continue;
				}
				$ids = array();
				foreach ( $catalog_map[ $key ] as $rel ) {
					$att_id = vanaveda_import_theme_image_attachment( $rel, $prod->get_id(), $prod->get_name() );
					if ( $att_id > 0 ) {
						$ids[] = $att_id;
					}
				}
				if ( ! empty( $ids ) ) {
					$prod->set_image_id( $ids[0] );
					$prod->set_gallery_image_ids( array_slice( $ids, 1 ) );
					$prod->save();
					$results[] = sprintf( '%s (%s) — %d images synced', $prod->get_name(), $key, count( $ids ) );
				}
			}
			if ( function_exists( 'vanaveda_flush_search_catalog_cache' ) ) {
				vanaveda_flush_search_catalog_cache();
			}
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Sync Studio Product Images to Media Library', 'vanaveda' ); ?></h1>
		<p><?php esc_html_e( 'Click the button below to import all new studio WebP product, hover, and gallery images directly into the WordPress Media Library and attach them to your WooCommerce products.', 'vanaveda' ); ?></p>
		<?php if ( ! empty( $results ) ) : ?>
			<div class="notice notice-success">
				<p><strong><?php esc_html_e( 'Updated products:', 'vanaveda' ); ?></strong></p>
				<ul style="list-style:disc;padding-left:20px;">
					<?php foreach ( $results as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'vv_sync_images_action', 'vv_sync_images_nonce' ); ?>
			<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Sync New WebP Images Now', 'vanaveda' ); ?></button>
		</form>
	</div>
	<?php
}
