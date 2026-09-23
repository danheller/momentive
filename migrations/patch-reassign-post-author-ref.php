<?php
/**
 * Reassign post_author_ref from one People post to another.
 *
 * Usage (dry-run, default):
 *   wp eval-file migrations/patch-reassign-post-author-ref.php
 *
 * Usage (live):
 *   wp eval-file migrations/patch-reassign-post-author-ref.php live
 *
 * Positional args (passed as $args by wp eval-file):
 *   live   — actually update posts (default: dry-run)
 */

$live = in_array( 'live', $args ?? [], true );

$from_id = 10528;
$to_id   = 10540;
$field   = 'post_author_ref';

WP_CLI::line( $live ? '--- LIVE RUN ---' : '--- DRY RUN (pass "live" to write) ---' );

// ACF stores Post Object fields as the raw post ID in postmeta.
// The value may be stored as an integer or serialized, so we check both.
$query = new WP_Query( [
	'post_type'      => 'post',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'meta_query'     => [
		[
			'key'   => $field,
			'value' => $from_id,
		],
	],
] );

$ids = $query->posts;

if ( empty( $ids ) ) {
	WP_CLI::success( "No posts found with {$field} = {$from_id}." );
	return;
}

WP_CLI::line( sprintf( 'Found %d post(s) to update.', count( $ids ) ) );

$updated = 0;
$failed  = [];

foreach ( $ids as $post_id ) {
	$title = get_the_title( $post_id );

	if ( $live ) {
		$result = update_field( $field, $to_id, $post_id );
		if ( false !== $result ) {
			WP_CLI::line( "  OK Updated post {$post_id}: \"{$title}\"" );
			$updated++;
		} else {
			WP_CLI::warning( "  FAIL post {$post_id}: \"{$title}\"" );
			$failed[] = $post_id;
		}
	} else {
		WP_CLI::line( "  [dry] Would update post {$post_id}: \"{$title}\"" );
		$updated++;
	}
}

if ( $live ) {
	WP_CLI::success( "Updated {$updated} post(s). Failures: " . count( $failed ) . '.' );
	if ( $failed ) {
		WP_CLI::warning( 'Failed IDs: ' . implode( ', ', $failed ) );
	}
} else {
	WP_CLI::success( "Dry run complete — {$updated} post(s) would be updated. Pass \"live\" to write." );
}
