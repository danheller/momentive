<?php
/**
 * Block: momentive/modal-card
 *
 * A feature card that opens its detail in a modal (desktop) or a bottom sheet
 * with a drag handle and swipe-to-dismiss (phones). The card face is attributes
 * (eyebrow, two-weight headline, product image); the modal body is ordinary
 * InnerBlocks (paragraph, list, buttons...), so editors can change it with
 * native blocks. Layout of several cards is native: put them in a Group with a
 * grid layout and the class `mc-grid` (2 columns, 1 on phones).
 *
 * Dynamic (render.php); save() only serialises InnerBlocks. No build step.
 * One shared <dialog> per page, built by modal-card.js on first open.
 * Deep link: give a card an HTML anchor and `#anchor` opens it on load.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_template_directory() . '/blocks/modal-card';
	$uri = get_template_directory_uri() . '/blocks/modal-card';

	wp_register_style(
		'momentive-modal-card',
		$uri . '/modal-card.css',
		[],
		filemtime( $dir . '/modal-card.css' )
	);

	wp_register_script(
		'momentive-modal-card',
		$uri . '/modal-card.js',
		[],
		filemtime( $dir . '/modal-card.js' ),
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);

	wp_register_script(
		'momentive-modal-card-editor',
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
	if ( momentive_content_has_block( 'momentive/modal-card' ) ) {
		wp_enqueue_script( 'momentive-modal-card' );
	}
} );
