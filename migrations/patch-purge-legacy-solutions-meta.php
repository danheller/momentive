<?php
/**
 * Patch: purge legacy Elementor/Crocoblock postmeta from Solutions posts.
 *
 * The original bulk WP Import from the legacy site carried over ~220+
 * Elementor and Crocoblock/JetEngine postmeta keys onto every imported
 * Solutions post. migrate-solutions.php clears the 7 Elementor keys as a
 * side-effect of rebuilding each child's post_content, but it leaves the
 * Crocoblock content keys untouched — those were read during migration and
 * are now dead weight. They cause noise in postmeta searches and, critically,
 * trigger fatal ACF editor errors if a field group is ever created whose
 * field name matches a legacy key (e.g. `accordion_items`), because ACF
 * tries to render the stored array value through a textarea input.
 *
 * Three categories of keys are deleted:
 *
 *   1. Elementor keys — exact list (_elementor_data, _elementor_edit_mode,
 *      _elementor_template_type, _elementor_version, _elementor_page_settings,
 *      _elementor_controls_usage, _elementor_css). Same list as
 *      MOMENTIVE_SOL_ELEMENTOR_META_KEYS in migrate-solutions.php.
 *
 *   2. Crocoblock content keys — identified by the `-_` repeater-separator
 *      that Crocoblock/JetEngine writes into every sub-field key, e.g.
 *      event_sub_hero_-_title, approach_-_0_title, request_a_demo_-_image,
 *      event_sub_features_-_0_icon, benefits_-_0_description, cta_-_label.
 *      No current ACF field name uses this pattern — verified against all
 *      38 acf-json/ field groups before this script was written.
 *
 *   3. Crocoblock section-order keys — keys starting with `_fso_` (the
 *      section visibility and ordering layer the legacy Crocoblock theme
 *      used to gate which sections it actually rendered per post, on top
 *      of each section's own `_enable_section` flag). Like category 2,
 *      no current ACF field name starts with `_fso_`.
 *
 *   4. Exact standalone legacy keys — known legacy keys that don't match
 *      the patterns above:
 *        accordion_items                         Crocoblock benefits accordion
 *        solution_styling_settings_primary_color legacy accent color (pre-ACF)
 *
 * A pre-flight cross-check loads every field name from acf-json/*.json and
 * aborts with WP_CLI::error() if any pattern or exact key would accidentally
 * match a live ACF field — safe to run as a pre-deploy check, no writes.
 *
 * Only `solutions` posts are touched. Hub-tier posts are included — they
 * also received the bulk import and may still carry Elementor keys even
 * though migrate-solutions.php only rebuilds their ACF fields, not their
 * post_content.
 *
 * IDEMPOTENT: re-running after the first live pass is harmless — posts with
 * no matching keys are skipped with a single log line.
 *
 * ---------------------------------------------------------------------------
 * USAGE (flags are POSITIONAL — `wp eval-file` rejects --flags):
 *
 *   wp eval-file migrations/patch-purge-legacy-solutions-meta.php
 *   wp eval-file migrations/patch-purge-legacy-solutions-meta.php live
 *   wp eval-file migrations/patch-purge-legacy-solutions-meta.php live only=budget-software
 *   wp eval-file migrations/patch-purge-legacy-solutions-meta.php live limit=10
 *
 * Dry run is the default. No --user flag needed — no media sideloading.
 * ---------------------------------------------------------------------------
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	die( 'Run as: wp eval-file migrations/patch-purge-legacy-solutions-meta.php [live] [only=slug] [limit=n]' . PHP_EOL );
}

/* ---- Flags ------------------------------------------------------------ */

$_flags = isset( $args ) && is_array( $args ) ? $args : [];
$dry    = true;
$only   = '';
$limit  = 0;

foreach ( $_flags as $tok ) {
	$tok = ltrim( (string) $tok, '-' );
	if ( in_array( $tok, [ 'live', 'go' ], true ) )                    { $dry   = false; }
	elseif ( in_array( $tok, [ 'dry', 'dry-run', 'dry_run' ], true ) ) { $dry   = true;  }
	elseif ( str_starts_with( $tok, 'only=' ) )                        { $only  = substr( $tok, 5 ); }
	elseif ( str_starts_with( $tok, 'limit=' ) )                       { $limit = (int) substr( $tok, 6 ); }
}

