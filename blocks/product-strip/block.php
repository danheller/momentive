<?php
/**
 * Block: momentive/product-strip (+ child momentive/product-strip-item, which
 * shares this folder's CSS, view script and editor script).
 *
 * A tilted, slowly drifting row of product screenshots. Clicking a slide opens
 * a lightbox with the enlarged screen beside its kicker, title and bullets.
 * Dynamic (render.php); save() only serialises InnerBlocks, so there is no
 * stored markup to fall out of sync. No build step.
 *
 * The child block's block.php only calls register_block_type, so the module
 * registry must list this file first.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_stylesheet_directory() . '/blocks/product-strip';
	$uri = get_stylesheet_directory_uri() . '/blocks/product-strip';
	
	wp_register_style(
		'momentive-product-strip',
		get_template_directory_uri() . '/assets/css/product-strip.css',
		[],
		filemtime( get_template_directory() . '/assets/css/product-strip.css' )
	);

	wp_register_script(
		'momentive-product-strip',
		$uri . '/product-strip.js',
		[],
		filemtime( $dir . '/product-strip.js' ),
		true
	);

	wp_register_script(
		'momentive-product-strip-editor',
		$uri . '/editor.js',
		[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ],
		filemtime( $dir . '/editor.js' ),
		true
	);

	register_block_type( $dir . '/block.json' );
} );

// Front-end behaviour only loads on pages that use the block.
add_action( 'enqueue_block_assets', function (): void {
	if ( is_admin() ) {
		return;
	}
	if ( momentive_content_has_block( 'momentive/product-strip' ) ) {
		wp_enqueue_script( 'momentive-product-strip' );
	}
} );
