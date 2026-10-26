<?php
/**
 * Front-end render: momentive/graphic-meter
 *
 * Three CSS-driven variants, all purely presentational (the surrounding
 * overlay is aria-hidden by default). Values are clamped to 0–100. The fill /
 * needle / bar growth is a CSS transition triggered by the `.in-view` class
 * layered-graphic.js adds; without JS everything simply shows its final state.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$variant = in_array( $attributes['variant'] ?? 'bar', [ 'bar', 'gauge', 'bars' ], true ) ? $attributes['variant'] : 'bar';
$value   = max( 0, min( 100, (int) ( $attributes['value'] ?? 70 ) ) );

$wrapper = get_block_wrapper_attributes( [
	'class' => 'lg-meter lg-meter--' . $variant,
	'style' => '--lg-value:' . $value . ';',
] );

if ( 'bar' === $variant ) {
	printf(
		'<div %s><span class="lg-meter__track"><span class="lg-meter__fill"></span></span></div>',
		$wrapper // phpcs:ignore WordPress.Security.EscapeOutput
	);
	return;
}

if ( 'bars' === $variant ) {
	$nums = array_slice( array_filter( array_map( 'trim', explode( ',', (string) ( $attributes['values'] ?? '' ) ) ), 'strlen' ), 0, 12 );
	$bars = '';
	foreach ( array_values( $nums ) as $i => $n ) {
		$h     = max( 0, min( 100, (int) $n ) );
		$bars .= sprintf( '<span class="lg-meter__bar" style="--h:%d;--i:%d"></span>', $h, $i );
	}
	printf( '<div %s>%s</div>', $wrapper, $bars ); // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}

// Gauge: three coloured arc segments (red 0-75deg, amber 75-105deg, green 105-180deg, each
// overlapping its neighbour by a hair so no seam shows), a needle that swings just inside the arc,
// the value centred under it and 0 / 100 end labels (hidden when the gauge is too small to read).
$angle = -90 + ( $value * 1.8 );
$arc   = 'M10 50 A40 40 0 0 1 90 50';
printf(
	'<div %1$s style="--lg-value:%2$d;--lg-angle:%3$sdeg">' .
		'<svg viewBox="0 0 100 52" aria-hidden="true" focusable="false">' .
			'<path class="lg-meter__seg lg-meter__seg--low" d="%4$s" pathLength="100" stroke-dasharray="42 100" />' .
			'<path class="lg-meter__seg lg-meter__seg--mid" d="%4$s" pathLength="100" stroke-dasharray="17.2 100" stroke-dashoffset="-41.5" />' .
			'<path class="lg-meter__seg lg-meter__seg--high" d="%4$s" pathLength="100" stroke-dasharray="42 100" stroke-dashoffset="-58.3" />' .
			'<g class="lg-meter__needle"><path d="M50 20 L45.6 27.5 H54.4 Z" /></g>' .
		'</svg>' .
		'<span class="lg-meter__value" data-count-up>%2$d%%</span>' .
		'<span class="lg-meter__end lg-meter__end--min">0</span>' .
		'<span class="lg-meter__end lg-meter__end--max">100</span>' .
	'</div>',
	get_block_wrapper_attributes( [ 'class' => 'lg-meter lg-meter--gauge' ] ), // phpcs:ignore WordPress.Security.EscapeOutput
	$value,
	round( $angle, 1 ),
	$arc
);
