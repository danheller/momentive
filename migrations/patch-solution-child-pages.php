<?php
/**
 * patch-solution-child-pages.php
 *
 * Post-migration fixes for solution child pages, based on common issues found
 * during manual review. All changes are scoped regex replacements — NOT a
 * full parse_blocks()/serialize_blocks() round-trip (which risks "unexpected
 * or invalid content" validation errors on unrelated blocks elsewhere in the
 * same post; see CLAUDE.md's swoop-heading-cleanup rationale). Every fix is
 * idempotent: re-running this script on an already-patched post is safe.
 *
 * FIXES APPLIED
 * ─────────────
 *  1. Hero swoop heading fontSize: xxx-large → display.
 *  2. Icon-style accordion (selling-points section): add openFirst:true.
 *  3. Features section — intro group: add alignfull + neutral background,
 *     add x-small bottom margin to the section heading, add fontSize:medium
 *     to the section description paragraph.
 *  4. Features section — to-edge (media-text) groups: add margin:0, alternate
 *     backgroundColor (1st = neutral, 2nd = none, 3rd = neutral …),
 *     set h3 headings inside media-text to fontSize:xx-large.
 *  5. FAQ wrapper: wrap the faq-wrapper group in an alignfull group with the
 *     white-to-superlight gradient background. Also strips "style":"default"
 *     from the FAQ accordion (it's the default value; removing it is harmless).
 *  6. Demo form group: add anchor="form" so the hero button's #form link works.
 *  7. HubSpot form in the demo section: set redirect_to_thank_you = 1.
 *     Handles both field-key-direct format (from the migration script) and
 *     name+key format (after the post has been saved through the editor).
 *  8. Post excerpt: set post_excerpt from the legacy WXR field
 *     "event_sub_-_card_description", unless the excerpt is already set.
 *     Requires the legacy solutions WXR file (same one migrate-solutions.php
 *     uses); gracefully skipped if the file isn't found.
 *  9. Post title cleanup: strip non-breaking spaces and other invisible Unicode
 *     characters ( , ­, ​–‍, ﻿) from post_title.
 *
 * CAVEATS
 * ───────
 *  Fix 3/4: The intro block is identified by its exact migration-output block
 *  comment. Hand-edited intro groups may not match. The alternating-background
 *  logic always starts at "neutral" for the first to-edge group — if the block
 *  immediately preceding the features section already has a neutral background,
 *  run the patch on that one post with `start-neutral=0` to start with no
 *  background instead.
 *
 *  Fix 4 (features-overview list block): After patching, the last to-edge
 *  group will typically be neutral, which creates visual continuity with the
 *  features-overview / list block that follows. If the list block also has a
 *  neutral backgroundColor, you may want to remove it manually (the migration
 *  gives it neutral; many hand-edited pages do not have it). This script does
 *  not touch the list block, since it can't reliably detect it.
 *
 *  Fix 5: The `white-to-superlight` gradient preset name is assumed to exist
 *  in theme.json. Verify against your theme.json if the gradient looks wrong.
 *
 * USAGE
 * ─────
 *  wp eval-file migrations/patch-solution-child-pages.php                    # dry run (default)
 *  wp eval-file migrations/patch-solution-child-pages.php live               # write changes
 *  wp eval-file migrations/patch-solution-child-pages.php live only=credentialing-software
 *  wp eval-file migrations/patch-solution-child-pages.php live limit=5
 *  wp eval-file migrations/patch-solution-child-pages.php live start-neutral=0
 *    (start-neutral=0 → first to-edge group gets NO background instead of neutral)
 *
 * Flags are POSITIONAL — `wp eval-file` does not accept --flags.
 * No --user needed: no media sideloading, only post_content string patches.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	die( 'Run as: wp eval-file migrations/patch-solution-child-pages.php [live] [only=slug] [limit=n]' . PHP_EOL );
}

/* =========================================================================
 * Constants
 * ====================================================================== */

// ACF field key for "redirect to thank you page" on the hubspot-form block.
// Sourced from the after.html reference (Daniel, 2026-09-07).
const MOMENTIVE_PSC_FK_HS_REDIRECT = 'field_6b2873ba3bf90';

/* =========================================================================
 * Flag parsing
 * ====================================================================== */

