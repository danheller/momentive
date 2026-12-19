<?php
add_action( 'init', function() {
	register_block_type( get_template_directory() . '/blocks/webinar-schedule' );

	// Registered (not enqueued) here so other blocks that render webinar /
	// product-overview cards — e.g. momentive/featured-resources — can enqueue
	// it by handle at render time.
	wp_register_style(
		'momentive-webinar-schedule',
		get_template_directory_uri() . '/blocks/webinar-schedule/style.css',
		[],
		wp_get_theme()->get( 'Version' )
	);
} );

add_action( 'enqueue_block_assets', function() {
	$on_singular_with_block = momentive_content_has_block( 'acf/webinar-schedule' );
	$on_webinar_archive    = is_post_type_archive( 'webinar' );
	$on_overview_archive   = is_post_type_archive( 'product-overview' );
	$on_resources_page     = is_page( 'resources' );

	if ( ! $on_singular_with_block && ! $on_webinar_archive && ! $on_overview_archive && ! $on_resources_page ) {
		return;
	}

	wp_enqueue_style( 'momentive-webinar-schedule' );
} );
