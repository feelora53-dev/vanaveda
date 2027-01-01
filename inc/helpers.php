<?php
/**
 * Helper utilities and design-system helpers.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return local theme asset image URL.
 */
function vanaveda_img( $filename ) {
	return esc_url( VANAVEDA_URI . '/assets/images/' . ltrim( $filename, '/' ) );
}

/**
 * Render a Material Symbols Outlined icon span.
 */
function vanaveda_icon( $name, $classes = 'text-[20px]', $filled = false ) {
	$style = $filled ? ' style="font-variation-settings: \'FILL\' 1;"' : '';
	return sprintf(
		'<span class="material-symbols-outlined %s"%s aria-hidden="true">%s</span>',
		esc_attr( $classes ),
		$style,
		esc_html( $name )
	);
}

/**
 * Format INR amount with Indian grouping.
 */
function vanaveda_format_inr( $amount ) {
	$num = is_numeric( $amount ) ? (float) $amount : 0.0;
	$rounded = round( $num );
	$str     = (string) (int) abs( $rounded );
	if ( strlen( $str ) > 3 ) {
		$last3 = substr( $str, -3 );
		$rest  = substr( $str, 0, -3 );
		$rest  = preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', $rest );
		$formatted = $rest . ',' . $last3;
	} else {
		$formatted = $str;
	}
	return ( $rounded < 0 ? '-₹' : '₹' ) . $formatted;
}

/**
 * Calculate integer discount percentage.
 */
function vanaveda_discount_pct( $regular, $sale ) {
	$reg = (float) $regular;
	$sal = (float) $sale;
	if ( $reg <= 0 || $sal <= 0 || $sal >= $reg ) {
		return 0;
	}
	return (int) round( ( ( $reg - $sal ) / $reg ) * 100 );
}

/**
 * Track per-request cache generation counters so invalidation hooks reset static caches too.
 *
 * @param string $bucket Cache bucket name.
 * @param bool   $bump   Whether to increment the generation counter.
 * @return int
 */
function vanaveda_request_cache_gen( $bucket, $bump = false ) {
	static $gens = array();
	if ( ! isset( $gens[ $bucket ] ) ) {
		$gens[ $bucket ] = 0;
	}
	if ( $bump ) {
		++$gens[ $bucket ];
	}
	return $gens[ $bucket ];
}

/**
 * Invalidate cached page URLs transient and per-request static cache.
 */
function vanaveda_clear_page_urls_cache() {
	delete_transient( 'vv_page_urls_v1' );
	vanaveda_request_cache_gen( 'page_urls', true );
}

/**
 * Invalidate cached page URLs when a published/non-autosave page is saved.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_page_urls_on_save( $post_id ) {
	if ( ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) || ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) ) {
		return;
	}
	vanaveda_clear_page_urls_cache();
}

/**
 * Invalidate cached page URLs when a page is deleted, trashed, or restored.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_page_urls_on_post_event( $post_id ) {
	if ( 'page' === get_post_type( $post_id ) ) {
		vanaveda_clear_page_urls_cache();
	}
}

add_action( 'save_post_page', 'vanaveda_maybe_clear_page_urls_on_save' );
add_action( 'before_delete_post', 'vanaveda_maybe_clear_page_urls_on_post_event' );
add_action( 'trashed_post', 'vanaveda_maybe_clear_page_urls_on_post_event' );
add_action( 'untrashed_post', 'vanaveda_maybe_clear_page_urls_on_post_event' );
add_action( 'permalink_structure_changed', 'vanaveda_clear_page_urls_cache' );

/**
 * Get the URL of a Page using a specific page template, with a sensible fallback.
 */
function vanaveda_get_page_url( $template_file, $fallback_slug = '' ) {
	static $cache    = array();
	static $last_gen = -1;
	$gen             = vanaveda_request_cache_gen( 'page_urls' );
	if ( $gen !== $last_gen ) {
		$cache    = array();
		$last_gen = $gen;
	}

	$cache_key = $template_file . '|' . $fallback_slug;
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$stored = get_transient( 'vv_page_urls_v1' );
	if ( false !== $stored && ! is_array( $stored ) ) {
		delete_transient( 'vv_page_urls_v1' );
		$stored = array();
	} elseif ( ! is_array( $stored ) ) {
		$stored = array();
	}

	if ( isset( $stored[ $cache_key ] ) && is_string( $stored[ $cache_key ] ) && '' !== $stored[ $cache_key ] ) {
		$cache[ $cache_key ] = $stored[ $cache_key ];
		return $cache[ $cache_key ];
	}

	if ( $fallback_slug ) {
		$by_path = get_page_by_path( $fallback_slug );
		if ( $by_path && 'publish' === $by_path->post_status ) {
			$url                   = get_permalink( $by_path->ID );
			$cache[ $cache_key ]   = $url;
			$stored[ $cache_key ]  = $url;
			set_transient( 'vv_page_urls_v1', $stored, HOUR_IN_SECONDS );
			return $url;
		}
	}
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => $template_file,
			'number'     => 1,
		)
	);
	if ( ! empty( $pages ) ) {
		$url = get_permalink( $pages[0]->ID );
	} elseif ( $fallback_slug ) {
		$url = home_url( '/' . trim( $fallback_slug, '/' ) . '/' );
	} else {
		$url = home_url( '/' );
	}
	$cache[ $cache_key ]  = $url;
	$stored[ $cache_key ] = $url;
	set_transient( 'vv_page_urls_v1', $stored, HOUR_IN_SECONDS );
	return $url;
}

/**
 * Check if WooCommerce is active.
 */
function vanaveda_wc_active() {
	return class_exists( 'WooCommerce' );
}

function vanaveda_is_shop() {
	return function_exists( 'is_shop' ) && is_shop();
}

function vanaveda_is_product_taxonomy() {
	return function_exists( 'is_product_taxonomy' ) && is_product_taxonomy();
}

function vanaveda_is_product_category( $term = '' ) {
	return function_exists( 'is_product_category' ) && is_product_category( $term );
}

/**
 * Determine active header/footer shell variant:
 * 'checkout' | 'auth' | '404' | 'standard'
 */
function vanaveda_get_shell_type() {
	if ( is_404() ) {
		return '404';
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) ) {
		return 'checkout';
	}
	if ( is_page_template( 'page-templates/template-register.php' ) ) {
		return 'auth';
	}
	if ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) {
		return 'auth';
	}
	if ( function_exists( 'is_lost_password_page' ) && is_lost_password_page() ) {
		return 'auth';
	}
	return 'standard';
}

/**
 * Get WooCommerce shop URL safely.
 */
function vanaveda_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'shop' );
	}
	return home_url( '/shop/' );
}

/**
 * Get the configurable free-shipping threshold in INR (defaults to 399).
 */
function vanaveda_free_shipping_threshold() {
	$raw = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) );
	return ( is_numeric( $raw ) && (float) $raw > 0 ) ? (float) $raw : 399.0;
}

/**
 * Get the Blog listing page URL (Posts page if configured, otherwise the Blogs template page).
 */
function vanaveda_blog_url() {
	$posts_page_id = (int) get_option( 'page_for_posts' );
	if ( $posts_page_id > 0 && 'publish' === get_post_status( $posts_page_id ) ) {
		return get_permalink( $posts_page_id );
	}
	return vanaveda_get_page_url( 'page-templates/template-blog.php', 'blogs' );
}

/**
 * Resolve a blog post thumbnail URL, falling back to bundled blog assets when no featured image is set.
 */
function vanaveda_blog_thumbnail_url( $post_id, $size = 'vanaveda-article' ) {
	$thumb = get_the_post_thumbnail_url( $post_id, $size );
	if ( ! $thumb && 'large' !== $size ) {
		$thumb = get_the_post_thumbnail_url( $post_id, 'large' );
	}
	if ( ! $thumb ) {
		$slug           = get_post_field( 'post_name', $post_id );
		$blog_thumb_map = array(
			'kabjkaatu-churn-benefits-daily-digestion'   => 'kabjkaatu-churn-digestion.webp',
			'zero-pain-oil-how-to-use-joint-muscle-pain' => 'zero-pain-oil-guide.webp',
			'she-feel-capsule-womens-wellness-guide'     => 'she-feel-capsule-womens-wellness.webp',
			'why-morning-routine-matters-in-ayurveda'    => 'ayurvedic-morning-routine.webp',
		);
		if ( isset( $blog_thumb_map[ $slug ] ) ) {
			$rel   = '/assets/images/blogs/' . $blog_thumb_map[ $slug ];
			$thumb = VANAVEDA_URI . $rel;
			if ( file_exists( VANAVEDA_DIR . $rel ) ) {
				$thumb = add_query_arg( 'v', (string) filemtime( VANAVEDA_DIR . $rel ), $thumb );
			}
		}
	}
	return $thumb ? (string) $thumb : '';
}

/**
 * Get WooCommerce My Account URL safely.
 */
function vanaveda_account_url( $endpoint = '' ) {
	if ( function_exists( 'wc_get_account_endpoint_url' ) && $endpoint ) {
		return wc_get_account_endpoint_url( $endpoint );
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'myaccount' );
	}
	return home_url( '/my-account/' );
}

/**
 * Get customizer setting with empty default.
 */
function vanaveda_setting( $key, $default = '' ) {
	return get_theme_mod( 'vanaveda_' . $key, $default );
}

/**
 * Render the WhatsApp glyph used on WhatsApp links.
 */
function vanaveda_whatsapp_icon( $classes = 'vv-wa-ico' ) {
	return '<svg class="' . esc_attr( $classes ) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>';
}

/**
 * Build WhatsApp href from theme setting.
 */