$_flags       = isset( $args ) && is_array( $args ) ? $args : [];
$dry          = true;
$only         = '';
$limit        = 0;
$start_neutral = true; // true = first to-edge group is neutral; false = first is plain

foreach ( $_flags as $tok ) {
	$tok = ltrim( (string) $tok, '-' );
	if ( in_array( $tok, [ 'live', 'go' ], true ) )                    { $dry           = false; }
	elseif ( in_array( $tok, [ 'dry', 'dry-run', 'dry_run' ], true ) )  { $dry           = true;  }
	elseif ( str_starts_with( $tok, 'only=' ) )                         { $only          = substr( $tok, 5 ); }
	elseif ( str_starts_with( $tok, 'limit=' ) )                        { $limit         = (int) substr( $tok, 6 ); }
	elseif ( 'start-neutral=0' === $tok )                               { $start_neutral = false; }
}

WP_CLI::log( '=====================================================' );
WP_CLI::log( '  Solutions child-page patch' );
WP_CLI::log( '  MODE:          ' . ( $dry ? 'DRY RUN (no writes)' : '*** LIVE — WRITING POSTS ***' ) );
WP_CLI::log( '  start-neutral: ' . ( $start_neutral ? 'yes (1st to-edge = neutral)' : 'no (1st to-edge = plain)' ) );
if ( '' !== $only ) { WP_CLI::log( '  only:          "' . $only . '"' ); }
if ( $limit )        { WP_CLI::log( '  limit:         ' . $limit . ' posts' ); }
WP_CLI::log( '=====================================================' );

/* =========================================================================
 * WXR loader — excerpt map (post_id → card_description)
 * ====================================================================== */

function momentive_psc_load_wxr_excerpts(): array {
	$path = defined( 'MOMENTIVE_SOL_LEGACY_WXR' )
		? MOMENTIVE_SOL_LEGACY_WXR
		: __DIR__ . '/exports/momentivesoftware.solutions.current.2026-09-01.xml';

	if ( ! file_exists( $path ) ) {
		WP_CLI::warning( "Legacy solutions WXR not found at {$path} — post_excerpt fix will be skipped." );
		return [];
	}

	$xml = file_get_contents( $path );
	if ( false === $xml ) {
		WP_CLI::warning( "Could not read legacy solutions WXR — post_excerpt fix will be skipped." );
		return [];
	}

	if ( ! preg_match_all( '#<item>(.*?)</item>#s', $xml, $items ) ) {
		return [];
	}

	$map = []; // post_id (int) → card_description (string)

	foreach ( $items[1] as $item ) {
		if ( false === strpos( $item, '<wp:post_type><![CDATA[solutions]]>' ) ) {
			continue;
		}

		// Post ID (preserved 1-to-1 via import_id in the migration).
		if ( ! preg_match( '#<wp:post_id>(\d+)</wp:post_id>#', $item, $idm ) ) {
			continue;
		}
		$post_id = (int) $idm[1];

		// Read all meta keys.
		$meta = [];
		if ( preg_match_all(
			'#<wp:meta_key><!\[CDATA\[(.*?)\]\]></wp:meta_key>\s*<wp:meta_value><!\[CDATA\[(.*?)\]\]></wp:meta_value>#s',
			$item, $mm, PREG_SET_ORDER
		) ) {
			foreach ( $mm as $pair ) {
				if ( ! array_key_exists( $pair[1], $meta ) ) {
					$meta[ $pair[1] ] = $pair[2];
				}
			}
		}

		$desc = trim( (string) ( $meta['event_sub_-_card_description'] ?? '' ) );
		if ( '' !== $desc ) {
			$map[ $post_id ] = $desc;
		}
	}

	return $map;
}

/* =========================================================================
 * Fix functions — all accept string $content, return modified string,
 * and increment the relevant counter(s) via reference.
 * ====================================================================== */

/**
 * Fix 1: Hero swoop heading fontSize xxx-large → display.
 *
 * The migration emits `"fontSize":"xxx-large"` on the `<!-- wp:heading -->`
 * with `"className":"is-style-has-swoop tucked"`. The rendered HTML gets the
 * corresponding `has-xxx-large-font-size` class on the `<h>` tag.
 *
 * Idempotent: once the comment has `"fontSize":"display"`, the `"xxx-large"`
 * pattern no longer appears, so re-running is a no-op for this heading.
 */
