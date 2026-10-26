<?php
/**
 * Block: momentive/graphic-pill
 *
 * Child of momentive/layered-graphic: a floating pill with an icon (picked
 * from the theme icon system) and a short label. Registration only; styles,
 * editor script and view.js are shared with layered-graphic
 * (see blocks/layered-graphic/block.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {
	register_block_type( get_stylesheet_directory() . '/blocks/graphic-pill/block.json' );
} );
