<?php
/**
 * update-stale-page-meta.php
 *
 * Updates SEO meta on rebuilt pages where the rebuilt site's Yoast field
 * is empty but the legacy RankMath value changed Jul→Sep 2026.
 *
 * Only one page is currently actionable: best-job-board-for-associations.
 *
 * Dry-run is the default. Pass `live` to write.
 *
 * Usage:
 *   wp eval-file migrations/update-stale-page-meta.php          # dry run
 *   wp eval-file migrations/update-stale-page-meta.php live     # write
 */

$live = in_array( 'live', $args ?? [], true );

WP_CLI::line( $live ? '=== LIVE MODE — writing changes ===' : '=== DRY RUN — no changes will be written ===' );
WP_CLI::line( '' );

// Each entry: slug => [ yoast_meta_key => new_value, ... ]
// Values sourced from momentivesoftware.pages.current.2026-09-19.xml
// (mapped from rank_math_title / rank_math_description on legacy to
// _yoast_wpseo_title / _yoast_wpseo_metadesc on rebuilt).
$updates = [

	'best-job-board-for-associations' => [
		'_yoast_wpseo_title' => 'Momentive Careers (Formerly YM Careers): Best Job Board for Associations',
	],

];

$updated = 0;
$skipped = 0;
$errors  = 0;

foreach ( $updates as $slug => $fields ) {
	$post = get_page_by_path( $slug, OBJECT, 'page' );

	if ( ! $post ) {
		WP_CLI::warning( "[$slug] Page not found — skipping." );
		$errors++;
		continue;
	}

	WP_CLI::line( "[$slug] {$post->post_title}" );

	foreach ( $fields as $meta_key => $new_value ) {
		$current = get_post_meta( $post->ID, $meta_key, true );

		if ( $current === $new_value ) {
			WP_CLI::line( "  $meta_key — already current, skipping." );
			$skipped++;
			continue;
		}

		WP_CLI::line( "  $meta_key" );
		WP_CLI::line( "    WAS: " . ( $current ?: '(empty)' ) );
		WP_CLI::line( "    NOW: $new_value" );

		if ( $live ) {
			$result = update_post_meta( $post->ID, $meta_key, $new_value );
			if ( false === $result ) {
				WP_CLI::warning( "  Failed to update $meta_key." );
				$errors++;
			} else {
				$updated++;
			}
		} else {
			$updated++;
		}
	}

	WP_CLI::line( '' );
}

WP_CLI::line( '========================================' );
if ( $live ) {
	WP_CLI::success( "Done. $updated fields updated, $skipped already current, $errors errors." );
} else {
	WP_CLI::success( "Dry run complete. $updated fields would be updated, $skipped already current, $errors errors." );
	WP_CLI::line( 'Run with `live` to apply.' );
}
