<?php
/**
 * update-stale-post-meta.php
 *
 * Updates SEO and breadcrumb meta fields on rebuilt posts where the rebuilt
 * site still has the July 2026 values. Content-only posts are NOT touched here;
 * this script handles the 7 meta-only stale posts identified by audit-rebuilt-posts.py.
 *
 * Dry-run is the default. Pass `live` to write.
 *
 * Usage:
 *   wp eval-file migrations/update-stale-post-meta.php          # dry run
 *   wp eval-file migrations/update-stale-post-meta.php live     # write
 */

$live = in_array( 'live', $args ?? [], true );

WP_CLI::line( $live ? '=== LIVE MODE — writing changes ===' : '=== DRY RUN — no changes will be written ===' );
WP_CLI::line( '' );

// Each entry: slug => [ meta_key => new_value, ... ]
// Values sourced from momentivesoftware.posts.current.2026-09-19.xml
// Only fields confirmed stale by audit-rebuilt-posts.py are included.
$updates = [

	'ai-nonprofit-tools' => [
		'rank_math_title'        => 'Best AI Tools for Nonprofits in 2026',
		'custom_breadcrumb_title' => 'Best AI Tools for Nonprofits',
	],

	'gofundme-nonprofit-scandal' => [
		'rank_math_description' => 'GoFundMe created 1.4M unauthorized charity pages with undisclosed fees. Learn what happened, what regulators are saying, and what to look for in a safer alternative.',
	],

	'how-to-promote-job-board' => [
		'rank_math_title'          => 'How to Promote Your Association\'s Job Board',
		'rank_math_focus_keyword'  => 'How to Promote Your Job Board,Job Board Market Startegies',
	],

	'importance-of-crm' => [
		'custom_breadcrumb_title' => 'What Is a CRM?',
	],

	'large-scale-events-vs-small' => [
		'rank_math_title'          => 'Large vs Small Events: Key Planning Differences',
		'rank_math_description'    => 'Learn the key differences between large &amp; small events, from budget &amp; staffing to logistics and tools, &amp; plan with confidence.',
		'rank_math_focus_keyword'  => 'large events vs small events',
	],

	'membership-model' => [
		'custom_breadcrumb_title' => 'Membership Models: Types &amp; How to Choose Yours',
	],

	'nonprofit-donor-management' => [
		'rank_math_focus_keyword' => 'what is donor management',
	],

];

$updated = 0;
$skipped = 0;
$errors  = 0;

foreach ( $updates as $slug => $fields ) {
	$post = get_page_by_path( $slug, OBJECT, 'post' );

	if ( ! $post ) {
		WP_CLI::warning( "[$slug] Post not found — skipping." );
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
