<?php
/**
 * Front-end render: momentive/product-strip
 *
 * Variables supplied by WordPress: $attributes, $content (rendered
 * momentive/product-strip-item children), $block.
 *
 * The JS clones .ps-set for a seamless loop, so the markup here is one set.
 * Without JS the strip is a plain horizontally scrollable row.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( '' === trim( (string) $content ) ) {
	return;
}

$tilt    = max( 0, min( 45, (int) ( $attributes['tilt'] ?? 30 ) ) );
$resting = max( 20, min( 100, (int) ( $attributes['restingOpacity'] ?? 50 ) ) ) / 100;
$label   = (string) ( $attributes['label'] ?? '' );

$wrapper = get_block_wrapper_attributes( [
	'class'      => 'ps-strip',
	'style'      => sprintf( '--ps-tilt:%ddeg;--ps-rest:%s;', $tilt, $resting ),
	'role'       => 'region',
	'aria-label' => '' !== $label ? $label : __( 'Product highlights', 'momentive' ),
] );

printf(
	'<div %s><div class="ps-tilt"><div class="ps-track"><div class="ps-set">%s</div></div></div></div>',
	$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput -- built by core.
	$content  // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.
);
