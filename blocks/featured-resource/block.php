<?php
/**
 * Block: momentive/featured-resource
 *
 * Renders the resource currently pinned in Settings → Featured Content
 * (momentive_get_featured_resource()) as a standard story card.
 *
 * No block-level ACF fields — all configuration lives on the options page so
 * there is one canonical "featured resource" sitewide rather than a per-block
 * setting that could diverge across instances.
 */

if ( ! function_exists( 'momentive_register_featured_resource_block' ) ) {

	add_action( 'init', 'momentive_register_featured_resource_block' );

	function momentive_register_featured_resource_block(): void {
		register_block_type( __DIR__ );
	}
}

// ── Render template ───────────────────────────────────────────────────────────
// Guard: only run the render output when ACF has called this file as a
// renderTemplate (i.e. $block is set). When required by functions.php for
// block registration, $block is not set and we stop here.

if ( ! isset( $block ) ) return;

if ( ! function_exists( 'momentive_get_featured_resource' ) ) return;

$featured_id = momentive_get_featured_resource();

if ( ! $featured_id ) {
	if ( ! empty( $is_preview ) ) {
		$settings_url = admin_url( 'options-general.php?page=momentive-featured-content' );
		echo '<div class="momentive-block-placeholder">'
			. '<strong>Featured Resource</strong>'
			. '<p>No resource is currently pinned. Go to '
			. '<a href="' . esc_url( $settings_url ) . '">Settings → Featured Content</a>'
			. ' to pin one. When nothing is pinned, the most recent "featured"-tagged resource is shown automatically.</p>'
			. '</div>';
	}
	return;
}

// Run a minimal query so story-card.php's the_post()/get_the_ID() context is
// correct. Using post__in ensures we get exactly the right post regardless of
// post type, and no_found_rows skips the COUNT(*) query we don't need.
$featured_query = new WP_Query( [
	'post_type'      => 'any',
	'post_status'    => 'publish',
	'post__in'       => [ $featured_id ],
	'posts_per_page' => 1,
	'no_found_rows'  => true,
] );

if ( ! $featured_query->have_posts() ) return;

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
echo '<div class="featured-resource-block"' . $anchor . '>';

while ( $featured_query->have_posts() ) {
	$featured_query->the_post();
	get_template_part( 'patterns/story-card' );
}

wp_reset_postdata();
echo '</div>';