function momentive_psc_fix_hero_fontsize( string $content, int &$count ): string {
	// Fix the block comment JSON.
	$new = preg_replace_callback(
		// Match the heading block comment; `[^<]*?` prevents crossing into HTML.
		'#(<!-- wp:heading )(\{[^<]*?is-style-has-swoop[^<]*?"fontSize":"xxx-large"[^<]*?\}) -->#',
		static function ( array $m ) use ( &$count ): string {
			$count++;
			return $m[1] . str_replace( '"fontSize":"xxx-large"', '"fontSize":"display"', $m[2] ) . ' -->';
		},
		$content
	);

	// Fix the rendered HTML class on the corresponding <h> element.
	$new = preg_replace_callback(
		'#(<h\d[^>]*?is-style-has-swoop[^>]*?) has-xxx-large-font-size([^>]*?>)#',
		static function ( array $m ): string {
			return $m[1] . ' has-display-font-size' . $m[2];
		},
		$new
	);

	return $new;
}

/**
 * Fix 2: Icon-style accordion — add openFirst:true.
 *
 * The selling-points section uses `{"style":"icon","items":[...]}`.
 * After the fix: `{"style":"icon","openFirst":true,"items":[...]}`.
 *
 * The FAQ accordion (`"faqSchema":true`) is NOT given openFirst — that would
 * open the first FAQ answer by default, which is usually unwanted.
 *
 * Idempotent: if `"openFirst":true` is already present the pattern doesn't
 * match (the original has `"style":"icon","items"` without openFirst between).
 */
function momentive_psc_fix_accordion_open_first( string $content, int &$count ): string {
	return preg_replace_callback(
		// Match the icon-style accordion block comment (no openFirst yet).
		'#<!-- wp:momentive/accordion (\{"style":"icon","items":)#',
		static function ( array $m ) use ( &$count ): string {
			$count++;
			return '<!-- wp:momentive/accordion {"style":"icon","openFirst":true,"items":';
		},
		$content
	);
}

/**
 * Fix 3: Features intro group — alignfull + neutral bg + heading/paragraph tweaks.
 *
 * The migration emits a very specific block comment for this group (from
 * momentive_sol_features_block() line 830). We match that exact string so we
 * don't accidentally modify other groups with similar padding.
 *
 * Changes:
 *  • Block comment: add "className":"alignfull" and "backgroundColor":"neutral".
 *  • Outer div: add CSS classes alignfull / has-neutral-background-color /
 *    has-background.
 *  • Inner heading (balance, center): add margin-bottom x-small.
 *  • Inner description paragraph (balance, center): add fontSize medium.
 *
 * Idempotent: the original block comment has no "className" key. Once patched,
 * it starts with `{"className":"alignfull",...}` so the match no longer fires.
 */
