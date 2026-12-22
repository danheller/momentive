<?php
/**
 * Block: momentive/competitor-logo
 *
 * Field block for a Query Loop of `comparison` posts (the hub's competitor
 * grid). Renders the post's `competitor_logo` ACF image, falling back to the
 * competitor's name as text when no logo is set. No ACF field group of its own:
 * it only reads fields from the comparison post. No build step.
 *
 * The logo is decorative (empty alt): the post-title block in the same card
 * names the competitor ("X vs. Y"), so repeating it would just be read twice.
 *
 * Styles live in momentive.scss ("Comparison cards"), keyed to the
 * .comparison-card class on the group that wraps the card.
 */

add_action( 'init', function (): void {
	register_block_type( __DIR__ );
} );

/**
 * Render: competitor logo.
 *
 * @param array     $block      Block attributes (ACF).
 * @param string    $content    Inner content (unused).
 * @param bool      $is_preview True on the editor canvas.
 * @param int       $post_id    Host post (ACF); the loop post comes from context.
 * @param WP_Block|null $wp_block
 * @param array     $context    Block context — postId is the post in the loop.
 */
function momentive_render_competitor_logo( array $block, string $content = '', bool $is_preview = false, int $post_id = 0, $wp_block = null, array $context = [] ): void {
	$id = (int) ( $context['postId'] ?? 0 ) ?: (int) get_the_ID();

	if ( ! $id || 'comparison' !== get_post_type( $id ) ) {
		if ( $is_preview ) {
			echo '<p style="color:#888;">Competitor logo (shown on a comparison post).</p>';
		}
		return;
	}

	$logo = get_field( 'competitor_logo', $id );
	$logo = is_array( $logo ) ? (int) ( $logo['ID'] ?? $logo['id'] ?? 0 ) : (int) $logo;
	$name = trim( (string) get_field( 'competitor_name', $id ) );

	$wrapper = get_block_wrapper_attributes( [ 'class' => 'competitor-logo' ] );

	$image = $logo
		? wp_get_attachment_image( $logo, 'medium', false, [ 'class' => 'competitor-logo__img', 'alt' => '', 'loading' => 'lazy' ] )
		: '';

	if ( '' === $image && '' === $name ) {
		if ( $is_preview ) {
			echo '<p style="color:#888;">No logo or name set on this comparison yet.</p>';
		}
		return;
	}

	printf(
		'<div %s>%s</div>',
		$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		'' !== $image
			? $image // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			: '<span class="competitor-logo__name">' . esc_html( $name ) . '</span>'
	);
}
