<?php
/**
 * report-form-parity.php
 *
 * Compares HubSpot demo request form parameters between the legacy Elementor
 * site and the rebuilt FSE site, using WXR export files as the source of truth
 * for both sides. Read-only — produces a report, writes nothing.
 *
 * PARAMETERS COMPARED (form identity / attribution)
 *   portalId      — which HubSpot portal; mismatch = wrong org's form
 *   formId        — which specific form; mismatch = wrong form
 *   region        — HubSpot data residency (na1, eu1); mismatch = routing issue
 *   sfdcCampaignId — Salesforce campaign attribution; mismatch = lost tracking
 *
 * PARAMETERS IGNORED (behavioral — our own additions to the rebuilt site)
 *   onFormSubmit / onFormSubmitted, inlineMessage, redirectUrl, target,
 *   pageId, cssRequired, css, submitButtonClass, portalId (duplicate), and any
 *   other key not in the COMPARE list above.
 *
 * SYNCED PATTERNS
 *   Many rebuilt solution pages reference a synced pattern instead of embedding
 *   the hubspot-form block directly:  <!-- wp:block {"ref":NNNN} /-->
 *   Those refs live in wp_block posts that a standard export omits. Export them:
 *     wp export --post_type=wp_block --dir=migrations/exports/
 *   The default filename expected is momentive.wordpress.YYYY-MM-DD.000.xml
 *   (WP-CLI's standard output name for this export). Override via the
 *   MOMENTIVE_WP_BLOCKS_WXR constant or env var if your filename differs.
 *   Without it the script flags every synced-pattern post as "unresolved".
 *
 * FILE PATHS (override via constants or env vars)
 *   MOMENTIVE_LEGACY_SOL_WXR   — legacy solutions export
 *   MOMENTIVE_REBUILT_SOL_WXR  — rebuilt solutions export
 *   MOMENTIVE_LEGACY_PROD_WXR  — legacy branded-products export
 *   MOMENTIVE_REBUILT_PROD_WXR — rebuilt products export
 *   MOMENTIVE_WP_BLOCKS_WXR    — rebuilt wp_block (synced patterns) export
 *
 * Run with WP-CLI:
 *   wp eval-file migrations/report-form-parity.php
 *   wp eval-file migrations/report-form-parity.php solutions  # solutions only
 *   wp eval-file migrations/report-form-parity.php products   # products only
 */

// ---------------------------------------------------------------------------
// Config
// ---------------------------------------------------------------------------

$script_dir = get_template_directory() . '/migrations/exports';

function parity_path( string $const_name, string $default ): string {
	if ( defined( $const_name ) )      return constant( $const_name );
	if ( getenv( $const_name ) !== false ) return getenv( $const_name );
	return $default;
}

$LEGACY_SOL_WXR   = parity_path( 'MOMENTIVE_LEGACY_SOL_WXR',   "$script_dir/momentivesoftware.solutions.current.2026-09-23.xml" );
$REBUILT_SOL_WXR  = parity_path( 'MOMENTIVE_REBUILT_SOL_WXR',  "$script_dir/momentive.solutions.rebuild.2026-09-23.xml" );
$LEGACY_PROD_WXR  = parity_path( 'MOMENTIVE_LEGACY_PROD_WXR',  "$script_dir/momentivesoftware.branded-products.current.2026-09-23.xml" );
$REBUILT_PROD_WXR = parity_path( 'MOMENTIVE_REBUILT_PROD_WXR', "$script_dir/momentive.products.rebuilt.2026-09-23.xml" );
$WP_BLOCKS_WXR    = parity_path( 'MOMENTIVE_WP_BLOCKS_WXR',    "$script_dir/momentive.wordpress.2026-09-23.000.xml" );

// HubSpot parameter keys to compare. Change this list to adjust scope.
const PARITY_COMPARE_PARAMS = [ 'portalId', 'formId', 'region', 'sfdcCampaignId' ];

