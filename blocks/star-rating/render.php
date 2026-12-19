<?php
/**
 * Star Rating front-end render.
 * blocks/star-rating/render.php
 *
 * @var array $attributes
 */

$max    = max( 1, min( 10, (int) ( $attributes['max'] ?? 5 ) ) );
$rating = max( 0.0, min( (float) $max, (float) ( $attributes['rating'] ?? 0 ) ) );

// "4.5", "4", "4.25" — no trailing zeros.
$rating_text = rtrim( rtrim( number_format( $rating, 2, '.', '' ), '0' ), '.' );
if ( '' === $rating_text ) {
	$rating_text = '0';
}

$label = sprintf(
	/* translators: 1: rating, 2: maximum rating */
	__( 'Rated %1$s out of %2$d', 'momentive' ),
	$rating_text,
	$max
);

$wrapper_attributes = get_block_wrapper_attributes( [
	'role'       => 'img',
	'aria-label' => $label,
	'style'      => sprintf( '--rating:%s;--max:%d;', $rating_text, $max ),
] );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<span class="star-rating__track" aria-hidden="true"><span class="star-rating__fill"></span></span>
</div>
