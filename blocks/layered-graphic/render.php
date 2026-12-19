<?php
/**
 * Front-end render: momentive/layered-graphic
 *
 * Variables supplied by WordPress: $attributes, $content (rendered
 * momentive/graphic-overlay children), $block.
 *
 * The photo is the base layer; overlays are absolutely positioned HTML on top.
 * With an inset, the photo stops short of one edge so a large overlay can hang
 * off that side without covering the subject. The wrapper's aspect-ratio is
 * the photo's own ratio compensated for the inset, so the photo is never
 * cropped by the inset itself.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$media_id  = (int) ( $attributes['mediaId'] ?? 0 );
$media_url = (string) ( $attributes['mediaUrl'] ?? '' );
$alt       = (string) ( $attributes['mediaAlt'] ?? '' );
$width     = (int) ( $attributes['mediaWidth'] ?? 0 );
$height    = (int) ( $attributes['mediaHeight'] ?? 0 );
$inset     = in_array( $attributes['inset'] ?? 'none', [ 'none', 'left', 'right' ], true ) ? $attributes['inset'] : 'none';
$parallax  = ! empty( $attributes['parallax'] );
// Inner photo drift needs the image scaled up ~8% (which crops its edges); screenshots turn it off.
$photo_drift = ! array_key_exists( 'photoParallax', $attributes ) || ! empty( $attributes['photoParallax'] );

// "Plain" mode: no photo, just a coloured frame (Color panel) with overlays on it.
$plain = ! empty( $attributes['plain'] ) && ! $media_id && ! $media_url;

if ( ! $plain && ! $media_id && ! $media_url ) {
	return;
}

$img = '';
if ( $media_id ) {
	$meta = wp_get_attachment_metadata( $media_id );
	if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		$width  = (int) $meta['width'];
		$height = (int) $meta['height'];
	}
	$img_attrs = [
		'class'   => 'lg-img',
		// 720px leaves headroom for the lg-bleed-right/left classes (graphic grows up to ~10rem wider).
		'sizes'   => '(max-width: 900px) 100vw, 720px',
		'loading' => 'lazy',
	];
	if ( '' !== $alt ) {
		$img_attrs['alt'] = $alt;
	}
	$img = wp_get_attachment_image( $media_id, 'large', false, $img_attrs );
}
if ( empty( $img ) && $media_url ) {
	// URL mode: a theme asset in a pattern, or an attachment ID that doesn't exist in this
	// database (content moved between environments), so fall back to the saved URL.
	$img = sprintf(
		'<img class="lg-img" src="%s" alt="%s"%s loading="lazy" decoding="async" />',
		esc_url( $media_url ),
		esc_attr( $alt ),
		( $width && $height ) ? sprintf( ' width="%d" height="%d"', $width, $height ) : ''
	);
}

if ( ! $img && ! $plain ) {
	return;
}

$inset_pct = ( 'none' === $inset || $plain ) ? 0 : 16;
$ratio     = ( $width && $height ) ? ( $width / $height ) : 1.2;
if ( $plain ) {
	$ratio = max( 0.3, min( 4, (float) ( $attributes['aspect'] ?? 1.2 ) ) );
}
$ratio = $ratio / ( 1 - $inset_pct / 100 );

$classes = [ 'layered-graphic' ];
if ( ! $photo_drift ) {
	$classes[] = 'no-photo-drift';
}
if ( 'none' !== $inset && ! $plain ) {
	$classes[] = 'has-inset-' . $inset;
}
if ( $plain ) {
	$classes[] = 'is-plain';
}

$wrapper = get_block_wrapper_attributes( [
	'class'         => implode( ' ', $classes ),
	'style'         => sprintf( '--lg-inset:%d%%;--lg-aspect:%s;', $inset_pct, round( $ratio, 4 ) ),
	'data-parallax' => $parallax ? '1' : '0',
] );

printf(
	'<div %s><div class="lg-stage">%s%s</div></div>',
	$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput -- built by core.
	$img ? '<figure class="lg-photo">' . $img . '</figure>' : '', // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
	$content  // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.
);
