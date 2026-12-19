<?php
/**
 * Block: momentive/infographic-preview
 *
 * One upload, two presentations. The editor uploads only the full infographic;
 * the block shows a top-cropped, faded preview (a smaller derived file, made on
 * demand by momentive_image_size()) with a real button, and opens the full image
 * in a native <dialog> lightbox or a new tab. Replaces the "two hand-made images
 * linked to each other" approach, which drifted whenever the infographic changed
 * and baked the button into a bitmap.
 *
 * Dynamic (render.php); there is no stored markup, so nothing can fall out of
 * sync. No build step. Without JS the preview is a plain link to the full image.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_template_directory() . '/blocks/infographic-preview';
	$uri = get_template_directory_uri() . '/blocks/infographic-preview';

	wp_register_style(
		'momentive-infographic-preview',
		$uri . '/infographic-preview.css',
		[],
		filemtime( $dir . '/infographic-preview.css' )
	);

	wp_register_script(
		'momentive-infographic-preview',
		$uri . '/infographic-preview.js',
		[],
		filemtime( $dir . '/infographic-preview.js' ),
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);

	wp_register_script(
		'momentive-infographic-preview-editor',
		$uri . '/editor.js',
		[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ],
		filemtime( $dir . '/editor.js' ),
		true
	);

	register_block_type( $dir . '/block.json' );
} );

// The lightbox script only loads on pages that use the block.
add_action( 'enqueue_block_assets', function (): void {
	if ( is_admin() ) {
		return;
	}
	if ( momentive_content_has_block( 'momentive/infographic-preview' ) ) {
		wp_enqueue_script( 'momentive-infographic-preview' );
	}
} );
