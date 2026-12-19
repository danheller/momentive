<?php
/**
 * Dynamic Post Link block — registration + render callback.
 *
 * Renders identically to momentive/icon-link but pulls its tagline and href
 * from a live WP_Query rather than stored block attributes. The bold label
 * (title) is set statically by the editor; only the tagline and link are
 * dynamic.
 *
 * Attributes:
 *   postType    — CPT slug to query (post, case-study, webinar, whitepaper, etc.)
 *   filter      — optional sub-filter: 'upcoming' or 'on-demand' for webinars
 *   title       — static bold label ("Upcoming Webinar", "Case Study", etc.)
 *   iconSlug    — icon slug from the sprite system
 *   iconSize    — 'small' | 'large'
 *   accentColor — hex color for icon/hover accent; falls back to --accent-color
 */

add_action( 'init', function (): void {
	register_block_type(
		get_template_directory() . '/blocks/dynamic-post-link',
		[
			'render_callback' => 'momentive_render_dynamic_post_link',
			'editor_script'   => 'momentive-dynamic-post-link-editor',
			'style'           => 'momentive-icon-link-style', // reuse icon-link styles
		]
	);

	wp_register_script(
		'momentive-dynamic-post-link-editor',
		get_template_directory_uri() . '/blocks/dynamic-post-link/editor.js',
		[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'momentive-icon-picker' ],
		filemtime( get_template_directory() . '/blocks/dynamic-post-link/editor.js' ),
		true
	);
} );

// ---------------------------------------------------------------------------
// Query helper — static request-level cache keyed by postType + filter.
// ---------------------------------------------------------------------------

/**
 * @return \WP_Post|null
 */
function momentive_dynamic_post_link_query( string $post_type, string $filter ): ?\WP_Post {
	static $cache = [];

	$cache_key = $post_type . '|' . $filter;
	if ( array_key_exists( $cache_key, $cache ) ) {
		return $cache[ $cache_key ];
	}

	$args = [
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
	];

	// Webinar-specific filtering.
	if ( 'webinar' === $post_type && $filter ) {
		if ( 'upcoming' === $filter ) {
			$args['tax_query'] = [ [
				'taxonomy' => 'webinar_type_tax',
				'field'    => 'slug',
				'terms'    => 'upcoming',
			] ];
			$args['meta_query'] = [ [
				'key'     => 'webinar_date',
				'value'   => wp_date( 'Ymd' ), // site timezone, not UTC
				'compare' => '>=',
				'type'    => 'DATE',
			] ];
			$args['orderby']    = 'meta_value';
			$args['meta_key']   = 'webinar_date'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['order']      = 'ASC'; // soonest first
		} elseif ( 'on-demand' === $filter ) {
			$args['tax_query'] = [ [
				'taxonomy' => 'webinar_type_tax',
				'field'    => 'slug',
				'terms'    => 'on-demand',
			] ];
		}
	}

	// Toolkit-specific filtering — toolkit_type is an ACF select stored in postmeta.
	// Valid values: 'standard', 'buyers-guide', 'chaptered'.
	if ( 'toolkit' === $post_type && $filter ) {
		$allowed = [ 'standard', 'buyers-guide', 'chaptered' ];
		if ( in_array( $filter, $allowed, true ) ) {
			$args['meta_query'] = [ [ // phpcs:ignore WordPress.DB.SlowDBQuery
				'key'     => 'toolkit_type',
				'value'   => $filter,
				'compare' => '=',
			] ];
		}
	}

	$query = new WP_Query( $args );
	$post  = $query->posts[0] ?? null;

	$cache[ $cache_key ] = $post;

	return $post;
}

// ---------------------------------------------------------------------------
// Render callback.
// ---------------------------------------------------------------------------

function momentive_render_dynamic_post_link( array $attributes ): string {
	$post_type    = sanitize_key( $attributes['postType']    ?? 'post' );
	$filter       = sanitize_key( $attributes['filter']      ?? '' );
	$label        = esc_html( $attributes['title']           ?? '' );
	$icon_slug    = sanitize_key( $attributes['iconSlug']    ?? '' );
	$icon_size    = in_array( $attributes['iconSize'] ?? '', [ 'x-small', 'small', 'large' ], true )
	                ? $attributes['iconSize'] : 'large';
	$accent_color = sanitize_hex_color( $attributes['accentColor'] ?? '' );

	$post = momentive_dynamic_post_link_query( $post_type, $filter );

	// Nothing to show — render nothing (same convention as back-link/hubspot-form).
	if ( ! $post ) {
		return '';
	}

	$href    = get_permalink( $post );
	$tagline = esc_html( get_the_title( $post ) );

	// Fall back to --accent-color token if no manual override.
	if ( ! $accent_color ) {
		$accent_color = sanitize_hex_color( get_field( 'accent_color', $post->ID ) ?: '' );
	}

	// Register icon for the footer sprite.
	if ( $icon_slug ) {
		momentive_use_icon( $icon_slug );
	}

	$wrapper_extra = $accent_color
		? [ 'style' => '--icon-link-accent:' . esc_attr( $accent_color ) ]
		: [];
	$wrapper_attrs = get_block_wrapper_attributes( $wrapper_extra );

	$icon_html = '';
	if ( $icon_slug ) {
		$icon_html = sprintf(
			'<span class="icon-link__icon" aria-hidden="true">' .
			'<svg focusable="false"><use href="#icon-%s"></use></svg>' .
			'</span>',
			esc_attr( $icon_slug )
		);
	}

	$tagline_html = $tagline
		? '<span class="icon-link__tagline">' . $tagline . '</span>'
		: '';

	$label_html = $label
		? '<span class="icon-link__title">' . $label . '</span>'
		: '';

	return sprintf(
		'<div %s>' .
		'<a class="icon-link icon-link--%s" href="%s">' .
		'%s' .
		'<span class="icon-link__text">%s%s</span>' .
		'</a>' .
		'</div>',
		$wrapper_attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_attr( $icon_size ),
		esc_url( $href ),
		$icon_html,     // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$label_html,    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$tagline_html   // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}
