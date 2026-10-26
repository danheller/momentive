<?php
/**
 * Copies the "Nonprofits" and "Associations" TAGS onto matching top-level
 * CATEGORIES so they can appear in the Resources "Topic" filter (which only
 * reads the `category` taxonomy).
 *
 * - Creates each category if missing (top-level — deliberately NOT under the
 *   "Solutions" parent, so they stay out of solution pickers/colors).
 * - Adds the category to every post (any post type) that has the tag.
 * - Never removes the tag (non-destructive; tags may be used elsewhere).
 *
 * Dry-run by default. Positional flags, as with the other scripts here:
 *   wp eval-file migrations/convert-audience-tags-to-categories.php
 *   wp eval-file migrations/convert-audience-tags-to-categories.php live
 *
 * Edit $map if the real tag slugs differ: tag slug => [ category slug, name ].
 */

$live = in_array( 'live', $args ?? [], true ) || getenv( 'MOMENTIVE_LIVE' ) === '1';

$map = [
	'nonprofits'   => [ 'nonprofits', 'Nonprofits' ],
	'associations' => [ 'associations', 'Associations' ],
];

WP_CLI::log( $live ? 'LIVE run' : 'DRY RUN (add "live" to write)' );

foreach ( $map as $tag_slug => [ $cat_slug, $cat_name ] ) {
	$tag = get_term_by( 'slug', $tag_slug, 'post_tag' );
	if ( ! $tag ) {
		WP_CLI::warning( "No tag with slug '{$tag_slug}' — check the slug and edit \$map." );
		continue;
	}

	$cat = get_term_by( 'slug', $cat_slug, 'category' );
	if ( ! $cat ) {
		WP_CLI::log( "Category '{$cat_name}' missing — " . ( $live ? 'creating' : 'would create' ) );
		if ( $live ) {
			$res = wp_insert_term( $cat_name, 'category', [ 'slug' => $cat_slug ] );
			if ( is_wp_error( $res ) ) {
				WP_CLI::warning( $res->get_error_message() );
				continue;
			}
			$cat = get_term( $res['term_id'], 'category' );
		}
	}

	$ids = get_posts( [
		'post_type'      => 'any',
		'post_status'    => [ 'publish', 'draft', 'pending', 'future', 'private' ],
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'tax_query'      => [ [ 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tag->term_id ] ],
	] );

	$changed = 0;
	foreach ( $ids as $id ) {
		if ( $cat && has_term( $cat->term_id, 'category', $id ) ) {
			continue;
		}
		$changed++;
		WP_CLI::log( sprintf( '  #%d %s [%s]', $id, get_the_title( $id ), get_post_type( $id ) ) );
		if ( $live && $cat ) {
			wp_set_object_terms( $id, (int) $cat->term_id, 'category', true ); // append
		}
	}
	WP_CLI::success( sprintf( "'%s': %d tagged posts, %d %s.", $tag_slug, count( $ids ), $changed, $live ? 'updated' : 'would be updated' ) );
}
