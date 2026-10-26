<?php
/**
 * Front-end render: momentive/graphic-overlay
 *
 * Variables supplied by WordPress: $attributes, $content, $block.
 *
 * Position is anchored to one corner (left|right × top|bottom) with offsets in
 * percent of the graphic's size. Negative offsets hang the overlay outside the
 * graphic. `depth` is the parallax travel in px at full scroll progress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pick = static function ( $value, array $allowed, string $fallback ): string {
	return in_array( $value, $allowed, true ) ? $value : $fallback;
};
$clamp = static function ( $value, float $min, float $max ): float {
	return max( $min, min( $max, (float) $value ) );
};

$anchor_x = $pick( $attributes['anchorX'] ?? 'right', [ 'left', 'right' ], 'right' );
$anchor_y = $pick( $attributes['anchorY'] ?? 'bottom', [ 'top', 'bottom' ], 'bottom' );
$variant  = $pick( $attributes['variant'] ?? 'card', [ 'card', 'pill', 'photo' ], 'card' );
$enter    = $pick( $attributes['enter'] ?? 'fade-up', [ 'none', 'fade-up', 'fade-left', 'fade-right' ], 'fade-up' );
$x        = $clamp( $attributes['offsetX'] ?? 0, -60, 60 );
$y        = $clamp( $attributes['offsetY'] ?? 10, -60, 60 );
$width    = (int) $clamp( $attributes['width'] ?? 40, 0, 100 );
$depth    = (int) $clamp( $attributes['depth'] ?? -30, -120, 120 );
$delay    = (int) $clamp( $attributes['delay'] ?? 0, 0, 3000 );

$classes = [
	'lg-overlay',
	'lg-overlay--' . $variant,
	'is-x-' . $anchor_x,
	'is-y-' . $anchor_y,
];
if ( $width > 0 ) {
	$classes[] = 'has-width';
}

$extra = [
	'class' => implode( ' ', $classes ),
	'style' => sprintf( '--lg-x:%s;--lg-y:%s;--lg-w:%d;--lg-depth:%d;--lg-delay:%dms;', $x, $y, $width, $depth, $delay ),
];
if ( 'none' !== $enter ) {
	$extra['data-enter'] = $enter;
}
// Overlays are illustrative by default: hide from assistive tech so a fake
// "Donate" button or sample number isn't read out or tabbed to.
if ( ! empty( $attributes['decorative'] ) ) {
	$extra['aria-hidden'] = 'true';
}

printf(
	'<div %s>%s</div>',
	get_block_wrapper_attributes( $extra ), // phpcs:ignore WordPress.Security.EscapeOutput -- built by core.
	$content // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.
);