function vanaveda_whatsapp_url( $message = '' ) {
	$raw = preg_replace( '/[^0-9]/', '', (string) vanaveda_setting( 'whatsapp_number', '' ) );
	if ( empty( $raw ) ) {
		$phone = preg_replace( '/[^0-9]/', '', (string) vanaveda_setting( 'support_phone', '' ) );
		$raw   = $phone;
	}
	if ( empty( $raw ) ) {
		return vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' ) . '#whatsapp-support';
	}
	if ( 10 === strlen( $raw ) ) {
		$raw = '91' . $raw;
	}
	$url = 'https://wa.me/' . $raw;
	if ( $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

/**
 * Render the active brand logo emblem (WP custom logo or site title initials).
 */
function vanaveda_brand_mark( $size_class = 'w-9 h-9', $on_dark = false ) {
	$brand_name = vanaveda_get_brand_name();
	$style_attr = $on_dark
		? 'border-radius: 8px; background: #FFFFFF; padding: 4px;'
		: '';

	$logo_src = '';
	if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
		$logo_id  = get_theme_mod( 'custom_logo' );
		$logo_src = (string) wp_get_attachment_image_url( $logo_id, 'full' );
	}
	if ( '' === $logo_src && file_exists( VANAVEDA_DIR . '/assets/images/namo-ayurveda-logo-sm.webp' ) ) {
		$logo_src = VANAVEDA_URI . '/assets/images/namo-ayurveda-logo-sm.webp';
	} elseif ( '' === $logo_src && file_exists( VANAVEDA_DIR . '/assets/images/namo-ayurveda-logo.webp' ) ) {
		$logo_src = VANAVEDA_URI . '/assets/images/namo-ayurveda-logo.webp';
	}
	if ( '' !== $logo_src ) {
		return sprintf(
			'<img src="%s" alt="" width="48" height="46" class="%s object-contain shrink-0" style="%s">',
			esc_url( $logo_src ),
			esc_attr( $size_class ),
			esc_attr( $style_attr )
		);
	}

	$words    = preg_split( '/\s+/', trim( wp_strip_all_tags( $brand_name ) ) );
	$initials = '';
	foreach ( array_slice( $words, 0, 2 ) as $word ) {
		if ( '' !== $word ) {
			$initials .= function_exists( 'mb_substr' ) ? mb_substr( $word, 0, 1 ) : substr( $word, 0, 1 );
		}
	}
	$initials = strtoupper( $initials ?: 'A' );
	$colors   = $on_dark
		? 'background-color: rgba(255,255,255,0.16); color: #FFFFFF;'
		: 'background-color: #305724; color: #FFFFFF;';
	return sprintf(
		'<span class="%s rounded-full inline-flex items-center justify-center font-headline font-semibold shrink-0" style="%s" aria-hidden="true">%s</span>',
		esc_attr( $size_class ),
		esc_attr( $colors ),
		esc_html( $initials )
	);
}

/**
 * Get the store name dynamically from Customizer or WP Site Title.
 */
function vanaveda_get_brand_name() {
	$custom = trim( (string) vanaveda_setting( 'brand_name', '' ) );
	if ( '' !== $custom ) {
		return $custom;
	}
	$site_title = trim( (string) get_bloginfo( 'name' ) );
	if ( '' !== $site_title && false === stripos( $site_title, 'private limited' ) ) {
		return $site_title;
	}
	return __( 'Namo Ayurveda', 'vanaveda' );
}

/**
 * Get the store tagline dynamically from Customizer or WP tagline.
 */
function vanaveda_get_tagline() {
	$custom = trim( (string) vanaveda_setting( 'brand_tagline', '' ) );
	if ( '' !== $custom ) {
		return $custom;
	}
	$site_tagline = trim( (string) get_bloginfo( 'description' ) );
	if ( '' !== $site_tagline && false === stripos( $site_tagline, 'private limited' ) ) {
		return $site_tagline;
	}
	return __( 'Ayurveda & Herbal Care', 'vanaveda' );
}

/**
 * Get consultation booking page URL safely.
 */
function vanaveda_book_appointment_url() {
	$custom = trim( (string) vanaveda_setting( 'consultation_url', '' ) );
	if ( '' !== $custom ) {
		return $custom;
	}
	return vanaveda_get_page_url( 'page-templates/template-book-appointment.php', 'book-appointment' );
}

/**
 * Get product category URL safely, falling back to shop query filter if term is not yet created.
 */
function vanaveda_cat_url( $slug ) {
	$shop_url = vanaveda_shop_url();
	if ( function_exists( 'get_term_link' ) && taxonomy_exists( 'product_cat' ) ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}
	return add_query_arg( 'vv_cat', sanitize_title( $slug ), $shop_url );
}

/**
 * Return WooCommerce placeholder image URL (or empty string without WooCommerce).
 */
function vanaveda_placeholder_img_url( $size = 'woocommerce_thumbnail' ) {
	if ( function_exists( 'wc_placeholder_img_src' ) ) {
		return wc_placeholder_img_src( $size );
	}
	return '';
}

/**
 * Resolve bundled high-resolution studio WebP packshot for known core SKUs/filenames.
 *
 * Allows live WooCommerce installs whose Media Library still holds legacy JPG
 * attachments to serve the crisp studio WebP packshots immediately after theme
 * update, while still respecting newly uploaded custom media filenames.
 *
 * @param WC_Product|null $product Product object.
 * @param string          $current_url Attachment URL if present.
 * @return string Upgraded studio WebP URL with cache-busting query arg, or empty string.
 */
function vanaveda_studio_packshot_url( $product, $current_url = '' ) {
	$map = array(
		'she-feel-combo'                 => '/assets/images/products/she-feel-combo.webp',
		'she-feel-combo-ointment-oil'    => '/assets/images/products/she-feel-combo.webp',
		'zero-pain-oil'                  => '/assets/images/products/zero-pain-oil.webp',
		'she-feel-capsule'               => '/assets/images/products/she-feel-capsule.webp',
		'kabjkaatu-churn'                => '/assets/images/products/kabjkaatu-churn.webp',
		'ayurvedic-pain-oil'             => '/assets/images/products/ayurvedic-pain-oil.webp',
		'awaji-x-capsule'                => '/assets/images/products/awaji-x-capsule.webp',
		'balina-capsule'                 => '/assets/images/products/balina-capsule.webp',
		'zero-pain-capsule'              => '/assets/images/products/zero-pain-capsule.webp',
		'combo-zero-pain-complete-care'  => '/assets/images/combos/combo-zero-pain-complete-care.webp',
		'zero-pain-complete-care-combo'  => '/assets/images/combos/combo-zero-pain-complete-care.webp',
		'combo-she-feel-hair-free'       => '/assets/images/combos/combo-she-feel-hair-free.webp',
		'she-feel-hair-free-complete-combo' => '/assets/images/combos/combo-she-feel-hair-free.webp',
		'combo-zero-pain-twin-pack'      => '/assets/images/combos/combo-zero-pain-twin-pack.webp',
		'zero-pain-oil-twin-pack'        => '/assets/images/combos/combo-zero-pain-twin-pack.webp',
		'combo-pain-relief-power'        => '/assets/images/combos/combo-pain-relief-power.webp',
		'pain-relief-power-combo'        => '/assets/images/combos/combo-pain-relief-power.webp',
		'combo-digestive-wellness'       => '/assets/images/combos/combo-digestive-wellness.webp',
		'digestive-wellness-combo'       => '/assets/images/combos/combo-digestive-wellness.webp',
	);

	$sku_map = array(
		'VV-01'       => 'she-feel-combo',
		'VV-02'       => 'zero-pain-oil',
		'VV-03'       => 'she-feel-capsule',
		'VV-04'       => 'kabjkaatu-churn',
		'VV-05'       => 'ayurvedic-pain-oil',
		'VV-06'       => 'awaji-x-capsule',
		'VV-07'       => 'balina-capsule',
		'VV-08'       => 'zero-pain-capsule',
		'VV-COMBO-01' => 'combo-zero-pain-complete-care',
		'VV-COMBO-02' => 'combo-she-feel-hair-free',
		'VV-COMBO-03' => 'combo-zero-pain-twin-pack',
		'VV-COMBO-04' => 'combo-pain-relief-power',
		'VV-COMBO-05' => 'combo-digestive-wellness',
	);

	$candidates = array();
	if ( '' !== $current_url ) {
		$path_part = (string) strtok( $current_url, '?' );
		if ( preg_match( '/\.webp$/i', $path_part ) ) {
			return '';
		}
		$base      = wp_basename( $path_part );
		$stem      = strtolower( (string) preg_replace( '/(?:-\d+x\d+|-scaled|-\d+)*\.(?:jpe?g|png|webp)$/i', '', $base ) );
		if ( '' !== $stem ) {
			$candidates[] = $stem;
		}
	}

	if ( is_object( $product ) && '' === $current_url ) {
		if ( method_exists( $product, 'get_sku' ) ) {
			$sku = strtoupper( trim( (string) $product->get_sku() ) );
			if ( isset( $sku_map[ $sku ] ) ) {
				$candidates[] = $sku_map[ $sku ];
			}
		}
		if ( method_exists( $product, 'get_slug' ) ) {
			$slug = strtolower( trim( (string) $product->get_slug() ) );
			if ( '' !== $slug ) {
				$candidates[] = $slug;
			}
		}
	}

	foreach ( $candidates as $key ) {
		if ( isset( $map[ $key ] ) ) {
			$rel  = $map[ $key ];
			$file = get_template_directory() . $rel;
			if ( file_exists( $file ) ) {
				return add_query_arg( 'v', (string) filemtime( $file ), get_template_directory_uri() . $rel );
			}
		}
	}
	return '';
}

/**
 * Resolve normalized asset filename (with .webp extension) for a product or combo.
 *
 * @param WC_Product $product Product object.
 * @return string Filename e.g. 'zero-pain-capsule.webp' or empty string.
 */
function vanaveda_resolve_product_asset_filename( $product ) {
	if ( ! is_object( $product ) ) {
		return '';
	}
	$slug = method_exists( $product, 'get_slug' ) ? strtolower( trim( (string) $product->get_slug() ) ) : '';
	$sku  = method_exists( $product, 'get_sku' ) ? strtoupper( trim( (string) $product->get_sku() ) ) : '';

	$aliases = array(
		'namos-kabjkatu-powder-100g'             => 'kabjkaatu-churn.webp',
		'namos-balina-herbal-syrup-200ml'        => 'balina-capsule.webp',
		'namos-zero-pain-ayurvedic-oil'          => 'zero-pain-oil.webp',
		'namos-she-feel-ointment-oil-combi-pack' => 'she-feel-combo-ointment-oil.webp',
		'she-feel-combo-ointment-oil'            => 'she-feel-combo-ointment-oil.webp',
		'she-feel-combo'                         => 'she-feel-combo-ointment-oil.webp',
		'she-feel-combo-ointment-and-oil'        => 'she-feel-combo-ointment-oil.webp',
		'zero-pain-complete-care-combo'          => 'combo-zero-pain-complete-care.webp',
		'she-feel-hair-free-complete-combo'      => 'combo-she-feel-hair-free.webp',
		'zero-pain-oil-twin-pack'                => 'combo-zero-pain-twin-pack.webp',
		'pain-relief-power-combo'                => 'combo-pain-relief-power.webp',
		'digestive-wellness-combo'               => 'combo-digestive-wellness.webp',
	);

	$sku_map = array(
		'VV-01'       => 'she-feel-combo-ointment-oil.webp',
		'VV-02'       => 'zero-pain-oil.webp',
		'VV-03'       => 'she-feel-capsule.webp',
		'VV-04'       => 'kabjkaatu-churn.webp',
		'VV-05'       => 'ayurvedic-pain-oil.webp',
		'VV-06'       => 'awaji-x-capsule.webp',
		'VV-07'       => 'balina-capsule.webp',
		'VV-08'       => 'zero-pain-capsule.webp',
		'VV-COMBO-01' => 'combo-zero-pain-complete-care.webp',
		'VV-COMBO-02' => 'combo-she-feel-hair-free.webp',
		'VV-COMBO-03' => 'combo-zero-pain-twin-pack.webp',
		'VV-COMBO-04' => 'combo-pain-relief-power.webp',
		'VV-COMBO-05' => 'combo-digestive-wellness.webp',
	);

	if ( isset( $sku_map[ $sku ] ) ) {
		return $sku_map[ $sku ];
	}
	if ( '' !== $slug ) {
		return isset( $aliases[ $slug ] ) ? $aliases[ $slug ] : sanitize_file_name( $slug ) . '.webp';
	}
	return '';
}

/**
 * Get curved botanical hover graphic URL for a product or combo.
 *
 * Checks WooCommerce product gallery first, then maps to bundled hover WebPs.
 *
 * @param WC_Product $product Product object.
 * @return string Hover image URL or empty string.
 */
function vanaveda_product_hover_url( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
		return '';
	}
	if ( method_exists( $product, 'get_gallery_image_ids' ) ) {
		$gallery = $product->get_gallery_image_ids();
		if ( ! empty( $gallery ) ) {
			$url = wp_get_attachment_image_url( (int) $gallery[0], 'medium_large' );
			if ( $url ) {
				$att_file = get_attached_file( (int) $gallery[0] );
				if ( $att_file && file_exists( $att_file ) ) {
					return add_query_arg( 'v', (string) filemtime( $att_file ), $url );
				}
				return $url;
			}
		}
	}

	$file_name = vanaveda_resolve_product_asset_filename( $product );
	if ( '' !== $file_name ) {
		$rel  = '/assets/images/hover/' . $file_name;
		$path = get_template_directory() . $rel;
		if ( ! file_exists( $path ) && '.webp' === substr( $file_name, -5 ) ) {
			$alt_rel  = '/assets/images/hover/' . substr( $file_name, 0, -5 ) . '.jpg';
			$alt_path = get_template_directory() . $alt_rel;
			if ( file_exists( $alt_path ) ) {
				$rel  = $alt_rel;
				$path = $alt_path;
			}
		}
		if ( file_exists( $path ) ) {
			return add_query_arg( 'v', (string) filemtime( $path ), get_template_directory_uri() . $rel );
		}
	}
	return '';
}

