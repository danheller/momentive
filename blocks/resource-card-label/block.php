<?php
/**
 * Block: momentive/resource-card-label
 *
 * Type-aware top label for resource archive story cards in a Query Loop.
 * Renders the correct badge / label for each post type:
 *
 *   webinar / product-overview → upcoming/on-demand status badge
 *                                 (via webinar-status.php — the same markup
 *                                 that acf/webinar-status uses on single pages)
 *   event                      → "Virtual Event" or "In-Person Event"
 *                                 (via momentive_event_type_label())
 *   press-article              → first category name, unlinked
 *   everything else            → post type singular name
 *                                 (post → "Blog" courtesy of rename-posts-to-blog.php)
 *
 * No ACF fields — entirely driven by get_the_ID() inside the Query Loop.
 */

// ── Registration ──────────────────────────────────────────────────────────────

if ( ! function_exists( 'momentive_register_resource_card_label_block' ) ) {

	add_action( 'init', 'momentive_register_resource_card_label_block' );

	function momentive_register_resource_card_label_block(): void {
		register_block_type( __DIR__ );
	}
}

// ── Render template ───────────────────────────────────────────────────────────

if ( ! isset( $block ) ) return;

$post_id   = get_the_ID();
$post_type = get_post_type( $post_id );

// Delegate entirely to the shared helper in inc/resource-cta.php — it
// produces the same markup for every post type (webinar/product-overview
// status badge, event type label, press-article category, or post-type
// singular name) so the PHP block and the REST field stay in sync.
if ( function_exists( 'momentive_resource_top_label_html' ) ) {
	echo momentive_resource_top_label_html( $post_id ); // already escaped
} else {
	// Safety fallback if the helper isn't loaded yet (shouldn't happen
	// because functions.php requires inc/resource-cta.php before blocks).
	$type_obj = get_post_type_object( $post_type );
	$label    = $type_obj->labels->singular_name ?? '';
	if ( $label ) {
		echo '<p class="top-label wp-block-paragraph">' . esc_html( $label ) . '</p>';
	}
}
