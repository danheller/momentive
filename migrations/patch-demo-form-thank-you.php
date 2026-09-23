<?php
/**
 * patch-demo-form-thank-you.php
 *
 * Two modes:
 *
 * APPLY MODE (default)
 *   Enables `redirect_to_thank_you` on every acf/hubspot-form block on
 *   `solutions` and `product` posts. These always redirect to the demo
 *   thank-you page — no individual checking needed.
 *
 *   Gated content types (whitepaper, guide, infographic, toolkit,
 *   product-overview, webinar, etc.) are never touched — their forms redirect
 *   to the resource, not /demo/thank-you/.
 *
 *   Pages and blog posts are intentionally excluded from the auto-apply.
 *   Some pages are gated content "under the guise of a page" and need
 *   individual review. Use audit mode (below) to get that list.
 *
 * AUDIT MODE  (pass `audit` as a positional arg)
 *   Scans `page` and `post` types for acf/hubspot-form blocks and prints a
 *   report — post ID, type, title, permalink, form mode (standard/two-step/
 *   button-modal), and whether redirect_to_thank_you is already set — so you
 *   can decide per-page before running a targeted apply.
 *
 * HOW THE FLAG WORKS PER FORM MODE
 * ---------------------------------
 * Standard embed  – PHP generates a clean hbspt.forms.create() with an
 *                   onFormSubmit redirect to /demo/thank-you/.
 * Two-step modal  – JS (hubspot.js initBlock) reads data-redirect-to-thank-you
 *                   and adds the same redirect callback when rendering the form.
 * Button-modal    – Same; JS (initButtonModal) handles it.
 * All three modes are fully supported.
 *
 * Run with WP-CLI:
 *   wp eval-file migrations/patch-demo-form-thank-you.php                # dry run (apply)
 *   wp eval-file migrations/patch-demo-form-thank-you.php live           # apply + write
 *   wp eval-file migrations/patch-demo-form-thank-you.php live only=123  # one post
 *   wp eval-file migrations/patch-demo-form-thank-you.php audit          # list pages/posts
 *
 * Dry-run is the default for apply mode. Audit mode is always read-only.
 * Uses scoped regex on post_content — not parse_blocks()/serialize_blocks() —
 * to avoid corrupting unrelated blocks in the same post.
 */

// ---------------------------------------------------------------------------
// CLI arg parsing
// ---------------------------------------------------------------------------

$args     = $args ?? [];
$audit    = in_array( 'audit', $args, true );
$debug    = in_array( 'debug', $args, true );   // dumps raw block JSON for diagnosis
$live     = ! $audit && ! $debug && ( in_array( 'live', $args, true ) || getenv( 'MOMENTIVE_LIVE' ) === '1' );
$only_id  = null;
foreach ( $args as $arg ) {
	if ( str_starts_with( $arg, 'only=' ) ) {
		$only_id = (int) substr( $arg, 5 );
	}
}

// ---------------------------------------------------------------------------
// Field keys
// ---------------------------------------------------------------------------

const PATCH_TY_FK_EMBED        = 'field_6a2873ba3bf87';  // hubspot_embed_code
const PATCH_TY_FK_TWOSTEP      = 'field_6a35626f3a11b';  // two_step
const PATCH_TY_FK_BUTTON_MODAL = 'field_6a2873ba3bf88';  // button_modal
const PATCH_TY_FK_REDIRECT     = 'field_6b2873ba3bf90';  // redirect_to_thank_you

// ---------------------------------------------------------------------------
// Post types
// ---------------------------------------------------------------------------

// Apply globally — these always use the demo thank-you redirect.
const PATCH_TY_APPLY_TYPES = [ 'solutions', 'product' ];

// Audit-only — need individual review before enabling.
const PATCH_TY_AUDIT_TYPES = [ 'page', 'post' ];

// ---------------------------------------------------------------------------
// DB query helper
// ---------------------------------------------------------------------------

