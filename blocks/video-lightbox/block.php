<?php
/**
 * Block: momentive/video-lightbox
 *
 * A YouTube "facade" card: a thumbnail with a play button, plus whatever blocks
 * the editor puts beside it (eyebrow, heading, description are plain InnerBlocks).
 * Clicking the thumbnail opens the video in a native <dialog> lightbox; the
 * iframe is only created on click, so a page of ten videos loads zero YouTube
 * iframes up front. Without JS the thumbnail is a normal link to YouTube.
 *
 * Dynamic (render.php); save() only serialises InnerBlocks. No build step.
 * Deliberately separate from momentive/wistia-popover, which is Wistia-only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extract an 11-character YouTube video ID from a watch / youtu.be / embed /
 * shorts URL, or return '' when there isn't one. Lives here (not in render.php)
 * because render.php runs once per block instance and named functions declared
 * in it would redeclare.
 */
if ( ! function_exists( 'momentive_video_lightbox_youtube_id' ) ) {
	function momentive_video_lightbox_youtube_id( string $url ): string {
		if ( preg_match( '#(?:youtu\.be/|[?&]v=|/embed/|/shorts/)([A-Za-z0-9_-]{11})#', $url, $m ) ) {
			return $m[1];
		}
		return '';
	}
}

add_action( 'init', function (): void {

	$dir = get_template_directory() . '/blocks/video-lightbox';
	$uri = get_template_directory_uri() . '/blocks/video-lightbox';

	wp_register_style(
		'momentive-video-lightbox',
		$uri . '/video-lightbox.css',
		[],
		filemtime( $dir . '/video-lightbox.css' )
	);

	wp_register_script(
		'momentive-video-lightbox',
		$uri . '/video-lightbox.js',
		[],
		filemtime( $dir . '/video-lightbox.js' ),
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);

	wp_register_script(
		'momentive-video-lightbox-editor',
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
	if ( momentive_content_has_block( 'momentive/video-lightbox' ) ) {
		wp_enqueue_script( 'momentive-video-lightbox' );
	}
} );
