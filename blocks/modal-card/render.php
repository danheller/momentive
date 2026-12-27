<?php
/**
 * Front-end render: momentive/modal-card
 *
 * Variables supplied by WordPress: $attributes, $content (the inner blocks), $block.
 *
 * The inner blocks are printed once, inside a hidden .mc-detail, and cloned into
 * the shared dialog by modal-card.js. With scripting off (@media scripting: none)
 * the CSS shows .mc-detail inline instead, so nothing is lost.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow  = trim( (string) ( $attributes['eyebrow'] ?? '' ) );
$lead     = trim( (string) ( $attributes['lead'] ?? '' ) );
$emphasis = trim( (string) ( $attributes['emphasis'] ?? '' ) );
if ( '' === $lead && '' === $emphasis ) {
	return; // No headline: nothing to open, so render nothing.
}

$accent   = sanitize_hex_color( (string) ( $attributes['accentColor'] ?? '' ) );
$media_id = (int) ( $attributes['mediaId'] ?? 0 );
$src      = '';
$w        = (int) ( $attributes['mediaWidth'] ?? 0 );
$h        = (int) ( $attributes['mediaHeight'] ?? 0 );
$alt      = trim( (string) ( $attributes['mediaAlt'] ?? '' ) );
$img      = '';

if ( $media_id && get_post( $media_id ) ) {
	$full = wp_get_attachment_image_src( $media_id, 'full' );
	if ( $full ) {
		$src = $full[0];
		$w   = $w ?: (int) $full[1];
		$h   = $h ?: (int) $full[2];
	}
	if ( '' === $alt ) {
		$alt = trim( (string) get_post_meta( $media_id, '_wp_attachment_image_alt', true ) );
	}
	$img = wp_get_attachment_image( $media_id, 'large', false, [
		'alt'      => '',
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => '(min-width: 782px) 560px, 92vw',
	] );
}
if ( ! $img && ! empty( $attributes['mediaUrl'] ) ) {
	// Fallback when the attachment ID is missing (same convention as layered-graphic).
	$src = (string) $attributes['mediaUrl'];
	$img = sprintf(
		'<img src="%s" alt="" width="%d" height="%d" loading="lazy" decoding="async" />',
		esc_url( $src ),
		$w,
		$h
	);
}

$extra = [ 'class' => 'mc-card' ];
if ( $accent ) {
	$extra['style'] = '--mc-accent:' . $accent . ';';
}
if ( $src ) {
	$extra['data-media-src'] = esc_url_raw( $src );
	$extra['data-media-alt'] = $alt;
	$extra['data-media-w']   = (string) $w;
	$extra['data-media-h']   = (string) $h;
}
$wrapper = get_block_wrapper_attributes( $extra );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php if ( $eyebrow ) : ?>
		<p class="mc-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
	<?php endif; ?>
	<h3 class="mc-title">
		<button type="button" class="mc-open" aria-haspopup="dialog">
			<?php if ( $lead ) : ?><span class="mc-lead"><?php echo esc_html( $lead ); ?></span><?php endif; ?>
			<?php if ( $emphasis ) : ?> <strong class="mc-emph"><?php echo esc_html( $emphasis ); ?></strong><?php endif; ?>
		</button>
	</h3>
	<?php if ( $img ) : ?>
		<div class="mc-media"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php endif; ?>
	<span class="mc-expand" aria-hidden="true">
		<svg viewBox="0 0 24 24" focusable="false"><path d="M4 9V4h5M20 15v5h-5M4 4l6 6M20 20l-6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
	</span>
	<div class="mc-detail" hidden><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
</div>
