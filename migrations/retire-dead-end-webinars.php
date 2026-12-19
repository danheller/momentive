<?php
/**
 * Retire "dead-end" webinars: published webinars that lead nowhere.
 *
 * A webinar is a dead end when ALL of these are true:
 *   - no recording: `video_embed_code` empty, no `recording_url` override, and no
 *     Wistia/YouTube/Vimeo embed in the post content
 *   - no form: `form_upcoming` and `form_ondemand` empty, and no HubSpot embed in a
 *     block in the post content
 *   - not a series page (`is_series`) — series containers are skipped
 *   - not an upcoming webinar (those may simply not have their form yet) — listed
 *     under "review" and never touched
 *
 * What it does (dry-run by default):
 *   - sets the post to Draft (default) or Trash (`trash` token)
 *   - stamps `_momentive_retired_dead_end` (ISO date) so a run can be found and reversed
 *   - writes a Redirection-plugin import CSV sending each retired URL (and its
 *     /recordings/{slug}/ twin, which the legacy /assets/ redirects can land on) to
 *     the webinars archive with a 301
 *   - writes a report CSV with title, date, and how many other published posts
 *     still link to it, so those links can be fixed
 *
 * Redirects must be imported in the Redirection plugin (Tools -> Import) for the
 * 301s to exist: a draft/trashed webinar otherwise 404s. (If you ever republish one,
 * delete its redirect first; the redirect would shadow the page.)
 *
 * Usage (positional tokens):
 *   wp eval-file migrations/retire-dead-end-webinars.php                 # dry run: lists + writes CSVs only
 *   wp eval-file migrations/retire-dead-end-webinars.php live            # drafts them
 *   wp eval-file migrations/retire-dead-end-webinars.php live trash      # trashes instead
 *   wp eval-file migrations/retire-dead-end-webinars.php only=123 limit=5
 *   wp eval-file migrations/retire-dead-end-webinars.php target=/webinars/   # redirect destination
 *   wp eval-file migrations/retire-dead-end-webinars.php out=/tmp/dead-end   # CSV path prefix
 *
 * Reverse a draft run:  wp post list --post_type=webinar --post_status=draft \
 *     --meta_key=_momentive_retired_dead_end --format=ids | xargs wp post update --post_status=publish
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Run with WP-CLI.\n" );
}
if ( ! function_exists( 'get_field' ) ) {
	WP_CLI::error( 'ACF is required.' );
}

$opts = [ 'live' => false, 'trash' => false, 'limit' => 0, 'only' => 0, 'target' => '', 'out' => '' ];
foreach ( (array) ( $args ?? [] ) as $tok ) {
	if ( 'live' === $tok ) {
		$opts['live'] = true;
	} elseif ( 'trash' === $tok ) {
		$opts['trash'] = true;
	} elseif ( preg_match( '/^(limit|only|target|out)=(.+)$/', $tok, $m ) ) {
		$opts[ $m[1] ] = $m[2];
	}
}
$live = $opts['live'] || getenv( 'MOMENTIVE_LIVE' ) === '1';
$verb = $opts['trash'] ? 'trash' : 'draft';

$archive = get_post_type_archive_link( 'webinar' );
$target  = $opts['target'] !== '' ? $opts['target'] : ( $archive ? (string) wp_parse_url( $archive, PHP_URL_PATH ) : '/webinars/' );

$prefix = $opts['out'] !== '' ? $opts['out'] : get_template_directory() . '/migrations/exports/dead-end-webinars-' . gmdate( 'Ymd-Hi' );
wp_mkdir_p( dirname( $prefix ) );

WP_CLI::log( $live ? "*** LIVE: will {$verb} dead-end webinars ***" : '--- DRY RUN (add the `live` token to change anything) ---' );

$q = [ 'post_type' => 'webinar', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'ASC' ];
if ( (int) $opts['only'] ) {
	$q['post__in'] = [ (int) $opts['only'] ];
}

$video_re = '#wistia|youtube(?:-nocookie)?\.com/embed|player\.vimeo\.com|<iframe[^>]+(?:video|player)#i';
$form_re  = '#hbspt\.forms|hsforms\.|"(?:hubspot_embed_code|field_6a2873ba3bf87)":"[^"]#i';

global $wpdb;
$report = fopen( $prefix . '-report.csv', 'w' );
fputcsv( $report, [ 'id', 'title', 'url', 'webinar_date', 'status_now', 'decision', 'linked_from_posts' ] );

$dead = [];
$counts = [ 'scanned' => 0, 'ok' => 0, 'series' => 0, 'review_upcoming' => 0, 'dead' => 0 ];

foreach ( get_posts( $q ) as $post ) {
	$counts['scanned']++;
	$id      = $post->ID;
	$content = (string) $post->post_content;

	$has_video = trim( (string) get_field( 'video_embed_code', $id ) ) !== ''
		|| trim( (string) get_field( 'recording_url', $id ) ) !== ''
		|| preg_match( $video_re, $content );
	$has_form  = trim( (string) get_field( 'form_upcoming', $id ) ) !== ''
		|| trim( (string) get_field( 'form_ondemand', $id ) ) !== ''
		|| preg_match( $form_re, $content );

	$status = function_exists( 'momentive_webinar_status' ) ? momentive_webinar_status( $id ) : '';
	$date   = (string) get_field( 'webinar_date', $id );
	$url    = get_permalink( $id );

	$decision = 'keep';
	if ( $has_video || $has_form ) {
		$counts['ok']++;
	} elseif ( function_exists( 'momentive_webinar_is_series' ) && momentive_webinar_is_series( $id ) ) {
		$decision = 'skip: series';
		$counts['series']++;
	} elseif ( 'upcoming' === $status ) {
		$decision = 'REVIEW: upcoming, no form yet';
		$counts['review_upcoming']++;
	} else {
		$decision = $verb;
		$counts['dead']++;
	}

	$slug  = $post->post_name;
	$links = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status='publish' AND ID<>%d AND post_type NOT IN ('revision','nav_menu_item') AND post_content LIKE %s",
		$id,
		'%' . $wpdb->esc_like( '/' . $slug ) . '%'
	) );

	if ( 'keep' !== $decision ) {
		fputcsv( $report, [ $id, $post->post_title, $url, $date, $status, $decision, $links ] );
	}
	if ( $decision !== $verb ) {
		if ( 0 === strpos( $decision, 'REVIEW' ) ) {
			WP_CLI::log( "  [review] #{$id} {$post->post_title} ({$date})" );
		}
		continue;
	}

	$dead[] = [ 'id' => $id, 'path' => (string) wp_parse_url( $url, PHP_URL_PATH ), 'slug' => $slug, 'links' => $links ];
	WP_CLI::log( sprintf( '  [%s] #%d %s (%s)%s', $verb, $id, $post->post_title, $date, $links ? "  — linked from {$links} post(s)" : '' ) );
	if ( (int) $opts['limit'] && count( $dead ) >= (int) $opts['limit'] ) {
		break;
	}
}
fclose( $report );

// Redirection-plugin import CSV (columns: source,target,regex,code,type,match).
$rd = fopen( $prefix . '-redirects.csv', 'w' );
fputcsv( $rd, [ 'source', 'target', 'regex', 'code', 'type', 'match' ] );
foreach ( $dead as $d ) {
	fputcsv( $rd, [ $d['path'], $target, 0, 301, 'url', 'url' ] );
	fputcsv( $rd, [ '/recordings/' . $d['slug'] . '/', $target, 0, 301, 'url', 'url' ] );
}
fclose( $rd );

if ( $live ) {
	foreach ( $dead as $d ) {
		update_post_meta( $d['id'], '_momentive_retired_dead_end', gmdate( 'c' ) );
		if ( $opts['trash'] ) {
			wp_trash_post( $d['id'] );
		} else {
			$r = wp_update_post( [ 'ID' => $d['id'], 'post_status' => 'draft' ], true );
			if ( is_wp_error( $r ) ) {
				WP_CLI::warning( "#{$d['id']}: " . $r->get_error_message() );
			}
		}
	}
}

WP_CLI::log( '' );
WP_CLI::log( sprintf( 'Scanned %d | have recording or form %d | series skipped %d | upcoming to review %d | dead ends %d', $counts['scanned'], $counts['ok'], $counts['series'], $counts['review_upcoming'], $counts['dead'] ) );
WP_CLI::log( 'Report:    ' . $prefix . '-report.csv' );
WP_CLI::log( 'Redirects: ' . $prefix . "-redirects.csv  (-> {$target}, 301; import in Redirection: Tools > Import)" );
WP_CLI::success( $live ? count( $dead ) . " webinars set to {$verb}." : 'Dry run complete; ' . count( $dead ) . " would be set to {$verb}." );
