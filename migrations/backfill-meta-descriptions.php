<?php
/**
 * Backfill Yoast meta descriptions (`_yoast_wpseo_metadesc`) where empty.
 *
 * Why a script when the theme already has a render-time fallback
 * (inc/schema-brand.php, `seo.meta_fallback`)? The fallback keeps pages from ever
 * being blank; this writes real values editors can see and refine in Yoast, and lets
 * you review hand-written/AI-drafted text from a CSV before it goes live.
 *
 * Never overwrites an existing description. Dry-run by default.
 *
 * Usage (positional tokens; run as admin is NOT required — no uploads):
 *   wp eval-file migrations/backfill-meta-descriptions.php                       # dry run
 *   wp eval-file migrations/backfill-meta-descriptions.php live                  # write derived text
 *   wp eval-file migrations/backfill-meta-descriptions.php types=webinar,guide limit=20
 *   wp eval-file migrations/backfill-meta-descriptions.php only=123
 *   wp eval-file migrations/backfill-meta-descriptions.php export=/tmp/missing.csv
 *       -> writes id,type,url,title,suggested,description  (fill/edit `description`, re-import below)
 *   wp eval-file migrations/backfill-meta-descriptions.php from-csv=/tmp/missing.csv [live]
 *       -> uses the `description` column (id,description) instead of derived text
 *
 * Derived text = excerpt, else first paragraph of 60+ chars, cut to ~155 chars
 * (momentive_seo_derive_description()). Pages whose content is all blocks with no
 * real paragraph produce nothing and are listed as "needs hand-written".
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Run with WP-CLI.\n" );
}
if ( ! function_exists( 'momentive_seo_derive_description' ) ) {
	WP_CLI::error( 'Theme module inc/schema-brand.php is not loaded (is the momentive theme active?).' );
}

$opts = [ 'live' => false, 'types' => 'webinar,guide,whitepaper,page,post,solutions', 'limit' => 0, 'only' => 0, 'export' => '', 'from-csv' => '' ];
foreach ( (array) ( $args ?? [] ) as $tok ) {
	if ( 'live' === $tok ) {
		$opts['live'] = true;
	} elseif ( preg_match( '/^(types|limit|only|export|from-csv)=(.+)$/', $tok, $m ) ) {
		$opts[ $m[1] ] = $m[2];
	}
}
if ( getenv( 'MOMENTIVE_LIVE' ) === '1' ) {
	$opts['live'] = true;
}

$live = $opts['live'];
WP_CLI::log( $live ? '*** LIVE: writing meta descriptions ***' : '--- DRY RUN (add the `live` token to write) ---' );

// Mode A: import reviewed descriptions.
if ( $opts['from-csv'] !== '' ) {
	$fh = fopen( $opts['from-csv'], 'r' );
	if ( ! $fh ) {
		WP_CLI::error( 'Cannot read ' . $opts['from-csv'] );
	}
	$head = fgetcsv( $fh );
	$col  = array_flip( array_map( 'strtolower', (array) $head ) );
	if ( ! isset( $col['id'], $col['description'] ) ) {
		WP_CLI::error( 'CSV needs `id` and `description` columns.' );
	}
	$n = $skipped = 0;
	while ( ( $row = fgetcsv( $fh ) ) !== false ) {
		$id   = (int) $row[ $col['id'] ];
		$desc = trim( preg_replace( '/\s+/u', ' ', (string) $row[ $col['description'] ] ) );
		if ( ! $id || '' === $desc || ! get_post( $id ) ) {
			$skipped++;
			continue;
		}
		if ( trim( (string) get_post_meta( $id, '_yoast_wpseo_metadesc', true ) ) !== '' ) {
			WP_CLI::log( "  [skip] #{$id} already has a description" );
			$skipped++;
			continue;
		}
		$len = mb_strlen( $desc );
		WP_CLI::log( sprintf( '  #%d (%d chars)%s  %s', $id, $len, $len > 160 ? ' LONG' : '', mb_substr( $desc, 0, 90 ) ) );
		if ( $live ) {
			update_post_meta( $id, '_yoast_wpseo_metadesc', $desc );
		}
		$n++;
	}
	fclose( $fh );
	WP_CLI::success( ( $live ? 'Wrote ' : 'Would write ' ) . "{$n} descriptions; skipped {$skipped}." );
	return;
}

// Mode B: derive from content (or export the gaps).
$q = [ 'post_type' => array_map( 'trim', explode( ',', $opts['types'] ) ), 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'type', 'no_found_rows' => true ];
if ( (int) $opts['only'] ) {
	$q['post__in'] = [ (int) $opts['only'] ];
}
$ids = get_posts( $q );

$export = null;
if ( $opts['export'] !== '' ) {
	$export = fopen( $opts['export'], 'w' );
	fputcsv( $export, [ 'id', 'type', 'url', 'title', 'suggested', 'description' ] );
}

$todo = $written = $manual = 0;
foreach ( $ids as $id ) {
	if ( trim( (string) get_post_meta( $id, '_yoast_wpseo_metadesc', true ) ) !== '' ) {
		continue;
	}
	$todo++;
	if ( (int) $opts['limit'] && $todo > (int) $opts['limit'] ) {
		break;
	}
	$suggested = momentive_seo_derive_description( $id );
	$title     = get_the_title( $id );

	if ( $export ) {
		fputcsv( $export, [ $id, get_post_type( $id ), get_permalink( $id ), $title, $suggested, $suggested ] );
	}
	if ( '' === $suggested ) {
		$manual++;
		WP_CLI::log( "  [needs hand-written] #{$id} {$title}" );
		continue;
	}
	WP_CLI::log( sprintf( '  #%d %s — %s', $id, $title, $suggested ) );
	if ( $live && ! $export ) {
		update_post_meta( $id, '_yoast_wpseo_metadesc', $suggested );
		$written++;
	}
}
if ( $export ) {
	fclose( $export );
	WP_CLI::success( "Exported {$todo} gaps to {$opts['export']}. Edit the `description` column, then run with from-csv=… live." );
	return;
}
WP_CLI::success( ( $live ? "Wrote {$written}" : 'Would write ' . ( $todo - $manual ) ) . " derived descriptions; {$manual} need hand-written text." );
