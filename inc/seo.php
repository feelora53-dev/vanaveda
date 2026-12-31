<?php
/**
 * Built-in Zero-Load SEO, Open Graph, Robots & JSON-LD Schema Module.
 *
 * Automatically yields if Yoast SEO or Rank Math is activated later.
 * Respects WordPress Settings -> Reading "Discourage search engines" (blog_public = 0)
 * on staging/testing domains, while permanently setting noindex,follow on search,
 * cart, checkout, and account pages even after going live.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check whether an external SEO plugin handles meta/schema output.
 */
function vanaveda_has_external_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

/**
 * Clean a string for meta description / JSON-LD usage and cap length cleanly.
 *
 * @param string $text Raw text or HTML.
 * @param int    $max  Maximum character length.
 * @return string
 */
function vanaveda_seo_trim( $text, $max = 155 ) {
	$clean = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) );
	if ( '' === $clean ) {
		return '';
	}
	$len_fn = function_exists( 'mb_strlen' ) ? 'mb_strlen' : 'strlen';
	$sub_fn = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';
	if ( $len_fn( $clean ) <= $max ) {
		return $clean;
	}
	$cut = $sub_fn( $clean, 0, $max - 1 );
	$sp  = strrpos( $cut, ' ' );
	if ( false !== $sp && $sp > (int) ( $max * 0.6 ) ) {
		$cut = substr( $cut, 0, $sp );
	}
	return rtrim( $cut, ' ,.-' ) . '…';
}

/**
 * Compute current page SEO title, description, canonical URL, OG type, and OG image.
 *
 * @return array<string, string>
 */
function vanaveda_get_seo_context() {
	static $cached_ctx = null;
	if ( null !== $cached_ctx ) {
		return $cached_ctx;
	}

	$brand_name = function_exists( 'vanaveda_brand_name' ) ? vanaveda_brand_name() : get_bloginfo( 'name' );
	$title      = '';
	$desc       = '';
	$canonical  = '';
	$og_type    = 'website';
	$og_image   = function_exists( 'vanaveda_brand_logo_url' ) ? vanaveda_brand_logo_url() : '';

	if ( is_front_page() || is_home() ) {
		$title     = sprintf( '%s – Authentic Ayurvedic Oils, Churnas & Wellness', $brand_name );
		$desc      = 'Namo Ayurveda Private Limited (Est. 2013, Hanumangarh) — Authentic Ayurvedic pain relief oils, digestive churnas, women\'s wellness & herbal formulations across India.';
		$canonical = home_url( '/' );
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$prod = wc_get_product( get_queried_object_id() );
		if ( $prod ) {
			$pid        = $prod->get_id();
			$custom_t   = trim( (string) get_post_meta( $pid, '_vv_seo_title', true ) );
			$custom_d   = trim( (string) get_post_meta( $pid, '_vv_seo_desc', true ) );
			$subtitle   = trim( (string) get_post_meta( $pid, '_vv_subtitle', true ) );
			$cats       = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'names' ) );
			$cat_name   = ( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? (string) $cats[0] : 'Ayurvedic Wellness';
			$title      = '' !== $custom_t ? $custom_t : sprintf( '%s – %s | %s', $prod->get_name(), $cat_name, $brand_name );
			$raw_desc   = '' !== $custom_d ? $custom_d : ( $prod->get_short_description() ?: ( $subtitle ?: $prod->get_description() ) );
			$desc       = vanaveda_seo_trim( $raw_desc ?: sprintf( 'Buy authentic %s from %s. Crafted with classical Ayurvedic botanicals.', $prod->get_name(), $brand_name ), 155 );
			$canonical  = get_permalink( $pid );
			$og_type    = 'product';
			if ( function_exists( 'vanaveda_product_image_url' ) ) {
				$og_image = vanaveda_product_image_url( $prod, 'large' );
			}
		}
	} elseif ( is_tax( array( 'product_cat', 'product_brand' ) ) || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) {
			$title     = sprintf( '%s – Ayurvedic Formulations | %s', $term->name, $brand_name );
			$desc      = vanaveda_seo_trim( $term->description ?: sprintf( 'Explore authentic %s Ayurvedic formulations by %s. Prepared in hygienic batches with classical herbs.', $term->name, $brand_name ), 155 );
			$term_link = get_term_link( $term );
			$canonical = is_wp_error( $term_link ) ? '' : $term_link;
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$title     = sprintf( 'All Ayurvedic Products | %s', $brand_name );
		$desc      = sprintf( 'Shop all authentic Ayurvedic oils, churnas, capsules, and combo packs from %s.', $brand_name );
		$canonical = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	} elseif ( is_singular() ) {
		$post_obj = get_queried_object();
		if ( $post_obj ) {
			$title     = sprintf( '%s | %s', get_the_title( $post_obj ), $brand_name );
			$raw_desc  = has_excerpt( $post_obj ) ? get_the_excerpt( $post_obj ) : $post_obj->post_content;
			$desc      = vanaveda_seo_trim( $raw_desc, 155 );
			$canonical = get_permalink( $post_obj );
			$og_type   = 'post' === $post_obj->post_type ? 'article' : 'website';
			$thumb     = get_the_post_thumbnail_url( $post_obj, 'large' );
			if ( $thumb ) {
				$og_image = $thumb;
			}
		}
	}

	if ( '' === $desc ) {
		$desc = vanaveda_seo_trim( get_bloginfo( 'description' ) ?: sprintf( '%s — Pure Classical & Modern Ayurveda.', $brand_name ), 155 );
	}

	$cached_ctx = array(
		'title'     => $title,
		'desc'      => $desc,
		'canonical' => $canonical,
		'og_type'   => $og_type,
		'og_image'  => $og_image,
		'brand'     => $brand_name,
	);
	return $cached_ctx;
}

