<?php
/**
 * Trim <head> output the site doesn't use.
 *
 * None of this changes how a page looks or behaves; it removes bytes and
 * discovery tags nothing reads. Always on, like defer-styles.
 *
 * Emoji: modern browsers render emoji natively, so WordPress's emoji detection
 * script and its image-sizing stylesheet are only useful for very old browsers
 * (they swap emoji for Twemoji images). Emoji used in post content keep working.
 */

add_action( 'init', function (): void {

	// Emoji detection script + styles (front end), and the admin/feed/email variants.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

	// Discovery links nothing on this site uses.
	remove_action( 'wp_head', 'rsd_link' );                         // Really Simple Discovery (XML-RPC clients)
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );         // <link rel="shortlink">
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );    // oEmbed JSON + XML alternates
	remove_action( 'wp_head', 'feed_links_extra', 3 );              // comments / category feeds (comments are disabled)
	// feed_links (the main posts feed) and rest_output_link_wp_head (REST API
	// discovery) are deliberately kept.
} );

// Megamenu panels are in the DOM on every page but hidden until hovered. Core's
// image-priority logic treats the first images in document order as above the
// fold, so the first panel images get fetchpriority="high" and no lazy-loading,
// and the browser downloads them at top priority during page load (the "Why
// Momentive" panel's iq-orbit.webp was the page's only high-priority image).
// Mark every image inside a panel lazy/low so none of it competes with the hero.
// Done as a render filter because the panels live in template parts saved in the
// database, not in the theme files.
add_filter( 'render_block_momentive/megamenu-panel', function ( string $html ): string {
	if ( '' === $html || false === strpos( $html, '<img' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'img' ) ) {
		$tags->set_attribute( 'loading', 'lazy' );
		$tags->set_attribute( 'fetchpriority', 'low' );
		$tags->set_attribute( 'decoding', 'async' );
	}
	return $tags->get_updated_html();
} );

// Homepage only: core gives fetchpriority="high" to the first sizeable <img> it
// sees, on the assumption that it's the hero. The homepage hero is a <video> plus
// text, so the "first image" is actually member-management-features.webp, far
// below the fold, and it was being fetched eagerly at top priority. Drop the
// priority and lazy-load it. If the hero ever becomes an image, remove this.
add_filter( 'wp_get_loading_optimization_attributes', function ( array $attrs, string $tag_name, array $attr ): array {
	if ( 'img' !== $tag_name || ! is_front_page() ) {
		return $attrs;
	}
	// Only touch the value core chose on its own, never one set explicitly in markup.
	if ( 'high' === ( $attrs['fetchpriority'] ?? '' ) && empty( $attr['fetchpriority'] ) ) {
		unset( $attrs['fetchpriority'] );
		$attrs['loading'] = 'lazy';
	}
	return $attrs;
}, 10, 3 );

// Homepage hero video: the poster image is the LCP resource, but <video> has no
// fetchpriority attribute and the poster isn't preload-scanned at high priority.
// Preload it explicitly. Done from a render filter so the URL comes from whatever
// poster the editor set on the first video block (no hardcoded URL), and nothing
// in the block markup has to change (adding attributes via "Edit as HTML" makes
// the block invalid in the editor). Block templates render before wp_head(), so
// the hook added here still prints in the head.
add_filter( 'render_block_core/video', function ( string $html ): string {
	static $done = false;
	if ( $done || ! is_front_page() || false === strpos( $html, 'poster=' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( 'video' ) ) {
		return $html;
	}
	$poster = $tags->get_attribute( 'poster' );
	if ( ! is_string( $poster ) || '' === $poster ) {
		return $html;
	}
	$done = true;
	add_action( 'wp_head', function () use ( $poster ): void {
		printf(
			'<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n",
			esc_url( $poster )
		);
	}, 3 );
	return $html;
} );

// The comments feed <link> is printed by feed_links() (not feed_links_extra), and
// comments are disabled site-wide, so hide just that one. The main posts feed stays.
add_filter( 'feed_links_show_comments_feed', '__return_false' );

// The emoji DNS prefetch hint is added through a filter, not an action.
add_filter( 'emoji_svg_url', '__return_false' );
