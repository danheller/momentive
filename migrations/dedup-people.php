<?php
/**
 * Dedup People CPT — merge duplicate Person posts into one canonical record,
 * repointing all webinar presenter references before trashing duplicates.
 *
 * Duplicates are identified by normalized name: leading titles (Dr., Prof., etc.)
 * and trailing credentials (, MA EdD, , CAE, etc.) are stripped before comparison,
 * so "Dr. Kristen Wall, MA EdD", "Kristen Wall", and "Dr. Kristen Wall" all collapse
 * into the same group.
 *
 * Canonical selection order (first wins):
 *   1. Has featured image (headshot photo)
 *   2. Has non-empty job_position ACF field
 *   3. Has non-empty post_content (bio)
 *   4. Lowest post ID (earliest imported)
 *
 * Usage (same positional-arg convention as other migration scripts):
 *   wp eval-file migrations/dedup-people.php                   # dry run (default)
 *   wp eval-file migrations/dedup-people.php live              # merge + trash duplicates
 *   wp eval-file migrations/dedup-people.php only=<id>         # only the group containing post ID <id>
 *   wp eval-file migrations/dedup-people.php live only=<id>    # live, single group
 *
 * Must run as an admin user: --user=<login-or-id>
 * (ACF get_field() requires an authenticated context for some field types.)
 */

defined( 'ABSPATH' ) || exit;

// ── Args ─────────────────────────────────────────────────────────────────────
$is_live = in_array( 'live', $args, true );
$only_id = null;
foreach ( $args as $arg ) {
	if ( str_starts_with( $arg, 'only=' ) ) {
		$only_id = (int) substr( $arg, 5 );
	}
}

WP_CLI::log( $is_live
	? '=== LIVE MODE — changes will be written ==='
	: '=== DRY RUN — pass "live" to apply changes ===' );

// ── Helpers ───────────────────────────────────────────────────────────────────

/**
 * Normalize a display name for grouping duplicates.
 *
 * Strips:
 *   - Leading honorifics: Dr., Prof., Mr., Mrs., Ms., Rev., Hon.
 *   - Everything after the first comma (credentials like ", MA EdD", ", CAE", ", PhD")
 *   - Extra whitespace
 * Then lowercases.
 *
 * Examples:
 *   "Dr. Kristen Wall, MA EdD" → "kristen wall"
 *   "Dr. Kristen Wall"         → "kristen wall"
 *   "Kristen Wall"             → "kristen wall"
 *   "Prof. Jane Smith, PhD"    → "jane smith"
 */
function msw_dedup_normalize_name( string $name ): string {
	// Strip leading honorifics (with optional trailing period)
	$name = preg_replace( '/^(Dr\.?|Prof\.?|Mr\.?|Mrs\.?|Ms\.?|Rev\.?|Hon\.?)\s+/iu', '', $name );
	// Strip everything after the first comma (credentials)
	$name = preg_replace( '/,.*$/u', '', $name );
	// Collapse whitespace, trim, lowercase
	return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', $name ) ) );
}

/**
 * Pick the canonical post from a group of duplicate People post IDs.
 * Priority: has photo > has job_position > has bio content > lowest ID.
 */
function msw_dedup_pick_canonical( array $post_ids ): int {
	$ranked = [];
	foreach ( $post_ids as $id ) {
		$ranked[] = [
			'id'    => $id,
			'photo' => (bool) get_post_thumbnail_id( $id ),
			'job'   => ! empty( get_field( 'job_position', $id ) ),
			'bio'   => ! empty( trim( get_post_field( 'post_content', $id ) ) ),
		];
	}
	usort( $ranked, function ( $a, $b ) {
		if ( $a['photo'] !== $b['photo'] ) return (int) $b['photo'] - (int) $a['photo'];
		if ( $a['job']   !== $b['job']   ) return (int) $b['job']   - (int) $a['job'];
		if ( $a['bio']   !== $b['bio']   ) return (int) $b['bio']   - (int) $a['bio'];
		return $a['id'] - $b['id'];
	} );
	return (int) $ranked[0]['id'];
}

/**
 * Return a human-readable label for a People post (for log output).
 */
function msw_dedup_label( int $id ): string {
	$title = get_the_title( $id );
	$flags = [];
	if ( get_post_thumbnail_id( $id ) )        $flags[] = 'photo';
	if ( get_field( 'job_position', $id ) )    $flags[] = 'job';
	if ( trim( get_post_field( 'post_content', $id ) ) ) $flags[] = 'bio';
	$suffix = $flags ? ' [' . implode( ', ', $flags ) . ']' : '';
	return "[{$id}] {$title}{$suffix}";
}

// ── Gather all published People posts ────────────────────────────────────────
$people_ids = get_posts( [
	'post_type'      => 'people',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'orderby'        => 'ID',
	'order'          => 'ASC',
] );

WP_CLI::log( sprintf( 'Found %d published People posts.', count( $people_ids ) ) );

// ── Group by normalized name ──────────────────────────────────────────────────
$groups = [];
foreach ( $people_ids as $id ) {
	$norm           = msw_dedup_normalize_name( get_the_title( $id ) );
	$groups[ $norm ][] = $id;
}

