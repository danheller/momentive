<?php

/**
 * Podcast sync: RSS feed → `podcast-episode` posts.
 *
 * Source of truth is the show's RSS feed (hosted on Riverside; see the
 * `podcast` key in config/profiles/*.php). Each run:
 *
 *   1. Fetches the feed and upserts one post per episode, keyed on the feed
 *      <guid> (stored as `_podcast_guid`). Never deletes anything.
 *   2. Enriches each episode with per-episode platform links:
 *        Apple   — iTunes lookup API, matched on episodeGuid (exact).
 *        YouTube — the playlist's public Atom feed, matched on title.
 *        Spotify — no keyless per-episode source; stays blank unless an
 *                  editor fills it in (the show link is the fallback).
 *   3. Sideloads the 16:9 YouTube thumbnail as the featured image when the
 *      episode has none yet.
 *
 * Editor safety: an episode is only rewritten from the feed when the feed's
 * content for it actually changed (hash), and never when "Stop syncing this
 * episode" (`sync_locked`) is ticked. Blank link/thumbnail slots are always
 * filled in, never overwritten.
 *
 * Triggers: hourly WP-Cron, "Sync now" on the episode list, and
 *   wp momentive podcast-sync [--live]     (dry run unless --live)
 *
 * Status of new episodes is 'publish' (the marketing team has already released
 * them on the platforms); filter `momentive_podcast_sync_status` to 'draft' to
 * hold new ones for review.
 */

const MOMENTIVE_PODCAST_CRON_HOOK = 'momentive_podcast_sync_event';

// ── Scheduling ────────────────────────────────────────────────────────────────

add_action( 'init', function (): void {
	if ( ! momentive_podcast_config( 'feed_url' ) ) {
		return;
	}
	if ( ! wp_next_scheduled( MOMENTIVE_PODCAST_CRON_HOOK ) ) {
		wp_schedule_event( time() + 300, 'hourly', MOMENTIVE_PODCAST_CRON_HOOK );
	}
} );

add_action( MOMENTIVE_PODCAST_CRON_HOOK, function (): void {
	momentive_podcast_sync();
} );

add_action( 'switch_theme', function (): void {
	wp_clear_scheduled_hook( MOMENTIVE_PODCAST_CRON_HOOK );
} );

function momentive_podcast_config( string $key ): string {
	$cfg = momentive_site_config_value( 'podcast', [] );
	return is_array( $cfg ) ? (string) ( $cfg[ $key ] ?? '' ) : '';
}

// ── WP-CLI ────────────────────────────────────────────────────────────────────

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'momentive podcast-sync', function ( array $args, array $assoc ): void {
		$live   = isset( $assoc['live'] );
		$result = momentive_podcast_sync( ! $live );
		foreach ( $result['log'] as $line ) {
			WP_CLI::log( $line );
		}
		WP_CLI::success( sprintf(
			'%s: %d new, %d updated, %d unchanged, %d locked.%s',
			$live ? 'Live' : 'Dry run (pass --live to write)',
			$result['created'],
			$result['updated'],
			$result['unchanged'],
			$result['locked'],
			$result['errors'] ? ' Errors: ' . implode( '; ', $result['errors'] ) : ''
		) );
	} );
}

// ── Main entry point ──────────────────────────────────────────────────────────

/**
 * Run one sync.
 *
 * @param bool $dry_run When true nothing is written (no posts, meta, media, or
 *                      status option); the returned log says what would happen.
 * @return array{created:int,updated:int,unchanged:int,locked:int,errors:string[],notes:string[],log:string[]}
 */
