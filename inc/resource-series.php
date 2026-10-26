<?php
/**
 * Resource Series — a taxonomy that groups related resources, and the data
 * layer behind the "In This Series" block (blocks/resource-series/).
 *
 * A "series" here is an editorial grouping of resources of ANY mix of types —
 * e.g. a research report (guide) plus the webinars that unpack it — and is
 * unrelated to the webinar `is_series` flag in inc/webinars.php, which marks a
 * single multi-session webinar post.
 *
 * Taxonomy key is `resource-series` (hyphenated) to match the legacy site's
 * taxonomy, so WXR category domains import with no remapping.
 *
 * Ordering: the legacy site had no way to set order. Rebuilt posts get an
 * optional `series_order` number (Series Order field group). Items with an
 * order come first, ascending; unnumbered items follow, oldest first.
 *
 * Visibility: published items link normally. Draft and scheduled items in a
 * series are shown as a non-linked "Coming Soon" row (the legacy behavior).
 */

// ─────────────────────────────────────────────────────────────────────────────
// Taxonomy
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', function (): void {

	// Priority 20 (below) so every CPT is registered before we attach to it.
	$types = function_exists( 'momentive_get_resource_post_types' )
		? momentive_get_resource_post_types()
		: [];

	// product-overview is gated content in the same family but isn't in the
	// "resource" list; attach if it exists.
	if ( post_type_exists( 'product-overview' ) ) {
		$types[] = 'product-overview';
	}

	register_taxonomy( 'resource-series', array_values( array_unique( $types ) ), [
		'labels'             => [
			'name'          => _x( 'Resource Series', 'taxonomy general name', 'momentive' ),
			'singular_name' => _x( 'Series', 'taxonomy singular name', 'momentive' ),
			'menu_name'     => __( 'Series', 'momentive' ),
			'all_items'     => __( 'All Series', 'momentive' ),
			'add_new_item'  => __( 'Add New Series', 'momentive' ),
			'edit_item'     => __( 'Edit Series', 'momentive' ),
			'search_items'  => __( 'Search Series', 'momentive' ),
		],
		'hierarchical'       => false,
		'public'             => false,  // No front-end archive; the block is the display.
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_admin_column'  => false, // Rarely used; hidden to give list-table Titles room. Meta box + ?resource-series= filter still work.
		'show_in_rest'       => true,
		'rewrite'            => false,
		'query_var'          => 'resource-series', // admin list filtering: edit.php?post_type=webinar&resource-series={slug}
		'meta_box_cb'        => 'post_categories_meta_box', // checkbox UI — a post is in one series, pick from the list rather than typing tags.
	] );
}, 20 );

// ─────────────────────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────────────────────

/**
 * The series term a post belongs to. A post is expected to be in one series;
 * if an editor assigns several, the lowest term ID wins (deterministic).
 */
function momentive_get_post_series_term( int $post_id ): ?WP_Term {
	$terms = get_the_terms( $post_id, 'resource-series' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	usort( $terms, static fn( $a, $b ) => $a->term_id <=> $b->term_id );
	return $terms[0];
}

/**
 * Reader-facing type label for a series row ("Research Study", "On-Demand
 * Webinar", ...). Mirrors momentive_resource_top_label_html() but returns
 * plain text and gives guides their research-study distinction.
 */
function momentive_series_item_label( WP_Post $post ): string {
	switch ( $post->post_type ) {
		case 'webinar':
		case 'product-overview':
			$status = function_exists( 'momentive_webinar_status' )
				? momentive_webinar_status( $post->ID )
				: ( get_field( 'webinar_type', $post->ID ) ?: 'on-demand' );

			if ( 'product-overview' === $post->post_type ) {
				return 'on-demand' === $status
					? __( 'On-Demand Demo', 'momentive' )
					: __( 'Upcoming Demo', 'momentive' );
			}
			if ( 'on-demand' === $status ) {
				return __( 'On-Demand Webinar', 'momentive' );
			}
			return ( function_exists( 'momentive_webinar_is_series' ) && momentive_webinar_is_series( $post->ID ) )
				? __( 'Webinar Series', 'momentive' )
				: __( 'Upcoming Webinar', 'momentive' );

		case 'guide':
			return function_exists( 'momentive_guide_type_front_label' )
				? momentive_guide_type_front_label( (string) get_field( 'guide_type', $post->ID ) )
				: __( 'Guides & Research', 'momentive' );

		default:
			$obj = get_post_type_object( $post->post_type );
			return (string) ( $obj->labels->singular_name ?? '' );
	}
}

/**
 * Ordered members of a post's series.
 *
 * @param int $post_id Any post in the series (usually the one being viewed).
 * @return array{term: ?WP_Term, items: array<int, array{post: WP_Post, number: int, is_current: bool, is_coming_soon: bool, label: string, url: string}>}
 */
function momentive_get_series_items( int $post_id ): array {
	$term = momentive_get_post_series_term( $post_id );
	if ( ! $term ) {
		return [ 'term' => null, 'items' => [] ];
	}

	$posts = get_posts( [
		'post_type'      => 'any',
		'post_status'    => [ 'publish', 'future', 'draft' ],
		'posts_per_page' => 50,
		'no_found_rows'  => true,
		'orderby'        => 'date',
		'order'          => 'ASC',
		'tax_query'      => [ [
			'taxonomy' => 'resource-series',
			'field'    => 'term_id',
			'terms'    => $term->term_id,
		] ],
	] );

	// Manual order first (ascending), unnumbered after, then oldest first.
	$order_of = static function ( WP_Post $p ): int {
		$raw = get_field( 'series_order', $p->ID );
		return ( '' === $raw || null === $raw || false === $raw ) ? PHP_INT_MAX : (int) $raw;
	};
	// The series' landing page (term field `landing_page`), if set, is always
	// listed first regardless of order numbers.
	$lead_id = (int) get_field( 'landing_page', 'resource-series_' . $term->term_id );

	usort( $posts, static function ( WP_Post $a, WP_Post $b ) use ( $order_of, $lead_id ): int {
		return [ (int) ( $a->ID !== $lead_id ), $order_of( $a ), $a->post_date, $a->ID ]
			<=> [ (int) ( $b->ID !== $lead_id ), $order_of( $b ), $b->post_date, $b->ID ];
	} );

	$items = [];
	foreach ( $posts as $i => $p ) {
		$published = 'publish' === $p->post_status;
		$items[]   = [
			'post'           => $p,
			'number'         => $i + 1,
			'is_current'     => $p->ID === $post_id,
			'is_coming_soon' => ! $published,
			'label'          => momentive_series_item_label( $p ),
			'url'            => $published ? get_permalink( $p ) : '',
		];
	}

	return [ 'term' => $term, 'items' => $items ];
}
