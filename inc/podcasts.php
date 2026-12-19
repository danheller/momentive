<?php

/**
 * Custom Post Type: Podcast Episodes
 *
 * Design notes
 * ─────────────────────────────────────────────────────────────────────────────
 * CPT key:  podcast-episode
 * URL slug: /podcast/{slug}/   Archive: /podcast/
 *
 * Episodes are created and kept current by inc/podcast-sync.php (hourly RSS
 * sync), not typed in by hand — though they are ordinary posts, so editors can
 * add one manually or take one over by ticking "Stop syncing this episode".
 *
 * Content architecture
 * ─────────────────────────────────────────────────────────────────────────────
 * post_content  Show notes only (paragraphs / lists). The page LAYOUT lives in
 *               templates/single-podcast-episode.html, so changing the layout
 *               never requires touching post content.
 * post_excerpt  First paragraph of the show notes (card text).
 * Featured img  16:9 YouTube thumbnail when the episode has a video; otherwise
 *               empty (inc/default-card-image.php supplies the card fallback).
 *
 * ACF fields (Podcast Episode Settings, acf-json/group_podcast_settings.json):
 *   audio_url, duration, season_number, episode_number, transcript_url,
 *   youtube_url, apple_url, spotify_url, sync_locked (+ the sync's own
 *   _podcast_* bookkeeping meta, which is not exposed in the editor).
 *
 * Rendering: blocks/podcast-player (player + "listen on" links).
 *
 * Categorisation: shared solution-scoped `category` taxonomy, like every other
 * resource type.
 */

add_action( 'init', 'momentive_podcasts_setup' );

function momentive_podcasts_setup(): void {

	$labels = [
		'name'               => _x( 'Podcast Episodes', 'Post type general name', 'momentive' ),
		'singular_name'      => _x( 'Podcast Episode', 'Post type singular name', 'momentive' ),
		'menu_name'          => _x( 'Podcast', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'     => _x( 'Podcast Episode', 'Add New on Toolbar', 'momentive' ),
		'add_new'            => __( 'Add New', 'momentive' ),
		'add_new_item'       => __( 'Add New Episode', 'momentive' ),
		'new_item'           => __( 'New Episode', 'momentive' ),
		'edit_item'          => __( 'Edit Episode', 'momentive' ),
		'view_item'          => __( 'View Episode', 'momentive' ),
		'all_items'          => __( 'All Episodes', 'momentive' ),
		'search_items'       => __( 'Search Episodes', 'momentive' ),
		'not_found'          => __( 'No episodes found.', 'momentive' ),
		'not_found_in_trash' => __( 'No episodes found in Trash.', 'momentive' ),
	];

	register_post_type( 'podcast-episode', [
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-microphone',
		'menu_position'      => 39,
		'show_in_rest'       => true,
		'supports'           => [ 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ],
		'rewrite'            => [ 'slug' => 'podcast', 'with_front' => false ],
		'has_archive'        => 'podcast',
		'show_in_nav_menus'  => true,
		'publicly_queryable' => true,
		'capability_type'    => 'post',
		'taxonomies'         => [ 'category', 'post_tag' ],
	] );
}

// One-time rewrite flush (bump the stamp to re-trigger).
add_action( 'init', function (): void {
	$stamp = '2026-11-10.1';
	if ( get_option( 'momentive_podcast_rewrite_stamp' ) !== $stamp ) {
		flush_rewrite_rules( false );
		update_option( 'momentive_podcast_rewrite_stamp', $stamp );
	}
}, 11 );

/**
 * Normalised platform links for an episode, in display order.
 *
 * Episode-level URL wins; the show-level URL from the site profile is the
 * fallback so every episode always offers all three services (Spotify in
 * particular has no keyless per-episode lookup, so it usually falls back).
 *
 * @return array<int,array{service:string,label:string,url:string,episode:bool}>
 */
function momentive_podcast_listen_links( int $post_id ): array {
	$cfg   = (array) momentive_site_config_value( 'podcast', [] );
	$items = [
		[ 'apple',   'Apple Podcasts', 'apple_url',   $cfg['apple_show_url']   ?? '' ],
		[ 'spotify', 'Spotify',        'spotify_url', $cfg['spotify_show_url'] ?? '' ],
		[ 'youtube', 'YouTube',        'youtube_url', $cfg['youtube_show_url'] ?? '' ],
	];

	$links = [];
	foreach ( $items as [ $service, $label, $meta_key, $fallback ] ) {
		$own = (string) get_post_meta( $post_id, $meta_key, true );
		$url = $own ?: (string) $fallback;
		if ( $url ) {
			$links[] = [
				'service' => $service,
				'label'   => $label,
				'url'     => $url,
				'episode' => (bool) $own,
				'icon'    => [ 'apple' => 'apple-podcasts', 'spotify' => 'spotify', 'youtube' => 'podcast-youtube' ][ $service ],
			];
		}
	}
	return $links;
}

/**
 * YouTube video ID from any common URL form, or ''.
 */
function momentive_podcast_youtube_id( string $url ): string {
	if ( preg_match( '#(?:youtu\.be/|[?&]v=|/embed/|/shorts/)([A-Za-z0-9_-]{11})#', $url, $m ) ) {
		return $m[1];
	}
	return '';
}

// ── Admin: list columns, last-sync notice, "Sync now" ────────────────────────

add_filter( 'manage_podcast-episode_posts_columns', function ( array $columns ): array {
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['momentive_podcast_links'] = __( 'Platforms', 'momentive' );
		}
	}
	return $new;
} );

