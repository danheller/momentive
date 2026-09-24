<?php
/**
 * patch-post-modified-dates.php
 *
 * Set post_modified / post_modified_gmt on rebuilt blog posts to match the
 * timestamps from the legacy site export. Matched by post slug (post_name).
 *
 * Usage:
 *   wp eval-file patch-post-modified-dates.php               # dry run (default)
 *   wp eval-file patch-post-modified-dates.php live          # apply changes
 *   wp eval-file patch-post-modified-dates.php live only=my-post-slug
 *   wp eval-file patch-post-modified-dates.php live limit=20
 *
 * Override the default legacy WXR path:
 *   define( 'MOMENTIVE_LEGACY_POSTS_WXR', '/path/to/file.xml' );
 *
 * Safe to re-run: uses $wpdb->update() directly (bypasses wp_update_post()'s
 * forced "modified = now"), and skips posts whose timestamps are already correct.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

// ---------------------------------------------------------------------------
// Args
// ---------------------------------------------------------------------------
$dry      = true;
$only     = null;
$limit    = 0;

foreach ( ( isset( $args ) && is_array( $args ) ? $args : array() ) as $tok ) {
	$tok = ltrim( (string) $tok, '-' );
	if ( 'live' === $tok || 'go' === $tok ) {
		$dry = false;
	} elseif ( str_starts_with( $tok, 'only=' ) ) {
		$only = substr( $tok, 5 );
	} elseif ( str_starts_with( $tok, 'limit=' ) ) {
		$limit = (int) substr( $tok, 6 );
	}
}
if ( getenv( 'MOMENTIVE_LIVE' ) ) { $dry = false; }
if ( getenv( 'MOMENTIVE_DRY' ) )  { $dry = true; }

// ---------------------------------------------------------------------------
// Load legacy WXR
// ---------------------------------------------------------------------------
$wxr = defined( 'MOMENTIVE_LEGACY_POSTS_WXR' )
	? MOMENTIVE_LEGACY_POSTS_WXR
	: __DIR__ . '/exports/momentivesoftware.posts.current.2026-09-24.xml';

if ( ! file_exists( $wxr ) ) {
	WP_CLI::error( "Legacy WXR not found at {$wxr}. Set MOMENTIVE_LEGACY_POSTS_WXR." );
}
$xml = file_get_contents( $wxr );
if ( false === $xml ) {
	WP_CLI::error( 'Could not read legacy WXR.' );
}

WP_CLI::log( '== Patch blog post modified dates ==' . ( $dry ? '  (DRY RUN)' : '  (LIVE)' ) );
if ( $only )  { WP_CLI::log( "  only={$only}" ); }
if ( $limit ) { WP_CLI::log( "  limit={$limit}" ); }

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
/** Extract a tag value (CDATA or plain) from an item block. */
$tag = static function ( string $item, string $name ): string {
	if ( preg_match( '#<' . preg_quote( $name, '#' ) . '><!\[CDATA\[(.*?)\]\]></' . preg_quote( $name, '#' ) . '>#s', $item, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '#<' . preg_quote( $name, '#' ) . '>(.*?)</' . preg_quote( $name, '#' ) . '>#s', $item, $m ) ) {
		return $m[1];
	}
	return '';
};

$valid = static function ( string $d ): string {
	$d = trim( $d );
	return ( '' !== $d && ! str_starts_with( $d, '0000-00-00' ) ) ? $d : '';
};

// ---------------------------------------------------------------------------
// Index legacy dates by slug
// ---------------------------------------------------------------------------
$by_slug = array();
if ( preg_match_all( '#<item>(.*?)</item>#s', $xml, $items ) ) {
	foreach ( $items[1] as $item ) {
		if ( false === strpos( $item, '<wp:post_type><![CDATA[post]]>' ) ) {
			continue;
		}
		$slug = $tag( $item, 'wp:post_name' );
		if ( '' === $slug ) {
			continue;
		}
		$mod     = $valid( $tag( $item, 'wp:post_modified' ) );
		$mod_gmt = $valid( $tag( $item, 'wp:post_modified_gmt' ) );
		if ( '' === $mod && '' === $mod_gmt ) {
			continue;
		}
		$by_slug[ $slug ] = array(
			'post_modified'     => $mod,
			'post_modified_gmt' => $mod_gmt,
		);
	}
}
WP_CLI::log( sprintf( 'Legacy modified dates indexed for %d post slugs.', count( $by_slug ) ) );

// ---------------------------------------------------------------------------
// Query rebuilt posts
// ---------------------------------------------------------------------------
$query_args = array(
	'post_type'      => 'post',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'no_found_rows'  => true,
	'orderby'        => 'ID',
	'order'          => 'ASC',
);
if ( $only ) {
	$query_args['name'] = $only;
}
$rebuilt = get_posts( $query_args );
if ( $limit && count( $rebuilt ) > $limit ) {
	$rebuilt = array_slice( $rebuilt, 0, $limit );
}
WP_CLI::log( sprintf( 'Rebuilt posts to process: %d', count( $rebuilt ) ) );

// ---------------------------------------------------------------------------
// Apply dates
// ---------------------------------------------------------------------------
global $wpdb;
$updated   = 0;
$skipped   = 0;
$unchanged = 0;
$missing   = array();

foreach ( $rebuilt as $pid ) {
	$post = get_post( $pid );
	$slug = $post->post_name;

	if ( ! isset( $by_slug[ $slug ] ) ) {
		$missing[] = "{$slug} (post #{$pid})";
		$skipped++;
		continue;
	}

	$d   = $by_slug[ $slug ];
	$set = array_filter( $d, fn( $v ) => '' !== $v );
	if ( empty( $set ) ) {
		$skipped++;
		continue;
	}

	$already = ( $post->post_modified === ( $set['post_modified'] ?? $post->post_modified ) )
		&& ( $post->post_modified_gmt === ( $set['post_modified_gmt'] ?? $post->post_modified_gmt ) );

	WP_CLI::log( sprintf(
		'  #%d %-60s  modified  %s -> %s%s',
		$pid,
		$slug,
		$post->post_modified,
		$set['post_modified'] ?? $post->post_modified,
		$already ? '  (already correct)' : ''
	) );

	if ( $already ) {
		$unchanged++;
		continue;
	}
	if ( $dry ) {
		continue;
	}

	$wpdb->update( $wpdb->posts, $set, array( 'ID' => $pid ) );
	clean_post_cache( $pid );
	$updated++;
}

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------
WP_CLI::log( "\n== Summary ==" );
WP_CLI::log( sprintf( '  posts processed:  %d', count( $rebuilt ) ) );
WP_CLI::log( sprintf( '  already correct:  %d', $unchanged ) );
WP_CLI::log( sprintf( '  no legacy match:  %d', count( $missing ) ) );
if ( $dry ) {
	WP_CLI::log( sprintf( '  would update:     %d', count( $rebuilt ) - $skipped - $unchanged ) );
} else {
	WP_CLI::log( sprintf( '  updated:          %d', $updated ) );
}

if ( $missing ) {
	WP_CLI::log( "\n== Posts with no legacy match (left unchanged) ==" );
	foreach ( $missing as $line ) {
		WP_CLI::log( '  ' . $line );
	}
}

WP_CLI::success( $dry ? 'Dry run complete — re-run with "live" to apply.' : 'Modified dates patched.' );
