<?php
/**
 * Defer non-critical stylesheets (preload + swap-to-stylesheet-on-load).
 *
 * Several stylesheets are already conditionally enqueued — momentive-testimonial,
 * momentive-solutions, momentive-gate, etc. only load on pages that use the
 * matching block/CPT. But on the pages where they DO load, they're still
 * render-blocking, even though the blocks they style (testimonial cards,
 * solution sliders, the gated whitepaper layout) are rarely in the first
 * viewport of content.
 *
 * Rather than hand-rolling a wp_head() output per file (hardcoding one URL,
 * bypassing WP's dependency/versioning system), this rewrites the <link> tag
 * WordPress already prints for specific registered handles into the standard
 * preload/onload pattern. The existing wp_register_style()/wp_enqueue_style()
 * calls at each call site are untouched — same versioning, same
 * momentive_content_has_block() conditionals — this just changes how the tag
 * is printed once WP decides to print it.
 *
 * To defer another stylesheet: add its handle to the array below. No change
 * needed at the call site.
 */

/**
 * Raise WordPress's inline-styles budget.
 *
 * In a block theme, WP prints small block stylesheets inline in the <head>
 * instead of as separate <link> requests, but only until their combined size
 * hits this limit (default 20,000 bytes, smallest first). Each file that stays
 * a <link> costs a render-blocking request, so raising the budget lets more of
 * the small sheets (core navigation, social-links, and any block stylesheet
 * WordPress has path data for) go inline.
 *
 * Trade-off: inlined CSS is re-sent with every HTML response instead of cached
 * once, so keep this modest. Only stylesheets that carry 'path' data are
 * eligible; momentive.css and other theme sheets registered without it stay as
 * <link> tags regardless of this number.
 *
 * Tune by watching how many <link rel="stylesheet"> tags remain in the head.
 */
add_filter( 'styles_inline_size_limit', function (): int {
	return 40000;
} );

add_filter( 'style_loader_tag', function ( string $html, string $handle, string $href, string $media ): string {

	// Never rewrite in wp-admin, AJAX, or REST contexts — this covers the
	// block editor (including ACF block preview via the block-renderer REST
	// endpoint and the iframed post/site editor), where styles need to apply
	// synchronously for an accurate preview.
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $html;
	}

	// Homepage logo marquee: in the first view on desktop, but pushed below the
	// fold by the stacked hero on mobile. Print the sheet twice with media queries
	// so it blocks rendering only where it's visible: a <link> whose media query
	// doesn't match doesn't block, and the preload/swap copy covers narrow screens.
	// 782px matches the theme's mobile breakpoint (see .mobile-slider).
	if ( 'momentive-client-marquee' === $handle && is_front_page() ) {
		$href_esc = esc_url( $href );
		return sprintf(
			'<link rel="stylesheet" id="%1$s-css" href="%2$s" media="(min-width: 782px)" />' .
			'<link rel="preload" as="style" id="%1$s-mobile-css" href="%2$s" media="(max-width: 781px)" onload="this.onload=null;this.rel=\'stylesheet\'" />' .
			'<noscript><link rel="stylesheet" href="%2$s" media="(max-width: 781px)" /></noscript>' . "\n",
			esc_attr( $handle ),
			$href_esc
		);
	}

	$deferred_handles = apply_filters( 'momentive_deferred_style_handles', [
		'momentive-testimonial',
		'momentive-solutions',
		'momentive-gate',
		'momentive-solution-resources', // resource grid sits near the bottom of Solution pages
		'momentive-product-card',
		'momentive-tabs',
		'momentive-accordion',
		'momentive-featured-resources', // below the hero on the homepage and the Resources archive
		'momentive-icon-link-style',    // used almost exclusively in megamenu dropdowns, which open after load
		'wp-block-social-links',        // footer corner only
		'momentive-wistia-popover',   // popover posters are never in the first viewport
		// NOT momentive-client-marquee: it appears once (Products archive) and is in that page's FCP.
		] );

	// The schedule block can sit in the first viewport on single webinar / product overview
	// pages and on their archives and the Resources listing, so it stays render-blocking
	// there to avoid a flash of unstyled content. Everywhere else (homepage, solution pages,
	// etc.) it's only inside cards below the fold, so it's deferred.
	// Filterable in case another post type or listing page needs the same treatment.
	$schedule_in_first_viewport = apply_filters(
		'momentive_webinar_schedule_above_fold',
		is_singular( [ 'webinar', 'product-overview' ] )
			|| is_post_type_archive( [ 'webinar', 'product-overview' ] )
			|| is_page( 'resources' )
	);
	if ( ! $schedule_in_first_viewport ) {
		$deferred_handles[] = 'momentive-webinar-schedule';
	}

	if ( ! in_array( $handle, $deferred_handles, true ) ) {
		return $html;
	}

	$href  = esc_url( $href );
	$media = esc_attr( $media ?: 'all' );
	$id    = esc_attr( $handle ) . '-css';

	return sprintf(
		'<link rel="preload" as="style" id="%3$s" href="%1$s" media="%2$s" onload="this.onload=null;this.rel=\'stylesheet\'" />' .
		'<noscript><link rel="stylesheet" id="%3$s" href="%1$s" media="%2$s" /></noscript>' . "\n",
		$href,
		$media,
		$id
	);

}, 10, 4 );
