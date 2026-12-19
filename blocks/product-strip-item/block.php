<?php
/**
 * Block: momentive/product-strip-item — child of momentive/product-strip.
 * Assets (CSS, view script, editor script) are registered by
 * blocks/product-strip/block.php, which must load first.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {
	register_block_type( get_stylesheet_directory() . '/blocks/product-strip-item/block.json' );
} );