function momentive_psc_fix_features_intro( string $content, int &$count ): string {
	// The exact intro group block comment the migration emits.
	$orig_comment = '<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|small"}}},"layout":{"type":"constrained"}} -->';
	$orig_div     = '<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--small)">';

	// Only proceed if this exact comment exists AND contains an eyebrow paragraph
	// (confirming it's the features intro, not some other group with the same style).
	if ( false === strpos( $content, $orig_comment ) ) {
		return $content; // nothing to fix on this post
	}

	return preg_replace_callback(
		// Match the block comment + opening div + all content + closing div/comment.
		// The `.*?` (lazy, /s) stops at the first `<!-- /wp:group -->`, which is
		// safe here because the intro group contains no nested groups.
		'#' . preg_quote( $orig_comment, '#' ) . preg_quote( $orig_div, '#' ) . '(.*?)</div><!-- /wp:group -->#s',
		static function ( array $m ) use ( &$count ): string {
			$inner = $m[1];

			// Only fix groups that genuinely contain an eyebrow (features intro).
			if ( false === strpos( $inner, 'is-style-eyebrow' ) ) {
				return $m[0]; // not the features intro — leave untouched
			}

			$count++;

			// Fix the heading: add margin-bottom x-small (if not already set).
			// Original (from migration):
			//   {"className":"balance","style":{"typography":{"textAlign":"center"}}}
			// Target:
			//   {"className":"balance","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|x-small"}},"typography":{"textAlign":"center"}}}
			if ( false === strpos( $inner, '"spacing":{"margin":{"bottom"' ) ) {
				$inner = str_replace(
					'<!-- wp:heading {"className":"balance","style":{"typography":{"textAlign":"center"}}} --><h2 class="wp-block-heading has-text-align-center balance">',
					'<!-- wp:heading {"className":"balance","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|x-small"}},"typography":{"textAlign":"center"}}} --><h2 class="wp-block-heading has-text-align-center balance" style="margin-bottom:var(--wp--preset--spacing--x-small)">',
					$inner
				);
			}

			// Fix the description paragraph: add fontSize medium (if not already set).
			// Original (from migration):
			//   {"className":"balance","style":{"typography":{"textAlign":"center"}}} --><p class="has-text-align-center balance">
			// Target:
			//   {"className":"balance","style":{"typography":{"textAlign":"center"}},"fontSize":"medium"} --><p class="has-text-align-center balance has-medium-font-size">
			if ( false === strpos( $inner, '"fontSize":"medium"' ) ) {
				$inner = str_replace(
					'<!-- wp:paragraph {"className":"balance","style":{"typography":{"textAlign":"center"}}} --><p class="has-text-align-center balance">',
					'<!-- wp:paragraph {"className":"balance","style":{"typography":{"textAlign":"center"}},"fontSize":"medium"} --><p class="has-text-align-center balance has-medium-font-size">',
					$inner
				);
			}

			return '<!-- wp:group {"className":"alignfull","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|small"}}},"backgroundColor":"neutral","layout":{"type":"constrained"}} -->'
				. '<div class="wp-block-group alignfull has-neutral-background-color has-background" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--small)">'
				. $inner
				. '</div><!-- /wp:group -->';
		},
		$content
	);
}

/**
 * Fix 4: To-edge (media-text) groups — margin zero, alternating background, h3 fontSize.
 *
 * The migration emits to-edge groups as either:
 *   {"className":"to-edge","layout":{"type":"constrained"}}                       (left rows)
 *   {"className":"to-edge","backgroundColor":"neutral","layout":{"type":"constrained"}} (right rows)
 *
 * After patching, ALL to-edge groups get:
 *   • "style":{"spacing":{"margin":{"top":"0","bottom":"0"}}} added.
 *   • backgroundColor alternated: 1st=neutral, 2nd=plain, 3rd=neutral, …
 *     (or inverted if $start_neutral=false).
 *   • h3 headings inside each group: fontSize set to xx-large.
 *
 * Idempotent: already-patched groups have `"margin":{"top":"0"` in their attrs,
 * which is detected and skipped.
 *
 * Note: this also patches to-edge groups that appear outside the features
 * section (e.g. the features-overview-grid section). If that's unwanted,
 * pass the content of just the features section instead. For the typical
 * solution child page structure the to-edge groups are only in features.
 */
function momentive_psc_fix_to_edge_groups( string $content, int &$group_count, int &$h3_count, bool $start_neutral ): string {
	$to_edge_index = 0; // counts only groups that are ACTUALLY patched

	return preg_replace_callback(
		// Match to-edge group block comment (with or without neutral bg),
		// then the opening <div>, the inner content, and the closing <!-- /wp:group -->.
		// [^<]*? prevents crossing out of the block comment (no literal < in JSON).
		// The lazy .*? stops at the first <!-- /wp:group -->, which is correct
		// because to-edge groups contain no nested wp:group blocks.
		'#<!-- wp:group (\{"className":"to-edge"[^<]*?\}) -->(<div[^>]*?>)(.*?)<!-- /wp:group -->#s',
		static function ( array $m ) use ( &$to_edge_index, &$group_count, &$h3_count, $start_neutral ): string {
			$attrs_json = $m[1];
			$opening_div = $m[2];
			$inner       = $m[3];

			// Idempotency: skip groups that already have margin:0.
			if ( false !== strpos( $attrs_json, '"margin"' ) ) {
				return $m[0];
			}

			$to_edge_index++;
			$group_count++;

			// Determine whether this group should be neutral.
			$want_neutral = $start_neutral
				? ( $to_edge_index % 2 === 1 )  // 1st=neutral, 2nd=plain, ...
				: ( $to_edge_index % 2 === 0 );  // 1st=plain, 2nd=neutral, ...

			// Build new block comment attrs.
			$bg_attr = $want_neutral ? ',"backgroundColor":"neutral"' : '';
			$new_attrs = '{"className":"to-edge","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}' . $bg_attr . ',"layout":{"type":"constrained"}}';

			// Build new opening div (replaces old one entirely).
			$bg_class = $want_neutral ? ' has-neutral-background-color has-background' : '';
			$new_div  = '<div class="wp-block-group to-edge' . $bg_class . '" style="margin-top:0;margin-bottom:0">';

			// Fix h3 headings inside the media-text: add fontSize xx-large if missing.
			// Original (from migration):
			//   <!-- wp:heading {"level":3} --><h3 class="wp-block-heading">
			// Target:
			//   <!-- wp:heading {"level":3,"fontSize":"xx-large"} --><h3 class="wp-block-heading has-xx-large-font-size">
			$inner = preg_replace(
				'#<!-- wp:heading \{"level":3\} --><h3 class="wp-block-heading">#',
				'<!-- wp:heading {"level":3,"fontSize":"xx-large"} --><h3 class="wp-block-heading has-xx-large-font-size">',
				$inner,
				-1,
				$replaced
			);
			$h3_count += (int) $replaced;

			return '<!-- wp:group ' . $new_attrs . ' -->' . $new_div . $inner . '<!-- /wp:group -->';
		},
		$content
	);
}