// ---------------------------------------------------------------------------
// CLI arg parsing
// ---------------------------------------------------------------------------

$args          = $args ?? [];
$run_solutions = ! in_array( 'products', $args, true );
$run_products  = ! in_array( 'solutions', $args, true );

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Load a WXR file and return the SimpleXMLElement, with WP namespaces registered.
 * Returns null and logs a warning if the file doesn't exist.
 */
function parity_load_wxr( string $path ): ?SimpleXMLElement {
	if ( ! file_exists( $path ) ) {
		WP_CLI::warning( "File not found: $path" );
		return null;
	}
	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_file( $path );
	libxml_use_internal_errors( $prev );

	if ( ! $xml ) {
		WP_CLI::warning( "Could not parse XML: $path" );
		return null;
	}

	$xml->registerXPathNamespace( 'wp',      'http://wordpress.org/export/1.2/' );
	$xml->registerXPathNamespace( 'content', 'http://purl.org/rss/1.0/modules/content/' );
	return $xml;
}

/**
 * Extract the value of HubSpot identity params from any text containing a
 * hbspt.forms.create() call (JS embed code) or ACF block JSON.
 * Returns an assoc array of only the params present in PARITY_COMPARE_PARAMS.
 */
function parity_extract_hs_params( string $text ): array {
	$params = [];

	foreach ( PARITY_COMPARE_PARAMS as $key ) {
		$found = null;
		switch ( $key ) {
			case 'portalId':
				if ( preg_match( '/portalId\s*:\s*["\']?(\d+)["\']?/', $text, $m ) ) {
					$found = $m[1];
				}
				break;
			case 'formId':
				if ( preg_match( '/formId\s*:\s*["\']?([\w-]+)["\']?/', $text, $m ) ) {
					$found = $m[1];
				}
				break;
			case 'region':
				if ( preg_match( '/region\s*:\s*["\']([^"\']+)["\']/', $text, $m ) ) {
					$found = $m[1];
				}
				break;
			case 'sfdcCampaignId':
				if ( preg_match( '/sfdcCampaignId\s*:\s*["\']([^"\']+)["\']/', $text, $m ) ) {
					$found = $m[1];
				}
				break;
		}
		if ( $found !== null ) {
			$params[ $key ] = $found;
		}
	}

	return $params;
}

/**
 * Extract embed code text from an ACF hubspot-form block comment.
 * Handles both field-name format (editor-saved) and field-key-direct format (migration).
 */
function parity_embed_from_block_comment( string $comment ): string {
	// Capture everything between "wp:acf/hubspot-form " and " /-->"
	if ( ! preg_match( '/<!--\s*wp:acf\/hubspot-form\s+(.+?)\s*\/-->/', $comment, $m ) ) {
		return '';
	}
	$attrs = json_decode( $m[1], true );
	if ( ! is_array( $attrs ) || ! isset( $attrs['data'] ) ) {
		return '';
	}
	$data = $attrs['data'];

	// Field-name format (editor-saved): key is "hubspot_embed_code"
	if ( ! empty( $data['hubspot_embed_code'] ) ) {
		return (string) $data['hubspot_embed_code'];
	}
	// Field-key-direct format (migration): key is "field_6a2873ba3bf87"
	if ( ! empty( $data['field_6a2873ba3bf87'] ) ) {
		return (string) $data['field_6a2873ba3bf87'];
	}
	return '';
}

/**
 * Extract all unique HubSpot param sets from a post_content string.
 * Each unique formId → one entry.
 */