/**
 * Filter document <title> for SEO-friendly keyword structure.
 *
 * @param string $title Default WP title.
 * @return string
 */
add_filter( 'pre_get_document_title', 'vanaveda_filter_document_title', 20 );
function vanaveda_filter_document_title( $title ) {
	if ( is_admin() || vanaveda_has_external_seo_plugin() ) {
		return $title;
	}
	if ( is_front_page() || is_home() || ( function_exists( 'is_product' ) && is_product() ) || is_tax( array( 'product_cat', 'product_brand' ) ) || ( function_exists( 'is_shop' ) && is_shop() ) ) {
		$ctx = vanaveda_get_seo_context();
		if ( ! empty( $ctx['title'] ) ) {
			return $ctx['title'];
		}
	}
	return $title;
}

/**
 * Keep search, cart, checkout, account, and 404 pages out of search index even on live domain.
 * Respects WordPress blog_public = 0 (Discourage search engines) when enabled on staging.
 *
 * @param array<string, bool|string> $robots Robots directives.
 * @return array<string, bool|string>
 */
add_filter( 'wp_robots', 'vanaveda_filter_wp_robots', 20 );
function vanaveda_filter_wp_robots( $robots ) {
	if ( ! get_option( 'blog_public' ) ) {
		return $robots;
	}
	$is_utility = is_search()
		|| is_404()
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );

	if ( $is_utility ) {
		$robots['noindex']  = true;
		$robots['follow']   = true;
		unset( $robots['index'], $robots['max-image-preview'] );
	}
	return $robots;
}

/**
 * Output Meta Description, Canonical (for non-singular archives), Open Graph, Twitter, and JSON-LD Schema.
 */
