<?php
/**
 * Front-end render: momentive/infographic-preview
 *
 * Variables supplied by WordPress: $attributes, $content, $block.
 *
 * The whole preview is ONE link (image + button label), so keyboard and screen
 * reader users get a single stop. The preview <img> is decorative (alt=""); the
 * link's aria-label carries the button label plus the alt text, and the optional
 * "text version" below gives the infographic's content as real text.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$id   = (int) ( $attributes['mediaId'] ?? 0 );
$full = $id ? (string) wp_get_attachment_url( $id ) : '';
if ( '' === $full ) {
	// Attachment missing (e.g. content copied to a DB without it): use the stored URL.
	$full = (string) ( $attributes['mediaUrl'] ?? '' );
	$id   = 0;
}
if ( '' === $full ) {
	return; // Nothing to show: render nothing rather than a dead button.
}

$label = trim( (string) ( $attributes['buttonLabel'] ?? '' ) );
if ( '' === $label ) {
	$label = __( 'Download the Infographic', 'momentive' );
}
$opens = 'tab' === ( $attributes['opensIn'] ?? '' ) ? 'tab' : 'lightbox';

// Optional PDF for the download. Lightbox: the dialog's Download button gives the PDF.
// New tab: the button itself opens the PDF (selectable text, native pinch-zoom on phones).
$pdf_id = (int) ( $attributes['downloadId'] ?? 0 );
$pdf    = $pdf_id ? (string) wp_get_attachment_url( $pdf_id ) : '';
if ( '' === $pdf ) {
	$pdf = (string) ( $attributes['downloadUrl'] ?? '' ); // attachment missing: stored URL
}
$href = ( 'tab' === $opens && '' !== $pdf ) ? $pdf : $full;

$alt = trim( (string) ( $attributes['alt'] ?? '' ) );
if ( '' === $alt && $id ) {
	$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
}

/*
 * Preview image: a 8:9 crop from the TOP of the infographic, never wider than
 * the source (no upscaling). momentive_image_size() makes it on first view and
 * remembers it. If that can't be done (source already that small, SVG, no image
 * editor) fall back to the large size; the CSS crop looks identical either way.
 */
$preview = null;
if ( $id && function_exists( 'momentive_image_size' ) ) {
	$meta  = wp_get_attachment_metadata( $id );
	$src_w = is_array( $meta ) ? (int) ( $meta['width'] ?? 0 ) : 0;
	if ( $src_w > 0 ) {
		$w       = min( 1200, $src_w );
		$h       = (int) round( $w * 9 / 8 );
		$preview = momentive_image_size( $id, $w, $h, [ 'center', 'top' ] );
	}
}
$preview_src = $preview['url'] ?? ( $id ? ( wp_get_attachment_image_url( $id, 'large' ) ?: $full ) : $full );
$dims        = $preview ? sprintf( ' width="%d" height="%d"', $preview['width'], $preview['height'] ) : '';

$aria = $alt ? $label . ': ' . $alt : $label;

$wrapper = get_block_wrapper_attributes( [
	'class'      => 'ig-card',
	'data-opens' => $opens,
] );

$text = trim( (string) ( $attributes['textVersion'] ?? '' ) );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<a class="ig-trigger" href="<?php echo esc_url( $href ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $aria ); ?>" data-alt="<?php echo esc_attr( $alt ); ?>"<?php echo ( 'lightbox' === $opens && '' !== $pdf ) ? ' data-download="' . esc_url( $pdf ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<span class="ig-crop">
			<img src="<?php echo esc_url( $preview_src ); ?>"<?php echo $dims; // phpcs:ignore WordPress.Security.EscapeOutput ?> alt="" loading="lazy" decoding="async" />
		</span>
		<span class="ig-button wp-element-button" aria-hidden="true"><?php echo esc_html( $label ); ?></span>
	</a>
	<?php if ( '' !== $text ) : ?>
		<details class="ig-text">
			<summary><?php esc_html_e( 'Read the text version', 'momentive' ); ?></summary>
			<div class="ig-text-body"><?php echo wp_kses_post( wpautop( $text ) ); ?></div>
		</details>
	<?php endif; ?>
</div>
