<?php
add_action( 'init', function (): void {
	register_block_type( __DIR__ );
} );

// Reuse the hubspot-form block's CSS/JS (button-modal handling lives there).
// Same handles and paths as blocks/hubspot-form/block.php, so a page with both
// blocks enqueues them once.
add_action( 'enqueue_block_assets', function (): void {
	if ( is_admin() || ! momentive_content_has_block( 'acf/overview-forms' ) ) return;

	wp_enqueue_style(
		'momentive-hubspot',
		get_template_directory_uri() . '/blocks/hubspot-form/style.css',
		[],
		wp_get_theme()->get( 'Version' )
	);
	wp_enqueue_script(
		'momentive-hubspot',
		get_template_directory_uri() . '/blocks/hubspot-form/hubspot.js',
		[],
		wp_get_theme()->get( 'Version' ),
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);
} );