/**
 * Build structured Ayurvedic editorial copy (benefits, ingredients, usage, FAQs) for PDP sections & accordions.
 *
 * @param WC_Product $product Product object.
 * @return array<string, mixed>
 */
function vanaveda_get_product_editorial_data( $product ) {
	$pid   = $product->get_id();
	$title = $product->get_name();
	$slug  = strtolower( (string) $product->get_slug() );

	$highlights = array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $pid, '_vv_highlights', true ) ) ) ) );
	$ings       = array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $pid, '_vv_ingredients', true ) ) ) ) );
	$how_to_use = array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $pid, '_vv_how_to_use', true ) ) ) ) );
	$short_desc = trim( wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ) );

	$herb_group = 'vitality';
	if ( false !== strpos( $slug, 'combo' ) || false !== strpos( $slug, 'pack' ) || false !== strpos( $slug, 'kit' ) ) {
		$herb_group = ( false !== strpos( $slug, 'pain' ) ) ? 'pain' : ( false !== strpos( $slug, 'she-feel' ) ? 'women' : 'combo' );
	} elseif ( false !== strpos( $slug, 'pain' ) ) {
		$herb_group = 'pain';
	} elseif ( false !== strpos( $slug, 'kabj' ) || false !== strpos( $slug, 'digest' ) ) {
		$herb_group = 'digestive';
	} elseif ( false !== strpos( $slug, 'she-feel' ) ) {
		$herb_group = 'women';
	}

	$usage_group = 'capsule';
	if ( false !== strpos( $slug, 'ointment' ) || ( false !== strpos( $slug, 'oil' ) && false === strpos( $slug, 'capsule' ) && false === strpos( $slug, 'combo' ) && false === strpos( $slug, 'complete' ) ) ) {
		$usage_group = 'oil';
	} elseif ( false !== strpos( $slug, 'churn' ) || false !== strpos( $slug, 'powder' ) || false !== strpos( $slug, 'kabj' ) ) {
		$usage_group = 'churn';
	}

	if ( empty( $highlights ) ) {
		if ( 'pain' === $herb_group ) {
			$highlights = array(
				__( 'Soothing Ayurvedic support for stiff joints & muscles', 'vanaveda' ),
				__( 'Traditional herbal blend for neck, shoulder, knee & back comfort', 'vanaveda' ),
				__( 'Designed for regular daily self-care and mobility routines', 'vanaveda' ),
				__( 'Crafted cleanly in India by Namo Ayurveda (Est. 2013)', 'vanaveda' ),
			);
		} elseif ( 'digestive' === $herb_group ) {
			$highlights = array(
				__( 'Gentle classical herbal support for daily digestive comfort', 'vanaveda' ),
				__( 'Helps support morning routine regularity & lightness', 'vanaveda' ),
				__( 'Blended with traditional carminative & digestive botanicals', 'vanaveda' ),
				__( 'Pure herbal formulation by Namo Ayurveda, Hanumangarh', 'vanaveda' ),
			);
		} elseif ( 'women' === $herb_group ) {
			$highlights = array(
				__( 'Specially crafted botanical formula for women\'s daily care', 'vanaveda' ),
				__( 'Gentle on skin and easy to follow as a consistent routine', 'vanaveda' ),
				__( 'Balanced Ayurvedic herbs to support wellness & confidence', 'vanaveda' ),
				__( 'Sealed genuine pack from Namo Ayurveda Pvt. Ltd.', 'vanaveda' ),
			);
		} else {
			$highlights = array(
				$short_desc ?: __( 'Pure Ayurvedic formulation crafted with classical botanicals', 'vanaveda' ),
				__( 'Supports everyday strength, stamina and balanced vitality', 'vanaveda' ),
				__( 'Small-batch quality control from Hanumangarh, Rajasthan', 'vanaveda' ),
				__( 'Authentic herbal care without harsh synthetic additives', 'vanaveda' ),
			);
		}
	}

	if ( empty( $ings ) ) {
		if ( 'pain' === $herb_group ) {
			$ings = array(
				__( 'Nilgiri & Gandhpura Oils | Traditionally used for warm soothing massage', 'vanaveda' ),
				__( 'Shallaki & Nirgundi | Classical herbs for joint comfort & mobility', 'vanaveda' ),
				__( 'Haldi & Shunthi | Time-tested warming botanical extracts', 'vanaveda' ),
				__( 'Rasna & Ashwagandha | Supporting muscle relaxation & recovery', 'vanaveda' ),
			);
		} elseif ( 'digestive' === $herb_group ) {
			$ings = array(
				__( 'Haritaki & Sonth | Classical Ayurvedic digestive botanicals', 'vanaveda' ),
				__( 'Saunf & Ajwain | Aromatic seeds supporting comfortable digestion', 'vanaveda' ),
				__( 'Triphala Herbs | Balanced everyday morning digestive blend', 'vanaveda' ),
				__( 'Pure Whole-Herb Churn | Carefully milled for smooth intake', 'vanaveda' ),
			);
		} elseif ( 'women' === $herb_group ) {
			$ings = array(
				__( 'Shatavari | Gentle rejuvenating Ayurvedic botanical for daily balance', 'vanaveda' ),
				__( 'Lodhra & Ashoka | Classical herbs supporting women\'s wellness', 'vanaveda' ),
				__( 'Manjistha & Haldi | Botanical skin-caring root extracts', 'vanaveda' ),
				__( 'Herbal Oil Base | Smooth absorption for regular routine use', 'vanaveda' ),
			);
		} else {
			$ings = array(
				__( 'Ashwagandha | Classical adaptogen supporting daily vitality & calm', 'vanaveda' ),
				__( 'Safed Musli & Shatavari | Traditional strength-supporting botanicals', 'vanaveda' ),
				__( 'Gokshura & Amla | Rich in natural botanical phytonutrients', 'vanaveda' ),
				__( 'Pure Ayurvedic Blend | Processed under hygienic quality standards', 'vanaveda' ),
			);
		}
	}

	if ( empty( $how_to_use ) ) {
		if ( 'oil' === $usage_group ) {
			$how_to_use = array(
				__( 'Take a small quantity on clean palm and apply smoothly over affected area.', 'vanaveda' ),
				__( 'Massage gently in circular motions for 5–10 minutes until absorbed.', 'vanaveda' ),
				__( 'Use twice daily — morning and before bedtime — or as guided by a Vaidya.', 'vanaveda' ),
			);
		} elseif ( 'churn' === $usage_group ) {
			$how_to_use = array(
				__( 'Take 1 teaspoon (or recommended label measure) after evening meal.', 'vanaveda' ),
				__( 'Consume smoothly with a glass of lukewarm water before sleep.', 'vanaveda' ),
				__( 'Keep container tightly closed in a cool, dry place.', 'vanaveda' ),
			);
		} else {
			$how_to_use = array(
				__( 'Follow the recommended dosage printed cleanly on the pack label.', 'vanaveda' ),
				__( 'Consume consistently after meals with lukewarm water or milk.', 'vanaveda' ),
				__( 'Reach out to our Ayurvedic Vaidya desk anytime for personalised routine help.', 'vanaveda' ),
			);
		}
	}

	$faqs = array(
		array(
			'q' => sprintf( __( 'How should I include %s in my daily routine?', 'vanaveda' ), $title ),
			'a' => $how_to_use[0] . ' ' . ( $how_to_use[1] ?? '' ),
		),
		array(
			'q' => sprintf( __( 'Is %s crafted with authentic Ayurvedic ingredients?', 'vanaveda' ), $title ),
			'a' => __( 'Yes. Every formulation by Namo Ayurveda Private Limited (Est. 2013, Hanumangarh) uses classical herbal botanicals prepared in hygienic small batches with clear label transparency.', 'vanaveda' ),
		),
		array(
			'q' => __( 'Can I speak to an Ayurvedic expert before ordering?', 'vanaveda' ),
			'a' => __( 'Absolutely. Tap "Talk to Ayurvedic Expert" above or WhatsApp us for confidential dosage, combo selection, and routine guidance.', 'vanaveda' ),
		),
	);

	return array(
		'herb_group'  => $herb_group,
		'usage_group' => $usage_group,
		'highlights'  => $highlights,
		'ingredients' => $ings,
		'how_to_use'  => $how_to_use,
		'short_desc'  => $short_desc ?: sprintf( __( '%s combines classical Ayurvedic botanicals for consistent, natural daily wellness support.', 'vanaveda' ), $title ),
		'faqs'        => $faqs,
	);
}

/**
 * Build 5 real image slides for the Ayusensia-style PDP gallery (zero text-only placeholder cards).
 *
 * @param WC_Product $product Product object.
 * @return array<int, array<string, mixed>>
 */
