<?php
/**
 * Consensus interactive demo launcher.
 *
 * Any core/button with the class `js-consensus-demo` and a play.goconsensus.com
 * URL opens that demo in a modal <dialog> instead of navigating (without JS the
 * link simply opens the demo). Replaces the hand-pasted Custom HTML modal.
 *
 * Assets are enqueued only when such a button renders (same render_block
 * approach as the sliders script). CSP: *.goconsensus.com is already allowed
 * in config/profiles/*.php under frame-src.
 */

add_action( 'init', function (): void {
	wp_register_script(
		'momentive-consensus-demo',
		get_template_directory_uri() . '/assets/js/consensus-demo.js',
		[],
		momentive_asset_ver( 'assets/js/consensus-demo.js' ),
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);
	wp_register_style(
		'momentive-consensus-demo',
		get_template_directory_uri() . '/assets/css/consensus-demo.css',
		[],
		momentive_asset_ver( 'assets/css/consensus-demo.css' )
	);
} );

add_filter( 'render_block_core/button', function ( string $html, array $block ): string {
	$class = $block['attrs']['className'] ?? '';
	if ( false !== strpos( $class, 'js-consensus-demo' ) ) {
		wp_enqueue_script( 'momentive-consensus-demo' );
		wp_enqueue_style( 'momentive-consensus-demo' );
	}
	return $html;
}, 10, 2 );

// The pattern's looping preview video lives outside the button, so its styles
// load with the pattern's wrapper class as well.
add_filter( 'render_block_core/group', function ( string $html, array $block ): string {
	$class = $block['attrs']['className'] ?? '';
	if ( false !== strpos( $class, 'consensus-demo-promo' ) ) {
		wp_enqueue_style( 'momentive-consensus-demo' );
	}
	return $html;
}, 10, 2 );
