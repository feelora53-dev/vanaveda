<?php
/**
 * Reusable Stitch Brand Interactive Card (card-interactive).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$brand = $args['brand'] ?? array();
if ( empty( $brand ) ) {
	return;
}
$name        = $brand['name'] ?? '';
$count_label = $brand['count_label'] ?? '';
$desc        = $brand['description'] ?? '';
$icon        = $brand['icon'] ?? 'eco';
$url         = $brand['url'] ?? vanaveda_shop_url();
$letter      = strtoupper( substr( $name, 0, 1 ) );
$cats        = $brand['category'] ?? 'all';
?>
<a href="<?php echo esc_url( $url ); ?>" data-brand-card data-letter="<?php echo esc_attr( $letter ); ?>" data-cats="<?php echo esc_attr( $cats ); ?>" data-component-id="card-interactive" data-component-type="card" data-component-variant="interactive" class="h-full flex flex-col justify-between p-5 rounded-md bg-surface-container-low border border-outline-variant hover:border-primary transition-colors duration-state-change ease-state-change gap-3">
	<div class="flex items-center justify-between gap-3">
		<div class="w-12 h-12 rounded bg-surface-container flex items-center justify-center text-primary">
			<?php echo vanaveda_icon( $icon, 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php if ( $count_label ) : ?>
			<span data-design-text-token="label-sm" class="font-label text-label-sm text-primary bg-primary-container px-2.5 py-1 rounded-full tabular-nums"><?php echo esc_html( $count_label ); ?></span>
		<?php endif; ?>
	</div>
	<div>
		<h3 data-design-text-token="title-md" class="font-title text-title-md text-on-surface"><?php echo esc_html( $name ); ?></h3>
		<?php if ( $desc ) : ?>
			<p data-design-text-token="body-md" class="font-body text-body-md text-on-surface-variant mt-1 text-pretty"><?php echo esc_html( $desc ); ?></p>
		<?php endif; ?>
	</div>
	<div class="flex items-center gap-1 text-primary font-label text-label-md">
		<span data-design-text-token="label-md"><?php esc_html_e( 'Explore Brand', 'vanaveda' ); ?></span>
		<?php echo vanaveda_icon( 'arrow_forward', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</a>