function parity_forms_from_content( string $content, array &$pattern_map ): array {
	$forms = [];

	// Direct acf/hubspot-form blocks.
	$block_re = '/<!--\s*wp:acf\/hubspot-form\s+.+?\s*\/-->/';
	if ( preg_match_all( $block_re, $content, $matches ) ) {
		foreach ( $matches[0] as $comment ) {
			$embed = parity_embed_from_block_comment( $comment );
			if ( $embed ) {
				$params = parity_extract_hs_params( $embed );
				if ( isset( $params['formId'] ) ) {
					$forms[ $params['formId'] ] = $params;
				}
			}
		}
	}

	// Synced pattern references: <!-- wp:block {"ref":NNNN} /-->
	if ( preg_match_all( '/<!--\s*wp:block\s+\{"ref"\s*:\s*(\d+)\}\s*\/-->/', $content, $refs ) ) {
		foreach ( $refs[1] as $ref_id ) {
			$ref_id = (int) $ref_id;
			if ( isset( $pattern_map[ $ref_id ] ) ) {
				// Recurse into the pattern's content (patterns don't reference other patterns).
				$pattern_forms = parity_forms_from_content( $pattern_map[ $ref_id ], $pattern_map );
				$forms = array_merge( $forms, $pattern_forms );
			} else {
				// Mark unresolved so the caller can flag it.
				$forms["__unresolved_{$ref_id}__"] = [ '__ref__' => $ref_id ];
			}
		}
	}

	// Also scan raw post_content for any hbspt.forms.create() calls that aren't
	// inside an ACF block (e.g. shortcodes, raw HTML blocks, classic editor content).
	if ( str_contains( $content, 'hbspt.forms.create' ) ) {
		preg_match_all( '/hbspt\.forms\.create\s*\(\s*\{(.+?)\}\s*\)/s', $content, $raw );
		foreach ( $raw[1] as $js_body ) {
			$params = parity_extract_hs_params( $js_body );
			if ( isset( $params['formId'] ) && ! isset( $forms[ $params['formId'] ] ) ) {
				$forms[ $params['formId'] ] = $params;
			}
		}
	}

	return $forms;
}

/**
 * Derive the canonical slug from a WXR <link> element, the same way
 * momentive_sol_slug_from_link() does in migrate-solutions.php.
 * Returns the last non-empty path segment of the URL.
 *
 * Example: https://momentivesoftware.com/solutions/event-management-software/
 *          → "event-management-software"
 */
function parity_slug_from_link( string $link ): string {
	$path = parse_url( $link, PHP_URL_PATH );
	if ( ! $path ) return '';
	return basename( rtrim( $path, '/' ) );
}

/**
 * Parse a WXR file into a map: canonical-slug → post data array.
 * post data: [ 'id', 'slug', 'post_name', 'title', 'content', 'postmeta' (assoc array), 'status' ]
 *
 * 'slug' is the canonical slug derived from <link> (authoritative permalink).
 * 'post_name' is the raw wp:post_name value, which may be stale on legacy exports.
 * The map key is always the canonical slug; a secondary index by post_name is
 * added for any post where the two differ.
 *
 * If $extract_postmeta_keys is provided, only those postmeta keys are retained.
 */
