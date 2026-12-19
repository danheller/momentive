<?php
/**
 * Star Rating block registration
 * blocks/star-rating/block.php
 *
 * JS-registered (no build step) with a dynamic PHP render. Pure CSS fill:
 * a star-shaped mask over a track, with a child clipped to rating/max.
 * Style loads only on pages that render the block (block `style` handle).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_template_directory() . '/blocks/star-rating';
	$uri = get_template_directory_uri() . '/blocks/star-rating';

	wp_register_script(
		'momentive-star-rating-editor',
		$uri . '/editor.js',
		[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ],
		filemtime( $dir . '/editor.js' ),
		true
	);

	wp_register_style(
		'momentive-star-rating',
		$uri . '/star-rating.css',
		[],
		filemtime( $dir . '/star-rating.css' )
	);

	register_block_type( $dir . '/block.json', [
		'editor_script'   => 'momentive-star-rating-editor',
		'style'           => 'momentive-star-rating',
		'editor_style'    => 'momentive-star-rating',
		'render_callback' => function ( array $attributes, string $content, WP_Block $block ) use ( $dir ): string {
			ob_start();
			include $dir . '/render.php';
			return (string) ob_get_clean();
		},
	] );
} );
