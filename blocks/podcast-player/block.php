<?php
/**
 * Block: momentive/podcast-player
 *
 * Renders, for the current `podcast-episode` post:
 *   • a YouTube embed (privacy-enhanced domain, lazy) when the episode has a
 *     youtube_url, otherwise a native <audio> player on audio_url;
 *   • "Listen on" links to Apple Podcasts / Spotify / YouTube (episode-level
 *     link when known, the show link otherwise — see momentive_podcast_listen_links());
 *   • duration and a transcript link when present.
 *
 * No ACF fields. Reads the post via get_the_ID(): it sits in a template
 * (templates/single-podcast-episode.html), where ACF's own $post_id is the
 * same value anyway.
 */

if ( ! function_exists( 'momentive_register_podcast_player_block' ) ) {

	add_action( 'init', 'momentive_register_podcast_player_block' );

	function momentive_register_podcast_player_block(): void {
		wp_register_style(
			'momentive-podcast-player',
			get_template_directory_uri() . '/blocks/podcast-player/podcast-player.css',
			[],
			(string) filemtime( get_template_directory() . '/blocks/podcast-player/podcast-player.css' )
		);
		register_block_type( __DIR__ );
	}

	// Front-end styles on episode pages (the block lives in the template, not
	// post_content, so momentive_content_has_block() can't see it).
	add_action( 'wp_enqueue_scripts', function (): void {
		if ( is_singular( 'podcast-episode' ) ) {
			wp_enqueue_style( 'momentive-podcast-player' );
		}
	} );
}

// ── Render template ───────────────────────────────────────────────────────────

if ( ! isset( $block ) ) return;

$post_id = (int) get_the_ID();
if ( ! $post_id || 'podcast-episode' !== get_post_type( $post_id ) ) {
	if ( ! empty( $is_preview ) ) {
		echo '<div class="is-placeholder">Podcast player: shows on episode pages.</div>';
	}
	return;
}

$video_id   = momentive_podcast_youtube_id( (string) get_post_meta( $post_id, 'youtube_url', true ) );
$audio_url  = (string) get_post_meta( $post_id, 'audio_url', true );
$duration   = (string) get_post_meta( $post_id, 'duration', true );
$transcript = (string) get_post_meta( $post_id, 'transcript_url', true );
$links      = momentive_podcast_listen_links( $post_id );

// "00:31:14" → "31 min"; "01:02:00" → "1 hr 2 min".
$duration_label = '';
if ( preg_match( '/^(?:(\d+):)?(\d+):(\d+)$/', $duration, $m ) ) {
	$hours = (int) $m[1];
	$mins  = (int) $m[2] + ( (int) $m[3] >= 30 ? 1 : 0 );
	$duration_label = $hours ? sprintf( '%d hr %d min', $hours, $mins ) : sprintf( '%d min', max( 1, $mins ) );
}

if ( ! $video_id && ! $audio_url && ! $links ) return;
?>
<div class="podcast-player">

	<?php if ( $video_id ) : ?>
		<div class="podcast-player__video">
			<iframe
				src="<?php echo esc_url( 'https://www.youtube-nocookie.com/embed/' . $video_id . '?rel=0' ); ?>"
				title="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
				loading="lazy"
				allow="accelerometer; encrypted-media; picture-in-picture; fullscreen"
				referrerpolicy="strict-origin-when-cross-origin"
				allowfullscreen></iframe>
		</div>
	<?php elseif ( $audio_url ) : ?>
		<audio class="podcast-player__audio" controls preload="none" src="<?php echo esc_url( $audio_url ); ?>">
			<a href="<?php echo esc_url( $audio_url ); ?>"><?php esc_html_e( 'Download the episode audio', 'momentive' ); ?></a>
		</audio>
	<?php endif; ?>

	<?php if ( $duration_label || $transcript ) : ?>
		<p class="podcast-player__meta">
			<?php if ( $duration_label ) : ?>
				<span><?php echo esc_html( $duration_label ); ?></span>
			<?php endif; ?>
			<?php if ( $transcript ) : ?>
				<a href="<?php echo esc_url( $transcript ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read the transcript', 'momentive' ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>

	<?php if ( $links ) : ?>
		<div class="podcast-player__links">
			<p class="podcast-player__links-label"><?php esc_html_e( 'Listen on', 'momentive' ); ?></p>
			<ul>
				<?php foreach ( $links as $link ) : ?>
					<li>
						<a class="podcast-player__link podcast-player__link--<?php echo esc_attr( $link['service'] ); ?>"
							href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener">
							<?php echo momentive_render_icon( $link['icon'], 'class="podcast-player__icon"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span><?php echo esc_html( $link['label'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

</div>