function patch_ty_get_candidate_ids( array $post_types, ?int $only_id ): array {
	global $wpdb;

	if ( $only_id ) {
		return [ $only_id ];
	}

	$type_placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );

	// Two separate queries — one for each string — then union to cover posts
	// that have a demo-form group but no hubspot-form block (edge case), or
	// hubspot-form blocks without the group wrapper.
	$ids_hs = $wpdb->get_col( $wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts}
		 WHERE post_type IN ($type_placeholders)
		   AND post_status IN ('publish','draft')
		   AND post_content LIKE %s",
		array_merge( $post_types, [ '%acf/hubspot-form%' ] )
	) );
	$ids_df = $wpdb->get_col( $wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts}
		 WHERE post_type IN ($type_placeholders)
		   AND post_status IN ('publish','draft')
		   AND post_content LIKE %s",
		array_merge( $post_types, [ '%demo-form is-style-ellipse-bottom%' ] )
	) );
	return array_values( array_unique( array_merge( $ids_hs, $ids_df ) ) );
}

// ---------------------------------------------------------------------------
// Block comment regex
// ---------------------------------------------------------------------------

// Non-greedy match between the block name and the closing /-->.
// A brace-balanced pattern breaks here because HubSpot embed codes (stored as
// JSON string values) contain { and } characters — e.g. hbspt.forms.create({...}).
// WordPress block comments are always single-line and never contain -->, so a
// simple non-greedy capture is safe and correct.
const PATCH_TY_BLOCK_RE = '/<!--\s*wp:acf\/hubspot-form\s+(.+?)\s*\/-->/';

// ---------------------------------------------------------------------------
// AUDIT MODE
// ---------------------------------------------------------------------------

if ( $audit ) {
	WP_CLI::log( 'AUDIT — HubSpot forms on pages and blog posts' );
	WP_CLI::log( str_repeat( '-', 72 ) );

	$ids = patch_ty_get_candidate_ids( PATCH_TY_AUDIT_TYPES, $only_id );

	if ( ! $ids ) {
		WP_CLI::log( 'No posts found with acf/hubspot-form blocks.' );
		return;
	}

	$count = 0;

	foreach ( $ids as $post_id ) {
		$post    = get_post( (int) $post_id );
		if ( ! $post || ! str_contains( $post->post_content, 'acf/hubspot-form' ) ) continue;

		if ( ! preg_match_all( PATCH_TY_BLOCK_RE, $post->post_content, $matches, PREG_SET_ORDER ) ) {
			continue;
		}

		$permalink = get_permalink( $post_id ) ?: '(no permalink)';

		foreach ( $matches as $match ) {
			$attrs = json_decode( $match[1], true );
			$data  = is_array( $attrs ) ? ( $attrs['data'] ?? [] ) : [];

			$mode = 'standard';
			if ( ( $data[ PATCH_TY_FK_TWOSTEP ]      ?? '' ) === '1' ) $mode = 'two-step';
			elseif ( ( $data[ PATCH_TY_FK_BUTTON_MODAL ] ?? '' ) === '1' ) $mode = 'button-modal';

			$already_set = ( $data[ PATCH_TY_FK_REDIRECT ] ?? '' ) === '1' ? 'YES' : 'no';
			$has_embed   = ! empty( $data[ PATCH_TY_FK_EMBED ] ) ? 'yes' : 'no embed';

			WP_CLI::log( sprintf(
				'  [%s] Post %d (%s) — "%s"',
				$already_set === 'YES' ? '✓ already set' : '  needs review',
				$post_id,
				$post->post_type,
				get_the_title( $post_id )
			) );
			WP_CLI::log( sprintf(
				'          Mode: %-14s  Embed: %-8s  URL: %s',
				$mode,
				$has_embed,
				$permalink
			) );
			$count++;
		}
	}

	WP_CLI::log( '' );
	WP_CLI::log( "Total blocks found: {$count}" );
	WP_CLI::log( 'Review each URL above, then run apply mode with `only=<ID>` for ones that should redirect.' );
	return;
}

// ---------------------------------------------------------------------------
// DEBUG MODE  — dumps raw block comment JSON keys for diagnosis.
// Usage: wp eval-file migrations/patch-demo-form-thank-you.php debug only=<ID>
// ---------------------------------------------------------------------------