function parity_parse_wxr( ?SimpleXMLElement $xml, array $extract_postmeta_keys = [] ): array {
	if ( ! $xml ) return [];

	$posts     = [];
	$by_postname = []; // secondary index: stale post_name → canonical slug

	foreach ( $xml->channel->item as $item ) {
		$wp      = $item->children( 'http://wordpress.org/export/1.2/' );
		$content = $item->children( 'http://purl.org/rss/1.0/modules/content/' );

		$status = (string) ( $wp->status ?? '' );
		if ( ! in_array( $status, [ 'publish', 'draft' ], true ) ) continue;

		$post_name = (string) ( $wp->post_name ?? '' );
		$id        = (int)    ( $wp->post_id   ?? 0 );
		$title     = (string) ( $item->title   ?? '' );
		$body      = (string) ( $content->encoded ?? '' );
		$link      = (string) ( $item->link ?? '' );

		// Prefer the link-derived slug; fall back to post_name when link is absent.
		$link_slug = $link ? parity_slug_from_link( $link ) : '';
		$slug      = $link_slug ?: $post_name;

		if ( ! $slug ) continue; // skip items with no usable slug

		$postmeta = [];
		foreach ( $wp->postmeta ?? [] as $meta ) {
			$key = (string) $meta->meta_key;
			$val = (string) $meta->meta_value;
			if ( ! $extract_postmeta_keys || in_array( $key, $extract_postmeta_keys, true ) ) {
				$postmeta[ $key ] = $val;
			}
		}

		$posts[ $slug ] = [
			'id'        => $id,
			'slug'      => $slug,
			'post_name' => $post_name,
			'title'     => $title,
			'content'   => $body,
			'postmeta'  => $postmeta,
			'status'    => $status,
		];

		// Record a post_name alias so callers can look up by stale slug too.
		if ( $post_name && $post_name !== $slug ) {
			$by_postname[ $post_name ] = $slug;
		}
	}

	// Attach the secondary index to the map so callers can use it.
	$posts['__postname_index__'] = $by_postname;

	return $posts;
}

/**
 * Parse a wp_block export into a map: post_id → content string.
 */
function parity_parse_wp_blocks( ?SimpleXMLElement $xml ): array {
	if ( ! $xml ) return [];

	$blocks = [];

	foreach ( $xml->channel->item as $item ) {
		$wp      = $item->children( 'http://wordpress.org/export/1.2/' );
		$content = $item->children( 'http://purl.org/rss/1.0/modules/content/' );

		$type = (string) ( $wp->post_type ?? '' );
		if ( $type !== 'wp_block' ) continue;

		$id  = (int)    ( $wp->post_id  ?? 0 );
		$body = (string) ( $content->encoded ?? '' );

		if ( $id ) {
			$blocks[ $id ] = $body;
		}
	}

	return $blocks;
}

/**
 * Extract HubSpot params from legacy postmeta for a post.
 * Tries the known form-script field names and falls back to scanning all meta values.
 */
function parity_legacy_forms( array $post ): array {
	$embed_keys = [
		// Solutions: the standard demo-form field from Elementor/JetEngine
		'request_a_demo_-_hubspot_form_script',
		// Numbered variants (some hubs had indexed fields)
		'request_a_demo_-_1_hubspot_form_script',
		'request_a_demo_-_0_hubspot_form_script',
		// Products: may use a different key — scan for it below
		'hubspot_form_script',
		'hubspot_embed_code',
		'demo_form_embed',
	];

	$forms = [];

	// Check known keys first.
	foreach ( $embed_keys as $key ) {
		if ( ! empty( $post['postmeta'][ $key ] ) ) {
			$embed  = $post['postmeta'][ $key ];
			$params = parity_extract_hs_params( $embed );
			if ( isset( $params['formId'] ) ) {
				$forms[ $params['formId'] ] = $params;
			}
		}
	}

	// Fallback: scan ALL postmeta values for any hbspt.forms.create() call.
	// This catches legacy fields we didn't anticipate.
	foreach ( $post['postmeta'] as $key => $val ) {
		if ( ! str_contains( $val, 'hbspt.forms.create' ) ) continue;
		$params = parity_extract_hs_params( $val );
		if ( isset( $params['formId'] ) && ! isset( $forms[ $params['formId'] ] ) ) {
			$forms[ $params['formId'] ] = $params;
		}
	}

	// Also check post_content for raw embeds (some legacy posts used a shortcode
	// or raw HTML block that ended up in post_content rather than postmeta).
	if ( str_contains( $post['content'], 'hbspt.forms.create' ) ) {
		$params_list = parity_extract_hs_params( $post['content'] );
		if ( isset( $params_list['formId'] ) && ! isset( $forms[ $params_list['formId'] ] ) ) {
			$forms[ $params_list['formId'] ] = $params_list;
		}
	}

	return $forms;
}