function momentive_podcast_sync( bool $dry_run = false ): array {
	$out = [ 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'locked' => 0, 'errors' => [], 'notes' => [], 'log' => [] ];

	// Overlap guard (cron + manual click). Dry runs don't take the lock.
	if ( ! $dry_run ) {
		if ( get_transient( 'momentive_podcast_sync_lock' ) ) {
			$out['errors'][] = 'A sync is already running.';
			return $out;
		}
		set_transient( 'momentive_podcast_sync_lock', 1, 5 * MINUTE_IN_SECONDS );
	}

	try {
		$feed_url = momentive_podcast_config( 'feed_url' );
		$episodes = $feed_url ? momentive_podcast_fetch_feed( $feed_url, $out['errors'] ) : [];

		if ( ! $episodes ) {
			if ( ! $out['errors'] ) {
				$out['errors'][] = 'Feed contained no episodes.';
			}
			return $out;
		}

		$apple   = momentive_podcast_fetch_apple( $out['notes'] );
		$youtube = momentive_podcast_fetch_youtube( $out['notes'] );
		$spotify = momentive_podcast_fetch_spotify( $out['notes'] );

		if ( ! $dry_run ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$no_yt = 0;
		foreach ( $episodes as $ep ) {
			$ep['apple_url'] = $apple[ $ep['guid'] ] ?? '';
			$yt              = momentive_podcast_match_youtube( $ep['title'], $youtube );
			$ep['youtube_url'] = $yt ? 'https://www.youtube.com/watch?v=' . $yt : '';
			$ep['spotify_url'] = momentive_podcast_match_spotify( $ep['title'], $spotify );
			if ( ! $yt ) {
				$no_yt++;
			}
			momentive_podcast_upsert( $ep, $dry_run, $out );
		}
		if ( $no_yt ) {
			$out['notes'][] = sprintf( '%d episode(s) have no YouTube match (set the YouTube URL by hand if one exists).', $no_yt );
		}
	} catch ( Throwable $e ) {
		$out['errors'][] = $e->getMessage();
	} finally {
		if ( ! $dry_run ) {
			delete_transient( 'momentive_podcast_sync_lock' );
			update_option( 'momentive_podcast_sync_last', [
				'time'    => time(),
				'created' => $out['created'],
				'updated' => $out['updated'],
				'errors'  => $out['errors'],
				'notes'   => $out['notes'],
			], false );
		}
	}

	return $out;
}

// ── Fetching / parsing ────────────────────────────────────────────────────────

/**
 * @param string[] $errors Appended to on failure.
 * @return array<int,array<string,mixed>> Episodes, oldest first.
 */
function momentive_podcast_fetch_feed( string $url, array &$errors ): array {
	$res = wp_remote_get( $url, [ 'timeout' => 20 ] );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		$errors[] = 'Could not fetch the podcast feed' . ( is_wp_error( $res ) ? ': ' . $res->get_error_message() : '.' );
		return [];
	}

	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_string( wp_remote_retrieve_body( $res ), 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET );
	libxml_use_internal_errors( $prev );
	if ( ! $xml || ! isset( $xml->channel->item ) ) {
		$errors[] = 'Podcast feed is not valid RSS.';
		return [];
	}

	$episodes = [];
	foreach ( $xml->channel->item as $item ) {
		$itunes  = $item->children( 'itunes', true );
		$podcast = $item->children( 'podcast', true );

		if ( 'trailer' === strtolower( (string) $itunes->episodeType ) ) {
			continue;
		}

		$guid  = trim( (string) $item->guid );
		$title = trim( (string) ( $itunes->title ?: $item->title ) );
		if ( '' === $guid || '' === $title ) {
			continue;
		}

		$ts = strtotime( (string) $item->pubDate );
		$episodes[] = [
			'guid'           => $guid,
			'title'          => $title,
			'description'    => (string) $item->description,
			'timestamp'      => $ts ?: time(),
			'audio_url'      => isset( $item->enclosure ) ? (string) $item->enclosure['url'] : '',
			'duration'       => trim( (string) $itunes->duration ),
			'season_number'  => (int) $itunes->season,
			'episode_number' => (int) $itunes->episode,
			'transcript_url' => isset( $podcast->transcript ) ? (string) $podcast->transcript['url'] : '',
		];
	}

	usort( $episodes, fn( $a, $b ) => $a['timestamp'] <=> $b['timestamp'] );
	return $episodes;
}

/**
 * Apple episode URLs keyed by feed GUID. Failure is non-fatal.
 *
 * @param string[] $notes
 * @return array<string,string>
 */