add_action( 'manage_podcast-episode_posts_custom_column', function ( string $column, int $post_id ): void {
	if ( 'momentive_podcast_links' !== $column ) {
		return;
	}
	$have = [];
	foreach ( [ 'apple_url' => 'Apple', 'spotify_url' => 'Spotify', 'youtube_url' => 'YouTube' ] as $key => $label ) {
		if ( get_post_meta( $post_id, $key, true ) ) {
			$have[] = $label;
		}
	}
	echo $have ? esc_html( implode( ', ', $have ) ) : '—';
	if ( get_post_meta( $post_id, 'sync_locked', true ) ) {
		echo '<br><span style="color:#787c82">' . esc_html__( 'Sync off', 'momentive' ) . '</span>';
	}
}, 10, 2 );

add_action( 'admin_init', function (): void {
	if ( empty( $_GET['momentive_podcast_sync'] ) || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	check_admin_referer( 'momentive_podcast_sync' );
	momentive_podcast_sync();
	wp_safe_redirect( admin_url( 'edit.php?post_type=podcast-episode&momentive_podcast_synced=1' ) );
	exit;
} );

add_action( 'admin_notices', function (): void {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-podcast-episode' !== $screen->id ) {
		return;
	}
	$last = get_option( 'momentive_podcast_sync_last' );
	$url  = wp_nonce_url( admin_url( 'edit.php?post_type=podcast-episode&momentive_podcast_sync=1' ), 'momentive_podcast_sync' );

	echo '<div class="notice notice-info"><p>';
	if ( is_array( $last ) ) {
		printf(
			/* translators: 1: time ago, 2: created count, 3: updated count */
			esc_html__( 'Episodes sync from the podcast feed hourly. Last sync %1$s ago: %2$d new, %3$d updated.', 'momentive' ),
			esc_html( human_time_diff( (int) $last['time'] ) ),
			(int) $last['created'],
			(int) $last['updated']
		);
		if ( ! empty( $last['errors'] ) ) {
			echo ' <strong>' . esc_html( implode( ' · ', (array) $last['errors'] ) ) . '</strong>';
		}
		if ( ! empty( $last['notes'] ) ) {
			echo '<br>' . esc_html( implode( ' · ', (array) $last['notes'] ) );
		}
	} else {
		esc_html_e( 'Episodes sync from the podcast feed hourly. No sync has run yet.', 'momentive' );
	}
	echo ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Sync now', 'momentive' ) . '</a></p></div>';
} );
