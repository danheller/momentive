<?php
/**
 * Wistia Popover Video block — registration and asset enqueue.
 *
 * Enqueues view.js only on pages that contain this block. view.js loads
 * Wistia's player.js (which defines the <wistia-player> web component) on
 * first user interaction rather than on page load; until then the poster is
 * plain markup inside the not-yet-upgraded element.
 */

add_action( 'init', function() {
	register_block_type( get_template_directory() . '/blocks/wistia-popover' );
} );

add_action( 'enqueue_block_assets', function() {
	if ( is_admin() ) return;
	if ( ! momentive_content_has_block( 'momentive/wistia-popover' ) ) return;

	// NOTE: Wistia's player.js is deliberately NOT enqueued here. It is ~600 KB
	// of JS and starts fetching media on load, so view.js injects it on first
	// hover/touch/focus/click instead (see view.js).

	wp_enqueue_style(
		'momentive-wistia-popover',
		get_template_directory_uri() . '/assets/css/wistia-popover.css',
		[],
		wp_get_theme()->get( 'Version' )
	);

	// view.js: lazy-loads Wistia's player.js on user intent and wires
	// .js-video-play buttons to the nearest wistia-player.
	wp_enqueue_script(
		'momentive-wistia-popover-view',
		get_template_directory_uri() . '/blocks/wistia-popover/view.js',
		[],
		wp_get_theme()->get( 'Version' ),
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);
} );
