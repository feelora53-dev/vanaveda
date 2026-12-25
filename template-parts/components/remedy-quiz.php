<?php
/**
 * 1-Minute "Find Your Ayurvedic Remedy" 3-Step Quiz (Problem -> Duration -> Age).
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

$quiz_slugs = array(
	'pain'      => array(
		'acute'   => 'zero-pain-oil',
		'chronic' => 'zero-pain-combo',
	),
	'digestion' => array(
		'acute'   => 'kabjkaatu-churn',
		'chronic' => 'kabjkaatu-churn',
	),
	'vitality'  => array(
		'acute'   => 'balina-capsule',
		'chronic' => 'awaji-x-capsule',
	),
	'women'     => array(
		'acute'   => 'she-feel-capsule',
		'chronic' => 'she-feel-combo-ointment-oil',
	),
);

$quiz_catalog = array();
foreach ( $quiz_slugs as $concern => $tiers ) {
	foreach ( $tiers as $tier => $slug ) {
		$post_obj = get_page_by_path( $slug, OBJECT, 'product' );
		$prod     = $post_obj ? wc_get_product( $post_obj->ID ) : null;
		if ( ! $prod ) {
			continue;
		}
		$quiz_catalog[ $concern . '_' . $tier ] = array(
			'id'    => $prod->get_id(),
			'title' => $prod->get_name(),
			'price' => vanaveda_format_inr( $prod->get_price() ),
			'image' => vanaveda_product_image_url( $prod, 'woocommerce_thumbnail' ),
			'url'   => get_permalink( $prod->get_id() ),
		);
	}
}

if ( empty( $quiz_catalog ) ) {
	return;
}
?>
<section id="vv-remedy-quiz" aria-labelledby="vv-quiz-heading" class="vv-min-section vv-min-divider">
	<div class="vv-min-container">
		<div class="vv-quiz-box">
			<div class="vv-quiz-head">
				<span class="vv-quiz-eyebrow"><?php esc_html_e( '1-Minute Remedy Finder', 'vanaveda' ); ?></span>
				<h2 id="vv-quiz-heading" class="vv-quiz-title"><?php esc_html_e( 'Find Your Personalized Ayurvedic Routine', 'vanaveda' ); ?></h2>
				<p class="vv-quiz-sub"><?php esc_html_e( 'Answer 3 quick questions to get the right Namo Ayurveda formulation and daily routine.', 'vanaveda' ); ?></p>
			</div>

			<div class="vv-quiz-progress" aria-label="<?php esc_attr_e( 'Quiz progress', 'vanaveda' ); ?>">
				<span class="vv-quiz-pbar" id="vv-quiz-pbar" style="width:33%;"></span>
			</div>

			<!-- Step 1: Problem -->
			<div class="vv-quiz-step" data-quiz-step="1">
				<p class="vv-quiz-q"><?php esc_html_e( '1. What is your primary health concern?', 'vanaveda' ); ?></p>
				<div class="vv-quiz-opts">
					<button type="button" class="vv-quiz-opt" data-quiz-pick="problem" data-val="pain">
						<strong><?php esc_html_e( 'Joint, Knee & Back Pain', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Stiffness, muscle ache, swelling', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="problem" data-val="digestion">
						<strong><?php esc_html_e( 'Gas, Acidity & Constipation', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Bloating, irregular digestion', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="problem" data-val="vitality">
						<strong><?php esc_html_e( 'Low Energy & Daily Strength', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Fatigue, stamina, immunity', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="problem" data-val="women">
						<strong><?php esc_html_e( "Women's Wellness & Hair Care", 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Hormonal balance, unwanted hair care', 'vanaveda' ); ?></span>
					</button>
				</div>
			</div>

			<!-- Step 2: Duration -->
			<div class="vv-quiz-step" data-quiz-step="2" hidden>
				<p class="vv-quiz-q"><?php esc_html_e( '2. How long have you noticed this concern?', 'vanaveda' ); ?></p>
				<div class="vv-quiz-opts is-3">
					<button type="button" class="vv-quiz-opt" data-quiz-pick="duration" data-val="acute">
						<strong><?php esc_html_e( 'Less than 1 Month', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Recent or occasional discomfort', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="duration" data-val="moderate">
						<strong><?php esc_html_e( '1 – 6 Months', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Recurring symptoms', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="duration" data-val="chronic">
						<strong><?php esc_html_e( '6+ Months', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Long-term daily care needed', 'vanaveda' ); ?></span>
					</button>
				</div>
				<button type="button" class="vv-quiz-back" data-quiz-back="1"><?php esc_html_e( '← Back', 'vanaveda' ); ?></button>
			</div>

			<!-- Step 3: Age -->
			<div class="vv-quiz-step" data-quiz-step="3" hidden>
				<p class="vv-quiz-q"><?php esc_html_e( '3. Select your age group:', 'vanaveda' ); ?></p>
				<div class="vv-quiz-opts is-3">
					<button type="button" class="vv-quiz-opt" data-quiz-pick="age" data-val="young">
						<strong><?php esc_html_e( '18 – 30 Years', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Active lifestyle care', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="age" data-val="mid">
						<strong><?php esc_html_e( '31 – 50 Years', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Daily balance & recovery', 'vanaveda' ); ?></span>
					</button>
					<button type="button" class="vv-quiz-opt" data-quiz-pick="age" data-val="senior">
						<strong><?php esc_html_e( '50+ Years', 'vanaveda' ); ?></strong>
						<span><?php esc_html_e( 'Gentle classical nourishment', 'vanaveda' ); ?></span>
					</button>
				</div>
				<button type="button" class="vv-quiz-back" data-quiz-back="2"><?php esc_html_e( '← Back', 'vanaveda' ); ?></button>
			</div>

			<!-- Personalized Result -->
			<div class="vv-quiz-result" id="vv-quiz-result" hidden>
				<div class="vv-quiz-res-card">
					<img id="vv-quiz-res-img" src="" alt="" class="vv-quiz-res-img">
					<div class="vv-quiz-res-body">
						<span class="vv-quiz-res-badge"><?php esc_html_e( 'Recommended For You', 'vanaveda' ); ?></span>
						<h3 id="vv-quiz-res-title" class="vv-quiz-res-title"></h3>
						<p id="vv-quiz-res-price" class="vv-quiz-res-price tabular-nums"></p>
						<ul id="vv-quiz-res-routine" class="vv-quiz-res-routine"></ul>
						<div class="vv-quiz-res-actions">
							<button type="button" id="vv-quiz-add-btn" data-product-id="" class="vv-min-btn vv-min-btn-primary vv-ajax-add-to-cart"><?php esc_html_e( 'Add to Cart →', 'vanaveda' ); ?></button>
							<a id="vv-quiz-view-link" href="#" class="vv-min-btn vv-min-btn-outline"><?php esc_html_e( 'View Details', 'vanaveda' ); ?></a>
							<button type="button" id="vv-quiz-retake" class="vv-quiz-back"><?php esc_html_e( 'Retake Quiz', 'vanaveda' ); ?></button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
<script>
(function(){
	var root = document.getElementById('vv-remedy-quiz');
	if (!root) return;
	var catalog = <?php echo wp_json_encode( $quiz_catalog ); ?>;
	var state = { problem: 'pain', duration: 'acute', age: 'mid' };
	var pbar = document.getElementById('vv-quiz-pbar');
	var resBox = document.getElementById('vv-quiz-result');
	var steps = Array.prototype.slice.call(root.querySelectorAll('[data-quiz-step]'));

	var routines = {
		pain: [
			'Morning: Warm oil massage (5 min) on affected joints.',
			'After Meals: Take 1 capsule with lukewarm water (if using combo).',
			'Tip: Avoid cold drafts right after massage for faster relief.'
		],
		digestion: [
			'Bedtime: 1 tsp churna with lukewarm water before sleep.',
			'Morning: Start your day with 1 glass of warm water.',
			'Tip: Eat dinner 2 hours before sleeping for light digestion.'
		],
		vitality: [
			'Morning & Night: 1 capsule after meals with milk or warm water.',
			'Consistency: Follow daily for 4–6 weeks for steady energy.',
			'Tip: Stay hydrated and include light morning stretching.'
		],
		women: [
			'Daily Routine: Apply gently as directed on clean, dry skin.',
			'Internal Support: Follow consistent daily dosage after meals.',
			'Tip: Regular 4-week routine gives the best natural results.'
		]
	};

	function showStep(n) {
		resBox.hidden = true;
		steps.forEach(function(s) {
			s.hidden = parseInt(s.getAttribute('data-quiz-step') || '0', 10) !== n;
		});
		if (pbar) pbar.style.width = (n * 33) + '%';
	}

	function showResult() {
		steps.forEach(function(s) { s.hidden = true; });
		if (pbar) pbar.style.width = '100%';
		var tier = (state.duration === 'chronic' || state.age === 'senior') ? 'chronic' : 'acute';
		var prod = catalog[state.problem + '_' + tier] || catalog[state.problem + '_acute'] || Object.values(catalog)[0];
		if (!prod) return;

		var img = document.getElementById('vv-quiz-res-img');
		var tit = document.getElementById('vv-quiz-res-title');
		var pr  = document.getElementById('vv-quiz-res-price');
		var rt  = document.getElementById('vv-quiz-res-routine');
		var add = document.getElementById('vv-quiz-add-btn');
		var vw  = document.getElementById('vv-quiz-view-link');

		if (img) { img.src = prod.image || ''; img.alt = prod.title || ''; }
		if (tit) tit.textContent = prod.title || '';
		if (pr) pr.textContent = prod.price || '';
		if (add) add.setAttribute('data-product-id', String(prod.id || ''));
		if (vw) vw.href = prod.url || '#';
		if (rt) {
			rt.innerHTML = '';
			(routines[state.problem] || routines.pain).forEach(function(line) {
				var li = document.createElement('li');
				li.textContent = line;
				rt.appendChild(li);
			});
		}
		resBox.hidden = false;
	}

	root.querySelectorAll('[data-quiz-pick]').forEach(function(btn) {
		btn.addEventListener('click', function() {
			var k = btn.getAttribute('data-quiz-pick');
			state[k] = btn.getAttribute('data-val');
			if (k === 'problem') showStep(2);
			else if (k === 'duration') showStep(3);
			else showResult();
		});
	});

	root.querySelectorAll('[data-quiz-back]').forEach(function(btn) {
		btn.addEventListener('click', function() {
			showStep(parseInt(btn.getAttribute('data-quiz-back') || '1', 10));
		});
	});

	var retake = document.getElementById('vv-quiz-retake');
	if (retake) retake.addEventListener('click', function() { showStep(1); });
})();
</script>