function momentive_podcast_fetch_apple( array &$notes ): array {
	$id = momentive_podcast_config( 'apple_id' );
	if ( ! $id ) {
		return [];
	}
	$res = wp_remote_get( 'https://itunes.apple.com/lookup?entity=podcastEpisode&limit=200&id=' . rawurlencode( $id ), [ 'timeout' => 15 ] );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		$notes[] = 'Apple lookup unavailable this run.';
		return [];
	}
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	$map  = [];
	foreach ( (array) ( $data['results'] ?? [] ) as $row ) {
		if ( ( $row['wrapperType'] ?? '' ) === 'podcastEpisode' && ! empty( $row['episodeGuid'] ) && ! empty( $row['trackViewUrl'] ) ) {
			$map[ $row['episodeGuid'] ] = remove_query_arg( 'uo', $row['trackViewUrl'] );
		}
	}
	return $map;
}

/**
 * Videos from the YouTube playlist's public Atom feed. Failure is non-fatal.
 *
 * @param string[] $notes
 * @return array<int,array{id:string,title:string}>
 */
function momentive_podcast_fetch_youtube( array &$notes ): array {
	$list = momentive_podcast_config( 'youtube_playlist_id' );
	if ( ! $list ) {
		return [];
	}
	$res = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . rawurlencode( $list ), [ 'timeout' => 15 ] );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		$notes[] = 'YouTube feed unavailable this run.';
		return [];
	}
	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_string( wp_remote_retrieve_body( $res ), 'SimpleXMLElement', LIBXML_NONET );
	libxml_use_internal_errors( $prev );
	if ( ! $xml ) {
		$notes[] = 'YouTube feed was not valid XML.';
		return [];
	}

	$videos = [];
	foreach ( $xml->children( 'http://www.w3.org/2005/Atom' )->entry as $entry ) {
		$id = (string) $entry->children( 'http://www.youtube.com/xml/schemas/2015' )->videoId;
		if ( $id ) {
			$videos[] = [ 'id' => $id, 'title' => (string) $entry->children( 'http://www.w3.org/2005/Atom' )->title ];
		}
	}
	return $videos;
}

/**
 * Spotify episodes via the Web API (client-credentials flow). Needs
 * MOMENTIVE_SPOTIFY_CLIENT_ID / MOMENTIVE_SPOTIFY_CLIENT_SECRET in wp-config.php
 * (never in the theme); without them this is a silent no-op and the show-level
 * link is used. Failure is non-fatal.
 *
 * @param string[] $notes
 * @return array<int,array{url:string,title:string}>
 */
function momentive_podcast_fetch_spotify( array &$notes ): array {
	if ( ! defined( 'MOMENTIVE_SPOTIFY_CLIENT_ID' ) || ! defined( 'MOMENTIVE_SPOTIFY_CLIENT_SECRET' ) ) {
		return [];
	}
	if ( ! preg_match( '#/show/([A-Za-z0-9]+)#', momentive_podcast_config( 'spotify_show_url' ), $m ) ) {
		return [];
	}

	$tok = wp_remote_post( 'https://accounts.spotify.com/api/token', [
		'timeout' => 15,
		'headers' => [ 'Authorization' => 'Basic ' . base64_encode( MOMENTIVE_SPOTIFY_CLIENT_ID . ':' . MOMENTIVE_SPOTIFY_CLIENT_SECRET ) ],
		'body'    => [ 'grant_type' => 'client_credentials' ],
	] );
	$token = is_wp_error( $tok ) ? '' : (string) ( json_decode( wp_remote_retrieve_body( $tok ), true )['access_token'] ?? '' );
	if ( '' === $token ) {
		$notes[] = 'Spotify login failed (check the client ID/secret).';
		return [];
	}

	$episodes = [];
	$url      = 'https://api.spotify.com/v1/shows/' . $m[1] . '/episodes?limit=10&market=US';
	for ( $page = 0; $url && $page < 10; $page++ ) {
		$res = wp_remote_get( $url, [ 'timeout' => 15, 'headers' => [ 'Authorization' => 'Bearer ' . $token ] ] );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			if ( is_wp_error( $res ) ) {
				$why = $res->get_error_message();
			} else {
				$body = json_decode( wp_remote_retrieve_body( $res ), true );
				$why  = 'HTTP ' . (int) wp_remote_retrieve_response_code( $res ) . ': '
					. ( $body['error']['message'] ?? $body['error_description'] ?? substr( wp_strip_all_tags( wp_remote_retrieve_body( $res ) ), 0, 120 ) );
			}
			$notes[] = 'Spotify episode lookup unavailable this run (' . $why . ').';
			break;
		}
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		foreach ( (array) ( $data['items'] ?? [] ) as $row ) {
			$link = $row['external_urls']['spotify'] ?? '';
			if ( $link && ! empty( $row['name'] ) ) {
				$episodes[] = [ 'url' => remove_query_arg( 'si', $link ), 'title' => (string) $row['name'] ];
			}
		}
		$url = $data['next'] ?? '';
	}
	return $episodes;
}