if ( $debug ) {
	$ids = $only_id ? [ $only_id ] : array_slice( patch_ty_get_candidate_ids( PATCH_TY_APPLY_TYPES, null ), 0, 3 );
	WP_CLI::log( 'DEBUG — inspecting ' . count( $ids ) . ' post(s)' );

	foreach ( $ids as $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post ) continue;

		WP_CLI::log( "\nPost {$post_id} ({$post->post_type}): " . get_the_title( $post_id ) );

		if ( ! preg_match_all( PATCH_TY_BLOCK_RE, $post->post_content, $matches, PREG_SET_ORDER ) ) {
			WP_CLI::log( '  No acf/hubspot-form block comments matched by regex.' );
			WP_CLI::log( '  post_content contains "acf/hubspot-form": ' . ( str_contains( $post->post_content, 'acf/hubspot-form' ) ? 'yes' : 'no' ) );
			// Show 200 chars around the first occurrence.
			$pos = strpos( $post->post_content, 'acf/hubspot-form' );
			if ( $pos !== false ) {
				WP_CLI::log( '  Raw excerpt: ' . substr( $post->post_content, max( 0, $pos - 20 ), 300 ) );
			}
			continue;
		}

		foreach ( $matches as $i => $match ) {
			$json_str = $match[1];
			$attrs    = json_decode( $json_str, true );
			WP_CLI::log( "  Block #{$i}: json_decode " . ( is_array( $attrs ) ? 'OK' : 'FAILED (error: ' . json_last_error_msg() . ')' ) );
			if ( is_array( $attrs ) ) {
				WP_CLI::log( '    Top-level keys: ' . implode( ', ', array_keys( $attrs ) ) );
				if ( isset( $attrs['data'] ) ) {
					WP_CLI::log( '    data keys: ' . implode( ', ', array_keys( $attrs['data'] ) ) );
					foreach ( $attrs['data'] as $k => $v ) {
						$display = is_string( $v ) ? ( strlen( $v ) > 80 ? substr( $v, 0, 80 ) . '…' : $v ) : json_encode( $v );
						WP_CLI::log( "      {$k}: {$display}" );
					}
				} else {
					WP_CLI::log( '    No "data" key in decoded attrs.' );
				}
			} else {
				// json_decode failed — show raw captured JSON (truncated).
				WP_CLI::log( '    Raw JSON (first 300 chars): ' . substr( $json_str, 0, 300 ) );
			}
		}
	}
	return;
}

// ---------------------------------------------------------------------------
// APPLY MODE
// ---------------------------------------------------------------------------

WP_CLI::log( sprintf(
	'%s mode — post types: %s',
	$live ? 'LIVE' : 'Dry-run',
	implode( ', ', PATCH_TY_APPLY_TYPES )
) );

$candidate_ids = patch_ty_get_candidate_ids( PATCH_TY_APPLY_TYPES, $only_id );

WP_CLI::log( sprintf( '%d post(s) to inspect.', count( $candidate_ids ) ) );

// Blocks can be stored in two formats depending on whether they went through
// the Gutenberg editor (field-name format) or were written programmatically by
// the migration script (field-key-direct format). Both are valid ACF block data;
// this script detects which is in use per-block and reads/writes accordingly.
//
// Field-name format  (editor-saved):   { "hubspot_embed_code": "...", "_hubspot_embed_code": "field_6a..." }
// Field-key-direct format (migration): { "field_6a2873ba3bf87": "..." }

$skipped_already_set = 0;
$skipped_no_embed    = 0;
$blocks_updated      = 0;
$anchors_added       = 0;
$posts_updated       = 0;
$errors              = [];