function vanaveda_get_product_gallery_slides( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
		return array();
	}

	$title  = $product->get_name();
	$slides = array();

	$hover_url = vanaveda_product_hover_url( $product );
	$main_url  = function_exists( 'vanaveda_product_packshot_url' ) ? vanaveda_product_packshot_url( $product, 'vanaveda-hero' ) : vanaveda_product_image_url( $product, 'vanaveda-hero' );

	// 1. Primary Showcase Image (matches Home, Shop, Offers & AI Chat card image)
	if ( $hover_url ) {
		$slides[] = array(
			'type'      => 'image',
			'fit'       => 'cover',
			'url'       => $hover_url,
			'thumb_url' => $hover_url,
			'alt'       => $title,
		);
	}

	// 2. Clean Studio Packshot
	if ( $main_url && $main_url !== $hover_url ) {
		$slides[] = array(
			'type'      => 'image',
			'fit'       => 'contain',
			'url'       => $main_url,
			'thumb_url' => $main_url,
			'alt'       => $title . ' — ' . __( 'Packshot', 'vanaveda' ),
		);
	}

	// Helper closure for bundled visual infographic WebPs.
	$asset_url = static function ( $rel ) {
		$file = get_template_directory() . $rel;
		if ( file_exists( $file ) ) {
			return add_query_arg( 'v', (string) filemtime( $file ), get_template_directory_uri() . $rel );
		}
		return '';
	};

	$base_webp = vanaveda_resolve_product_asset_filename( $product );
	$base_slug = '' !== $base_webp ? preg_replace( '/\.webp$/i', '', $base_webp ) : '';
	$ed        = vanaveda_get_product_editorial_data( $product );

	// 3. SKU Key Benefits Studio Infographic Image
	if ( '' !== $base_slug ) {
		$b_url = $asset_url( '/assets/images/gallery/' . $base_slug . '-benefits.webp' );
		if ( $b_url ) {
			$slides[] = array(
				'type'      => 'image',
				'fit'       => 'contain',
				'url'       => $b_url,
				'thumb_url' => $b_url,
				'alt'       => $title . ' — ' . __( 'Key Benefits', 'vanaveda' ),
			);
		}
	}

	// 4. Classical Herbs Breakdown Graphic Image
	$h_url = $asset_url( '/assets/images/gallery/herbs-' . $ed['herb_group'] . '.webp' );
	if ( $h_url ) {
		$slides[] = array(
			'type'      => 'image',
			'fit'       => 'contain',
			'url'       => $h_url,
			'thumb_url' => $h_url,
			'alt'       => $title . ' — ' . __( 'Key Ayurvedic Herbs', 'vanaveda' ),
		);
	}

	// 5. Daily Usage & Authenticity Visual Image
	$u_url = $asset_url( '/assets/images/gallery/usage-' . $ed['usage_group'] . '.webp' );
	if ( $u_url ) {
		$slides[] = array(
			'type'      => 'image',
			'fit'       => 'contain',
			'url'       => $u_url,
			'thumb_url' => $u_url,
			'alt'       => $title . ' — ' . __( 'How to Use', 'vanaveda' ),
		);
	}

	// Optional product-specific editorial graphics (same style as benefits/herbs/usage).
	if ( '' !== $base_slug ) {
		$extra_graphics = array(
			'why' => __( 'Why Choose', 'vanaveda' ),
			'who' => __( 'Who It Helps', 'vanaveda' ),
		);
		foreach ( $extra_graphics as $suffix => $label ) {
			$e_url = $asset_url( '/assets/images/gallery/' . $base_slug . '-' . $suffix . '.webp' );
			if ( $e_url ) {
				$slides[] = array(
					'type'      => 'image',
					'fit'       => 'contain',
					'url'       => $e_url,
					'thumb_url' => $e_url,
					'alt'       => $title . ' — ' . $label,
				);
			}
		}
	}

	// Extra custom WC gallery attachments if uploaded in WP admin (deduplicated against studio slides).
	if ( method_exists( $product, 'get_gallery_image_ids' ) ) {
		$seen_stems = array();
		foreach ( $slides as $sl ) {
			if ( ! empty( $sl['url'] ) ) {
				$st = strtolower( (string) preg_replace( '/(?:-\d+x\d+|-scaled)*\.[a-z0-9]+$/i', '', wp_basename( (string) strtok( $sl['url'], '?' ) ) ) );
				if ( '' !== $st ) {
					$seen_stems[ $st ] = true;
				}
			}
		}
		foreach ( (array) $product->get_gallery_image_ids() as $gid ) {
			$g_full  = wp_get_attachment_image_url( (int) $gid, 'vanaveda-hero' );
			$g_thumb = wp_get_attachment_image_url( (int) $gid, 'vanaveda-thumb' );
			$g_stem  = $g_full ? strtolower( (string) preg_replace( '/(?:-\d+x\d+|-scaled)*\.[a-z0-9]+$/i', '', wp_basename( (string) strtok( $g_full, '?' ) ) ) ) : '';
			if ( $g_full && $g_full !== $hover_url && ( '' === $g_stem || empty( $seen_stems[ $g_stem ] ) ) ) {
				if ( '' !== $g_stem ) {
					$seen_stems[ $g_stem ] = true;
				}
				$slides[] = array(
					'type'      => 'image',
					'fit'       => 'contain',
					'url'       => $g_full,
					'thumb_url' => $g_thumb ?: $g_full,
					'alt'       => $title,
				);
			}
		}
	}

	return $slides;
}

/**
 * Get the clean white-background studio packshot URL for secondary PDP gallery slides.
 */
function vanaveda_product_packshot_url( $product, $size = 'woocommerce_thumbnail' ) {
	if ( is_object( $product ) && method_exists( $product, 'get_image_id' ) ) {
		$img_id = $product->get_image_id();
		if ( $img_id ) {
			$url = wp_get_attachment_image_url( $img_id, $size );
			if ( $url ) {
				$studio = vanaveda_studio_packshot_url( $product, $url );
				if ( '' !== $studio ) {
					return $studio;
				}
				$att_file = get_attached_file( $img_id );
				if ( $att_file && file_exists( $att_file ) ) {
					return add_query_arg( 'v', (string) filemtime( $att_file ), $url );
				}
				return $url;
			}
		}
	}
	$studio = vanaveda_studio_packshot_url( $product, '' );
	if ( '' !== $studio ) {
		return $studio;
	}
	return vanaveda_placeholder_img_url( $size );
}

/**
 * Get primary product image URL for a WC_Product (prefers consistent studio showcase WebP across all templates).
 */
function vanaveda_product_image_url( $product, $size = 'woocommerce_thumbnail' ) {
	$showcase = vanaveda_product_hover_url( $product );
	if ( '' !== $showcase ) {
		return $showcase;
	}
	return vanaveda_product_packshot_url( $product, $size );
}

/**
 * Parse multi-line customizer text into rows of pipe separated columns.
 */
function vanaveda_parse_lines( $raw ) {
	$rows = array();
	if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
		return $rows;
	}
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$cols = array_map( 'trim', explode( '|', $line ) );
		if ( count( $cols ) >= 2 ) {
			$rows[] = $cols;
		} else {
			$rows[] = array( '', $cols[0] );
		}
	}
	return $rows;
}

/**
 * Invalidate cached product category and combo slug transients and static caches.
 */
function vanaveda_clear_category_caches() {
	delete_transient( 'vv_combo_cat_slug_v1' );
	delete_transient( 'vv_prod_cats_v1' );
	vanaveda_request_cache_gen( 'combo_slug', true );
	vanaveda_request_cache_gen( 'prod_cats', true );
}

/**
 * Invalidate category caches when product_cat terms are assigned or removed.
 *
 * @param int    $object_id Object ID.
 * @param array  $terms     Term IDs.
 * @param array  $tt_ids    Term taxonomy IDs.
 * @param string $taxonomy  Taxonomy slug.
 */
function vanaveda_maybe_clear_category_caches_on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( 'product_cat' === $taxonomy ) {
		vanaveda_clear_category_caches();
	}
}

/**
 * Invalidate category caches when a product is saved (non-autosave, non-revision).
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_category_caches_on_product_save( $post_id ) {
	if ( ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) || ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) ) {
		return;
	}
	vanaveda_clear_category_caches();
}

/**
 * Invalidate category caches when a product or variation is deleted, trashed, or restored.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_category_caches_on_product_event( $post_id ) {
	if ( in_array( get_post_type( $post_id ), array( 'product', 'product_variation' ), true ) ) {
		vanaveda_clear_category_caches();
	}
}

add_action( 'created_product_cat', 'vanaveda_clear_category_caches' );
add_action( 'edited_product_cat', 'vanaveda_clear_category_caches' );
add_action( 'delete_product_cat', 'vanaveda_clear_category_caches' );
add_action( 'set_object_terms', 'vanaveda_maybe_clear_category_caches_on_terms', 10, 4 );
add_action( 'save_post_product', 'vanaveda_maybe_clear_category_caches_on_product_save' );
add_action( 'before_delete_post', 'vanaveda_maybe_clear_category_caches_on_product_event' );
add_action( 'trashed_post', 'vanaveda_maybe_clear_category_caches_on_product_event' );
add_action( 'untrashed_post', 'vanaveda_maybe_clear_category_caches_on_product_event' );
add_action( 'woocommerce_update_product', 'vanaveda_clear_category_caches' );
add_action( 'woocommerce_product_set_stock', 'vanaveda_clear_category_caches' );
add_action( 'woocommerce_variation_set_stock', 'vanaveda_clear_category_caches' );
add_action( 'customize_save_after', 'vanaveda_clear_category_caches' );

/**
 * Resolve bundled category image asset URL with request and transient caching.
 *
 * @param string $slug Category slug.
 * @return string
 */
function vanaveda_get_category_asset_image_url( $slug ) {
	static $cache    = array();
	static $last_gen = -1;
	$gen             = vanaveda_request_cache_gen( 'cat_asset_imgs' );
	if ( $gen !== $last_gen ) {
		$cache    = array();
		$last_gen = $gen;
	}

	$safe_slug = sanitize_file_name( (string) $slug );
	if ( '' === $safe_slug ) {
		return '';
	}
	if ( isset( $cache[ $safe_slug ] ) ) {
		return $cache[ $safe_slug ];
	}

	$stored = get_transient( 'vv_cat_asset_imgs_v5' );
	if ( false !== $stored && ! is_array( $stored ) ) {
		delete_transient( 'vv_cat_asset_imgs_v5' );
		$stored = array();
	} elseif ( ! is_array( $stored ) ) {
		$stored = array();
	}

	if ( isset( $stored[ $safe_slug ] ) && is_string( $stored[ $safe_slug ] ) ) {
		$cache[ $safe_slug ] = $stored[ $safe_slug ];
		return $cache[ $safe_slug ];
	}

	$img_rel              = 'assets/images/categories/' . $safe_slug . '.webp';
	$img_abs              = get_template_directory() . '/' . $img_rel;
	$img_url              = file_exists( $img_abs ) ? get_template_directory_uri() . '/' . $img_rel . '?v=' . filemtime( $img_abs ) : '';
	$cache[ $safe_slug ]  = $img_url;
	$stored[ $safe_slug ] = $img_url;
	set_transient( 'vv_cat_asset_imgs_v5', $stored, HOUR_IN_SECONDS );
	return $img_url;
}

/**
 * Get store product categories dynamically (top-level, non-empty).
 */