/**
 * Fix 5a: FAQ wrapper — wrap in alignfull group with white-to-superlight gradient.
 *
 * The migration emits the faq-wrapper group as a top-level block. After the
 * fix it is wrapped inside an outer alignfull group that carries the gradient
 * background style.
 *
 * Idempotent: if the outer gradient group already exists (detected by looking
 * for `white-to-superlight` before the faq-wrapper), no change is made.
 */
function momentive_psc_fix_faq_wrapper( string $content, int &$count ): string {
	// Already wrapped?
	if ( false !== strpos( $content, 'white-to-superlight' ) ) {
		return $content; // idempotent
	}

	// Locate the faq-wrapper group. Lazy match to avoid over-consuming content.
	// Safe because faq-wrapper groups contain no nested wp:group blocks.
	return preg_replace_callback(
		'#(<!-- wp:group \{"className":"faq-wrapper"[^<]*?\} -->.*?<!-- /wp:group -->)#s',
		static function ( array $m ) use ( &$count ): string {
			$count++;
			return '<!-- wp:group {"className":"alignfull","style":{"background":{"gradient":"var:preset|gradient|white-to-superlight"}},"layout":{"type":"constrained"}} -->'
				. '<div class="wp-block-group alignfull">'
				. $m[1]
				. '</div><!-- /wp:group -->';
		},
		$content
	);
}

/**
 * Fix 5b: Remove "style":"default" from FAQ accordion.
 *
 * The migration emits `{"style":"default","items":[...],"faqSchema":true}`.
 * "default" is the default value and can be omitted; this matches how the
 * editor saves it after the first manual open+save. The FAQ accordion is
 * identified by the presence of "faqSchema":true.
 *
 * Idempotent: once removed, the pattern `"style":"default","` no longer
 * appears in the block comment.
 */
function momentive_psc_fix_faq_accordion_style( string $content, int &$count ): string {
	return preg_replace_callback(
		'#<!-- wp:momentive/accordion (\{"style":"default",[^<]*?"faqSchema":true[^<]*?\}) /-->#',
		static function ( array $m ) use ( &$count ): string {
			$json = str_replace( '"style":"default",', '', $m[1] );
			$count++;
			return '<!-- wp:momentive/accordion ' . $json . ' /-->';
		},
		$content
	);
}

/**
 * Fix 6: Demo form group — add anchor="form".
 *
 * The migration emits the demo-form group without an anchor. Hero buttons link
 * to "#form", which requires the group to have `anchor:"form"`. Adding the
 * anchor adds both `"anchor":"form"` to the block comment attrs and `id="form"`
 * to the rendered div.
 *
 * Idempotent: if `"anchor":"form"` is already present in the block comment,
 * the pattern won't match (the original ends with `..."layout":{"type":"constrained"}} -->`
 * without an anchor key).
 */
