<?php
/**
 * Block: momentive/graphic-overlay
 *
 * Child of momentive/layered-graphic. Registration only; the stylesheet,
 * editor script and view.js are registered and loaded by
 * blocks/layered-graphic/block.php, so this file must load after it
 * (see momentive_module_registry()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {
	register_block_type( get_stylesheet_directory() . '/blocks/graphic-overlay/block.json' );
} );