function vanaveda_get_product_categories( $limit = 8, $parent = 0 ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	static $cache    = array();
	static $last_gen = -1;
	$gen             = vanaveda_request_cache_gen( 'prod_cats' );
	if ( $gen !== $last_gen ) {
		$cache    = array();
		$last_gen = $gen;
	}

	$map_key = (int) $limit . '|' . (int) $parent;
	if ( isset( $cache[ $map_key ] ) ) {
		return $cache[ $map_key ];
	}

	$stored = get_transient( 'vv_prod_cats_v1' );
	if ( false !== $stored && ! is_array( $stored ) ) {
		delete_transient( 'vv_prod_cats_v1' );
		$stored = array();
	} elseif ( ! is_array( $stored ) ) {
		$stored = array();
	}

	if ( isset( $stored[ $map_key ] ) ) {
		$valid = is_array( $stored[ $map_key ] );
		if ( $valid ) {
			foreach ( $stored[ $map_key ] as $cached_term ) {
				if ( ! ( $cached_term instanceof WP_Term ) ) {
					$valid = false;
					break;
				}
			}
		}
		if ( $valid ) {
			$cache[ $map_key ] = $stored[ $map_key ];
			return $cache[ $map_key ];
		}
		delete_transient( 'vv_prod_cats_v1' );
		$stored = array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => $parent,
			'number'     => $limit,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$uncat  = get_term_by( 'slug', 'uncategorized', 'product_cat' );
	$result = array_values(
		array_filter(
			$terms,
			static function ( $term ) use ( $uncat ) {
				if ( $term->slug === 'uncategorized' ) {
					return false;
				}
				if ( $uncat && (int) $term->term_id === (int) $uncat->term_id ) {
					return false;
				}
				return true;
			}
		)
	);

	$cache[ $map_key ]  = $result;
	$stored[ $map_key ] = $result;
	set_transient( 'vv_prod_cats_v1', $stored, HOUR_IN_SECONDS );
	return $result;
}

/**
 * Get category thumbnail URL from term meta or first product image.
 */
function vanaveda_term_image_url( $term, $size = 'woocommerce_thumbnail' ) {
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$thumb_id = function_exists( 'get_term_meta' ) ? (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) : 0;
	if ( $thumb_id ) {
		$url = wp_get_attachment_image_url( $thumb_id, $size );
		if ( $url ) {
			return $url;
		}
	}
	return '';
}

/**
 * Hero slides: from Customizer (image, link, title, text, CTA).
 * Falls back to featured WooCommerce products when no slide is configured.
 */
function vanaveda_get_hero_slides() {
	$slides = array();
	$count  = (int) apply_filters( 'vanaveda_hero_slide_count', 5 );
	for ( $i = 1; $i <= $count; $i++ ) {
		$image = trim( (string) vanaveda_setting( 'hero_' . $i . '_image', '' ) );
		if ( '' === $image ) {
			continue;
		}
		$mobile_image = '';
		if ( false !== strpos( $image, '/assets/images/hero/' ) ) {
			// Upgrade legacy bundled hero-banner-{1..3}.jpg paths in Customizer automatically to crisp high-res WebP.
			$img_rel = strstr( strtok( $image, '?' ), '/assets/images/hero/' );
			if ( $img_rel ) {
				$webp_rel = preg_replace( '/\.jpe?g$/i', '.webp', $img_rel );
				if ( $webp_rel && file_exists( get_template_directory() . $webp_rel ) ) {
					$image   = get_template_directory_uri() . $webp_rel;
					$img_rel = $webp_rel;
				}
				if ( file_exists( get_template_directory() . $img_rel ) ) {
					$image = add_query_arg( 'v', (string) filemtime( get_template_directory() . $img_rel ), $image );
				}
			}
			$mobile_candidate = preg_replace( '/\.(?:jpe?g|webp)(?:\?.*)?$/i', '-mobile.webp', $image );
			if ( $mobile_candidate !== $image ) {
				$relative = strstr( strtok( $mobile_candidate, '?' ), '/assets/images/hero/' );
				if ( $relative && file_exists( get_template_directory() . $relative ) ) {
					$mobile_image = add_query_arg( 'v', (string) filemtime( get_template_directory() . $relative ), strtok( $mobile_candidate, '?' ) );
				}
			}
		}
		$raw_link = trim( (string) vanaveda_setting( 'hero_' . $i . '_link', '' ) );
		if ( '' !== $raw_link ) {
			$parsed_link = wp_parse_url( $raw_link );
			$parsed_home = wp_parse_url( home_url( '/' ) );
			if ( ! empty( $parsed_link['host'] ) && ! empty( $parsed_home['host'] ) && in_array( $parsed_link['host'], array( '127.0.0.1', 'localhost' ), true ) ) {
				$raw_path = isset( $parsed_link['path'] ) ? $parsed_link['path'] : '/';
				$raw_q    = isset( $parsed_link['query'] ) ? '?' . $parsed_link['query'] : '';
				$raw_link = home_url( $raw_path . $raw_q );
			}
		}
		$slides[] = array(
			'image'        => $image,
			'mobile_image' => $mobile_image,
			'link'         => $raw_link,
			'eyebrow'      => trim( (string) vanaveda_setting( 'hero_' . $i . '_eyebrow', '' ) ),
			'title'        => trim( (string) vanaveda_setting( 'hero_' . $i . '_title', '' ) ),
			'desc'         => trim( (string) vanaveda_setting( 'hero_' . $i . '_desc', '' ) ),
			'cta_text'     => trim( (string) vanaveda_setting( 'hero_' . $i . '_cta', '' ) ),
		);
	}

	// Bundled Krishna-style full-width crisp WebP hero banners when no Customizer slides are configured.
	if ( empty( $slides ) ) {
		for ( $i = 1; $i <= 3; $i++ ) {
			$rel = '/assets/images/hero/hero-banner-' . $i . '.webp';
			if ( ! file_exists( get_template_directory() . $rel ) ) {
				continue;
			}
			$mobile_rel = '/assets/images/hero/hero-banner-' . $i . '-mobile.webp';
			$slides[]   = array(
				'image'        => add_query_arg( 'v', (string) filemtime( get_template_directory() . $rel ), get_template_directory_uri() . $rel ),
				'mobile_image' => file_exists( get_template_directory() . $mobile_rel ) ? add_query_arg( 'v', (string) filemtime( get_template_directory() . $mobile_rel ), get_template_directory_uri() . $mobile_rel ) : '',
				'link'         => vanaveda_shop_url(),
				'eyebrow'      => '',
				'title'        => '',
				'desc'         => '',
				'cta_text'     => '',
			);
		}
	}

	if ( empty( $slides ) && function_exists( 'wc_get_products' ) ) {
		$featured = wc_get_products(
			array(
				'limit'    => 5,
				'status'   => 'publish',
				'featured' => true,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		);
		if ( empty( $featured ) ) {
			$featured = wc_get_products(
				array(
					'limit'   => 5,
					'status'  => 'publish',
					'orderby' => 'popularity',
				)
			);
		}
		foreach ( $featured as $product ) {
			$img = vanaveda_product_image_url( $product, 'full' );
			if ( ! $img ) {
				continue;
			}
			$slides[] = array(
				'image'        => $img,
				'mobile_image' => '',
				'link'         => get_permalink( $product->get_id() ),
				'eyebrow'      => '',
				'title'        => '',
				'desc'         => '',
				'cta_text'     => '',
			);
		}
	}

	return apply_filters( 'vanaveda_hero_slides', $slides );
}

/**
 * Get USP strip items (lines: icon|text) from Customizer, else derived from store data.
 */
function vanaveda_get_usp_items() {
	$rows = vanaveda_parse_lines( (string) vanaveda_setting( 'usp_items', '' ) );
	if ( ! empty( $rows ) ) {
		$items = array();
		foreach ( $rows as $row ) {
			$items[] = array(
				'icon' => $row[0] ?: 'verified',
				'text' => $row[1] ?? '',
			);
		}
		return apply_filters( 'vanaveda_usp_items', $items );
	}

	$items     = array();
	$threshold = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) );
	if ( '' !== $threshold && is_numeric( $threshold ) ) {
		$items[] = array(
			'icon' => 'local_shipping',
			'text' => sprintf( __( 'Free Delivery on orders above %s', 'vanaveda' ), vanaveda_format_inr( $threshold ) ),
		);
	}
	if ( vanaveda_wc_active() ) {
		$total = (int) wp_count_posts( 'product' )->publish;
		if ( $total > 0 ) {
			$items[] = array(
				'icon' => 'eco',
				'text' => sprintf( _n( '%d Herbal Product', '%d Herbal Products', $total, 'vanaveda' ), $total ),
			);
		}
	}
	return apply_filters( 'vanaveda_usp_items', array_slice( $items, 0, 4 ) );
}

/**
 * Scrolling marquee items (lines: icon|text) from Customizer.
 */
function vanaveda_get_marquee_items() {
	$rows  = vanaveda_parse_lines( (string) vanaveda_setting( 'marquee_items', '' ) );
	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'icon' => $row[0] ?: 'eco',
			'text' => $row[1] ?? '',
		);
	}
	if ( empty( $items ) ) {
		$items = vanaveda_get_usp_items();
	}
	// Always show at least 3 highlights, even when the Customizer field is empty.
	if ( count( $items ) < 3 ) {
		$defaults = array(
			array( 'icon' => 'eco', 'text' => __( 'Ayurvedic & Herbal Products', 'vanaveda' ) ),
			array( 'icon' => 'local_shipping', 'text' => __( 'Supplies Across India', 'vanaveda' ) ),
			array( 'icon' => 'verified', 'text' => __( 'Namo Ayurveda Private Limited', 'vanaveda' ) ),
		);
		$existing = wp_list_pluck( $items, 'text' );
		foreach ( $defaults as $default_item ) {
			if ( count( $items ) >= 4 ) {
				break;
			}
			if ( ! in_array( $default_item['text'], $existing, true ) ) {
				$items[]   = $default_item;
				$existing[] = $default_item['text'];
			}
		}
		$items = array_slice( $items, 0, 4 );
	}
	return apply_filters( 'vanaveda_marquee_items', $items );
}

/**
 * Convert a YouTube / video URL into an embed URL.
 */
function vanaveda_video_embed_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( false !== strpos( $url, 'youtube.com/embed/' ) || false !== strpos( $url, 'player.vimeo.com' ) ) {
		return $url;
	}
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	$vid  = '';
	if ( false !== strpos( $host, 'youtu.be' ) ) {
		$vid = ltrim( $parts['path'] ?? '', '/' );
	} elseif ( false !== strpos( $host, 'youtube.com' ) ) {
		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $q );
			$vid = $q['v'] ?? '';
		}
		if ( ! $vid && preg_match( '#/shorts/([^/?]+)#', $parts['path'] ?? '', $m ) ) {
			$vid = $m[1];
		}
	}
	if ( '' !== $vid ) {
		return 'https://www.youtube.com/embed/' . rawurlencode( $vid ) . '?autoplay=1&mute=1&loop=1&playlist=' . rawurlencode( $vid ) . '&rel=0';
	}
	return $url;
}

/**
 * Build one homepage video item. YouTube links get a lightweight
 * click-to-play facade (poster from YouTube's image CDN); other URLs fall
 * back to a direct embed.
 */
function vanaveda_video_item( $url = '', $title = '', $tag = '', $author = '', $youtube_id = '', $product_slug = '' ) {
	$item = array(
		'id'           => '',
		'embed'        => '',
		'embed_modal'  => '',
		'watch'        => '',
		'poster'       => '',
		'title'        => trim( (string) $title ),
		'tag'          => trim( (string) $tag ),
		'author'       => trim( (string) $author ),
		'product_slug' => trim( (string) $product_slug ),
	);
	$vid  = trim( (string) $youtube_id );
	$url  = trim( (string) $url );
	if ( '' === $vid && '' !== $url ) {
		if ( preg_match( '#(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/))([A-Za-z0-9_-]{6,})#', $url, $m ) ) {
			$vid = $m[1];
		}
	}
	if ( '' !== $vid ) {
		$eid                 = rawurlencode( $vid );
		$item['id']          = $vid;
		$item['embed']       = 'https://www.youtube.com/embed/' . $eid . '?autoplay=1&mute=1&loop=1&playlist=' . $eid . '&controls=0&modestbranding=1&rel=0&playsinline=1&enablejsapi=1';
		$item['embed_modal'] = 'https://www.youtube.com/embed/' . $eid . '?autoplay=1&mute=0&controls=1&rel=0&playsinline=1';
		$item['watch']       = 'https://www.youtube.com/watch?v=' . $eid;
		$item['poster']      = 'https://i.ytimg.com/vi_webp/' . $eid . '/oar2.webp';
		return $item;
	}
	if ( '' !== $url ) {
		$item['embed']       = vanaveda_video_embed_url( $url );
		$item['embed_modal'] = $item['embed'];
		$item['watch']       = $url;
	}
	return $item;
}

/**
 * Homepage video slider items. Customizer entries (video_1, video_2) override
 * the default curated list.
 */
function vanaveda_get_home_videos() {
	$brand_author = vanaveda_get_brand_name();
	$videos       = array();
	for ( $i = 1; $i <= 2; $i++ ) {
		$url = trim( (string) vanaveda_setting( 'video_' . $i . '_url', '' ) );
		if ( '' === $url ) {
			continue;
		}
		$videos[] = vanaveda_video_item( $url, trim( (string) vanaveda_setting( 'video_' . $i . '_title', '' ) ), '', $brand_author );
	}
	if ( ! empty( $videos ) ) {
		return $videos;
	}
	$defaults = array(
		array( '5j80OZK55xo', __( 'Jeera Water for Gut Health', 'vanaveda' ), __( 'Digestion', 'vanaveda' ), $brand_author, 'kabjkaatu-churn' ),
		array( 'OfyiT6dgF2E', __( 'Chyavanprash: 47 Ingredients for Immunity', 'vanaveda' ), __( 'Immunity', 'vanaveda' ), $brand_author, 'balina-capsule' ),
		array( 'Zg0ip3W-_qo', __( 'Sleepy After Eating? 3 Simple Tips', 'vanaveda' ), __( 'Daily Routine', 'vanaveda' ), $brand_author, 'zero-pain-oil' ),
		array( 'E-lzrdmPADk', __( 'Sabja Seeds to Cool the Body', 'vanaveda' ), __( 'Summer Care', 'vanaveda' ), $brand_author, 'ayurvedic-pain-oil' ),
		array( 'd9QIkAR7MFI', __( 'Chia Seeds: A Simple Home Remedy', 'vanaveda' ), __( 'Wellness Care', 'vanaveda' ), $brand_author, 'she-feel-capsule' ),
	);
	foreach ( $defaults as $row ) {
		$videos[] = vanaveda_video_item( '', $row[1], $row[2], $row[3], $row[0], $row[4] );
	}
	return $videos;
}

