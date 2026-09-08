<?php
/**
 * Patch: enable the FAQ schema toggle on accordion blocks that are preceded
 * by an FAQ-related heading.
 *
 * Detection rule: in the same sibling block list, within 1–2 non-null blocks
 * before a momentive/accordion, there must be a core/heading whose text
 * content contains "faq", "faqs", or "frequently asked" (case-insensitive).
 * A single core/paragraph between the heading and the accordion is allowed.
 * Accordions that already have faqSchema: true are skipped.
 *
 * "Non-null blocks" means whitespace/delimiter entries that parse_blocks()
 * inserts between real blocks (blockName === null) are ignored when counting
 * the gap.
 *
 * The script recurses into inner block arrays (accordion inside a group or
 * columns) and also checks headings that are siblings of a containing group
 * when the accordion is that group's first meaningful child — a common pattern
 * where an editor wraps the heading + accordion in a group for background
 * colour. This outer-sibling check is deliberately limited to one level up
 * to stay conservative.
 *
 * Usage (WP-CLI, run from the theme's migrations/ directory):
 *   wp eval-file patch-accordion-faq-schema.php                # dry run (default)
 *   wp eval-file patch-accordion-faq-schema.php live           # writes changes
 *   wp eval-file patch-accordion-faq-schema.php live only=1234 # single post ID
 *
 * Conventions:
 *   - Dry-run by default; `live` positional arg enables writes.
 *   - `only=<id>` limits to one post for quick spot-checking.
 *   - End-of-run summary: posts updated / skipped / errored.
 *   - Idempotent: re-running when faqSchema is already true is a no-op.
 *   - Uses wp_slash() around post_content per the wp_update_post convention.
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
 * Return true if a parsed block is a core/heading whose text contains an
 * FAQ-related phrase.
 */
function msw_is_faq_heading( array $block ): bool {
	if ( ( $block['blockName'] ?? '' ) !== 'core/heading' ) {
		return false;
	}
	$text = strtolower( trim( wp_strip_all_tags( $block['innerHTML'] ?? '' ) ) );
	return (
		str_contains( $text, 'faq'              ) ||
		str_contains( $text, 'frequently asked' )
	);
}

/**
 * Return true if a parsed block is a core/paragraph (allowed as a gap between
 * the heading and the accordion).
 */
function msw_is_paragraph( array $block ): bool {
	return ( $block['blockName'] ?? '' ) === 'core/paragraph';
}

/**
 * Given a flat block array and an index, return up to $count non-null blocks
 * that appear before that index, nearest-first.
 *
 * parse_blocks() inserts null-blockName entries for whitespace between blocks;
 * these are skipped so the look-back counts only real blocks.
 */
function msw_preceding_blocks( array $blocks, int $index, int $count ): array {
	$result = [];
	for ( $i = $index - 1; $i >= 0 && count( $result ) < $count; $i-- ) {
		if ( ( $blocks[ $i ]['blockName'] ?? null ) !== null ) {
			$result[] = $blocks[ $i ];
		}
	}
	return $result; // index 0 = immediately preceding, 1 = one further back
}

/**
 * Check if an accordion at $index in $siblings should have faqSchema enabled,
 * based on the sibling context and optionally a list of outer siblings
 * (when the accordion is nested inside a wrapping group).
 *
 * Returns true if a matching FAQ heading is found within the allowed gap.
 */
function msw_accordion_has_faq_context( array $siblings, int $index, array $outer_siblings = [], int $outer_index = -1 ): bool {

	// Look back up to 2 real blocks in the same sibling list.
	$prev = msw_preceding_blocks( $siblings, $index, 2 );

	// [heading] directly before the accordion.
	if ( isset( $prev[0] ) && msw_is_faq_heading( $prev[0] ) ) {
		return true;
	}

	// [heading] [paragraph] accordion  (paragraph is the immediate predecessor).
	if (
		isset( $prev[0] ) && msw_is_paragraph( $prev[0] ) &&
		isset( $prev[1] ) && msw_is_faq_heading( $prev[1] )
	) {
		return true;
	}

	// If the accordion is inside a wrapping block (group, columns cell, etc.),
	// also check siblings of that outer wrapper — limited to one level up.
	if ( $outer_index >= 0 && ! empty( $outer_siblings ) ) {
		$outer_prev = msw_preceding_blocks( $outer_siblings, $outer_index, 2 );

		if ( isset( $outer_prev[0] ) && msw_is_faq_heading( $outer_prev[0] ) ) {
			return true;
		}
		if (
			isset( $outer_prev[0] ) && msw_is_paragraph( $outer_prev[0] ) &&
			isset( $outer_prev[1] ) && msw_is_faq_heading( $outer_prev[1] )
		) {
			return true;
		}
	}

	return false;
}

