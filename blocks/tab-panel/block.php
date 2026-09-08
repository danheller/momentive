<?php
/**
 * Block: momentive/tab-panel
 *
 * Inner panel for the momentive/tabs block. Uses a PHP render callback so
 * that icon registration (momentive_use_icon) can run at render time —
 * the icon slug is known only from block attributes, not ahead of time.
 *
 * save() returns null (see editor.js); the serialised block comment in
 * post_content carries the attributes and the InnerBlocks HTML as $content.
 *
 * Front-end output: a <div class="momentive-tab-panel" data-label="…"
 * data-icon="…"> wrapper. The .momentive-tabs tabs.js reads these data
 * attributes to build the tab nav.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function (): void {

	$dir = get_stylesheet_directory() . '/blocks/tab-panel';
	$uri = get_stylesheet_directory_uri() . '/blocks/tab-panel';

	// Editor script. Registered with the same icon-picker dependency as
	// tabs/editor.js so the IconPicker component is available.
	wp_register_script(
		'momentive-tab-panel-editor',
		$uri . '/editor.js',
		[
			'wp-blocks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wp-i18n',
			'momentive-icon-picker',
		],
		filemtime( $dir . '/editor.js' ),
		true
	);

	register_block_type( $dir, [
		'editor_script'   => 'momentive-tab-panel-editor',
		'style'           => 'momentive-tabs', // shares the tabs stylesheet
		'render_callback' => function ( array $attributes, string $content ): string {
			$label = sanitize_text_field( $attributes['label'] ?? '' );
			$icon  = sanitize_key( $attributes['icon'] ?? '' );

			// Register the icon symbol so it appears in the page sprite.
			if ( $icon && function_exists( 'momentive_use_icon' ) ) {
				momentive_use_icon( $icon );
			}

			$wrapper_attributes = get_block_wrapper_attributes( [
				'class'      => 'momentive-tab-panel',
				'data-label' => $label,
				'data-icon'  => $icon,
			] );

			// No `hidden` attribute here — all panels render visible.
			// tabs.js adds `hidden` to non-active panels after building the nav,
			// so without JS all panels are accessible (stacked).
			return sprintf( '<div %s>%s</div>', $wrapper_attributes, $content );
		},
	] );
} );
