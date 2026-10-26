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

if ( ! $media_id && ! $media_url ) {
	return;
}

if ( $media_id ) {
	$meta = wp_get_attachment_metadata( $media_id );
	if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		$width  = (int) $meta['width'];
		$height = (int) $meta['height'];
	}
	$img_attrs = [
		'class'   => 'lg-img',
		'sizes'   => '(max-width: 900px) 100vw, 600px',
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

if ( ! $img ) {
	return;
}

$inset_pct = 'none' === $inset ? 0 : 16;
$ratio     = ( $width && $height ) ? ( $width / $height ) : 1.2;
$ratio     = $ratio / ( 1 - $inset_pct / 100 );

$classes = [ 'layered-graphic' ];
if ( ! $photo_drift ) {
	$classes[] = 'no-photo-drift';
}
if ( 'none' !== $inset ) {
	$classes[] = 'has-inset-' . $inset;
}

$wrapper = get_block_wrapper_attributes( [
	'class'         => implode( ' ', $classes ),
	'style'         => sprintf( '--lg-inset:%d%%;--lg-aspect:%s;', $inset_pct, round( $ratio, 4 ) ),
	'data-parallax' => $parallax ? '1' : '0',
] );

printf(
	'<div %s><div class="lg-stage"><figure class="lg-photo">%s</figure>%s</div></div>',
	$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput -- built by core.
	$img,     // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
	$content  // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.
);