/**
 * Recursively walk a block tree, enabling faqSchema on qualifying accordions.
 *
 * Returns [ $blocks, $changed_count ].
 *
 * @param array $blocks       The block array to walk (top-level or innerBlocks).
 * @param int   $post_id      For log output.
 * @param array $outer_blocks Sibling list one level up (empty at top level).
 * @param int   $outer_index  Index of the containing block in $outer_blocks.
 */
function msw_enable_faq_schema( array $blocks, int $post_id, array $outer_blocks = [], int $outer_index = -1 ): array {
	$total_changed = 0;

	foreach ( $blocks as $i => &$block ) {

		// Recurse into inner blocks, passing this block's sibling context as
		// the outer context for its children.
		if ( ! empty( $block['innerBlocks'] ) ) {
			[ $block['innerBlocks'], $changed ] = msw_enable_faq_schema(
				$block['innerBlocks'],
				$post_id,
				$blocks,   // current list becomes the outer list for children
				$i
			);
			$total_changed += $changed;
		}

		if ( ( $block['blockName'] ?? '' ) !== 'momentive/accordion' ) {
			continue;
		}

		// Already enabled — skip.
		if ( ! empty( $block['attrs']['faqSchema'] ) ) {
			continue;
		}

		if ( ! msw_accordion_has_faq_context( $blocks, $i, $outer_blocks, $outer_index ) ) {
			continue;
		}

		// Determine a readable label for the log.
		$question_preview = '';
		if ( ! empty( $block['attrs']['items'][0]['question'] ) ) {
			$q = wp_strip_all_tags( $block['attrs']['items'][0]['question'] );
			$question_preview = ' (first Q: "' . mb_strimwidth( $q, 0, 60, '…' ) . '")';
		} elseif ( ! empty( $block['attrs']['queryMode'] ) ) {
			$question_preview = ' (query mode)';
		}

		WP_CLI::log( sprintf(
			'  [ID %d] accordion at index %d — enabling faqSchema%s',
			$post_id,
			$i,
			$question_preview
		) );

		$block['attrs']['faqSchema'] = true;
		$total_changed++;
	}
	unset( $block );

	return [ $blocks, $total_changed ];
}

// ── Process ───────────────────────────────────────────────────────────────────

$posts_updated  = 0;
$posts_skipped  = 0;
$posts_errored  = 0;
$accordions_enabled = 0;

foreach ( $rows as $row ) {
	$post_id = (int) $row->ID;

	$blocks = parse_blocks( $row->post_content );
	[ $patched_blocks, $changed ] = msw_enable_faq_schema( $blocks, $post_id );

	if ( $changed === 0 ) {
		$posts_skipped++;
		continue;
	}

	$accordions_enabled += $changed;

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
WP_CLI::log( sprintf( '  %-24s %d', ( $dry_run ? 'Posts to update:' : 'Posts updated:' ), $posts_updated ) );
WP_CLI::log( sprintf( '  %-24s %d  (no qualifying accordions)', 'Posts skipped:', $posts_skipped ) );
WP_CLI::log( sprintf( '  %-24s %d', 'Accordions to enable:', $accordions_enabled ) );
if ( $posts_errored ) {
	WP_CLI::warning( sprintf( '  %-24s %d', 'Errors:', $posts_errored ) );
}

if ( $dry_run && $posts_updated > 0 ) {
	WP_CLI::log( '' );
	WP_CLI::log( 'Re-run with the `live` token to apply changes:' );
	WP_CLI::log( '  wp eval-file patch-accordion-faq-schema.php live' );
}

WP_CLI::success( 'Done.' );