WP_CLI::log( '=====================================================' );
WP_CLI::log( '  Patch: purge legacy Elementor/Crocoblock meta' );
WP_CLI::log( '  Scope: solutions post type (all statuses)' );
WP_CLI::log( '  MODE:  ' . ( $dry ? 'DRY RUN (no writes)' : '*** LIVE — DELETING META ***' ) );
if ( '' !== $only ) { WP_CLI::log( '  only:  "' . $only . '"' ); }
if ( $limit )        { WP_CLI::log( '  limit: ' . $limit . ' posts' ); }
WP_CLI::log( '=====================================================' );

/* ---- Legacy key definitions ------------------------------------------ */

/**
 * Category 1: exact Elementor keys.
 * Mirrors MOMENTIVE_SOL_ELEMENTOR_META_KEYS in migrate-solutions.php.
 */
const MPLSM_ELEMENTOR_KEYS = [
	'_elementor_data',
	'_elementor_edit_mode',
	'_elementor_template_type',
	'_elementor_version',
	'_elementor_page_settings',
	'_elementor_controls_usage',
	'_elementor_css',
];

/**
 * Category 4: exact standalone Crocoblock keys not caught by the patterns.
 * accordion_items: the Crocoblock benefits accordion repeater (stores a
 *   serialized array — the direct cause of the fatal ACF textarea error on
 *   post 6223 when a field group claimed the same name).
 * solution_styling_settings_primary_color: the legacy per-post accent color
 *   field that predated the ACF `accent_color` field on the rebuilt site.
 */
const MPLSM_EXACT_CROCO_KEYS = [
	'accordion_items',
	'solution_styling_settings_primary_color',
];

/**
 * Category 2 + 3: pattern-matched Crocoblock keys.
 *
 * `-_` is the Crocoblock/JetEngine repeater separator — every sub-field key
 * the legacy CCT wrote uses it (e.g. event_sub_hero_-_title,
 * approach_-_0_icon, request_a_demo_-_hubspot_form_script).
 *
 * `_fso_` prefixes the section visibility/ordering postmeta layer.
 *
 * Neither pattern appears in any of the 38 current acf-json/ field groups.
 */
function mplsm_is_croco_pattern_key( string $key ): bool {
	return str_contains( $key, '-_' ) || str_starts_with( $key, '_fso_' );
}

/* ---- Pre-flight: verify no pattern collides with live ACF fields ------ */

WP_CLI::log( '' );
WP_CLI::log( 'Pre-flight: loading ACF field names from acf-json/ ...' );

$acf_json_dir    = get_stylesheet_directory() . '/acf-json';
$acf_field_names = [];
$acf_json_files  = glob( $acf_json_dir . '/*.json' ) ?: [];

$acf_collect = null;
$acf_collect = static function ( array $fields ) use ( &$acf_field_names, &$acf_collect ): void {
	foreach ( $fields as $field ) {
		if ( ! empty( $field['name'] ) ) {
			$acf_field_names[] = $field['name'];
		}
		if ( ! empty( $field['sub_fields'] ) ) {
			$acf_collect( $field['sub_fields'] );
		}
		// Flexible content layouts carry their own sub_fields.
		if ( ! empty( $field['layouts'] ) ) {
			foreach ( $field['layouts'] as $layout ) {
				if ( ! empty( $layout['sub_fields'] ) ) {
					$acf_collect( $layout['sub_fields'] );
				}
			}
		}
	}
};

foreach ( $acf_json_files as $json_file ) {
	$decoded = json_decode( (string) file_get_contents( $json_file ), true );
	if ( is_array( $decoded ) ) {
		$acf_collect( $decoded['fields'] ?? [] );
	}
}
$acf_field_names = array_unique( $acf_field_names );

WP_CLI::log( sprintf(
	'  Found %d ACF field names across %d group files.',
	count( $acf_field_names ),
	count( $acf_json_files )
) );

$collisions = [];

foreach ( array_merge( MPLSM_ELEMENTOR_KEYS, MPLSM_EXACT_CROCO_KEYS ) as $key ) {
	if ( in_array( $key, $acf_field_names, true ) ) {
		$collisions[] = sprintf( 'exact key "%s" matches an ACF field name', $key );
	}
}
foreach ( $acf_field_names as $acf_name ) {
	if ( mplsm_is_croco_pattern_key( $acf_name ) ) {
		$collisions[] = sprintf( 'ACF field "%s" matches the Crocoblock pattern — review before running live', $acf_name );
	}
}

if ( ! empty( $collisions ) ) {
	WP_CLI::error(
		"Pre-flight FAILED — collision(s) between legacy key definitions and live ACF fields:\n  "
		. implode( "\n  ", $collisions )
		. "\nUpdate the key lists or patterns above before running live."
	);
}

