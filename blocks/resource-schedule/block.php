<?php
/**
 * Block: momentive/resource-schedule
 *
 * Shows the event schedule (date / time / timezone) for time-sensitive
 * resource types inside a Query Loop. Outputs nothing for post types that
 * carry no schedule data — blog posts, case studies, etc. — so the block
 * can be placed unconditionally in the archive post template.
 *
 * Supported types:
 *   webinar / product-overview → delegates to webinar-schedule.php, which reads
 *                                 the webinar_date / webinar_time_* / webinar_timezone
 *                                 ACF fields shared by both CPTs and renders nothing
 *                                 for on-demand posts (date field is empty or past).
 *   event                      → reserved: will delegate to an event-schedule template
 *                                 once the event_date ACF field group is defined.
 *   everything else            → nothing (the last-updated date is rendered by
 *                                 resource-cta).
 *
 * No ACF fields — driven entirely by get_the_ID() inside the Query Loop.
 */

// ── Registration ──────────────────────────────────────────────────────────────

if ( ! function_exists( 'momentive_register_resource_schedule_block' ) ) {

	add_action( 'init', 'momentive_register_resource_schedule_block' );

	function momentive_register_resource_schedule_block(): void {
		register_block_type( __DIR__ );
	}

	// Enqueue webinar-schedule stylesheet when this block is present on the page.
	add_action( 'enqueue_block_assets', function (): void {
		if ( is_admin() ) return;
		if ( ! momentive_content_has_block( 'momentive/resource-schedule' ) ) return;
		wp_enqueue_style(
			'momentive-webinar-schedule',
			get_template_directory_uri() . '/blocks/webinar-schedule/style.css',
			[],
			filemtime( get_template_directory() . '/blocks/webinar-schedule/style.css' )
		);
	} );
}

// ── Render template ───────────────────────────────────────────────────────────

if ( ! isset( $block ) ) return;

$post_type = get_post_type();

switch ( $post_type ) {

	case 'webinar':
	case 'product-overview':
		// webinar-schedule.php reads get_the_ID() and renders nothing when the
		// post is already on-demand (date empty or in the past).
		get_template_part( 'blocks/webinar-schedule/webinar-schedule' );
		break;

	case 'event':
		// Placeholder for when event_date ACF field group is defined.
		// get_template_part( 'blocks/event-schedule/event-schedule' );
		break;

	default:
		// No schedule for blog posts, case studies, whitepapers, etc. The
		// last-updated date is rendered by resource-cta, not here.
		break;
}
