<?php
/**
 * Global Footer Router.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$shell = vanaveda_get_shell_type();

if ( 'checkout' === $shell || 'auth' === $shell ) {
	get_template_part( 'template-parts/footer/minimal-footer', null, array( 'shell' => $shell ) );
} else {
	get_template_part( 'template-parts/footer/site-footer' );
}
?>
<?php get_template_part( 'template-parts/auth-modal' ); ?>
<?php
if ( 'checkout' !== $shell && 'auth' !== $shell ) {
	get_template_part( 'template-parts/cart/cart-drawer' );
	get_template_part( 'template-parts/components/ai-consult-widget' );
	get_template_part( 'template-parts/components/welcome-wa-popup' );
}
?>
</div>
<?php wp_footer(); ?>
</body>
</html>
