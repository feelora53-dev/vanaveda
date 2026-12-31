<?php
/**
 * D2C Storefront Sticky Header with Mega-Menus (Responsive Desktop + Mobile).
 * Navigation, categories and brand name are pulled dynamically from WordPress & WooCommerce.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$cart_count     = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
$wishlist_count = function_exists( 'vanaveda_get_wishlist_count' ) ? vanaveda_get_wishlist_count() : 0;
$cart_url       = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$account_url    = vanaveda_account_url();
$wishlist_url   = vanaveda_get_page_url( 'page-templates/template-wishlist.php', 'wishlist' );
$track_url      = vanaveda_get_page_url( 'page-templates/template-track-order.php', 'track-order' );
$consult_url    = vanaveda_book_appointment_url();
$shop_url       = vanaveda_shop_url();
$blog_url       = vanaveda_blog_url();
$contact_url    = vanaveda_get_page_url( 'page-templates/template-contact.php', 'contact-us' );
$brand_name     = vanaveda_get_brand_name();
$tagline        = vanaveda_get_tagline();
$search_query   = get_search_query();
$announcement   = trim( (string) vanaveda_setting( 'announcement_text', '' ) );
if ( '' === $announcement ) {
	$threshold    = trim( (string) vanaveda_setting( 'free_shipping_threshold', '' ) );
	$announcement = $threshold && is_numeric( $threshold )
		? sprintf( __( 'Free Delivery on all orders above %s', 'vanaveda' ), vanaveda_format_inr( $threshold ) )
		: sprintf( __( '100%% Ayurvedic Products · Welcome to %s', 'vanaveda' ), $brand_name );
}

/* Dynamic mega-menu items from WooCommerce product categories. */
$mega_cats    = vanaveda_get_product_categories( 6 );
$combo_slug   = vanaveda_get_combo_category_slug();
$mega_palette = array(
	array( '#E7F0E2', '#305724' ),
	array( '#F5F0E8', '#8B7A2E' ),
	array( '#ECF3E9', '#5C8D4A' ),
	array( '#FEF1E9', '#F26F21' ),
	array( '#EAF4E8', '#103205' ),
	array( '#F3F6EF', '#305724' ),
);
$mega_items = array();
foreach ( $mega_cats as $idx => $term ) {
	$link = get_term_link( $term );
	if ( is_wp_error( $link ) ) {
		continue;
	}
	$palette = $mega_palette[ $idx % count( $mega_palette ) ];
	if ( function_exists( 'vanaveda_get_category_asset_image_url' ) ) {
		$img_url = vanaveda_get_category_asset_image_url( $term->slug );
	} else {
		$img_rel = 'assets/images/categories/' . sanitize_file_name( $term->slug ) . '.webp';
		$img_abs = get_template_directory() . '/' . $img_rel;
		$img_url = file_exists( $img_abs ) ? get_template_directory_uri() . '/' . $img_rel . '?v=' . filemtime( $img_abs ) : '';
	}
	$mega_items[] = array(
		'label' => $term->name,
		'count' => (int) $term->count,
		'icon'  => $idx % 2 === 0 ? 'eco' : 'spa',
		'image' => $img_url,
		'offer' => ( $term->slug === $combo_slug ),
		'tint'  => $palette[0],
		'color' => $palette[1],
		'url'   => $link,
	);
}
$offers_url  = vanaveda_get_page_url( 'page-templates/template-offers.php', 'offers' );
$total_products = post_type_exists( 'product' ) ? (int) wp_count_posts( 'product' )->publish : 0;
$drawer_links = array(
	array( __( 'All Products', 'vanaveda' ), $shop_url ),
	array( __( 'Consult Ayurvedic Expert', 'vanaveda' ), $consult_url ),
);
foreach ( $mega_items as $mi ) {
	$drawer_links[] = array( $mi['label'], $mi['url'] );
}
if ( '' !== $combo_slug ) {
	$drawer_links[] = array( __( 'Combo Deals', 'vanaveda' ), vanaveda_cat_url( $combo_slug ) );
}
foreach ( array( 'about-us' => __( 'About Us', 'vanaveda' ), 'contact-us' => __( 'Contact Us', 'vanaveda' ), 'faq' => __( 'FAQs', 'vanaveda' ) ) as $slug => $label ) {
	$page_link = vanaveda_get_page_link_if_exists( $slug );
	if ( $page_link ) {
		$drawer_links[] = array( $label, $page_link );
	}
}
$search_catalog = function_exists( 'vanaveda_get_search_catalog' ) ? vanaveda_get_search_catalog() : array();
?>
<!-- Top Announcement Bar -->
<div class="bg-primary text-on-primary py-2 px-3">
	<div class="vv-min-container flex items-center justify-between gap-3">
		<span class="w-[15px] sm:w-28 shrink-0" aria-hidden="true"></span>
		<div class="flex items-center justify-center gap-1.5 text-center min-w-0 flex-1">
			<?php echo vanaveda_icon( 'eco', 'text-[14px] shrink-0 text-[#C6E7BC]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<p class="font-body text-[11px] sm:text-label-sm leading-snug tracking-wide min-w-0">
				<?php echo esc_html( $announcement ); ?>
			</p>
		</div>
		<a href="<?php echo esc_url( $track_url ); ?>" title="<?php esc_attr_e( 'Track Order', 'vanaveda' ); ?>" aria-label="<?php esc_attr_e( 'Track Order', 'vanaveda' ); ?>" class="inline-flex items-center gap-1.5 shrink-0 font-body text-[11px] sm:text-label-sm leading-none font-medium text-on-primary hover:text-[#C6E7BC] transition-colors whitespace-nowrap">
			<?php echo vanaveda_icon( 'local_shipping', 'text-[15px] leading-none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="hidden sm:inline"><?php esc_html_e( 'Track Order', 'vanaveda' ); ?></span>
		</a>
	</div>
</div>

<!-- Sticky Clean White Header with Mega Menus -->
<header id="vv-site-header" class="sticky top-0 z-50 bg-white border-b border-outline-variant" style="position: sticky; top: 0; z-index: 60;">
	<!-- Desktop Single-Row Header -->
	<div class="vv-header-inner hidden lg:flex vv-min-container py-3.5 items-center justify-between gap-6">
		<!-- Brand Lockup -->
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand_name ); ?>" class="inline-flex items-center gap-2.5 shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary rounded">
			<?php echo vanaveda_brand_mark( 'w-12 h-12' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="flex flex-col leading-tight">
				<span class="font-headline font-semibold text-primary tracking-tight" style="font-size: 1.15rem; line-height: 1.1;"><?php echo esc_html( $brand_name ); ?></span>
			</div>
		</a>

		<!-- Center Navigation -->
		<nav aria-label="<?php esc_attr_e( 'Primary navigation', 'vanaveda' ); ?>" class="flex items-center">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'flex items-center gap-6 font-body text-body-md',
						'fallback_cb'    => false,
						'depth'          => 2,
					)
				);
			} else {
				?>
				<ul class="flex items-center gap-2 xl:gap-3 whitespace-nowrap">
					<li>
						<a href="<?php echo esc_url( $shop_url ); ?>" data-mega-trigger="shop" aria-expanded="false" class="vv-nav-pill inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full font-body text-body-md <?php echo vanaveda_is_shop() ? 'text-primary font-semibold' : 'text-on-surface'; ?> hover:bg-surface-container transition-colors">
							<span><?php esc_html_e( 'All Products', 'vanaveda' ); ?></span>
							<?php echo vanaveda_icon( 'expand_more', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</li>
					<?php if ( '' !== $combo_slug ) : ?>
						<li>
							<a href="<?php echo esc_url( vanaveda_cat_url( $combo_slug ) ); ?>" class="inline-flex items-center px-3 py-1.5 font-body text-body-md text-on-surface hover:text-primary transition-colors">
								<?php esc_html_e( 'Combos', 'vanaveda' ); ?>
							</a>
						</li>
					<?php endif; ?>
					<li>
						<a href="<?php echo esc_url( $consult_url ); ?>" class="inline-flex items-center px-3 py-1.5 font-body text-body-md <?php echo is_page_template( 'page-templates/template-book-appointment.php' ) ? 'text-primary font-semibold border-b-2 border-primary' : 'text-on-surface hover:text-primary transition-colors'; ?>">
							<?php esc_html_e( 'Consult Expert', 'vanaveda' ); ?>
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( $contact_url ); ?>" class="inline-flex items-center px-3 py-1.5 rounded-full font-body text-body-md <?php echo is_page_template( 'page-templates/template-contact.php' ) ? 'text-primary font-semibold' : 'text-on-surface hover:text-primary transition-colors'; ?>">
							<?php esc_html_e( 'Contact Us', 'vanaveda' ); ?>
						</a>
					</li>
				</ul>
				<?php
			}
			?>
		</nav>

		<!-- Right Circular Utility Icons -->
		<div class="flex items-center gap-2.5 shrink-0">
			<button
				id="desktop-search-toggle"
				type="button"
				aria-label="<?php esc_attr_e( 'Toggle search', 'vanaveda' ); ?>"
				aria-controls="mobile-search-panel"
				class="w-10 h-10 rounded-full flex items-center justify-center text-on-surface hover:text-primary transition-colors duration-state-change"
			>
				<?php echo vanaveda_icon( 'search', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<a href="<?php echo esc_url( $wishlist_url ); ?>" title="<?php esc_attr_e( 'Wishlist', 'vanaveda' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Wishlist (%d items)', 'vanaveda' ), $wishlist_count ) ); ?>" class="relative w-10 h-10 rounded-full flex items-center justify-center text-on-surface hover:text-primary transition-colors duration-state-change">
				<?php echo vanaveda_icon( 'favorite', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span id="wishlist-count" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-primary text-white font-label text-[10px] font-semibold flex items-center justify-center tabular-nums"><?php echo esc_html( $wishlist_count ); ?></span>
			</a>

			<a href="<?php echo esc_url( $cart_url ); ?>" data-cart-open aria-haspopup="dialog" aria-controls="vv-cart-drawer" aria-label="<?php echo esc_attr( sprintf( __( 'Shopping cart (%d items)', 'vanaveda' ), $cart_count ) ); ?>" class="relative w-10 h-10 rounded-full flex items-center justify-center text-on-surface hover:text-primary transition-colors duration-state-change">
				<?php echo vanaveda_icon( 'shopping_bag', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span id="cart-count" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-terracotta text-white font-label text-[10px] font-semibold flex items-center justify-center tabular-nums"><?php echo esc_html( $cart_count ); ?></span>
			</a>

			<?php
			$acct_logged_in = is_user_logged_in();
			$acct_label     = '';
			if ( $acct_logged_in ) {
				$cu          = wp_get_current_user();
				$cu_bill     = trim( get_user_meta( $cu->ID, 'billing_first_name', true ) . ' ' . get_user_meta( $cu->ID, 'billing_last_name', true ) );
				$cu_wp       = trim( $cu->first_name . ' ' . $cu->last_name );
				$cu_mob      = preg_replace( '/\D+/', '', (string) get_user_meta( $cu->ID, 'billing_phone', true ) );
				$cu_mob10    = strlen( $cu_mob ) >= 10 ? substr( $cu_mob, -10 ) : '';
				$acct_label  = '' !== $cu_wp ? $cu_wp : ( '' !== $cu_bill ? $cu_bill : $cu->display_name );
				if ( 0 === strpos( (string) $acct_label, 'vv_' ) || '' === trim( (string) $acct_label ) ) {
					$acct_label = $cu_mob10 ? ( '+91 ' . $cu_mob10 ) : __( 'My Account', 'vanaveda' );
				}
			}
			?>
			<div class="relative group/acct">
				<a href="<?php echo esc_url( $account_url ); ?>" <?php echo $acct_logged_in ? '' : 'data-auth-open="login"'; ?> title="<?php echo $acct_logged_in ? esc_attr__( 'My Account', 'vanaveda' ) : esc_attr__( 'Login / Register', 'vanaveda' ); ?>" aria-label="<?php echo $acct_logged_in ? esc_attr__( 'My Account', 'vanaveda' ) : esc_attr__( 'Login / Register', 'vanaveda' ); ?>" class="relative w-10 h-10 rounded-full flex items-center justify-center text-on-surface hover:text-primary transition-colors duration-state-change">
					<?php echo vanaveda_icon( 'person', 'text-[24px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( $acct_logged_in ) : ?>
						<span aria-hidden="true" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-primary ring-2 ring-white"></span>
					<?php endif; ?>
				</a>
				<div class="hidden group-hover/acct:block group-focus-within/acct:block absolute right-0 top-full pt-2 w-60 z-50">
					<div class="rounded-2xl bg-white border border-outline-variant shadow-lg p-3 flex flex-col gap-1">
						<?php if ( $acct_logged_in ) : ?>
							<div class="px-2.5 py-2 border-b border-outline-variant mb-1">
								<p class="font-title text-sm font-semibold text-on-surface truncate"><?php echo esc_html( $acct_label ); ?></p>
								<p class="font-body text-xs text-primary"><?php esc_html_e( 'Signed in ✓', 'vanaveda' ); ?></p>
							</div>
							<a href="<?php echo esc_url( $account_url ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'Dashboard', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( vanaveda_account_url( 'orders' ) ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'My Orders', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( vanaveda_account_url( 'edit-address' ) ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'Addresses', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( $wishlist_url ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'Wishlist', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( $track_url ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'Track Order', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="mt-1 pt-2 border-t border-outline-variant px-2.5 py-1.5 rounded-lg text-sm font-body text-error hover:bg-surface-container transition-colors"><?php esc_html_e( 'Logout', 'vanaveda' ); ?></a>
						<?php else : ?>
							<div class="px-2.5 py-2 border-b border-outline-variant mb-1">
								<p class="font-title text-sm font-semibold text-on-surface"><?php esc_html_e( 'Welcome!', 'vanaveda' ); ?></p>
								<p class="font-body text-xs text-on-surface-variant"><?php esc_html_e( 'Login or register with Mobile OTP', 'vanaveda' ); ?></p>
							</div>
							<button type="button" data-auth-open="login" class="w-full my-1 py-2 px-3 rounded-lg bg-primary text-white text-sm font-semibold hover:opacity-95 transition-opacity">
								<?php esc_html_e( 'Login / Register', 'vanaveda' ); ?>
							</button>
							<a href="<?php echo esc_url( $track_url ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'Track Order', 'vanaveda' ); ?></a>
							<a href="<?php echo esc_url( $wishlist_url ); ?>" class="px-2.5 py-2 rounded-lg text-sm font-body text-on-surface hover:bg-surface-container hover:text-primary transition-colors"><?php esc_html_e( 'Wishlist', 'vanaveda' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Mega-Menu Panel: Shop All (dynamic) -->
	<div id="vv-mega-shop" data-mega-panel="shop" hidden class="lg:block absolute left-0 right-0 top-full z-40 bg-white border-b border-outline-variant shadow-lg">
		<div class="vv-min-container py-6">
			<div class="flex items-center justify-between gap-4 mb-4">
				<span class="vv-min-eyebrow"><?php esc_html_e( 'Shop All Products', 'vanaveda' ); ?></span>
				<a href="<?php echo esc_url( $shop_url ); ?>" class="font-label text-label-md font-medium text-primary hover:underline"><?php esc_html_e( 'View all products →', 'vanaveda' ); ?></a>
			</div>
			<div class="grid grid-cols-4 gap-4">
				<a href="<?php echo esc_url( $shop_url ); ?>" class="flex items-center gap-3.5 p-2.5 rounded-xl hover:bg-surface-container transition-colors">
					<span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0" style="background-color: #ECF3E9; color: #305724;">
						<?php echo vanaveda_icon( 'storefront', 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<div class="flex flex-col">
						<span class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'All Products', 'vanaveda' ); ?></span>
						<span class="font-body text-label-sm text-on-surface-variant">
							<?php echo esc_html( sprintf( _n( '%d product', '%d products', $total_products, 'vanaveda' ), $total_products ) ); ?>
						</span>
					</div>
				</a>
				<a href="<?php echo esc_url( home_url( '/#categories' ) ); ?>" class="flex items-center gap-3.5 p-2.5 rounded-xl hover:bg-surface-container transition-colors">
					<?php
					$cat_thumbs = array_values(
						array_filter(
							array_map(
								static function ( $mi ) {
									return $mi['image'] ?? '';
								},
								$mega_items
							)
						)
					);
					?>
					<?php if ( count( $cat_thumbs ) >= 4 ) : ?>
						<span class="w-11 h-11 rounded-xl overflow-hidden shrink-0 grid grid-cols-2 grid-rows-2 gap-px bg-[#E2E9DF]">
							<?php foreach ( array_slice( $cat_thumbs, 0, 4 ) as $ct_src ) : ?>
								<img src="<?php echo esc_url( $ct_src ); ?>" alt="" width="22" height="22" loading="lazy" class="w-full h-full object-cover">
							<?php endforeach; ?>
						</span>
					<?php else : ?>
						<span class="w-11 h-11 rounded-xl overflow-hidden shrink-0">
							<img src="<?php echo esc_url( function_exists( 'vanaveda_get_category_asset_image_url' ) ? vanaveda_get_category_asset_image_url( 'general-wellness' ) : get_template_directory_uri() . '/assets/images/categories/general-wellness.webp' ); ?>" alt="" width="44" height="44" loading="lazy" class="w-full h-full object-cover">
						</span>
					<?php endif; ?>
					<div class="flex flex-col">
						<span class="font-title text-title-sm text-on-surface"><?php esc_html_e( 'Categories', 'vanaveda' ); ?></span>
						<span class="font-body text-label-sm text-on-surface-variant">
							<?php echo esc_html( sprintf( _n( '%d category', '%d categories', count( $mega_items ), 'vanaveda' ), count( $mega_items ) ) ); ?>
						</span>
					</div>
				</a>
				<?php foreach ( $mega_items as $item ) : ?>
					<a href="<?php echo esc_url( $item['url'] ); ?>" class="flex items-center gap-3.5 p-2.5 rounded-xl hover:bg-surface-container transition-colors">
						<?php if ( ! empty( $item['image'] ) ) : ?>
							<span class="w-11 h-11 rounded-xl overflow-hidden shrink-0">
								<img src="<?php echo esc_url( $item['image'] ); ?>" alt="" width="44" height="44" loading="lazy" class="w-full h-full object-cover">
							</span>
						<?php else : ?>
							<span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0" style="background-color: <?php echo esc_attr( $item['tint'] ); ?>; color: <?php echo esc_attr( $item['color'] ); ?>;">
								<?php echo vanaveda_icon( $item['icon'], 'text-[22px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
						<?php endif; ?>
						<div class="flex flex-col">
							<span class="flex items-center gap-1.5">
								<span class="font-title text-title-sm text-on-surface"><?php echo esc_html( $item['label'] ); ?></span>
								<?php if ( ! empty( $item['offer'] ) ) : ?>
									<span class="vv-mega-offer-badge" aria-label="<?php esc_attr_e( 'Offer', 'vanaveda' ); ?>"><?php esc_html_e( 'OFFER', 'vanaveda' ); ?></span>
								<?php endif; ?>
							</span>
							<span class="font-body text-label-sm text-on-surface-variant">
								<?php echo esc_html( sprintf( _n( '%d product', '%d products', $item['count'], 'vanaveda' ), $item['count'] ) ); ?>
							</span>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
			<div class="mt-5 pt-4 border-t border-outline-variant flex items-center justify-between text-label-md">
				<span class="text-on-surface-variant"><?php esc_html_e( 'Find the right formulation for your health concern.', 'vanaveda' ); ?></span>
				<div class="flex items-center gap-6">
					<?php if ( '' !== $combo_slug ) : ?>
						<a href="<?php echo esc_url( vanaveda_cat_url( $combo_slug ) ); ?>" class="font-medium text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'Combo Deals →', 'vanaveda' ); ?></a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $consult_url ); ?>" class="font-medium text-on-surface hover:text-primary transition-colors"><?php esc_html_e( 'Talk to an Expert →', 'vanaveda' ); ?></a>
					<a href="<?php echo esc_url( $track_url ); ?>" class="font-medium text-primary hover:underline"><?php esc_html_e( 'Track Order →', 'vanaveda' ); ?></a>
				</div>
			</div>
		</div>
	</div>

	<!-- Mobile Compact Single-Line Header Row -->
	<div class="flex lg:hidden px-2.5 py-2 items-center justify-between gap-1 overflow-visible">
		<div class="flex items-center gap-1 min-w-0">
			<button id="mobile-menu-open" type="button" aria-label="<?php esc_attr_e( 'Open navigation menu', 'vanaveda' ); ?>" aria-expanded="false" aria-controls="mobile-drawer" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface hover:bg-surface-container transition-colors shrink-0" style="width:34px;height:34px;">
				<?php echo vanaveda_icon( 'menu', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand_name ); ?>" class="vv-mob-brand-link flex items-center gap-1.5 min-w-0">
				<?php echo vanaveda_brand_mark( 'w-9 h-9 shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="font-headline font-semibold text-primary whitespace-nowrap" style="font-size: clamp(12.5px, 3.8vw, 16px); letter-spacing: -0.01em;"><?php echo esc_html( $brand_name ); ?></span>
			</a>
		</div>

		<div class="flex items-center gap-1 shrink-0">
			<button id="mobile-search-toggle" type="button" aria-label="<?php esc_attr_e( 'Toggle search bar', 'vanaveda' ); ?>" aria-expanded="false" aria-controls="mobile-search-panel" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface hover:bg-surface-container transition-colors" style="width:34px;height:34px;">
				<?php echo vanaveda_icon( 'search', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<a href="<?php echo esc_url( $account_url ); ?>" <?php echo $acct_logged_in ? '' : 'data-auth-open="login"'; ?> title="<?php echo $acct_logged_in ? esc_attr__( 'My Account', 'vanaveda' ) : esc_attr__( 'Login / Register', 'vanaveda' ); ?>" aria-label="<?php echo $acct_logged_in ? esc_attr__( 'My Account', 'vanaveda' ) : esc_attr__( 'Login / Register', 'vanaveda' ); ?>" class="relative w-9 h-9 rounded-full flex items-center justify-center text-on-surface hover:bg-surface-container transition-colors" style="width:34px;height:34px;">
				<?php echo vanaveda_icon( 'person', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $acct_logged_in ) : ?>
					<span aria-hidden="true" class="absolute top-1 right-1 w-2 h-2 rounded-full bg-primary ring-2 ring-white"></span>
				<?php endif; ?>
			</a>

			<a href="<?php echo esc_url( $cart_url ); ?>" data-cart-open aria-haspopup="dialog" aria-controls="vv-cart-drawer" aria-label="<?php echo esc_attr( sprintf( __( 'Shopping cart (%d items)', 'vanaveda' ), $cart_count ) ); ?>" class="relative w-9 h-9 rounded-full flex items-center justify-center text-on-surface hover:bg-surface-container transition-colors" style="width:34px;height:34px;">
				<?php echo vanaveda_icon( 'shopping_bag', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span id="mobile-cart-count" class="absolute -top-0.5 -right-0.5 min-w-[16px] h-[16px] px-1 rounded-full bg-terracotta text-white font-label text-[10px] font-semibold flex items-center justify-center tabular-nums"><?php echo esc_html( $cart_count ); ?></span>
			</a>
		</div>
	</div>

	<!-- Floating Dropdown Search Panel (Desktop right-aligned under icons + Mobile dropdown) -->
	<div id="mobile-search-panel" hidden class="vv-search-dropdown-wrap" role="region" aria-label="<?php esc_attr_e( 'Product search dropdown', 'vanaveda' ); ?>">
		<div class="vv-min-container flex justify-end">
			<div class="vv-search-dropdown">
				<form action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search" class="vv-search-dropdown-form">
					<input type="hidden" name="post_type" value="product">
					<label class="relative flex items-center w-full">
						<span class="sr-only"><?php esc_html_e( 'Search products', 'vanaveda' ); ?></span>
						<?php echo vanaveda_icon( 'search', 'text-[19px] text-on-surface-variant absolute left-3.5 pointer-events-none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<input id="vv-header-search-input" type="search" name="s" value="<?php echo esc_attr( $search_query ); ?>" autocomplete="off" placeholder="<?php esc_attr_e( 'Search oils, capsules, combos...', 'vanaveda' ); ?>" style="padding-left: 2.5rem; padding-right: 5.25rem;" class="vv-min-input w-full min-h-[42px] rounded-full text-sm">
						<button type="button" id="vv-header-search-mic" hidden aria-label="<?php esc_attr_e( 'Voice search', 'vanaveda' ); ?>" title="<?php esc_attr_e( 'Speak to search products', 'vanaveda' ); ?>" style="right: 4.85rem; width: 2rem; height: 2rem;" class="absolute rounded-full inline-flex items-center justify-center text-on-surface-variant transition-colors">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
						</button>
						<button type="submit" class="absolute right-1.5 px-3.5 py-1.5 vv-r-8 bg-primary text-white text-label-sm font-label hover:bg-secondary transition-colors">
							<?php esc_html_e( 'Search', 'vanaveda' ); ?>
						</button>
					</label>
				</form>

				<?php if ( ! empty( $mega_items ) ) : ?>
					<div class="vv-search-chips" aria-label="<?php esc_attr_e( 'Quick categories', 'vanaveda' ); ?>">
						<?php foreach ( array_slice( $mega_items, 0, 4 ) as $mi ) : ?>
							<a href="<?php echo esc_url( $mi['url'] ); ?>" class="vv-search-chip"><?php echo esc_html( $mi['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $search_catalog ) ) : ?>
					<div class="vv-search-results-head">
						<span id="vv-search-results-label"><?php esc_html_e( 'Popular Products', 'vanaveda' ); ?></span>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="text-primary hover:underline font-medium"><?php esc_html_e( 'View All →', 'vanaveda' ); ?></a>
					</div>
					<div id="vv-search-results" class="vv-search-results">
						<?php foreach ( $search_catalog as $sidx => $sp ) : ?>
							<a href="<?php echo esc_url( $sp['url'] ); ?>" class="vv-search-item" data-search-terms="<?php echo esc_attr( $sp['terms'] ); ?>"<?php echo $sidx >= 4 ? ' hidden' : ''; ?>>
								<span class="vv-search-item-thumb">
									<?php if ( ! empty( $sp['thumb'] ) ) : ?>
										<img src="<?php echo esc_url( $sp['thumb'] ); ?>" alt="">
									<?php endif; ?>
								</span>
								<span class="min-w-0 flex-1">
									<span class="vv-search-item-title"><?php echo esc_html( $sp['title'] ); ?></span>
									<span class="vv-search-item-meta"><?php echo esc_html( $sp['cat'] ); ?> · <?php echo esc_html( $sp['price'] ); ?></span>
								</span>
							</a>
						<?php endforeach; ?>
						<p id="vv-search-empty" hidden class="text-xs text-[#5A6B57] text-center py-4"><?php esc_html_e( 'No instant match. Press Search to view full results.', 'vanaveda' ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<script>
	(function () {
		var header = document.getElementById('vv-site-header');
		if (!header) return;
		var triggers = header.querySelectorAll('[data-mega-trigger]');
		var panels = header.querySelectorAll('[data-mega-panel]');
		var searchPanel = document.getElementById('mobile-search-panel');
		var desktopSearchToggle = document.getElementById('desktop-search-toggle');
		var mobileSearchToggle = document.getElementById('mobile-search-toggle');
		var searchInput = document.getElementById('vv-header-search-input');
		var searchItems = searchPanel ? Array.prototype.slice.call(searchPanel.querySelectorAll('.vv-search-item')) : [];
		var searchLabel = document.getElementById('vv-search-results-label');
		var searchEmpty = document.getElementById('vv-search-empty');
		var searchMic = document.getElementById('vv-header-search-mic');
		var searchRec = null;
		var searchListening = false;

		function setSearchExpanded(open) {
			if (desktopSearchToggle) desktopSearchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (mobileSearchToggle) mobileSearchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
		function closeSearch() {
			if (!searchPanel) return;
			if (searchListening && searchRec) {
				try { searchRec.stop(); } catch (e) {}
			}
			searchPanel.setAttribute('hidden', '');
			setSearchExpanded(false);
		}
		function openSearch() {
			if (!searchPanel) return;
			closeAll();
			searchPanel.removeAttribute('hidden');
			setSearchExpanded(true);
			if (searchInput) {
				setTimeout(function () { searchInput.focus(); }, 20);
			}
		}
		function toggleSearch() {
			if (!searchPanel) return;
			if (searchPanel.hasAttribute('hidden')) openSearch();
			else closeSearch();
		}
		var SYNONYMS = {
			dard: 'pain', dird: 'pain', ghutne: 'pain', ghutno: 'pain', ghutna: 'pain', kamar: 'pain', peeth: 'pain', pith: 'pain',
			joint: 'pain', jod: 'pain', jodo: 'pain', jodon: 'pain', knee: 'pain', back: 'pain', shoulder: 'pain', kandha: 'pain',
			neck: 'pain', gardan: 'pain', ankle: 'pain', takhna: 'pain', elbow: 'pain', kohni: 'pain', pair: 'pain', tang: 'pain',
			body: 'pain', sharir: 'pain', bone: 'pain', haddi: 'pain', sprain: 'pain', moch: 'pain', cramp: 'pain', nas: 'pain', nerve: 'pain',
			arthritis: 'pain', gathiya: 'pain', gathia: 'pain', sciatica: 'pain', swelling: 'pain', sujan: 'pain', soojan: 'pain',
			stiffness: 'pain', akdan: 'pain', jakdan: 'pain', muscle: 'pain', manspeshi: 'pain', massage: 'pain oil', malish: 'pain oil', maalish: 'pain oil',
			ortho: 'pain', relief: 'pain', rahat: 'pain', zeropain: 'zero pain', drd: 'pain', pen: 'pain', '0': 'zero', sir: 'balina pain', sar: 'balina pain', oyl: 'oil', tel: 'oil', drop: 'oil', drops: 'oil',
			pet: 'digestive kabjkaatu', pait: 'digestive kabjkaatu', gas: 'digestive kabjkaatu', gais: 'digestive kabjkaatu', acidity: 'digestive kabjkaatu', esidity: 'digestive kabjkaatu', constipation: 'digestive kabjkaatu', constipat: 'digestive kabjkaatu',
			kabz: 'kabjkaatu digestive', kabj: 'kabjkaatu digestive', kabja: 'kabjkaatu digestive', kabjiyat: 'kabjkaatu digestive', kabziyat: 'kabjkaatu digestive',
			pachan: 'digestive', bloating: 'digestive kabjkaatu', afara: 'digestive kabjkaatu', indigestion: 'digestive kabjkaatu', badhazmi: 'digestive kabjkaatu', hazma: 'digestive kabjkaatu',
			heartburn: 'digestive kabjkaatu', jalan: 'digestive kabjkaatu', seene: 'digestive kabjkaatu', stomach: 'digestive kabjkaatu', aant: 'digestive kabjkaatu',
			cleanse: 'digestive kabjkaatu', detox: 'digestive kabjkaatu', safai: 'digestive kabjkaatu', saaf: 'digestive kabjkaatu', saf: 'digestive kabjkaatu', motion: 'digestive kabjkaatu', toilet: 'digestive kabjkaatu',
			latrine: 'digestive kabjkaatu', stool: 'digestive kabjkaatu', ulcer: 'digestive kabjkaatu', colic: 'digestive kabjkaatu', marod: 'digestive kabjkaatu', dast: 'digestive kabjkaatu',
			churn: 'kabjkaatu', churan: 'kabjkaatu', churna: 'kabjkaatu', chooran: 'kabjkaatu', choorna: 'kabjkaatu', powder: 'kabjkaatu', phanki: 'kabjkaatu', faki: 'kabjkaatu',
			kabjkattu: 'kabjkaatu', kabjkato: 'kabjkaatu', katu: 'kabjkaatu', kaat: 'kabjkaatu', triphala: 'kabjkaatu digestive', hing: 'kabjkaatu digestive', ajwain: 'kabjkaatu digestive', saunf: 'kabjkaatu digestive',
			ladies: 'women she feel', lady: 'women she feel', mahila: 'women she feel', female: 'women she feel', woman: 'women she feel', girl: 'women she feel', girls: 'women she feel', stree: 'women she feel', aurat: 'women she feel',
			period: 'women she feel', periods: 'women she feel', hormone: 'women she feel', pcos: 'women she feel', pcod: 'women she feel', irregular: 'women she feel', mc: 'women she feel', mahavari: 'women she feel', cramps: 'women she feel',
			white: 'women she feel', discharge: 'women she feel', leucorrhea: 'women she feel', leukorrhea: 'women she feel', likoria: 'women she feel', safed: 'women she feel balina', pani: 'women she feel',
			menopause: 'women she feel', fertility: 'women she feel', uterus: 'women she feel', bachadani: 'women she feel',
			hair: 'she feel', unwanted: 'she feel', facial: 'she feel', baal: 'she feel', chehra: 'she feel', skin: 'she feel',
			cream: 'ointment she feel', ointment: 'she feel', malham: 'she feel', lep: 'she feel',
			shefeel: 'she feel', shifeel: 'she feel', sefeel: 'she feel', shifel: 'she feel', sifeel: 'she feel', fill: 'feel', sea: 'she',
			takat: 'balina awaji general wellness', taqat: 'balina awaji general wellness', energy: 'balina awaji general wellness', immunity: 'balina general wellness',
			kamzori: 'balina awaji', kamjori: 'balina awaji', balna: 'balina', balena: 'balina', baleena: 'balina', balin: 'balina', ballina: 'balina',
			awajix: 'awaji', awazix: 'awaji', awaaji: 'awaji', avaji: 'awaji', awazi: 'awaji', awaz: 'awaji',
			stamina: 'balina awaji', strength: 'balina awaji', power: 'balina awaji', vitality: 'balina awaji', josh: 'awaji balina', shakti: 'awaji balina',
			mardana: 'awaji balina', men: 'awaji balina', mens: 'awaji balina', male: 'awaji balina',
			fatigue: 'balina awaji', thakan: 'balina awaji', thakawat: 'balina awaji', thak: 'balina awaji', laziness: 'balina', susti: 'balina',
			stress: 'balina general wellness', tanav: 'balina', tension: 'balina', sleep: 'balina', neend: 'balina', nind: 'balina', sone: 'balina', sona: 'balina', insomnia: 'balina',
			rog: 'balina', health: 'wellness', sehat: 'wellness balina', bhookh: 'kabjkaatu balina', weight: 'balina', gain: 'balina', tonic: 'balina',
			shilajit: 'awaji balina', shilajeet: 'awaji balina', silajit: 'awaji balina', ashwagandha: 'awaji balina', aswagandha: 'awaji balina', musli: 'awaji balina', kaunch: 'awaji balina',
			pack: 'combo', offer: 'combo', set: 'combo', bundle: 'combo', jodi: 'combo', kit: 'combo', kits: 'combo',
			kombo: 'combo', conbo: 'combo', konbo: 'combo', kambo: 'combo', cmbo: 'combo', combos: 'combo',
			value: 'combo', saving: 'combo', discount: 'combo', sale: 'combo', deal: 'combo', deals: 'combo', twin: 'combo', double: 'combo', duo: 'combo', family: 'combo',
			kapsule: 'capsule', kapsul: 'capsule', goli: 'capsule', tablet: 'capsule', tablets: 'capsule',
			bottle: 'oil capsule', jar: 'churn', dibbi: 'churn capsule',
			'दर्द': 'pain', 'जोड़ों': 'pain', 'जोड़': 'pain', 'घुटने': 'pain', 'घुटनों': 'pain', 'कमर': 'pain', 'पीठ': 'pain',
			'कंधे': 'pain', 'गर्दन': 'pain', 'हड्डी': 'pain', 'हड्डियों': 'pain', 'मांसपेशी': 'pain', 'मांसपेशियों': 'pain',
			'गठिया': 'pain', 'सूजन': 'pain', 'अकड़न': 'pain', 'मोच': 'pain', 'नस': 'pain', 'नसों': 'pain', 'शरीर': 'pain',
			'मालिश': 'pain oil', 'तेल': 'oil', 'ऑयल': 'oil', 'जीरो': 'zero', 'पेन': 'pain',
			'कब्ज': 'kabjkaatu digestive', 'कब्ज़': 'kabjkaatu digestive', 'कबज': 'kabjkaatu digestive', 'पेट': 'digestive kabjkaatu',
			'गैस': 'digestive kabjkaatu', 'एसिडिटी': 'digestive kabjkaatu', 'पाचन': 'digestive kabjkaatu', 'अपच': 'digestive kabjkaatu',
			'बदहजमी': 'digestive kabjkaatu', 'हाजमा': 'digestive kabjkaatu', 'जलन': 'digestive kabjkaatu', 'आंत': 'digestive kabjkaatu',
			'चूर्ण': 'kabjkaatu', 'चूरन': 'kabjkaatu', 'पाउडर': 'kabjkaatu', 'त्रिफला': 'kabjkaatu digestive', 'अजवाइन': 'kabjkaatu digestive', 'सौंफ': 'kabjkaatu digestive',
			'महिला': 'women she feel', 'महिलाओं': 'women she feel', 'औरत': 'women she feel', 'लड़की': 'women she feel', 'लेडीज': 'women she feel',
			'पीरियड': 'women she feel', 'माहवारी': 'women she feel', 'सफेद': 'women she feel', 'पानी': 'women she feel', 'लिकोरिया': 'women she feel',
			'बच्चेदानी': 'women she feel', 'हार्मोन': 'women she feel', 'अनचाहे': 'she feel', 'बाल': 'she feel', 'चेहरा': 'she feel',
			'क्रीम': 'ointment she feel', 'मलहम': 'she feel', 'शी': 'she', 'फील': 'feel',
			'ताकत': 'balina awaji general wellness', 'कमजोरी': 'balina awaji', 'स्टैमिना': 'balina awaji', 'ऊर्जा': 'balina awaji', 'शक्ति': 'awaji balina',
			'जोश': 'awaji balina', 'मर्दाना': 'awaji balina', 'पुरुष': 'awaji balina', 'थकान': 'balina awaji', 'सुस्ती': 'balina',
			'तनाव': 'balina', 'नींद': 'balina', 'इम्यूनिटी': 'balina general wellness', 'रोग': 'balina', 'सेहत': 'wellness balina',
			'शिलाजीत': 'awaji balina', 'अश्वगंधा': 'awaji balina', 'मूसली': 'awaji balina', 'बलीना': 'balina', 'अवाजी': 'awaji',
			'कैप्सूल': 'capsule', 'गोली': 'capsule', 'टैबलेट': 'capsule', 'कॉम्बो': 'combo', 'कोंबो': 'combo', 'पैकेट': 'combo', 'पैक': 'combo', 'किट': 'combo', 'ऑफर': 'combo', 'छूट': 'combo'
		};
		function normText(s) {
			return (s || '').toLowerCase()
				.replace(/[०-९]/g, function (d) { return String.fromCharCode(d.charCodeAt(0) - 2358); })
				.replace(/[^\u0900-\u097Fa-z0-9\s]/g, ' ')
				.replace(/\s+/g, ' ')
				.trim();
		}
		function phonetic(w) {
			return w
				.replace(/ph/g, 'f')
				.replace(/sh/g, 's')
				.replace(/[cq]/g, 'k')
				.replace(/w/g, 'v')
				.replace(/z/g, 'j')
				.replace(/ee|ea|ie/g, 'i')
				.replace(/oo|ou|ow|au/g, 'o')
				.replace(/([a-z])\1+/g, '$1');
		}
		function editDist(a, b, maxD) {
			var la = a.length, lb = b.length;
			if (Math.abs(la - lb) > maxD) return maxD + 1;
			var prev = new Array(lb + 1), curr = new Array(lb + 1);
			for (var j = 0; j <= lb; j++) prev[j] = j;
			for (var i = 1; i <= la; i++) {
				curr[0] = i;
				var rowMin = curr[0];
				for (var j2 = 1; j2 <= lb; j2++) {
					var cost = a.charAt(i - 1) === b.charAt(j2 - 1) ? 0 : 1;
					curr[j2] = Math.min(prev[j2] + 1, curr[j2 - 1] + 1, prev[j2 - 1] + cost);
					if (curr[j2] < rowMin) rowMin = curr[j2];
				}
				if (rowMin > maxD) return maxD + 1;
				var tmp = prev; prev = curr; curr = tmp;
			}
			return prev[lb];
		}
		function tokenScore(tk, words, rawTerms, phonTerms) {
			if (!tk) return 100;
			if (rawTerms.indexOf(tk) !== -1) return 100;
			var syn = SYNONYMS[tk];
			if (syn) {
				var parts = syn.split(' ');
				for (var s = 0; s < parts.length; s++) {
					if (rawTerms.indexOf(parts[s]) !== -1) return 90;
				}
			}
			var pTk = phonetic(tk);
			if (pTk.length >= 3 && phonTerms.indexOf(pTk) !== -1) return 85;
			var maxD = tk.length >= 6 ? 2 : (tk.length >= 3 ? 1 : 0);
			if (maxD > 0) {
				for (var w = 0; w < words.length; w++) {
					var wd = words[w];
					if (wd.length < 3) continue;
					if (editDist(tk, wd, maxD) <= maxD || editDist(pTk, phonetic(wd), 1) <= 1) return 65;
				}
			}
			return 0;
		}
		var STOP_WORDS = {
			'for':1,'in':1,'the':1,'a':1,'an':1,'of':1,'with':1,'and':1,'ke':1,'ka':1,'ki':1,'ko':1,'me':1,'mein':1,'se':1,'par':1,'pe':1,'bhi':1,
			'liye':1,'wala':1,'wali':1,'chahiye':1,'chaiye':1,'batao':1,'dikhao':1,'do':1,'dena':1,'lena':1,'hai':1,'h':1,'sab':1,'all':1,
			'best':1,'good':1,'ache':1,'achha':1,'accha':1,'badhiya':1,'badiya':1,'cheap':1,'sasta':1,'saste':1,'price':1,'rs':1,'inr':1,'rupees':1,
			'products':1,'product':1,'item':1,'items':1,'medicine':1,'ayurvedic':1,'herbal':1,'natural':1,'organic':1,'pure':1,'shuddh':1,'shudh':1,
			'dawai':1,'dawa':1,'ausadhi':1,'aushadhi':1,'jadibuti':1,'only':1,'daily':1,'use':1,'liya':1,'original':1,'asli':1,'recommended':1,'top':1,'new':1,'latest':1,'naya':1,'nayaa':1,
			'nehin':1,'nahi':1,'nahin':1,'nhi':1,'aati':1,'aata':1,'aate':1,'hota':1,'hoti':1,'hote':1,'rehta':1,'rehti':1,'rehte':1,'lagta':1,'lagti':1,'raha':1,'rahi':1,'rahe':1,
			'krta':1,'karti':1,'karte':1,'karta':1,'karna':1,'bahut':1,'bohot':1,'bahot':1,'bhot':1,'zyada':1,'jyada':1,'mujhe':1,'mujhko':1,'mere':1,'meri':1,'mera':1,'humko':1,
			'problem':1,'dikkat':1,'pareshani':1,'samasya':1,'ilaj':1,'ilaaj':1,'upay':1,'nuskha':1,'raat':1,'subah':1,'din':1,'kya':1,'kaise':1,'kab':1,'kyu':1,'kyon':1,
			'khana':1,'khane':1,'peena':1,'peene':1,'chalna':1,'chalne':1,'uthne':1,'baithne':1,'saath':1,'bina':1,'sirf':1,'bas':1,'ek':1,'to':1,'ye':1,'wo':1,'vo':1,'is':1,'us':1,'ya':1,
			'के':1,'का':1,'की':1,'को':1,'में':1,'से':1,'पर':1,'भी':1,'और':1,'लिए':1,'वाला':1,'वाली':1,'वाले':1,'चाहिए':1,'दिखाओ':1,'बताओ':1,'दो':1,'देना':1,'लेना':1,'है':1,'हैं':1,'सब':1,
			'नहीं':1,'आती':1,'आता':1,'होता':1,'होती':1,'रहता':1,'रहती':1,'बहुत':1,'ज्यादा':1,'मुझे':1,'मेरे':1,'मेरी':1,'दिक्कत':1,'परेशानी':1,'समस्या':1,'इलाज':1,'उपाय':1,'रात':1,'सुबह':1,'करता':1,'करती':1,
			'दवा':1,'दवाई':1,'दवाइयां':1,'औषधि':1,'आयुर्वेदिक':1,'जड़ी':1,'बूटी':1,'हर्बल':1,'शुद्ध':1,'अच्छा':1,'अच्छी':1,'बढ़िया':1,'सस्ता':1,'सस्ते':1,'रुपये':1,'रुपए':1,'रु':1,'सबसे':1,'कीमत':1,'दाम':1
		};
		function parseQueryIntent(raw) {
			var q = (raw || '').toLowerCase().replace(/[०-९]/g, function (d) { return String.fromCharCode(d.charCodeAt(0) - 2358); });
			var minP = null, maxP = null, bestsellerIntent = false;
			var m = q.match(/\b(?:between\s+)?(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?\s*(?:to|-|and|से)\s*(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?/);
			if (m) { minP = parseFloat(m[1]); maxP = parseFloat(m[2]); q = q.replace(m[0], ' '); }
			m = q.match(/\b(?:under|below|less\s+than|upto|up\s+to|within|max)\s*(?:rs\.?|inr|₹)?\s*(\d+(?:\.\d+)?)\s*(?:rs|inr|₹)?\b/);
			if (m) { maxP = parseFloat(m[1]); q = q.replace(m[0], ' '); }
			else {
				m = q.match(/(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?\s*(?:ke\s+andar|se\s+kam|tak|under|below|के\s*अंदर|से\s*कम|तक)/);
				if (m) { maxP = parseFloat(m[1]); q = q.replace(m[0], ' '); }
			}
			m = q.match(/\b(?:above|over|more\s+than|min|starting)\s*(?:rs\.?|inr|₹)?\s*(\d+(?:\.\d+)?)\s*(?:rs|inr|₹)?\b/);
			if (m) { minP = parseFloat(m[1]); q = q.replace(m[0], ' '); }
			else {
				m = q.match(/(\d+(?:\.\d+)?)\s*(?:rs|inr|₹|रुपये|रुपए|रु)?\s*(?:se\s+(?:zyada|jyada|upar)|above|plus|से\s*(?:ज्यादा|ऊपर))/);
				if (m) { minP = parseFloat(m[1]); q = q.replace(m[0], ' '); }
			}
			var bm = q.match(/(?:\b(?:best\s*sellers?|bestsellers?|top\s*selling|most\s*selling|popular|trending|famous|sabse\s*(?:zyada|jyada)\s*bikne)\b|बेस्ट\s*सेलर|सबसे\s*ज्यादा\s*बिकने|लोकप्रिय|प्रसिद्ध)/);
			if (bm) { bestsellerIntent = true; q = q.replace(bm[0], ' '); }
			var cleaned = normText(q);
			var tokens = cleaned ? cleaned.split(' ').filter(function (tk) { return tk && !STOP_WORDS[tk]; }) : [];
			return { raw: normText(raw), tokens: tokens, minP: minP, maxP: maxP, bestsellerIntent: bestsellerIntent };
		}
		function filterSearchResults() {
			if (!searchInput || !searchItems.length) return;
			var intent = parseQueryIntent(searchInput.value);
			var hasQuery = intent.raw.length > 0;
			var tokens = intent.tokens;
			var scored = [];
			searchItems.forEach(function (item, idx) {
				if (!hasQuery) {
					if (idx < 4) scored.push({ el: item, score: 100, idx: idx });
					else item.setAttribute('hidden', '');
					return;
				}
				var priceNum = item._vvPrice;
				if (priceNum === undefined) {
					var pText = (item.textContent || '').replace(/,/g, '');
					var pm = pText.match(/₹\s*(\d+(?:\.\d+)?)/);
					priceNum = item._vvPrice = pm ? parseFloat(pm[1]) : 0;
				}
				if (intent.maxP !== null && (priceNum <= 0 || priceNum > intent.maxP)) { item.setAttribute('hidden', ''); return; }
				if (intent.minP !== null && priceNum < intent.minP) { item.setAttribute('hidden', ''); return; }
				if (!tokens.length) {
					scored.push({ el: item, score: 100, idx: idx });
					return;
				}
				var rawTerms = item._vvRaw || (item._vvRaw = normText(item.getAttribute('data-search-terms') || ''));
				var words = item._vvWords || (item._vvWords = rawTerms ? rawTerms.split(' ') : []);
				var phonTerms = item._vvPhon || (item._vvPhon = words.map(phonetic).join(' '));
				var totalScore = 0;
				var matchedCount = 0;
				for (var t = 0; t < tokens.length; t++) {
					var sc = tokenScore(tokens[t], words, rawTerms, phonTerms);
					if (sc > 0) {
						matchedCount++;
						totalScore += sc;
					}
				}
				if (matchedCount > 0) {
					totalScore += (matchedCount * 200) + (matchedCount === tokens.length ? 300 : 0);
					scored.push({ el: item, score: totalScore, idx: idx });
				}
				else item.setAttribute('hidden', '');
			});
			scored.sort(function (a, b) { return b.score - a.score || a.idx - b.idx; });
			var shown = 0;
			var listParent = searchItems[0] ? searchItems[0].parentNode : null;
			scored.forEach(function (entry) {
				if (!hasQuery || shown < 8) {
					entry.el.removeAttribute('hidden');
					if (hasQuery && listParent) listParent.appendChild(entry.el);
					shown++;
				} else {
					entry.el.setAttribute('hidden', '');
				}
			});
			var isFallback = false;
			if (hasQuery && shown === 0 && searchItems.length) {
				isFallback = true;
				var fbLimit = Math.min(4, searchItems.length);
				for (var fb = 0; fb < fbLimit; fb++) {
					searchItems[fb].removeAttribute('hidden');
					if (listParent) listParent.appendChild(searchItems[fb]);
					shown++;
				}
			}
			if (searchLabel) {
				searchLabel.textContent = !hasQuery ? 'Popular Products' : (isFallback ? 'Suggested Products for You' : 'Matching Products');
			}
			if (searchEmpty) {
				searchEmpty.setAttribute('hidden', '');
			}
		}
		function closeAll() {
			panels.forEach(function (p) { p.setAttribute('hidden', ''); });
			triggers.forEach(function (t) {
				t.setAttribute('aria-expanded', 'false');
				t.classList.remove('is-open');
			});
		}
		function panelFor(btn) {
			if (!btn) return null;
			var key = btn.getAttribute('data-mega-trigger');
			return header.querySelector('[data-mega-panel="' + key + '"]');
		}
		var lastHoverOpenTs = 0;
		function openPanel(btn) {
			closeSearch();
			closeAll();
			var panel = panelFor(btn);
			if (panel) panel.removeAttribute('hidden');
			if (btn) {
				btn.setAttribute('aria-expanded', 'true');
				btn.classList.add('is-open');
			}
		}
		triggers.forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				if (btn.tagName === 'A' && btn.getAttribute('href')) {
					return;
				}
				e.stopPropagation();
				var panel = panelFor(btn);
				var isOpen = panel && !panel.hasAttribute('hidden');
				if (isOpen && (Date.now() - lastHoverOpenTs > 350)) {
					closeAll();
				} else {
					openPanel(btn);
				}
			});
			btn.addEventListener('mouseenter', function () {
				lastHoverOpenTs = Date.now();
				openPanel(btn);
			});
		});
		header.addEventListener('mouseleave', closeAll);
		var searchDropdown = searchPanel ? searchPanel.querySelector('.vv-search-dropdown') : null;
		var searchHoverCloseTimer = null;
		var lastSearchHoverTs = 0;

		function cancelSearchHoverClose() {
			window.clearTimeout(searchHoverCloseTimer);
		}
		function scheduleSearchHoverClose() {
			window.clearTimeout(searchHoverCloseTimer);
			searchHoverCloseTimer = window.setTimeout(function () {
				if (searchInput && document.activeElement === searchInput) return;
				closeSearch();
			}, 220);
		}

		document.addEventListener('click', function (e) {
			if (!header.contains(e.target)) {
				closeAll();
			}
			var inDropdown = searchDropdown && searchDropdown.contains(e.target);
			var inDeskBtn = desktopSearchToggle && desktopSearchToggle.contains(e.target);
			var inMobBtn = mobileSearchToggle && mobileSearchToggle.contains(e.target);
			if (!inDropdown && !inDeskBtn && !inMobBtn) {
				closeSearch();
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				closeAll();
				closeSearch();
			}
		});
		if (desktopSearchToggle) {
			desktopSearchToggle.addEventListener('click', function (e) {
				e.stopPropagation();
				if (searchPanel && !searchPanel.hasAttribute('hidden') && (Date.now() - lastSearchHoverTs > 350)) {
					closeSearch();
				} else {
					openSearch();
				}
			});
			desktopSearchToggle.addEventListener('mouseenter', function () {
				cancelSearchHoverClose();
				if (searchPanel && searchPanel.hasAttribute('hidden')) {
					lastSearchHoverTs = Date.now();
					openSearch();
				}
			});
			desktopSearchToggle.addEventListener('mouseleave', scheduleSearchHoverClose);
		}
		if (searchDropdown) {
			searchDropdown.addEventListener('mouseenter', cancelSearchHoverClose);
			searchDropdown.addEventListener('mouseleave', scheduleSearchHoverClose);
		}
		if (mobileSearchToggle) {
			mobileSearchToggle.addEventListener('click', function (e) {
				e.stopPropagation();
				toggleSearch();
			});
		}
		if (searchInput) {
			var searchDebounce = null;
			searchInput.addEventListener('input', function () {
				window.clearTimeout(searchDebounce);
				searchDebounce = window.setTimeout(filterSearchResults, 150);
			});
		}
		var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
		if (searchMic && searchInput && SpeechRec) {
			searchMic.removeAttribute('hidden');
			searchInput.style.paddingRight = '7.15rem';
			var origSearchPh = searchInput.placeholder;
			var resetMicUi = function () {
				searchListening = false;
				searchMic.style.color = '';
				searchMic.style.backgroundColor = '';
				searchMic.setAttribute('aria-pressed', 'false');
				searchInput.placeholder = origSearchPh;
			};
			searchMic.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (searchListening && searchRec) {
					try { searchRec.stop(); } catch (err) {}
					return;
				}
				searchRec = new SpeechRec();
				searchRec.lang = (navigator.language && navigator.language.toLowerCase().indexOf('hi') === 0) ? 'hi-IN' : 'en-IN';
				searchRec.interimResults = true;
				searchRec.maxAlternatives = 3;
				searchListening = true;
				searchMic.style.color = '#dc2626';
				searchMic.style.backgroundColor = 'rgba(220, 38, 38, 0.1)';
				searchMic.setAttribute('aria-pressed', 'true');
				searchInput.placeholder = 'Listening... speak in Hindi or English';
				searchRec.onresult = function (ev) {
					var bestText = '';
					if (ev.results && ev.results.length) {
						var lastRes = ev.results[ev.results.length - 1];
						if (lastRes && lastRes.isFinal && lastRes.length > 1) {
							for (var alt = 0; alt < lastRes.length; alt++) {
								var cand = (lastRes[alt].transcript || '').trim().replace(/[.?!,।]+$/g, '');
								if (!cand) continue;
								searchInput.value = cand;
								filterSearchResults();
								if (!searchEmpty || searchEmpty.hasAttribute('hidden')) {
									bestText = cand;
									break;
								}
							}
						}
						if (!bestText) {
							var raw = '';
							for (var i = 0; i < ev.results.length; i++) {
								raw += (ev.results[i][0] ? ev.results[i][0].transcript : '');
							}
							bestText = raw.trim().replace(/[.?!,।]+$/g, '');
						}
					}
					if (bestText) {
						searchInput.value = bestText;
						filterSearchResults();
					}
				};
				searchRec.onerror = function (ev) {
					resetMicUi();
					if (ev && (ev.error === 'not-allowed' || ev.error === 'service-not-allowed')) {
						searchInput.placeholder = 'Mic permission blocked — type to search';
						window.setTimeout(function () { searchInput.placeholder = origSearchPh; }, 3200);
					}
				};
				searchRec.onend = resetMicUi;
				try {
					searchRec.start();
				} catch (err) {
					resetMicUi();
				}
			});
		}
		function syncScrollState() {
			if (window.scrollY > 32) {
				header.classList.add('vv-header-scrolled');
			} else {
				header.classList.remove('vv-header-scrolled');
			}
		}
		window.addEventListener('scroll', syncScrollState, { passive: true });
		syncScrollState();
	})();
	</script>
</header>

<!-- Mobile Slide-Over Navigation Drawer -->
<div id="mobile-drawer" hidden class="fixed inset-0 z-50 bg-on-surface/50 flex lg:hidden" style="z-index: 80;" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Mobile navigation', 'vanaveda' ); ?>">
	<nav aria-label="<?php esc_attr_e( 'Mobile menu', 'vanaveda' ); ?>" class="w-80 max-w-[85vw] min-h-screen bg-white p-6 flex flex-col gap-6 overflow-y-auto">
		<div class="flex items-center justify-between border-b border-outline-variant pb-4">
			<span class="font-headline font-semibold text-title-md text-primary tracking-tight"><?php echo esc_html( $brand_name ); ?></span>
			<button id="mobile-menu-close" type="button" aria-label="<?php esc_attr_e( 'Close navigation menu', 'vanaveda' ); ?>" class="w-10 h-10 rounded-full flex items-center justify-center text-on-surface hover:bg-surface-container">
				<?php echo vanaveda_icon( 'close', 'text-[21px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>

		<div class="flex flex-col gap-1">
			<?php foreach ( $drawer_links as $dl ) : ?>
				<?php
				$href = is_wp_error( $dl[1] ) ? $shop_url : $dl[1];
				printf(
					'<a href="%s" class="py-2.5 px-3 rounded-xl hover:bg-surface-container text-on-surface font-body text-body-md transition-colors">%s</a>',
					esc_url( $href ),
					esc_html( $dl[0] )
				);
				?>
			<?php endforeach; ?>
		</div>

		<div class="border-t border-outline-variant pt-4 flex flex-col gap-1">
			<a href="<?php echo esc_url( $account_url ); ?>" <?php echo is_user_logged_in() ? '' : 'data-auth-open="login"'; ?> class="py-2.5 px-3 flex items-center gap-3 rounded-xl hover:bg-surface-container text-on-surface font-body text-body-md">
				<?php echo vanaveda_icon( 'person', 'text-[19px] text-on-surface-variant' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo is_user_logged_in() ? esc_html__( 'My Account & Orders', 'vanaveda' ) : esc_html__( 'Sign In / My Account', 'vanaveda' ); ?></span>
			</a>
			<a href="<?php echo esc_url( $wishlist_url ); ?>" class="py-2.5 px-3 flex items-center gap-3 rounded-xl hover:bg-surface-container text-on-surface font-body text-body-md">
				<?php echo vanaveda_icon( 'favorite', 'text-[19px] text-on-surface-variant' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span id="mobile-wishlist-label"><?php echo esc_html( sprintf( __( 'Wishlist (%d)', 'vanaveda' ), $wishlist_count ) ); ?></span>
			</a>
			<a href="<?php echo esc_url( $track_url ); ?>" class="py-2.5 px-3 flex items-center gap-3 rounded-xl hover:bg-surface-container text-on-surface font-body text-body-md">
				<?php echo vanaveda_icon( 'local_shipping', 'text-[19px] text-on-surface-variant' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'Track Order', 'vanaveda' ); ?></span>
			</a>
			<a href="<?php echo esc_url( vanaveda_whatsapp_url() ); ?>" class="py-2.5 px-3 flex items-center gap-3 rounded-xl hover:bg-surface-container text-primary font-body text-body-md">
				<?php echo vanaveda_icon( 'forum', 'text-[19px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'WhatsApp Support', 'vanaveda' ); ?></span>
			</a>
		</div>
	</nav>
</div>
