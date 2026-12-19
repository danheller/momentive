<?php
/**
 * Front-end render: momentive/product-strip-item
 *
 * Variables supplied by WordPress: $attributes, $content (the inner core/list),
 * $block.
 *
 * The slide is a focusable button-like group. Its kicker/title/bullets sit in a
 * hidden .ps-note that product-strip.js reads to fill the lightbox.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$media_id  = (int) ( $attributes['mediaId'] ?? 0 );
$media_url = (string) ( $attributes['mediaUrl'] ?? '' );
$alt       = (string) ( $attributes['mediaAlt'] ?? '' );
$width     = (int) ( $attributes['mediaWidth'] ?? 0 );
$height    = (int) ( $attributes['mediaHeight'] ?? 0 );
$phone     = ! empty( $attributes['phone'] );
$kicker    = trim( wp_strip_all_tags( (string) ( $attributes['kicker'] ?? '' ) ) );
$title     = trim( wp_strip_all_tags( (string) ( $attributes['title'] ?? '' ) ) );
$cta       = trim( wp_strip_all_tags( (string) ( $attributes['cta'] ?? '' ) ) );
$btn_label = trim( wp_strip_all_tags( (string) ( $attributes['buttonLabel'] ?? '' ) ) );
$btn_url   = esc_url( trim( (string) ( $attributes['buttonUrl'] ?? '' ) ) );
$btn_tab   = ! empty( $attributes['buttonNewTab'] );

$img = '';
if ( $media_id ) {
	$meta = wp_get_attachment_metadata( $media_id );
	if ( is_array( $meta ) && ! empty( $meta['width'] ) ) {
		$width  = (int) $meta['width'];
		$height = (int) $meta['height'];
	}
	$img = wp_get_attachment_image( $media_id, 'full', false, [
		'alt'      => $alt,
		'loading'  => 'lazy',
		'sizes'    => '(max-width: 800px) 90vw, 1400px',
		'decoding' => 'async',
	] );
}
if ( empty( $img ) && $media_url ) {
	// URL mode: theme asset in a pattern, or an attachment missing from this database.
	$img = sprintf(
		'<img src="%s" alt="%s"%s loading="lazy" decoding="async" />',
		esc_url( $media_url ),
		esc_attr( $alt ),
		( $width && $height ) ? sprintf( ' width="%d" height="%d"', $width, $height ) : ''
	);
}
if ( ! $img ) {
	return;
}

// Pull just the <li> contents out of the inner list block.
$items = [];
if ( preg_match_all( '#<li\b[^>]*>(.*?)</li>#is', (string) $content, $m ) ) {
	foreach ( $m[1] as $li ) {
		$li = trim( wp_kses_post( $li ) );
		if ( '' !== $li ) {
			$items[] = '<li>' . $li . '</li>';
		}
	}
}

// Optional lightbox button after the list; needs both a label and a URL.
$button = '';
if ( '' !== $btn_label && '' !== $btn_url ) {
	$button = sprintf(
		'<a class="ps-btn" href="%s"%s>%s</a>',
		$btn_url,
		$btn_tab ? ' target="_blank" rel="noopener noreferrer"' : '',
		esc_html( $btn_label )
	);
}

printf(
	'<div class="ps-item" role="button" tabindex="0" aria-haspopup="dialog" aria-label="%1$s" data-cta="%2$s"><div class="ps-shot"><div class="ps-shot-in%3$s">%4$s</div></div><div class="ps-note" hidden><p class="ps-k">%5$s</p><h3 class="ps-title">%6$s</h3><ul class="ps-list">%7$s</ul>%8$s</div></div>',
	esc_attr( '' !== $title ? $title : $alt ),
	esc_attr( $cta ),
	$phone ? ' is-phone' : '',
	$img, // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup / escaped above.
	esc_html( $kicker ),
	esc_html( $title ),
	implode( '', $items ), // phpcs:ignore WordPress.Security.EscapeOutput -- each li passed through wp_kses_post.
	$button // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
);
