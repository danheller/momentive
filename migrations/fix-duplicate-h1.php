<?php
/**
 * Demote extra H1 headings stored in post_content to H2.
 *
 * A page should have one H1. The webinar pattern already provides one
 * (`<!-- wp:post-title {"level":1} /-->`), so any additional level-1 `core/heading`
 * block in the body (typically a migrated legacy heading) is an accidental second H1.
 *
 * Rules per post:
 *   - Count H1 sources: post-title level 1 blocks + level-1 heading blocks.
 *   - If a post-title H1 exists, EVERY level-1 heading block is demoted.
 *   - If there is no post-title H1, the first level-1 heading stays and the rest are demoted.
 *   - A post with a single H1 is never touched.
 *
 * Method: scoped regex on the one heading block (block comment + tag changed together),
 * NOT parse_blocks()/serialize_blocks() — a full round-trip can invalidate unrelated
 * blocks (see inc/swoop-heading-cleanup.php). level 2 is the heading default, so the
 * "level" key is removed from the comment JSON rather than set to 2, which is exactly
 * what the editor itself saves. Idempotent: demoted headings no longer match.
 *
 * Usage (dry-run default):
 *   wp eval-file migrations/fix-duplicate-h1.php                 # dry run, webinars
 *   wp eval-file migrations/fix-duplicate-h1.php live
 *   wp eval-file migrations/fix-duplicate-h1.php types=webinar,guide only=123 limit=10
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Run with WP-CLI.\n" );
}

$opts = [ 'live' => false, 'types' => 'webinar', 'limit' => 0, 'only' => 0 ];
foreach ( (array) ( $args ?? [] ) as $tok ) {
	if ( 'live' === $tok ) {
		$opts['live'] = true;
	} elseif ( preg_match( '/^(types|limit|only)=(.+)$/', $tok, $m ) ) {
		$opts[ $m[1] ] = $m[2];
	}
}
$live = $opts['live'] || getenv( 'MOMENTIVE_LIVE' ) === '1';
WP_CLI::log( $live ? '*** LIVE ***' : '--- DRY RUN (add the `live` token to write) ---' );

// <!-- wp:heading {...level:1...} -->  <h1 ...>inner</h1>
$re = '#(<!-- wp:heading )(\{[^>]*?"level":1(?:,[^>]*?)?\})( -->\s*)<h1(\b[^>]*)>(.*?)</h1>#s';

$demote = function ( array $m ): string {
	$json = preg_replace( '/"level":1,?/', '', $m[2], 1 );
	$json = preg_replace( '/,\}/', '}', $json );
	$json = ( '{}' === trim( $json ) ) ? '' : $json . ' ';
	return $m[1] . $json . ltrim( $m[3], ' ' ) . '<h2' . $m[4] . '>' . $m[5] . '</h2>';
};

$q = [ 'post_type' => array_map( 'trim', explode( ',', $opts['types'] ) ), 'post_status' => [ 'publish', 'draft', 'pending', 'future' ], 'posts_per_page' => -1, 'no_found_rows' => true ];
if ( (int) $opts['only'] ) {
	$q['post__in'] = [ (int) $opts['only'] ];
}

$changed = $scanned = 0;
foreach ( get_posts( $q ) as $post ) {
	$scanned++;
	$content = $post->post_content;
	$title_h1 = preg_match_all( '/<!-- wp:post-title \{[^}]*"level":1[,}]/', $content );
	$heads    = preg_match_all( $re, $content );
	if ( $heads < 1 || ( $title_h1 + $heads ) < 2 ) {
		continue;
	}

	if ( $title_h1 > 0 ) {
		$new = preg_replace_callback( $re, $demote, $content, -1, $n );
	} else {
		// Keep the first level-1 heading; demote the rest.
		$seen = 0;
		$new  = preg_replace_callback( $re, function ( $m ) use ( &$seen, $demote ) {
			return ( ++$seen === 1 ) ? $m[0] : $demote( $m );
		}, $content, -1 );
		$n = $heads - 1;
	}
	if ( null === $new || $new === $content || $n < 1 ) {
		continue;
	}

	$changed++;
	WP_CLI::log( sprintf( '  #%d %s — demoting %d heading(s)  %s', $post->ID, $post->post_title, $n, get_permalink( $post->ID ) ) );
	if ( $live ) {
		// wp_slash(): wp_update_post unslashes, which would strip backslashes from block JSON.
		$r = wp_update_post( wp_slash( [ 'ID' => $post->ID, 'post_content' => $new ] ), true );
		if ( is_wp_error( $r ) ) {
			WP_CLI::warning( "#{$post->ID}: " . $r->get_error_message() );
		}
	}
	if ( (int) $opts['limit'] && $changed >= (int) $opts['limit'] ) {
		break;
	}
}
WP_CLI::success( "Scanned {$scanned}; " . ( $live ? 'updated ' : 'would update ' ) . "{$changed}." );
if ( $changed && ! $live ) {
	WP_CLI::log( 'Tip: after a live run, open one changed post in the editor to confirm no "invalid content" prompt.' );
}