/**
 * Spotify episode URL by title (exact normalised, then containment), or ''.
 *
 * @param array<int,array{url:string,title:string}> $episodes
 */
function momentive_podcast_match_spotify( string $title, array $episodes ): string {
	$norm = fn( string $s ): string => preg_replace( '/[^a-z0-9]+/', '', strtolower( html_entity_decode( $s, ENT_QUOTES ) ) );
	$t    = $norm( $title );
	if ( '' === $t ) {
		return '';
	}
	foreach ( $episodes as $e ) {
		if ( $norm( $e['title'] ) === $t ) {
			return $e['url'];
		}
	}
	foreach ( $episodes as $e ) {
		$n = $norm( $e['title'] );
		if ( '' !== $n && ( str_contains( $n, $t ) || str_contains( $t, $n ) ) ) {
			return $e['url'];
		}
	}
	return '';
}

/**
 * Match an episode title to a YouTube video: exact normalised match first,
 * then containment either way, then ≥ 85% similarity. '' when nothing fits.
 *
 * @param array<int,array{id:string,title:string}> $videos
 */
function momentive_podcast_match_youtube( string $title, array $videos ): string {
	$norm = fn( string $s ): string => preg_replace( '/[^a-z0-9]+/', '', strtolower( html_entity_decode( $s, ENT_QUOTES ) ) );
	$t    = $norm( $title );
	if ( '' === $t ) {
		return '';
	}

	foreach ( $videos as $v ) {
		if ( $norm( $v['title'] ) === $t ) {
			return $v['id'];
		}
	}
	foreach ( $videos as $v ) {
		$n = $norm( $v['title'] );
		if ( '' !== $n && ( str_contains( $n, $t ) || str_contains( $t, $n ) ) ) {
			return $v['id'];
		}
	}
	$best = [ 0.0, '' ];
	foreach ( $videos as $v ) {
		similar_text( $t, $norm( $v['title'] ), $pct );
		if ( $pct > $best[0] ) {
			$best = [ $pct, $v['id'] ];
		}
	}
	return $best[0] >= 85 ? $best[1] : '';
}

// ── Show notes → blocks ───────────────────────────────────────────────────────

/**
 * Convert the feed's HTML description to block markup.
 *
 * Paragraphs become core/paragraph (empty ones dropped). Lists go in a Custom
 * HTML block — always valid, unlike a hand-serialised core/list whose saved
 * markup changes between WordPress versions — and consecutive lists are merged
 * (the feed emits one single-item <ol> per point, which would number "1." each).
 *
 * @return array{content:string,excerpt:string}
 */
