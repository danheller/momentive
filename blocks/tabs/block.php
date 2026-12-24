<?php
/**
 * Block: momentive/tabs
 *
 * Outer container for a tabbed-content layout. Uses static save() so the
 * wrapper HTML is serialised into post_content; inner Tab Panel blocks
 * (momentive/tab-panel) handle their own PHP render for icon registration.
 *
 * Front-end JS (tabs.js) builds the <nav> tab bar from data-label / data-icon
 * attributes on each .momentive-tab-panel child and manages show/hide.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_stylesheet_directory() . '/blocks/tabs';
	$uri = get_stylesheet_directory_uri() . '/blocks/tabs';

	// Editor script — depends on icon-picker so IconPicker is available.
	wp_register_script(
		'momentive-tabs-editor',
		$uri . '/editor.js',
		[
			'wp-blocks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wp-data',
			'wp-i18n',
			'momentive-icon-picker',
		],
		filemtime( $dir . '/editor.js' ),
		true
	);

	// Front-end script — tab switching, ARIA, deep-linking.
	wp_register_script(
		'momentive-tabs',
		$uri . '/tabs.js',
		[],
		filemtime( $dir . '/tabs.js' ),
		true
	);

	// Stylesheet — shared by tabs container and tab-panel; enqueued by both
	// block registrations so only one copy loads regardless of order.
	wp_register_style(
		'momentive-tabs',
		get_template_directory_uri() . '/assets/css/tabs.css',
		[],
		filemtime( get_template_directory() . '/assets/css/tabs.css' )
	);

	register_block_type( $dir, [
		'editor_script' => 'momentive-tabs-editor',
		'style'         => 'momentive-tabs',
	] );
} );

// Conditionally enqueue the front-end script when the block is present.
add_action( 'enqueue_block_assets', function (): void {
	if ( is_admin() ) {
		return;
	}
	if ( momentive_content_has_block( 'momentive/tabs' ) ) {
		wp_enqueue_script( 'momentive-tabs' );
		wp_enqueue_style( 'momentive-tabs' );
	}
} );
