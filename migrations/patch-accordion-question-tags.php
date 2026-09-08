<?php
/**
 * Patch: strip HTML tags from accordion block question fields.
 *
 * Migration scripts occasionally imported question text with raw HTML tags
 * (e.g. <strong>How much does AMS cost?</strong> &nbsp;) into the `question`
 * attribute, which is a plain-text field backed by a TextControl. The render
 * callback now calls wp_strip_all_tags() at display time, but the stored block
 * attributes and the editor TextControl still show the raw markup until the
 * data itself is cleaned.
 *
 * This script finds all posts containing momentive/accordion blocks, strips
 * HTML tags and entity-encoded whitespace from each item's question, and
 * writes the cleaned attribute back into post_content.
 *
 * Usage (WP-CLI, run from the theme's migrations/ directory):
 *   wp eval-file patch-accordion-question-tags.php                # dry run (default)
 *   wp eval-file patch-accordion-question-tags.php live           # writes changes
 *   wp eval-file patch-accordion-question-tags.php live only=1234 # single post ID
 *
 * Conventions:
 *   - Dry-run by default; `live` positional arg enables writes.
 *   - `only=<id>` limits to one post for quick spot-checking.
 *   - End-of-run summary: posts updated / skipped / errored.
 *   - Idempotent: re-running when no tags remain is a no-op.
 *   - Uses wp_slash() around post_content per the wp_update_post slashing convention.
 *   - Uses scoped block attribute mutation — not a parse/serialize round-trip on
 *     the whole document unless a change was actually detected. Serialization is
 *     unavoidable here (we're changing JSON attributes inside block comments),
 *     but only posts with affected blocks are written.
 */

$dry_run = ! in_array( 'live', $args, true );
$only_id = 0;
foreach ( $args as $arg ) {
	if ( str_starts_with( $arg, 'only=' ) ) {
		$only_id = (int) substr( $arg, 5 );
	}
}

WP_CLI::log( $dry_run ? '=== DRY RUN — no changes will be written ===' : '=== LIVE MODE ===' );

// ── Query ─────────────────────────────────────────────────────────────────────

global $wpdb;

if ( $only_id ) {
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT ID, post_content FROM {$wpdb->posts}
		 WHERE ID = %d
		   AND post_status IN ('publish','draft','pending','private','future')",
		$only_id
	) );
} else {
	$rows = $wpdb->get_results(
		"SELECT ID, post_content FROM {$wpdb->posts}
		 WHERE post_status IN ('publish','draft','pending','private','future')
		   AND post_content LIKE '%wp:momentive/accordion%'
		 ORDER BY ID"
	);
}

if ( empty( $rows ) ) {
	WP_CLI::success( 'No posts with accordion blocks found.' );
	return;
}

WP_CLI::log( sprintf( 'Found %d post(s) containing accordion blocks. Scanning…', count( $rows ) ) );

// ── Helpers ───────────────────────────────────────────────────────────────────

/**
 * Clean a single question string: strip tags, decode HTML entities, trim.
 * Returns the original unchanged if it was already clean.
 */
function msw_clean_question( string $question ): string {
	$clean = trim( html_entity_decode( wp_strip_all_tags( $question ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	return $clean;
}

/**
 * Recursively walk a parsed block tree, mutating accordion item questions.
 * Returns [ $blocks, $changed_count ].
 *
 * @param array $blocks Parsed block array from parse_blocks().
 * @param int   $post_id For logging.
 */
function msw_patch_accordion_questions( array $blocks, int $post_id ): array {
	$total_changed = 0;

	foreach ( $blocks as &$block ) {
		// Recurse into inner blocks first (accordion could be inside a group/columns).
		if ( ! empty( $block['innerBlocks'] ) ) {
			[ $block['innerBlocks'], $changed ] = msw_patch_accordion_questions( $block['innerBlocks'], $post_id );
			$total_changed += $changed;
		}

		if ( ( $block['blockName'] ?? '' ) !== 'momentive/accordion' ) {
			continue;
		}

		$items = $block['attrs']['items'] ?? [];
		if ( empty( $items ) ) {
			continue;
		}

		foreach ( $items as $i => &$item ) {
			$original = $item['question'] ?? '';
			if ( $original === '' ) continue;

			$clean = msw_clean_question( $original );

			if ( $clean === $original ) continue;

			WP_CLI::log( sprintf(
				'  [ID %d] item %d: "%s" → "%s"',
				$post_id,
				$i + 1,
				$original,
				$clean
			) );

			$item['question'] = $clean;
			$total_changed++;
		}
		unset( $item );

		$block['attrs']['items'] = $items;
	}
	unset( $block );

	return [ $blocks, $total_changed ];
}

// ── Process ───────────────────────────────────────────────────────────────────

$posts_updated = 0;
$posts_skipped = 0;
$posts_errored = 0;
$questions_fixed = 0;

foreach ( $rows as $row ) {
	$post_id = (int) $row->ID;

	$blocks = parse_blocks( $row->post_content );
	[ $patched_blocks, $changed ] = msw_patch_accordion_questions( $blocks, $post_id );

	if ( $changed === 0 ) {
		$posts_skipped++;
		continue;
	}

	$questions_fixed += $changed;

	if ( $dry_run ) {
		$posts_updated++;
		continue;
	}

	$new_content = serialize_blocks( $patched_blocks );

	$result = wp_update_post( wp_slash( [
		'ID'           => $post_id,
		'post_content' => $new_content,
	] ), true );

	if ( is_wp_error( $result ) ) {
		WP_CLI::warning( sprintf( '  → ERROR on ID %d: %s', $post_id, $result->get_error_message() ) );
		$posts_errored++;
	} else {
		$posts_updated++;
	}
}

// ── Summary ───────────────────────────────────────────────────────────────────

WP_CLI::log( '' );
WP_CLI::log( '── Summary ──────────────────────────────────────' );
WP_CLI::log( sprintf( '  %-20s %d', ( $dry_run ? 'Posts to update:' : 'Posts updated:' ), $posts_updated ) );
WP_CLI::log( sprintf( '  %-20s %d  (no tagged questions)', 'Posts skipped:', $posts_skipped ) );
WP_CLI::log( sprintf( '  %-20s %d', 'Questions fixed:', $questions_fixed ) );
if ( $posts_errored ) {
	WP_CLI::warning( sprintf( '  %-20s %d', 'Errors:', $posts_errored ) );
}

if ( $dry_run && $posts_updated > 0 ) {
	WP_CLI::log( '' );
	WP_CLI::log( 'Re-run with the `live` token to apply changes:' );
	WP_CLI::log( '  wp eval-file patch-accordion-question-tags.php live' );
}

WP_CLI::success( 'Done.' );