/**
 * Press / "As seen in" links (Customizer lines: url|label).
 */
function vanaveda_get_press_links() {
	$rows = vanaveda_parse_lines( (string) vanaveda_setting( 'press_links', '' ) );
	$out  = array();
	foreach ( $rows as $row ) {
		$label = $row[1] ?? '';
		$url   = $row[0] ?? '';
		if ( '' !== $label && '' !== $url ) {
			$out[] = array(
				'url'   => $url,
				'label' => $label,
			);
		}
	}
	return $out;
}

/**
 * Resolve the combo-deals product category slug from Customizer.
 */
function vanaveda_get_combo_category_slug() {
	static $cached_slug = null;
	static $last_gen    = -1;
	$gen                = vanaveda_request_cache_gen( 'combo_slug' );
	if ( $gen !== $last_gen ) {
		$cached_slug = null;
		$last_gen    = $gen;
	}

	if ( null !== $cached_slug ) {
		return $cached_slug;
	}

	$stored = get_transient( 'vv_combo_cat_slug_v1' );
	if ( is_string( $stored ) ) {
		$cached_slug = $stored;
		return $cached_slug;
	}
	if ( false !== $stored ) {
		delete_transient( 'vv_combo_cat_slug_v1' );
	}

	$resolved = '';
	$slug     = trim( (string) vanaveda_setting( 'combos_category', '' ) );
	if ( '' !== $slug && taxonomy_exists( 'product_cat' ) ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$resolved = $slug;
		}
	}
	if ( '' === $resolved && taxonomy_exists( 'product_cat' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'search'     => 'combo',
			)
		);
		if ( is_wp_error( $terms ) ) {
			return '';
		}
		if ( ! empty( $terms ) ) {
			$resolved = $terms[0]->slug;
		}
	}

	$cached_slug = $resolved;
	set_transient( 'vv_combo_cat_slug_v1', $resolved, HOUR_IN_SECONDS );
	return $resolved;
}

/**
 * Footer/account links derived from existing published pages only.
 */
function vanaveda_get_page_link_if_exists( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page && 'publish' === $page->post_status ) {
		return get_permalink( $page->ID );
	}
	return '';
}

/**
 * Invalidate cached store stats transient.
 */
function vanaveda_clear_store_stats_cache() {
	delete_transient( 'vv_store_stats_v1' );
}

/**
 * Invalidate store stats cache when a product review comment changes.
 *
 * @param int $comment_id Comment ID.
 */
function vanaveda_maybe_clear_store_stats_on_comment( $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment ) {
		return;
	}
	if ( ( '' === $comment->comment_type || 'review' === $comment->comment_type ) && 'product' === get_post_type( (int) $comment->comment_post_ID ) ) {
		vanaveda_clear_store_stats_cache();
	}
}

/**
 * Invalidate store stats cache when product review rating metadata changes.
 *
 * @param int|array $meta_id    Meta ID or array of meta IDs.
 * @param int       $comment_id Comment ID.
 * @param string    $meta_key   Meta key.
 */
function vanaveda_maybe_clear_store_stats_on_comment_meta( $meta_id, $comment_id, $meta_key ) {
	if ( 'rating' !== $meta_key ) {
		return;
	}
	$comment = get_comment( $comment_id );
	if ( ! $comment ) {
		return;
	}
	if ( 'review' === $comment->comment_type && 'product' === get_post_type( (int) $comment->comment_post_ID ) ) {
		vanaveda_clear_store_stats_cache();
	}
}

/**
 * Invalidate store stats cache when a product is saved (non-autosave, non-revision).
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_store_stats_on_product_save( $post_id ) {
	if ( ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) || ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) ) {
		return;
	}
	vanaveda_clear_store_stats_cache();
}

/**
 * Invalidate store stats cache when a product is deleted, trashed, or restored.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_store_stats_on_product_event( $post_id ) {
	if ( 'product' === get_post_type( $post_id ) ) {
		vanaveda_clear_store_stats_cache();
	}
}

add_action( 'comment_post', 'vanaveda_maybe_clear_store_stats_on_comment' );
add_action( 'edit_comment', 'vanaveda_maybe_clear_store_stats_on_comment' );
add_action( 'wp_set_comment_status', 'vanaveda_maybe_clear_store_stats_on_comment' );
add_action( 'delete_comment', 'vanaveda_maybe_clear_store_stats_on_comment' );
add_action( 'trashed_comment', 'vanaveda_maybe_clear_store_stats_on_comment' );
add_action( 'untrashed_comment', 'vanaveda_maybe_clear_store_stats_on_comment' );
add_action( 'added_comment_meta', 'vanaveda_maybe_clear_store_stats_on_comment_meta', 10, 3 );
add_action( 'updated_comment_meta', 'vanaveda_maybe_clear_store_stats_on_comment_meta', 10, 3 );
add_action( 'deleted_comment_meta', 'vanaveda_maybe_clear_store_stats_on_comment_meta', 10, 3 );
add_action( 'save_post_product', 'vanaveda_maybe_clear_store_stats_on_product_save' );
add_action( 'before_delete_post', 'vanaveda_maybe_clear_store_stats_on_product_event' );
add_action( 'trashed_post', 'vanaveda_maybe_clear_store_stats_on_product_event' );
add_action( 'untrashed_post', 'vanaveda_maybe_clear_store_stats_on_product_event' );

/**
 * Store stats computed live from WooCommerce data (no fixed numbers).
 */
function vanaveda_get_store_stats() {
	$stats = array(
		'products'     => 0,
		'reviews'      => 0,
		'avg_rating'   => 0,
		'rating_count' => 0,
	);

	if ( ! vanaveda_wc_active() ) {
		return $stats;
	}

	$cached = get_transient( 'vv_store_stats_v1' );
	if (
		is_array( $cached )
		&& isset( $cached['products'], $cached['reviews'], $cached['avg_rating'], $cached['rating_count'] )
		&& is_numeric( $cached['products'] )
		&& is_numeric( $cached['reviews'] )
		&& is_numeric( $cached['avg_rating'] )
		&& is_numeric( $cached['rating_count'] )
	) {
		return array(
			'products'     => (int) $cached['products'],
			'reviews'      => (int) $cached['reviews'],
			'avg_rating'   => round( (float) $cached['avg_rating'], 1 ),
			'rating_count' => (int) $cached['rating_count'],
		);
	}
	if ( false !== $cached ) {
		delete_transient( 'vv_store_stats_v1' );
	}

	$count_obj         = wp_count_posts( 'product' );
	$stats['products'] = ( $count_obj && isset( $count_obj->publish ) ) ? (int) $count_obj->publish : 0;

	global $wpdb;
	if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
		return $stats;
	}

	$wpdb->last_error = '';
	$sql              = $wpdb->prepare(
		"SELECT
			COUNT(*) AS review_count,
			COUNT(CASE WHEN rating_val > 0 THEN 1 END) AS rating_count,
			COALESCE(SUM(CASE WHEN rating_val > 0 THEN rating_val ELSE 0 END), 0) AS rating_sum
		FROM (
			SELECT
				c.comment_ID,
				CAST(cm.meta_value AS SIGNED) AS rating_val
			FROM {$wpdb->comments} c
			INNER JOIN {$wpdb->posts} p
				ON p.ID = c.comment_post_ID
			LEFT JOIN (
				SELECT comment_id, MIN(meta_id) AS first_meta_id
				FROM {$wpdb->commentmeta}
				WHERE meta_key = %s
				GROUP BY comment_id
			) first_cm
				ON first_cm.comment_id = c.comment_ID
			LEFT JOIN {$wpdb->commentmeta} cm
				ON cm.meta_id = first_cm.first_meta_id
			WHERE c.comment_approved = %s
				AND c.comment_type = %s
				AND p.post_type = %s
		) stats_rows",
		'rating',
		'1',
		'review',
		'product'
	);

	$row = $wpdb->get_row( $sql );
	if ( ! is_object( $row ) || '' !== (string) $wpdb->last_error ) {
		return $stats;
	}

	$stats['reviews'] = isset( $row->review_count ) ? (int) $row->review_count : 0;
	$num              = isset( $row->rating_count ) ? (int) $row->rating_count : 0;
	$sum              = isset( $row->rating_sum ) ? (int) $row->rating_sum : 0;

	if ( $num > 0 ) {
		$stats['avg_rating']   = round( $sum / $num, 1 );
		$stats['rating_count'] = $num;
	}

	set_transient( 'vv_store_stats_v1', $stats, 30 * MINUTE_IN_SECONDS );
	return $stats;
}

/**
 * Social links configured in Customizer.
 */
function vanaveda_get_social_links() {
	$networks = array(
		'instagram_url' => array( 'key' => 'instagram', 'label' => __( 'Instagram', 'vanaveda' ) ),
		'facebook_url'  => array( 'key' => 'facebook', 'label' => __( 'Facebook', 'vanaveda' ) ),
		'youtube_url'   => array( 'key' => 'youtube', 'label' => __( 'YouTube', 'vanaveda' ) ),
		'twitter_url'   => array( 'key' => 'twitter', 'label' => __( 'X (Twitter)', 'vanaveda' ) ),
	);
	$out = array();
	foreach ( $networks as $setting_key => $meta ) {
		$url = trim( (string) vanaveda_setting( $setting_key, '' ) );
		if ( '' !== $url ) {
			$out[] = array(
				'key'   => $meta['key'],
				'url'   => $url,
				'label' => $meta['label'],
			);
		}
	}
	$raw_wa = preg_replace( '/[^0-9]/', '', (string) vanaveda_setting( 'whatsapp_number', '' ) );
	if ( '' !== $raw_wa ) {
		$out[] = array(
			'key'   => 'whatsapp',
			'url'   => 'https://wa.me/' . $raw_wa,
			'label' => __( 'WhatsApp', 'vanaveda' ),
		);
	}
	return $out;
}

/**
 * Cached product search catalog for zero-DB-load instant client-side search.
 * Stored in a 12-hour WordPress transient and auto-flushed on product/category updates.
 *
 * @return array<int, array<string, string>>
 */