add_action( 'wp_head', 'vanaveda_output_seo_head', 2 );
function vanaveda_output_seo_head() {
	if ( is_admin() || is_feed() || vanaveda_has_external_seo_plugin() ) {
		return;
	}

	$ctx        = vanaveda_get_seo_context();
	$og_title   = ! empty( $ctx['title'] ) ? $ctx['title'] : wp_get_document_title();
	$is_public  = (bool) get_option( 'blog_public' );
	$is_utility = is_search()
		|| is_404()
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );

	if ( ! empty( $ctx['desc'] ) ) {
		echo '<meta name="description" content="' . esc_attr( $ctx['desc'] ) . '">' . "\n";
	}

	// Core rel_canonical() only runs on singular pages; output canonical on home, shop & taxonomy archives too.
	if ( ! is_singular() && ! $is_utility && ! empty( $ctx['canonical'] ) ) {
		echo '<link rel="canonical" href="' . esc_url( $ctx['canonical'] ) . '">' . "\n";
	}

	// Open Graph & Twitter Preview Cards.
	if ( ! $is_utility ) {
		echo '<meta property="og:locale" content="en_IN">' . "\n";
		echo '<meta property="og:type" content="' . esc_attr( $ctx['og_type'] ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '">' . "\n";
		if ( ! empty( $ctx['desc'] ) ) {
			echo '<meta property="og:description" content="' . esc_attr( $ctx['desc'] ) . '">' . "\n";
		}
		if ( ! empty( $ctx['canonical'] ) ) {
			echo '<meta property="og:url" content="' . esc_url( $ctx['canonical'] ) . '">' . "\n";
		}
		echo '<meta property="og:site_name" content="' . esc_attr( $ctx['brand'] ) . '">' . "\n";
		if ( ! empty( $ctx['og_image'] ) ) {
			echo '<meta property="og:image" content="' . esc_url( $ctx['og_image'] ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '">' . "\n";
		if ( ! empty( $ctx['desc'] ) ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $ctx['desc'] ) . '">' . "\n";
		}
		if ( ! empty( $ctx['og_image'] ) ) {
			echo '<meta name="twitter:image" content="' . esc_url( $ctx['og_image'] ) . '">' . "\n";
		}
	}

	// JSON-LD Structured Data (Organization, WebSite, Product, FAQPage, BreadcrumbList, BlogPosting).
	$graph = array();
	$home  = home_url( '/' );
	$email = function_exists( 'vanaveda_setting' ) ? (string) vanaveda_setting( 'support_email', '' ) : '';
	$phone = function_exists( 'vanaveda_setting' ) ? (string) vanaveda_setting( 'support_phone', '' ) : '';
	$addr  = function_exists( 'vanaveda_setting' ) ? (string) vanaveda_setting( 'office_address', '' ) : '';

	$org = array(
		'@type'        => array( 'Organization', 'Store' ),
		'@id'          => $home . '#organization',
		'name'         => $ctx['brand'],
		'url'          => $home,
		'foundingDate' => '2013',
		'description'  => 'Indian Ayurvedic wellness brand based in Hanumangarh, Rajasthan offering classical & modern Ayurvedic pain relief oils, digestive churnas, women\'s wellness capsules, and combo packs.',
		'knowsAbout'   => array(
			'Ayurvedic Medicine',
			'Joint and Knee Pain Relief',
			'Digestive Wellness',
			'Women\'s Wellness',
			'General Wellness and Stamina',
		),
	);
	if ( ! empty( $ctx['og_image'] ) && is_front_page() ) {
		$org['logo'] = $ctx['og_image'];
	} elseif ( function_exists( 'vanaveda_brand_logo_url' ) && vanaveda_brand_logo_url() ) {
		$org['logo'] = vanaveda_brand_logo_url();
	}
	if ( '' !== $email ) {
		$org['email'] = $email;
	}
	if ( '' !== $phone ) {
		$org['telephone'] = $phone;
	}
	if ( '' !== $addr ) {
		$org['address'] = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $addr,
			'addressLocality' => 'Hanumangarh',
			'addressRegion'   => 'Rajasthan',
			'postalCode'      => '335513',
			'addressCountry'  => 'IN',
		);
	}
	$graph[] = $org;

	if ( is_front_page() || is_home() ) {
		$graph[] = array(
			'@type'           => 'WebSite',
			'@id'             => $home . '#website',
			'url'             => $home,
			'name'            => $ctx['brand'],
			'publisher'       => array( '@id' => $home . '#organization' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => $home . '?post_type=product&s={search_term_string}',
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		$prod = wc_get_product( get_queried_object_id() );
		if ( $prod ) {
			$pid   = $prod->get_id();
			$p_url = get_permalink( $pid );
			$price = $prod->get_price();

			if ( '' !== $price && is_numeric( $price ) ) {
				echo '<meta property="product:price:amount" content="' . esc_attr( (string) $price ) . '">' . "\n";
				echo '<meta property="product:price:currency" content="INR">' . "\n";
			}

			$product_schema = array(
				'@type'       => 'Product',
				'@id'         => $p_url . '#product',
				'name'        => $prod->get_name(),
				'url'         => $p_url,
				'description' => $ctx['desc'],
				'brand'       => array(
					'@type' => 'Brand',
					'name'  => $ctx['brand'],
				),
				'offers'      => array(
					'@type'         => 'Offer',
					'url'           => $p_url,
					'priceCurrency' => 'INR',
					'price'         => is_numeric( $price ) ? (string) $price : '0',
					'availability'  => $prod->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
					'seller'        => array( '@id' => $home . '#organization' ),
				),
			);
			if ( ! empty( $ctx['og_image'] ) ) {
				$product_schema['image'] = array( $ctx['og_image'] );
			}
			if ( $prod->get_sku() ) {
				$product_schema['sku'] = $prod->get_sku();
			}
			$rc = (int) $prod->get_review_count();
			$ar = (float) $prod->get_average_rating();
			if ( $rc > 0 && $ar > 0 ) {
				$product_schema['aggregateRating'] = array(
					'@type'       => 'AggregateRating',
					'ratingValue' => number_format( $ar, 1 ),
					'reviewCount' => $rc,
				);
			}
			$graph[] = $product_schema;

			// Product FAQPage Rich Snippet Schema.
			if ( function_exists( 'vanaveda_product_editorial_data' ) ) {
				$ed   = vanaveda_product_editorial_data( $prod );
				$faqs = ! empty( $ed['faqs'] ) && is_array( $ed['faqs'] ) ? $ed['faqs'] : array();
				if ( ! empty( $faqs ) ) {
					$faq_entities = array();
					foreach ( $faqs as $fq ) {
						if ( empty( $fq['q'] ) || empty( $fq['a'] ) ) {
							continue;
						}
						$faq_entities[] = array(
							'@type'          => 'Question',
							'name'           => wp_strip_all_tags( (string) $fq['q'] ),
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => wp_strip_all_tags( (string) $fq['a'] ),
							),
						);
					}
					if ( ! empty( $faq_entities ) ) {
						$graph[] = array(
							'@type'      => 'FAQPage',
							'@id'        => $p_url . '#faq',
							'mainEntity' => $faq_entities,
						);
					}
				}
			}

			// BreadcrumbList Schema.
			$bc_items = array(
				array(
					'@type'    => 'ListItem',
					'position' => 1,
					'name'     => 'Home',
					'item'     => $home,
				),
			);
			$cats = wp_get_post_terms( $pid, 'product_cat' );
			if ( ! is_wp_error( $cats ) && ! empty( $cats ) ) {
				$cat_link = get_term_link( $cats[0] );
				if ( ! is_wp_error( $cat_link ) ) {
					$bc_items[] = array(
						'@type'    => 'ListItem',
						'position' => 2,
						'name'     => $cats[0]->name,
						'item'     => $cat_link,
					);
				}
			}
			$bc_items[] = array(
				'@type'    => 'ListItem',
				'position' => count( $bc_items ) + 1,
				'name'     => $prod->get_name(),
				'item'     => $p_url,
			);
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $bc_items,
			);
		}
	} elseif ( is_singular( 'post' ) ) {
		$post_obj = get_queried_object();
		if ( $post_obj ) {
			$blog_schema = array(
				'@type'            => 'BlogPosting',
				'headline'         => get_the_title( $post_obj ),
				'description'      => $ctx['desc'],
				'datePublished'    => get_the_date( 'c', $post_obj ),
				'dateModified'     => get_the_modified_date( 'c', $post_obj ),
				'mainEntityOfPage' => get_permalink( $post_obj ),
				'author'           => array(
					'@type' => 'Organization',
					'name'  => $ctx['brand'],
				),
				'publisher'        => array( '@id' => $home . '#organization' ),
			);
			if ( ! empty( $ctx['og_image'] ) ) {
				$blog_schema['image'] = array( $ctx['og_image'] );
			}
			$graph[] = $blog_schema;
		}
	}

	if ( ! empty( $graph ) && ( $is_public || ! $is_utility ) ) {
		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
}