function momentive_psc_fix_demo_form_anchor( string $content, int &$count ): string {
	// Block comment: match demo-form group without anchor already set.
	// The migration always ends the block comment with `,"layout":{"type":"constrained"}} -->`.
	$new = preg_replace_callback(
		'#(<!-- wp:group \{"className":"demo-form[^<]*?,"layout":\{"type":"constrained"\}\}) -->#',
		static function ( array $m ) use ( &$count ): string {
			// Skip if anchor already present (handles edge case where manual edit added it).
			if ( false !== strpos( $m[1], '"anchor"' ) ) {
				return $m[0];
			}
			$count++;
			// Insert anchor just before the closing `}` of the attrs object.
			return rtrim( $m[1], '}' ) . ',"anchor":"form"} -->';
		},
		$content
	);

	// HTML div: add `id="form"` to the opening div of the demo-form group.
	// Only if the div does not already have `id="form"`.
	$new = preg_replace(
		'#<div class="wp-block-group demo-form([^"]*)"(?! id=)#',
		'<div id="form" class="wp-block-group demo-form$1"',
		$new
	);

	return $new;
}

/**
 * Fix 7: HubSpot form redirect_to_thank_you — set to "1".
 *
 * Handles two formats that can appear depending on whether the post has been
 * saved through the block editor since migration:
 *
 *  Format A (field-key-direct, from migration):
 *    data: {"field_6a2873ba3bf87":"...","field_6a35626f3a11b":"0"}
 *    → append ,"field_6b2873ba3bf90":"1" before the data object closes.
 *
 *  Format B (name+key, after editor save):
 *    data: {"hubspot_embed_code":"...","_two_step":"field_6a35626f3a11b"}
 *    → append ,"redirect_to_thank_you":"1","_redirect_to_thank_you":"field_6b2873ba3bf90"
 *
 * Idempotent: skip if redirect_to_thank_you (or the field key equivalent) is
 * already present in the block comment.
 */
function momentive_psc_fix_hubspot_redirect( string $content, int &$count ): string {
	$fk_redirect = MOMENTIVE_PSC_FK_HS_REDIRECT; // field_6b2873ba3bf90

	// Format B: name+key (most common after a manual editor save).
	// The data object ends with `"_two_step":"field_6a35626f3a11b"` before
	// the closing `}` that closes the data sub-object (followed by ,"mode":"preview"}).
	// [^<]*? keeps us inside the block comment (embed code uses < for <).
	$content = preg_replace_callback(
		'#(<!-- wp:acf/hubspot-form [^<]*?"_two_step":"field_6a35626f3a11b")(\},"mode":"preview"\} /-->)#',
		static function ( array $m ) use ( &$count, $fk_redirect ): string {
			if ( false !== strpos( $m[0], '"redirect_to_thank_you"' ) ) {
				return $m[0]; // already set
			}
			$count++;
			return $m[1] . ',"redirect_to_thank_you":"1","_redirect_to_thank_you":"' . $fk_redirect . '"' . $m[2];
		},
		$content
	);

	// Format A: field-key-direct (immediately post-migration, before any editor save).
	// The two_step field key is the second and last field: "field_6a35626f3a11b":"<val>".
	// After the closing `}` of data comes `,"mode":"preview"}`.
	$content = preg_replace_callback(
		'#(<!-- wp:acf/hubspot-form [^<]*?"field_6a35626f3a11b":"[^"]*")(\},"mode":"preview"\} /-->)#',
		static function ( array $m ) use ( &$count, $fk_redirect ): string {
			if ( false !== strpos( $m[0], '"' . $fk_redirect . '"' ) ) {
				return $m[0]; // already set
			}
			$count++;
			return $m[1] . ',"' . $fk_redirect . '":"1"' . $m[2];
		},
		$content
	);

	return $content;
}

/* =========================================================================
 * Build the WXR excerpt map (only loaded once, shared across all posts).
 * ====================================================================== */

$wxr_excerpts = momentive_psc_load_wxr_excerpts();
WP_CLI::log( sprintf(
	'WXR excerpt map: %d post(s) with card_description found.%s',
	count( $wxr_excerpts ),
	empty( $wxr_excerpts ) ? ' (excerpt fix will be skipped)' : ''
) . "\n" );

/* =========================================================================
 * Query migrated solution child posts
 * ====================================================================== */

