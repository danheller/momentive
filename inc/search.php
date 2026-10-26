<?php
/**
 * Site search: scope, type filter, and assets.
 *
 * Template: templates/search.html → patterns/search-results.php (list/markup).
 * Styles:   assets/sass/search.scss → assets/css/search.css (enqueued on is_search()).
 *
 * Scope: every public post type except the ones in momentive_search_excluded_types().
 * Filter: ?type={slug} narrows to a single post type (links rendered by the pattern).
 * Posts with hide_from_archives set are left out, same as archives/Resource Center.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Post types excluded from site search. Filterable.
 *
 * Testimonials/FAQs/award recipients are fragments (a quote, a Q&A, a card on one
 * page) rather than destinations; attachments aren't useful result pages.
 */
function momentive_search_excluded_types(): array {
	return (array) apply_filters( 'momentive_search_excluded_types', [
		'attachment',
		'testimonials',
		'faq',
		'award-recipient',
	] );
}

/**
 * Searchable post types: slug => singular label (public + viewable, minus exclusions).
 */
function momentive_search_post_types(): array {
	$types = get_post_types( [ 'public' => true, 'exclude_from_search' => false ], 'objects' );
	$out   = [];
	foreach ( $types as $slug => $obj ) {
		if ( in_array( $slug, momentive_search_excluded_types(), true ) ) {
			continue;
		}
		$out[ $slug ] = $obj->labels->singular_name ?? $obj->label;
	}
	return $out;
}

/** The ?type= value if it's a searchable type, else ''. */
function momentive_search_active_type(): string {
	$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	return ( $type && array_key_exists( $type, momentive_search_post_types() ) ) ? $type : '';
}

/** meta_query clause that hides hide_from_archives posts. */
function momentive_search_visibility_clause(): array {
	return [
		'relation' => 'OR',
		[ 'key' => 'hide_from_archives', 'compare' => 'NOT EXISTS' ],
		[ 'key' => 'hide_from_archives', 'value' => '1', 'compare' => '!=' ],
	];
}

add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}

	$active = momentive_search_active_type();
	$query->set( 'post_type', $active ? [ $active ] : array_keys( momentive_search_post_types() ) );
	$query->set( 'posts_per_page', 12 );

	$meta   = $query->get( 'meta_query' ) ?: [];
	$meta[] = momentive_search_visibility_clause();
	$query->set( 'meta_query', $meta );
} );

/**
 * Result counts per post type for the current search (drives the filter chips).
 * Ignores ?type so every chip shows its own total. Cached per request.
 *
 * @return array<string,int> slug => count (only types with ≥1 result)
 */
function momentive_search_type_counts( string $term ): array {
	static $cache = [];
	if ( isset( $cache[ $term ] ) ) {
		return $cache[ $term ];
	}

	$ids = get_posts( [
		'post_type'              => array_keys( momentive_search_post_types() ),
		's'                      => $term,
		'posts_per_page'         => -1,
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'meta_query'             => [ momentive_search_visibility_clause() ],
	] );

	$counts = [];
	foreach ( $ids as $id ) {
		$t            = get_post_type( $id );
		$counts[ $t ] = ( $counts[ $t ] ?? 0 ) + 1;
	}
	arsort( $counts );

	return $cache[ $term ] = $counts;
}

add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! is_search() ) {
		return;
	}
	wp_enqueue_style(
		'momentive-search',
		get_template_directory_uri() . '/assets/css/search.css',
		[ 'momentive' ],
		file_exists( get_template_directory() . '/assets/css/search.css' )
			? filemtime( get_template_directory() . '/assets/css/search.css' )
			: wp_get_theme()->get( 'Version' )
	);
} );
