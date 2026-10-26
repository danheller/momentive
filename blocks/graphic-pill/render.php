<?php
/**
 * Front-end render: momentive/graphic-pill
 *
 * Variables supplied by WordPress: $attributes, $content, $block.
 *
 * Uses the same corner-anchored positioning and entrance/parallax hooks as
 * momentive/graphic-overlay (same .lg-overlay classes and data-enter), so the
 * shared CSS and layered-graphic.js treat it identically. The icon goes through
 * momentive_render_icon(), which also registers the slug for the footer sprite.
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

$text = trim( wp_strip_all_tags( (string) ( $attributes['text'] ?? '' ) ) );
$icon = sanitize_key( $attributes['icon'] ?? '' );

if ( '' === $text && '' === $icon ) {
	return;
}

$look     = $pick( $attributes['look'] ?? 'accent', [ 'accent', 'chip' ], 'accent' );
$anchor_x = $pick( $attributes['anchorX'] ?? 'left', [ 'left', 'right' ], 'left' );
$anchor_y = $pick( $attributes['anchorY'] ?? 'bottom', [ 'top', 'bottom' ], 'bottom' );
$enter    = $pick( $attributes['enter'] ?? 'fade-up', [ 'none', 'fade-up', 'fade-left', 'fade-right' ], 'fade-up' );
$x        = $clamp( $attributes['offsetX'] ?? -4, -60, 60 );
$y        = $clamp( $attributes['offsetY'] ?? 8, -60, 60 );
$depth    = (int) $clamp( $attributes['depth'] ?? -45, -120, 120 );
$delay    = (int) $clamp( $attributes['delay'] ?? 0, 0, 3000 );

$extra = [
	'class' => sprintf( 'lg-overlay lg-overlay--pill lg-pill lg-pill--%s is-x-%s is-y-%s', $look, $anchor_x, $anchor_y ),
	'style' => sprintf( '--lg-x:%s;--lg-y:%s;--lg-depth:%d;--lg-delay:%dms;', $x, $y, $depth, $delay ),
];
if ( 'none' !== $enter ) {
	$extra['data-enter'] = $enter;
}
if ( ! empty( $attributes['decorative'] ) ) {
	$extra['aria-hidden'] = 'true';
}

$icon_html = '';
if ( $icon && function_exists( 'momentive_render_icon' ) ) {
	$icon_html = '<span class="lg-pill__icon">' . momentive_render_icon( $icon ) . '</span>';
}

printf(
	'<div %s>%s<span class="lg-pill__text">%s</span></div>',
	get_block_wrapper_attributes( $extra ), // phpcs:ignore WordPress.Security.EscapeOutput -- built by core.
	$icon_html,                             // phpcs:ignore WordPress.Security.EscapeOutput -- core icon helper output.
	esc_html( $text )
);
