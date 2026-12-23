<?php
/**
 * Gutenberg Block Patterns for editable VanaVeda Storefront & Content sections.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'vanaveda_register_block_patterns' );
function vanaveda_register_block_patterns() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'vanaveda/hero-storefront',
		array(
			'title'       => __( 'VanaVeda Storefront Hero', 'vanaveda' ),
			'categories'  => array( 'vanaveda' ),
			'description' => __( 'Split editorial hero card in Light Sage matching the Stitch storefront.', 'vanaveda' ),
			'content'     => '<!-- wp:group {"className":"max-w-[1280px] mx-auto px-4 lg:px-6 py-4 lg:py-6"} --><div class="wp-block-group max-w-[1280px] mx-auto px-4 lg:px-6 py-4 lg:py-6"><!-- wp:heading {"level":1,"className":"font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"} --><h1 class="wp-block-heading font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface">Traditional Ayurvedic Formulations from Trusted Indian Houses</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"font-body text-body-md lg:text-body-lg text-on-surface-variant"} --><p class="font-body text-body-md lg:text-body-lg text-on-surface-variant">Explore classical tailams, cold-pressed herbal oils, raw churnas, and daily botanical tonics sourced directly from verified regional brands across India.</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'vanaveda/why-shop-with-us',
		array(
			'title'      => __( 'VanaVeda Why Shop With Us (4 Cards)', 'vanaveda' ),
			'categories' => array( 'vanaveda' ),
			'content'    => '<!-- wp:group {"className":"max-w-[1280px] mx-auto px-4 lg:px-6 py-8"} --><div class="wp-block-group max-w-[1280px] mx-auto px-4 lg:px-6 py-8"><!-- wp:heading {"className":"font-headline text-headline-md text-on-surface"} --><h2 class="wp-block-heading font-headline text-headline-md text-on-surface">Why Shop With Us</h2><!-- /wp:heading --></div><!-- /wp:group -->',
		)
	);
}
