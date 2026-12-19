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

$variant = in_array( $attributes['variant'] ?? 'bar', [ 'bar', 'gauge', 'bars', 'donut' ], true ) ? $attributes['variant'] : 'bar';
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

if ( 'donut' === $variant ) {
	// Simple ring: a track plus one arc filled to the value, starting at 12 o'clock. No legend by design
	// (legends are unreadably small at this size); the percentage sits in the middle.
	// "Segments" (comma-separated percentages, e.g. "50, 17, 17, 16") draws several shaded arcs, darkest
	// first, clockwise from 12 o'clock, with no centre label. Without it, one arc is drawn to the value.
	$segs = array_values( array_filter( array_map( 'floatval', array_map( 'trim', explode( ',', (string) ( $attributes['segments'] ?? '' ) ) ) ), static function ( $n ) { return $n > 0; } ) );
	if ( $segs ) {
		$arcs  = '';
		$start = 0.0;
		foreach ( array_slice( $segs, 0, 6 ) as $i => $len ) {
			$len = min( $len, 100 - $start );
			if ( $len <= 0 ) {
				break;
			}
			$arcs .= sprintf(
				'<circle class="lg-meter__ring-seg lg-meter__ring-seg--%d" style="--i:%d;--len:%s;--start:%s" cx="21" cy="21" r="15.9155" pathLength="100" />',
				$i + 1,
				$i,
				round( $len, 2 ),
				round( $start, 2 )
			);
			$start += $len;
		}
		printf(
			'<div %s><svg viewBox="0 0 42 42" aria-hidden="true" focusable="false">%s</svg></div>',
			str_replace( 'lg-meter--donut', 'lg-meter--donut lg-meter--segments', $wrapper ), // phpcs:ignore WordPress.Security.EscapeOutput
			$arcs // phpcs:ignore WordPress.Security.EscapeOutput
		);
		return;
	}
	printf(
		'<div %s><svg viewBox="0 0 42 42" aria-hidden="true" focusable="false">' .
			'<circle class="lg-meter__ring-track" cx="21" cy="21" r="15.9155" pathLength="100" />' .
			'<circle class="lg-meter__ring-fill" cx="21" cy="21" r="15.9155" pathLength="100" stroke-dasharray="%d 100" />' .
		'</svg><span class="lg-meter__value" data-count-up>%d%%</span></div>',
		$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput
		$value,
		$value
	);
	return;
}

if ( 'bars' === $variant ) {
	$nums = array_slice( array_filter( array_map( 'trim', explode( ',', (string) ( $attributes['values'] ?? '' ) ) ), 'strlen' ), 0, 12 );
	$bars    = '';
	$stacked = false;
	foreach ( array_values( $nums ) as $i => $n ) {
		// "70" = a plain bar; "70/40" = a stacked bar (total height / height of the lower segment).
		$parts = array_map( 'trim', explode( '/', (string) $n ) );
		$h     = max( 0, min( 100, (int) $parts[0] ) );
		$inner = '';
		if ( isset( $parts[1] ) && '' !== $parts[1] && $h > 0 ) {
			$b       = max( 0, min( $h, (int) $parts[1] ) );
			$inner   = sprintf( '<i style="height:%s%%"></i>', round( $b / $h * 100, 2 ) );
			$stacked = true;
		}
		$bars .= sprintf( '<span class="lg-meter__bar" style="--h:%d;--i:%d">%s</span>', $h, $i, $inner );
	}
	// Optional dashed reference line (0 = none), as a % of the chart height.
	$line = max( 0, min( 100, (int) ( $attributes['line'] ?? 0 ) ) );
	if ( $line > 0 ) {
		$bars   .= sprintf( '<span class="lg-meter__line" style="--line:%d"></span>', $line );
		$stacked = true;
	}
	if ( $stacked ) {
		$wrapper = str_replace( 'lg-meter--bars', 'lg-meter--bars lg-meter--stacked', $wrapper );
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
