<?php
/**
 * Multi-brand taxonomy term meta for product_brand.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'vanaveda_register_brand_term_meta', 25 );
function vanaveda_register_brand_term_meta() {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}
	$keys = array(
		'vv_brand_origin',
		'vv_brand_preparation',
		'vv_brand_dispatch',
		'vv_brand_icon',
		'vv_brand_featured',
		'vv_brand_category',
		'vv_brand_banner_url',
	);
	foreach ( $keys as $key ) {
		register_term_meta(
			'product_brand',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => 'vv_brand_banner_url' === $key ? 'esc_url_raw' : 'sanitize_text_field',
				'show_in_rest'      => true,
			)
		);
	}
}

add_action( 'product_brand_add_form_fields', 'vanaveda_brand_add_fields' );
function vanaveda_brand_add_fields() {
	?>
	<div class="form-field">
		<label for="vv_brand_origin"><?php esc_html_e( 'Brand Origin (City, State)', 'vanaveda' ); ?></label>
		<input type="text" name="vv_brand_origin" id="vv_brand_origin" placeholder="e.g. Malappuram, Kerala">
	</div>
	<div class="form-field">
		<label for="vv_brand_preparation"><?php esc_html_e( 'Preparation Method', 'vanaveda' ); ?></label>
		<input type="text" name="vv_brand_preparation" id="vv_brand_preparation" placeholder="e.g. Copper-Vessel Taila Paka">
	</div>
	<div class="form-field">
		<label for="vv_brand_dispatch"><?php esc_html_e( 'Dispatch Type', 'vanaveda' ); ?></label>
		<input type="text" name="vv_brand_dispatch" id="vv_brand_dispatch" placeholder="e.g. Direct Brand Fulfilment">
	</div>
	<div class="form-field">
		<label for="vv_brand_icon"><?php esc_html_e( 'Material Symbol Icon Name', 'vanaveda' ); ?></label>
		<input type="text" name="vv_brand_icon" id="vv_brand_icon" value="eco">
	</div>
	<div class="form-field">
		<label for="vv_brand_category"><?php esc_html_e( 'Specialty Category Slug', 'vanaveda' ); ?></label>
		<input type="text" name="vv_brand_category" id="vv_brand_category" placeholder="hair, skin, digestive, wellness">
	</div>
	<div class="form-field">
		<label for="vv_brand_banner_url"><?php esc_html_e( 'Brand Cover Banner URL', 'vanaveda' ); ?></label>
		<input type="url" name="vv_brand_banner_url" id="vv_brand_banner_url">
	</div>
	<div class="form-field">
		<label><input type="checkbox" name="vv_brand_featured" value="1"> <?php esc_html_e( 'Featured Brand', 'vanaveda' ); ?></label>
	</div>
	<?php
}

add_action( 'product_brand_edit_form_fields', 'vanaveda_brand_edit_fields' );
function vanaveda_brand_edit_fields( $term ) {
	$origin      = get_term_meta( $term->term_id, 'vv_brand_origin', true );
	$preparation = get_term_meta( $term->term_id, 'vv_brand_preparation', true );
	$dispatch    = get_term_meta( $term->term_id, 'vv_brand_dispatch', true );
	$icon        = get_term_meta( $term->term_id, 'vv_brand_icon', true ) ?: 'eco';
	$category    = get_term_meta( $term->term_id, 'vv_brand_category', true );
	$banner      = get_term_meta( $term->term_id, 'vv_brand_banner_url', true );
	$featured    = get_term_meta( $term->term_id, 'vv_brand_featured', true );
	wp_nonce_field( 'vanaveda_save_brand_meta', 'vanaveda_brand_meta_nonce' );
	?>
	<tr class="form-field">
		<th><label for="vv_brand_origin"><?php esc_html_e( 'Brand Origin', 'vanaveda' ); ?></label></th>
		<td><input type="text" name="vv_brand_origin" id="vv_brand_origin" value="<?php echo esc_attr( $origin ); ?>" class="regular-text"></td>
	</tr>
	<tr class="form-field">
		<th><label for="vv_brand_preparation"><?php esc_html_e( 'Preparation Method', 'vanaveda' ); ?></label></th>
		<td><input type="text" name="vv_brand_preparation" id="vv_brand_preparation" value="<?php echo esc_attr( $preparation ); ?>" class="regular-text"></td>
	</tr>
	<tr class="form-field">
		<th><label for="vv_brand_dispatch"><?php esc_html_e( 'Dispatch Type', 'vanaveda' ); ?></label></th>
		<td><input type="text" name="vv_brand_dispatch" id="vv_brand_dispatch" value="<?php echo esc_attr( $dispatch ); ?>" class="regular-text"></td>
	</tr>
	<tr class="form-field">
		<th><label for="vv_brand_icon"><?php esc_html_e( 'Material Symbol Icon', 'vanaveda' ); ?></label></th>
		<td><input type="text" name="vv_brand_icon" id="vv_brand_icon" value="<?php echo esc_attr( $icon ); ?>" class="regular-text"></td>
	</tr>
	<tr class="form-field">
		<th><label for="vv_brand_category"><?php esc_html_e( 'Specialty Category Tag', 'vanaveda' ); ?></label></th>
		<td><input type="text" name="vv_brand_category" id="vv_brand_category" value="<?php echo esc_attr( $category ); ?>" class="regular-text"></td>
	</tr>
	<tr class="form-field">
		<th><label for="vv_brand_banner_url"><?php esc_html_e( 'Banner Image URL', 'vanaveda' ); ?></label></th>
		<td><input type="url" name="vv_brand_banner_url" id="vv_brand_banner_url" value="<?php echo esc_attr( $banner ); ?>" class="regular-text"></td>
	</tr>
	<tr class="form-field">
		<th><?php esc_html_e( 'Featured Brand', 'vanaveda' ); ?></th>
		<td><label><input type="checkbox" name="vv_brand_featured" value="1" <?php checked( $featured, '1' ); ?>> <?php esc_html_e( 'Show in Featured Brands row', 'vanaveda' ); ?></label></td>
	</tr>
	<?php
}

add_action( 'created_product_brand', 'vanaveda_save_brand_meta' );
add_action( 'edited_product_brand', 'vanaveda_save_brand_meta' );
function vanaveda_save_brand_meta( $term_id ) {
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	if ( isset( $_POST['vanaveda_brand_meta_nonce'] ) && ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanaveda_brand_meta_nonce'] ) ), 'vanaveda_save_brand_meta' ) ) {
		return;
	}
	$text_fields = array( 'vv_brand_origin', 'vv_brand_preparation', 'vv_brand_dispatch', 'vv_brand_icon', 'vv_brand_category' );
	foreach ( $text_fields as $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			update_term_meta( $term_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
		}
	}
	if ( isset( $_POST['vv_brand_banner_url'] ) ) {
		update_term_meta( $term_id, 'vv_brand_banner_url', esc_url_raw( wp_unslash( $_POST['vv_brand_banner_url'] ) ) );
	}
	update_term_meta( $term_id, 'vv_brand_featured', isset( $_POST['vv_brand_featured'] ) ? '1' : '0' );
}
