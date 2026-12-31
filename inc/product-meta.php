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
