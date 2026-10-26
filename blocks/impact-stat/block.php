<?php
/**
 * Impact Stat block registration.
 *
 * Registers the momentive/impact-stat block.
 * Source: blocks/impact-stat/src/
 * Built output: blocks/build/impact-stat/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the momentive/impact-stat block.
 */
function momentive_register_impact_stat_block(): void {
	register_block_type( __DIR__ );
}
add_action( 'init', 'momentive_register_impact_stat_block' );

/**
 * Sidebar-only styles for the Accent Color palette ("No line" swatch).
 *
 * These can't live in the block's `editorStyle` (editor.scss): with apiVersion 3
 * that stylesheet loads inside the editor canvas iframe, but the Inspector
 * sidebar lives in the parent admin document, so the rules never reach it.
 * Attached to `wp-components` (loaded in the parent document) instead.
 * No build step needed — edit here directly.
 */
function momentive_impact_stat_sidebar_styles(): void {
	$css = <<<'CSS'
.components-circular-option-picker button[aria-label="No line"] {
	background:
		linear-gradient( to top right, transparent calc( 50% - 1px ), #d63638 calc( 50% - 1px ), #d63638 calc( 50% + 1px ), transparent calc( 50% + 1px ) ),
		#fff !important;
	box-shadow: inset 0 0 0 1px rgba( 0, 0, 0, 0.2 );
}
.components-circular-option-picker__option-wrapper:has( button[aria-label="No line"] ) > svg {
	fill: #1e1e1e;
	color: #1e1e1e;
}
CSS;
	wp_add_inline_style( 'wp-components', $css );
}
add_action( 'enqueue_block_editor_assets', 'momentive_impact_stat_sidebar_styles' );