function momentive_podcast_notes_to_blocks( string $html ): array {
	$dom  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_use_internal_errors( $prev );

	$root = $dom->getElementById( 'root' );
	if ( ! $root ) {
		$text = trim( wp_strip_all_tags( $html ) );
		return [ 'content' => $text ? "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->" : '', 'excerpt' => wp_trim_words( $text, 40 ) ];
	}

	$inner = function ( DOMNode $n ) use ( $dom ): string {
		$s = '';
		foreach ( $n->childNodes as $c ) {
			$s .= $dom->saveHTML( $c );
		}
		return trim( $s );
	};
	$is_blank = fn( string $s ): bool => '' === trim( str_replace( [ "\xC2\xA0", '&nbsp;' ], ' ', wp_strip_all_tags( $s ) ) );

	$blocks  = [];
	$excerpt = '';
	$pending = null; // [ tag, [ li html… ] ] — list being merged

	$flush = function () use ( &$pending, &$blocks ): void {
		if ( $pending ) {
			[ $tag, $items ] = $pending;
			$blocks[] = "<!-- wp:html -->\n<{$tag}><li>" . implode( '</li><li>', $items ) . "</li></{$tag}>\n<!-- /wp:html -->";
			$pending  = null;
		}
	};

	foreach ( $root->childNodes as $node ) {
		if ( ! $node instanceof DOMElement ) {
			continue;
		}
		$tag = strtolower( $node->tagName );

		if ( 'ol' === $tag || 'ul' === $tag ) {
			if ( $pending && $pending[0] !== $tag ) {
				$flush();
			}
			$pending ??= [ $tag, [] ];
			foreach ( $node->getElementsByTagName( 'li' ) as $li ) {
				$pending[1][] = wp_kses_post( $inner( $li ) );
			}
			continue;
		}

		$flush();
		if ( 'p' !== $tag && ! preg_match( '/^h[1-6]$/', $tag ) ) {
			continue;
		}
		$text = wp_kses_post( $inner( $node ) );
		if ( $is_blank( $text ) ) {
			continue;
		}
		if ( 'p' === $tag ) {
			$blocks[] = "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->";
			if ( '' === $excerpt ) {
				$excerpt = wp_trim_words( wp_strip_all_tags( $text ), 40 );
			}
		} else {
			$level    = (int) substr( $tag, 1 );
			$attr     = 2 === $level ? '' : ' ' . wp_json_encode( [ 'level' => $level ] );
			$blocks[] = "<!-- wp:heading{$attr} -->\n<{$tag} class=\"wp-block-heading\">{$text}</{$tag}>\n<!-- /wp:heading -->";
		}
	}
	$flush();

	return [ 'content' => implode( "\n\n", $blocks ), 'excerpt' => $excerpt ];
}

// ── Upsert ────────────────────────────────────────────────────────────────────

/**
 * Create or refresh one episode.
 *
 * @param array<string,mixed> $ep  Parsed episode plus apple_url / youtube_url.
 * @param array<string,mixed> $out Running result (by reference).
 */
