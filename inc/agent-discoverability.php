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
		$brand_name = function_exists( 'vanaveda_brand_name' ) ? vanaveda_brand_name() : get_bloginfo( 'name' );
		$shop_url   = function_exists( 'vanaveda_shop_url' ) ? vanaveda_shop_url() : home_url( '/shop/' );
		$is_public  = (bool) get_option( 'blog_public' );

		$cached_llms = get_transient( 'vanaveda_llms_txt_v2' );
		if ( false === $cached_llms || ! is_string( $cached_llms ) ) {
			$email = function_exists( 'vanaveda_setting' ) ? (string) vanaveda_setting( 'support_email', '' ) : '';
			$addr  = function_exists( 'vanaveda_setting' ) ? (string) vanaveda_setting( 'office_address', '' ) : '';

			$lines = array(
				'# ' . $brand_name,
				'',
				'> Indian Ayurvedic wellness brand (Est. 2013, Hanumangarh, Rajasthan) offering classical & modern Ayurvedic oils, churnas, capsules, wellness combos, and Vaidya consultations across India.',
				'',
				'## Brand Overview',
				'- **Company:** ' . $brand_name . ' Private Limited (Established 2013)',
				'- **Location:** ' . ( '' !== $addr ? $addr : 'Hanumangarh, Rajasthan 335513, India' ),
			);
			if ( '' !== $email ) {
				$lines[] = '- **Support Email:** ' . $email;
			}
			$lines[] = '- **Core Categories:** Pain Relief, Digestive Wellness, Women\'s Wellness, General Wellness, Ayurvedic Combos';
			$lines[] = '';
			$lines[] = '## Store Sections';
			$lines[] = '- [Shop All Formulations](' . esc_url_raw( $shop_url ) . '): Browse all Ayurvedic oils, capsules, churnas, and wellness combos.';
			$lines[] = '- [Homepage](' . esc_url_raw( home_url( '/' ) ) . '): Featured bestsellers, combo deals, customer reviews, and wellness categories.';
			$lines[] = '- [About Us](' . esc_url_raw( home_url( '/about-us/' ) ) . '): Brand story since 2013, hygienic small-batch preparation, and Ayurvedic philosophy.';
			$lines[] = '- [Consult an Ayurvedic Expert](' . esc_url_raw( home_url( '/consult-expert/' ) ) . '): Book a consultation with an Ayurvedic specialist.';
			$lines[] = '- [Track Order](' . esc_url_raw( home_url( '/track-order/' ) ) . '): Check live order and shipping status.';
			$lines[] = '- [Contact Us](' . esc_url_raw( home_url( '/contact-us/' ) ) . '): Customer support and WhatsApp assistance.';

			if ( function_exists( 'vanaveda_get_search_catalog' ) ) {
				$catalog = vanaveda_get_search_catalog();
				if ( ! empty( $catalog ) && is_array( $catalog ) ) {
					$lines[] = '';
					$lines[] = '## Notable Products & Formulations';
					foreach ( array_slice( $catalog, 0, 24 ) as $item ) {
						$p_title = ! empty( $item['title'] ) ? (string) $item['title'] : '';
						$p_url   = ! empty( $item['url'] ) ? (string) $item['url'] : '';
						$p_cat   = ! empty( $item['cat'] ) ? (string) $item['cat'] : 'Ayurveda';
						$p_price = ! empty( $item['price'] ) ? (string) $item['price'] : '';
						if ( '' === $p_title || '' === $p_url ) {
							continue;
						}
						$meta_str = $p_cat . ( '' !== $p_price ? ' · ' . $p_price : '' );
						$lines[]  = '- [' . $p_title . '](' . esc_url_raw( $p_url ) . ') (' . $meta_str . ')';
					}
				}
			}

			$lines[] = '';
			$lines[] = '## Common Customer Questions';
			$lines[] = '- **Joint, knee, or back pain relief:** Zero Pain Oil and Zero Pain Capsule (Pain Relief)';
			$lines[] = '- **Constipation, gas, acidity, or digestion:** Kabjkaatu Churn (Digestive Wellness)';
			$lines[] = '- **Women\'s wellness & unwanted hair care:** She-Feel Capsule, She-Feel Combo (Ointment & Oil), and She-Feel Hair-Free Complete Combo';
			$lines[] = '- **Daily stamina, energy, sleep & immunity:** Balina Capsule and Awaji-X Capsule (General Wellness)';

			$cached_llms = implode( "\n", $lines ) . "\n";
			set_transient( 'vanaveda_llms_txt_v2', $cached_llms, 12 * HOUR_IN_SECONDS );
		}

		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( $is_public ? 'X-Robots-Tag: noindex' : 'X-Robots-Tag: noindex, nofollow' );
		header( 'Cache-Control: public, max-age=3600' );
		echo $cached_llms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	if ( '/.well-known/ard.json' === $path || '/.well-known/ai-catalog.json' === $path ) {
		$brand_name = function_exists( 'vanaveda_brand_name' ) ? vanaveda_brand_name() : get_bloginfo( 'name' );
		$is_public  = (bool) get_option( 'blog_public' );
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
					'description'           => 'Structured Markdown summary of ' . $brand_name . ' Ayurvedic products, categories, combo deals, and Vaidya consultation services.',
					'representativeQueries' => array(
						'What Ayurvedic products does ' . $brand_name . ' offer?',
						'Best Ayurvedic oil for joint and knee pain in India',
						'Ayurvedic churn for constipation and digestion',
						'How do I book an Ayurvedic Vaidya consultation?',
					),
				),
			),
		);

		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );
		if ( ! $is_public ) {
			header( 'X-Robots-Tag: noindex, nofollow' );
		}
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "\n";
		exit;
	}
}

add_action( 'wp_head', 'vanaveda_output_ard_link_tag', 5 );
function vanaveda_output_ard_link_tag() {
	echo '<link rel="ard" type="application/json" href="' . esc_url( home_url( '/.well-known/ard.json' ) ) . '">' . "\n";
}
