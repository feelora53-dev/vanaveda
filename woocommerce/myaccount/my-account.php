<?php
/**
 * WooCommerce Minimalist My Account Shell Wrapper.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	do_action( 'woocommerce_account_content' );
	return;
}
?>
<main id="main-content" class="flex-1">
	<?php get_template_part( 'template-parts/components/breadcrumb' ); ?>

	<section class="vv-min-container py-6 lg:py-10 pb-14">
		<?php wc_print_notices(); ?>

		<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
			<?php get_template_part( 'template-parts/account/navigation' ); ?>

			<div class="lg:col-span-9 flex flex-col gap-8">
				<?php do_action( 'woocommerce_account_content' ); ?>
			</div>
		</div>
	</section>
</main>
<?php