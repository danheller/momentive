<?php
/**
 * update-stale-solutions-meta.php
 *
 * Fixes stale post titles found in the Sep 2026 CPT staleness audit:
 *
 *   1. associations (solutions) — Title renamed "Association LMS" →
 *      "Association Event Software". SEO: empty on rebuilt, batch migration covers it.
 *
 *   2. momentiveiq (solutions) — RankMath SEO title and description refreshed on
 *      legacy; rebuilt has old stale copy. Pre-applies new values (batch migration
 *      will also write them).
 *
 *   3. nonprofit-trends (guide) — Title stale: rebuilt shows "2025 Momentive
 *      Nonprofit Research Study"; current legacy is "Rebuilding the Trust Economy:
 *      The 2026 Nonprofit Trends Report". SEO: batch migration covers it.
 *
 * Dry-run is the default. Pass `live` to write.
 *
 * Usage:
 *   wp eval-file migrations/update-stale-solutions-meta.php          # dry run
 *   wp eval-file migrations/update-stale-solutions-meta.php live     # write
 *   wp eval-file migrations/update-stale-solutions-meta.php live --user=<admin>
 */

$live = in_array( 'live', $args ?? [], true );

WP_CLI::line( $live ? '=== LIVE MODE — writing changes ===' : '=== DRY RUN — no changes will be written ===' );
WP_CLI::line( '' );

$updated = 0;
$skipped = 0;
$errors  = 0;

// ─── 1. associations — title rename ─────────────────────────────────────────
$post = get_page_by_path( 'associations', OBJECT, 'solutions' );
if ( ! $post ) {
	WP_CLI::warning( '[associations] Post not found — skipping.' );
	$errors++;
} else {
	$expected_old = 'Association LMS';
	$expected_new = 'Association Event Software';
	$current      = $post->post_title;

	WP_CLI::line( '[associations]' );
	WP_CLI::line( "  Current title: $current" );

	if ( $current === $expected_new ) {
		WP_CLI::line( '  Title already current — skipping.' );
		$skipped++;
	} elseif ( $current !== $expected_old ) {
		WP_CLI::warning( "  Title is '$current' — expected '$expected_old'. Skipping to avoid overwriting unexpected content." );
		$errors++;
	} else {
		WP_CLI::line( "  Title: '$expected_old' → '$expected_new'" );
		if ( $live ) {
			$result = wp_update_post( [ 'ID' => $post->ID, 'post_title' => $expected_new ], true );
			if ( is_wp_error( $result ) ) {
				WP_CLI::warning( '  Failed: ' . $result->get_error_message() );
				$errors++;
			} else {
				WP_CLI::success( '  Title updated.' );
				$updated++;
			}
		} else {
			$updated++;
		}
	}

	// Note: SEO (rank_math / Yoast) fields for this post are empty on rebuilt
	// and will be populated by the batch Rank Math → Yoast migration.
	WP_CLI::line( '  (SEO fields: empty on rebuilt — will be covered by batch migration)' );
	WP_CLI::line( '' );
}

// ─── 2. momentiveiq — stale SEO meta ────────────────────────────────────────
// Values sourced from momentivesoftware.solutions.current.2026-09-22.xml
// rank_math_title / rank_math_description are the legacy meta keys.
// We update them on the rebuilt post so the batch migration picks up current values
// (or you can wait for the batch migration to overwrite them — either order is fine).
$miq = get_page_by_path( 'momentiveiq', OBJECT, 'solutions' );
if ( ! $miq ) {
	WP_CLI::warning( '[momentiveiq] Post not found — skipping.' );
	$errors++;
} else {
	WP_CLI::line( '[momentiveiq]' );

	$meta_updates = [
		'rank_math_title'         => 'AI Platform for Nonprofits &amp; Associations | MomentiveIQ',
		'rank_math_description'   => 'MomentiveIQ automates workflows, surfaces predictive insights &amp; connects your tools—giving your team time back and your members a better experience.',
		'rank_math_focus_keyword' => 'AI platform for nonprofits',
	];

	foreach ( $meta_updates as $key => $new_val ) {
		$current = get_post_meta( $miq->ID, $key, true );
		if ( $current === $new_val ) {
			WP_CLI::line( "  $key — already current." );
			$skipped++;
			continue;
		}
		WP_CLI::line( "  $key" );
		WP_CLI::line( "    WAS: " . ( $current ?: '(empty)' ) );
		WP_CLI::line( "    NOW: $new_val" );
		if ( $live ) {
			update_post_meta( $miq->ID, $key, html_entity_decode( $new_val, ENT_QUOTES | ENT_XML1, 'UTF-8' ) );
			$updated++;
		} else {
			$updated++;
		}
	}

	WP_CLI::line( '' );
}

// ─── 3. nonprofit-trends (guide) — title stale ──────────────────────────────
$guide = get_page_by_path( 'nonprofit-trends', OBJECT, 'guide' );
if ( ! $guide ) {
	WP_CLI::warning( '[nonprofit-trends] Guide post not found — skipping.' );
	$errors++;
} else {
	$expected_old = '2025 Momentive Nonprofit Research Study';
	$expected_new = 'Rebuilding the Trust Economy: The 2026 Nonprofit Trends Report';
	$current      = $guide->post_title;

	WP_CLI::line( '[nonprofit-trends]' );
	WP_CLI::line( "  Current title: $current" );

	if ( $current === $expected_new ) {
		WP_CLI::line( '  Title already current — skipping.' );
		$skipped++;
	} elseif ( $current !== $expected_old ) {
		WP_CLI::warning( "  Title is '$current' — expected '$expected_old'. Skipping to avoid overwriting unexpected content." );
		$errors++;
	} else {
		WP_CLI::line( "  Title: '$expected_old' → '$expected_new'" );
		if ( $live ) {
			$result = wp_update_post( [ 'ID' => $guide->ID, 'post_title' => $expected_new ], true );
			if ( is_wp_error( $result ) ) {
				WP_CLI::warning( '  Failed: ' . $result->get_error_message() );
				$errors++;
			} else {
				WP_CLI::success( '  Title updated.' );
				$updated++;
			}
		} else {
			$updated++;
		}
	}
	WP_CLI::line( '  (SEO fields: will be covered by batch migration)' );
	WP_CLI::line( '' );
}

WP_CLI::line( '========================================' );
if ( $live ) {
	WP_CLI::success( "Done. $updated fields updated, $skipped already current, $errors errors." );
} else {
	WP_CLI::success( "Dry run complete. $updated fields would be updated, $skipped already current, $errors errors." );
	WP_CLI::line( 'Run with `live` to apply.' );
}
