<?php
/**
 * Block: momentive/latest-resources
 *
 * Newest resources across every resource post type (see
 * momentive_get_resource_post_types(), inc/resources.php), rendered
 * server-side as story cards. Solution-agnostic counterpart to
 * momentive/solution-resources — built for the homepage "Recent news"
 * section, usable anywhere.
 *
 * Query logic lives in momentive_query_latest_resources() (inc/resources.php),
 * which shares its Archive Visibility meta_query with the
 * /momentive/v1/resources REST route so hidden posts stay hidden everywhere.
 *
 * The heading is deliberately NOT a field — put a native Heading block above
 * this one. The filter_post_types checkbox choices are populated by the
 * acf/load_field/name=filter_post_types filter in solution-resources/block.php
 * (keyed on field name, so this block's field of the same name gets them too).
 */

if ( ! function_exists( 'momentive_register_latest_resources_block' ) ) {

	add_action( 'init', 'momentive_register_latest_resources_block' );

	function momentive_register_latest_resources_block(): void {
		register_block_type( __DIR__ );

		wp_register_style(
			'momentive-latest-resources',
			get_template_directory_uri() . '/blocks/latest-resources/latest-resources.css',
			[],
			filemtime( get_template_directory() . '/blocks/latest-resources/latest-resources.css' )
		);
	}

	add_action( 'enqueue_block_assets', function (): void {
		if ( is_admin() ) {
			return;
		}
		// Singular/front page only; momentive_content_has_block() also sees
		// synced patterns. Homepage is a page, so this covers it.
		if ( momentive_content_has_block( 'momentive/latest-resources' ) ) {
			wp_enqueue_style( 'momentive-latest-resources' );
		}
	} );
}

/**
 * Render callback (ACF renderTemplate target).
 *
 * @param array  $block      Block settings and attributes.
 * @param string $content    Block inner content (unused).
 * @param bool   $is_preview True during AJAX editor preview.
 * @param int    $post_id    The post ID this block is rendering on.
 */

if ( ! isset( $block ) ) {
	return;
}

$count = (int) get_field( 'count' );
$count = $count > 0 ? $count : 3;

$post_types = get_field( 'filter_post_types' );
$post_types = is_array( $post_types ) ? $post_types : [];

$category = (int) get_field( 'filter_category' );

// Don't list the page the block sits on (matters when used on a resource
// singular). Use ACF's $post_id, not get_the_ID() — see FSE gotcha in
// solution-resources/block.php.
$exclude = ! empty( $post_id ) && is_numeric( $post_id ) ? [ (int) $post_id ] : [];

$query = momentive_query_latest_resources( [
	'count'      => $count,
	'post_types' => $post_types,
	'category'   => $category,
	'exclude'    => $exclude,
] );

if ( ! $query->have_posts() ) {
	if ( ! empty( $is_preview ) ) {
		echo '<div class="momentive-block-placeholder"><strong>Latest Resources</strong><p>No published resources match these filters yet.</p></div>';
	}
	return; // Front end: render nothing rather than an empty grid.
}

// Webinar / product-overview cards render the schedule (date/time) via
// webinar-schedule's stylesheet, which otherwise only loads on their own
// singulars/archives. Enqueue it when either type is in this result set.
$has_schedule_type = (bool) array_intersect(
	[ 'webinar', 'product-overview' ],
	wp_list_pluck( $query->posts, 'post_type' )
);
if ( $has_schedule_type ) {
	wp_enqueue_style( 'momentive-webinar-schedule' );
}

// Slider mode — same Splide hookup as solution-resources (.resources-slider
// in assets/js/sliders.js).
$as_slider = (bool) get_field( 'as_slider' );
if ( $as_slider && ! is_admin() ) {
	wp_enqueue_script( 'sliders' );
}

$anchor             = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
$wrapper_attributes = get_block_wrapper_attributes( [
	'class' => 'latest-resources' . ( $as_slider ? ' resources-slider' : '' ),
] );
?>
<div <?php echo $wrapper_attributes; echo $anchor; ?>>
	<?php if ( $as_slider ) : ?>
	<div class="latest-resources__track">
	<?php endif; ?>
	<?php // Below 782px the grid becomes a swipeable carousel (.mobile-slider,
	      // momentive.scss 2.5). Skipped in Splide slider mode, which brings
	      // its own track and pagination. ?>
	<ul class="latest-resources__grid<?php echo $as_slider ? '' : ' mobile-slider'; ?>" role="list">
		<?php
		while ( $query->have_posts() ) :
			$query->the_post();
			?>
			<li class="latest-resources__item">
				<?php
				// story-card.php's default per-post-type top label (webinar
				// status badge / press-article category / post type label)
				// is what a mixed-type grid wants — no override passed.
				get_template_part( 'patterns/story-card', null, [ 'inline_label' => true ] );
				?>
			</li>
		<?php
		endwhile;
		wp_reset_postdata();
		?>
	</ul>
	<?php if ( $as_slider ) : ?>
	</div><!-- .latest-resources__track -->
	<?php endif; ?>
</div>
