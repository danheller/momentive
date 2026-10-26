<?php
/**
 * Block: momentive/resource-cta
 *
 * Post-type-aware CTA link for resource archive story cards.
 * Replaces the generic `wp:read-more {"content":"Read more"}` block in the
 * resources archive Query Loop post template.
 *
 * CTA rules (via momentive_resource_cta_config() in inc/resource-cta.php):
 *   upcoming webinar / product-overview  → "Register now"
 *   on-demand webinar / product-overview → "Watch now" → recording URL
 *   video                                → "Watch now"
 *   event                                → "Learn more"
 *   guide                                → "Get the guide"
 *   toolkit / infographic                → "Download now"
 *   interactive-tool                     → "Get started"
 *   everything else                      → "Read more"
 *
 * No ACF fields — driven entirely by get_the_ID() inside the Query Loop.
 */

// ── Registration ──────────────────────────────────────────────────────────────

if ( ! function_exists( 'momentive_register_resource_cta_block' ) ) {

	add_action( 'init', 'momentive_register_resource_cta_block' );

	function momentive_register_resource_cta_block(): void {
		register_block_type( __DIR__ );
	}
}

// ── Render template ───────────────────────────────────────────────────────────

if ( ! isset( $block ) ) return;

$post_id = get_the_ID();
if ( ! $post_id ) return;

if ( ! function_exists( 'momentive_resource_cta_html' ) ) return;

// Include the screen-reader title suffix so assistive tech can tell apart
// repeated "Register now" / "Read more" links on the page.
echo momentive_resource_cta_html( $post_id, get_the_title( $post_id ) );

// Publication date: shown for evergreen content (blog posts, case studies,
// whitepapers, …). Suppressed for time-sensitive types — webinars and
// product-overviews show a schedule via resource-schedule instead, and
// events' publication date is not meaningful as "when is this event".
// This lets the wp:post-date block be removed from the Query Loop template;
// resource-cta owns both the CTA and the date slot.
$post_type    = get_post_type( $post_id );
$time_sensitive = in_array( $post_type, [ 'webinar', 'product-overview', 'event' ], true );

if ( ! $time_sensitive ) {
	printf(
		'<div class="wp-block-post-date"><time datetime="%s">%s</time></div>',
		esc_attr( (string) get_the_date( 'c', $post_id ) ),
		esc_html( (string) get_the_date( 'F j, Y', $post_id ) )
	);
}
