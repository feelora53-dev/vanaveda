<?php
/**
 * Global HTML Header & Shell Router.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;
$shell = vanaveda_get_shell_type();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-surface text-on-surface font-body antialiased' ); ?>>
<?php wp_body_open(); ?>
<div id="vv-page-progress" class="vv-page-progress" aria-hidden="true"></div>
<div id="vv-net-loader" class="vv-skel-overlay" hidden role="status" aria-live="polite" aria-label="<?php esc_attr_e( 'Loading page content', 'vanaveda' ); ?>">
	<div class="vv-min-container py-8">
		<div class="vv-skel-head">
			<span class="vv-skel-shimmer vv-skel-title"></span>
			<span class="vv-skel-shimmer vv-skel-sub"></span>
		</div>
		<div class="vv-skel-grid">
			<?php for ( $sk = 0; $sk < 8; $sk++ ) : ?>
				<div class="vv-skel-card">
					<div class="vv-skel-shimmer vv-skel-thumb"></div>
					<div class="vv-skel-shimmer vv-skel-line is-lg"></div>
					<div class="vv-skel-shimmer vv-skel-line is-sm"></div>
				</div>
			<?php endfor; ?>
		</div>
	</div>
</div>
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:rounded focus:bg-primary focus:text-on-primary">
	<?php esc_html_e( 'Skip to content', 'vanaveda' ); ?>
</a>
<div class="min-h-screen flex flex-col">
<?php
if ( 'checkout' === $shell ) {
	get_template_part( 'template-parts/header/checkout-header' );
} elseif ( 'auth' === $shell ) {
	get_template_part( 'template-parts/header/auth-header' );
} elseif ( '404' === $shell ) {
	get_template_part( 'template-parts/header/error-header' );
} else {
	get_template_part( 'template-parts/header/site-header' );
}