/**
 * Format a param set for display.
 */
function parity_format_params( array $params ): string {
	$parts = [];
	foreach ( PARITY_COMPARE_PARAMS as $key ) {
		if ( isset( $params[ $key ] ) ) {
			$parts[] = "{$key}={$params[$key]}";
		}
	}
	return $parts ? implode( ', ', $parts ) : '(no params found)';
}

/**
 * Compare legacy and rebuilt form sets for one post. Returns an array of issues.
 */
function parity_compare( array $legacy_forms, array $rebuilt_forms, string $slug ): array {
	$issues = [];

	// Check every legacy form ID is present in rebuilt with matching params.
	foreach ( $legacy_forms as $form_id => $legacy_params ) {
		if ( ! isset( $rebuilt_forms[ $form_id ] ) ) {
			// The formId from legacy is missing entirely in rebuilt.
			$issues[] = [
				'type'    => 'MISSING_IN_REBUILT',
				'formId'  => $form_id,
				'legacy'  => $legacy_params,
				'rebuilt' => null,
			];
			continue;
		}

		// Check each comparable param.
		$rebuilt_params = $rebuilt_forms[ $form_id ];
		$diffs = [];
		foreach ( PARITY_COMPARE_PARAMS as $key ) {
			if ( $key === 'formId' ) continue; // already matched on this
			$l = $legacy_params[ $key ]  ?? null;
			$r = $rebuilt_params[ $key ] ?? null;
			if ( $l !== $r && ! ( $l === null && $r === null ) ) {
				$diffs[ $key ] = [ 'legacy' => $l, 'rebuilt' => $r ];
			}
		}
		if ( $diffs ) {
			$issues[] = [
				'type'    => 'PARAM_MISMATCH',
				'formId'  => $form_id,
				'legacy'  => $legacy_params,
				'rebuilt' => $rebuilt_params,
				'diffs'   => $diffs,
			];
		}
	}

	// Check for rebuilt forms not present in legacy (new forms added on rebuilt).
	foreach ( $rebuilt_forms as $form_id => $rebuilt_params ) {
		if ( isset( $rebuilt_params['__ref__'] ) ) {
			// Unresolved synced pattern.
			$issues[] = [
				'type'   => 'UNRESOLVED_PATTERN',
				'ref_id' => $rebuilt_params['__ref__'],
			];
			continue;
		}
		if ( ! isset( $legacy_forms[ $form_id ] ) ) {
			$issues[] = [
				'type'    => 'NEW_IN_REBUILT',
				'formId'  => $form_id,
				'legacy'  => null,
				'rebuilt' => $rebuilt_params,
			];
		}
	}

	return $issues;
}

// ---------------------------------------------------------------------------
// Load exports
// ---------------------------------------------------------------------------

WP_CLI::log( 'Loading WXR exports…' );

$blocks_xml   = parity_load_wxr( $WP_BLOCKS_WXR );
$pattern_map  = parity_parse_wp_blocks( $blocks_xml );

if ( $pattern_map ) {
	WP_CLI::log( sprintf( '  Loaded %d synced patterns from wp_block export.', count( $pattern_map ) ) );
} else {
	WP_CLI::warning( "  No wp_block export found — synced pattern refs will be flagged as unresolved." );
	WP_CLI::warning( "  To resolve them, run:  wp export --post_type=wp_block --dir=migrations/exports/" );
}

// ---------------------------------------------------------------------------
// Solutions
// ---------------------------------------------------------------------------

