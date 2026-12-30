<?php
/**
 * Dedicated Customer Reviews Page View (?view=reviews on Single Product).
 * Matches vanaveda_customer_reviews_desktop & _mobile.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'] ?? null;
if ( ! $product ) {
	return;
}

$pid       = $product->get_id();
$breakdown = vanaveda_get_rating_breakdown( $pid );
$avg       = $product->get_average_rating() ? number_format( (float) $product->get_average_rating(), 1 ) : '0.0';
$reviews   = function_exists( 'vanaveda_get_product_reviews' ) ? vanaveda_get_product_reviews( $pid ) : get_comments(
	array(
		'post_id' => $pid,
		'status'  => 'approve',
		'type'    => 'review',
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	)
);
?>
<main id="main-content" class="flex-1">
	<?php
	get_template_part(
		'template-parts/components/breadcrumb',
		null,
		array(
			'items' => array(
				array( 'label' => __( 'Home', 'vanaveda' ), 'url' => home_url( '/' ) ),
				array( 'label' => $product->get_name(), 'url' => get_permalink( $pid ) ),
				array( 'label' => __( 'Customer Reviews', 'vanaveda' ), 'url' => '' ),
			),
		)
	);
	?>

	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
		<div>
			<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="font-label text-label-sm text-primary hover:underline inline-flex items-center gap-1 mb-1">
				<?php echo vanaveda_icon( 'arrow_back', 'text-[16px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( sprintf( __( 'Back to %s', 'vanaveda' ), $product->get_name() ) ); ?></span>
			</a>
			<h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface"><?php esc_html_e( 'Customer Reviews', 'vanaveda' ); ?></h1>
		</div>
		<a href="#write-review-box" class="min-h-[44px] px-5 py-2.5 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary inline-flex items-center gap-2 w-fit">
			<?php echo vanaveda_icon( 'rate_review', 'text-[18px]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'Write a Review', 'vanaveda' ); ?></span>
		</a>
	</section>

	<!-- Rating Distribution -->
	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-4">
		<div class="rounded-lg bg-surface-container-low border border-outline-variant p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
			<div class="lg:col-span-4 flex flex-col items-center text-center gap-1.5 lg:border-r lg:border-outline-variant lg:pr-4">
				<span class="font-headline text-headline-lg text-on-surface tabular-nums"><?php echo esc_html( $avg . ' / 5' ); ?></span>
				<span class="font-body text-body-md text-on-surface-variant tabular-nums"><?php echo esc_html( sprintf( _n( '%d Total Review', '%d Total Reviews', $breakdown['total'], 'vanaveda' ), $breakdown['total'] ) ); ?></span>
				<span class="font-label text-label-sm text-primary bg-primary-container px-2.5 py-0.5 rounded-full tabular-nums"><?php echo esc_html( sprintf( __( '%d Verified Purchases', 'vanaveda' ), $breakdown['verified_total'] ) ); ?></span>
			</div>

			<div class="lg:col-span-8 flex flex-col gap-2">
				<?php foreach ( array( 5, 4, 3, 2, 1 ) as $star ) :
					$pct = $breakdown['percentages'][ $star ] ?? 0;
					?>
					<div class="flex items-center gap-3">
						<span class="font-label text-label-sm w-12 tabular-nums"><?php echo esc_html( $star . ' ★' ); ?></span>
						<div class="flex-1 h-2.5 rounded-full bg-surface-container overflow-hidden">
							<div class="h-full bg-primary rounded-full" style="width: <?php echo esc_attr( $pct ); ?>%;"></div>
						</div>
						<span class="font-label text-label-sm text-on-surface-variant w-10 text-right tabular-nums"><?php echo esc_html( $pct . '%' ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Filter Pills + Review List -->
	<section class="max-w-[1280px] mx-auto px-4 lg:px-6 py-4 pb-12 flex flex-col gap-6">
		<div class="flex flex-wrap items-center gap-2 bg-surface-container-low px-4 py-3 rounded-md border border-outline-variant">
			<button type="button" data-star="all" class="star-filter-btn min-h-10 px-4 py-1.5 vv-r-8 bg-primary text-on-primary font-label text-label-md"><?php esc_html_e( 'All Reviews', 'vanaveda' ); ?></button>
			<button type="button" data-star="verified" class="star-filter-btn min-h-10 px-4 py-1.5 vv-r-8 bg-surface border border-outline-variant text-on-surface font-label text-label-md"><?php esc_html_e( 'Verified Purchase Only', 'vanaveda' ); ?></button>
			<button type="button" data-star="5" class="star-filter-btn min-h-10 px-3.5 py-1.5 vv-r-8 bg-surface border border-outline-variant text-on-surface font-label text-label-md tabular-nums">5 ★</button>
			<button type="button" data-star="4" class="star-filter-btn min-h-10 px-3.5 py-1.5 vv-r-8 bg-surface border border-outline-variant text-on-surface font-label text-label-md tabular-nums">4 ★</button>
			<button type="button" data-star="3" class="star-filter-btn min-h-10 px-3.5 py-1.5 vv-r-8 bg-surface border border-outline-variant text-on-surface font-label text-label-md tabular-nums"><?php esc_html_e( '3 ★ & Below', 'vanaveda' ); ?></button>
		</div>

		<div class="flex flex-col gap-4">
			<?php if ( ! empty( $reviews ) ) :
				foreach ( $reviews as $rev ) :
					$r_val      = (int) get_comment_meta( $rev->comment_ID, 'rating', true ) ?: 5;
					$is_verif   = (bool) get_comment_meta( $rev->comment_ID, 'verified', true );
					?>
					<article data-review-card data-rating="<?php echo esc_attr( $r_val ); ?>" data-verified="<?php echo $is_verif ? '1' : '0'; ?>" class="rounded-lg bg-surface-container-low border border-outline-variant p-5 lg:p-6 flex flex-col gap-3">
						<div class="flex flex-wrap items-center justify-between gap-2">
							<div class="flex items-center gap-2.5">
								<span class="font-title text-title-md text-on-surface"><?php echo esc_html( $rev->comment_author ); ?></span>
								<?php if ( '0' === (string) $rev->comment_approved ) : ?>
									<span class="font-label text-label-sm bg-[#FEF3C7] text-[#8C5A00] px-2.5 py-0.5 rounded-full"><?php esc_html_e( 'Pending Approval', 'vanaveda' ); ?></span>
								<?php elseif ( $is_verif ) : ?>
									<span class="font-label text-label-sm bg-primary-container text-primary px-2.5 py-0.5 rounded-full"><?php esc_html_e( 'Verified Purchase', 'vanaveda' ); ?></span>
								<?php else : ?>
									<span class="font-label text-label-sm bg-surface-container-high text-on-surface-variant px-2.5 py-0.5 rounded-full"><?php esc_html_e( 'Community Review', 'vanaveda' ); ?></span>
								<?php endif; ?>
							</div>
							<span class="font-label text-label-md text-primary tabular-nums"><?php echo esc_html( $r_val . '.0 ★' ); ?></span>
						</div>
						<p class="font-body text-body-md text-on-surface-variant"><?php echo esc_html( $rev->comment_content ); ?></p>
						<span class="font-label text-label-sm text-on-surface-variant"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $rev->comment_date ) ); ?></span>
					</article>
				<?php endforeach;
			else : ?>
				<p class="font-body text-body-md text-on-surface-variant"><?php esc_html_e( 'No reviews submitted yet.', 'vanaveda' ); ?></p>
			<?php endif; ?>
		</div>

		<!-- Styled Review Form -->
		<div id="write-review-box" class="vv-rf-card">
			<div class="vv-rf-head">
				<h2 class="font-headline text-2xl font-semibold text-[#1E3A1F]"><?php esc_html_e( 'Write a Review', 'vanaveda' ); ?></h2>
				<p class="text-sm text-[#5A6B57] mt-1">
					<?php echo esc_html( sprintf( __( 'Be the first to review “%s”', 'vanaveda' ), $product->get_name() ) . ' · ' . __( 'Your email address will not be published. Required fields are marked *', 'vanaveda' ) ); ?>
				</p>
			</div>
			<?php
			$commenter       = wp_get_current_commenter();
			$req             = get_option( 'require_name_email' );
			$req_attr        = $req ? ' required' : '';
			$req_mark        = $req ? ' <span class="vv-rf-req">*</span>' : '';
			$rating_enabled  = function_exists( 'wc_review_ratings_enabled' ) ? wc_review_ratings_enabled() : true;
			$rating_required = function_exists( 'wc_review_ratings_required' ) ? wc_review_ratings_required() : false;

			$comment_field = '';
			if ( $rating_enabled ) {
				$comment_field .= '<div class="comment-form-rating vv-rf-field"><label id="comment-form-rating-label">' . esc_html__( 'Your rating', 'vanaveda' ) . ( $rating_required ? ' <span class="vv-rf-req">*</span>' : '' ) . '</label><div class="vv-rf-stars" role="radiogroup" aria-labelledby="comment-form-rating-label">';
				for ( $s = 1; $s <= 5; $s++ ) {
					$comment_field .= '<input type="radio" id="vv-star-' . $s . '" name="rating" value="' . $s . '"' . ( $rating_required ? ' required' : '' ) . '><label for="vv-star-' . $s . '" title="' . esc_attr( sprintf( __( '%d star', 'vanaveda' ), $s ) ) . '">★</label>';
				}
				$comment_field .= '</div></div>';
			}
			$comment_field .= '<p class="comment-form-comment vv-rf-field"><label for="comment">' . esc_html__( 'Your review', 'vanaveda' ) . ' <span class="vv-rf-req">*</span></label><textarea id="comment" name="comment" rows="5" required placeholder="' . esc_attr__( 'Tell us how this product worked for you…', 'vanaveda' ) . '"></textarea></p>';

			$fields = array(
				'author'  => '<p class="comment-form-author vv-rf-field"><label for="author">' . esc_html__( 'Name', 'vanaveda' ) . $req_mark . '</label><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" placeholder="' . esc_attr__( 'Your name', 'vanaveda' ) . '"' . $req_attr . '></p>',
				'email'   => '<p class="comment-form-email vv-rf-field"><label for="email">' . esc_html__( 'Email', 'vanaveda' ) . $req_mark . '</label><input id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" placeholder="' . esc_attr__( 'you@example.com', 'vanaveda' ) . '"' . $req_attr . '></p>',
				'cookies' => '<p class="comment-form-cookies-consent vv-rf-cookies"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"' . checked( ! empty( $commenter['comment_author_email'] ), true, false ) . '><label for="wp-comment-cookies-consent">' . esc_html__( 'Save my name and email in this browser for the next time I comment.', 'vanaveda' ) . '</label></p>',
			);

			comment_form(
				array(
					'class_form'           => 'vv-review-form',
					'title_reply'          => '',
					'comment_notes_before' => '',
					'comment_notes_after'  => '',
					'comment_field'        => $comment_field,
					'fields'               => $fields,
					'label_submit'         => __( 'Submit Review', 'vanaveda' ),
					'class_submit'         => 'vv-rf-submit',
				)
			);
			?>
		</div>
	</section>
</main>
<script>
(function(){
	var groups = document.querySelectorAll('.vv-rf-stars');
	groups.forEach(function(group){
		var inputs = group.querySelectorAll('input');
		var labels = group.querySelectorAll('label');
		function sync(){
			var val = 0;
			inputs.forEach(function(i){ if (i.checked) val = parseInt(i.value, 10); });
			labels.forEach(function(l, idx){ l.classList.toggle('is-on', (idx + 1) <= val); });
		}
		inputs.forEach(function(i){ i.addEventListener('change', sync); });
		sync();
	});
})();
</script>
<?php