foreach ( $candidate_ids as $post_id ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) continue;

	$content = $post->post_content;
	if ( ! str_contains( $content, 'acf/hubspot-form' ) && ! str_contains( $content, 'demo-form is-style-ellipse-bottom' ) ) continue;

	$new_content   = $content;
	$post_modified = false;

	// ---- Pass 1: redirect_to_thank_you on acf/hubspot-form blocks ----------

	if ( preg_match_all( PATCH_TY_BLOCK_RE, $content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$full_comment = $match[0];
			$json_str     = $match[1];

			$attrs = json_decode( $json_str, true );
			if ( ! is_array( $attrs ) || ! isset( $attrs['data'] ) ) {
				WP_CLI::warning( "  Post {$post_id}: could not decode block attrs — skipping block." );
				continue;
			}

			$data = $attrs['data'];

			// Detect storage format: field-name or field-key-direct.
			// The field-name format always includes the underscore-prefixed mapping key.
			$fn_format = isset( $data['hubspot_embed_code'] );

			$embed_key    = $fn_format ? 'hubspot_embed_code'    : PATCH_TY_FK_EMBED;
			$redirect_key = $fn_format ? 'redirect_to_thank_you' : PATCH_TY_FK_REDIRECT;
			$twostep_key  = $fn_format ? 'two_step'              : PATCH_TY_FK_TWOSTEP;
			$modal_key    = $fn_format ? 'button_modal'          : PATCH_TY_FK_BUTTON_MODAL;

			// Already enabled — skip (idempotent).
			if ( ( $data[ $redirect_key ] ?? '' ) === '1' ) {
				$skipped_already_set++;
				continue;
			}

			// Must have an embed code to be a real form.
			if ( empty( $data[ $embed_key ] ) ) {
				$skipped_no_embed++;
				WP_CLI::log( "  Post {$post_id}: block has no embed code — skipping." );
				continue;
			}

			// Enable the flag.
			$data[ $redirect_key ] = '1';
			if ( $fn_format ) {
				// In field-name format, the underscore-prefixed mapping must be present
				// so ACF can resolve the field key when the block is next edited.
				$data['_redirect_to_thank_you'] = PATCH_TY_FK_REDIRECT;
			}
			$attrs['data'] = $data;

			$new_json    = wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$new_comment = '<!-- wp:acf/hubspot-form ' . $new_json . ' /-->';

			$replaced = str_replace( $full_comment, $new_comment, $new_content );
			if ( $replaced === $new_content ) {
				WP_CLI::warning( "  Post {$post_id}: str_replace found no match — skipping block." );
				continue;
			}

			$new_content   = $replaced;
			$post_modified = true;
			$blocks_updated++;

			$mode = 'standard';
			if ( ( $data[ $twostep_key ] ?? '' ) === '1' ) $mode = 'two-step';
			elseif ( ( $data[ $modal_key ] ?? '' ) === '1' ) $mode = 'button-modal';

			WP_CLI::log( sprintf(
				'  Post %d (%s) "%s": enabling redirect_to_thank_you [%s].',
				$post_id,
				$post->post_type,
				get_the_title( $post_id ),
				$mode
			) );
		}
	}

	// ---- Pass 2: anchor="form" on demo-form group containers ---------------
	// The opening block comment for these groups is always its own line and
	// always contains the literal class string. No JSON parsing needed — a
	// simple string replacement is safe and reliable.

	$lines_out    = [];
	$anchor_added = 0;

	foreach ( explode( "\n", $new_content ) as $line ) {
		if (
			str_contains( $line, 'wp:group' )
			&& str_contains( $line, 'demo-form is-style-ellipse-bottom' )
			&& ! str_contains( $line, '"anchor"' )
			&& ! str_contains( $line, '/-->' )   // not self-closing
		) {
			$line = str_replace(
				'<!-- wp:group {',
				'<!-- wp:group {"anchor":"form",',
				$line
			);
			$anchor_added++;
			$post_modified = true;
		}
		$lines_out[] = $line;
	}

	if ( $anchor_added ) {
		$new_content   = implode( "\n", $lines_out );
		$anchors_added += $anchor_added;
		WP_CLI::log( sprintf(
			'  Post %d (%s) "%s": added anchor="form" to %d demo-form group(s).',
			$post_id,
			$post->post_type,
			get_the_title( $post_id ),
			$anchor_added
		) );
	}

	// ---- Write -------------------------------------------------------------

	if ( ! $post_modified ) continue;

	if ( $live ) {
		$result = wp_update_post( wp_slash( [
			'ID'           => (int) $post_id,
			'post_content' => $new_content,
		] ), true );

		if ( is_wp_error( $result ) ) {
			$errors[] = "Post {$post_id}: " . $result->get_error_message();
			WP_CLI::warning( "  Post {$post_id}: update failed — " . $result->get_error_message() );
		} else {
			$posts_updated++;
		}
	} else {
		$posts_updated++;
	}
}

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '=== Summary ===' );
WP_CLI::log( "  Posts touched:                    {$posts_updated}" );
WP_CLI::log( "  redirect_to_thank_you set:        {$blocks_updated}" );
WP_CLI::log( "  anchor=\"form\" added:              {$anchors_added}" );
WP_CLI::log( "  Blocks already set (skip):        {$skipped_already_set}" );
WP_CLI::log( "  Blocks no embed (skip):           {$skipped_no_embed}" );

if ( $errors ) {
	foreach ( $errors as $e ) {
		WP_CLI::warning( "  Error: {$e}" );
	}
}

if ( ! $live ) {
	WP_CLI::log( '' );
	WP_CLI::log( 'Dry run — no posts were modified. Pass `live` to write.' );
	WP_CLI::log( 'To review pages and blog posts first, run: wp eval-file migrations/patch-demo-form-thank-you.php audit' );
}