$query_args = [
	'post_type'           => 'solutions',
	'post_status'         => 'any',
	'posts_per_page'      => $limit > 0 ? $limit : -1,
	'fields'              => 'ids',
	'no_found_rows'       => true,
	'meta_key'            => '_momentive_migration_run',
	// Hub posts (parent=0) are deliberately excluded: they're hand-built
	// and won't have the expected structures. The import_id mechanism means
	// legacy IDs are preserved, so rebuilt child posts always have parent>0.
	'post_parent__not_in' => [ 0 ],
];

if ( '' !== $only ) {
	$query_args['name'] = $only;
	unset( $query_args['posts_per_page'] );
}

$post_ids = get_posts( $query_args );
WP_CLI::log( sprintf( 'Found %d migrated solution child post(s) to check.', count( $post_ids ) ) . "\n" );

/* =========================================================================
 * Main patch loop
 * ====================================================================== */

$summary = [
	'processed'              => 0,
	'posts_content_changed'  => 0,
	'posts_content_unchanged'=> 0,
	'hero_fontsize_fixed'    => 0, // instances, not posts
	'accordion_open_first'   => 0,
	'features_intro_fixed'   => 0,
	'to_edge_groups_fixed'   => 0,
	'to_edge_h3_fixed'       => 0,
	'faq_wrapper_wrapped'    => 0,
	'faq_accordion_style'    => 0,
	'demo_anchor_fixed'      => 0,
	'hubspot_redirect_fixed' => 0,
	'excerpt_written'        => 0,
	'excerpt_already_set'    => 0,
	'excerpt_no_wxr_data'    => 0,
	'title_cleaned'          => 0,
];
$warnings = [];

