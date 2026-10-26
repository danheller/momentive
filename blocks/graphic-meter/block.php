<?php
/**
 * Block: momentive/graphic-meter
 *
 * Registration only; assets are shared with momentive/layered-graphic
 * (see blocks/layered-graphic/block.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {
	register_block_type( get_stylesheet_directory() . '/blocks/graphic-meter/block.json' );
} );
