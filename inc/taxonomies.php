<?php
/**
 * Custom Taxonomies: Brand (product_brand), Concern (product_concern), Ingredient (product_ingredient).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'vanaveda_register_taxonomies', 20 );
function vanaveda_register_taxonomies() {
	if ( ! post_type_exists( 'product' ) ) {
		return;
	}

	// Register product_brand only if WooCommerce or another plugin has not already registered it.
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		register_taxonomy(
			'product_brand',
			array( 'product' ),
			array(
				'labels'            => array(
					'name'          => __( 'Brands', 'vanaveda' ),
					'singular_name' => __( 'Brand', 'vanaveda' ),
					'search_items'  => __( 'Search Brands', 'vanaveda' ),
					'all_items'     => __( 'All Brands', 'vanaveda' ),
					'edit_item'     => __( 'Edit Brand', 'vanaveda' ),
					'update_item'   => __( 'Update Brand', 'vanaveda' ),
					'add_new_item'  => __( 'Add New Brand', 'vanaveda' ),
					'menu_name'     => __( 'Brands', 'vanaveda' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'brand', 'with_front' => false ),
			)
		);
	}

	// Ayurvedic Concern taxonomy.
	if ( ! taxonomy_exists( 'product_concern' ) ) {
		register_taxonomy(
			'product_concern',
			array( 'product' ),
			array(
				'labels'            => array(
					'name'          => __( 'Health & Wellness Concerns', 'vanaveda' ),
					'singular_name' => __( 'Concern', 'vanaveda' ),
					'menu_name'     => __( 'Concerns', 'vanaveda' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'concern', 'with_front' => false ),
			)
		);
	}

	// Ayurvedic Key Ingredient taxonomy.
	if ( ! taxonomy_exists( 'product_ingredient' ) ) {
		register_taxonomy(
			'product_ingredient',
			array( 'product' ),
			array(
				'labels'            => array(
					'name'          => __( 'Key Ingredients', 'vanaveda' ),
					'singular_name' => __( 'Ingredient', 'vanaveda' ),
					'menu_name'     => __( 'Ingredients', 'vanaveda' ),
				),
				'hierarchical'      => false,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'ingredient', 'with_front' => false ),
			)
		);
	}
}

/**
 * Ensure product_brand, product_concern, and product_ingredient use WooCommerce archive templates.
 */
add_filter( 'template_include', 'vanaveda_taxonomy_template_router', 20 );
function vanaveda_taxonomy_template_router( $template ) {
	if ( is_tax( 'product_brand' ) ) {
		$brand_tpl = VANAVEDA_DIR . '/woocommerce/taxonomy-product_brand.php';
		if ( file_exists( $brand_tpl ) ) {
			return $brand_tpl;
		}
	}
	if ( is_tax( array( 'product_concern', 'product_ingredient' ) ) ) {
		$cat_tpl = VANAVEDA_DIR . '/woocommerce/taxonomy-product_cat.php';
		if ( file_exists( $cat_tpl ) ) {
			return $cat_tpl;
		}
	}
	return $template;
}