function vanaveda_get_search_catalog() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$cache_key = 'vanaveda_search_catalog_v5';
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$catalog         = array();
	$header_products = wc_get_products(
		array(
			'limit'   => 48,
			'status'  => 'publish',
			'orderby' => 'menu_order',
			'order'   => 'ASC',
		)
	);
	foreach ( $header_products as $hp ) {
		$hp_cats   = wp_get_post_terms( $hp->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		$hp_tags   = wp_get_post_terms( $hp->get_id(), 'product_tag', array( 'fields' => 'names' ) );
		$hp_cat    = ( ! is_wp_error( $hp_cats ) && ! empty( $hp_cats ) ) ? (string) $hp_cats[0] : __( 'Ayurveda', 'vanaveda' );
		$hp_raw    = $hp->get_price();
		$hp_price  = ( '' !== $hp_raw && is_numeric( $hp_raw ) && (float) $hp_raw > 0 ) ? vanaveda_format_inr( $hp_raw ) : __( 'Price on request', 'vanaveda' );
		$hp_desc   = substr( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $hp->get_short_description() ) ) ), 0, 180 );
		$hp_sub    = (string) get_post_meta( $hp->get_id(), '_vv_subtitle', true );
		$hp_sku    = (string) $hp->get_sku();
		$raw_terms = strtolower(
			implode(
				' ',
				array(
					$hp->get_name(),
					implode( ' ', is_array( $hp_cats ) ? $hp_cats : array() ),
					implode( ' ', is_array( $hp_tags ) ? $hp_tags : array() ),
					$hp_sub,
					$hp_desc,
					$hp_sku,
				)
			)
		);
		$norm_words = array_unique( array_filter( explode( ' ', trim( (string) preg_replace( '/\s+/', ' ', preg_replace( '/[^a-z0-9\s]/', ' ', $raw_terms ) ) ) ) ) );
		$catalog[]  = array(
			'id'        => $hp->get_id(),
			'title'     => $hp->get_name(),
			'url'       => get_permalink( $hp->get_id() ),
			'thumb'     => vanaveda_product_image_url( $hp, 'woocommerce_thumbnail' ),
			'cat'       => $hp_cat,
			'price'     => $hp_price,
			'price_num' => is_numeric( $hp_raw ) ? (float) $hp_raw : 0.0,
			'featured'  => $hp->is_featured() ? 1 : 0,
			'sales'     => (int) $hp->get_total_sales(),
			'terms'     => implode( ' ', $norm_words ),
		);
	}
	set_transient( $cache_key, $catalog, 12 * HOUR_IN_SECONDS );
	return $catalog;
}

/**
 * Flush cached header search catalog when products or categories change.
 */
function vanaveda_flush_search_catalog_cache() {
	delete_transient( 'vanaveda_search_catalog_v5' );
	delete_transient( 'vanaveda_llms_txt_v2' );
}
add_action( 'save_post_product', 'vanaveda_flush_search_catalog_cache' );
add_action( 'woocommerce_update_product', 'vanaveda_flush_search_catalog_cache' );
add_action( 'woocommerce_new_product', 'vanaveda_flush_search_catalog_cache' );
add_action( 'deleted_post', 'vanaveda_flush_search_catalog_cache' );
add_action( 'edited_product_cat', 'vanaveda_flush_search_catalog_cache' );
add_action( 'create_product_cat', 'vanaveda_flush_search_catalog_cache' );

/**
 * Flush cached homepage product grids when products, stock, categories, thumbnails, or Customizer change.
 */
function vanaveda_clear_homepage_grids_cache() {
	delete_transient( 'vv_home_grids_v5' );
}

/**
 * Invalidate homepage grid cache only when a deleted post is a product or variation.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_homepage_grids_on_delete( $post_id ) {
	$type = get_post_type( $post_id );
	if ( in_array( $type, array( 'product', 'product_variation' ), true ) ) {
		vanaveda_clear_homepage_grids_cache();
	}
}

/**
 * Invalidate homepage grid cache only when product_cat terms change.
 *
 * @param int    $object_id Object ID.
 * @param array  $terms     Term IDs.
 * @param array  $tt_ids    Term taxonomy IDs.
 * @param string $taxonomy  Taxonomy slug.
 */
function vanaveda_maybe_clear_homepage_grids_on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( 'product_cat' === $taxonomy ) {
		vanaveda_clear_homepage_grids_cache();
	}
}

/**
 * Invalidate homepage grid cache only when category thumbnail_id meta changes.
 *
 * @param int    $meta_id  Meta ID.
 * @param int    $term_id  Term ID.
 * @param string $meta_key Meta key.
 */
function vanaveda_maybe_clear_homepage_grids_on_term_meta( $meta_id, $term_id, $meta_key ) {
	if ( 'thumbnail_id' === $meta_key ) {
		vanaveda_clear_homepage_grids_cache();
	}
}

add_action( 'save_post_product', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'before_delete_post', 'vanaveda_maybe_clear_homepage_grids_on_delete' );
add_action( 'woocommerce_update_product', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'woocommerce_product_set_stock', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'woocommerce_variation_set_stock', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'set_object_terms', 'vanaveda_maybe_clear_homepage_grids_on_terms', 10, 4 );
add_action( 'created_product_cat', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'edited_product_cat', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'delete_product_cat', 'vanaveda_clear_homepage_grids_cache' );
add_action( 'added_term_meta', 'vanaveda_maybe_clear_homepage_grids_on_term_meta', 10, 3 );
add_action( 'updated_term_meta', 'vanaveda_maybe_clear_homepage_grids_on_term_meta', 10, 3 );
add_action( 'deleted_term_meta', 'vanaveda_maybe_clear_homepage_grids_on_term_meta', 10, 3 );
add_action( 'customize_save_after', 'vanaveda_clear_homepage_grids_cache' );

/**
 * Load and hydrate homepage WooCommerce product grids using versioned transient cache (vv_home_grids_v1).
 *
 * @param WP_Term[] $categories        Categories displayed in Shop by Categories.
 * @param WP_Term[] $concern_cats      Categories used for Concern product grid.
 * @param string    $combo_slug        Combo category slug.
 * @param int       $bestsellers_limit Max bestseller products.
 * @param int       $combos_limit      Max combo products.
 * @return array{concern_products: array, bestsellers: array, combo_products: array, cat_fallback_imgs: array}
 */
function vanaveda_get_homepage_grids( $categories, $concern_cats, $combo_slug, $bestsellers_limit, $combos_limit ) {
	$empty = array(
		'concern_products'  => array(),
		'bestsellers'       => array(),
		'combo_products'    => array(),
		'cat_fallback_imgs' => array(),
	);
	if ( ! vanaveda_wc_active() ) {
		return $empty;
	}

	$bestsellers_limit = max( 1, (int) $bestsellers_limit );
	$combos_limit      = max( 1, (int) $combos_limit );
	$sig               = md5(
		wp_json_encode(
			array(
				'cats'         => array_map( static function ( $c ) { return (int) $c->term_id; }, (array) $categories ),
				'concern_cats' => array_map( static function ( $c ) { return (int) $c->term_id; }, (array) $concern_cats ),
				'combo'        => (string) $combo_slug,
				'bs'           => $bestsellers_limit,
				'cb'           => $combos_limit,
			)
		)
	);

	$cached = get_transient( 'vv_home_grids_v5' );
	if (
		is_array( $cached )
		&& isset( $cached['sig'], $cached['concern_ids'], $cached['bestseller_ids'], $cached['combo_ids'], $cached['cat_fallback_imgs'] )
		&& hash_equals( $sig, (string) $cached['sig'] )
		&& is_array( $cached['concern_ids'] )
		&& is_array( $cached['bestseller_ids'] )
		&& is_array( $cached['combo_ids'] )
		&& is_array( $cached['cat_fallback_imgs'] )
	) {
		$all_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', array_merge( $cached['concern_ids'], $cached['bestseller_ids'], $cached['combo_ids'] ) )
				)
			)
		);

		$by_id = array();
		if ( ! empty( $all_ids ) ) {
			$hydrated = wc_get_products(
				array(
					'include' => $all_ids,
					'limit'   => count( $all_ids ),
					'status'  => 'publish',
				)
			);
			foreach ( (array) $hydrated as $prod ) {
				if ( ! is_object( $prod ) || ! method_exists( $prod, 'get_id' ) ) {
					continue;
				}
				$pid = (int) $prod->get_id();
				if ( function_exists( 'post_password_required' ) && post_password_required( $pid ) ) {
					continue;
				}
				if ( method_exists( $prod, 'is_visible' ) && ! $prod->is_visible() ) {
					continue;
				}
				$by_id[ $pid ] = $prod;
			}
		}

		if ( count( $by_id ) === count( $all_ids ) ) {
			$hydrate_list = static function ( $ids ) use ( $by_id ) {
				$out = array();
				foreach ( $ids as $id ) {
					$pid = absint( $id );
					if ( $pid > 0 && isset( $by_id[ $pid ] ) ) {
						$out[] = $by_id[ $pid ];
					}
				}
				return $out;
			};

			return array(
				'concern_products'  => $hydrate_list( $cached['concern_ids'] ),
				'bestsellers'       => $hydrate_list( $cached['bestseller_ids'] ),
				'combo_products'    => $hydrate_list( $cached['combo_ids'] ),
				'cat_fallback_imgs' => $cached['cat_fallback_imgs'],
			);
		}

		delete_transient( 'vv_home_grids_v5' );
	}

	// Cache miss or malformed cache: run exact original WooCommerce queries.
	$concern_products = array();
	if ( ! empty( $concern_cats ) ) {
		$seen = array();
		foreach ( $concern_cats as $cat ) {
			$cat_products = wc_get_products(
				array(
					'limit'    => 4,
					'status'   => 'publish',
					'category' => array( $cat->slug ),
					'orderby'  => 'popularity',
				)
			);
			foreach ( $cat_products as $p ) {
				if ( ! isset( $seen[ $p->get_id() ] ) ) {
					$seen[ $p->get_id() ] = true;
					$concern_products[]   = $p;
				}
			}
			if ( count( $concern_products ) >= 12 ) {
				break;
			}
		}
	}

	$combo_term    = ( '' !== $combo_slug && taxonomy_exists( 'product_cat' ) ) ? get_term_by( 'slug', $combo_slug, 'product_cat' ) : false;
	$combo_term_id = ( $combo_term && ! is_wp_error( $combo_term ) ) ? (int) $combo_term->term_id : 0;

	$bestsellers = wc_get_products(
		array(
			'limit'   => $bestsellers_limit + 4,
			'status'  => 'publish',
			'orderby' => 'popularity',
		)
	);
	$bestsellers = array_slice(
		array_values(
			array_filter(
				$bestsellers,
				static function ( $p ) use ( $combo_term_id ) {
					if ( $combo_term_id <= 0 ) {
						return true;
					}
					return ! in_array( $combo_term_id, array_map( 'intval', (array) $p->get_category_ids() ), true );
				}
			)
		),
		0,
		$bestsellers_limit
	);

	$combo_products = array();
	if ( '' !== $combo_slug ) {
		$combo_products = wc_get_products(
			array(
				'limit'    => $combos_limit,
				'status'   => 'publish',
				'category' => array( $combo_slug ),
				'orderby'  => 'popularity',
			)
		);
	}

	$cat_fallback_imgs = array();
	foreach ( (array) $categories as $cat ) {
		$cat_img = vanaveda_term_image_url( $cat, 'woocommerce_thumbnail' );
		if ( ! $cat_img ) {
			$cat_img = vanaveda_get_category_asset_image_url( $cat->slug );
		}
		if ( ! $cat_img ) {
			$cat_prods = wc_get_products(
				array(
					'limit'    => 1,
					'status'   => 'publish',
					'category' => array( $cat->slug ),
				)
			);
			if ( ! empty( $cat_prods ) ) {
				$cat_img = (string) vanaveda_product_image_url( $cat_prods[0], 'woocommerce_thumbnail' );
			}
		}
		if ( $cat_img ) {
			$cat_fallback_imgs[ (int) $cat->term_id ] = (string) $cat_img;
		}
	}

	$payload = array(
		'sig'               => $sig,
		'concern_ids'       => array_map( static function ( $p ) { return (int) $p->get_id(); }, $concern_products ),
		'bestseller_ids'    => array_map( static function ( $p ) { return (int) $p->get_id(); }, $bestsellers ),
		'combo_ids'         => array_map( static function ( $p ) { return (int) $p->get_id(); }, $combo_products ),
		'cat_fallback_imgs' => $cat_fallback_imgs,
	);
	set_transient( 'vv_home_grids_v5', $payload, 10 * MINUTE_IN_SECONDS );

	return array(
		'concern_products'  => $concern_products,
		'bestsellers'       => $bestsellers,
		'combo_products'    => $combo_products,
		'cat_fallback_imgs' => $cat_fallback_imgs,
	);
}

