<?php
/**
 * Front-end render: momentive/video-lightbox
 *
 * Variables supplied by WordPress: $attributes, $content (the inner blocks), $block.
 *
 * The first heading inside the card names the video (aria-label, lightbox
 * caption, VideoObject name); the last paragraph is its description.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$video_id = momentive_video_lightbox_youtube_id( trim( (string) ( $attributes['videoUrl'] ?? '' ) ) );
if ( '' === $video_id ) {
	return; // Nothing to play: render nothing rather than a dead card.
}

$title = '';
if ( preg_match( '#<h[1-6]\b[^>]*>(.*?)</h[1-6]>#is', (string) $content, $m ) ) {
	$title = trim( wp_strip_all_tags( $m[1] ) );
}
$description = '';
if ( preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', (string) $content, $m ) && $m[1] ) {
	$description = trim( wp_strip_all_tags( end( $m[1] ) ) );
}

$watch_url  = 'https://www.youtube.com/watch?v=' . $video_id;
$thumb      = 'https://i.ytimg.com/vi/' . $video_id . '/maxresdefault.jpg';
$thumb_hq   = 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg';
$poster_id  = (int) ( $attributes['posterId'] ?? 0 );
$poster_url = (string) ( $attributes['posterUrl'] ?? '' );
$label      = $title ? sprintf( /* translators: %s: video title */ __( 'Play video: %s', 'momentive' ), $title ) : __( 'Play video', 'momentive' );

$img = '';
if ( $poster_id ) {
	$img = wp_get_attachment_image( $poster_id, 'large', false, [ 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ] );
}
if ( ! $img && $poster_url ) {
	$img = sprintf( '<img src="%s" alt="" loading="lazy" decoding="async" />', esc_url( $poster_url ) );
}
if ( ! $img ) {
	// maxres is 16:9 but missing on some uploads (YouTube answers with a 120x90
	// placeholder); video-lightbox.js swaps to the hq thumbnail when that happens.
	$img = sprintf(
		'<img src="%s" data-fallback="%s" alt="" width="1280" height="720" loading="lazy" decoding="async" />',
		esc_url( $thumb ),
		esc_url( $thumb_hq )
	);
}

$wrapper = get_block_wrapper_attributes( [
	'class'            => 'vl-card',
	'data-video-id'    => $video_id,
	'data-video-title' => $title,
] );

// VideoObject structured data, only when an upload date is set (Google requires it).
$schema = '';
$upload = trim( (string) ( $attributes['uploadDate'] ?? '' ) );
if ( $title && preg_match( '/^\d{4}-\d{2}-\d{2}/', $upload ) ) {
	$data = [
		'@context'     => 'https://schema.org',
		'@type'        => 'VideoObject',
		'name'         => $title,
		'description'  => $description ?: $title,
		'thumbnailUrl' => $thumb,
		'uploadDate'   => $upload,
		'embedUrl'     => 'https://www.youtube.com/embed/' . $video_id,
	];
	$duration = trim( (string) ( $attributes['duration'] ?? '' ) );
	if ( preg_match( '/^PT(?:\d+H)?(?:\d+M)?(?:\d+S)?$/', $duration ) ) {
		$data['duration'] = $duration;
	}
	$schema = '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . '</script>';
}
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<a class="vl-trigger" href="<?php echo esc_url( $watch_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $label ); ?>">
		<?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="vl-play" aria-hidden="true">
			<svg viewBox="0 0 24 24" focusable="false"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l10.99-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z"/></svg>
		</span>
	</a>
	<div class="vl-body">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<?php echo $schema; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
