<?php
/**
 * Catalog Filter Form (Reusable in Desktop Sidebar & Mobile Filter Drawer).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$action_url     = $args['action_url'] ?? vanaveda_shop_url();
$hide_brand     = true; // Single-brand storefront filters by category, concern, form, and price.
$selected_cats  = isset( $_GET['vv_cat'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_cat'] ) ) : array();
$selected_brand = isset( $_GET['vv_brand'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_brand'] ) ) : array();
$selected_price = isset( $_GET['vv_price'] ) ? sanitize_key( wp_unslash( $_GET['vv_price'] ) ) : '';
$selected_rate  = isset( $_GET['vv_rating'] ) ? sanitize_text_field( wp_unslash( $_GET['vv_rating'] ) ) : '';
$instock        = ! empty( $_GET['vv_instock'] );
$selected_forms = isset( $_GET['vv_form'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['vv_form'] ) ) : array();

$cat_terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 8 ) );
$brand_terms = taxonomy_exists( 'product_brand' ) ? get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true, 'number' => 10 ) ) : array();
?>
<form action="<?php echo esc_url( $action_url ); ?>" method="get" data-vv-filter-form class="flex flex-col gap-6">
	<?php if ( is_search() && get_search_query() ) : ?>
		<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>

	<div class="flex items-center justify-between border-b border-outline-variant pb-3">
		<h2 data-design-text-token="title-md" class="font-title text-title-md text-on-surface"><?php esc_html_e( 'Filters', 'vanaveda' ); ?></h2>
		<a href="<?php echo esc_url( $action_url ); ?>" data-vv-filter-clear data-design-text-token="label-sm" class="font-label text-label-sm text-primary hover:underline"><?php esc_html_e( 'Clear All', 'vanaveda' ); ?></a>
	</div>

	<?php if ( ! empty( $cat_terms ) && ! is_wp_error( $cat_terms ) ) : ?>
		<fieldset class="flex flex-col gap-2.5 border-b border-outline-variant pb-5">
			<legend data-design-text-token="title-sm" class="font-title text-title-sm text-on-surface mb-1"><?php esc_html_e( 'Category', 'vanaveda' ); ?></legend>
			<?php foreach ( $cat_terms as $ct ) :
				if ( 'uncategorized' === $ct->slug ) {
					continue;
				}
				?>
				<label class="flex items-center justify-between gap-2 cursor-pointer">
					<span class="flex items-center gap-2.5">
						<input type="checkbox" name="vv_cat[]" value="<?php echo esc_attr( $ct->slug ); ?>" <?php checked( in_array( $ct->slug, $selected_cats, true ) ); ?> class="rounded-sm border-outline text-primary focus:ring-primary">
						<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php echo esc_html( $ct->name ); ?></span>
					</span>
					<span data-design-text-token="label-sm" class="font-label text-label-sm text-on-surface-variant tabular-nums"><?php echo esc_html( $ct->count ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
	<?php endif; ?>

	<?php if ( ! $hide_brand && ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) : ?>
		<fieldset class="flex flex-col gap-2.5 border-b border-outline-variant pb-5">
			<legend data-design-text-token="title-sm" class="font-title text-title-sm text-on-surface mb-1"><?php esc_html_e( 'Brand', 'vanaveda' ); ?></legend>
			<?php foreach ( $brand_terms as $bt ) : ?>
				<label class="flex items-center justify-between gap-2 cursor-pointer">
					<span class="flex items-center gap-2.5">
						<input type="checkbox" name="vv_brand[]" value="<?php echo esc_attr( $bt->slug ); ?>" <?php checked( in_array( $bt->slug, $selected_brand, true ) ); ?> class="rounded-sm border-outline text-primary focus:ring-primary">
						<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php echo esc_html( $bt->name ); ?></span>
					</span>
					<span data-design-text-token="label-sm" class="font-label text-label-sm text-on-surface-variant tabular-nums"><?php echo esc_html( $bt->count ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
	<?php endif; ?>

	<!-- Price Range -->
	<fieldset class="flex flex-col gap-2.5 border-b border-outline-variant pb-5">
		<legend data-design-text-token="title-sm" class="font-title text-title-sm text-on-surface mb-1"><?php esc_html_e( 'Price Range', 'vanaveda' ); ?></legend>
		<?php
		$price_opts = array(
			'under-300' => __( 'Under ₹300', 'vanaveda' ),
			'300-600'   => __( '₹300 – ₹600', 'vanaveda' ),
			'600-1000'  => __( '₹600 – ₹1,000', 'vanaveda' ),
			'over-1000' => __( 'Above ₹1,000', 'vanaveda' ),
		);
		foreach ( $price_opts as $val => $lbl ) :
			?>
			<label class="flex items-center gap-2.5 cursor-pointer">
				<input type="radio" name="vv_price" value="<?php echo esc_attr( $val ); ?>" <?php checked( $selected_price, $val ); ?> class="border-outline text-primary focus:ring-primary">
				<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php echo esc_html( $lbl ); ?></span>
			</label>
		<?php endforeach; ?>
	</fieldset>

	<!-- Customer Rating -->
	<fieldset class="flex flex-col gap-2.5 border-b border-outline-variant pb-5">
		<legend data-design-text-token="title-sm" class="font-title text-title-sm text-on-surface mb-1"><?php esc_html_e( 'Customer Rating', 'vanaveda' ); ?></legend>
		<label class="flex items-center gap-2.5 cursor-pointer">
			<input type="radio" name="vv_rating" value="4.5" <?php checked( $selected_rate, '4.5' ); ?> class="border-outline text-primary focus:ring-primary">
			<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php esc_html_e( '4.5 ★ & above', 'vanaveda' ); ?></span>
		</label>
		<label class="flex items-center gap-2.5 cursor-pointer">
			<input type="radio" name="vv_rating" value="4" <?php checked( $selected_rate, '4' ); ?> class="border-outline text-primary focus:ring-primary">
			<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php esc_html_e( '4.0 ★ & above', 'vanaveda' ); ?></span>
		</label>
	</fieldset>

	<!-- Availability -->
	<fieldset class="flex flex-col gap-2.5 border-b border-outline-variant pb-5">
		<legend data-design-text-token="title-sm" class="font-title text-title-sm text-on-surface mb-1"><?php esc_html_e( 'Availability', 'vanaveda' ); ?></legend>
		<label class="flex items-center gap-2.5 cursor-pointer">
			<input type="checkbox" name="vv_instock" value="1" <?php checked( $instock ); ?> class="rounded-sm border-outline text-primary focus:ring-primary">
			<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php esc_html_e( 'In Stock Only', 'vanaveda' ); ?></span>
		</label>
	</fieldset>

	<!-- Formulation Type -->
	<fieldset class="flex flex-col gap-2.5">
		<legend data-design-text-token="title-sm" class="font-title text-title-sm text-on-surface mb-1"><?php esc_html_e( 'Formulation Type', 'vanaveda' ); ?></legend>
		<?php
		$form_opts = array(
			'oil-tailam'       => __( 'Oil / Tailam', 'vanaveda' ),
			'churna-powder'    => __( 'Churna / Powder', 'vanaveda' ),
			'tablets-capsules' => __( 'Tablets & Capsules', 'vanaveda' ),
			'herbal-juices'    => __( 'Herbal Juices', 'vanaveda' ),
		);
		foreach ( $form_opts as $fval => $flbl ) :
			?>
			<label class="flex items-center gap-2.5 cursor-pointer">
				<input type="checkbox" name="vv_form[]" value="<?php echo esc_attr( $fval ); ?>" <?php checked( in_array( $fval, $selected_forms, true ) ); ?> class="rounded-sm border-outline text-primary focus:ring-primary">
				<span data-design-text-token="body-md" class="font-body text-body-md text-on-surface"><?php echo esc_html( $flbl ); ?></span>
			</label>
		<?php endforeach; ?>
	</fieldset>

	<button type="submit" class="w-full min-h-[44px] px-4 py-2.5 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors">
		<?php esc_html_e( 'Apply Filters', 'vanaveda' ); ?>
	</button>
</form>