if ( $run_solutions ) {
	WP_CLI::log( '' );
	WP_CLI::log( '=== SOLUTIONS ===' );

	$legacy_sol_xml  = parity_load_wxr( $LEGACY_SOL_WXR );
	$rebuilt_sol_xml = parity_load_wxr( $REBUILT_SOL_WXR );

	$legacy_sols  = parity_parse_wxr( $legacy_sol_xml );
	$rebuilt_sols = parity_parse_wxr( $rebuilt_sol_xml );

	$legacy_sol_pnidx = $legacy_sols['__postname_index__'] ?? [];
	unset( $legacy_sols['__postname_index__'], $rebuilt_sols['__postname_index__'] );

	WP_CLI::log( sprintf( '  Legacy: %d posts | Rebuilt: %d posts', count( $legacy_sols ), count( $rebuilt_sols ) ) );
	if ( $legacy_sol_pnidx ) {
		WP_CLI::log( sprintf( '  (%d legacy posts had stale post_name; matching by <link> slug.)', count( $legacy_sol_pnidx ) ) );
	}

	$match   = 0;
	$issues  = 0;
	$skipped = 0; // rebuilt post has no legacy counterpart (new page)

	foreach ( $rebuilt_sols as $slug => $rebuilt_post ) {
		$rebuilt_forms = parity_forms_from_content( $rebuilt_post['content'], $pattern_map );

		// Try direct canonical-slug match first; fall back to post_name index if the
		// legacy post's slug was stale and got corrected from its <link>.
		$legacy_slug = $slug;
		if ( ! isset( $legacy_sols[ $slug ] ) ) {
			// Also try the rebuilt post's own post_name in case it preserved the
			// legacy stale slug while the legacy entry is now keyed by link-slug.
			$rebuilt_postname = $rebuilt_post['post_name'] ?? '';
			if ( $rebuilt_postname && isset( $legacy_sols[ $rebuilt_postname ] ) ) {
				$legacy_slug = $rebuilt_postname;
			} else {
				// No match at all — new page.
				if ( $rebuilt_forms ) {
					$skipped++;
					WP_CLI::log( sprintf(
						'  [NEW_PAGE]   %s — rebuilt-only, no legacy counterpart. Forms: %s',
						$slug,
						implode( ' | ', array_map( 'parity_format_params', array_filter( $rebuilt_forms, fn( $f ) => ! isset( $f['__ref__'] ) ) ) )
					) );
				}
				continue;
			}
		}

		$legacy_post  = $legacy_sols[ $legacy_slug ];
		$legacy_forms = parity_legacy_forms( $legacy_post );

		// A rebuilt post with no hubspot-form and no legacy form is fine (hub pages, etc.).
		if ( ! $rebuilt_forms && ! $legacy_forms ) {
			continue;
		}

		$post_issues = parity_compare( $legacy_forms, $rebuilt_forms, $slug );

		if ( ! $post_issues ) {
			$match++;
			WP_CLI::log( sprintf(
				'  [✓ MATCH]    %s (ID %d) — %s',
				$slug,
				$rebuilt_post['id'],
				$legacy_forms
					? implode( ' | ', array_map( 'parity_format_params', $legacy_forms ) )
					: 'no form on either side'
			) );
			continue;
		}

		$issues++;
		WP_CLI::log( sprintf(
			'  [✗ ISSUE]    %s (legacy ID %d / rebuilt ID %d)',
			$slug,
			$legacy_post['id'],
			$rebuilt_post['id']
		) );

		foreach ( $post_issues as $issue ) {
			switch ( $issue['type'] ) {
				case 'MISSING_IN_REBUILT':
					WP_CLI::log( sprintf(
						'      MISSING IN REBUILT — formId %s not found. Legacy: %s',
						$issue['formId'],
						parity_format_params( $issue['legacy'] )
					) );
					break;
				case 'PARAM_MISMATCH':
					WP_CLI::log( sprintf( '      PARAM MISMATCH — formId %s', $issue['formId'] ) );
					foreach ( $issue['diffs'] as $key => $diff ) {
						WP_CLI::log( sprintf(
							'        %s: legacy=%s  rebuilt=%s',
							$key,
							$diff['legacy'] ?? '(absent)',
							$diff['rebuilt'] ?? '(absent)'
						) );
					}
					break;
				case 'NEW_IN_REBUILT':
					WP_CLI::log( sprintf(
						'      NEW IN REBUILT — formId %s (not on legacy). %s',
						$issue['formId'],
						parity_format_params( $issue['rebuilt'] )
					) );
					break;
				case 'UNRESOLVED_PATTERN':
					WP_CLI::log( sprintf(
						'      UNRESOLVED PATTERN ref:%d — export wp_block posts to verify.',
						$issue['ref_id']
					) );
					break;
			}
		}
	}

	// Build a quick set of all canonical slugs the rebuilt side covers (including
	// those reached via post_name fallback above) so we don't double-count them
	// as LEGACY_ONLY.
	$rebuilt_sol_slugs_seen = [];
	foreach ( $rebuilt_sols as $rs => $_ ) {
		$rebuilt_sol_slugs_seen[ $rs ] = true;
		$rebuilt_sol_slugs_seen[ $_['post_name'] ?? '' ] = true;
	}

	// Slugs on legacy that have no rebuilt counterpart (pages not yet migrated).
	foreach ( $legacy_sols as $slug => $legacy_post ) {
		if ( isset( $rebuilt_sol_slugs_seen[ $slug ] ) ) continue;
		// Also skip if the legacy post's own post_name maps to a rebuilt page.
		if ( isset( $rebuilt_sol_slugs_seen[ $legacy_post['post_name'] ?? '' ] ) ) continue;
		$legacy_forms = parity_legacy_forms( $legacy_post );
		if ( ! $legacy_forms ) continue;
		WP_CLI::log( sprintf(
			'  [LEGACY_ONLY] %s (ID %d) — not found in rebuilt export. Forms: %s',
			$slug,
			$legacy_post['id'],
			implode( ' | ', array_map( 'parity_format_params', $legacy_forms ) )
		) );
	}

	WP_CLI::log( '' );
	WP_CLI::log( sprintf( '  Solutions: %d matched, %d with issues, %d rebuilt-only new pages.', $match, $issues, $skipped ) );
}

