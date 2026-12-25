<?php
/**
 * Agent Discoverability endpoints: /llms.txt and /.well-known/ard.json.
 *
 * Served early on `init` to avoid WordPress 404 query overhead and timeouts.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'vanaveda_serve_agent_discoverability_endpoints', 1 );
function vanaveda_serve_agent_discoverability_endpoints() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path    = (string) wp_parse_url( $req_uri, PHP_URL_PATH );
	$path    = '/' . trim( $path, '/' );

	if ( '/llms.txt' === $path ) {
		$brand_name = function_exists( 'vanaveda_get_brand_name' ) ? vanaveda_get_brand_name() : get_bloginfo( 'name' );
		$shop_url   = function_exists( 'vanaveda_shop_url' ) ? vanaveda_shop_url() : home_url( '/shop/' );

		$lines = array(
			'# ' . $brand_name,
			'',
			'> Authentic Ayurvedic formulations, herbal combos, and Vaidya consultations.',
			'',
			'## Store Sections',
			'- [Shop All Formulations](' . esc_url_raw( $shop_url ) . '): Browse all Ayurvedic oils, capsules, powders, and wellness kits.',
			'- [Homepage](' . esc_url_raw( home_url( '/' ) ) . '): Featured bestsellers, combo deals, customer reviews, and wellness categories.',
			'- [About Us](' . esc_url_raw( home_url( '/about-us/' ) ) . '): Brand story, GMP/AYUSH quality standards, and Ayurvedic philosophy.',
			'- [Consult a Vaidya](' . esc_url_raw( home_url( '/consult-vaidya/' ) ) . '): Book a consultation with an Ayurvedic specialist.',
			'- [Track Order](' . esc_url_raw( home_url( '/track-order/' ) ) . '): Check live order and shipping status.',
			'- [Contact Us](' . esc_url_raw( home_url( '/contact/' ) ) . '): Customer support and WhatsApp assistance.',
		);

		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	if ( '/.well-known/ard.json' === $path || '/.well-known/ai-catalog.json' === $path ) {
		$brand_name = function_exists( 'vanaveda_get_brand_name' ) ? vanaveda_get_brand_name() : get_bloginfo( 'name' );
		$host       = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( '' === $host ) {
			$host = 'localhost';
		}

		$manifest = array(
			'specVersion' => '1.0',
			'host'        => array(
				'displayName' => $brand_name,
				'identifier'  => $host,
			),
			'entries'     => array(
				array(
					'identifier'            => 'urn:air:' . $host . ':docs:llms',
					'displayName'           => $brand_name . ' Store Guide (llms.txt)',
					'type'                  => 'text/markdown',
					'url'                   => esc_url_raw( home_url( '/llms.txt' ) ),
					'description'           => 'Structured Markdown summary of ' . $brand_name . ' Ayurvedic products, combo deals, and Vaidya consultation services.',
					'representativeQueries' => array(
						'What Ayurvedic products does ' . $brand_name . ' offer?',
						'Where can I buy pain relief and digestive wellness combos?',
						'How do I book an Ayurvedic Vaidya consultation?',
					),
				),
			),
		);

		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "\n";
		exit;
	}
}

add_action( 'wp_head', 'vanaveda_output_ard_link_tag', 5 );
function vanaveda_output_ard_link_tag() {
	echo '<link rel="ard" type="application/json" href="' . esc_url( home_url( '/.well-known/ard.json' ) ) . '">' . "\n";
}
