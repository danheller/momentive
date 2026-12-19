<?php
/**
 * READ-ONLY SEO / brand audit. Writes nothing to the database.
 *
 * Produces a CSV (one row per published post/page) plus a console summary:
 *   - title length (own title, and estimated with " • Site name" suffix)
 *   - whether a meta description exists (Yoast field), is derivable (excerpt/content),
 *     or is missing entirely
 *   - number of H1s stored in post_content (plus the post-title H1 from the pattern)
 *   - bare "Momentive" mentions (not "Momentive Software" / "MomentiveIQ")
 *   - images whose alt text mentions GiveSmart (the theme rewrites these at render time)
 *   - attachments with empty alt text (accessibility gap)
 *
 * Usage (positional tokens, same convention as the other scripts here):
 *   wp eval-file migrations/report-seo-audit.php
 *   wp eval-file migrations/report-seo-audit.php types=webinar,guide,whitepaper,page,post,solutions
 *   wp eval-file migrations/report-seo-audit.php out=/tmp/seo-audit.csv
 *
 * Default post types: every public type. Default output:
 *   migrations/exports/seo-audit-YYYYMMDD-HHMM.csv inside the theme.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Run with WP-CLI: wp eval-file report-seo-audit.php\n" );
}

$opts = [ 'types' => '', 'out' => '' ];
foreach ( (array) ( $args ?? [] ) as $tok ) {
	if ( preg_match( '/^(types|out)=(.+)$/', $tok, $m ) ) {
		$opts[ $m[1] ] = $m[2];
	}
}

$types = $opts['types'] !== ''
	? array_map( 'trim', explode( ',', $opts['types'] ) )
	: array_values( array_diff( get_post_types( [ 'public' => true ], 'names' ), [ 'attachment' ] ) );

$out = $opts['out'] !== '' ? $opts['out'] : get_template_directory() . '/migrations/exports/seo-audit-' . gmdate( 'Ymd-Hi' ) . '.csv';
wp_mkdir_p( dirname( $out ) );
$fh = fopen( $out, 'w' );
fputcsv( $fh, [ 'id', 'type', 'url', 'title', 'title_len', 'title_len_with_suffix', 'meta_desc', 'derived_desc_available', 'h1_in_content', 'bare_momentive', 'givesmart_alt_images', 'edit_link' ] );

$site   = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
$suffix = mb_strlen( ' • ' . $site );
$ids    = get_posts( [ 'post_type' => $types, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'type', 'no_found_rows' => true ] );

$tot = [ 'posts' => 0, 'title_over' => 0, 'no_desc' => 0, 'no_desc_derivable' => 0, 'multi_h1' => 0, 'bare' => 0, 'alt_mentions' => 0 ];
$by_type = [];

foreach ( $ids as $id ) {
	$p       = get_post( $id );
	$title   = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$len     = mb_strlen( $title );
	$custom  = (string) get_post_meta( $id, '_yoast_wpseo_title', true );
	$with    = $custom !== '' ? mb_strlen( $custom ) : $len + $suffix;
	$desc    = trim( (string) get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
	$derived = ( $desc === '' && function_exists( 'momentive_seo_derive_description' ) ) ? momentive_seo_derive_description( $id ) : '';
	$content = (string) $p->post_content;

	// H1s: the post-title block at level 1, plus level-1 heading blocks (or raw <h1> if larger).
	$title_h1 = preg_match_all( '/<!-- wp:post-title \{[^}]*"level":1[,}]/', $content );
	$head_h1  = max( preg_match_all( '/<!-- wp:heading \{[^}]*"level":1[,}]/', $content ), preg_match_all( '/<h1\b/i', $content ) );
	$h1       = $title_h1 + $head_h1;

	$plain  = wp_strip_all_tags( $content );
	$bare   = preg_match_all( '/\bMomentive\b(?!\s+Software|IQ)/u', $plain );
	$alts   = 0;
	if ( preg_match_all( '/<img\b[^>]*\balt="([^"]*)"/i', $content, $mm ) ) {
		foreach ( $mm[1] as $a ) {
			if ( stripos( $a, 'givesmart' ) !== false ) {
				$alts++;
			}
		}
	}

	$tot['posts']++;
	$by_type[ $p->post_type ] = ( $by_type[ $p->post_type ] ?? 0 ) + 1;
	if ( $with > 60 ) { $tot['title_over']++; }
	if ( $desc === '' ) {
		$tot['no_desc']++;
		if ( $derived === '' && trim( (string) $p->post_excerpt ) === '' ) { $tot['no_desc_derivable']++; }
	}
	if ( $h1 > 1 ) { $tot['multi_h1']++; }
	if ( $bare > 0 ) { $tot['bare']++; }
	if ( $alts > 0 ) { $tot['alt_mentions']++; }

	fputcsv( $fh, [ $id, $p->post_type, get_permalink( $id ), $title, $len, $with, $desc, $desc === '' ? ( $derived !== '' ? 'yes' : ( trim( (string) $p->post_excerpt ) !== '' ? 'excerpt' : 'NO' ) ) : '', $h1, $bare, $alts, get_edit_post_link( $id, 'raw' ) ] );
}
fclose( $fh );

// Attachments with empty alt text.
global $wpdb;
$empty_alt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_wp_attachment_image_alt' WHERE p.post_type='attachment' AND p.post_mime_type LIKE 'image/%' AND (m.meta_value IS NULL OR m.meta_value='')" );
$give_alt  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='_wp_attachment_image_alt' AND meta_value LIKE '%GiveSmart%'" );

WP_CLI::log( '' );
WP_CLI::log( 'Posts audited .................. ' . $tot['posts'] . ' (' . implode( ', ', array_map( fn( $k, $v ) => "$k:$v", array_keys( $by_type ), $by_type ) ) . ')' );
WP_CLI::log( 'Title > 60 incl. site suffix ... ' . $tot['title_over'] . '  (theme drops the suffix when over 60; the rest need shortening)' );
WP_CLI::log( 'No Yoast meta description ...... ' . $tot['no_desc'] . '  (theme fallback covers all but ' . $tot['no_desc_derivable'] . ' with no excerpt or usable paragraph)' );
WP_CLI::log( 'More than one H1 in content .... ' . $tot['multi_h1'] );
WP_CLI::log( 'Bare "Momentive" in content .... ' . $tot['bare'] . '  (review: MomentiveIQ and product names are excluded; legal lines may be intentional)' );
WP_CLI::log( 'Posts with GiveSmart in img alt  ' . $tot['alt_mentions'] );
WP_CLI::log( 'Attachments, empty alt text .... ' . $empty_alt );
WP_CLI::log( 'Attachments, alt mentions GiveSmart ' . $give_alt . '  (rewritten at render time)' );
WP_CLI::success( "CSV written: {$out}" );
