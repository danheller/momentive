<?php
/**
 * Block: momentive/layered-graphic  (+ child blocks momentive/graphic-overlay
 * and momentive/graphic-meter, which share this folder's CSS and view.js).
 *
 * A base photo/screenshot with overlay cards built from real HTML instead of a
 * pre-composed bitmap with baked-in shadows and text. Shadows are box-shadow,
 * text is live DOM text, numbers can count up, and layers can move at different
 * speeds on scroll. Everything scales with the graphic's own width via
 * container query units (cqw), so overlays stay in proportion in any column.
 *
 * No build step. Parent/child blocks are dynamic (render.php) and save() only
 * serialises InnerBlocks, so there is no stored markup to fall out of sync.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_stylesheet_directory() . '/blocks/layered-graphic';
	$uri = get_stylesheet_directory_uri() . '/blocks/layered-graphic';

	// Shared stylesheet: parent, overlay, meter and the paragraph block styles.
	wp_register_style(
		'momentive-layered-graphic',
		get_stylesheet_directory_uri() . '/assets/css/layered-graphic.css',
		[],
		filemtime( get_template_directory() . '/assets/css/layered-graphic.css')
	);

	wp_register_style(
		'momentive-layered-graphic-editor',
		$uri . '/editor.css',
		[ 'momentive-layered-graphic' ],
		filemtime( $dir . '/editor.css' )
	);

	// Front-end behaviour: entrance, count-up, parallax. Enqueued conditionally.
	wp_register_script(
		'momentive-layered-graphic',
		$uri . '/layered-graphic.js',
		[ 'site-utils' ], // SiteUtils.createCountUp (shared count-up)
		filemtime( $dir . '/layered-graphic.js' ),
		true
	);

	// Editor UI for all three blocks lives in one script (they only make sense
	// together), same dependency list as the other plain-JS blocks.
	wp_register_script(
		'momentive-layered-graphic-editor',
		$uri . '/editor.js',
		[
			'wp-blocks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wp-server-side-render',
			'wp-i18n',
			'momentive-icon-picker', // window.momentive.IconPicker + window.momentiveIcons, for graphic-pill
		],
		filemtime( $dir . '/editor.js' ),
		true
	);

	register_block_type( $dir . '/block.json' );

	// Paragraph styles that only have a visual effect inside a graphic overlay
	// (scoped in the CSS), used to build stat cards without a custom stat block.
	$styles = [
		'graphic-stat'   => __( 'Graphic: big number', 'momentive' ),
		'graphic-badge'  => __( 'Graphic: badge', 'momentive' ),
		'graphic-label'  => __( 'Graphic: small label', 'momentive' ),
		'graphic-button' => __( 'Graphic: fake button', 'momentive' ),
	];
	foreach ( $styles as $name => $label ) {
		register_block_style( 'core/paragraph', [
			'name'  => $name,
			'label' => $label,
		] );
	}
} );

// The front-end script only loads on pages that use the block. (The stylesheet
// is attached through block.json `style`, which WordPress already loads
// per-block, in the editor too.)
add_action( 'enqueue_block_assets', function (): void {
	if ( is_admin() ) {
		return;
	}
	if ( momentive_content_has_block( 'momentive/layered-graphic' ) ) {
		wp_enqueue_script( 'momentive-layered-graphic' );
	}
} );