WP_CLI::log( '  Pre-flight passed — no collisions with ACF fields.' );

/* ---- Build post list -------------------------------------------------- */

$query_args = [
	'post_type'      => 'solutions',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'orderby'        => 'ID',
	'order'          => 'ASC',
	'fields'         => 'ids',
	'no_found_rows'  => true,
];

if ( '' !== $only ) {
	$found = get_page_by_path( $only, OBJECT, 'solutions' );
	if ( ! $found ) {
		WP_CLI::error( "No solutions post found with slug \"$only\"." );
	}
	$query_args['post__in']       = [ (int) $found->ID ];
	$query_args['posts_per_page'] = 1;
}

$post_ids = get_posts( $query_args );

if ( $limit > 0 ) {
	$post_ids = array_slice( $post_ids, 0, $limit );
}

WP_CLI::log( sprintf( "\nProcessing %d solutions post(s)...\n", count( $post_ids ) ) );

/* ---- Main loop -------------------------------------------------------- */

global $wpdb;

$summary = [
	'posts_checked'   => 0,
	'posts_with_hits' => 0,
	'keys_total'      => 0,
];

foreach ( $post_ids as $post_id ) {
	$post  = get_post( $post_id );
	$label = sprintf( '[%d] %s', $post_id, $post->post_title ?? '(no title)' );

	// Fetch all distinct meta keys for this post in one query.
	$all_keys = $wpdb->get_col( $wpdb->prepare(
		"SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE post_id = %d",
		$post_id
	) );

	// Classify.
	$to_delete = [];
	foreach ( $all_keys as $key ) {
		if (
			in_array( $key, MPLSM_ELEMENTOR_KEYS, true )     ||
			in_array( $key, MPLSM_EXACT_CROCO_KEYS, true )   ||
			mplsm_is_croco_pattern_key( $key )
		) {
			$to_delete[] = $key;
		}
	}

	$summary['posts_checked']++;

	if ( empty( $to_delete ) ) {
		WP_CLI::log( $label . ' — no legacy keys, skip.' );
		continue;
	}

	$summary['posts_with_hits']++;
	$summary['keys_total'] += count( $to_delete );

	WP_CLI::log( sprintf(
		'%s — %d legacy key(s)%s',
		$label,
		count( $to_delete ),
		$dry ? ' (dry run):' : ' — deleting:'
	) );

	// Group by category for readable output.
	$elementor = array_values( array_intersect( $to_delete, MPLSM_ELEMENTOR_KEYS ) );
	$exact     = array_values( array_intersect( $to_delete, MPLSM_EXACT_CROCO_KEYS ) );
	$pattern   = array_values( array_diff( $to_delete, MPLSM_ELEMENTOR_KEYS, MPLSM_EXACT_CROCO_KEYS ) );

	if ( $elementor ) {
		WP_CLI::log( '    [elementor]  ' . implode( ', ', $elementor ) );
	}
	if ( $exact ) {
		WP_CLI::log( '    [exact]      ' . implode( ', ', $exact ) );
	}
	if ( $pattern ) {
		// Show a sample (first 5) + count to keep output scannable.
		$sample     = array_slice( $pattern, 0, 5 );
		$remaining  = count( $pattern ) - count( $sample );
		$sample_str = implode( ', ', $sample );
		if ( $remaining > 0 ) {
			$sample_str .= sprintf( ' … and %d more', $remaining );
		}
		WP_CLI::log( '    [pattern]    ' . $sample_str );
	}

	if ( ! $dry ) {
		foreach ( $to_delete as $key ) {
			delete_post_meta( $post_id, $key );
		}
	}
}

/* ---- Summary ---------------------------------------------------------- */

WP_CLI::log( '' );
WP_CLI::log( '=====================================================' );
WP_CLI::log( '  SUMMARY' );
WP_CLI::log( sprintf( '  Posts checked:    %d', $summary['posts_checked'] ) );
WP_CLI::log( sprintf( '  Posts with hits:  %d', $summary['posts_with_hits'] ) );
WP_CLI::log( sprintf( '  Total legacy keys:%d', $summary['keys_total'] ) );
if ( $dry ) {
	WP_CLI::log( '' );
	WP_CLI::log( '  DRY RUN — nothing was deleted.' );
	WP_CLI::log( '  Re-run with `live` to apply.' );
} else {
	WP_CLI::log( '' );
	WP_CLI::log( '  Done.' );
}
WP_CLI::log( '=====================================================' );
