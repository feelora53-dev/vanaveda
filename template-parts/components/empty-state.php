<?php
/**
 * Reusable Empty State Card (Cart, Wishlist, Search, Orders, Addresses).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$icon        = $args['icon'] ?? 'shopping_bag';
$title       = $args['title'] ?? __( 'Nothing here yet', 'vanaveda' );
$description = $args['description'] ?? '';
$cta_label   = $args['cta_label'] ?? __( 'Continue Shopping', 'vanaveda' );
$cta_url     = $args['cta_url'] ?? vanaveda_shop_url();
$sec_label   = $args['sec_label'] ?? '';
$sec_url     = $args['sec_url'] ?? '';
?>
<section class="rounded-lg bg-surface-container-low border border-outline-variant p-8 lg:p-12 flex flex-col items-center text-center gap-4">
	<span class="w-16 h-16 rounded-full bg-surface-container border border-outline-variant flex items-center justify-center text-primary">
		<?php echo vanaveda_icon( $icon, 'text-[30px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</span>
	<div class="max-w-md flex flex-col gap-1.5">
		<h1 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-surface"><?php echo esc_html( $title ); ?></h1>
		<?php if ( $description ) : ?>
			<p data-design-text-token="body-md" class="font-body text-body-md text-on-surface-variant text-pretty"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
	</div>
	<div class="flex flex-wrap items-center justify-center gap-3 pt-2">
		<a href="<?php echo esc_url( $cta_url ); ?>" class="min-h-[44px] px-6 py-2.5 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-lg inline-flex items-center gap-2 transition-colors">
			<span><?php echo esc_html( $cta_label ); ?></span>
		</a>
		<?php if ( $sec_label && $sec_url ) : ?>
			<a href="<?php echo esc_url( $sec_url ); ?>" class="min-h-[44px] px-6 py-2.5 rounded border border-primary text-primary hover:bg-surface-container font-label text-label-lg inline-flex items-center gap-2 transition-colors">
				<span><?php echo esc_html( $sec_label ); ?></span>
			</a>
		<?php endif; ?>
	</div>
</section>
