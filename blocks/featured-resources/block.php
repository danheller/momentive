<?php
/**
 * Block: momentive/featured-resources
 *
 * The resources pinned in Settings → Featured Content (inc/featured-resource.php),
 * in the order set there, rendered as story cards: one large lead card plus two
 * compact cards (see featured-resources.css). Slot 1 is the same resource the
 * Resources archive features. Replaces momentive/latest-resources, which was
 * unused once the homepage switched to featured content.
 *
 * Selection is NOT a block field — one canonical list lives on the options
 * page so every instance (and the archive) agrees. Empty slots are filled from
 * the "featured" tag (in momentive_get_featured_resources()), and optionally
 * from the newest resources so the layout never ends up short.
 *
 * The heading is deliberately NOT a field — put a native Heading block above
 * this one.
 */

if ( ! function_exists( 'momentive_register_featured_resources_block' ) ) {

	add_action( 'init', 'momentive_register_featured_resources_block' );

	function momentive_register_featured_resources_block(): void {
		register_block_type( __DIR__ );

		wp_register_style(
			'momentive-featured-resources',
			get_template_directory_uri() . '/blocks/featured-resources/featured-resources.css',
			[],
			filemtime( get_template_directory() . '/blocks/featured-resources/featured-resources.css' )
		);
	}

	add_action( 'enqueue_block_assets', function (): void {
		if ( is_admin() ) {
			return;
		}
		// momentive_content_has_block() also sees synced patterns; the homepage
		// is a page, so this covers it. It only inspects singular post content,
		// so archive templates that include the block are checked explicitly.
		$on_singular = momentive_content_has_block( 'momentive/featured-resources' );
		$on_archive  = is_post_type_archive( 'solutions' );
		if ( $on_singular || $on_archive ) {
			wp_enqueue_style( 'momentive-featured-resources' );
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

if ( ! function_exists( 'momentive_get_featured_resources' ) ) {
	return;
}

$max = 3;
$ids = momentive_get_featured_resources( $max );

// Optional top-up with the newest resources (default on) so the 1+2 layout is
// never short. get_field() returns null before the field has ever been saved.
$fill = get_field( 'fill_with_latest' );
if ( count( $ids ) < $max && ( null === $fill || $fill ) && function_exists( 'momentive_query_latest_resources' ) ) {
	$latest = momentive_query_latest_resources( [
		'count'   => $max,
		'exclude' => array_merge( $ids, ! empty( $post_id ) && is_numeric( $post_id ) ? [ (int) $post_id ] : [] ),
	] );
	foreach ( $latest->posts as $latest_post ) {
		if ( count( $ids ) >= $max ) {
			break;
		}
		$ids[] = (int) $latest_post->ID;
	}
}

$query = $ids
	? new WP_Query( [
		'post_type'           => 'any',
		'post_status'         => 'publish',
		'post__in'            => $ids,
		'orderby'             => 'post__in', // keep the editor's order — never date
		'posts_per_page'      => count( $ids ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	] )
	: null;

if ( ! $query || ! $query->have_posts() ) {
	if ( ! empty( $is_preview ) ) {
		$settings_url = admin_url( 'options-general.php?page=momentive-featured-content' );
		echo '<div class="momentive-block-placeholder"><strong>Featured Resources</strong><p>No featured resources yet. Pick some in <a href="' . esc_url( $settings_url ) . '">Settings → Featured Content</a>.</p></div>';
	}
	return; // Front end: render nothing rather than an empty grid.
}

// Webinar / product-overview cards render the schedule (date/time) via
// webinar-schedule's stylesheet, which otherwise only loads on their own
// singulars/archives. Enqueue it when either type is in this result set.
if ( array_intersect( [ 'webinar', 'product-overview' ], wp_list_pluck( $query->posts, 'post_type' ) ) ) {
	wp_enqueue_style( 'momentive-webinar-schedule' );
}

// The 1-large + 2-compact layout only makes sense with all three cards;
// fewer fall back to a plain equal-width row (see the CSS).
$total              = count( $query->posts );
$anchor             = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
$wrapper_attributes = get_block_wrapper_attributes( [
	'class' => 'featured-resources' . ( $total >= $max ? ' featured-resources--lead' : '' ),
	'style' => '--featured-resources-cols:' . (int) $total,
] );
?>
<div <?php echo $wrapper_attributes; echo $anchor; ?>>
	<?php // Below 782px the grid becomes a swipeable carousel (.mobile-slider,
	      // momentive.scss 2.5). ?>
	<ul class="featured-resources__grid mobile-slider" role="list">
		<?php
		while ( $query->have_posts() ) :
			$query->the_post();
			?>
			<li class="featured-resources__item">
				<?php
				// story-card.php's default per-post-type top label (webinar status
				// badge / press-article category / post type label) is what a
				// mixed-type grid wants — no override passed.
				get_template_part( 'patterns/story-card', null, [ 'inline_label' => true ] );
				?>
			</li>
		<?php
		endwhile;
		wp_reset_postdata();
		?>
	</ul>
</div>