$dupe_groups = array_filter( $groups, fn( $ids ) => count( $ids ) > 1 );

if ( empty( $dupe_groups ) ) {
	WP_CLI::success( 'No duplicate People found. Nothing to do.' );
	return;
}

WP_CLI::log( sprintf( 'Found %d duplicate group(s) across %d People posts.',
	count( $dupe_groups ),
	array_sum( array_map( 'count', $dupe_groups ) )
) );

// Apply only= filter
if ( $only_id !== null ) {
	$dupe_groups = array_filter( $dupe_groups, fn( $ids ) => in_array( $only_id, $ids, true ) );
	if ( empty( $dupe_groups ) ) {
		WP_CLI::error( "Post ID {$only_id} is not in any duplicate group (or is the only one with that name)." );
		return;
	}
}

// ── Pre-load all webinars and their presenter fields ─────────────────────────
// (Do this once, outside the group loop, for efficiency.)
WP_CLI::log( 'Loading webinar presenter data…' );

$all_webinar_ids = get_posts( [
	'post_type'      => 'webinar',
	'post_status'    => [ 'publish', 'draft', 'private', 'pending' ],
	'posts_per_page' => -1,
	'fields'         => 'ids',
] );

// Map: webinar_id => [ presenter_id, presenter_id, ... ]  (integer IDs)
$webinar_presenters = [];
foreach ( $all_webinar_ids as $wid ) {
	$raw = get_field( 'presenters', $wid );
	if ( empty( $raw ) ) continue;
	// ACF may return WP_Post objects or IDs depending on field config; normalize to ints
	$ids = array_map(
		fn( $p ) => is_object( $p ) ? (int) $p->ID : (int) $p,
		(array) $raw
	);
	$webinar_presenters[ $wid ] = $ids;
}

WP_CLI::log( sprintf( 'Loaded %d webinar(s) with presenter data.', count( $webinar_presenters ) ) );

// ── Process each duplicate group ─────────────────────────────────────────────
$stats = [
	'groups_processed' => 0,
	'dupes_trashed'    => 0,
	'webinars_updated' => 0,
];

foreach ( $dupe_groups as $norm => $ids ) {
	sort( $ids );
	$canonical  = msw_dedup_pick_canonical( $ids );
	$dupe_ids   = array_values( array_filter( $ids, fn( $id ) => $id !== $canonical ) );

	WP_CLI::log( '' );
	WP_CLI::log( "── Group: \"{$norm}\" (" . count( $ids ) . " posts) ──" );
	WP_CLI::log( '  KEEP (canonical): ' . msw_dedup_label( $canonical ) );
	foreach ( $dupe_ids as $did ) {
		WP_CLI::log( '  TRASH (duplicate): ' . msw_dedup_label( $did ) );
	}

	// Find webinars that reference any of the duplicate IDs
	$affected = [];
	foreach ( $webinar_presenters as $wid => $pids ) {
		if ( ! empty( array_intersect( $pids, $dupe_ids ) ) ) {
			$affected[ $wid ] = $pids;
		}
	}

	if ( ! empty( $affected ) ) {
		WP_CLI::log( sprintf( '  Webinar references to repoint (%d):', count( $affected ) ) );
		foreach ( $affected as $wid => $pids ) {
			$old_names = implode( ', ', array_map( fn( $p ) => get_the_title( $p ), $pids ) );
			$new_ids   = array_values( array_unique( array_map(
				fn( $pid ) => in_array( $pid, $dupe_ids, true ) ? $canonical : $pid,
				$pids
			) ) );
			$new_names = implode( ', ', array_map( fn( $p ) => get_the_title( $p ), $new_ids ) );
			WP_CLI::log( "    [{$wid}] " . get_the_title( $wid ) );
			WP_CLI::log( "      Before: {$old_names}" );
			WP_CLI::log( "      After:  {$new_names}" );

			if ( $is_live ) {
				update_field( 'presenters', $new_ids, $wid );
				// Update our in-memory map too, in case a later group touches the same webinar
				$webinar_presenters[ $wid ] = $new_ids;
				$stats['webinars_updated']++;
			}
		}
	} else {
		WP_CLI::log( '  No webinar presenter references to repoint.' );
	}

	// Trash the duplicates
	foreach ( $dupe_ids as $did ) {
		if ( $is_live ) {
			$result = wp_trash_post( $did );
			if ( $result ) {
				WP_CLI::log( '  Trashed: ' . msw_dedup_label( $did ) );
			} else {
				WP_CLI::warning( "  Failed to trash [{$did}] " . get_the_title( $did ) );
			}
			$stats['dupes_trashed']++;
		}
	}

	$stats['groups_processed']++;
}

// ── Summary ───────────────────────────────────────────────────────────────────
WP_CLI::log( '' );
if ( $is_live ) {
	WP_CLI::success( sprintf(
		'Done. %d group(s) processed, %d duplicate(s) trashed, %d webinar(s) updated.',
		$stats['groups_processed'],
		$stats['dupes_trashed'],
		$stats['webinars_updated']
	) );
} else {
	WP_CLI::log( sprintf(
		'Dry run complete. %d duplicate group(s) identified above. Run with "live" to apply.',
		count( $dupe_groups )
	) );
}