foreach ( $post_ids as $post_id ) {
	$post_id = (int) $post_id;
	$slug    = get_post_field( 'post_name', $post_id );
	$title   = get_the_title( $post_id );
	$summary['processed']++;

	WP_CLI::log( "[{$post_id}] {$title} ({$slug})" );

	/* ------------------------------------------------------------------
	 * Post content fixes (regex on post_content string)
	 * ---------------------------------------------------------------- */

	$post_content = get_post_field( 'post_content', $post_id );
	$new_content  = $post_content;

	$c_hero    = 0;
	$c_accord  = 0;
	$c_intro   = 0;
	$c_edge    = 0;
	$c_h3      = 0;
	$c_faq_wrap= 0;
	$c_faq_sty = 0;
	$c_anchor  = 0;
	$c_hs_redir= 0;

	$new_content = momentive_psc_fix_hero_fontsize( $new_content, $c_hero );
	$new_content = momentive_psc_fix_accordion_open_first( $new_content, $c_accord );
	$new_content = momentive_psc_fix_features_intro( $new_content, $c_intro );
	$new_content = momentive_psc_fix_to_edge_groups( $new_content, $c_edge, $c_h3, $start_neutral );
	$new_content = momentive_psc_fix_faq_wrapper( $new_content, $c_faq_wrap );
	$new_content = momentive_psc_fix_faq_accordion_style( $new_content, $c_faq_sty );
	$new_content = momentive_psc_fix_demo_form_anchor( $new_content, $c_anchor );
	$new_content = momentive_psc_fix_hubspot_redirect( $new_content, $c_hs_redir );

	$content_changed = ( $new_content !== $post_content );

	if ( $content_changed ) {
		$changes = array_filter( [
			$c_hero     ? "hero-fontsize:{$c_hero}"        : '',
			$c_accord   ? "accordion-openFirst:{$c_accord}" : '',
			$c_intro    ? "features-intro:{$c_intro}"      : '',
			$c_edge     ? "to-edge-groups:{$c_edge}"       : '',
			$c_h3       ? "h3-fontsize:{$c_h3}"            : '',
			$c_faq_wrap ? "faq-wrapper:{$c_faq_wrap}"      : '',
			$c_faq_sty  ? "faq-style:{$c_faq_sty}"        : '',
			$c_anchor   ? "demo-anchor:{$c_anchor}"        : '',
			$c_hs_redir ? "hs-redirect:{$c_hs_redir}"     : '',
		] );
		WP_CLI::log( '  content: ' . implode( ', ', $changes ) );

		$summary['posts_content_changed']++;
		$summary['hero_fontsize_fixed']    += $c_hero;
		$summary['accordion_open_first']   += $c_accord;
		$summary['features_intro_fixed']   += $c_intro;
		$summary['to_edge_groups_fixed']   += $c_edge;
		$summary['to_edge_h3_fixed']       += $c_h3;
		$summary['faq_wrapper_wrapped']    += $c_faq_wrap;
		$summary['faq_accordion_style']    += $c_faq_sty;
		$summary['demo_anchor_fixed']      += $c_anchor;
		$summary['hubspot_redirect_fixed'] += $c_hs_redir;

		if ( ! $dry ) {
			// wp_update_post calls wp_unslash() internally on all post data —
			// wp_slash() here ensures JSON escape sequences already present in
			// block comments (e.g. < in embed codes) survive the unslash
			// pass intact. Same convention as every other patch in this folder.
			$res = wp_update_post( wp_slash( [ 'ID' => $post_id, 'post_content' => $new_content ] ), true );
			if ( is_wp_error( $res ) ) {
				WP_CLI::warning( "  wp_update_post (content) failed: " . $res->get_error_message() );
				$warnings[] = "{$title} ({$slug}): content update failed — " . $res->get_error_message();
			} else {
				clean_post_cache( $post_id );
				WP_CLI::log( '  content: written' );
			}
		} else {
			WP_CLI::log( '  content: [dry] would write' );
		}
	} else {
		WP_CLI::log( '  content: no changes' );
		$summary['posts_content_unchanged']++;
	}

	/* ------------------------------------------------------------------
	 * Fix 8: Post excerpt from WXR (only when currently empty)
	 * ---------------------------------------------------------------- */

	if ( ! empty( $wxr_excerpts ) ) {
		$current_excerpt = get_post_field( 'post_excerpt', $post_id );

		if ( '' !== $current_excerpt ) {
			WP_CLI::log( '  excerpt: already set — no action' );
			$summary['excerpt_already_set']++;
		} elseif ( ! isset( $wxr_excerpts[ $post_id ] ) ) {
			WP_CLI::log( '  excerpt: no card_description in WXR — no action' );
			$summary['excerpt_no_wxr_data']++;
		} else {
			$new_excerpt = $wxr_excerpts[ $post_id ];
			if ( $dry ) {
				WP_CLI::log( '  excerpt: [dry] would write: ' . mb_substr( $new_excerpt, 0, 80 ) . ( mb_strlen( $new_excerpt ) > 80 ? '…' : '' ) );
			} else {
				wp_update_post( [ 'ID' => $post_id, 'post_excerpt' => $new_excerpt ] );
				WP_CLI::log( '  excerpt: written' );
			}
			$summary['excerpt_written']++;
		}
	}

	/* ------------------------------------------------------------------
	 * Fix 9: Post title cleanup — strip invisible Unicode characters
	 * ---------------------------------------------------------------- */

	$raw_title   = get_post_field( 'post_title', $post_id );
	// Strip: non-breaking space (U+00A0), soft hyphen (U+00AD),
	// zero-width spaces (U+200B–U+200D), BOM / zero-width no-break space (U+FEFF).
	$clean_title = preg_replace( '/[\x{00A0}\x{00AD}\x{200B}\x{200C}\x{200D}\x{FEFF}]/u', '', $raw_title );
	$clean_title = trim( $clean_title );

	if ( $clean_title !== $raw_title ) {
		if ( $dry ) {
			WP_CLI::log( '  title: [dry] would clean: "' . $raw_title . '" → "' . $clean_title . '"' );
		} else {
			wp_update_post( [ 'ID' => $post_id, 'post_title' => $clean_title ] );
			WP_CLI::log( '  title: cleaned' );
		}
		$summary['title_cleaned']++;
	}
}

/* =========================================================================
 * Summary
 * ====================================================================== */

WP_CLI::log( "\n== Summary ==" );
foreach ( $summary as $k => $v ) {
	WP_CLI::log( sprintf( '  %-30s %d', $k, $v ) );
}

if ( $warnings ) {
	WP_CLI::log( "\n== Warnings (" . count( $warnings ) . ") ==" );
	foreach ( $warnings as $line ) {
		WP_CLI::warning( '  ' . $line );
	}
}

WP_CLI::success( $dry ? 'Dry run complete. Pass `live` to apply changes.' : 'Patch complete.' );