/**
 * Invalidate cached homepage testimonials transient.
 */
function vanaveda_clear_homepage_testimonials_cache() {
	delete_transient( 'vv_home_testimonials_v1' );
}

/**
 * Invalidate homepage testimonials cache when a product review comment changes.
 *
 * @param int $comment_id Comment ID.
 */
function vanaveda_maybe_clear_home_testimonials_on_comment( $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment ) {
		return;
	}
	if ( ( '' === $comment->comment_type || 'review' === $comment->comment_type ) && 'product' === get_post_type( (int) $comment->comment_post_ID ) ) {
		vanaveda_clear_homepage_testimonials_cache();
	}
}

/**
 * Invalidate homepage testimonials cache when product review rating metadata changes.
 *
 * @param int|array $meta_id    Meta ID or array of meta IDs.
 * @param int       $comment_id Comment ID.
 * @param string    $meta_key   Meta key.
 */
function vanaveda_maybe_clear_home_testimonials_on_comment_meta( $meta_id, $comment_id, $meta_key ) {
	if ( 'rating' !== $meta_key ) {
		return;
	}
	$comment = get_comment( $comment_id );
	if ( ! $comment ) {
		return;
	}
	if ( 'review' === $comment->comment_type && 'product' === get_post_type( (int) $comment->comment_post_ID ) ) {
		vanaveda_clear_homepage_testimonials_cache();
	}
}

/**
 * Invalidate homepage testimonials cache when a product is saved (non-autosave, non-revision).
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_home_testimonials_on_product_save( $post_id ) {
	if ( ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) || ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) ) {
		return;
	}
	vanaveda_clear_homepage_testimonials_cache();
}

/**
 * Invalidate homepage testimonials cache when a product is deleted, trashed, or restored.
 *
 * @param int $post_id Post ID.
 */
function vanaveda_maybe_clear_home_testimonials_on_product_event( $post_id ) {
	if ( 'product' === get_post_type( $post_id ) ) {
		vanaveda_clear_homepage_testimonials_cache();
	}
}

add_action( 'comment_post', 'vanaveda_maybe_clear_home_testimonials_on_comment' );
add_action( 'edit_comment', 'vanaveda_maybe_clear_home_testimonials_on_comment' );
add_action( 'wp_set_comment_status', 'vanaveda_maybe_clear_home_testimonials_on_comment' );
add_action( 'delete_comment', 'vanaveda_maybe_clear_home_testimonials_on_comment' );
add_action( 'trashed_comment', 'vanaveda_maybe_clear_home_testimonials_on_comment' );
add_action( 'untrashed_comment', 'vanaveda_maybe_clear_home_testimonials_on_comment' );
add_action( 'added_comment_meta', 'vanaveda_maybe_clear_home_testimonials_on_comment_meta', 10, 3 );
add_action( 'updated_comment_meta', 'vanaveda_maybe_clear_home_testimonials_on_comment_meta', 10, 3 );
add_action( 'deleted_comment_meta', 'vanaveda_maybe_clear_home_testimonials_on_comment_meta', 10, 3 );
add_action( 'save_post_product', 'vanaveda_maybe_clear_home_testimonials_on_product_save' );
add_action( 'before_delete_post', 'vanaveda_maybe_clear_home_testimonials_on_product_event' );
add_action( 'trashed_post', 'vanaveda_maybe_clear_home_testimonials_on_product_event' );
add_action( 'untrashed_post', 'vanaveda_maybe_clear_home_testimonials_on_product_event' );
add_action( 'customize_save_after', 'vanaveda_clear_homepage_testimonials_cache' );

/**
 * Load homepage testimonials from live approved product reviews (batched product lookup) or sample fallback, cached in vv_home_testimonials_v1.
 *
 * @return array{items: array<int, array<string, mixed>>, using_sample: bool}
 */
function vanaveda_get_homepage_testimonials() {
	$t_count   = max( 1, (int) vanaveda_setting( 'testimonials_count', 6 ) );
	$t_sample  = (string) vanaveda_setting( 'testimonials_sample', '' );
	$wc_active = vanaveda_wc_active();
	$sig       = md5(
		wp_json_encode(
			array(
				'count'  => $t_count,
				'sample' => $t_sample,
				'wc'     => $wc_active ? 1 : 0,
			)
		)
	);

	$cached = get_transient( 'vv_home_testimonials_v2' );
	if (
		is_array( $cached )
		&& isset( $cached['sig'], $cached['items'], $cached['using_sample'] )
		&& $cached['sig'] === $sig
		&& is_array( $cached['items'] )
		&& is_bool( $cached['using_sample'] )
	) {
		$valid = true;
		foreach ( $cached['items'] as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['quote'], $item['author'], $item['initial'], $item['product'], $item['rating'] ) ) {
				$valid = false;
				break;
			}
		}
		if ( $valid ) {
			return array(
				'items'        => $cached['items'],
				'using_sample' => $cached['using_sample'],
			);
		}
		delete_transient( 'vv_home_testimonials_v1' );
	} elseif ( false !== $cached ) {
		delete_transient( 'vv_home_testimonials_v1' );
	}

	$review_items = array();
	$query_failed = false;

	if ( $wc_active ) {
		$reviews = get_comments(
			array(
				'status'    => 'approve',
				'post_type' => 'product',
				'type'      => 'review',
				'number'    => $t_count,
			)
		);

		if ( ! is_array( $reviews ) ) {
			$query_failed = true;
		} elseif ( ! empty( $reviews ) && function_exists( 'wc_get_products' ) ) {
			$prod_ids = array();
			foreach ( $reviews as $rev ) {
				$pid = isset( $rev->comment_post_ID ) ? (int) $rev->comment_post_ID : 0;
				if ( $pid > 0 ) {
					$prod_ids[ $pid ] = $pid;
				}
			}

			$products_by_id = array();
			if ( ! empty( $prod_ids ) ) {
				$loaded_products = wc_get_products(
					array(
						'include' => array_values( $prod_ids ),
						'limit'   => count( $prod_ids ),
					)
				);
				if ( is_array( $loaded_products ) ) {
					foreach ( $loaded_products as $loaded_prod ) {
						if ( is_object( $loaded_prod ) && method_exists( $loaded_prod, 'get_id' ) ) {
							$products_by_id[ (int) $loaded_prod->get_id() ] = $loaded_prod;
						}
					}
				}
			}

			foreach ( $reviews as $rev ) {
				$pid    = isset( $rev->comment_post_ID ) ? (int) $rev->comment_post_ID : 0;
				$r_prod = $products_by_id[ $pid ] ?? null;
				if ( ! $r_prod ) {
					continue;
				}
				$author         = trim( (string) $rev->comment_author );
				$review_items[] = array(
					'quote'       => wp_trim_words( wp_strip_all_tags( $rev->comment_content ), 40 ),
					'author'      => $author,
					'initial'     => function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $author, 0, 1 ) ) : strtoupper( substr( $author, 0, 1 ) ),
					'product'     => $r_prod->get_name(),
					'product_url' => get_permalink( $r_prod->get_id() ) . '#reviews',
					'rating'      => (int) get_comment_meta( $rev->comment_ID, 'rating', true ),
				);
			}
			$review_items = array_slice( $review_items, 0, 5 );
		}
	}

	$using_sample = false;
	if ( empty( $review_items ) ) {
		$sample_rows = vanaveda_parse_lines( $t_sample );
		if ( empty( $sample_rows ) ) {
			$sample_rows = array(
				array( 'Priya Sharma', 'She-Feel Capsule', '5', 'I used She-Feel Capsule for two months as guided. The results are gentle and visible. Happy with the quality and quick delivery.', 'priya-sharma.webp' ),
				array( 'Rakesh Verma', 'Zero Pain Oil', '5', 'After long hours of driving my knee pain was daily. Regular massage with Zero Pain Oil gave real relief. Packaging was sealed and neat.', 'rakesh-verma.webp' ),
				array( 'Neha Gupta', 'She-Feel Combo (Ointment & Oil)', '5', 'The She-Feel combo is easy to use and came well packed. I have been following it for six weeks and I am happy with the results and guidance.', 'neha-gupta.webp' ),
				array( 'Sunita Devi', 'Kabjkaatu Churn', '4', 'Kabjkaatu Churn helped my digestion and morning routine. Taste is herbal but easy to take with warm water.', 'sunita-devi.webp' ),
				array( 'Amit Kumar', 'Zero Pain Capsule', '5', 'Ordered Zero Pain Capsule for my father. He felt better within a few weeks. Support team also guided dosage on WhatsApp.', 'amit-kumar.webp' ),
			);
		}
		$prod_url_map = array();
		if ( function_exists( 'vanaveda_get_search_catalog' ) ) {
			foreach ( vanaveda_get_search_catalog() as $sc_item ) {
				if ( ! empty( $sc_item['title'] ) && ! empty( $sc_item['url'] ) ) {
					$prod_url_map[ strtolower( trim( (string) $sc_item['title'] ) ) ] = $sc_item['url'] . '#reviews';
				}
			}
		}
		foreach ( array_slice( $sample_rows, 0, 5 ) as $srow ) {
			$s_name  = trim( (string) ( $srow[0] ?? '' ) );
			$s_prod  = trim( (string) ( $srow[1] ?? '' ) );
			$s_rate  = max( 1, min( 5, (int) ( $srow[2] ?? 5 ) ) );
			$s_quote = trim( (string) ( $srow[3] ?? '' ) );
			$s_photo = trim( (string) ( $srow[4] ?? '' ) );
			if ( '' === $s_name || '' === $s_quote ) {
				continue;
			}
			$s_photo_url = '';
			if ( '' !== $s_photo ) {
				$base_uri    = defined( 'VANAVEDA_URI' ) ? VANAVEDA_URI : get_template_directory_uri();
				$s_photo_url = preg_match( '#^https?://#i', $s_photo ) ? $s_photo : $base_uri . '/assets/images/testimonials/' . basename( $s_photo );
			}
			$s_prod_url = $prod_url_map[ strtolower( $s_prod ) ] ?? '';
			if ( '' === $s_prod_url && '' !== $s_prod ) {
				$s_prod_url = add_query_arg( array( 'post_type' => 'product', 's' => $s_prod ), home_url( '/' ) );
			}
			$review_items[] = array(
				'quote'       => $s_quote,
				'author'      => $s_name,
				'initial'     => function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $s_name, 0, 1 ) ) : strtoupper( substr( $s_name, 0, 1 ) ),
				'product'     => $s_prod,
				'product_url' => $s_prod_url,
				'rating'      => $s_rate,
				'photo'       => $s_photo_url,
				'sample'      => true,
			);
		}
		$using_sample = ! empty( $review_items );
	}

	$result = array(
		'items'        => $review_items,
		'using_sample' => $using_sample,
	);
	if ( ! $query_failed ) {
		set_transient(
			'vv_home_testimonials_v2',
			array(
				'sig'          => $sig,
				'items'        => $review_items,
				'using_sample' => $using_sample,
			),
			30 * MINUTE_IN_SECONDS
		);
	}
	return $result;
}