// ---------------------------------------------------------------------------
// Products
// ---------------------------------------------------------------------------

if ( $run_products ) {
	WP_CLI::log( '' );
	WP_CLI::log( '=== PRODUCTS ===' );

	$legacy_prod_xml  = parity_load_wxr( $LEGACY_PROD_WXR );
	$rebuilt_prod_xml = parity_load_wxr( $REBUILT_PROD_WXR );

	$legacy_prods  = parity_parse_wxr( $legacy_prod_xml );
	$rebuilt_prods = parity_parse_wxr( $rebuilt_prod_xml );

	$legacy_prod_pnidx = $legacy_prods['__postname_index__'] ?? [];
	unset( $legacy_prods['__postname_index__'], $rebuilt_prods['__postname_index__'] );

	WP_CLI::log( sprintf( '  Legacy: %d posts | Rebuilt: %d posts', count( $legacy_prods ), count( $rebuilt_prods ) ) );
	if ( $legacy_prod_pnidx ) {
		WP_CLI::log( sprintf( '  (%d legacy posts had stale post_name; matching by <link> slug.)', count( $legacy_prod_pnidx ) ) );
	}

	$match   = 0;
	$issues  = 0;
	$skipped = 0;

	foreach ( $rebuilt_prods as $slug => $rebuilt_post ) {
		$rebuilt_forms = parity_forms_from_content( $rebuilt_post['content'], $pattern_map );

		$legacy_slug = $slug;
		if ( ! isset( $legacy_prods[ $slug ] ) ) {
			$rebuilt_postname = $rebuilt_post['post_name'] ?? '';
			if ( $rebuilt_postname && isset( $legacy_prods[ $rebuilt_postname ] ) ) {
				$legacy_slug = $rebuilt_postname;
			} else {
				if ( $rebuilt_forms ) {
					$skipped++;
					WP_CLI::log( sprintf(
						'  [NEW_PAGE]   %s — rebuilt-only. Forms: %s',
						$slug,
						implode( ' | ', array_map( 'parity_format_params', array_filter( $rebuilt_forms, fn( $f ) => ! isset( $f['__ref__'] ) ) ) )
					) );
				}
				continue;
			}
		}

		$legacy_post  = $legacy_prods[ $legacy_slug ];
		$legacy_forms = parity_legacy_forms( $legacy_post );

		if ( ! $rebuilt_forms && ! $legacy_forms ) {
			continue;
		}

		$post_issues = parity_compare( $legacy_forms, $rebuilt_forms, $slug );

		if ( ! $post_issues ) {
			$match++;
			WP_CLI::log( sprintf(
				'  [✓ MATCH]    %s (ID %d) — %s',
				$slug,
				$rebuilt_post['id'],
				$legacy_forms
					? implode( ' | ', array_map( 'parity_format_params', $legacy_forms ) )
					: 'no form on either side'
			) );
			continue;
		}

		$issues++;
		WP_CLI::log( sprintf(
			'  [✗ ISSUE]    %s (legacy ID %d / rebuilt ID %d)',
			$slug,
			$legacy_post['id'],
			$rebuilt_post['id']
		) );

		foreach ( $post_issues as $issue ) {
			switch ( $issue['type'] ) {
				case 'MISSING_IN_REBUILT':
					WP_CLI::log( sprintf(
						'      MISSING IN REBUILT — formId %s. Legacy: %s',
						$issue['formId'],
						parity_format_params( $issue['legacy'] )
					) );
					break;
				case 'PARAM_MISMATCH':
					WP_CLI::log( sprintf( '      PARAM MISMATCH — formId %s', $issue['formId'] ) );
					foreach ( $issue['diffs'] as $key => $diff ) {
						WP_CLI::log( sprintf(
							'        %s: legacy=%s  rebuilt=%s',
							$key,
							$diff['legacy'] ?? '(absent)',
							$diff['rebuilt'] ?? '(absent)'
						) );
					}
					break;
				case 'NEW_IN_REBUILT':
					WP_CLI::log( sprintf(
						'      NEW IN REBUILT — formId %s (not on legacy). %s',
						$issue['formId'],
						parity_format_params( $issue['rebuilt'] )
					) );
					break;
				case 'UNRESOLVED_PATTERN':
					WP_CLI::log( sprintf(
						'      UNRESOLVED PATTERN ref:%d — export wp_block posts to verify.',
						$issue['ref_id']
					) );
					break;
			}
		}
	}

	$rebuilt_prod_slugs_seen = [];
	foreach ( $rebuilt_prods as $rs => $_ ) {
		$rebuilt_prod_slugs_seen[ $rs ] = true;
		$rebuilt_prod_slugs_seen[ $_['post_name'] ?? '' ] = true;
	}

	foreach ( $legacy_prods as $slug => $legacy_post ) {
		if ( isset( $rebuilt_prod_slugs_seen[ $slug ] ) ) continue;
		if ( isset( $rebuilt_prod_slugs_seen[ $legacy_post['post_name'] ?? '' ] ) ) continue;
		$legacy_forms = parity_legacy_forms( $legacy_post );
		if ( ! $legacy_forms ) continue;
		WP_CLI::log( sprintf(
			'  [LEGACY_ONLY] %s (ID %d) — not in rebuilt export. Forms: %s',
			$slug,
			$legacy_post['id'],
			implode( ' | ', array_map( 'parity_format_params', $legacy_forms ) )
		) );
	}

	WP_CLI::log( '' );
	WP_CLI::log( sprintf( '  Products: %d matched, %d with issues, %d rebuilt-only new pages.', $match, $issues, $skipped ) );
}

WP_CLI::log( '' );
WP_CLI::log( 'Done.' );