function momentive_podcast_upsert( array $ep, bool $dry_run, array &$out ): void {
	$notes = momentive_podcast_notes_to_blocks( $ep['description'] );
	$hash  = md5( wp_json_encode( [ $ep['title'], $ep['description'], $ep['audio_url'], $ep['duration'], $ep['transcript_url'] ] ) );

	$found = get_posts( [
		'post_type'      => 'podcast-episode',
		'post_status'    => 'any',
		'meta_key'       => '_podcast_guid',
		'meta_value'     => $ep['guid'],
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	] );
	$post_id = $found ? (int) $found[0] : 0;

	$feed_fields = [
		'audio_url'      => $ep['audio_url'],
		'duration'       => $ep['duration'],
		'season_number'  => $ep['season_number'] ?: '',
		'episode_number' => $ep['episode_number'] ?: '',
		'transcript_url' => $ep['transcript_url'],
	];

	// ── Create ───────────────────────────────────────────────────────────────
	if ( ! $post_id ) {
		$out['created']++;
		$out['log'][] = ( $dry_run ? '[dry] would create: ' : 'created: ' ) . $ep['title'];
		if ( $dry_run ) {
			return;
		}

		$gmt     = gmdate( 'Y-m-d H:i:s', $ep['timestamp'] );
		$post_id = wp_insert_post( wp_slash( [
			'post_type'     => 'podcast-episode',
			'post_status'   => apply_filters( 'momentive_podcast_sync_status', 'publish' ),
			'post_title'    => $ep['title'],
			'post_content'  => $notes['content'],
			'post_excerpt'  => $notes['excerpt'],
			'post_date'     => get_date_from_gmt( $gmt ),
			'post_date_gmt' => $gmt,
		] ), true );
		if ( is_wp_error( $post_id ) ) {
			$out['errors'][] = $ep['title'] . ': ' . $post_id->get_error_message();
			$out['created']--;
			return;
		}
		update_post_meta( $post_id, '_podcast_guid', $ep['guid'] );
		update_post_meta( $post_id, '_podcast_hash', $hash );
		foreach ( $feed_fields as $k => $v ) {
			momentive_podcast_set_field( $k, $v, $post_id );
		}
	}
	// ── Update ───────────────────────────────────────────────────────────────
	else {
		if ( get_post_meta( $post_id, 'sync_locked', true ) ) {
			$out['locked']++;
			return;
		}

		$changed = get_post_meta( $post_id, '_podcast_hash', true ) !== $hash;
		$filled  = false;

		if ( $changed ) {
			$out['updated']++;
			$out['log'][] = ( $dry_run ? '[dry] would update: ' : 'updated: ' ) . $ep['title'];
			if ( ! $dry_run ) {
				wp_update_post( wp_slash( [
					'ID'           => $post_id,
					'post_title'   => $ep['title'],
					'post_content' => $notes['content'],
					'post_excerpt' => $notes['excerpt'],
				] ) );
				update_post_meta( $post_id, '_podcast_hash', $hash );
				foreach ( $feed_fields as $k => $v ) {
					momentive_podcast_set_field( $k, $v, $post_id );
				}
			}
		}

		// Blank slots only — never overwrite an editor's value.
		foreach ( [ 'apple_url', 'youtube_url', 'spotify_url' ] as $k ) {
			if ( ! empty( $ep[ $k ] ) && ! get_post_meta( $post_id, $k, true ) ) {
				$filled = true;
				$out['log'][] = ( $dry_run ? '[dry] would set ' : 'set ' ) . $k . ': ' . $ep['title'];
				if ( ! $dry_run ) {
					momentive_podcast_set_field( $k, $ep[ $k ], $post_id );
				}
			}
		}

		if ( ! $changed && ! $filled && ( has_post_thumbnail( $post_id ) || ! $ep['youtube_url'] ) ) {
			$out['unchanged']++;
			return;
		}
		if ( $dry_run ) {
			return;
		}
	}

	// ── Links + thumbnail (create and update paths) ──────────────────────────
	foreach ( [ 'apple_url', 'youtube_url', 'spotify_url' ] as $k ) {
		if ( ! empty( $ep[ $k ] ) && ! get_post_meta( $post_id, $k, true ) ) {
			momentive_podcast_set_field( $k, $ep[ $k ], $post_id );
		}
	}

	if ( ! has_post_thumbnail( $post_id ) ) {
		$video_id = momentive_podcast_youtube_id( (string) get_post_meta( $post_id, 'youtube_url', true ) );
		if ( $video_id ) {
			$att = momentive_podcast_sideload_thumbnail( $video_id, $post_id, $ep['title'] );
			if ( is_wp_error( $att ) ) {
				$out['notes'][] = $ep['title'] . ': thumbnail failed (' . $att->get_error_message() . ')';
			} else {
				set_post_thumbnail( $post_id, $att );
			}
		}
	}
}

/** ACF-aware field write (keeps the field-key reference), plain meta otherwise. */
function momentive_podcast_set_field( string $name, $value, int $post_id ): void {
	if ( function_exists( 'update_field' ) ) {
		update_field( $name, $value, $post_id );
	} else {
		update_post_meta( $post_id, $name, $value );
	}
}

/**
 * Sideload a YouTube thumbnail (maxres, else the 16:9 medium size), deduped by
 * `_momentive_source_url` like the migration scripts.
 *
 * @return int|WP_Error Attachment ID.
 */
function momentive_podcast_sideload_thumbnail( string $video_id, int $post_id, string $title ) {
	foreach ( [ 'maxresdefault', 'mqdefault' ] as $variant ) {
		$url  = "https://i.ytimg.com/vi/{$video_id}/{$variant}.jpg";
		$have = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_momentive_source_url',
			'meta_value'     => $url,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		] );
		if ( $have ) {
			return (int) $have[0];
		}

		$head = wp_remote_head( $url, [ 'timeout' => 10 ] );
		if ( is_wp_error( $head ) || 200 !== (int) wp_remote_retrieve_response_code( $head ) ) {
			continue; // no maxres for this video — try the next size
		}

		$tmp = download_url( $url, 20 );
		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}
		$att = media_handle_sideload( [ 'name' => "podcast-{$video_id}.jpg", 'tmp_name' => $tmp ], $post_id, $title );
		if ( is_wp_error( $att ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return $att;
		}
		update_post_meta( $att, '_momentive_source_url', $url );
		return (int) $att;
	}
	return new WP_Error( 'no_thumb', 'No thumbnail available on YouTube.' );
}
